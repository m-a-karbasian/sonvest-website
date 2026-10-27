<?php
/**
 * WooCommerce catalog integration: brand taxonomy, quotation-only mode, search index,
 * category-specific filters and sorting.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_taxonomy( 'sh_brand', array( 'product' ), array(
		'labels'            => array(
			'name'          => 'برندها',
			'singular_name' => 'برند',
			'add_new_item'  => 'افزودن برند',
			'search_items'  => 'جستجوی برند',
			'all_items'     => 'همه برندها',
			'edit_item'     => 'ویرایش برند',
		),
		'public'            => true,
		'hierarchical'      => false,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'brand' ),
	) );
}, 5 );

/* ---------------------------------------------------------------------------
 * Quotation-only: no direct purchase, cart/checkout lead to the quote basket.
 * ------------------------------------------------------------------------- */

add_filter( 'woocommerce_is_purchasable', '__return_false' );

add_filter( 'woocommerce_get_price_html', function ( $html, $product ) {
	return sh_price_html( $product->get_id(), 'card' );
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( function_exists( 'is_cart' ) && ( is_cart() || ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) ) ) {
		wp_safe_redirect( sh_page_url( 'quote' ) );
		exit;
	}
} );

/* ---------------------------------------------------------------------------
 * Search index and sort keys (rebuilt on every product save).
 * ------------------------------------------------------------------------- */

function sh_reindex_product( $product_id ) {
	if ( 'product' !== get_post_type( $product_id ) ) {
		return;
	}
	$parts = array( get_the_title( $product_id ), get_post_meta( $product_id, '_sku', true ), get_post_meta( $product_id, '_sh_name_en', true ), get_post_meta( $product_id, '_sh_aliases', true ) );
	$sku   = (string) get_post_meta( $product_id, '_sku', true );
	if ( $sku ) {
		$parts[] = preg_replace( '/[\s\-_.\/]/', '', $sku ); // Match model codes typed without separators.
	}
	$brands = get_the_terms( $product_id, 'sh_brand' );
	if ( $brands && ! is_wp_error( $brands ) ) {
		foreach ( $brands as $b ) {
			$parts[] = $b->name;
			$parts[] = $b->description;
		}
	}
	$cats = get_the_terms( $product_id, 'product_cat' );
	if ( $cats && ! is_wp_error( $cats ) ) {
		foreach ( $cats as $c ) {
			$parts[] = $c->name;
		}
	}
	$parts = apply_filters( 'sh_search_index_parts', $parts, $product_id );
	update_post_meta( $product_id, '_sh_search_index', ' ' . sh_normalize_text( implode( ' ', array_filter( $parts ) ) ) . ' ' );

	$schema = sh_product_schema( $product_id );
	$metric = 0;
	if ( $schema && ! empty( $schema['sort_key'] ) ) {
		$metric = (float) sh_spec_raw( $product_id, $schema['sort_key'] );
		if ( ! $metric && ! empty( $schema['sort_alt'] ) ) {
			$metric = (float) sh_spec_raw( $product_id, $schema['sort_alt'] );
		}
	}
	update_post_meta( $product_id, '_sh_sort_metric', $metric );

	// Price sort key in toman; products without a current valid price sort last.
	$p = sh_product_price( $product_id );
	$sort_price = ( $p && ! $p['stale'] ) ? ( 'rial' === $p['currency'] ? $p['amount'] / 10 : $p['amount'] ) : 999999999999;
	update_post_meta( $product_id, '_sh_price_sort', $sort_price );
	update_post_meta( $product_id, '_sh_has_price', ( $p && ! $p['stale'] ) ? 1 : 0 );
}

add_action( 'woocommerce_update_product', 'sh_reindex_product', 50 );
add_action( 'woocommerce_new_product', 'sh_reindex_product', 50 );
add_action( 'set_object_terms', function ( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'sh_brand', 'product_cat' ), true ) && 'product' === get_post_type( $object_id ) ) {
		sh_reindex_product( $object_id );
	}
}, 10, 4 );

/** Daily refresh: price staleness changes with time, so the has-price and sort keys must follow. */
add_action( 'sh_daily', function () {
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1 ) ) as $id ) {
		sh_reindex_product( $id );
	}
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'sh_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sh_daily' );
	}
} );

/* ---------------------------------------------------------------------------
 * Catalog context and filter state
 * ------------------------------------------------------------------------- */

function sh_catalog_context() {
	$term = is_tax( 'product_cat' ) ? get_queried_object() : null;
	$key  = $term ? sh_term_schema_key( $term ) : '';
	return array(
		'term'       => $term,
		'schema_key' => $key,
		'schema'     => $key ? sh_category_schemas()[ $key ] : null,
	);
}

/**
 * Filter definitions for the current category. Battery filters differ from panel filters, etc.
 */
function sh_catalog_filter_defs( $ctx ) {
	static $cache = array();
	$cache_key = $ctx['term'] ? (int) $ctx['term']->term_id : 0;
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}
	// Products in scope (current category incl. subcategories, or the whole catalog). Options that no
	// product in scope can match are hidden, and single-option filters are dropped.
	$args = array( 'status' => 'publish', 'limit' => -1, 'return' => 'ids' );
	if ( $ctx['term'] ) {
		$args['category'] = array( $ctx['term']->slug );
	}
	$ids  = wc_get_products( $args );
	$defs = array();

	$brands = $ids ? wp_get_object_terms( $ids, 'sh_brand', array( 'orderby' => 'name' ) ) : array();
	if ( $brands && ! is_wp_error( $brands ) ) {
		$opts = array();
		foreach ( $brands as $t ) {
			$opts[ $t->slug ] = $t->name;
		}
		$defs['brand'] = array( 'label' => 'برند', 'type' => 'multi', 'options' => $opts );
	}
	if ( $ctx['schema'] ) {
		foreach ( $ctx['schema']['specs'] as $key => $field ) {
			if ( empty( $field['filter'] ) ) {
				continue;
			}
			$values = array_filter( array_map( fn( $id ) => sh_spec_raw( $id, $key ), $ids ), fn( $v ) => '' !== $v && null !== $v );
			$opts   = array();
			if ( 'range' === $field['filter'] ) {
				foreach ( $field['ranges'] as $range => $label ) {
					list( $min, $max ) = array_map( 'floatval', explode( '-', $range ) );
					foreach ( $values as $v ) {
						if ( (float) $v >= $min && (float) $v <= $max ) {
							$opts[ $range ] = $label;
							break;
						}
					}
				}
			} else {
				foreach ( $field['options'] as $opt => $label ) {
					if ( in_array( (string) $opt, array_map( 'strval', $values ), true ) ) {
						$opts[ $opt ] = $label;
					}
				}
			}
			$defs[ 'f_' . $key ] = array(
				'label'   => $field['label'],
				'type'    => $field['filter'],
				'options' => $opts,
				'spec'    => $key,
			);
		}
	}
	$present = array_unique( array_map( 'sh_product_supply', $ids ) );
	$supply  = array();
	foreach ( sh_supply_states() as $k => $s ) {
		if ( in_array( $k, $present, true ) ) {
			$supply[ $k ] = $s['label'];
		}
	}
	$defs['supply'] = array( 'label' => 'وضعیت تأمین', 'type' => 'multi', 'options' => $supply );
	$priced         = array_filter( $ids, fn( $id ) => (int) get_post_meta( $id, '_sh_has_price', true ) );
	if ( $priced && count( $priced ) < count( $ids ) ) {
		$defs['has_price'] = array( 'label' => 'قیمت', 'type' => 'toggle', 'options' => array( '1' => 'فقط محصولات دارای قیمت مرجع' ) );
	}
	$defs = array_filter( $defs, fn( $d ) => 'toggle' === $d['type'] || count( $d['options'] ) > 1 );
	return $cache[ $cache_key ] = $defs;
}

/** Active, validated filter values from the query string. */
function sh_catalog_active( $defs ) {
	$active = array();
	foreach ( $defs as $param => $def ) {
		if ( ! isset( $_GET[ $param ] ) ) {
			continue;
		}
		$vals = array_map( 'sanitize_text_field', (array) wp_unslash( $_GET[ $param ] ) );
		$vals = array_values( array_intersect( $vals, array_map( 'strval', array_keys( $def['options'] ) ) ) );
		if ( $vals ) {
			$active[ $param ] = $vals;
		}
	}
	return $active;
}

function sh_catalog_sort_options( $ctx ) {
	$opts = array();
	if ( get_search_query() ) {
		$opts['relevance'] = 'مرتبط‌ترین';
	}
	$opts['newest'] = 'جدیدترین';
	if ( $ctx['schema'] && ! empty( $ctx['schema']['sort_key'] ) ) {
		$f = $ctx['schema']['specs'][ $ctx['schema']['sort_key'] ];
		$opts['metric'] = 'بیشترین ' . $f['label'];
	}
	$opts['price'] = 'کمترین قیمت (بدون قیمت در انتها)';
	return $opts;
}

function sh_catalog_current_sort( $ctx ) {
	$opts = sh_catalog_sort_options( $ctx );
	$s    = sanitize_key( $_GET['sort'] ?? '' );
	return isset( $opts[ $s ] ) ? $s : array_key_first( $opts );
}

add_action( 'woocommerce_product_query', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	$ctx    = sh_catalog_context();
	$defs   = sh_catalog_filter_defs( $ctx );
	$active = sh_catalog_active( $defs );

	$meta_query = (array) $q->get( 'meta_query' );
	$tax_query  = (array) $q->get( 'tax_query' );

	foreach ( $active as $param => $vals ) {
		$def = $defs[ $param ];
		if ( 'brand' === $param ) {
			$tax_query[] = array( 'taxonomy' => 'sh_brand', 'field' => 'slug', 'terms' => $vals );
		} elseif ( 'supply' === $param ) {
			$meta_query[] = array( 'key' => '_sh_supply', 'value' => $vals, 'compare' => 'IN' );
		} elseif ( 'has_price' === $param ) {
			$meta_query[] = array( 'key' => '_sh_has_price', 'value' => 1, 'compare' => '=', 'type' => 'NUMERIC' );
		} elseif ( 'range' === $def['type'] ) {
			$or = array( 'relation' => 'OR' );
			foreach ( $vals as $range ) {
				list( $min, $max ) = array_map( 'floatval', explode( '-', $range ) );
				$or[] = array( 'key' => '_sh_spec_' . $def['spec'], 'value' => array( $min, $max ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(12,3)' );
			}
			$meta_query[] = $or;
		} else {
			$meta_query[] = array( 'key' => '_sh_spec_' . $def['spec'], 'value' => $vals, 'compare' => 'IN' );
		}
	}
	$q->set( 'meta_query', $meta_query );
	$q->set( 'tax_query', $tax_query );

	switch ( sh_catalog_current_sort( $ctx ) ) {
		case 'relevance':
			$q->set( 'orderby', 'relevance' );
			break;
		case 'metric':
			$q->set( 'meta_key', '_sh_sort_metric' );
			$q->set( 'orderby', array( 'meta_value_num' => 'DESC', 'ID' => 'DESC' ) );
			break;
		case 'price':
			$q->set( 'meta_key', '_sh_price_sort' );
			$q->set( 'orderby', array( 'meta_value_num' => 'ASC', 'ID' => 'DESC' ) );
			break;
		default:
			$q->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
	}
	$q->set( 'posts_per_page', 12 );
} );

/* ---------------------------------------------------------------------------
 * Search: Persian/English names, brands and exact model codes via the normalized index.
 * ------------------------------------------------------------------------- */

add_filter( 'posts_search', function ( $search, $q ) {
	global $wpdb;
	if ( is_admin() || ! $q->is_search() || '' === (string) $q->get( 's' ) ) {
		return $search;
	}
	$pt = (array) $q->get( 'post_type' );
	if ( ! in_array( 'product', $pt, true ) ) {
		return $search;
	}
	$terms = array_filter( explode( ' ', sh_normalize_text( $q->get( 's' ) ) ) );
	if ( ! $terms ) {
		return $search;
	}
	$clauses = array();
	foreach ( $terms as $t ) {
		$like      = '%' . $wpdb->esc_like( $t ) . '%';
		$compact   = '%' . $wpdb->esc_like( preg_replace( '/[\s\-_.\/]/', '', $t ) ) . '%';
		$clauses[] = $wpdb->prepare( "( {$wpdb->posts}.post_title LIKE %s OR sh_idx.meta_value LIKE %s OR sh_idx.meta_value LIKE %s )", $like, $like, $compact );
	}
	return ' AND ' . implode( ' AND ', $clauses ) . ' ';
}, 20, 2 );

add_filter( 'posts_join', function ( $join, $q ) {
	global $wpdb;
	if ( is_admin() || ! $q->is_search() || '' === (string) $q->get( 's' ) || ! in_array( 'product', (array) $q->get( 'post_type' ), true ) ) {
		return $join;
	}
	return $join . " LEFT JOIN {$wpdb->postmeta} sh_idx ON ( sh_idx.post_id = {$wpdb->posts}.ID AND sh_idx.meta_key = '_sh_search_index' ) ";
}, 20, 2 );

add_filter( 'posts_search_orderby', function ( $orderby, $q ) {
	global $wpdb;
	if ( is_admin() || ! $q->is_search() || ! in_array( 'product', (array) $q->get( 'post_type' ), true ) ) {
		return $orderby;
	}
	// Exact model-code matches first, then title matches.
	$s = sh_normalize_text( $q->get( 's' ) );
	return $wpdb->prepare( "CASE WHEN sh_idx.meta_value LIKE %s THEN 0 WHEN {$wpdb->posts}.post_title LIKE %s THEN 1 ELSE 2 END", '% ' . $wpdb->esc_like( $s ) . ' %', '%' . $wpdb->esc_like( $s ) . '%' );
}, 20, 2 );

/** Product search results use the catalog template even without explicit post_type in some setups. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() && isset( $_GET['post_type'] ) && 'product' === $_GET['post_type'] ) {
		$q->set( 'post_type', array( 'product' ) );
	}
} );

/* ---------------------------------------------------------------------------
 * Related and alternative products
 * ------------------------------------------------------------------------- */

function sh_related_products( $product, $limit = 4 ) {
	$alts    = array_filter( array_map( 'wc_get_product', $product->get_upsell_ids() ) );
	$related = array_filter( array_map( 'wc_get_product', $product->get_cross_sell_ids() ) );
	$same    = array();
	if ( ! $alts ) {
		// Same leaf category (e.g. hybrid inverters, not all inverters); same brand first, then the
		// closest size by the category's sort metric (power or capacity).
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		$leaf  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : sh_product_schema_key( $product->get_id() );
		if ( $leaf ) {
			$ids    = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'return' => 'ids', 'exclude' => array( $product->get_id() ), 'category' => array( $leaf ) ) );
			$brand  = sh_product_brand( $product->get_id() );
			$metric = (float) get_post_meta( $product->get_id(), '_sh_sort_metric', true );
			$score  = array();
			foreach ( $ids as $id ) {
				$b   = sh_product_brand( $id );
				$m   = (float) get_post_meta( $id, '_sh_sort_metric', true );
				$gap = ( $metric > 0 && $m > 0 ) ? abs( log( $m / $metric ) ) : 5;
				$score[ $id ] = ( $brand && $b && $b->term_id === $brand->term_id ? 0 : 3 ) + $gap;
			}
			asort( $score );
			$same = array_filter( array_map( 'wc_get_product', array_slice( array_keys( $score ), 0, $limit ) ) );
		}
	}
	return array(
		'alternatives' => array_slice( array_values( $alts ), 0, $limit ),
		'related'      => array_slice( array_values( $related ), 0, $limit ),
		'same'         => $same,
	);
}

/* ---------------------------------------------------------------------------
 * Homepage selection
 * ------------------------------------------------------------------------- */

/** Equipment groups shown in the homepage selection, in display order. */
function sh_featured_groups() {
	return array( 'solar-panels', 'ongrid-inverters', 'offgrid-inverters', 'hybrid-inverters', 'batteries' );
}

/**
 * Homepage selection, always drawn from the current catalog: once a supplier catalog is imported, only its
 * published products that are still in the source; otherwise all published products.
 * Products staff marked as featured come first; remaining places are filled with one product per group
 * (sh_featured_groups()), then the next best of those groups, preferring an image, a published price and
 * reviewed data, and avoiding repeated brands. Products with an open data conflict are never picked automatically.
 *
 * @return WC_Product[]
 */
function sh_featured_products( $limit = 6 ) {
	$ids = get_transient( 'sh_featured_ids' );
	if ( ! is_array( $ids ) ) {
		$ids = sh_featured_select( $limit );
		set_transient( 'sh_featured_ids', $ids, DAY_IN_SECONDS );
	}
	return array_values( array_filter( array_map( 'wc_get_product', array_slice( $ids, 0, $limit ) ), fn( $p ) => $p && 'publish' === $p->get_status() ) );
}

function sh_featured_select( $limit ) {
	// The importer stores an empty _sh_source_missing for records still in the source, a date otherwise.
	$current = array(
		'relation' => 'AND',
		array( 'key' => '_sh_source_system', 'value' => SH_SUPPLIER_SYSTEM ),
		array(
			'relation' => 'OR',
			array( 'key' => '_sh_source_missing', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_sh_source_missing', 'value' => '' ),
		),
	);
	$base = array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true );
	$pool = get_posts( $base + array( 'meta_query' => $current ) );
	if ( ! $pool ) {
		$pool = get_posts( $base );
	}
	if ( ! $pool ) {
		return array();
	}

	// Staff choice first (WooCommerce "featured" star), in menu order.
	$picked = wc_get_products( array( 'status' => 'publish', 'featured' => true, 'include' => $pool, 'limit' => $limit, 'orderby' => 'menu_order', 'order' => 'ASC', 'return' => 'ids' ) );

	$score = function ( $id ) {
		$level = get_post_meta( $id, '_sh_review_level', true );
		return ( get_post_thumbnail_id( $id ) ? 4 : 0 )
			+ ( 'contact_for_price' !== get_post_meta( $id, '_sh_price_status', true ) && get_post_meta( $id, '_sh_price_amount', true ) ? 2 : 0 )
			+ ( in_array( $level, array( '', 'ok' ), true ) ? 1 : ( 'check' === $level ? 0.5 : 0 ) );
	};
	$groups = array();
	foreach ( sh_featured_groups() as $slug ) {
		$in    = get_posts( $base + array( 'post__in' => $pool, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $slug ) ) ) );
		$in    = array_filter( $in, fn( $id ) => ! sh_product_has_open_conflict( $id ) );
		$rated = array();
		foreach ( $in as $id ) {
			$rated[ $id ] = $score( $id );
		}
		// Best first; ties by product ID so the choice is stable between page loads and imports.
		uksort( $rated, fn( $a, $b ) => $rated[ $b ] <=> $rated[ $a ] ?: $a <=> $b );
		$groups[ $slug ] = $rated;
	}

	$brands = array();
	foreach ( $picked as $id ) {
		$b        = sh_product_brand( $id );
		$brands[] = $b ? $b->term_id : 0;
	}
	// Picks the best remaining product of the given groups (in group order on equal scores).
	$take = function ( array $slugs ) use ( &$groups, &$picked, &$brands ) {
		$best = null;
		foreach ( $slugs as $slug ) {
			foreach ( $groups[ $slug ] as $id => $s ) {
				if ( in_array( $id, $picked, true ) ) {
					continue;
				}
				$b = sh_product_brand( $id );
				$s = $s - ( $b && in_array( $b->term_id, $brands, true ) ? 0.75 : 0 );
				if ( null === $best || $s > $best[1] ) {
					$best = array( $id, $s, $b ? $b->term_id : 0 );
				}
			}
		}
		if ( $best ) {
			$picked[] = $best[0];
			$brands[] = $best[2];
		}
		return (bool) $best;
	};
	// One per group that has no staff pick yet, then the best remaining products of any group.
	$covered = array();
	foreach ( $picked as $id ) {
		foreach ( sh_featured_groups() as $slug ) {
			if ( isset( $groups[ $slug ][ $id ] ) ) {
				$covered[ $slug ] = true;
			}
		}
	}
	foreach ( sh_featured_groups() as $slug ) {
		if ( count( $picked ) < $limit && empty( $covered[ $slug ] ) ) {
			$take( array( $slug ) );
		}
	}
	while ( count( $picked ) < $limit && $take( sh_featured_groups() ) ) {
		// Keep filling.
	}
	return array_values( array_map( 'intval', $picked ) );
}

/** The selection follows the catalog: recompute after product edits and imports. */
function sh_featured_flush() {
	delete_transient( 'sh_featured_ids' );
}
add_action( 'woocommerce_update_product', 'sh_featured_flush' );
add_action( 'woocommerce_new_product', 'sh_featured_flush' );
add_action( 'trashed_post', 'sh_featured_flush' );
add_action( 'update_option_sh_supplier_last_import', 'sh_featured_flush' );
add_action( 'add_option_sh_supplier_last_import', 'sh_featured_flush' );
