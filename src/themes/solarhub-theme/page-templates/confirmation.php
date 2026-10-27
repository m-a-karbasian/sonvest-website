<?php
/**
 * Template Name: تأیید ثبت درخواست
 *
 * Durable confirmation page: reference, secret tracking key, item summary, next step, print.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$ref = sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) );
$key = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
$id  = $ref ? sh_find_by_ref( $ref, 'sh_request' ) : 0;
$ok  = $id && sh_check_key( $id, $key );
?>
<main id="main" class="container container-narrow section-sm">
	<?php if ( ! $ok ) : ?>
		<h1>درخواست پیدا نشد</h1>
		<div class="alert alert-warning" role="alert"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div>پیوند تأیید نامعتبر است یا کامل نیست. اگر کد پیگیری و کلید را دارید از صفحه <a href="<?php echo esc_url( sh_page_url( 'track' ) ); ?>">پیگیری درخواست</a> استفاده کنید.</div></div>
	<?php else :
		$status   = sh_request_status( $id );
		$s        = sh_request_statuses()[ $status ];
		$type     = get_post_meta( $id, '_sh_type', true );
		$lines    = (array) get_post_meta( $id, '_sh_lines', true );
		$contact  = (array) get_post_meta( $id, '_sh_contact', true );
		$files    = (array) get_post_meta( $id, '_sh_files', true );
		$track    = sh_page_url( 'track', array( 'ref' => $ref, 'key' => $key ) );
		?>
		<div class="print-header" style="display:none"><?php echo sh_brand_logo( 'mono', 'print-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>خلاصه درخواست — <?php echo esc_html( sh_jdate( time() ) ); ?></span></div>
		<div class="alert alert-success" role="status" data-sh-submitted="<?php echo esc_attr( $ref ); ?>" data-type="<?php echo esc_attr( $type ); ?>"><?php echo sh_icon( 'check' ); // phpcs:ignore ?><div><strong>درخواست شما ثبت شد.</strong> <?php echo 'awaiting_org' === $status ? 'این درخواست پیش از ارسال به فروشنده، به تأیید مدیر سازمان شما نیاز دارد.' : 'این ثبت، خرید قطعی یا رزرو موجودی نیست.'; ?></div></div>
		<h1><?php echo esc_html( sh_request_types()[ $type ] ?? 'درخواست' ); ?></h1>

		<div class="grid grid-2" style="align-items:start">
			<div class="ref-box">
				<span class="small">کد پیگیری</span>
				<strong><?php echo sh_ltr( $ref ); // phpcs:ignore ?></strong>
				<span class="small">کلید محرمانه: <?php echo sh_ltr( $key ); // phpcs:ignore ?></span>
			</div>
			<div class="small muted">
				<p>برای پیگیری، کد پیگیری و کلید محرمانه را نگه دارید یا این صفحه را چاپ/ذخیره کنید. کلید محرمانه دوباره نمایش داده نمی‌شود و بدون آن، فقط از طریق حساب کاربری قابل پیگیری است.</p>
				<p>ثبت‌شده در <?php echo esc_html( sh_jdate( get_post_time( 'U', true, $id ), true ) ); ?></p>
			</div>
		</div>

		<h2 class="h3" style="margin-top:28px">مرحله بعد</h2>
		<p><?php echo esc_html( $s['next'] ); ?><?php echo sh_opt( 'response_time_enabled' ) && 'awaiting_org' !== $status ? ' زمان پاسخ‌گویی: ' . esc_html( sh_opt( 'response_time_text' ) ) . '.' : ''; ?></p>
		<?php if ( sh_is_demo() ) : ?><p class="small muted"><span class="demo-tag">نسخه نمایشی</span> پیامک یا ایمیلی برای شما ارسال نشده است.</p><?php endif; ?>

		<?php if ( $lines ) : ?>
			<h2 class="h3">خلاصه اقلام</h2>
			<div class="table-scroll" role="region" aria-label="خلاصه اقلام" tabindex="0">
				<table class="data-table">
					<thead><tr><th>محصول</th><th>مدل</th><th class="num">تعداد</th><th>جایگزین</th><th>یادداشت</th></tr></thead>
					<tbody>
						<?php foreach ( $lines as $l ) : ?>
							<tr><td><?php echo esc_html( $l['name'] ); ?></td><td><?php echo $l['model'] ? sh_ltr( $l['model'] ) : '—'; // phpcs:ignore ?></td><td class="num"><?php echo esc_html( sh_fa_digits( $l['qty'] ) ); ?></td><td><?php echo 'yes' === $l['subs'] ? 'قابل قبول' : 'فقط همین مدل'; ?></td><td><?php echo esc_html( $l['note'] ?? '' ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<h2 class="h3" style="margin-top:24px">اطلاعات ثبت‌شده</h2>
		<dl class="kv">
			<dt>نام</dt><dd><?php echo esc_html( $contact['name'] ?? '' ); ?></dd>
			<dt>تلفن</dt><dd><?php echo sh_ltr( sh_mask_phone( $contact['phone'] ?? '' ) ); // phpcs:ignore ?></dd>
			<?php if ( ! empty( $contact['company'] ) ) : ?><dt>شرکت</dt><dd><?php echo esc_html( $contact['company'] ); ?></dd><?php endif; ?>
			<?php if ( ! empty( $contact['city'] ) ) : ?><dt>شهر یا محل پروژه</dt><dd><?php echo esc_html( $contact['city'] ); ?></dd><?php endif; ?>
			<?php if ( ! empty( $contact['installation'] ) ) : ?><dt>نیاز به نصب</dt><dd><?php echo esc_html( $contact['installation'] ); ?></dd><?php endif; ?>
			<?php if ( get_post_meta( $id, '_sh_needed_date', true ) ) : ?><dt>تاریخ مورد نیاز</dt><dd><?php echo esc_html( sh_jdate_ymd( get_post_meta( $id, '_sh_needed_date', true ) ) ); ?></dd><?php endif; ?>
			<?php if ( $files ) : ?><dt>فایل‌های پیوست</dt><dd><?php echo esc_html( sh_fa_digits( count( $files ) ) ); ?> فایل (به‌صورت خصوصی ذخیره شد)</dd><?php endif; ?>
		</dl>

		<div class="btn-row no-print" style="margin-top:28px">
			<button type="button" class="btn btn-secondary" data-sh-print><?php echo sh_icon( 'print' ); // phpcs:ignore ?>چاپ یا ذخیره PDF</button>
			<a class="btn btn-ghost" href="<?php echo esc_url( $track ); ?>">صفحه پیگیری این درخواست</a>
			<a class="btn btn-ghost" href="<?php echo esc_url( sh_shop_url() ); ?>">بازگشت به محصولات</a>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
