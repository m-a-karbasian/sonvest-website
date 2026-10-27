<?php
/**
 * Catalog, category, brand and product search results.
 *
 * @version 8.6.0
 */
defined( 'ABSPATH' ) || exit;
get_header();

global $wp_query;
$ctx     = sh_catalog_context();
$defs    = sh_catalog_filter_defs( $ctx );
$active  = sh_catalog_active( $defs );
$sorts   = sh_catalog_sort_options( $ctx );
$sort    = sh_catalog_current_sort( $ctx );
$search  = get_search_query();
$base    = is_search() ? add_query_arg( array( 's' => $search, 'post_type' => 'product' ), home_url( '/' ) ) : ( $ctx['term'] ? get_term_link( $ctx['term'] ) : ( is_tax() ? get_term_link( get_queried_object() ) : sh_shop_url() ) );
$base    = remove_query_arg( 'paged', $base );
$found   = (int) $wp_query->found_posts;
$title   = $search ? 'نتایج جستجو برای «' . $search . '»' : ( is_tax() ? single_term_title( '', false ) : 'محصولات' );
$crumbs  = array( array( 'محصولات', sh_shop_url() ) );
if ( is_tax() ) {
	$crumbs[] = array( single_term_title( '', false ), null );
} elseif ( $search ) {
	$crumbs[] = array( 'جستجو', null );
}

/** Build URL for current filters plus/minus a change. */
$filter_url = function ( $remove_param = null, $remove_value = null ) use ( $active, $base, $sort ) {
	$args = array();
	foreach ( $active as $p => $vals ) {
		if ( $p === $remove_param ) {
			$vals = null === $remove_value ? array() : array_values( array_diff( $vals, array( $remove_value ) ) );
		}
		if ( $vals ) {
			$args[ $p ] = $vals;
		}
	}
	if ( $sort ) {
		$args['sort'] = $sort;
	}
	return add_query_arg( $args, $base );
};

$render_filters = function ( $suffix ) use ( $defs, $active, $search, $sort, $base ) {
	?>
	<form method="get" action="<?php echo esc_url( strtok( $base, '?' ) ); ?>" class="filters-form" data-sh-filters>
		<?php if ( $search ) : ?>
			<input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>"><input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<input type="hidden" name="sort" value="<?php echo esc_attr( $sort ); ?>">
		<?php foreach ( $defs as $param => $def ) : ?>
			<fieldset class="filter-group">
				<legend><?php echo esc_html( $def['label'] ); ?></legend>
				<?php foreach ( $def['options'] as $val => $label ) :
					$checked = in_array( (string) $val, $active[ $param ] ?? array(), true );
					$fid     = 'f-' . $suffix . '-' . $param . '-' . sanitize_title( $val );
					?>
					<label class="check" for="<?php echo esc_attr( $fid ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $fid ); ?>" name="<?php echo esc_attr( $param ); ?>[]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $checked ); ?>>
						<span><?php echo preg_match( '/[\x{0600}-\x{06FF}]/u', $label ) ? esc_html( $label ) : sh_ltr( $label ); // phpcs:ignore ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php endforeach; ?>
		<div class="btn-row" style="margin-top:14px">
			<button type="submit" class="btn btn-blue btn-sm">اعمال فیلترها</button>
			<?php if ( $active ) : ?><a class="btn btn-ghost btn-sm" href="<?php echo esc_url( add_query_arg( $search ? array( 's' => $search, 'post_type' => 'product' ) : array(), strtok( $base, '?' ) ) ); ?>">پاک کردن همه</a><?php endif; ?>
		</div>
	</form>
	<?php
};
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( $crumbs ); // phpcs:ignore ?>
	<?php
	// Category image(s) beside the title; representative illustrations carry the «تصویر نمایشی محصول» caption.
	$cat_imgs = is_tax( 'product_cat' ) && ! $search && function_exists( 'sh_category_image_ids' ) ? sh_category_image_ids( get_queried_object() ) : array();
	?>
	<header class="page-head<?php echo $cat_imgs ? ' has-cat-media' : ''; ?>" style="padding-top:0">
		<div class="page-head-text">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( is_tax() && term_description() ) : ?>
				<div class="lead"><?php echo wp_kses_post( term_description() ); ?></div>
			<?php elseif ( ! $search && ! is_tax() ) : ?>
				<p class="lead">مدل دقیق، مشخصات کلیدی، وضعیت تأمین و وضعیت قیمت هر محصول. برای فیلترهای تخصصی هر دسته، ابتدا دسته را انتخاب کنید.</p>
			<?php endif; ?>
		</div>
		<?php if ( $cat_imgs ) : ?>
			<figure class="cat-media">
				<div class="cat-media-imgs">
					<?php foreach ( $cat_imgs as $img_id ) : ?>
						<?php echo wp_get_attachment_image( $img_id, 'medium', false, array( 'loading' => 'eager', 'decoding' => 'async', 'sizes' => '(max-width: 600px) 112px, 168px' ) ); // phpcs:ignore ?>
					<?php endforeach; ?>
				</div>
				<?php if ( count( array_filter( $cat_imgs, 'sh_is_illustration' ) ) === count( $cat_imgs ) ) : ?>
					<figcaption class="img-caption"><?php echo sh_icon( 'info' ); // phpcs:ignore ?> تصویر نمایشی محصول</figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</header>

	<?php
	// Subcategory navigation (e.g. on-grid / off-grid / hybrid inverters) with a one-line explanation each.
	if ( is_tax( 'product_cat' ) ) :
		$cur        = get_queried_object();
		$nav_parent = get_term_children( $cur->term_id, 'product_cat' ) ? $cur : ( $cur->parent ? get_term( $cur->parent, 'product_cat' ) : null );
		$children   = $nav_parent ? get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $nav_parent->term_id, 'hide_empty' => true ) ) : array();
		if ( $children && ! is_wp_error( $children ) ) : ?>
			<nav class="subcat-nav" aria-label="زیرگروه‌های <?php echo esc_attr( $nav_parent->name ); ?>">
				<a class="card" href="<?php echo esc_url( get_term_link( $nav_parent ) ); ?>" <?php echo $cur->term_id === $nav_parent->term_id ? 'aria-current="page"' : ''; ?>><strong>همه <?php echo esc_html( $nav_parent->name ); ?>‌ها</strong><span><?php echo esc_html( sh_fa_digits( $nav_parent->count + array_sum( wp_list_pluck( $children, 'count' ) ) ) ); ?> مدل</span></a>
				<?php foreach ( $children as $ch ) : ?>
					<a class="card" href="<?php echo esc_url( get_term_link( $ch ) ); ?>" <?php echo $cur->term_id === $ch->term_id ? 'aria-current="page"' : ''; ?>><strong><?php echo esc_html( $ch->name ); ?> (<?php echo esc_html( sh_fa_digits( $ch->count ) ); ?>)</strong><span><?php echo esc_html( $ch->description ); ?></span></a>
				<?php endforeach; ?>
			</nav>
		<?php endif;
	endif;
	?>

	<?php if ( ! is_tax() && ! $search ) :
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'pad_counts' => true, 'parent' => 0, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( $cats && ! is_wp_error( $cats ) ) : ?>
			<nav class="tabs-nav" aria-label="دسته‌های محصولات">
				<a href="<?php echo esc_url( sh_shop_url() ); ?>" aria-current="page">همه</a>
				<?php foreach ( $cats as $c ) : ?><a href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
			</nav>
		<?php endif;
	endif; ?>

	<div class="catalog">
		<aside class="filters-aside" aria-label="فیلترها">
			<?php $render_filters( 'a' ); ?>
		</aside>

		<div class="catalog-main">
			<div class="compare-bar" data-sh-compare-bar role="status"></div>
			<div class="catalog-toolbar">
				<span class="result-count" role="status"<?php echo $search ? ' data-sh-search-results="' . esc_attr( $found ) . '"' : ''; ?>><?php echo esc_html( sh_fa_digits( $found ) ); ?> محصول</span>
				<button type="button" class="btn btn-secondary btn-sm filter-open" data-sh-open="filter-drawer" aria-haspopup="dialog"><?php echo sh_icon( 'filter' ); // phpcs:ignore ?>فیلترها<?php if ( $active ) : ?> <span class="count-badge" data-count="<?php echo esc_attr( count( $active ) ); ?>"><?php echo esc_html( sh_fa_digits( array_sum( array_map( 'count', $active ) ) ) ); ?></span><?php endif; ?></button>
				<form class="sort" method="get" action="<?php echo esc_url( strtok( $base, '?' ) ); ?>">
					<?php foreach ( $active as $p => $vals ) : foreach ( $vals as $v ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $p ); ?>[]" value="<?php echo esc_attr( $v ); ?>">
					<?php endforeach; endforeach; ?>
					<?php if ( $search ) : ?><input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
					<label for="sort-select">مرتب‌سازی</label>
					<select id="sort-select" name="sort" data-sh-autosubmit>
						<?php foreach ( $sorts as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $sort, $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
					</select>
					<noscript><button class="btn btn-secondary btn-sm">اعمال</button></noscript>
				</form>
			</div>

			<?php if ( $active ) : ?>
				<div class="chips active-filters" aria-label="فیلترهای فعال">
					<?php foreach ( $active as $p => $vals ) : foreach ( $vals as $v ) : ?>
						<a class="chip" href="<?php echo esc_url( $filter_url( $p, $v ) ); ?>" aria-label="حذف فیلتر <?php echo esc_attr( $defs[ $p ]['label'] . ': ' . $defs[ $p ]['options'][ $v ] ); ?>"><?php echo esc_html( $defs[ $p ]['label'] . ': ' . $defs[ $p ]['options'][ $v ] ); ?> <?php echo sh_icon( 'x' ); // phpcs:ignore ?></a>
					<?php endforeach; endforeach; ?>
					<a class="btn btn-ghost btn-sm" href="<?php echo esc_url( add_query_arg( $search ? array( 's' => $search, 'post_type' => 'product' ) : array(), strtok( $base, '?' ) ) ); ?>">پاک کردن همه فیلترها</a>
				</div>
			<?php endif; ?>

			<?php if ( have_posts() ) : ?>
				<div class="product-grid">
					<?php while ( have_posts() ) : the_post(); sh_product_card( wc_get_product( get_the_ID() ) ); endwhile; ?>
				</div>
				<nav class="pagination" aria-label="صفحه‌بندی"><?php echo paginate_links( array( 'type' => 'plain', 'prev_text' => 'قبلی', 'next_text' => 'بعدی', 'before_page_number' => '<span class="screen-reader-text">صفحه </span>' ) ); // phpcs:ignore ?></nav>
			<?php else : ?>
				<div class="card empty-state">
					<?php echo sh_icon( 'search' ); // phpcs:ignore ?>
					<h2 class="h3">محصولی با این مشخصات پیدا نشد</h2>
					<p class="muted">ممکن است مدل مورد نظر در کاتالوگ نباشد اما قابل تأمین باشد.</p>
					<div class="btn-row" style="justify-content:center">
						<?php if ( $active ) : ?><a class="btn btn-secondary" href="<?php echo esc_url( add_query_arg( $search ? array( 's' => $search, 'post_type' => 'product' ) : array(), strtok( $base, '?' ) ) ); ?>">حذف فیلترها</a><?php endif; ?>
						<a class="btn btn-primary" href="<?php echo esc_url( sh_page_url( 'quote', array( 'source' => $search ? $search : '1' ) ) ); ?>">درخواست تأمین مدل خارج از کاتالوگ</a>
						<a class="btn btn-ghost" href="<?php echo esc_url( sh_shop_url() ); ?>">همه محصولات</a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<dialog class="drawer" id="filter-drawer" aria-labelledby="filter-drawer-title">
		<div class="drawer-head">
			<h2 id="filter-drawer-title">فیلترها</h2>
			<button type="button" class="icon-btn" data-sh-close aria-label="بستن فیلترها"><?php echo sh_icon( 'x' ); // phpcs:ignore ?></button>
		</div>
		<div class="drawer-body"><?php $render_filters( 'd' ); ?></div>
	</dialog>
</main>
<?php
get_footer();
