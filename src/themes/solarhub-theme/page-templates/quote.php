<?php
/**
 * Template Name: سبد استعلام
 *
 * Quotation basket: multiple items, quantities, per-line notes, substitutes, procurement-list upload,
 * CSV import, light contact details.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$source = sanitize_text_field( wp_unslash( $_GET['source'] ?? '' ) );
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'سبد استعلام', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>سبد استعلام و درخواست پیش‌فاکتور</h1>
		<p class="lead">چند قلم را با تعداد در یک درخواست ثبت کنید. ثبت درخواست، خرید قطعی یا رزرو موجودی نیست؛ قیمت و موجودی در پیش‌فاکتور تأیید می‌شود.</p>
	</header>

	<div class="quote-layout">
		<section aria-labelledby="items-title">
			<div class="card">
				<div class="row-between" style="padding:16px 16px 0">
					<h2 id="items-title" class="h3" style="margin:0">اقلام درخواست <span class="muted small" data-sh-basket-summary></span></h2>
					<button type="button" class="btn btn-ghost btn-sm" data-sh-add-custom><?php echo sh_icon( 'plus' ); // phpcs:ignore ?>قلم خارج از کاتالوگ</button>
				</div>
				<div data-sh-basket-root data-source="<?php echo esc_attr( $source ); ?>" aria-live="polite">
					<div class="skeleton skeleton-line" aria-hidden="true"></div>
					<div class="skeleton skeleton-line" aria-hidden="true"></div>
					<noscript><p style="padding:16px">سبد استعلام به جاوااسکریپت نیاز دارد. می‌توانید فهرست خرید را در فرم روبه‌رو بارگذاری یا در توضیحات بنویسید.</p></noscript>
				</div>
			</div>

			<details class="card card-pad" style="margin-top:16px" data-sh-csv>
				<summary class="label" style="cursor:pointer">ورود اقلام از فایل CSV (کد کاتالوگ و تعداد)</summary>
				<p class="help">هر سطر: <bdi dir="ltr">code,qty</bdi> — مثلاً <bdi dir="ltr">PV-008,40</bdi>. کد کاتالوگ روی کارت هر محصول نوشته شده است. سطر عنوان اختیاری است. فایل فقط در مرورگر شما خوانده می‌شود و پیش از افزودن، پیش‌نمایش و سطرهای نامعتبر نمایش داده می‌شود.</p>
				<div class="field">
					<label for="csv-file">فایل CSV</label>
					<input id="csv-file" type="file" accept=".csv,text/csv" data-sh-csv-input>
				</div>
				<div data-sh-csv-preview></div>
			</details>

			<?php if ( is_user_logged_in() ) : ?>
				<div class="card card-pad" style="margin-top:16px">
					<form class="inline-form" data-sh-save-list>
						<label for="list-name">ذخیره این سبد به‌عنوان فهرست خرید</label>
						<input id="list-name" name="name" type="text" placeholder="مثلاً فهرست ماهانه انبار" style="max-width:280px">
						<button type="submit" class="btn btn-secondary btn-sm">ذخیره فهرست</button>
					</form>
					<div data-sh-result role="status" aria-live="polite"></div>
				</div>
			<?php endif; ?>
		</section>

		<form class="card card-pad quote-form" data-sh-request="quote" novalidate aria-labelledby="form-title">
			<h2 id="form-title" class="h3">اطلاعات تماس و تحویل</h2>
			<p class="help">اطلاعات حقوقی و مالیاتی فعلاً لازم نیست؛ هنگام صدور پیش‌فاکتور رسمی درخواست می‌شود.</p>
			<?php sh_form_error_summary(); ?>
			<span class="field-error" data-error-for="items"></span>
			<?php sh_contact_fields( array( 'city' => true, 'city_required' => true, 'city_label' => 'شهر یا محل پروژه', 'company' => true, 'email' => true ), 'q' ); ?>
			<fieldset class="field" style="margin-top:16px">
				<legend class="label">نیاز به نصب <span class="optional">(اختیاری)</span></legend>
				<div class="choice-grid">
					<label class="choice"><input type="radio" name="installation" value="supply_only"><span class="choice-title">فقط تأمین تجهیزات</span></label>
					<label class="choice"><input type="radio" name="installation" value="needs_install"><span class="choice-title">به نصب هم نیاز دارم</span></label>
					<label class="choice"><input type="radio" name="installation" value="unknown"><span class="choice-title">هنوز نمی‌دانم</span></label>
				</div>
				<span class="help"><?php echo sh_opt( 'svc_install' ) ? 'شرایط نصب پس از بررسی محل اعلام می‌شود.' : 'خدمات نصب در حال حاضر اعلام نشده است؛ این پاسخ فقط برای هماهنگی با شما ثبت می‌شود.'; ?></span>
			</fieldset>
			<div class="field">
				<label for="q-date">تاریخ مورد نیاز <span class="optional">(اختیاری)</span></label>
				<input id="q-date" name="needed_date" type="date" data-sh-jalali-hint aria-describedby="q-date-hint">
				<span class="help" id="q-date-hint" data-jalali-out></span>
			</div>
			<div class="field">
				<label for="q-notes">توضیحات <span class="optional">(اختیاری)</span></label>
				<textarea id="q-notes" name="notes" rows="3" placeholder="شرایط تحویل، اقلامی که در کاتالوگ نیست، یا هر نکته دیگر"><?php echo $source && '1' !== $source ? esc_textarea( 'درخواست تأمین: ' . $source ) : ''; ?></textarea>
				<span class="field-error" data-error-for="notes"></span>
			</div>
			<?php sh_upload_field( 'list_file', 'list', 'بارگذاری فهرست خرید', true, 'q' ); ?>
			<?php sh_form_footer_fields( 'q' ); ?>
			<button type="submit" class="btn btn-primary btn-lg btn-block">ارسال درخواست پیش‌فاکتور</button>
			<p class="help" style="margin-top:10px">پس از ارسال، کد پیگیری و خلاصه درخواست نمایش داده می‌شود.<?php echo sh_opt( 'response_time_enabled' ) ? ' زمان پاسخ‌گویی: ' . esc_html( sh_opt( 'response_time_text' ) ) . '.' : ''; ?></p>
		</form>
	</div>
</main>
<?php
get_footer();
