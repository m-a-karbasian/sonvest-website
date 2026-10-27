<?php
/**
 * Template Name: مشاهده پیش‌فاکتور
 *
 * Customer view of a proposal through a secure link: versions, totals, terms, and customer actions
 * (question, revision request, intention to proceed). Actions never become payment or an order.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$id     = absint( $_GET['pf'] ?? 0 );
$token  = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
$uid    = get_current_user_id();
$access = sh_proposal_check_token( $id, $token ) || ( $uid && 'sh_proposal' === get_post_type( $id ) && sh_user_can_access_record( $uid, $id ) );
$fin    = $access && ( ! $uid || ! sh_user_org( $uid ) || sh_user_can_see_financial( $uid ) || sh_proposal_check_token( $id, $token ) );
$versions = $access ? sh_proposal_versions( $id ) : array();
?>
<main id="main" class="container section-sm">
	<?php if ( ! $access || ! $versions ) : ?>
		<h1>پیش‌فاکتور در دسترس نیست</h1>
		<div class="alert alert-warning" role="alert"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div>پیوند نامعتبر است یا پیش‌فاکتوری منتشر نشده است. از <a href="<?php echo esc_url( sh_page_url( 'track' ) ); ?>">صفحه پیگیری</a> یا حساب کاربری اقدام کنید.</div></div>
	<?php elseif ( ! $fin ) : ?>
		<h1>پیش‌فاکتور</h1>
		<div class="alert alert-neutral"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>جزئیات مالی برای نقش شما در سازمان نمایش داده نمی‌شود.</div></div>
	<?php else :
		$req_v   = absint( $_GET['v'] ?? 0 );
		$latest  = end( $versions );
		$v       = $latest;
		foreach ( $versions as $cand ) {
			if ( (int) $cand['v'] === $req_v ) {
				$v = $cand;
			}
		}
		$prev    = $v['v'] > 1 ? $versions[ $v['v'] - 2 ] : null;
		$ref     = get_post_meta( $id, '_sh_ref', true );
		$alt     = get_post_meta( $id, '_sh_alt_label', true );
		$req     = (int) get_post_meta( $id, '_sh_request', true );
		$expired = $v['valid_until'] && strtotime( $v['valid_until'] . ' 23:59:59' ) < time();
		$cur     = $v['currency'];
		$sections = sh_proposal_sections();
		$msgs    = (array) get_post_meta( $id, '_sh_messages', true );
		?>
		<div class="print-header" style="display:none"><?php echo sh_brand_logo( 'mono', 'print-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>پیش‌فاکتور <?php echo sh_ltr( $ref ); // phpcs:ignore ?> — نسخه <?php echo esc_html( sh_fa_digits( $v['v'] ) ); ?></span></div>
		<div class="row-between">
			<h1 style="margin:0">پیش‌فاکتور <?php echo sh_ltr( $ref ); // phpcs:ignore ?> <?php echo esc_html( $alt ); ?></h1>
			<div class="btn-row no-print"><button type="button" class="btn btn-secondary btn-sm" data-sh-print><?php echo sh_icon( 'print' ); // phpcs:ignore ?>چاپ یا ذخیره PDF</button></div>
		</div>
		<?php if ( sh_is_demo() || sh_is_demo_record( $id ) ) : ?>
			<p><span class="demo-tag">نمونه — این سند فاکتور رسمی مالیاتی نیست</span></p>
		<?php else : ?>
			<p class="small muted">این پیش‌فاکتور، فاکتور رسمی مالیاتی نیست.</p>
		<?php endif; ?>

		<?php if ( $v['v'] !== $latest['v'] ) : ?>
			<div class="alert alert-warning"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div>شما نسخه قدیمی (<?php echo esc_html( sh_fa_digits( $v['v'] ) ); ?>) را می‌بینید. <a href="<?php echo esc_url( sh_proposal_url( $id ) ); ?>">مشاهده آخرین نسخه</a></div></div>
		<?php endif; ?>
		<?php if ( $expired ) : ?>
			<div class="alert alert-error"><?php echo sh_icon( 'clock' ); // phpcs:ignore ?><div>مدت اعتبار این نسخه به پایان رسیده است. قیمت و موجودی باید دوباره تأیید شود.</div></div>
		<?php endif; ?>

		<div class="grid grid-2" style="margin-block:16px">
			<dl class="kv card card-pad">
				<dt>نسخه</dt><dd><?php echo esc_html( sh_fa_digits( $v['v'] ) . ' از ' . sh_fa_digits( count( $versions ) ) ); ?></dd>
				<dt>تاریخ صدور</dt><dd><?php echo esc_html( sh_jdate( $v['time'] ) ); ?></dd>
				<dt>اعتبار تا</dt><dd><?php echo esc_html( sh_jdate_ymd( $v['valid_until'] ) ?: 'نامشخص' ); ?></dd>
				<?php if ( $req ) : ?><dt>درخواست مرتبط</dt><dd><?php echo sh_ltr( get_post_meta( $req, '_sh_ref', true ) ); // phpcs:ignore ?></dd><?php endif; ?>
				<dt>موجودی</dt><dd><?php echo $v['stock_confirm'] ? 'نیازمند تأیید نهایی پیش از سفارش' : 'تأییدشده در زمان صدور'; ?></dd>
			</dl>
			<dl class="kv card card-pad">
				<dt>مشتری</dt><dd><?php echo esc_html( $v['customer']['name'] ); ?></dd>
				<?php if ( $v['customer']['company'] ) : ?><dt>شرکت</dt><dd><?php echo esc_html( $v['customer']['company'] ); ?></dd><?php endif; ?>
				<?php if ( $v['customer']['city'] ) : ?><dt>شهر</dt><dd><?php echo esc_html( $v['customer']['city'] ); ?></dd><?php endif; ?>
				<dt>واحد پول</dt><dd><?php echo esc_html( sh_currencies()[ $cur ] ); ?></dd>
			</dl>
		</div>

		<?php if ( $v['change_note'] || $prev ) : ?>
			<div class="alert alert-info"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div><strong>تغییرات این نسخه:</strong> <?php echo esc_html( $v['change_note'] ); ?>
				<?php $diff = sh_proposal_diff( $prev, $v ); if ( $diff ) : ?><ul><?php foreach ( $diff as $d ) : ?><li><?php echo esc_html( $d ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			</div></div>
		<?php endif; ?>

		<?php foreach ( $sections as $sk => $sl ) :
			$lines = array_values( array_filter( $v['lines'], fn( $l ) => $l['section'] === $sk ) );
			if ( ! $lines ) {
				continue;
			}
			?>
			<h2 class="h3" style="margin-top:24px"><?php echo esc_html( $sl ); ?></h2>
			<div class="table-scroll" role="region" aria-label="<?php echo esc_attr( $sl ); ?>" tabindex="0">
				<table class="data-table">
					<thead><tr><th>ردیف</th><th>شرح</th><th>مدل</th><th class="num">تعداد</th><th class="num">قیمت واحد</th><th class="num">تخفیف</th><th class="num">مالیات</th><th class="num">جمع</th></tr></thead>
					<tbody>
						<?php foreach ( $lines as $i => $l ) : ?>
							<tr>
								<td><?php echo esc_html( sh_fa_digits( $i + 1 ) ); ?></td>
								<td><?php echo esc_html( $l['desc'] ); ?></td>
								<td><?php echo $l['model'] ? sh_ltr( $l['model'] ) : '—'; // phpcs:ignore ?></td>
								<td class="num"><?php echo esc_html( sh_num( $l['qty'], floor( $l['qty'] ) == $l['qty'] ? 0 : 2 ) ); ?></td>
								<td class="num"><?php echo esc_html( sh_num( $l['unit_price'] ) ); ?></td>
								<td class="num"><?php echo $l['discount'] ? esc_html( sh_num( $l['discount'] ) ) : '—'; ?></td>
								<td class="num"><?php echo esc_html( sh_num( $l['tax'] ) ); ?> <span class="small muted">(<?php echo esc_html( sh_num( $l['tax_rate'], 1 ) ); ?>٪)</span></td>
								<td class="num"><strong><?php echo esc_html( sh_num( $l['total'] ) ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>

		<div class="table-scroll" style="margin-top:20px;max-width:520px;margin-inline-start:auto" role="region" aria-label="جمع کل" tabindex="0">
			<table class="data-table"><tbody>
				<tr><th>جمع تجهیزات</th><td class="num"><?php echo esc_html( sh_money( $v['totals']['equipment'], $cur ) ); ?></td></tr>
				<?php if ( $v['totals']['service'] ) : ?><tr><th>جمع خدمات</th><td class="num"><?php echo esc_html( sh_money( $v['totals']['service'], $cur ) ); ?></td></tr><?php endif; ?>
				<?php if ( $v['totals']['discount'] ) : ?><tr><th>تخفیف</th><td class="num">− <?php echo esc_html( sh_money( $v['totals']['discount'], $cur ) ); ?></td></tr><?php endif; ?>
				<tr><th>هزینه ارسال</th><td class="num"><?php echo esc_html( sh_money( $v['totals']['shipping'], $cur ) ); ?></td></tr>
				<tr><th>مالیات</th><td class="num"><?php echo esc_html( sh_money( $v['totals']['tax'], $cur ) ); ?></td></tr>
			</tbody><tfoot><tr><th>مبلغ کل</th><td class="num"><?php echo esc_html( sh_money( $v['totals']['total'], $cur ) ); ?></td></tr></tfoot></table>
		</div>

		<div class="grid grid-2" style="margin-top:24px">
			<div><h2 class="h4">شرایط تحویل</h2><p><?php echo nl2br( esc_html( $v['delivery_terms'] ?: 'اعلام نشده' ) ); ?></p></div>
			<div><h2 class="h4">شرایط پرداخت</h2><p><?php echo nl2br( esc_html( $v['payment_terms'] ?: 'اعلام نشده' ) ); ?></p></div>
		</div>
		<?php if ( $v['notes'] ) : ?><h2 class="h4">توضیحات</h2><p><?php echo nl2br( esc_html( $v['notes'] ) ); ?></p><?php endif; ?>

		<?php if ( count( $versions ) > 1 ) : ?>
			<h2 class="h4 no-print">نسخه‌های قبلی</h2>
			<ul class="no-print">
				<?php foreach ( array_reverse( $versions ) as $ver ) : ?>
					<li><a href="<?php echo esc_url( sh_proposal_url( $id, $ver['v'] ) ); ?>">نسخه <?php echo esc_html( sh_fa_digits( $ver['v'] ) ); ?></a> — <?php echo esc_html( sh_jdate( $ver['time'] ) . ' — ' . sh_money( $ver['totals']['total'], $ver['currency'] ) ); ?><?php echo $ver['change_note'] ? ' — ' . esc_html( $ver['change_note'] ) : ''; ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $msgs ) : ?>
			<h2 class="h4">گفتگو</h2>
			<ol class="timeline">
				<?php foreach ( array_reverse( $msgs ) as $msg ) : if ( ! is_array( $msg ) ) { continue; } ?>
					<li><span class="timeline-title"><?php echo 'customer' === $msg['from'] ? 'شما' . ( isset( sh_proposal_actions()[ $msg['action'] ?? '' ] ) ? ' — ' . esc_html( sh_proposal_actions()[ $msg['action'] ] ) : '' ) : 'کارشناس فروش'; ?></span><span class="timeline-time"><?php echo esc_html( sh_jdate( $msg['time'], true ) ); ?></span><?php echo $msg['text'] ? '<p>' . nl2br( esc_html( $msg['text'] ) ) . '</p>' : ''; ?></li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>

		<form class="card card-pad no-print" data-sh-proposal-action novalidate style="margin-top:24px">
			<h2 class="h4">اقدام شما</h2>
			<p class="help">هیچ‌یک از این اقدام‌ها پرداخت، امضای قرارداد یا ثبت سفارش قطعی محسوب نمی‌شود؛ کارشناس فروش مراحل بعد را با شما هماهنگ می‌کند.</p>
			<?php sh_form_error_summary(); ?>
			<input type="hidden" name="pf" value="<?php echo esc_attr( $id ); ?>">
			<input type="hidden" name="t" value="<?php echo esc_attr( $token ); ?>">
			<div class="field">
				<label for="pf-msg">پیام <span class="optional">(برای سؤال و درخواست اصلاح الزامی)</span></label>
				<textarea id="pf-msg" name="message" rows="3"></textarea>
				<span class="field-error" data-error-for="message"></span>
			</div>
			<div class="btn-row">
				<button type="submit" class="btn btn-primary" name="action_type" value="proceed">اعلام تمایل به ادامه</button>
				<button type="submit" class="btn btn-secondary" name="action_type" value="revision">درخواست اصلاح</button>
				<button type="submit" class="btn btn-ghost" name="action_type" value="question">ارسال سؤال</button>
			</div>
			<div data-sh-result role="status" aria-live="polite" style="margin-top:12px"></div>
		</form>
	<?php endif; ?>
</main>
<?php
get_footer();
