<?php
/**
 * Articles («مقالات»): posts page, category and tag archives. Search within the current listing (?q=),
 * category filter, cards with Jalali dates and reading time, pagination, empty and no-results states.
 */
defined( 'ABSPATH' ) || exit;
get_header();
global $wp_query;
$term     = sh_article_search_term();
$queried  = ( is_category() || is_tag() ) ? get_queried_object() : null;
$base_url = $queried ? get_term_link( $queried ) : sh_articles_url();
$paged    = max( 1, (int) get_query_var( 'paged' ) );
$cats     = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
$with_q   = fn( $url ) => '' !== $term ? add_query_arg( 'q', rawurlencode( $term ), $url ) : $url;
if ( is_category() ) {
	$title = 'مقالات ' . $queried->name;
} elseif ( is_tag() ) {
	$title = 'مقالات با برچسب «' . $queried->name . '»';
} else {
	$title = 'مقالات';
}
$lead = $queried ? trim( wp_strip_all_tags( term_description( $queried ) ) ) : '';
?>
<main id="main" class="container section-sm articles-page">
	<?php echo sh_breadcrumbs( sh_article_breadcrumb_items() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<header class="page-head articles-head">
		<h1><?php echo esc_html( $title ); ?><?php if ( $paged > 1 ) : ?> <span class="muted h4">— صفحه <?php echo esc_html( sh_fa_digits( $paged ) ); ?></span><?php endif; ?></h1>
		<p class="lead"><?php echo esc_html( $lead ? $lead : 'راهنماهای کاربردی برای انتخاب، خرید و نگهداری تجهیزات خورشیدی کسب‌وکارها. هر مقاله تاریخ انتشار و به‌روزرسانی دارد و در صورت ثبت، تاریخ بازبینی و منابع آن هم آمده است.' ); ?></p>
	</header>

	<div class="articles-tools">
		<form role="search" class="articles-search" action="<?php echo esc_url( $base_url ); ?>" method="get">
			<label for="articles-q"><?php echo $queried ? 'جستجو در مقالات این بخش' : 'جستجو در مقالات'; ?></label>
			<div class="search-row">
				<input id="articles-q" type="search" name="q" value="<?php echo esc_attr( $term ); ?>" maxlength="100" placeholder="مثلاً: اینورتر هیبرید" enterkeyhint="search">
				<button class="btn btn-blue" type="submit"><?php echo sh_icon( 'search' ); // phpcs:ignore ?>جستجو</button>
			</div>
		</form>
		<?php if ( $cats ) : ?>
			<nav class="tabs-nav articles-cats" aria-label="دسته‌بندی مقالات">
				<a href="<?php echo esc_url( $with_q( sh_articles_url() ) ); ?>" <?php echo is_home() ? 'aria-current="page"' : ''; ?>>همه مقالات</a>
				<?php foreach ( $cats as $c ) : ?>
					<a href="<?php echo esc_url( $with_q( get_category_link( $c ) ) ); ?>" <?php echo is_category( $c->term_id ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $c->name ); ?> <span class="tab-count">(<?php echo esc_html( sh_fa_digits( $c->count ) ); ?><span class="screen-reader-text"> مقاله</span>)</span></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</div>

	<?php if ( '' !== $term ) : ?>
		<p class="results-summary" role="status">
			<?php echo esc_html( sh_fa_digits( (int) $wp_query->found_posts ) ); ?> مقاله برای «<?php echo esc_html( $term ); ?>»<?php echo $queried ? ' در این بخش' : ''; ?> پیدا شد.
			<a href="<?php echo esc_url( $base_url ); ?>">پاک کردن جستجو</a>
		</p>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="articles-grid">
			<?php
			$i = 0;
			while ( have_posts() ) :
				the_post();
				// Only the first card is certainly above the fold (one column on phones); the browser still
				// fetches lazy images that are in view immediately.
				sh_article_card( get_the_ID(), 'h2', ( 1 === $paged && 0 === $i ) ? 'eager' : 'lazy' );
				$i++;
			endwhile;
			?>
		</div>
		<?php
		$links = paginate_links( array(
			'mid_size'           => 1,
			'prev_text'          => sh_icon( 'chevron', 'icon-back' ) . 'قبلی',
			'next_text'          => 'بعدی' . sh_icon( 'chevron' ),
			'before_page_number' => '<span class="screen-reader-text">صفحه </span>',
		) );
		if ( $links ) :
			?>
			<nav class="pagination" aria-label="صفحه‌بندی مقالات"><div class="nav-links"><?php echo preg_replace_callback( '~(</span>)(\d+)(</(?:a|span)>)~', fn( $m ) => $m[1] . sh_fa_digits( $m[2] ) . $m[3], $links ); // phpcs:ignore ?></div></nav>
		<?php endif; ?>
	<?php elseif ( '' !== $term ) : ?>
		<div class="card empty-state">
			<?php echo sh_icon( 'search' ); // phpcs:ignore ?>
			<h2 class="h3">مقاله‌ای برای «<?php echo esc_html( $term ); ?>» پیدا نشد</h2>
			<p class="muted">واژه کوتاه‌تر یا هم‌معنی را امتحان کنید؛ مثلاً «باتری» به‌جای «باتری لیتیومی ۴۸ ولت».</p>
			<div class="btn-row center">
				<?php if ( $queried ) : ?><a class="btn btn-secondary" href="<?php echo esc_url( add_query_arg( 'q', rawurlencode( $term ), sh_articles_url() ) ); ?>">جستجو در همه مقالات</a><?php endif; ?>
				<a class="btn btn-secondary" href="<?php echo esc_url( $base_url ); ?>">نمایش همه مقالات<?php echo $queried ? ' این بخش' : ''; ?></a>
				<a class="btn btn-ghost" href="<?php echo esc_url( add_query_arg( array( 's' => rawurlencode( $term ), 'post_type' => 'product' ), home_url( '/' ) ) ); ?>">جستجوی «<?php echo esc_html( $term ); ?>» در محصولات</a>
			</div>
		</div>
	<?php else : ?>
		<div class="card empty-state">
			<?php echo sh_icon( 'book' ); // phpcs:ignore ?>
			<h2 class="h3"><?php echo $queried ? 'در این بخش هنوز مقاله‌ای منتشر نشده است' : 'هنوز مقاله‌ای منتشر نشده است'; ?></h2>
			<p class="muted">مقاله‌های تازه پس از بازبینی کارشناسان منتشر می‌شوند. تا آن زمان می‌توانید کاتالوگ را ببینید یا نیازتان را برای بررسی بفرستید.</p>
			<div class="btn-row center">
				<?php if ( $queried ) : ?><a class="btn btn-secondary" href="<?php echo esc_url( sh_articles_url() ); ?>">همه مقالات</a><?php endif; ?>
				<a class="btn btn-secondary" href="<?php echo esc_url( sh_shop_url() ); ?>">مشاهده محصولات</a>
				<a class="btn btn-primary" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( is_home() && 1 === $paged && '' === $term ) : ?>
		<section class="section-sm articles-quick" aria-labelledby="quick-guides">
			<h2 id="quick-guides" class="h3">راهنماهای سریع خرید</h2>
			<div class="grid grid-3">
				<a class="card card-pad card-link card-soft" href="<?php echo esc_url( sh_page_url( 'wholesale' ) ); ?>"><h3 class="h4">چک‌لیست تدارکات و خرید عمده</h3><p class="muted small">اطلاعاتی که برای پیش‌فاکتور سریع و دقیق لازم است.</p></a>
				<a class="card card-pad card-link card-soft" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>"><h3 class="h4">چک‌لیست اطلاعات پروژه</h3><p class="muted small">محل، مصرف، انشعاب و تجهیزات ضروری؛ با گزینه «نمی‌دانم».</p></a>
				<a class="card card-pad card-link card-soft" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>"><h3 class="h4">راهنمای ثبت استعلام</h3><p class="muted small">چند قلم، تعداد، جایگزین و بارگذاری فهرست.</p></a>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
