<?php
/**
 * Template Name: خدمات
 *
 * Only services enabled in settings are published.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$services = sh_enabled_services();
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'خدمات', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>خدمات</h1>
		<p class="lead">خدمت اصلی ما تأمین تجهیزات با مستندات دقیق و پیش‌فاکتور شفاف است. سایر خدمات فقط در صورتی که واقعاً ارائه شوند در این صفحه فهرست می‌شوند.</p>
	</header>
	<div class="grid grid-3">
		<div class="card card-pad">
			<h2 class="h4"><?php echo sh_icon( 'truck' ); // phpcs:ignore ?> تأمین تجهیزات</h2>
			<p class="muted">پنل، اینورتر، باتری، سازه و تجهیزات حفاظتی؛ استعلام چندقلمی، خرید عمده و تأمین پروژه.</p>
			<a href="<?php echo esc_url( sh_shop_url() ); ?>">کاتالوگ محصولات</a>
		</div>
		<?php foreach ( $services as $key => $s ) : ?>
			<div class="card card-pad">
				<h2 class="h4"><?php echo sh_icon( $s['icon'] ); // phpcs:ignore ?> <?php echo esc_html( $s['title'] ); ?></h2>
				<p class="muted"><?php echo esc_html( $s['desc'] ); ?></p>
				<?php if ( 'consult' === $key ) : ?><a href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">شروع بررسی نیاز</a><?php else : ?><a href="<?php echo esc_url( sh_page_url( 'contact' ) ); ?>">هماهنگی</a><?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( count( $services ) < 2 ) : ?>
		<p class="help" style="margin-top:16px">طراحی، بازدید، نصب و نگهداری در حال حاضر به‌عنوان خدمت اعلام نشده‌اند.</p>
	<?php endif; ?>
	<?php if ( get_the_content() ) : ?><div class="entry-content" style="margin-top:24px"><?php the_content(); ?></div><?php endif; ?>
</main>
<?php
get_footer();
