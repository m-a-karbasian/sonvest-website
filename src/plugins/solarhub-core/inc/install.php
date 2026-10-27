<?php
/**
 * Activation: capabilities, roles, required pages, rewrite rules.
 */

defined( 'ABSPATH' ) || exit;

function sh_activate() {
	sh_install_caps();
	// CPTs and endpoints must be registered before flushing.
	sh_register_post_types();
	sh_register_content_types();
	sh_ensure_pages();
	sh_articles_setup();
	update_option( 'sh_flush_rewrite', 1 );
}

function sh_install_caps() {
	if ( ! get_role( 'sh_sales' ) ) {
		add_role( 'sh_sales', 'کارشناس فروش', array( 'read' => true, 'upload_files' => true, 'sh_manage' => true ) );
	}
	foreach ( array( 'administrator', 'shop_manager' ) as $r ) {
		$role = get_role( $r );
		if ( $role ) {
			$role->add_cap( 'sh_manage' );
		}
	}
	update_option( 'sh_caps_version', 1 );
}

add_action( 'init', function () {
	if ( (int) get_option( 'sh_caps_version' ) < 1 ) {
		sh_install_caps();
	}
}, 1 );

add_action( 'init', function () {
	if ( get_option( 'sh_flush_rewrite' ) ) {
		delete_option( 'sh_flush_rewrite' );
		flush_rewrite_rules();
	}
}, 999 );

/**
 * Pages the site needs. Templates live in the SolarHub theme (page-templates/*.php).
 */
function sh_page_definitions() {
	$demo_note = "<p><strong>متن نمونه:</strong> این متن برای نسخه نمایشی نوشته شده است و پیش از انتشار عمومی باید با اطلاعات واقعی کسب‌وکار و با بازبینی مشاور حقوقی جایگزین شود.</p>\n";
	return array(
		'home'         => array( 'title' => 'خانه', 'template' => '' ),
		'knowledge'    => array( 'title' => 'مقالات', 'slug' => 'articles', 'template' => '' ), // Posts page (articles listing).
		'quote'        => array( 'title' => 'سبد استعلام', 'template' => 'page-templates/quote.php' ),
		'guide'        => array( 'title' => 'بررسی نیاز کسب‌وکار', 'template' => 'page-templates/guide.php' ),
		'confirmation' => array( 'title' => 'تأیید ثبت درخواست', 'template' => 'page-templates/confirmation.php' ),
		'track'        => array( 'title' => 'پیگیری درخواست', 'template' => 'page-templates/track.php' ),
		'proposal'     => array( 'title' => 'مشاهده پیش‌فاکتور', 'template' => 'page-templates/proposal.php' ),
		'compare'      => array( 'title' => 'مقایسه محصولات', 'template' => 'page-templates/compare.php' ),
		'estimator'    => array( 'title' => 'برآورد اولیه', 'template' => 'page-templates/estimator.php' ),
		'downloads'    => array( 'title' => 'مرکز دانلود', 'template' => 'page-templates/downloads.php' ),
		'wholesale'    => array(
			'title'    => 'خرید عمده و تأمین پروژه',
			'template' => 'page-templates/wholesale.php',
			'content'  => "<p>برای پیمانکاران، نصابان و تیم‌های تدارکات که فهرست مشخصی از تجهیزات دارند. می‌توانید چند قلم را در یک درخواست ثبت کنید یا فهرست خرید خود را بارگذاری کنید تا کارشناس فروش موجودی، زمان تأمین و جایگزین‌های قابل قبول را بررسی کند.</p>\n<h2>چه اطلاعاتی بفرستید؟</h2>\n<ul><li>مدل دقیق یا مشخصات فنی هر قلم</li><li>تعداد هر قلم و امکان پذیرش جایگزین</li><li>شهر مقصد و تاریخ مورد نیاز</li><li>شرایط خاص تحویل یا بسته‌بندی</li></ul>\n<p>ثبت درخواست به معنی رزرو موجودی یا قیمت نیست؛ پیش‌فاکتور رسمی پس از بررسی صادر می‌شود.</p>",
		),
		'services'     => array( 'title' => 'خدمات', 'template' => 'page-templates/services.php' ),
		'contact'      => array( 'title' => 'تماس با ما', 'template' => 'page-templates/contact.php' ),
		'support'      => array(
			'title'    => 'پشتیبانی و گارانتی',
			'template' => 'page-templates/support.php',
			'content'  => $demo_note . "<h2>گارانتی محصول و گارانتی عملکرد</h2>\n<p>گارانتی محصول نقص ساخت و مواد را پوشش می‌دهد و گارانتی عملکرد (برای پنل‌ها) کاهش توان خروجی را در طول زمان تضمین می‌کند. ارائه‌دهنده، مدت، شرایط و موارد خارج از پوشش هر مدل در صفحه همان محصول آمده است.</p>\n<h2>فرایند رسیدگی</h2>\n<ol><li>ثبت تیکت با مدل، شماره سریال و توضیح مشکل</li><li>بررسی مدارک و در صورت نیاز درخواست اطلاعات تکمیلی</li><li>اعلام نتیجه بررسی و دلیل آن</li></ol>\n<p>ثبت تیکت به‌تنهایی به معنی پذیرش شمول گارانتی نیست.</p>",
		),
		'about'        => array(
			'title'    => 'درباره ما',
			'template' => '',
			'content'  => sh_about_page_content(),
		),
		'terms'        => array(
			'title'    => 'شرایط فروش',
			'template' => '',
			'content'  => $demo_note . "<h2>استعلام و پیش‌فاکتور</h2>\n<p>ثبت درخواست استعلام تعهد خرید یا رزرو موجودی ایجاد نمی‌کند. قیمت، موجودی، زمان تحویل و شرایط پرداخت فقط در پیش‌فاکتور صادرشده و در مدت اعتبار آن معتبر است.</p>\n<h2>قیمت‌ها</h2>\n<p>قیمت‌های نمایش‌داده‌شده در سایت با واحد پول، مبنای واحد و تاریخ آخرین به‌روزرسانی مشخص شده‌اند و ممکن است تقریبی باشند. مالیات و هزینه ارسال در پیش‌فاکتور جداگانه درج می‌شود.</p>\n<h2>تحویل</h2>\n<p>تاریخ تحویل برآوردی و تأییدشده جداگانه اعلام می‌شوند. هنگام دریافت کالا، تعداد، مدل و سلامت بسته‌بندی را بررسی و مغایرت را با عکس گزارش کنید.</p>",
		),
		'privacy'      => array(
			'title'    => 'حریم خصوصی',
			'template' => '',
			'content'  => $demo_note . "<h2>چه اطلاعاتی جمع‌آوری می‌شود؟</h2>\n<p>نام، شماره تماس، نام شرکت، شهر و اطلاعاتی که در فرم‌ها وارد می‌کنید، به‌همراه فایل‌هایی مانند قبض برق یا فهرست خرید.</p>\n<h2>چگونه استفاده می‌شود؟</h2>\n<p>فقط برای بررسی درخواست، تهیه پیش‌فاکتور و پیگیری همان درخواست. فایل‌های بارگذاری‌شده در فضای خصوصی نگهداری می‌شوند و فقط کارشناسان مجاز به آن‌ها دسترسی دارند.</p>\n<h2>آمار بازدید</h2>\n<p>شماره تماس، محتوای قبض، فایل‌ها و متن‌های آزاد شما به ابزارهای آمار عمومی ارسال نمی‌شوند.</p>\n<h2>اطلاع‌رسانی</h2>\n<p>اطلاعات تماسی که برای اطلاع از موجود شدن کالا ثبت می‌کنید، بدون رضایت جداگانه برای تبلیغات استفاده نمی‌شود.</p>",
		),
	);
}

/**
 * «درباره ما» content (about, scope of activity, legal and contact information) from data/pages/about.html.
 * {{shop}} and {{page:key}} placeholders become site URLs. Also used by scripts/update-about-page.php.
 */
function sh_about_page_content() {
	$file = SH_CORE_DIR . 'data/pages/about.html';
	$html = is_file( $file ) ? (string) file_get_contents( $file ) : '';
	return sh_articles_fill_links( str_replace( '{{shop}}', esc_url( sh_shop_url() ), $html ) );
}

/**
 * Create missing pages (never overwrites existing ones) and set the front/posts pages.
 */
function sh_ensure_pages( $mark_demo = false ) {
	$pages   = (array) get_option( 'sh_pages', array() );
	$created = array();
	foreach ( sh_page_definitions() as $key => $def ) {
		if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) && 'trash' !== get_post_status( $pages[ $key ] ) ) {
			continue;
		}
		$slug     = $def['slug'] ?? $key;
		$existing = get_page_by_path( $slug );
		if ( $existing && 'trash' !== $existing->post_status ) {
			$pages[ $key ] = $existing->ID;
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $def['title'],
			'post_name'    => $slug,
			'post_content' => $def['content'] ?? '',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			if ( ! empty( $def['template'] ) ) {
				update_post_meta( $id, '_wp_page_template', $def['template'] );
			}
			if ( $mark_demo ) {
				update_post_meta( $id, '_sh_demo', 1 );
			}
			$pages[ $key ] = $id;
			$created[]     = $id;
		}
	}
	update_option( 'sh_pages', $pages );

	if ( ! empty( $pages['home'] ) && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $pages['home'] );
		if ( ! empty( $pages['knowledge'] ) ) {
			update_option( 'page_for_posts', $pages['knowledge'] );
		}
	}
	return $created;
}
