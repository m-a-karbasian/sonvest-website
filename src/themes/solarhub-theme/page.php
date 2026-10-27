<?php
/**
 * Default page.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="container container-narrow section-sm">
		<?php echo sh_breadcrumbs( array( array( get_the_title(), null ) ) ); // phpcs:ignore ?>
		<h1><?php the_title(); ?></h1>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php if ( get_the_ID() === sh_page_id( 'about' ) && sh_opt( 'legal_info' ) ) : ?>
			<div class="card card-pad" style="margin-top:20px"><h2 class="h4">اطلاعات حقوقی</h2><p><?php echo nl2br( esc_html( sh_opt( 'legal_info' ) ) ); ?></p></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
