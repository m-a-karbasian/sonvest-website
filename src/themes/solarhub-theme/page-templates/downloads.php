<?php
/**
 * Template Name: مرکز دانلود
 *
 * Public datasheets, manuals and warranty documents per exact model; no lead capture.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$cat     = sanitize_title( wp_unslash( $_GET['cat'] ?? '' ) );
$schemas = sh_category_schemas();
$args    = array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'title', 'order' => 'ASC' );
if ( $cat && isset( $schemas[ $cat ] ) ) {
	$args['category'] = array( $cat );
}
// Only list products that actually have a published document; no placeholder rows.
$products = array_values( array_filter( wc_get_products( $args ), function ( $p ) {
	return (bool) array_filter( sh_product_documents( $p->get_id() ), fn( $d ) => '' !== $d['url'] );
} ) );
?>
<main id="main" class="container section-sm">
	<?php echo sh_breadcrumbs( array( array( 'مرکز دانلود', null ) ) ); // phpcs:ignore ?>
	<header class="page-head" style="padding-top:0">
		<h1>مرکز دانلود</h1>
		<p class="lead">دیتاشیت، راهنمای نصب و شرایط گارانتی هر مدل دقیق؛ بدون نیاز به ثبت‌نام. سندی که فایل معتبر آن ثبت نشده، «در دسترس نیست» نمایش داده می‌شود.</p>
	</header>
	<nav class="tabs-nav" aria-label="فیلتر دسته">
		<a href="<?php echo esc_url( sh_page_url( 'downloads' ) ); ?>" <?php echo $cat ? '' : 'aria-current="page"'; ?>>همه</a>
		<?php $live = (array) sh_theme_category_links(); foreach ( $schemas as $k => $s ) : if ( ! isset( $live[ $k ] ) ) { continue; } ?>
			<a href="<?php echo esc_url( sh_page_url( 'downloads', array( 'cat' => $k ) ) ); ?>" <?php echo $cat === $k ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $s['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( ! $products ) : ?>
		<div class="alert alert-neutral"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div>هنوز دیتاشیت، راهنما یا شرایط گارانتی رسمی و تأییدشده‌ای <?php echo $cat ? 'برای این دسته ' : ''; ?>بارگذاری نشده است. مشخصات فعلی محصولات از آگهی‌های مرجع است؛ نسخه رسمی هر سند را می‌توانید در <a href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">استعلام</a> درخواست کنید.</div></div>
	<?php else : ?>
		<div class="table-scroll" role="region" aria-label="فهرست مستندات" tabindex="0">
			<table class="data-table">
				<thead><tr><th>محصول</th><th>مدل</th><?php foreach ( sh_document_types() as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead>
				<tbody>
					<?php foreach ( $products as $p ) :
						$docs = sh_product_documents( $p->get_id() );
						?>
						<tr>
							<td><a href="<?php echo esc_url( get_permalink( $p->get_id() ) ); ?>"><?php echo esc_html( $p->get_name() ); ?></a></td>
							<td><?php echo sh_ltr( sh_product_model( $p->get_id() ) ?: sh_product_public_ref( $p->get_id() ) ); // phpcs:ignore ?></td>
							<?php foreach ( $docs as $type => $d ) : ?>
								<td><?php if ( $d['url'] ) : ?><a href="<?php echo esc_url( $d['url'] ); ?>" download="<?php echo esc_attr( $d['file'] ); ?>" data-sh-event="datasheet_download" data-doc="<?php echo esc_attr( $type ); ?>" data-product="<?php echo esc_attr( $p->get_id() ); ?>"><?php echo sh_icon( 'download' ); // phpcs:ignore ?> دانلود</a><?php else : ?><span class="unknown">در دسترس نیست</span><?php endif; ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
