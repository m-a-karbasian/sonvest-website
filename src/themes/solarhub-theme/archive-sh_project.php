<?php
/**
 * Projects and supply case studies with filters for industry, city, service type and capacity.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$industries = get_terms( array( 'taxonomy' => 'sh_industry', 'hide_empty' => true ) );
global $wpdb;
$cities = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_sh_city' AND pm.meta_value <> '' AND p.post_type = 'sh_project' AND p.post_status = 'publish' ORDER BY meta_value" ); // phpcs:ignore
$sel = function ( $k ) {
	return sanitize_text_field( wp_unslash( $_GET[ $k ] ?? '' ) );
};
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'پروژه‌ها', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>پروژه‌ها و سوابق تأمین</h1>
		<p class="lead">در هر مطالعه موردی، نقش دقیق ما (فقط تأمین، مشاوره، طراحی یا اجرا) مشخص است و نتایج اندازه‌گیری‌شده از برآوردهای طراحی جدا شده‌اند.</p>
	</header>
	<form method="get" class="card card-pad form-grid" style="margin-bottom:20px" aria-label="فیلتر پروژه‌ها">
		<div class="field"><label for="pf-ind">صنعت</label><select id="pf-ind" name="industry"><option value="">همه</option><?php if ( ! is_wp_error( $industries ) ) { foreach ( $industries as $t ) { echo '<option value="' . esc_attr( $t->slug ) . '" ' . selected( $sel( 'industry' ), $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>'; } } ?></select></div>
		<div class="field"><label for="pf-city">شهر</label><select id="pf-city" name="city"><option value="">همه</option><?php foreach ( $cities as $c ) { echo '<option ' . selected( $sel( 'city' ), $c, false ) . '>' . esc_html( $c ) . '</option>'; } ?></select></div>
		<div class="field"><label for="pf-svc">نوع خدمت</label><select id="pf-svc" name="service"><option value="">همه</option><?php foreach ( sh_project_service_types() as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $sel( 'service' ), $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></div>
		<div class="field"><label for="pf-cap">ظرفیت</label><select id="pf-cap" name="capacity"><option value="">همه</option><?php foreach ( sh_project_capacity_buckets() as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $sel( 'capacity' ), $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></div>
		<div class="btn-row" style="align-self:end"><button class="btn btn-blue" type="submit">اعمال</button><a class="btn btn-ghost" href="<?php echo esc_url( get_post_type_archive_link( 'sh_project' ) ); ?>">پاک کردن</a></div>
	</form>
	<?php if ( have_posts() ) : ?>
		<div class="grid grid-3">
			<?php while ( have_posts() ) : the_post(); $id = get_the_ID(); $cap = get_post_meta( $id, '_sh_capacity_kwp', true ); ?>
				<a class="card card-pad card-link" href="<?php the_permalink(); ?>">
					<?php if ( sh_is_demo_record( $id ) ) : ?><span class="demo-tag">نمونه آموزشی — پروژه واقعی نیست</span><?php endif; ?>
					<h2 class="h4" style="margin-top:8px"><?php the_title(); ?></h2>
					<p class="small muted"><?php echo esc_html( sh_project_service_types()[ get_post_meta( $id, '_sh_service_type', true ) ] ?? '' ); ?></p>
					<p class="small"><?php echo esc_html( implode( ' · ', array_filter( array( get_post_meta( $id, '_sh_city', true ), $cap ? sh_num( $cap, 1 ) . ' kWp' : '' ) ) ) ); ?></p>
				</a>
			<?php endwhile; ?>
		</div>
		<nav class="pagination" aria-label="صفحه‌بندی"><?php echo paginate_links( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); // phpcs:ignore ?></nav>
	<?php else : ?>
		<div class="card empty-state"><h2 class="h3">پروژه‌ای با این فیلترها پیدا نشد</h2><a class="btn btn-secondary" href="<?php echo esc_url( get_post_type_archive_link( 'sh_project' ) ); ?>">همه پروژه‌ها</a></div>
	<?php endif; ?>
</main>
<?php
get_footer();
