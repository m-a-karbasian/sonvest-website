<?php
/**
 * Template Name: خرید عمده و تأمین پروژه
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( get_the_title(), null ) ) ); // phpcs:ignore ?>
	<div class="grid grid-2" style="align-items:start;gap:32px">
		<div>
			<h1><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
			<div class="card card-pad card-soft" style="margin-top:20px">
				<h2 class="h4">ترجیح می‌دهید اقلام را از کاتالوگ انتخاب کنید؟</h2>
				<p class="muted">در سبد استعلام می‌توانید تعداد، یادداشت و پذیرش جایگزین را برای هر قلم جدا مشخص کنید یا فایل CSV وارد کنید.</p>
				<a class="btn btn-secondary" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">رفتن به سبد استعلام</a>
			</div>
		</div>
		<form id="wholesale-form" class="card card-pad" data-sh-request="wholesale" novalidate aria-labelledby="ws-title">
			<h2 id="ws-title" class="h3">درخواست خرید عمده</h2>
			<?php sh_form_error_summary(); ?>
			<span class="field-error" data-error-for="items"></span>
			<?php sh_contact_fields( array( 'city' => true, 'company' => true, 'email' => true ), 'ws' ); ?>
			<div class="field" style="margin-top:16px">
				<label for="ws-items">اقلام مورد نیاز</label>
				<textarea id="ws-items" name="notes" rows="5" placeholder="مدل یا مشخصات، تعداد، پذیرش جایگزین؛ هر قلم در یک خط"></textarea>
				<span class="help">اگر فهرست را بارگذاری می‌کنید، این بخش اختیاری است.</span>
				<span class="field-error" data-error-for="notes"></span>
			</div>
			<div class="field">
				<label for="ws-date">تاریخ مورد نیاز <span class="optional">(اختیاری)</span></label>
				<input id="ws-date" name="needed_date" type="date" data-sh-jalali-hint><span class="help" data-jalali-out></span>
			</div>
			<?php sh_upload_field( 'list_file', 'list', 'فهرست خرید', true, 'ws' ); ?>
			<?php sh_form_footer_fields( 'ws' ); ?>
			<button type="submit" class="btn btn-primary btn-block">ارسال درخواست خرید عمده</button>
		</form>
	</div>
</main>
<?php
get_footer();
