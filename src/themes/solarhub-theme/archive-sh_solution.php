<?php
/**
 * Industry solutions index.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$icons = array( 'factory', 'store', 'hardhat', 'leaf', 'chart' );
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'راهکارها', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>راهکارها برای هر نوع کسب‌وکار</h1>
		<p class="lead">مسائل واقعی، اطلاعات لازم برای بررسی، رویکردهای ممکن و محدودیت‌های هر گروه مشتری.</p>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="grid grid-3">
			<?php $i = 0; while ( have_posts() ) : the_post(); ?>
				<a class="card card-pad card-link pathway" href="<?php the_permalink(); ?>">
					<h2 class="h3"><?php echo sh_icon( $icons[ $i++ % count( $icons ) ] ); // phpcs:ignore ?><?php the_title(); ?></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					<span class="more">مشاهده راهکار <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></span>
				</a>
			<?php endwhile; ?>
		</div>
	<?php else : ?>
		<p class="muted">هنوز راهکاری منتشر نشده است. از <a href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a> شروع کنید.</p>
	<?php endif; ?>
</main>
<?php
get_footer();
