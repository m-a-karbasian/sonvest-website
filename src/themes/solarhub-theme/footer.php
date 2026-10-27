<?php
/**
 * Site footer, single mobile action bar, live region.
 */
defined( 'ABSPATH' ) || exit;
$contacts = sh_contact_items();
$phone    = $contacts['phone_sales'] ?? ( $contacts['phone_support'] ?? null );
?>
<footer class="site-footer on-dark">
	<div class="container footer-grid">
		<div>
			<h2 class="footer-logo"><?php echo sh_brand_logo( 'white' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
			<p><?php echo esc_html( sh_opt( 'tagline' ) ); ?></p>
			<?php if ( sh_opt( 'legal_info' ) ) : ?><p class="small"><?php echo nl2br( esc_html( sh_opt( 'legal_info' ) ) ); ?></p><?php endif; ?>
			<?php if ( sh_is_demo() ) : ?><p class="small"><span class="demo-tag">نسخه نمایشی</span></p><?php endif; ?>
		</div>
		<div>
			<h2>محصولات</h2>
			<ul>
				<?php
				$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'pad_counts' => true, 'parent' => 0, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
				if ( ! is_wp_error( $cats ) ) {
					foreach ( $cats as $c ) {
						echo '<li><a href="' . esc_url( get_term_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
					}
				}
				?>
				<li><a href="<?php echo esc_url( sh_page_url( 'downloads' ) ); ?>">مرکز دانلود</a></li>
			</ul>
		</div>
		<div>
			<h2>خدمات مشتریان</h2>
			<ul>
				<li><a href="<?php echo esc_url( sh_page_url( 'knowledge' ) ); ?>">مقالات</a></li>
					<li><a href="<?php echo esc_url( sh_page_url( 'track' ) ); ?>">پیگیری درخواست</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'wholesale' ) ); ?>">خرید عمده و تأمین پروژه</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'support' ) ); ?>">پشتیبانی و گارانتی</a></li>
				<?php if ( sh_opt( 'estimator_enabled' ) ) : ?><li><a href="<?php echo esc_url( sh_page_url( 'estimator' ) ); ?>">برآورد اولیه</a></li><?php endif; ?>
				<li><a href="<?php echo esc_url( sh_page_url( 'terms' ) ); ?>">شرایط فروش</a></li>
				<li><a href="<?php echo esc_url( sh_page_url( 'privacy' ) ); ?>">حریم خصوصی</a></li>
			</ul>
		</div>
		<div>
			<h2>تماس</h2>
			<ul class="contact-list">
				<?php foreach ( $contacts as $c ) : ?>
					<li><?php echo sh_icon( $c['icon'] ); // phpcs:ignore ?><span><?php echo esc_html( $c['label'] ); ?>: <a href="<?php echo esc_url( $c['href'] ); ?>" data-sh-event="contact_click"><?php echo sh_ltr( $c['value'] ); // phpcs:ignore ?></a></span></li>
				<?php endforeach; ?>
				<?php if ( sh_opt( 'hours' ) ) : ?><li><?php echo sh_icon( 'clock' ); // phpcs:ignore ?><span><?php echo esc_html( sh_opt( 'hours' ) ); ?></span></li><?php endif; ?>
				<?php if ( sh_opt( 'address' ) ) : ?><li><?php echo sh_icon( 'map' ); // phpcs:ignore ?><span><?php echo esc_html( sh_opt( 'address' ) ); ?></span></li><?php endif; ?>
				<?php if ( sh_opt( 'service_area' ) ) : ?><li><?php echo sh_icon( 'truck' ); // phpcs:ignore ?><span><?php echo esc_html( sh_opt( 'service_area' ) ); ?></span></li><?php endif; ?>
				<?php if ( ! $contacts ) : ?><li><span>اطلاعات تماس پس از راه‌اندازی اعلام می‌شود. تا آن زمان از <a href="<?php echo esc_url( sh_page_url( 'contact' ) ); ?>">فرم تماس</a> استفاده کنید.</span></li><?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( sh_fa_digits( sh_jyear() ) . ' ' . sh_brand_name() ); ?></span>
		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav aria-label="پیوندهای پانویس"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1, 'menu_class' => 'chips' ) ); ?></nav>
		<?php endif; ?>
	</div>
</footer>

<div class="mobile-bar" role="region" aria-label="اقدام سریع">
	<a class="btn btn-primary" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>"><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?>سبد استعلام <span class="count-badge" data-sh-basket-count data-count="0">۰</span></a>
	<?php if ( $phone ) : ?>
		<a class="btn btn-secondary" href="<?php echo esc_url( $phone['href'] ); ?>" data-sh-event="contact_click"><?php echo sh_icon( 'phone' ); // phpcs:ignore ?>تماس</a>
	<?php else : ?>
		<a class="btn btn-secondary" href="<?php echo esc_url( sh_page_url( 'contact' ) ); ?>"><?php echo sh_icon( 'mail' ); // phpcs:ignore ?>تماس</a>
	<?php endif; ?>
</div>

<div class="toast" id="sh-toast" hidden></div>
<div class="screen-reader-text" aria-live="polite" id="sh-live"></div>
<?php wp_footer(); ?>
</body>
</html>
