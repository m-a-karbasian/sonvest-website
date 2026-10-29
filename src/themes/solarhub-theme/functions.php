<?php
/**
 * SolarHub theme setup. Business logic lives in the SolarHub Core plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'SH_THEME_VERSION', '1.3.0' );
define( 'SH_BRAND_PRIMARY', '#103F3A' );
define( 'SH_BRAND_ACCENT', '#FFB627' );

require_once __DIR__ . '/inc/social-preview.php';

/** The theme renders nothing meaningful without the core plugin; fail gracefully. */
function sh_theme_core_ready() {
	return function_exists( 'sh_opt' ) && class_exists( 'WooCommerce' );
}

add_action( 'admin_notices', function () {
	if ( ! sh_theme_core_ready() && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>پوسته SolarHub به افزونه‌های <strong>WooCommerce</strong> و <strong>SolarHub Core</strong> نیاز دارد. هر دو را فعال کنید.</p></div>';
	}
} );

add_filter( 'template_include', function ( $template ) {
	return sh_theme_core_ready() ? $template : get_template_directory() . '/no-core.php';
}, 99 );

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'solarhub', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 48, 'width' => 200, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 480, 'single_image_width' => 900 ) );
	register_nav_menus( array(
		'primary' => 'منوی اصلی',
		'footer'  => 'منوی پانویس',
	) );
} );

/** Persian-first: the public site is always RTL with Persian language attributes. */
add_filter( 'language_attributes', function ( $output ) {
	if ( is_admin() ) {
		return $output;
	}
	$output = preg_replace( '/\s*dir="[^"]*"/', '', $output );
	$output = preg_replace( '/\s*lang="[^"]*"/', '', $output );
	return trim( 'dir="rtl" lang="fa-IR" ' . $output );
} );

add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'has-mobile-bar';
	if ( function_exists( 'sh_is_demo' ) && sh_is_demo() ) {
		$classes[] = 'sh-demo';
	}
	return $classes;
} );

add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_filter( 'woocommerce_show_page_title', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	$dir = get_template_directory();
	if ( file_exists( $dir . '/assets/fonts/Vazirmatn[wght].woff2' ) ) {
		// Self-hosted variable fonts (SIL OFL, licenses alongside). Manrope covers Latin only, so
		// Persian script and Persian digits always render in Vazirmatn.
		$face = '@font-face{font-family:"Vazirmatn";src:url("' . esc_url( $uri . '/assets/fonts/Vazirmatn[wght].woff2' ) . '") format("woff2");font-weight:100 900;font-display:swap;}';
		if ( file_exists( $dir . '/assets/fonts/Manrope[wght].woff2' ) ) {
			$face .= '@font-face{font-family:"Manrope";src:url("' . esc_url( $uri . '/assets/fonts/Manrope[wght].woff2' ) . '") format("woff2");font-weight:200 800;font-display:swap;unicode-range:U+0021-007E,U+00A1-00FF,U+0131,U+0152-0153,U+02C6,U+02DA,U+02DC,U+2013-2014,U+2018-201E,U+2022,U+2026,U+20AC,U+2122;}';
		}
		wp_register_style( 'sh-font', false, array(), SH_THEME_VERSION );
		wp_enqueue_style( 'sh-font' );
		wp_add_inline_style( 'sh-font', $face );
	} elseif ( ! function_exists( 'sh_opt' ) || sh_opt( 'remote_fonts' ) ) {
		wp_enqueue_style( 'sh-font', 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Vazirmatn:wght@400;600;700&display=swap', array(), null );
	}
	wp_enqueue_style( 'sh-main', $uri . '/assets/css/main.css', array(), SH_THEME_VERSION );
	wp_enqueue_style( 'sh-print', $uri . '/assets/css/print.css', array( 'sh-main' ), SH_THEME_VERSION, 'print' );

	if ( ! sh_theme_core_ready() ) {
		return;
	}
	// main.css carries the SONVEST palette and its documented interaction shades; only emit
	// overrides when an administrator has chosen different colors in settings.
	$primary = sanitize_hex_color( sh_opt( 'color_primary' ) ) ?: SH_BRAND_PRIMARY;
	$accent  = sanitize_hex_color( sh_opt( 'color_accent' ) ) ?: SH_BRAND_ACCENT;
	$vars    = '';
	if ( 0 !== strcasecmp( $primary, SH_BRAND_PRIMARY ) ) {
		$vars .= '--sh-navy:' . $primary . ';--sh-blue:' . $primary . ';--sh-info:' . $primary . ';--sh-teal-hover:color-mix(in srgb,' . $primary . ' 85%,#fff);--sh-navy-deep:color-mix(in srgb,' . $primary . ' 75%,#000);--sh-blue-hover:color-mix(in srgb,' . $primary . ' 75%,#000);';
	}
	if ( 0 !== strcasecmp( $accent, SH_BRAND_ACCENT ) ) {
		$vars .= '--sh-yellow:' . $accent . ';--sh-yellow-hover:color-mix(in srgb,' . $accent . ' 88%,#000);--sh-yellow-active:color-mix(in srgb,' . $accent . ' 80%,#000);';
	}
	if ( $vars ) {
		wp_add_inline_style( 'sh-main', ':root{' . $vars . '}' );
	}

	wp_enqueue_script( 'sh-app', $uri . '/assets/js/app.js', array(), SH_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'sh-app', 'window.SH=' . wp_json_encode( array(
		'rest'       => esc_url_raw( rest_url( 'solarhub/v1/' ) ),
		'nonce'      => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'loggedIn'   => is_user_logged_in(),
		'demo'       => sh_is_demo(),
		'datalayer'  => (bool) sh_opt( 'datalayer' ),
		'maxUploadMb' => (int) sh_opt( 'upload_max_mb', 8 ),
		'cats'       => sh_theme_category_links(),
		'missingImg' => sh_missing_image_url(),
		'pages'      => array(
			'quote'   => sh_page_url( 'quote' ),
			'compare' => sh_page_url( 'compare' ),
			'guide'   => sh_page_url( 'guide' ),
			'shop'    => sh_shop_url(),
		),
	) ) . ';', 'before' );

	if ( is_page_template( 'page-templates/guide.php' ) ) {
		wp_enqueue_script( 'sh-guide', $uri . '/assets/js/guide.js', array( 'sh-app' ), SH_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	if ( is_page_template( 'page-templates/estimator.php' ) ) {
		wp_enqueue_script( 'sh-estimator', $uri . '/assets/js/estimator.js', array( 'sh-app' ), SH_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	if ( is_singular( 'sh_project' ) && sh_is_hypothetical_case( get_queried_object_id() ) ) {
		wp_enqueue_script( 'sh-case-calc', $uri . '/assets/js/case-calc.js', array(), SH_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
} );

/**
 * Category tile image: a published product image from the category (incl. subcategories), else the category
 * image (e.g. a representative illustration), else an icon.
 */
function sh_theme_category_image( $term ) {
	$ids = wc_get_products( array( 'status' => 'publish', 'limit' => 12, 'category' => array( $term->slug ), 'return' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
	foreach ( $ids as $pid ) {
		$img = get_post_thumbnail_id( $pid );
		if ( $img ) {
			return wp_get_attachment_image_url( $img, 'thumbnail' );
		}
	}
	$cat_img = function_exists( 'sh_category_image_ids' ) ? sh_category_image_ids( $term ) : array();
	if ( $cat_img ) {
		return wp_get_attachment_image_url( $cat_img[0], 'thumbnail' );
	}
	return sh_placeholder_svg_url( sh_term_schema_key( $term ) );
}

/** Schema category slug => archive URL, for links built in JavaScript. */
function sh_theme_category_links() {
	$out = array();
	foreach ( array_keys( sh_category_schemas() ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		// Parent categories (e.g. inverters) hold products only in subcategories, so check products directly.
		if ( $term && wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'return' => 'ids', 'category' => array( $slug ) ) ) ) {
			$out[ $slug ] = get_term_link( $term );
		}
	}
	return (object) $out;
}

/** Resource hints for Google Fonts when used. */
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation && wp_style_is( 'sh-font', 'enqueued' ) && ! file_exists( get_template_directory() . '/assets/fonts/Vazirmatn[wght].woff2' ) ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

/** Default navigation when no menu is assigned: the brief's main navigation. */
function sh_default_nav_items() {
	return array(
		array( 'محصولات', sh_shop_url() ),
		array( 'راهکارها', get_post_type_archive_link( 'sh_solution' ) ),
		sh_opt( 'projects_enabled' ) ? array( 'پروژه‌ها', get_post_type_archive_link( 'sh_project' ) ) : null,
		array( 'خدمات', sh_page_url( 'services' ) ),
		array( 'مقالات', sh_page_url( 'knowledge' ) ),
		array( 'درباره ما', sh_page_url( 'about' ) ),
	);
}

function sh_render_nav( $location, $class = '' ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array( 'theme_location' => $location, 'container' => false, 'menu_class' => $class, 'depth' => 1 ) );
		return;
	}
	$current = home_url( add_query_arg( array() ) );
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( array_filter( sh_default_nav_items() ) as $item ) {
		if ( ! $item[1] ) {
			continue;
		}
		$is = untrailingslashit( strtok( $current, '?' ) ) === untrailingslashit( $item[1] );
		echo '<li><a href="' . esc_url( $item[1] ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '>' . esc_html( $item[0] ) . '</a></li>';
	}
	echo '</ul>';
}

/* ---------------------------------------------------------------------------
 * Shared template helpers
 * ------------------------------------------------------------------------- */

function sh_brand_name() {
	return sh_opt( 'brand_name', get_bloginfo( 'name' ) );
}

/** Accessible name for logo images: Persian and Latin brand names. */
function sh_brand_label() {
	return trim( sh_brand_name() . ' ' . sh_opt( 'brand_name_en', '' ) );
}

/** SONVEST logo <img>. $variant: '' (color, light backgrounds), 'white' (teal backgrounds) or 'mono'. */
function sh_brand_logo( $variant = '', $class = '' ) {
	$sizes = array( '' => array( 338, 360 ), 'white' => array( 302, 360 ), 'mono' => array( 279, 320 ) );
	$file  = 'sonvest-logo' . ( $variant ? '-' . $variant : '' ) . '.png';
	return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( get_template_directory_uri() . '/assets/brand/' . $file ) . '" width="' . (int) $sizes[ $variant ][0] . '" height="' . (int) $sizes[ $variant ][1] . '" alt="' . esc_attr( sh_brand_label() ) . '">';
}

/** Favicons and mobile icons from the brand symbol, unless a Site Icon is set in the Customizer. */
add_action( 'wp_head', function () {
	echo '<meta name="theme-color" content="' . esc_attr( SH_BRAND_PRIMARY ) . '">' . "\n";
	if ( has_site_icon() ) {
		return;
	}
	$b = get_template_directory_uri() . '/assets/brand/';
	echo '<link rel="icon" href="' . esc_url( $b . 'favicon.ico' ) . '" sizes="48x48">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $b . 'sonvest-icon-32.png' ) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( $b . 'sonvest-icon-192.png' ) . '">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $b . 'sonvest-apple-touch-icon.png' ) . '">' . "\n";
}, 2 );

/** Product image or the labeled category placeholder. Returns [html, is_placeholder]. */
function sh_product_image_html( $product, $size = 'woocommerce_thumbnail', $attrs = array() ) {
	$img_id = $product->get_image_id();
	if ( $img_id ) {
		// Alt text: product-specific when set (shared family images), else the attachment's; data-sh-img enables the error fallback.
		$alt = (string) get_post_meta( $product->get_id(), '_sh_image_alt', true );
		if ( $alt ) {
			$attrs['alt'] = $alt;
		}
		return array( wp_get_attachment_image( $img_id, $size, false, array_merge( array( 'loading' => 'lazy', 'decoding' => 'async', 'data-sh-img' => '1', 'sizes' => '(max-width: 600px) 92vw, (max-width: 1100px) 45vw, 300px' ), $attrs ) ), false );
	}
	return array( '<img src="' . esc_url( sh_missing_image_url() ) . '" width="480" height="480" loading="lazy" alt="تصویر تأییدشده‌ای برای ' . esc_attr( $product->get_name() ) . ' در دسترس نیست">', true );
}

/** Small originals (flagged _sh_display_natural on import) are shown at most at their natural size, never enlarged. */
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
	if ( get_post_meta( $attachment->ID, '_sh_display_natural', true ) ) {
		unset( $attr['srcset'], $attr['sizes'] ); // A w-descriptor would let the browser stretch the file to the slot width.
		$attr['class'] = trim( ( $attr['class'] ?? '' ) . ' sh-img-natural' );
	}
	return $attr;
}, 10, 2 );

/**
 * Article image: the featured image at its own aspect ratio (never cropped or enlarged), or the branded
 * fallback. $loading: 'lazy' below the fold, 'eager' for the first visible row, 'high' for the article hero.
 */
function sh_article_image_html( $post_id, $size = 'medium_large', $loading = 'lazy', $sizes = '(max-width: 600px) 92vw, (max-width: 1100px) 45vw, 380px' ) {
	$img_id = get_post_thumbnail_id( $post_id );
	$attrs  = array( 'loading' => 'lazy', 'decoding' => 'async' );
	if ( 'lazy' !== $loading ) {
		$attrs = array( 'loading' => 'eager', 'decoding' => 'async' );
		if ( 'high' === $loading ) {
			$attrs['fetchpriority'] = 'high';
		}
	}
	if ( $img_id && wp_get_attachment_image_src( $img_id, $size ) ) {
		$alt = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
		$attrs['alt']   = '' !== $alt ? $alt : 'تصویر مقاله «' . get_the_title( $post_id ) . '»';
		$attrs['sizes'] = $sizes;
		return wp_get_attachment_image( $img_id, $size, false, $attrs );
	}
	// Decorative: the article title is always next to it.
	return '<img class="article-fallback" src="' . esc_url( get_template_directory_uri() . '/assets/img/article-fallback.svg' ) . '" width="1200" height="675" alt="" loading="' . esc_attr( $attrs['loading'] ) . '" decoding="async">';
}

/** Article card for listings and related articles. $heading: h2 in listings, h3 under a section heading. */
function sh_article_card( $post_id, $heading = 'h2', $loading = 'lazy' ) {
	$url     = get_permalink( $post_id );
	$cat     = sh_article_primary_category( $post_id );
	$dates   = sh_article_dates( $post_id );
	$minutes = sh_article_reading_minutes( $post_id );
	$excerpt = wp_trim_words( get_the_excerpt( $post_id ), 28, '…' );
	?>
	<article class="article-card card">
		<a class="ac-media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo sh_article_image_html( $post_id, 'medium_large', $loading ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<div class="ac-body">
			<?php if ( $cat ) : ?><span class="ac-cat"><?php echo esc_html( $cat->name ); ?></span><?php endif; ?>
			<<?php echo esc_attr( $heading ); ?> class="ac-title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></<?php echo esc_attr( $heading ); ?>>
			<?php if ( $excerpt ) : ?><p class="ac-excerpt"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
			<p class="ac-meta">
				<?php echo sh_icon( 'clock' ); // phpcs:ignore ?>
				<time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $dates['published'] ) ); ?>"><?php echo esc_html( sh_jdate( $dates['published'] ) ); ?></time>
				<span aria-hidden="true">·</span>
				<span><?php echo esc_html( sh_fa_digits( $minutes ) ); ?> دقیقه مطالعه</span>
				<?php if ( sh_is_demo_record( $post_id ) ) : ?><span class="demo-tag">نمونه</span><?php endif; ?>
			</p>
		</div>
	</article>
	<?php
}

/**
 * Project / case-study card for the homepage, the projects archive and solution pages. Hypothetical cases carry
 * the «مطالعه موردی فرضی» badge; their capacity is labeled as proposed, never as installed.
 */
function sh_project_card( $post_id, $heading = 'h3', $loading = 'lazy' ) {
	$url  = get_permalink( $post_id );
	$hypo = function_exists( 'sh_is_hypothetical_case' ) && sh_is_hypothetical_case( $post_id );
	$inds = get_the_terms( $post_id, 'sh_industry' );
	$sector    = get_post_meta( $post_id, '_sh_sector', true ) ?: ( $inds && ! is_wp_error( $inds ) ? $inds[0]->name : '' );
	$objective = (string) get_post_meta( $post_id, '_sh_objective', true );
	$cap       = get_post_meta( $post_id, '_sh_capacity_kwp', true );
	$cap_text  = (string) get_post_meta( $post_id, '_sh_capacity_label', true ) ?: ( $cap ? sh_num( $cap, 1 ) . ' kWp' : '' );
	?>
	<article class="article-card card project-card">
		<?php if ( has_post_thumbnail( $post_id ) ) : ?>
			<a class="ac-media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo sh_article_image_html( $post_id, 'medium_large', $loading ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php if ( $hypo ) : ?><span class="img-badge"><?php echo esc_html( SH_CASE_CAPTION ); ?></span><?php endif; ?></a>
		<?php endif; ?>
		<div class="ac-body">
			<p class="pc-tags">
				<?php if ( $hypo ) : ?><span class="case-badge"><?php echo esc_html( SH_CASE_BADGE ); ?></span>
				<?php elseif ( sh_is_demo_record( $post_id ) ) : ?><span class="demo-tag">نمونه آموزشی — پروژه واقعی نیست</span><?php endif; ?>
				<?php if ( $sector ) : ?><span class="ac-cat"><?php echo esc_html( $sector ); ?></span><?php endif; ?>
			</p>
			<<?php echo esc_attr( $heading ); ?> class="ac-title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></<?php echo esc_attr( $heading ); ?>>
			<dl class="pc-facts">
				<?php if ( $objective ) : ?><dt>هدف اصلی</dt><dd><?php echo esc_html( $objective ); ?></dd><?php endif; ?>
				<?php if ( $cap_text ) : ?><dt><?php echo $hypo ? 'ظرفیت پیشنهادی' : 'ظرفیت'; ?></dt><dd><?php echo esc_html( $cap_text ); ?></dd><?php endif; ?>
				<?php if ( ! $hypo && get_post_meta( $post_id, '_sh_service_type', true ) ) : ?><dt>نوع خدمت</dt><dd><?php echo esc_html( sh_project_service_types()[ get_post_meta( $post_id, '_sh_service_type', true ) ] ?? '' ); ?></dd><?php endif; ?>
			</dl>
			<a class="more" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'مشاهده جزئیات: ' . get_the_title( $post_id ) ); ?>"><?php echo $hypo ? 'مشاهده فرض‌ها و محاسبات' : 'مشاهده جزئیات'; ?> <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
	</article>
	<?php
}

/**
 * Product card used in catalog, home, related products and solutions.
 */
function sh_product_card( $product ) {
	$product = is_object( $product ) ? $product : wc_get_product( $product );
	if ( ! $product ) {
		return;
	}
	$id     = $product->get_id();
	$brand  = sh_product_brand( $id );
	$ref    = function_exists( 'sh_product_public_ref' ) ? sh_product_public_ref( $id ) : sh_product_ref( $id );
	$badge  = sh_product_image_badge( $id );
	$supply = sh_product_supply( $id );
	$url    = get_permalink( $id );
	$min    = max( 1, (int) get_post_meta( $id, '_sh_min_order', true ) );
	list( $img ) = sh_product_image_html( $product );
	?>
	<article class="product-card">
		<a class="pc-media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php if ( $badge ) : ?><span class="img-badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?></a>
		<div class="pc-body">
			<div class="pc-brand">
				<?php if ( $brand ) : ?><span><?php echo sh_ltr( $brand->name ); // phpcs:ignore ?></span><?php endif; ?>
				<?php if ( $ref ) : ?><span class="pc-model" title="مدل"><?php echo sh_ltr( $ref ); // phpcs:ignore ?></span><?php endif; ?>
			</div>
			<h3 class="pc-title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
			<?php
			$specs = array_filter( sh_card_specs( $id ), fn( $s ) => '' !== $s['text'] );
			if ( ! $specs && function_exists( 'sh_product_source_specs' ) && ! sh_product_has_open_conflict( $id ) ) {
				// Imported products without structured values: first source rows, as written by the source.
				foreach ( array_merge( ...array_values( sh_product_source_specs( $id ) ?: array( array() ) ) ) as $row ) {
					if ( count( $specs ) < 3 && ! in_array( $row['name'], array( 'طول', 'عرض', 'ارتفاع', 'ضخامت' ), true ) ) {
						$specs[] = array( 'label' => $row['name'], 'html' => sh_src_value_html( $row['value'] ), 'text' => $row['value'] );
					}
				}
			}
			?>
			<?php if ( ! $specs ) : ?><p class="pc-nospec">مشخصات فنی در دست تأیید</p><?php endif; ?>
			<?php if ( $specs ) : ?>
				<dl class="pc-specs">
					<?php foreach ( $specs as $s ) : ?>
						<div><dt><?php echo esc_html( $s['label'] ); ?></dt><dd><?php echo $s['html']; // phpcs:ignore ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<div class="pc-foot">
				<div><?php echo sh_supply_badge( $supply ); // phpcs:ignore ?></div>
				<?php echo sh_price_html( $id, 'card' ); // phpcs:ignore ?>
			</div>
		</div>
		<div class="pc-actions">
			<a class="btn btn-secondary btn-sm" href="<?php echo esc_url( $url ); ?>">جزئیات<span class="screen-reader-text"> <?php echo esc_html( $product->get_name() ); ?></span></a>
			<?php if ( 'unavailable' === $supply ) : ?>
				<a class="btn btn-secondary btn-sm" href="<?php echo esc_url( $url . '#restock' ); ?>">خبرم کن</a>
			<?php else : ?>
				<button type="button" class="btn btn-primary btn-sm" data-sh-add="<?php echo esc_attr( $id ); ?>" data-qty="<?php echo esc_attr( $min ); ?>" data-name="<?php echo esc_attr( $product->get_name() ); ?>">افزودن به استعلام</button>
			<?php endif; ?>
			<label class="check pc-compare"><input type="checkbox" data-sh-compare="<?php echo esc_attr( $id ); ?>" data-cat="<?php echo esc_attr( sh_product_schema_key( $id ) ); ?>"> افزودن به مقایسه</label>
		</div>
	</article>
	<?php
}

/** Shared contact fields for request forms. $opts: city(bool), company(bool), email(bool), contact_time(bool), required_city(bool). */
function sh_contact_fields( $opts = array(), $prefix = 'f' ) {
	$opts = wp_parse_args( $opts, array( 'city' => true, 'city_required' => true, 'company' => true, 'email' => true, 'contact_time' => false ) );
	$user = wp_get_current_user();
	$name = $user && $user->ID ? $user->display_name : '';
	?>
	<div class="form-grid">
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-name">نام و نام خانوادگی <span class="required-mark" aria-hidden="true">*</span></label>
			<input id="<?php echo esc_attr( $prefix ); ?>-name" name="name" type="text" autocomplete="name" required value="<?php echo esc_attr( $name ); ?>">
			<span class="field-error" data-error-for="name"></span>
		</div>
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-phone">شماره تماس <span class="required-mark" aria-hidden="true">*</span></label>
			<input id="<?php echo esc_attr( $prefix ); ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required dir="ltr" aria-describedby="<?php echo esc_attr( $prefix ); ?>-phone-help">
			<span class="help" id="<?php echo esc_attr( $prefix ); ?>-phone-help">موبایل یا ثابت با کد شهر؛ ارقام فارسی یا انگلیسی پذیرفته می‌شود.</span>
			<span class="field-error" data-error-for="phone"></span>
		</div>
		<?php if ( $opts['company'] ) : ?>
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-company">نام شرکت یا کسب‌وکار <span class="optional">(اختیاری)</span></label>
			<input id="<?php echo esc_attr( $prefix ); ?>-company" name="company" type="text" autocomplete="organization">
		</div>
		<?php endif; ?>
		<?php if ( $opts['city'] ) : ?>
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-city"><?php echo esc_html( $opts['city_label'] ?? 'شهر مقصد' ); ?> <?php echo $opts['city_required'] ? '<span class="required-mark" aria-hidden="true">*</span>' : '<span class="optional">(اختیاری)</span>'; ?></label>
			<input id="<?php echo esc_attr( $prefix ); ?>-city" name="city" type="text" autocomplete="address-level2" <?php echo $opts['city_required'] ? 'required' : ''; ?>>
			<span class="field-error" data-error-for="city"></span>
		</div>
		<?php endif; ?>
		<?php if ( $opts['email'] ) : ?>
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-email">ایمیل <span class="optional">(اختیاری)</span></label>
			<input id="<?php echo esc_attr( $prefix ); ?>-email" name="email" type="email" autocomplete="email" dir="ltr" value="<?php echo esc_attr( $user && $user->ID ? $user->user_email : '' ); ?>">
			<span class="field-error" data-error-for="email"></span>
		</div>
		<?php endif; ?>
		<?php if ( $opts['contact_time'] ) : ?>
		<div class="field">
			<label for="<?php echo esc_attr( $prefix ); ?>-time">زمان مناسب تماس <span class="optional">(اختیاری)</span></label>
			<select id="<?php echo esc_attr( $prefix ); ?>-time" name="contact_time">
				<option value="">فرقی نمی‌کند</option>
				<option>صبح (۹ تا ۱۲)</option>
				<option>ظهر (۱۲ تا ۱۵)</option>
				<option>عصر (۱۵ تا ۱۸)</option>
			</select>
		</div>
		<?php endif; ?>
	</div>
	<?php
}

/** Consent checkbox, honeypot and form error summary placeholder. */
function sh_form_footer_fields( $prefix = 'f' ) {
	?>
	<div class="field">
		<label class="check"><input type="checkbox" name="consent" value="1" required> <span>با <a href="<?php echo esc_url( sh_page_url( 'privacy' ) ); ?>" target="_blank">شرایط حریم خصوصی</a> موافقم و اطلاعاتم فقط برای بررسی همین درخواست استفاده می‌شود.</span></label>
		<span class="field-error" data-error-for="consent"></span>
	</div>
	<div class="hp-field" aria-hidden="true"><label for="<?php echo esc_attr( $prefix ); ?>-website">وب‌سایت</label><input id="<?php echo esc_attr( $prefix ); ?>-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
	<?php
}

function sh_form_error_summary() {
	echo '<div class="alert alert-error error-summary" role="alert" tabindex="-1" data-error-summary hidden></div>';
}

/** Upload field with constraints explained before upload. */
function sh_upload_field( $name, $context, $label, $multiple = false, $prefix = 'f' ) {
	$id = $prefix . '-' . $name;
	?>
	<div class="field">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?> <span class="optional">(اختیاری)</span></label>
		<div class="upload">
			<input id="<?php echo esc_attr( $id ); ?>" type="file" name="<?php echo esc_attr( $name . ( $multiple ? '[]' : '' ) ); ?>" accept="<?php echo esc_attr( sh_upload_accept( $context ) ); ?>" <?php echo $multiple ? 'multiple' : ''; ?> aria-describedby="<?php echo esc_attr( $id ); ?>-help" data-max-files="5">
			<span class="help" id="<?php echo esc_attr( $id ); ?>-help"><?php echo esc_html( sh_upload_hint( $context ) ); ?> فایل‌ها فقط در اختیار کارشناسان مجاز قرار می‌گیرند.</span>
		</div>
		<span class="field-error" data-error-for="<?php echo esc_attr( $name ); ?>"></span>
	</div>
	<?php
}

/** Render a section of FAQ items. */
function sh_faq_items() {
	return array(
		array( 'آیا ثبت استعلام به معنی خرید قطعی یا رزرو کالاست؟', 'خیر. ثبت استعلام فقط درخواست بررسی است. قیمت، موجودی و زمان تحویل در پیش‌فاکتور اعلام می‌شود و تا تأیید نهایی، کالایی رزرو نمی‌شود.' ),
		array( 'قیمت‌های سایت قطعی هستند؟', 'هر قیمت با واحد پول، مبنا (مثلاً هر عدد یا هر وات)، تاریخ به‌روزرسانی و قطعی یا تقریبی بودن نمایش داده می‌شود. قیمت منقضی‌شده نمایش داده نمی‌شود و نیازمند استعلام است.' ),
		array( 'با خرید پنل، در قطعی برق هم برق خواهم داشت؟', 'نه لزوماً. سیستم متصل به شبکه در قطعی برای ایمنی خاموش می‌شود. برای برق پشتیبان به اینورتر هیبرید یا مستقل و باتری با ظرفیت مناسب نیاز است.' ),
		array( 'برای استعلام به اطلاعات حقوقی و مالیاتی نیاز است؟', 'برای استعلام اولیه نه. نام، شماره تماس و شهر مقصد کافی است. اطلاعات حقوقی هنگام صدور پیش‌فاکتور رسمی درخواست می‌شود.' ),
		array( 'می‌توانم فهرست خرید را یکجا بفرستم؟', 'بله. در سبد استعلام می‌توانید فایل فهرست خرید (اکسل، CSV، PDF یا تصویر) را بارگذاری کنید یا فایل CSV را برای افزودن خودکار اقلام وارد کنید.' ),
		array( 'گارانتی محصولات چگونه است؟', 'گارانتی محصول و گارانتی عملکرد جداگانه در صفحه هر مدل آمده است: ارائه‌دهنده، مدت، شرایط، موارد خارج از پوشش و روند درخواست.' ),
	);
}

/** Phase-agnostic small helper: "next action" CTA for a solution form route. */
function sh_route_cta( $route ) {
	switch ( $route ) {
		case 'wholesale':
			return array( 'ثبت درخواست خرید عمده', sh_page_url( 'wholesale' ) . '#wholesale-form' );
		case 'quote':
			return array( 'رفتن به سبد استعلام', sh_page_url( 'quote' ) );
		case 'backup':
			return array( 'بررسی نیاز برق پشتیبان', sh_page_url( 'guide', array( 'objective' => 'backup' ) ) );
		default:
			return array( 'بررسی نیاز کسب‌وکار', sh_page_url( 'guide' ) );
	}
}
