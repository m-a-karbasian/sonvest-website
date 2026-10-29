<?php
/**
 * Case study: problem, site, exact supplier role, equipment, constraints, measured vs estimated results.
 * Hypothetical scenarios (_sh_case_kind = hypothetical) use template-parts/case-study.php.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	if ( sh_is_hypothetical_case( get_the_ID() ) ) {
		get_template_part( 'template-parts/case-study' );
		continue;
	}
	$id   = get_the_ID();
	$m    = function ( $k ) use ( $id ) {
		return get_post_meta( $id, $k, true );
	};
	$svc  = $m( '_sh_service_type' );
	$demo = sh_is_demo_record( $id );
	$sections = array(
		'_sh_problem'     => 'مسئله مشتری',
		'_sh_site'        => 'شرایط محل',
		'_sh_role'        => 'نقش دقیق تأمین‌کننده',
		'_sh_equipment'   => 'تجهیزات و دامنه کار',
		'_sh_constraints' => 'محدودیت‌ها و فرایند',
	);
	?>
	<main id="main" class="container section-sm">
		<?php echo sh_breadcrumbs( array( array( 'پروژه‌ها', get_post_type_archive_link( 'sh_project' ) ), array( get_the_title(), null ) ) ); // phpcs:ignore ?>
		<?php if ( $demo ) : ?>
			<div class="alert alert-neutral"><?php echo sh_icon( 'info' ); // phpcs:ignore ?><div><strong>نمونه آموزشی:</strong> این مطالعه موردی برای نمایش ساختار نوشته شده است؛ پروژه، مشتری و رابطه تجاری واقعی وجود ندارد.</div></div>
		<?php endif; ?>
		<h1><?php the_title(); ?></h1>
		<dl class="kv card card-pad" style="max-width:720px">
			<dt>نوع خدمت</dt><dd><?php echo esc_html( sh_project_service_types()[ $svc ] ?? 'نامشخص' ); ?></dd>
			<?php if ( $m( '_sh_city' ) ) : ?><dt>شهر</dt><dd><?php echo esc_html( $m( '_sh_city' ) ); ?></dd><?php endif; ?>
			<?php if ( $m( '_sh_capacity_kwp' ) ) : ?><dt>ظرفیت</dt><dd><?php echo esc_html( sh_num( $m( '_sh_capacity_kwp' ), 1 ) ); ?> کیلووات پیک (kWp)</dd><?php endif; ?>
			<?php $inds = get_the_terms( $id, 'sh_industry' ); if ( $inds && ! is_wp_error( $inds ) ) : ?><dt>صنعت</dt><dd><?php echo esc_html( implode( '، ', wp_list_pluck( $inds, 'name' ) ) ); ?></dd><?php endif; ?>
		</dl>
		<?php if ( has_post_thumbnail() ) : ?><figure style="margin:20px 0"><?php the_post_thumbnail( 'large' ); ?></figure><?php endif; ?>
		<div class="grid grid-2" style="margin-top:20px">
			<?php foreach ( $sections as $k => $label ) : if ( ! $m( $k ) ) { continue; } ?>
				<section class="card card-pad"><h2 class="h4"><?php echo esc_html( $label ); ?></h2><p><?php echo nl2br( esc_html( $m( $k ) ) ); ?></p></section>
			<?php endforeach; ?>
		</div>
		<h2 class="h3" style="margin-top:28px">نتایج</h2>
		<div class="grid grid-2">
			<section class="card card-pad measured"><h3 class="h4">نتایج اندازه‌گیری‌شده</h3>
				<?php if ( $m( '_sh_measured' ) ) : ?><p><?php echo nl2br( esc_html( $m( '_sh_measured' ) ) ); ?></p><p class="small muted">دوره و مبنای اندازه‌گیری: <?php echo esc_html( $m( '_sh_measure_basis' ) ?: 'ثبت نشده' ); ?></p>
				<?php else : ?><p class="muted">داده اندازه‌گیری‌شده‌ای منتشر نشده است.</p><?php endif; ?>
			</section>
			<section class="card card-pad estimated"><h3 class="h4">برآوردهای طراحی</h3>
				<p><?php echo $m( '_sh_estimated' ) ? nl2br( esc_html( $m( '_sh_estimated' ) ) ) : '<span class="muted">برآوردی منتشر نشده است.</span>'; // phpcs:ignore ?></p>
				<p class="small muted">برآورد طراحی، نتیجه واقعی نیست.</p>
			</section>
		</div>
		<?php if ( $m( '_sh_evidence' ) ) : ?><p class="small muted" style="margin-top:12px">مستندات: <?php echo esc_html( $m( '_sh_evidence' ) ); ?></p><?php endif; ?>
		<div class="entry-content" style="margin-top:20px"><?php the_content(); ?></div>
		<div class="card card-pad card-soft" style="margin-top:24px">
			<div class="row-between"><p style="margin:0"><strong>نیازی مشابه دارید؟</strong> این پروژه به‌عنوان مرجع همراه درخواست شما ارسال می‌شود.</p>
				<a class="btn btn-primary" href="<?php echo esc_url( sh_page_url( 'guide', array( 'project' => $id ) ) ); ?>">درخواست پروژه مشابه</a></div>
		</div>
	</main>
	<?php
endwhile;
get_footer();
