<?php
/**
 * Template Name: پیگیری درخواست
 *
 * Secure tracking by reference + secret key (a reference alone never grants access).
 */
defined( 'ABSPATH' ) || exit;
get_header();
$ref    = strtoupper( sanitize_text_field( sh_latin_digits( wp_unslash( $_GET['ref'] ?? '' ) ) ) );
$key    = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
$notice = sanitize_key( $_GET['notice'] ?? '' );
$type   = str_starts_with( $ref, 'TK-' ) ? 'sh_ticket' : 'sh_request';
$tried   = '' !== $ref || '' !== $key;
// Slow brute force: after 30 failed lookups per hour from one address, lookups are refused.
$blocked = $tried && (int) get_transient( 'sh_rl_track_fail_' . sh_client_ip_hash() ) >= 30;
$id      = ( $ref && ! $blocked ) ? sh_find_by_ref( $ref, $type ) : 0;
$ok      = $id && sh_check_key( $id, $key );
if ( $tried && ! $ok && ! $blocked ) {
	sh_rate_limit( 'track_fail', 30, HOUR_IN_SECONDS );
}
?>
<main id="main" class="container container-narrow section-sm">
	<?php echo sh_breadcrumbs( array( array( 'پیگیری درخواست', null ) ) ); // phpcs:ignore ?>
	<h1>پیگیری درخواست یا تیکت</h1>

	<?php if ( 'restock_cancelled' === $notice ) : ?>
		<div class="alert alert-success" role="status"><?php echo sh_icon( 'check' ); // phpcs:ignore ?><div>اطلاع‌رسانی موجودی لغو شد و پیام دیگری دریافت نمی‌کنید.</div></div>
	<?php elseif ( 'restock_invalid' === $notice ) : ?>
		<div class="alert alert-warning" role="alert"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div>پیوند لغو نامعتبر است.</div></div>
	<?php endif; ?>

	<?php if ( ! $ok ) : ?>
		<?php if ( $tried ) : ?>
			<div class="alert alert-error" role="alert"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div>کد پیگیری یا کلید محرمانه درست نیست. هر دو را از صفحه تأیید یا پیام ثبت درخواست بردارید.</div></div>
		<?php endif; ?>
		<form method="get" class="card card-pad">
			<p class="muted">برای حفظ حریم خصوصی، علاوه بر کد پیگیری به کلید محرمانه‌ای که هنگام ثبت نمایش داده شد نیاز است. اگر با حساب کاربری درخواست داده‌اید، از <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'sh-requests' ) ); ?>">حساب کاربری</a> هم قابل پیگیری است.</p>
			<div class="form-grid">
				<div class="field"><label for="t-ref">کد پیگیری</label><input id="t-ref" name="ref" dir="ltr" required value="<?php echo esc_attr( $ref ); ?>" placeholder="SR-1405-000123"></div>
				<div class="field"><label for="t-key">کلید محرمانه</label><input id="t-key" name="key" dir="ltr" required autocomplete="off"></div>
			</div>
			<button class="btn btn-primary" type="submit" style="margin-top:16px">نمایش وضعیت</button>
		</form>
	<?php elseif ( 'sh_ticket' === $type ) :
		$st  = sh_ticket_statuses();
		$s   = $st[ get_post_meta( $id, '_sh_status', true ) ] ?? $st['received'];
		$dec = get_post_meta( $id, '_sh_decision', true );
		?>
		<?php if ( ! empty( $_GET['new'] ) ) : ?>
			<div class="alert alert-success" role="status" data-sh-submitted="<?php echo esc_attr( $ref ); ?>" data-type="ticket"><?php echo sh_icon( 'check' ); // phpcs:ignore ?><div><strong>تیکت ثبت شد.</strong> کد پیگیری <?php echo sh_ltr( $ref ); // phpcs:ignore ?> و کلید <?php echo sh_ltr( $key ); // phpcs:ignore ?> را نگه دارید؛ کلید دوباره نمایش داده نمی‌شود. ثبت تیکت به‌تنهایی به معنی پذیرش گارانتی نیست.</div></div>
		<?php endif; ?>
		<div class="card card-pad">
			<div class="row-between"><h2 class="h3">تیکت <?php echo sh_ltr( $ref ); // phpcs:ignore ?></h2><?php echo sh_status_badge( $s['label'], $s['tone'] ); // phpcs:ignore ?></div>
			<dl class="kv">
				<dt>نوع مشکل</dt><dd><?php echo esc_html( sh_ticket_issue_types()[ get_post_meta( $id, '_sh_issue', true ) ] ?? '' ); ?></dd>
				<dt>مدل</dt><dd><?php echo sh_ltr( get_post_meta( $id, '_sh_model', true ) ); // phpcs:ignore ?></dd>
				<dt>نتیجه بررسی گارانتی</dt><dd><?php echo esc_html( $dec ? sh_ticket_decisions()[ $dec ] : 'هنوز تصمیمی گرفته نشده' ); ?></dd>
				<?php if ( get_post_meta( $id, '_sh_decision_reason', true ) ) : ?><dt>دلیل</dt><dd><?php echo esc_html( get_post_meta( $id, '_sh_decision_reason', true ) ); ?></dd><?php endif; ?>
			</dl>
			<h3 class="h4" style="margin-top:20px">تاریخچه</h3>
			<ol class="timeline">
				<?php foreach ( sh_ticket_public_timeline( $id ) as $e ) : ?>
					<li><span class="timeline-title"><?php echo esc_html( $e['title'] ); ?></span><span class="timeline-time"><?php echo esc_html( sh_jdate( $e['time'], true ) ); ?></span><?php echo $e['text'] ? '<p>' . nl2br( esc_html( $e['text'] ) ) . '</p>' : ''; ?></li>
				<?php endforeach; ?>
			</ol>
		</div>
	<?php else : ?>
		<div class="card card-pad">
			<?php sh_render_request_detail_customer( $id, false, $key ); ?>
		</div>
		<p class="help no-print" style="margin-top:12px">برای ارسال اطلاعات تکمیلی، با کد پیگیری <?php echo sh_ltr( $ref ); // phpcs:ignore ?> از <a href="<?php echo esc_url( sh_page_url( 'contact' ) ); ?>">فرم تماس</a> استفاده کنید.</p>
	<?php endif; ?>
</main>
<?php
get_footer();
