<?php
/**
 * Template Name: پشتیبانی و گارانتی
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$models = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'return' => 'ids' ) );
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( get_the_title(), null ) ) ); // phpcs:ignore ?>
	<h1><?php the_title(); ?></h1>
	<div class="grid grid-2" style="align-items:start;gap:32px">
		<div class="entry-content"><?php the_content(); ?>
			<p><a href="<?php echo esc_url( sh_page_url( 'downloads' ) ); ?>">مستندات گارانتی و نگهداری در مرکز دانلود</a></p>
		</div>
		<form id="ticket" class="card card-pad" data-sh-request="ticket" novalidate aria-labelledby="tk-title">
			<h2 id="tk-title" class="h3">ثبت تیکت پشتیبانی</h2>
			<p class="help">ثبت تیکت به‌تنهایی شمول گارانتی را تأیید نمی‌کند؛ نتیجه بررسی و دلیل آن اعلام می‌شود.</p>
			<?php sh_form_error_summary(); ?>
			<div class="form-grid">
				<div class="field">
					<label for="tk-issue">نوع مشکل <span class="required-mark" aria-hidden="true">*</span></label>
					<select id="tk-issue" name="issue" required><option value="">انتخاب کنید</option><?php foreach ( sh_ticket_issue_types() as $k => $v ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option><?php endforeach; ?></select>
					<span class="field-error" data-error-for="issue"></span>
				</div>
				<div class="field">
					<label for="tk-model">کد کاتالوگ یا مدل محصول <span class="required-mark" aria-hidden="true">*</span></label>
					<input id="tk-model" name="model" list="tk-models" dir="ltr" required>
					<datalist id="tk-models"><?php foreach ( $models as $mid ) : $sku = sh_product_ref( $mid ); if ( $sku ) : ?><option value="<?php echo esc_attr( $sku ); ?>"><?php echo esc_html( get_the_title( $mid ) ); ?></option><?php endif; endforeach; ?></datalist>
					<span class="field-error" data-error-for="model"></span>
				</div>
				<div class="field"><label for="tk-serial">شماره سریال <span class="optional">(در صورت وجود)</span></label><input id="tk-serial" name="serial" dir="ltr"></div>
				<div class="field"><label for="tk-date">تاریخ خرید <span class="optional">(اختیاری)</span></label><input id="tk-date" name="purchase_date" type="date" data-sh-jalali-hint><span class="help" data-jalali-out></span></div>
				<div class="field"><label for="tk-order">کد درخواست یا سفارش <span class="optional">(اختیاری)</span></label><input id="tk-order" name="order_ref" dir="ltr" placeholder="SR-1405-000123"></div>
			</div>
			<div class="field" style="margin-top:16px">
				<label for="tk-desc">شرح مشکل <span class="required-mark" aria-hidden="true">*</span></label>
				<textarea id="tk-desc" name="desc" rows="4" required placeholder="چه اتفاقی افتاده، از چه زمانی، کد خطا در صورت نمایش"></textarea>
				<span class="field-error" data-error-for="desc"></span>
			</div>
			<?php sh_upload_field( 'ticket_file', 'ticket', 'عکس یا سند (برچسب مشخصات، آسیب، مغایرت)', true, 'tk' ); ?>
			<h3 class="h4">اطلاعات تماس</h3>
			<?php sh_contact_fields( array( 'city' => false, 'company' => true, 'email' => true ), 'tk' ); ?>
			<?php sh_form_footer_fields( 'tk' ); ?>
			<button type="submit" class="btn btn-primary">ثبت تیکت</button>
		</form>
	</div>
</main>
<?php
get_footer();
