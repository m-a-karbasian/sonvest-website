<?php
/**
 * Fallback listing template.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="container section-sm">
	<h1><?php echo is_search() ? 'نتایج جستجو برای «' . esc_html( get_search_query() ) . '»' : esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<div class="grid grid-3">
			<?php while ( have_posts() ) : the_post(); ?>
				<a class="card card-pad card-link article-card" href="<?php the_permalink(); ?>">
					<span class="meta"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></span>
					<h2 class="h4"><?php the_title(); ?></h2>
					<p class="muted small"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
				</a>
			<?php endwhile; ?>
		</div>
		<nav class="pagination" aria-label="صفحه‌بندی"><?php echo paginate_links( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); // phpcs:ignore ?></nav>
	<?php else : ?>
		<div class="card empty-state"><?php echo sh_icon( 'search' ); // phpcs:ignore ?><h2 class="h3">موردی پیدا نشد</h2>
			<p class="muted">برای جستجوی محصول، نام، برند یا کد مدل را در <a href="<?php echo esc_url( sh_shop_url() ); ?>">کاتالوگ</a> جستجو کنید.</p>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
