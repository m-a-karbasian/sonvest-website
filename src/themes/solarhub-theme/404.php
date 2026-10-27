<?php
/**
 * Not found.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="container container-narrow section">
	<h1>صفحه پیدا نشد</h1>
	<p class="muted">ممکن است پیوند تغییر کرده باشد. محصول مورد نظر را جستجو کنید یا از مسیرهای زیر ادامه دهید.</p>
	<form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="hero-search" style="margin-bottom:20px">
		<label class="screen-reader-text" for="nf-s">جستجوی محصول</label>
		<input id="nf-s" type="search" name="s" placeholder="نام، برند یا کد مدل">
		<input type="hidden" name="post_type" value="product">
		<button class="btn btn-secondary" type="submit">جستجو</button>
	</form>
	<div class="btn-row">
		<a class="btn btn-primary" href="<?php echo esc_url( sh_shop_url() ); ?>">کاتالوگ محصولات</a>
		<a class="btn btn-secondary" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a>
		<a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
	</div>
</main>
<?php
get_footer();
