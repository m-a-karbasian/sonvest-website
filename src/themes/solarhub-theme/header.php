<?php
/**
 * Site header: brand, main navigation, product search, quotation CTA with basket count.
 */
defined( 'ABSPATH' ) || exit;
$brand = sh_brand_name();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">پرش به محتوای اصلی</a>
<?php get_template_part( 'template-parts/icons' ); ?>

<?php if ( sh_is_demo() ) : ?>
	<div class="demo-strip">نسخه نمایشی — محصولات، قیمت‌ها، موجودی‌ها و نمونه‌پروژه‌ها ساختگی‌اند و پیامی برای کسی ارسال نمی‌شود.</div>
<?php endif; ?>

<header class="site-header">
	<div class="container header-bar">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'alt' => $brand ) ); ?>
			<?php else : ?>
				<?php echo sh_brand_logo( '', 'brand-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
		</a>

		<nav class="primary-nav" aria-label="منوی اصلی">
			<?php sh_render_nav( 'primary' ); ?>
		</nav>

		<div class="header-actions">
			<form class="header-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="hdr-search">جستجوی محصول، برند یا کد مدل</label>
				<input id="hdr-search" type="search" name="s" placeholder="نام، برند یا کد مدل…" value="<?php echo esc_attr( get_search_query() ); ?>">
				<input type="hidden" name="post_type" value="product">
				<button type="submit" aria-label="جستجو"><?php echo sh_icon( 'search' ); // phpcs:ignore ?></button>
			</form>
			<a class="compare-link hide-md" href="<?php echo esc_url( sh_page_url( 'compare' ) ); ?>" data-sh-compare-link hidden><?php echo sh_icon( 'compare' ); // phpcs:ignore ?> <span class="label-text" aria-hidden="true">مقایسه</span><span class="screen-reader-text">محصولات انتخاب‌شده برای مقایسه:</span> <span class="count-badge" data-sh-compare-count data-count="0">۰</span></a>
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
				<a class="icon-btn hide-md" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php echo is_user_logged_in() ? 'حساب کاربری' : 'ورود به حساب'; ?>"><?php echo sh_icon( 'user' ); // phpcs:ignore ?></a>
			<?php endif; ?>
			<a class="btn btn-primary btn-sm quote-cta" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">
				<?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?><span class="label-long">درخواست پیش‌فاکتور</span><span class="screen-reader-text"> — تعداد اقلام سبد استعلام:</span>
				<span class="count-badge" data-sh-basket-count data-count="0">۰</span>
			</a>
			<button type="button" class="icon-btn nav-toggle" aria-label="باز کردن منو" aria-haspopup="dialog" data-sh-open="nav-drawer"><?php echo sh_icon( 'menu' ); // phpcs:ignore ?></button>
		</div>
	</div>
</header>

<dialog class="drawer" id="nav-drawer" aria-labelledby="nav-drawer-title">
	<div class="drawer-head">
		<h2 id="nav-drawer-title">منو</h2>
		<button type="button" class="icon-btn" data-sh-close aria-label="بستن منو"><?php echo sh_icon( 'x' ); // phpcs:ignore ?></button>
	</div>
	<div class="drawer-body">
		<form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="field">
			<label for="drawer-search">جستجوی محصول، برند یا کد مدل</label>
			<input id="drawer-search" type="search" name="s">
			<input type="hidden" name="post_type" value="product">
		</form>
		<nav class="drawer-nav" aria-label="منوی موبایل">
			<?php sh_render_nav( 'primary' ); ?>
			<ul>
				<li><a href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'compare' ) ); ?>">مقایسه محصولات</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'track' ) ); ?>">پیگیری درخواست</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'contact' ) ); ?>">تماس با ما</a></li>
				<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo is_user_logged_in() ? 'حساب کاربری' : 'ورود / ثبت‌نام سازمانی'; ?></a></li>
				<?php endif; ?>
			</ul>
		</nav>
	</div>
</dialog>
