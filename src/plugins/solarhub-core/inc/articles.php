<?php
/**
 * Articles («مقالات»): native WordPress posts listed on the posts page. Reading time, table of contents,
 * related articles, catalog links, SEO metadata (skipped when an SEO plugin is active) and a repeatable
 * setup for the page, menu item and categories (wp sh-articles setup; starter drafts only with --with-starters).
 */

defined( 'ABSPATH' ) || exit;

define( 'SH_ARTICLES_PER_PAGE', 9 );
define( 'SH_ARTICLES_SETUP_VERSION', 1 );

/* ---------------------------------------------------------------------------
 * Admin: posts are presented as articles
 * ------------------------------------------------------------------------- */

add_filter( 'post_type_labels_post', function ( $labels ) {
	$map = array(
		'name'                   => 'مقالات',
		'singular_name'          => 'مقاله',
		'add_new'                => 'افزودن مقاله',
		'add_new_item'           => 'افزودن مقاله تازه',
		'edit_item'              => 'ویرایش مقاله',
		'new_item'               => 'مقاله تازه',
		'view_item'              => 'نمایش مقاله',
		'view_items'             => 'نمایش مقالات',
		'search_items'           => 'جستجوی مقالات',
		'not_found'              => 'مقاله‌ای پیدا نشد.',
		'not_found_in_trash'     => 'مقاله‌ای در زباله‌دان نیست.',
		'all_items'              => 'همه مقالات',
		'archives'               => 'بایگانی مقالات',
		'menu_name'              => 'مقالات',
		'name_admin_bar'         => 'مقاله',
		'featured_image'         => 'تصویر شاخص مقاله',
		'set_featured_image'     => 'انتخاب تصویر شاخص',
		'remove_featured_image'  => 'حذف تصویر شاخص',
		'use_featured_image'     => 'استفاده به‌عنوان تصویر شاخص',
		'item_published'         => 'مقاله منتشر شد.',
		'item_updated'           => 'مقاله به‌روزرسانی شد.',
		'item_scheduled'         => 'انتشار مقاله زمان‌بندی شد.',
		'item_reverted_to_draft' => 'مقاله به پیش‌نویس برگشت.',
	);
	foreach ( $map as $k => $v ) {
		$labels->$k = $v;
	}
	return $labels;
} );

/** Article list: a small featured-image column so missing images are visible at a glance. */
add_filter( 'manage_post_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		if ( 'title' === $k ) {
			$out['sh_thumb'] = 'تصویر';
		}
		$out[ $k ] = $v;
	}
	return $out;
} );

add_action( 'manage_post_posts_custom_column', function ( $col, $post_id ) {
	if ( 'sh_thumb' === $col ) {
		echo has_post_thumbnail( $post_id ) ? get_the_post_thumbnail( $post_id, array( 48, 48 ), array( 'style' => 'width:48px;height:48px;object-fit:contain' ) ) : '<span class="sh-muted" title="بدون تصویر شاخص؛ تصویر پیش‌فرض نمایش داده می‌شود">—</span>';
	}
}, 10, 2 );

add_action( 'admin_head-edit.php', function () {
	if ( 'post' === get_current_screen()->post_type ) {
		echo '<style>.column-sh_thumb{width:56px}</style>';
	}
} );

/* ---------------------------------------------------------------------------
 * Helpers used by the theme templates
 * ------------------------------------------------------------------------- */

function sh_articles_url() {
	return sh_page_url( 'knowledge' );
}

/** Estimated reading time in whole minutes (at least 1). */
function sh_article_reading_minutes( $post = null ) {
	$post  = get_post( $post );
	$text  = trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
	$words = '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
	return max( 1, (int) ceil( $words / max( 1, (int) apply_filters( 'sh_article_words_per_minute', 200 ) ) ) );
}

/**
 * Give h2/h3 headings stable ids and collect them for the table of contents.
 * Returns [html, items]; items: [ ['level' => 2|3, 'id' => '', 'text' => ''], ... ].
 */
function sh_article_prepare_content( $html ) {
	$items = array();
	$html  = preg_replace_callback( '~<h([23])([^>]*)>(.*?)</h\1>~is', function ( $m ) use ( &$items ) {
		$text = trim( wp_strip_all_tags( $m[3] ) );
		if ( '' === $text ) {
			return $m[0];
		}
		$attrs = $m[2];
		if ( preg_match( '~\sid=(["\'])(.+?)\1~i', $attrs, $idm ) ) {
			$id = $idm[2];
		} else {
			$id     = 'section-' . ( count( $items ) + 1 );
			$attrs .= ' id="' . esc_attr( $id ) . '"';
		}
		$items[] = array( 'level' => (int) $m[1], 'id' => $id, 'text' => $text );
		return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
	}, $html );
	return array( $html, $items );
}

/** A table of contents is shown for longer articles only. */
function sh_article_wants_toc( $items, $minutes ) {
	return (bool) apply_filters( 'sh_article_wants_toc', count( $items ) >= 3 && $minutes >= 3, $items, $minutes );
}

/** Publication and modification timestamps (UTC). Drafts have a floating date until published. */
function sh_article_dates( $post = null ) {
	$post      = get_post( $post );
	// get_post_timestamp() reads the local date with the site timezone, so it also works for drafts,
	// whose GMT date stays empty ("floating") until they are published.
	$published = (int) get_post_timestamp( $post, 'date' );
	$modified  = (int) get_post_timestamp( $post, 'modified' );
	return array(
		'published'    => $published,
		'modified'     => $modified,
		'show_mod'     => sh_jdate( $modified ) !== sh_jdate( $published ) && $modified > $published,
		'is_published' => 'publish' === $post->post_status,
	);
}

/** Main category for breadcrumbs and cards: the first one that is not the default category. */
function sh_article_primary_category( $post_id ) {
	$cats = get_the_category( $post_id );
	foreach ( $cats as $c ) {
		if ( (int) get_option( 'default_category' ) !== $c->term_id ) {
			return $c;
		}
	}
	return $cats ? $cats[0] : null;
}

/** Related published articles: shared tags first, then categories, then the most recent. */
function sh_article_related( $post_id, $count = 3 ) {
	$ids  = array();
	$base = array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'no_found_rows' => true, 'ignore_sticky_posts' => true );
	$more = function ( $args ) use ( &$ids, $post_id, $count, $base ) {
		if ( count( $ids ) >= $count ) {
			return;
		}
		$found = get_posts( array_merge( $base, $args, array( 'post__not_in' => array_merge( array( $post_id ), $ids ), 'posts_per_page' => $count - count( $ids ) ) ) );
		$ids   = array_merge( $ids, $found );
	};
	$tags = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
	if ( $tags ) {
		$more( array( 'tag__in' => $tags ) );
	}
	$cats = array_diff( wp_get_post_categories( $post_id ), array( (int) get_option( 'default_category' ) ) );
	if ( $cats ) {
		$more( array( 'category__in' => $cats ) );
	}
	$more( array() );
	return array_slice( $ids, 0, $count );
}

/** Sources meta: one per line, "title | url" (url optional). */
function sh_article_sources( $post_id ) {
	$out = array();
	foreach ( sh_meta_lines( $post_id, '_sh_sources' ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$url   = '';
		foreach ( $parts as $i => $p ) {
			if ( preg_match( '~^https?://\S+$~i', str_replace( ' ', '%20', $p ) ) ) {
				$url = $p;
				unset( $parts[ $i ] );
			}
		}
		$title = implode( ' — ', array_filter( $parts ) );
		$out[] = array( 'title' => '' !== $title ? $title : $url, 'url' => $url );
	}
	return $out;
}

/** Catalog categories chosen in the article's meta box, as [term, url] pairs. */
function sh_article_related_cats( $post_id ) {
	$out = array();
	foreach ( sh_csv_list( get_post_meta( $post_id, '_sh_related_cats', true ) ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		$link = $term ? get_term_link( $term ) : null;
		if ( $term && ! is_wp_error( $link ) ) {
			$out[] = array( 'term' => $term, 'url' => $link );
		}
	}
	return $out;
}

/** Article search term (?q=) with Arabic letter forms normalized to Persian. */
function sh_article_search_term() {
	if ( ! isset( $_GET['q'] ) || ! is_string( $_GET['q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return '';
	}
	$q = strtr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), array( 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک' ) ); // phpcs:ignore
	return trim( mb_substr( $q, 0, 100 ) );
}

function sh_is_article_listing() {
	return ! is_admin() && ( is_home() || is_category() || is_tag() );
}

/** Breadcrumb trail after "خانه": [ [label, url|null], ... ]. */
function sh_article_breadcrumb_items() {
	$items = array();
	if ( is_singular( 'post' ) ) {
		$items[] = array( 'مقالات', sh_articles_url() );
		$cat     = sh_article_primary_category( get_queried_object_id() );
		if ( $cat ) {
			$items[] = array( $cat->name, get_category_link( $cat ) );
		}
		$items[] = array( get_the_title( get_queried_object_id() ), null );
	} elseif ( is_category() || is_tag() ) {
		$term    = get_queried_object();
		$items[] = array( 'مقالات', sh_articles_url() );
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $anc ) {
			$a       = get_term( $anc, $term->taxonomy );
			$items[] = array( $a->name, get_term_link( $a ) );
		}
		$items[] = array( ( is_tag() ? 'برچسب: ' : '' ) . $term->name, null );
	} else {
		$items[] = array( 'مقالات', null );
	}
	return $items;
}

/* ---------------------------------------------------------------------------
 * Listing query: 9 per page (3-column grid), ?q= search within the current listing
 * ------------------------------------------------------------------------- */

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_home() || $q->is_category() || $q->is_tag() ) ) {
		return;
	}
	$q->set( 'posts_per_page', SH_ARTICLES_PER_PAGE );
	$term = sh_article_search_term();
	if ( '' !== $term ) {
		$q->set( 's', $term );
		$q->set( 'ignore_sticky_posts', true );
	}
} );

/* ---------------------------------------------------------------------------
 * SEO. WordPress core already prints the title tag, the canonical link of single articles and the
 * XML sitemap (published posts, pages and categories only). This adds what core lacks; everything is
 * skipped when a dedicated SEO plugin is active so nothing is printed twice.
 * ------------------------------------------------------------------------- */

function sh_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	return (bool) apply_filters( 'sh_seo_plugin_active', $active );
}

add_filter( 'document_title_parts', function ( $parts ) {
	if ( sh_seo_plugin_active() || ! sh_is_article_listing() ) {
		return $parts;
	}
	if ( is_category() || is_tag() ) {
		$parts['title'] = 'مقالات ' . single_term_title( '', false );
	}
	$term = sh_article_search_term();
	if ( '' !== $term ) {
		$parts['title'] = 'جستجوی «' . $term . '» در ' . $parts['title'];
	}
	if ( isset( $parts['page'] ) ) {
		$parts['page'] = 'صفحه ' . sh_fa_digits( max( 1, (int) get_query_var( 'paged' ) ) );
	}
	return $parts;
} );

function sh_article_meta_description() {
	$brand = sh_opt( 'brand_name', get_bloginfo( 'name' ) );
	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	} elseif ( is_category() || is_tag() ) {
		$term = get_queried_object();
		$text = trim( wp_strip_all_tags( term_description( $term ) ) );
		$text = $text ? $text : 'مقالات «' . $term->name . '» در ' . $brand . ': راهنماهای کاربردی برای انتخاب و خرید تجهیزات خورشیدی کسب‌وکارها.';
	} else {
		$text = 'مقالات و راهنماهای کاربردی ' . $brand . ' درباره انتخاب پنل خورشیدی، اینورتر، باتری و خرید تجهیزات خورشیدی برای کسب‌وکارها.';
	}
	$paged = (int) get_query_var( 'paged' );
	$text  = trim( preg_replace( '/\s+/u', ' ', $text ) );
	return wp_html_excerpt( $text, 158, '…' ) . ( $paged > 1 ? ' (صفحه ' . sh_fa_digits( $paged ) . ')' : '' );
}

/** Canonical URL of a listing page without query arguments (search, tracking). */
function sh_article_listing_canonical() {
	$base  = is_home() ? sh_articles_url() : get_term_link( get_queried_object() );
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 ) {
		$base = user_trailingslashit( trailingslashit( $base ) . $GLOBALS['wp_rewrite']->pagination_base . '/' . $paged, 'paged' );
	}
	return $base;
}

/** Search results and empty listings (e.g. a category whose articles are all drafts) are not indexed. */
add_filter( 'wp_robots', function ( $robots ) {
	if ( ! sh_seo_plugin_active() && sh_is_article_listing() && ( '' !== sh_article_search_term() || ! $GLOBALS['wp_query']->found_posts ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

function sh_article_logo_url() {
	if ( has_custom_logo() ) {
		return wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
	}
	$file = '/assets/brand/sonvest-logo.png';
	return file_exists( get_template_directory() . $file ) ? get_template_directory_uri() . $file : '';
}

/** BreadcrumbList JSON-LD from the same trail the page shows. */
function sh_article_breadcrumb_schema( $current_url ) {
	$list = array( array( 'خانه', home_url( '/' ) ) );
	foreach ( sh_article_breadcrumb_items() as $item ) {
		$list[] = array( $item[0], $item[1] ? $item[1] : $current_url );
	}
	$elements = array();
	foreach ( $list as $i => $item ) {
		$elements[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1] );
	}
	return array( '@type' => 'BreadcrumbList', '@id' => $current_url . '#breadcrumb', 'itemListElement' => $elements );
}

/** Open Graph / Twitter card for a published article; the featured image is the shared preview image. */
function sh_article_social_meta( $post, $url, $brand ) {
	$tags = array(
		'og:type'        => 'article',
		'og:locale'      => 'fa_IR',
		'og:site_name'   => $brand,
		'og:title'       => get_the_title( $post ),
		'og:description' => sh_article_meta_description(),
		'og:url'         => $url,
	);
	$img_id = get_post_thumbnail_id( $post );
	$img    = $img_id ? wp_get_attachment_image_src( $img_id, 'full' ) : null;
	if ( $img ) {
		$tags['og:image']        = $img[0];
		$tags['og:image:width']  = $img[1];
		$tags['og:image:height'] = $img[2];
		$tags['og:image:alt']    = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
	}
	foreach ( array_filter( $tags, 'strlen' ) as $property => $content ) {
		echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";
}

add_action( 'wp_head', function () {
	if ( sh_seo_plugin_active() ) {
		return;
	}
	$listing = sh_is_article_listing();
	if ( ! $listing && ! is_singular( 'post' ) ) {
		return;
	}
	echo '<meta name="description" content="' . esc_attr( sh_article_meta_description() ) . '">' . "\n";
	if ( $listing ) {
		$url = sh_article_listing_canonical();
		if ( '' === sh_article_search_term() ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		}
		$graph = array( sh_article_breadcrumb_schema( $url ) );
	} else {
		$post = get_queried_object();
		if ( 'publish' !== $post->post_status ) {
			return; // Previews of drafts carry no structured data.
		}
		$url   = get_permalink( $post );
		$dates = sh_article_dates( $post );
		$cat   = sh_article_primary_category( $post->ID );
		$tags  = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
		$brand = trim( sh_opt( 'brand_name', get_bloginfo( 'name' ) ) . ' ' . sh_opt( 'brand_name_en', '' ) );
		$logo  = sh_article_logo_url();
		$article = array(
			'@type'            => 'Article',
			'@id'              => $url . '#article',
			'headline'         => wp_html_excerpt( get_the_title( $post ), 110 ),
			'description'      => sh_article_meta_description(),
			'datePublished'    => wp_date( DATE_W3C, $dates['published'] ),
			'dateModified'     => wp_date( DATE_W3C, max( $dates['published'], $dates['modified'] ) ),
			'author'           => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ) ),
			'publisher'        => array_filter( array( '@type' => 'Organization', 'name' => $brand, 'url' => home_url( '/' ), 'logo' => $logo ? array( '@type' => 'ImageObject', 'url' => $logo ) : null ) ),
			'mainEntityOfPage' => $url,
			'inLanguage'       => 'fa-IR',
			'articleSection'   => $cat ? $cat->name : null,
			'keywords'         => $tags ? implode( '، ', $tags ) : null,
			'wordCount'        => count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $post->post_content ) ) ) ),
			'breadcrumb'       => array( '@id' => $url . '#breadcrumb' ),
		);
		if ( has_post_thumbnail( $post ) ) {
			$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post ), 'large' );
			if ( $img ) {
				$article['image'] = array( '@type' => 'ImageObject', 'url' => $img[0], 'width' => $img[1], 'height' => $img[2] );
			}
		}
		sh_article_social_meta( $post, $url, $brand );
		$graph = array( array_filter( $article, fn( $v ) => null !== $v ), sh_article_breadcrumb_schema( $url ) );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 5 );

/** The posts page moved from /knowledge/ to /articles/; keep old links working. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( $home && str_starts_with( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	}
	if ( ! preg_match( '~^knowledge(?:/page/(\d+))?$~', $path, $m ) || 'knowledge' === get_post_field( 'post_name', sh_page_id( 'knowledge' ) ) ) {
		return;
	}
	$url = sh_articles_url();
	if ( ! empty( $m[1] ) && (int) $m[1] > 1 ) {
		$url = user_trailingslashit( trailingslashit( $url ) . 'page/' . (int) $m[1], 'paged' );
	}
	$query = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
	wp_safe_redirect( $url . ( $query ? '?' . $query : '' ), 301 );
	exit;
}, 9 );

/* ---------------------------------------------------------------------------
 * Repeatable setup: page, menu item, categories, starter drafts. Never duplicates and never
 * overwrites an article an editor has already touched.
 * ------------------------------------------------------------------------- */

/* Block markup for starter content, so it opens as normal editable blocks in the editor. */
function sh_block_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

function sh_block_heading( $text, $level = 2 ) {
	$attr = 2 === $level ? '' : ' {"level":' . (int) $level . '}';
	return "<!-- wp:heading{$attr} -->\n<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>\n<!-- /wp:heading -->";
}

function sh_block_list( array $items, $ordered = false ) {
	$tag = $ordered ? 'ol' : 'ul';
	$li  = array();
	foreach ( $items as $item ) {
		$li[] = "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->";
	}
	return '<!-- wp:list' . ( $ordered ? ' {"ordered":true}' : '' ) . " -->\n<{$tag} class=\"wp-block-list\">" . implode( "\n\n", $li ) . "</{$tag}>\n<!-- /wp:list -->";
}

function sh_block_table( array $head, array $rows ) {
	$html = '<thead><tr><th>' . implode( '</th><th>', $head ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$html .= '<tr><td>' . implode( '</td><td>', $row ) . '</td></tr>';
	}
	return "<!-- wp:table {\"hasFixedLayout\":false} -->\n<figure class=\"wp-block-table\"><table>{$html}</tbody></table></figure>\n<!-- /wp:table -->";
}

/** {{cat:slug}} and {{page:key|arg=value}} placeholders in starter content become real site URLs. */
function sh_articles_fill_links( $html ) {
	return preg_replace_callback( '~\{\{(cat|page):([a-z0-9_-]+)(?:\|([^}]*))?\}\}~', function ( $m ) {
		if ( 'cat' === $m[1] ) {
			$term = get_term_by( 'slug', $m[2], 'product_cat' );
			$url  = $term ? get_term_link( $term ) : '';
			return esc_url( $term && ! is_wp_error( $url ) ? $url : sh_shop_url() );
		}
		$args = array();
		wp_parse_str( $m[3] ?? '', $args );
		return esc_url( sh_page_url( $m[2], $args ) );
	}, $html );
}

/** Ensure a post category exists (matched by slug). Returns the term id. */
function sh_articles_ensure_category( $slug, $name, &$log ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$res = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
	if ( is_wp_error( $res ) ) {
		$log[] = 'دسته ' . $slug . ' ساخته نشد: ' . $res->get_error_message();
		return 0;
	}
	$log[] = 'دسته ساخته شد: ' . $name;
	return (int) $res['term_id'];
}

/**
 * Starter drafts are development content: they are created only on request ($with_starters, or
 * `wp sh-articles setup --with-starters`), so production setup and plugin activation never bring them back.
 */
function sh_articles_setup( $with_starters = false ) {
	$log = array();

	// 1. Posts page: «مقالات» at /articles/ (formerly «راهنمای خرید» at /knowledge/).
	sh_ensure_pages();
	$page_id = sh_page_id( 'knowledge' );
	$page    = $page_id ? get_post( $page_id ) : null;
	if ( $page ) {
		$update = array();
		if ( 'articles' !== $page->post_name ) {
			$taken = get_page_by_path( 'articles' );
			if ( ! $taken || (int) $taken->ID === $page_id ) {
				$update['post_name'] = 'articles';
			} else {
				$log[] = 'نامک articles قبلاً برای برگه دیگری (شناسه ' . $taken->ID . ') استفاده شده؛ نامک برگه مقالات تغییر نکرد.';
			}
		}
		if ( 'راهنمای خرید' === $page->post_title ) {
			$update['post_title'] = 'مقالات';
		}
		if ( $update ) {
			wp_update_post( array_merge( array( 'ID' => $page_id ), $update ) );
			$log[] = 'برگه نوشته‌ها به «مقالات» در ' . get_permalink( $page_id ) . ' تغییر کرد.';
		}
		if ( (int) get_option( 'page_for_posts' ) !== $page_id && 'page' === get_option( 'show_on_front' ) ) {
			update_option( 'page_for_posts', $page_id );
			$log[] = 'برگه مقالات به‌عنوان برگه نوشته‌ها تنظیم شد.';
		}
	}

	// 2. Primary menu: one «مقالات» item linked to the page (reuses the old «راهنمای خرید» item).
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	$menu_id   = (int) ( $locations['primary'] ?? 0 );
	if ( $menu_id && $page_id && wp_get_nav_menu_object( $menu_id ) ) {
		$found = null;
		foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) as $item ) {
			$is_page = 'post_type' === $item->type && (int) $item->object_id === $page_id;
			$is_url  = 'custom' === $item->type && preg_match( '~/(knowledge|articles)/?$~', untrailingslashit( (string) $item->url ) . '/' );
			if ( $is_page || $is_url || in_array( $item->title, array( 'مقالات', 'راهنمای خرید' ), true ) ) {
				$found = $item;
				break;
			}
		}
		$args = array( 'menu-item-title' => 'مقالات', 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' );
		if ( $found ) {
			if ( 'مقالات' !== $found->title || 'post_type' !== $found->type || (int) $found->object_id !== $page_id ) {
				wp_update_nav_menu_item( $menu_id, $found->ID, array_merge( $args, array( 'menu-item-position' => $found->menu_order, 'menu-item-parent-id' => $found->menu_item_parent ) ) );
				$log[] = 'گزینه منوی اصلی به «مقالات» به‌روزرسانی شد.';
			}
		} else {
			wp_update_nav_menu_item( $menu_id, 0, $args );
			$log[] = 'گزینه «مقالات» به منوی اصلی اضافه شد.';
		}
	}

	// 3 and 4. Categories and (only on request) starter drafts.
	$starters = require SH_CORE_DIR . 'data/articles/starter-articles.php';
	if ( ! $with_starters ) {
		foreach ( $starters as $a ) {
			sh_articles_ensure_category( $a['category'][0], $a['category'][1], $log );
		}
		update_option( 'sh_articles_setup_version', SH_ARTICLES_SETUP_VERSION );
		return $log;
	}
	$author   = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	$author   = $author ? (int) $author[0] : 0;
	$previous = get_current_user_id();
	if ( $author ) {
		wp_set_current_user( $author ); // Starter content contains <bdi> and tables; save it as the administrator would.
	}
	foreach ( $starters as $a ) {
		$cat_id = sh_articles_ensure_category( $a['category'][0], $a['category'][1], $log );
		$exists = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_sh_starter_key', 'meta_value' => $a['key'], 'fields' => 'ids', 'numberposts' => 1, 'suppress_filters' => true ) );
		$trash  = $exists ? array() : get_posts( array( 'post_type' => 'post', 'post_status' => 'trash', 'meta_key' => '_sh_starter_key', 'meta_value' => $a['key'], 'fields' => 'ids', 'numberposts' => 1, 'suppress_filters' => true ) );
		if ( $exists || $trash ) {
			$log[] = 'پیش‌نویس از قبل وجود دارد (بدون تغییر): ' . $a['title'];
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_title'    => $a['title'],
			'post_name'     => $a['slug'],
			'post_excerpt'  => $a['excerpt'],
			'post_content'  => sh_articles_fill_links( implode( "\n\n", $a['blocks'] ) ),
			'post_author'   => $author,
			'post_category' => $cat_id ? array( $cat_id ) : array(),
			'tags_input'    => $a['tags'],
			'meta_input'    => array(
				'_sh_starter_key'  => $a['key'],
				'_sh_sources'      => implode( "\n", $a['sources'] ),
				'_sh_related_cats' => implode( ',', $a['related_cats'] ),
				'_sh_editor_note'  => $a['note'],
			),
		), true );
		$log[] = is_wp_error( $id ) ? 'خطا در ساخت پیش‌نویس «' . $a['title'] . '»: ' . $id->get_error_message() : 'پیش‌نویس ساخته شد (شناسه ' . $id . '): ' . $a['title'];
	}
	wp_set_current_user( $previous );

	update_option( 'sh_articles_setup_version', SH_ARTICLES_SETUP_VERSION );
	return $log;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'sh-articles', new class() {
		/**
		 * Set up the articles section: page, menu item and categories. Safe to repeat.
		 *
		 * [--with-starters]
		 * : Also create the three starter drafts (development content; never needed in production).
		 */
		public function setup( $args = array(), $assoc_args = array() ) {
			foreach ( sh_articles_setup( ! empty( $assoc_args['with-starters'] ) ) as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'Articles setup finished.' );
		}

		/**
		 * Show the articles page, menu item and starter drafts.
		 */
		public function status() {
			WP_CLI::log( 'Articles page: ' . sh_articles_url() . ' (ID ' . sh_page_id( 'knowledge' ) . ', posts page: ' . get_option( 'page_for_posts' ) . ')' );
			$rows = array();
			foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_sh_starter_key', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
				$rows[] = array( 'ID' => $p->ID, 'status' => $p->post_status, 'title' => $p->post_title, 'preview' => add_query_arg( array( 'p' => $p->ID, 'preview' => 'true' ), home_url( '/' ) ) );
			}
			$rows ? WP_CLI\Utils\format_items( 'table', $rows, array( 'ID', 'status', 'title', 'preview' ) ) : WP_CLI::log( 'No starter drafts.' );
			WP_CLI::log( 'Published articles: ' . (int) wp_count_posts( 'post' )->publish );
		}
	} );
}
