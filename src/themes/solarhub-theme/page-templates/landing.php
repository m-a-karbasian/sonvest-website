<?php
/**
 * Template Name: صفحه کمپین
 *
 * Focused landing page: one main offer, relevant evidence, one route. Attribution (UTM, landing path)
 * is captured automatically and stored with the resulting request.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$route    = get_post_meta( get_the_ID(), '_sh_landing_route', true ) ?: 'assessment';
$offer    = get_post_meta( get_the_ID(), '_sh_landing_offer', true );
$evidence = sh_meta_lines( get_the_ID(), '_sh_landing_evidence' );
list( $cta_label, $cta_url ) = sh_route_cta( $route );
?>
<main id="main">
	<section class="hero on-dark">
		<div class="container hero-inner" style="grid-template-columns:1fr">
			<div>
				<h1><?php the_title(); ?></h1>
				<?php if ( $offer ) : ?><p class="lead"><?php echo esc_html( $offer ); ?></p><?php endif; ?>
				<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
			</div>
		</div>
	</section>
	<div class="container section grid grid-2" style="align-items:start">
		<div class="entry-content"><?php the_content(); ?></div>
		<?php if ( $evidence ) : ?>
			<div class="card card-pad">
				<h2 class="h4">چرا این پیشنهاد؟</h2>
				<ul><?php foreach ( $evidence as $e ) : ?><li><?php echo esc_html( $e ); ?></li><?php endforeach; ?></ul>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( 'wholesale' === $route ) : ?>
		<div class="container container-narrow section-sm">
			<form class="card card-pad" data-sh-request="wholesale" novalidate>
				<h2 class="h3">درخواست خرید عمده</h2>
				<?php sh_form_error_summary(); ?>
				<span class="field-error" data-error-for="items"></span>
				<?php sh_contact_fields( array(), 'lp' ); ?>
				<div class="field" style="margin-top:16px"><label for="lp-items">اقلام مورد نیاز</label><textarea id="lp-items" name="notes" rows="4"></textarea></div>
				<?php sh_upload_field( 'list_file', 'list', 'فهرست خرید', true, 'lp' ); ?>
				<?php sh_form_footer_fields( 'lp' ); ?>
				<button type="submit" class="btn btn-primary">ارسال درخواست</button>
			</form>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
