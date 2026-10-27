<?php
/**
 * Template Name: تماس با ما
 */
defined( 'ABSPATH' ) || exit;
get_header();
$items = sh_contact_items();
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'تماس با ما', null ) ) ); // phpcs:ignore ?>
	<h1>تماس با ما</h1>
	<div class="grid grid-2" style="align-items:start;gap:32px">
		<div class="stack">
			<div class="card card-pad">
				<h2 class="h4">فروش و استعلام</h2>
				<ul class="plain-list contact-list">
					<?php foreach ( array( 'phone_sales', 'email_sales' ) as $k ) : if ( empty( $items[ $k ] ) ) { continue; } ?>
						<li><?php echo sh_icon( $items[ $k ]['icon'] ); // phpcs:ignore ?> <a href="<?php echo esc_url( $items[ $k ]['href'] ); ?>" data-sh-event="contact_click"><?php echo sh_ltr( $items[ $k ]['value'] ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
					<li><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?> <a href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">سبد استعلام</a></li>
				</ul>
			</div>
			<div class="card card-pad">
				<h2 class="h4">پشتیبانی و گارانتی</h2>
				<ul class="plain-list contact-list">
					<?php foreach ( array( 'phone_support', 'email_support' ) as $k ) : if ( empty( $items[ $k ] ) ) { continue; } ?>
						<li><?php echo sh_icon( $items[ $k ]['icon'] ); // phpcs:ignore ?> <a href="<?php echo esc_url( $items[ $k ]['href'] ); ?>" data-sh-event="contact_click"><?php echo sh_ltr( $items[ $k ]['value'] ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
					<li><?php echo sh_icon( 'shield' ); // phpcs:ignore ?> <a href="<?php echo esc_url( sh_page_url( 'support' ) . '#ticket' ); ?>">ثبت تیکت پشتیبانی</a></li>
				</ul>
			</div>
			<dl class="kv card card-pad">
				<?php if ( sh_opt( 'hours' ) ) : ?><dt>ساعات پاسخ‌گویی</dt><dd><?php echo esc_html( sh_opt( 'hours' ) ); ?></dd><?php endif; ?>
				<?php if ( sh_opt( 'service_area' ) ) : ?><dt>محدوده خدمات</dt><dd><?php echo esc_html( sh_opt( 'service_area' ) ); ?></dd><?php endif; ?>
				<?php if ( sh_opt( 'address' ) ) : ?><dt>نشانی</dt><dd><?php echo esc_html( sh_opt( 'address' ) ); ?></dd><?php endif; ?>
				<?php if ( sh_opt( 'response_time_enabled' ) ) : ?><dt>زمان پاسخ‌گویی</dt><dd><?php echo esc_html( sh_opt( 'response_time_text' ) ); ?></dd><?php endif; ?>
				<?php if ( ! $items && ! sh_opt( 'address' ) ) : ?><dt>اطلاعات تماس</dt><dd>پس از راه‌اندازی اعلام می‌شود؛ تا آن زمان از فرم روبه‌رو استفاده کنید.</dd><?php endif; ?>
			</dl>
		</div>
		<form class="card card-pad" data-sh-request="contact" novalidate aria-labelledby="ct-title">
			<h2 id="ct-title" class="h3">پیام کوتاه</h2>
			<?php sh_form_error_summary(); ?>
			<div class="field">
				<label for="ct-topic">موضوع</label>
				<select id="ct-topic" name="topic"><option value="فروش">فروش و استعلام</option><option value="پشتیبانی">پشتیبانی و گارانتی</option><option value="سایر">سایر</option></select>
			</div>
			<?php sh_contact_fields( array( 'city' => false, 'company' => true, 'email' => true ), 'ct' ); ?>
			<div class="field" style="margin-top:16px">
				<label for="ct-msg">پیام <span class="required-mark" aria-hidden="true">*</span></label>
				<textarea id="ct-msg" name="notes" rows="4" required></textarea>
				<span class="field-error" data-error-for="notes"></span>
			</div>
			<?php sh_form_footer_fields( 'ct' ); ?>
			<button type="submit" class="btn btn-primary">ارسال پیام</button>
		</form>
	</div>
</main>
<?php
get_footer();
