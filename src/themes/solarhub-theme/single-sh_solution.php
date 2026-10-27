<?php
/**
 * Industry solution page: real problems, required information, approaches, limitations,
 * related products, relevant example and the suitable form.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$id          = get_the_ID();
	$problems    = sh_meta_lines( $id, '_sh_problems' );
	$info        = sh_meta_lines( $id, '_sh_info_required' );
	$approaches  = sh_meta_lines( $id, '_sh_approaches' );
	$limitations = sh_meta_lines( $id, '_sh_limitations' );
	$cats        = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, '_sh_related_cats', true ) ) ) );
	list( $cta_label, $cta_url ) = sh_route_cta( get_post_meta( $id, '_sh_form', true ) );
	$industries  = wp_get_post_terms( $id, 'sh_industry', array( 'fields' => 'ids' ) );
	$example     = ( $industries && sh_opt( 'projects_enabled' ) ) ? get_posts( array( 'post_type' => 'sh_project', 'posts_per_page' => 1, 'tax_query' => array( array( 'taxonomy' => 'sh_industry', 'terms' => $industries ) ) ) ) : array();
	$products    = $cats ? wc_get_products( array( 'status' => 'publish', 'limit' => 4, 'category' => $cats, 'featured' => true ) ) : array();
	if ( $cats && count( $products ) < 4 ) {
		$products = array_merge( $products, wc_get_products( array( 'status' => 'publish', 'limit' => 4 - count( $products ), 'category' => $cats, 'exclude' => array_map( fn( $p ) => $p->get_id(), $products ) ) ) );
	}
	?>
	<main id="main">
		<section class="hero on-dark">
			<div class="container hero-inner" style="grid-template-columns:1fr;padding-block:40px 48px">
				<div>
					<?php echo sh_breadcrumbs( array( array( 'راهکارها', get_post_type_archive_link( 'sh_solution' ) ), array( get_the_title(), null ) ) ); // phpcs:ignore ?>
					<h1><?php the_title(); ?></h1>
					<?php if ( get_post_meta( $id, '_sh_audience', true ) ) : ?><p class="hero-eyebrow"><?php echo esc_html( get_post_meta( $id, '_sh_audience', true ) ); ?></p><?php endif; ?>
					<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
				</div>
			</div>
		</section>
		<div class="container section-sm">
			<div class="entry-content" style="margin-bottom:24px"><?php the_content(); ?></div>
			<div class="grid grid-2">
				<?php if ( $problems ) : ?><section class="card card-pad"><h2 class="h4">مسائل رایج</h2><ul><?php foreach ( $problems as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul></section><?php endif; ?>
				<?php if ( $info ) : ?><section class="card card-pad"><h2 class="h4">اطلاعات لازم برای بررسی</h2><ul><?php foreach ( $info as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul></section><?php endif; ?>
			</div>
			<?php if ( $approaches ) : ?>
				<h2 class="h3" style="margin-top:28px">رویکردهای قابل ارائه</h2>
				<div class="grid grid-3">
					<?php foreach ( $approaches as $a ) : $p = array_map( 'trim', explode( '|', $a ) ); ?>
						<div class="card card-pad"><h3 class="h4"><?php echo esc_html( $p[0] ); ?></h3><p class="muted"><?php echo esc_html( $p[1] ?? '' ); ?></p></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $limitations ) : ?>
				<div class="alert alert-warning" style="margin-top:24px"><?php echo sh_icon( 'alert' ); // phpcs:ignore ?><div><strong>محدودیت‌ها و نکات مهم</strong><ul><?php foreach ( $limitations as $x ) : ?><li><?php echo esc_html( $x ); ?></li><?php endforeach; ?></ul></div></div>
			<?php endif; ?>
			<?php if ( $products ) : ?>
				<h2 class="h3" style="margin-top:28px">تجهیزات مرتبط</h2>
				<p class="help">این محصولات نمونه‌هایی از دسته‌های مرتبط‌اند و انتخاب نهایی پس از بررسی نیاز شما انجام می‌شود.</p>
				<div class="product-grid"><?php foreach ( $products as $p ) { sh_product_card( $p ); } ?></div>
			<?php endif; ?>
			<?php if ( $example ) : ?>
				<h2 class="h3" style="margin-top:28px">نمونه مرتبط</h2>
				<a class="card card-pad card-link" href="<?php echo esc_url( get_permalink( $example[0] ) ); ?>" style="max-width:640px">
					<?php if ( sh_is_demo_record( $example[0]->ID ) ) : ?><span class="demo-tag">نمونه آموزشی — پروژه واقعی نیست</span><?php endif; ?>
					<h3 class="h4" style="margin-top:6px"><?php echo esc_html( get_the_title( $example[0] ) ); ?></h3>
					<p class="muted small"><?php echo esc_html( get_the_excerpt( $example[0] ) ); ?></p>
				</a>
			<?php endif; ?>
			<div class="card card-pad card-soft" style="margin-top:28px">
				<div class="row-between"><p style="margin:0"><strong>قدم بعدی:</strong> اطلاعات خود را بفرستید تا کارشناس بررسی کند.</p><a class="btn btn-primary" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a></div>
			</div>
		</div>
	</main>
	<?php
endwhile;
get_footer();
