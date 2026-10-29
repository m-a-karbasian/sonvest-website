<?php
/**
 * Homepage — sections in the order defined by the brief (§1.1).
 */
defined( 'ABSPATH' ) || exit;
get_header();

// Balanced equipment selection from the current catalog (plugin; staff "featured" picks first) and,
// separately, complete backup packages.
$featured = function_exists( 'sh_featured_products' ) ? sh_featured_products( 6 ) : wc_get_products( array( 'status' => 'publish', 'featured' => true, 'limit' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
if ( count( $featured ) < 4 ) {
	$featured = array_merge( $featured, wc_get_products( array( 'status' => 'publish', 'limit' => 6 - count( $featured ), 'exclude' => array_map( fn( $p ) => $p->get_id(), $featured ), 'orderby' => 'date', 'order' => 'DESC' ) ) );
}
$packages = wc_get_products( array( 'status' => 'publish', 'limit' => 3, 'category' => array( 'backup-packages' ), 'orderby' => 'title', 'order' => 'ASC' ) );
$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'pad_counts' => true, 'parent' => 0, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
$benefits = array_filter( array_map( function ( $line ) {
	$p = array_map( 'trim', explode( '|', $line ) );
	return $p[0] ? array( $p[0], $p[1] ?? '' ) : null;
}, explode( "\n", (string) sh_opt( 'benefits' ) ) ) );
$benefit_icons = array( 'file', 'clipboard', 'truck', 'shield' );
$projects = sh_opt( 'projects_enabled' ) ? get_posts( array( 'post_type' => 'sh_project', 'posts_per_page' => 3, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ), 'fields' => 'ids' ) ) : array();
$all_hypothetical = $projects && ! array_filter( $projects, fn( $id ) => ! sh_is_hypothetical_case( $id ) );
$install  = sh_opt( 'svc_install' );
?>
<main id="main">

	<!-- 1. Hero -->
	<section class="hero on-dark" aria-labelledby="hero-title">
		<div class="container hero-inner">
			<div>
				<span class="hero-eyebrow"><?php echo esc_html( sh_brand_name() ); ?> — تأمین سازمانی تجهیزات خورشیدی</span>
				<h1 id="hero-title">پنل خورشیدی، اینورتر، باتری و بسته برق اضطراری برای کسب‌وکارها؛ با استعلام شفاف قیمت و موجودی</h1>
				<p class="lead">اگر می‌دانید چه می‌خواهید، چند قلم را یکجا استعلام بگیرید. اگر نمی‌دانید، نیاز کسب‌وکارتان را بگویید تا مسیر مناسب و اطلاعات لازم مشخص شود.</p>
				<ul class="hero-audience" aria-label="مخاطبان">
					<li>کارخانه و کارگاه</li><li>فروشگاه و دفتر</li><li>کشاورزی و پمپاژ</li><li>پیمانکار و نصاب</li><li>سرمایه‌گذار نیروگاه</li>
				</ul>
				<div class="btn-row">
					<a class="btn btn-primary btn-lg" href="<?php echo esc_url( sh_shop_url() ); ?>"><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?>استعلام تجهیزات</a>
					<a class="btn btn-secondary btn-lg" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز کسب‌وکار</a>
				</div>
				<form class="hero-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="hero-s">جستجوی کد مدل یا برند</label>
					<input id="hero-s" type="search" name="s" placeholder="کد مدل، برند یا نام محصول؛ مثلاً EP-PLUS یا Tripower">
					<input type="hidden" name="post_type" value="product">
					<button class="btn btn-secondary" type="submit"><?php echo sh_icon( 'search' ); // phpcs:ignore ?><span class="screen-reader-text">جستجو</span></button>
				</form>
			</div>
			<figure class="hero-figure">
				<?php $hero = get_template_directory_uri() . '/assets/img/hero-rooftop-'; ?>
				<img src="<?php echo esc_url( $hero . '1200.webp' ); ?>" srcset="<?php echo esc_url( $hero . '800.webp' ); ?> 800w, <?php echo esc_url( $hero . '1200.webp' ); ?> 1200w, <?php echo esc_url( $hero . '1600.webp' ); ?> 1600w" sizes="(min-width: 1240px) 540px, (min-width: 960px) 44vw, 92vw" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async" alt="تصویر مفهومی پنل‌های خورشیدی روی بام سوله‌های یک منطقه صنعتی">
				<figcaption>تصویر مفهومی؛ نشان‌دهنده پروژه انجام‌شده نیست.</figcaption>
			</figure>
		</div>
	</section>

	<!-- 2. Two journeys -->
	<div class="container">
		<div class="journeys">
			<section class="card journey" aria-labelledby="j1">
				<h2 id="j1"><span class="journey-icon"><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?></span>استعلام تجهیزات</h2>
				<p class="muted">مدل یا مشخصات را می‌دانید؟ از کاتالوگ انتخاب کنید یا فهرست خرید را بارگذاری کنید.</p>
				<ol><li>جستجو و فیلتر بر اساس مشخصات</li><li>افزودن چند قلم با تعداد</li><li>ثبت درخواست و دریافت کد پیگیری</li></ol>
				<a class="btn btn-primary" href="<?php echo esc_url( sh_shop_url() ); ?>">ورود به کاتالوگ <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
			</section>
			<section class="card journey" aria-labelledby="j2">
				<h2 id="j2"><span class="journey-icon"><?php echo sh_icon( 'briefcase' ); // phpcs:ignore ?></span>بررسی نیاز کسب‌وکار</h2>
				<p class="muted">نمی‌دانید چه سیستمی مناسب است؟ چند سؤال ساده؛ برای سؤال‌های فنی گزینه «نمی‌دانم» هم هست.</p>
				<ol><li>نوع کسب‌وکار و هدف</li><li>محل نصب و مصرف تقریبی</li><li>نتیجه اولیه و ارسال برای کارشناس</li></ol>
				<a class="btn btn-secondary" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">چه سیستمی برای کسب‌وکار من مناسب است؟</a>
			</section>
		</div>
	</div>

	<!-- 3. Verifiable benefits -->
	<?php if ( $benefits ) : ?>
	<section class="section-sm" aria-label="ویژگی‌های همکاری">
		<div class="container benefits">
			<?php foreach ( array_values( $benefits ) as $i => $b ) : ?>
				<div class="benefit"><?php echo sh_icon( $benefit_icons[ $i % 4 ] ); // phpcs:ignore ?><div><strong><?php echo esc_html( $b[0] ); ?></strong><span><?php echo esc_html( $b[1] ); ?></span></div></div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- 4. Categories -->
	<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
	<section class="section" aria-labelledby="cats-title">
		<div class="container">
			<div class="section-head"><h2 id="cats-title">دسته‌های محصولات</h2><a href="<?php echo esc_url( sh_shop_url() ); ?>">همه محصولات</a></div>
			<div class="grid grid-3">
				<?php foreach ( $cats as $c ) :
					$img = sh_theme_category_image( $c );
					?>
					<a class="card card-link cat-tile" href="<?php echo esc_url( get_term_link( $c ) ); ?>">
						<img src="<?php echo esc_url( $img ); ?>" width="88" height="88" alt="" loading="lazy">
						<div><h3><?php echo esc_html( $c->name ); ?></h3><p><?php echo esc_html( wp_trim_words( $c->description, 18 ) ); ?></p><span class="count"><?php echo esc_html( sh_fa_digits( $c->count ) ); ?> مدل</span></div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- 5. Customer pathways -->
	<section class="section section-alt" aria-labelledby="paths-title">
		<div class="container">
			<div class="section-head"><h2 id="paths-title">مسیر شما از کجا شروع می‌شود؟</h2></div>
			<div class="grid grid-4">
				<div class="card card-pad pathway">
					<h3><?php echo sh_icon( 'briefcase' ); // phpcs:ignore ?>صاحبان کسب‌وکار</h3>
					<p>هزینه برق یا قطعی برق مسئله شماست و می‌خواهید بدانید چه راهکاری منطقی است.</p>
					<a class="more" href="<?php echo esc_url( sh_page_url( 'guide' ) ); ?>">بررسی نیاز <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
				<div class="card card-pad pathway">
					<h3><?php echo sh_icon( 'clipboard' ); // phpcs:ignore ?>کارشناسان تدارکات</h3>
					<p>فهرست اقلام مشخص است و قیمت، موجودی و زمان تحویل می‌خواهید.</p>
					<a class="more" href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">سبد استعلام و بارگذاری فهرست <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
				<div class="card card-pad pathway">
					<h3><?php echo sh_icon( 'hardhat' ); // phpcs:ignore ?>پیمانکاران</h3>
					<p>خرید عمده برای پروژه، با جایگزین‌های قابل قبول و مستندات هر مدل.</p>
					<a class="more" href="<?php echo esc_url( sh_page_url( 'wholesale' ) ); ?>">خرید عمده و تأمین پروژه <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
				<div class="card card-pad pathway">
					<h3><?php echo sh_icon( 'tool' ); // phpcs:ignore ?>نصابان</h3>
					<p>مشخصات ثبت‌شده هر مدل و مقایسه کنار هم پیش از انتخاب.</p>
					<a class="more" href="<?php echo esc_url( sh_shop_url() ); ?>">کاتالوگ و مقایسه <?php echo sh_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
			</div>
		</div>
	</section>

	<!-- 6. Selected products -->
	<?php if ( $featured ) : ?>
	<section class="section" aria-labelledby="feat-title">
		<div class="container">
			<div class="section-head"><h2 id="feat-title">تجهیزات منتخب</h2><p>نمونه‌ای از هر گروه: پنل، اینورتر متصل به شبکه، آف‌گرید و هیبرید، و باتری. قیمت‌ها مرجع یا نیازمند استعلام‌اند و موجودی تأیید نشده است.</p></div>
			<div class="product-grid"><?php foreach ( $featured as $p ) { sh_product_card( $p ); } ?></div>
		</div>
	</section>
	<?php endif; ?>

	<!-- 6b. Backup packages, kept separate from individual equipment -->
	<?php if ( $packages ) : ?>
	<section class="section section-alt" aria-labelledby="pkg-title">
		<div class="container">
			<div class="section-head"><h2 id="pkg-title">بسته‌های برق اضطراری</h2><p>اینورتر، باتری و تابلو برق در یک بسته برای بارهای ضروری در قطعی. <strong>پنل خورشیدی در این بسته‌ها نیست</strong> و مدت پشتیبانی به مصرف شما بستگی دارد.</p></div>
			<div class="product-grid"><?php foreach ( $packages as $p ) { sh_product_card( $p ); } ?></div>
			<p style="margin-top:16px"><a href="<?php echo esc_url( sh_page_url( 'estimator' ) ); ?>">برآورد ظرفیت باتری و توان اینورتر برای بارهای ضروری</a></p>
		</div>
	</section>
	<?php endif; ?>

	<!-- 7. Projects (hidden when module is off or there is no material). Hypothetical scenarios are presented
	     as proposals, never as completed projects, and are not counted anywhere as installations or customers. -->
	<?php if ( $projects ) : ?>
	<section class="section section-alt" aria-labelledby="proj-title">
		<div class="container">
			<div class="section-head">
				<h2 id="proj-title"><?php echo $all_hypothetical ? 'سناریوهای پیشنهادی برای کسب‌وکارها' : 'پروژه‌ها و سوابق تأمین'; ?></h2>
				<?php if ( $all_hypothetical ) : ?><p>سه سناریوی فرضی برای نمایش روش بررسی: فرض‌ها، محاسبات و محدودیت‌ها شفاف آمده‌اند. هیچ‌کدام پروژه اجراشده نیست.</p><?php endif; ?>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sh_project' ) ); ?>"><?php echo $all_hypothetical ? 'همه سناریوها' : 'همه پروژه‌ها'; ?></a>
			</div>
			<div class="grid grid-3">
				<?php foreach ( $projects as $pr ) { sh_project_card( $pr ); } ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- 8. Collaboration process -->
	<section class="section" aria-labelledby="proc-title">
		<div class="container">
			<div class="section-head"><h2 id="proc-title">روند همکاری</h2><p>هر مرحله در صفحه پیگیری درخواست قابل مشاهده است.</p></div>
			<ol class="process">
				<li><strong>ثبت درخواست</strong><span>استعلام تجهیزات یا بررسی نیاز؛ با کد پیگیری.</span></li>
				<li><strong>بررسی</strong><span>بررسی موجودی، زمان تأمین و اطلاعات لازم.</span></li>
				<li><strong>پیش‌فاکتور</strong><span>قیمت، مالیات، ارسال، اعتبار و شرایط تحویل.</span></li>
				<li><strong><?php echo $install ? 'تأمین و نصب' : 'تأمین و ارسال'; ?></strong><span><?php echo $install ? 'ارسال تجهیزات و نصب طبق قرارداد.' : 'آماده‌سازی و ارسال؛ تاریخ برآوردی و قطعی جدا اعلام می‌شود.'; ?></span></li>
				<li><strong>پشتیبانی</strong><span>ثبت تیکت و پیگیری گارانتی.</span></li>
			</ol>
		</div>
	</section>

	<!-- 9. FAQ -->
	<section class="section section-alt" aria-labelledby="faq-title">
		<div class="container container-narrow faq">
			<h2 id="faq-title">پرسش‌های رایج خرید</h2>
			<?php foreach ( sh_faq_items() as $f ) : ?>
				<details><summary><?php echo esc_html( $f[0] ); ?></summary><div class="faq-body"><?php echo esc_html( $f[1] ); ?></div></details>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- 10. Short contact -->
	<section class="section" aria-labelledby="contact-title">
		<div class="container grid grid-2">
			<div>
				<h2 id="contact-title">پیام کوتاه بفرستید</h2>
				<p class="muted">برای سؤال کلی یا هماهنگی. برای استعلام قیمت، <a href="<?php echo esc_url( sh_page_url( 'quote' ) ); ?>">سبد استعلام</a> سریع‌تر است.</p>
				<?php if ( sh_opt( 'response_time_enabled' ) ) : ?><p class="badge badge-info"><?php echo sh_icon( 'clock' ); // phpcs:ignore ?>زمان پاسخ‌گویی: <?php echo esc_html( sh_opt( 'response_time_text' ) ); ?></p><?php endif; ?>
				<ul class="plain-list contact-list">
					<?php foreach ( sh_contact_items() as $c ) : ?>
						<li><?php echo sh_icon( $c['icon'] ); // phpcs:ignore ?> <?php echo esc_html( $c['label'] ); ?>: <a href="<?php echo esc_url( $c['href'] ); ?>" data-sh-event="contact_click"><?php echo sh_ltr( $c['value'] ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<form class="card card-pad" data-sh-request="contact" novalidate>
				<?php sh_form_error_summary(); ?>
				<?php sh_contact_fields( array( 'city' => false, 'company' => false, 'email' => true ), 'hc' ); ?>
				<div class="field" style="margin-top:16px">
					<label for="hc-msg">پیام <span class="required-mark" aria-hidden="true">*</span></label>
					<textarea id="hc-msg" name="notes" rows="3" required></textarea>
					<span class="field-error" data-error-for="notes"></span>
				</div>
				<?php sh_form_footer_fields( 'hc' ); ?>
				<button type="submit" class="btn btn-primary">ارسال پیام</button>
			</form>
		</div>
	</section>
</main>
<?php
get_footer();
