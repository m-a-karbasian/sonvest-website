<?php
/**
 * Projects and supply case studies with filters for industry, city, service type and capacity.
 * When every published entry is a hypothetical scenario, the page is presented as proposed scenarios.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$industries = get_terms( array( 'taxonomy' => 'sh_industry', 'hide_empty' => true ) );
global $wpdb;
$cities = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_sh_city' AND pm.meta_value <> '' AND p.post_type = 'sh_project' AND p.post_status = 'publish' ORDER BY meta_value" ); // phpcs:ignore
$real   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sh_case_kind' WHERE p.post_type = 'sh_project' AND p.post_status = 'publish' AND ( pm.meta_value IS NULL OR pm.meta_value <> 'hypothetical' )" ); // phpcs:ignore
$sel = function ( $k ) {
	return sanitize_text_field( wp_unslash( $_GET[ $k ] ?? '' ) );
};
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( $real ? 'پروژه‌ها' : 'سناریوهای پیشنهادی', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<?php if ( $real ) : ?>
			<h1>پروژه‌ها و سوابق تأمین</h1>
			<p class="lead">در هر مطالعه موردی، نقش دقیق ما (فقط تأمین، مشاوره، طراحی یا اجرا) مشخص است و نتایج اندازه‌گیری‌شده از برآوردهای طراحی جدا شده‌اند. سناریوهای فرضی با برچسب «<?php echo esc_html( SH_CASE_BADGE ); ?>» مشخص شده‌اند.</p>
		<?php else : ?>
			<h1>سناریوهای پیشنهادی برای کسب‌وکارها</h1>
			<p class="lead">این صفحه سناریوهای فرضی را نشان می‌دهد که برای نمایش روش بررسی و پیشنهاد راهکار تهیه شده‌اند؛ پروژه اجراشده یا سابقه مشتری نیستند. در هر سناریو فرض‌ها، محاسبات و بررسی‌های لازم پیش از اجرا جدا آمده است.</p>
		<?php endif; ?>
	</header>
	<form method="get" class="card card-pad form-grid" style="margin-bottom:20px" aria-label="<?php echo $real ? 'فیلتر پروژه‌ها' : 'فیلتر سناریوها'; ?>">
		<div class="field"><label for="pf-ind">صنعت</label><select id="pf-ind" name="industry"><option value="">همه</option><?php if ( ! is_wp_error( $industries ) ) { foreach ( $industries as $t ) { echo '<option value="' . esc_attr( $t->slug ) . '" ' . selected( $sel( 'industry' ), $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>'; } } ?></select></div>
		<?php if ( $cities ) : ?><div class="field"><label for="pf-city">منطقه</label><select id="pf-city" name="city"><option value="">همه</option><?php foreach ( $cities as $c ) { echo '<option ' . selected( $sel( 'city' ), $c, false ) . '>' . esc_html( $c ) . '</option>'; } ?></select></div><?php endif; ?>
		<?php if ( $real ) : ?><div class="field"><label for="pf-svc">نوع خدمت</label><select id="pf-svc" name="service"><option value="">همه</option><?php foreach ( sh_project_service_types() as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $sel( 'service' ), $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></div><?php endif; ?>
		<div class="field"><label for="pf-cap"><?php echo $real ? 'ظرفیت' : 'ظرفیت پیشنهادی'; ?></label><select id="pf-cap" name="capacity"><option value="">همه</option><?php foreach ( sh_project_capacity_buckets() as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $sel( 'capacity' ), $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></div>
		<div class="btn-row" style="align-self:end"><button class="btn btn-blue" type="submit">اعمال</button><a class="btn btn-ghost" href="<?php echo esc_url( get_post_type_archive_link( 'sh_project' ) ); ?>">پاک کردن</a></div>
	</form>
	<?php if ( have_posts() ) : ?>
		<div class="grid grid-3">
			<?php $i = 0; while ( have_posts() ) : the_post(); sh_project_card( get_the_ID(), 'h2', $i++ < 3 ? 'eager' : 'lazy' ); endwhile; ?>
		</div>
		<nav class="pagination" aria-label="صفحه‌بندی"><?php echo paginate_links( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); // phpcs:ignore ?></nav>
	<?php else : ?>
		<div class="card empty-state"><h2 class="h3"><?php echo $real ? 'پروژه‌ای با این فیلترها پیدا نشد' : 'سناریویی با این فیلترها پیدا نشد'; ?></h2><a class="btn btn-secondary" href="<?php echo esc_url( get_post_type_archive_link( 'sh_project' ) ); ?>"><?php echo $real ? 'همه پروژه‌ها' : 'همه سناریوها'; ?></a></div>
	<?php endif; ?>
</main>
<?php
get_footer();
