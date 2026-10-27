<?php
/**
 * Demonstration dataset and presenter tools (wp-admin only).
 * Every seeded record is flagged; reset deletes flagged records only and never touches real data.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'solarhub', 'داده نمایشی', 'داده نمایشی', 'manage_options', 'solarhub-demo', 'sh_render_demo_page' );
}, 21 );

add_action( 'admin_post_sh_demo', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( 'sh_demo' );
	$op  = sanitize_key( $_POST['op'] ?? '' );
	$msg = '';
	if ( in_array( $op, array( 'reset', 'reseed' ), true ) ) {
		$n   = sh_demo_reset();
		$msg = sprintf( '%d رکورد نمایشی حذف شد.', $n );
	}
	if ( in_array( $op, array( 'seed', 'reseed' ), true ) ) {
		if ( ! sh_is_demo() ) {
			$msg .= ' بارگذاری داده نمایشی فقط وقتی «نسخه نمایشی» در تنظیمات فعال است مجاز است.';
		} else {
			$res = sh_demo_seed();
			$msg .= is_wp_error( $res ) ? ' ' . $res->get_error_message() : ' داده نمایشی بارگذاری شد.';
		}
	}
	if ( 'reindex' === $op ) {
		foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1 ) ) as $id ) {
			sh_reindex_product( $id );
		}
		$msg = 'نمایه جستجو و مرتب‌سازی محصولات بازسازی شد.';
	}
	set_transient( 'sh_demo_msg', trim( $msg ), 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=solarhub-demo' ) );
	exit;
} );

function sh_render_demo_page() {
	$msg   = get_transient( 'sh_demo_msg' );
	$creds = get_transient( 'sh_demo_credentials' );
	delete_transient( 'sh_demo_msg' );
	delete_transient( 'sh_demo_credentials' );
	echo '<div class="wrap sh-admin"><h1>داده نمایشی و ابزار ارائه</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	if ( ! sh_is_demo() ) {
		echo '<div class="notice notice-warning"><p>«نسخه نمایشی» در تنظیمات غیرفعال است؛ بارگذاری داده نمایشی غیرفعال است. بازنشانی فقط رکوردهای علامت‌خورده نمایشی را حذف می‌کند.</p></div>';
	}
	echo '<p>این ابزار فقط در پیشخوان مدیریت و برای مدیر سایت در دسترس است. بازنشانی فقط رکوردهایی را حذف می‌کند که با پرچم «داده نمایشی» ساخته شده‌اند؛ درخواست‌ها و محصولات واقعی دست‌نخورده می‌مانند.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sh-demo-actions">';
	wp_nonce_field( 'sh_demo' );
	echo '<input type="hidden" name="action" value="sh_demo">';
	echo '<button class="button button-primary" name="op" value="reseed">بازنشانی و بارگذاری دوباره (شروع ارائه)</button> ';
	echo '<button class="button" name="op" value="seed">فقط بارگذاری</button> ';
	echo '<button class="button" name="op" value="reset" onclick="return confirm(\'همه رکوردهای نمایشی حذف شوند؟\')">فقط حذف داده نمایشی</button> ';
	echo '<button class="button" name="op" value="reindex">بازسازی نمایه محصولات</button>';
	echo '</form>';

	if ( is_array( $creds ) ) {
		echo '<div class="notice notice-info"><p><strong>حساب‌های نمایشی (فقط همین یک بار نمایش داده می‌شود):</strong></p><table class="widefat striped"><thead><tr><th>نقش</th><th>نام کاربری</th><th>رمز</th></tr></thead><tbody>';
		foreach ( $creds as $c ) {
			echo '<tr><td>' . esc_html( $c['label'] ) . '</td><td><code>' . esc_html( $c['login'] ) . '</code></td><td><code>' . esc_html( $c['pass'] ) . '</code></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	$ids = (array) get_option( 'sh_demo_ids', array() );
	$pid = function ( $sku ) {
		return wc_get_product_id_by_sku( $sku );
	};
	$panel_ids = array_filter( array( $pid( 'INV-001' ), $pid( 'INV-002' ), $pid( 'INV-003' ) ) );
	$proposal  = (int) ( $ids['proposal'] ?? 0 );
	$scenarios = array(
		array( 'کارشناس تدارکات چند قلم را استعلام می‌کند', 'با حساب «کارشناس خرید» وارد شوید، از کاتالوگ چند پنل و اینورتر را به سبد استعلام اضافه و ارسال کنید. چون سازمان آلفا تأیید داخلی دارد، درخواست ابتدا به مدیر سازمان می‌رود.', sh_shop_url() ),
		array( 'صاحب کارگاه از راهنمای نیازسنجی استفاده می‌کند', 'مراحل را با چند پاسخ «نمی‌دانم» طی کنید، نتیجه اولیه و «چرا این محصول پیشنهاد شده است؟» را ببینید و برای کارشناس بفرستید.', sh_page_url( 'guide' ) ),
		array( 'فروش درخواست را بررسی و پیش‌فاکتور تهیه می‌کند', 'درخواست جدید را باز کنید، مسئول تعیین کنید، وضعیت را تغییر دهید و از همان صفحه پیش‌فاکتور بسازید.', admin_url( 'edit.php?post_type=sh_request' ) ),
		array( 'مشتری گزینه‌ها را مقایسه می‌کند و اصلاح می‌خواهد', 'مقایسه پنل‌ها را با «فقط تفاوت‌ها» نشان دهید، سپس در صفحه پیش‌فاکتور نمونه «درخواست اصلاح» ثبت کنید.', $panel_ids ? sh_page_url( 'compare', array( 'ids' => implode( ',', $panel_ids ) ) ) : sh_page_url( 'compare' ) ),
		array( 'سازمان از خرید قبلی دوباره سفارش می‌دهد', 'با حساب «کارشناس خرید» در «حساب کاربری › درخواست‌ها» روی «افزودن این اقلام به سبد استعلام» بزنید؛ قیمت و موجودی از نو بررسی می‌شود.', function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'sh-requests' ) : '' ),
		array( 'مشتری تیکت پشتیبانی ثبت می‌کند', 'فرم تیکت را با مدل و شماره سریال ثبت کنید و با کد پیگیری وضعیت را ببینید.', sh_page_url( 'support' ) . '#ticket' ),
		array( 'بازدیدکننده برای موجود شدن کالا ثبت نام می‌کند', 'در کاتالوگ مرجع هیچ محصولی ناموجود ثبت نشده است (موجودی همه تأیید نشده است). برای نمایش، در پیشخوان وضعیت تأمین یک محصول را موقتاً «فعلاً ناموجود» کنید، فرم «موجود شد، خبرم کن» را ثبت کنید، سپس وضعیت را برگردانید و پیش‌نمایش پیام را ببینید.', admin_url( 'edit.php?post_type=product' ) ),
	);
	echo '<h2>سناریوهای ارائه</h2><ol class="sh-scenarios">';
	foreach ( $scenarios as $s ) {
		echo '<li><strong>' . esc_html( $s[0] ) . '</strong><br>' . esc_html( $s[1] ) . ( $s[2] ? ' <a href="' . esc_url( $s[2] ) . '" target="_blank">باز کردن</a>' : '' ) . '</li>';
	}
	echo '</ol>';
	if ( $proposal && get_post( $proposal ) ) {
		echo '<p>پیش‌فاکتور نمونه (لینک مشتری): <a target="_blank" href="' . esc_url( sh_proposal_url( $proposal ) ) . '">' . esc_html( get_post_meta( $proposal, '_sh_ref', true ) ) . '</a></p>';
	}
	echo '<h2>فهرست داده نمایشی</h2><ul class="ul-disc"><li>۲۹ محصول کاتالوگ مرجع (data/catalog/products.json): ۹ قیمت مرجع تومانی بدون مالیات، ۶ مبلغ با واحد پول تأییدنشده (فقط داخلی، نمایش «استعلام قیمت») و ۱۴ مورد بدون قیمت منتشرشده. موجودی همه تأیید نشده است.</li><li>تصاویر از منابع مرجع و فقط برای نمایش آموزشی‌اند؛ برای انتشار تجاری تصویر مجاز سازنده لازم است. تصویر INV-006 به‌دلیل مغایرت برند منتشر نشده است.</li><li>۳ صفحه راهکار، ۳ مطالعه موردی آموزشی (برچسب‌دار)، ۳ مقاله راهنما.</li><li>۲ سازمان فرضی، ۴ کاربر نمایشی، چند درخواست در مراحل مختلف، یک پیش‌فاکتور دو نسخه‌ای، یک تیکت و یک اشتراک اطلاع از موجودی.</li></ul></div>';
}

/* ---------------------------------------------------------------------------
 * Reset
 * ------------------------------------------------------------------------- */

function sh_demo_reset() {
	$n     = 0;
	$types = array( 'product', 'sh_request', 'sh_proposal', 'sh_ticket', 'sh_restock', 'sh_org', 'sh_project', 'sh_solution', 'post', 'attachment' );
	$ids   = get_posts( array(
		'post_type'      => $types,
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => '_sh_demo',
		'meta_value'     => '1',
	) );
	foreach ( $ids as $id ) {
		if ( 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$p->delete( true );
				$n++;
				continue;
			}
		}
		if ( 'attachment' === get_post_type( $id ) ) {
			wp_delete_attachment( $id, true );
		} else {
			wp_delete_post( $id, true );
		}
		$n++;
	}
	foreach ( array( 'product_cat', 'sh_brand', 'sh_industry', 'category' ) as $tax ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => '_sh_demo', 'meta_value' => '1' ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				wp_delete_term( $t->term_id, $tax );
				$n++;
			}
		}
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( get_users( array( 'meta_key' => 'sh_demo', 'meta_value' => '1', 'fields' => 'ID' ) ) as $uid ) {
		wp_delete_user( (int) $uid );
		$n++;
	}
	foreach ( (array) get_option( 'sh_demo_menus', array() ) as $menu_id ) {
		wp_delete_nav_menu( $menu_id );
	}
	delete_option( 'sh_demo_menus' );
	delete_option( 'sh_demo_ids' );
	return $n;
}

/* ---------------------------------------------------------------------------
 * Seed
 * ------------------------------------------------------------------------- */

function sh_demo_term( $name, $tax, $slug, $desc = '', $parent = 0 ) {
	$existing = get_term_by( 'slug', $slug, $tax );
	if ( $existing ) {
		return (int) $existing->term_id;
	}
	$t = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'description' => $desc, 'parent' => $parent ) );
	if ( is_wp_error( $t ) ) {
		return 0;
	}
	update_term_meta( $t['term_id'], '_sh_demo', 1 );
	return (int) $t['term_id'];
}

function sh_demo_user( $login, $label, $org, $role ) {
	$pass  = wp_generate_password( 14, false, false );
	$login = $login . '_' . strtolower( wp_generate_password( 4, false, false ) );
	$uid   = wp_insert_user( array(
		'user_login'   => $login,
		'user_pass'    => $pass,
		'user_email'   => $login . '@example.invalid',
		'display_name' => $label,
		'first_name'   => $label,
		'role'         => 'customer',
	) );
	if ( is_wp_error( $uid ) ) {
		return array( 0, null );
	}
	update_user_meta( $uid, 'sh_demo', 1 );
	update_user_meta( $uid, 'sh_org', $org );
	update_user_meta( $uid, 'sh_org_role', $role );
	update_user_meta( $uid, 'sh_org_active', '1' );
	return array( $uid, array( 'label' => $label, 'login' => $login, 'pass' => $pass ) );
}

function sh_demo_seed() {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return new WP_Error( 'sh_demo', 'ووکامرس فعال نیست.' );
	}
	sh_ensure_pages();
	// New WooCommerce installs start in "coming soon" mode, which hides the catalog from visitors.
	update_option( 'woocommerce_coming_soon', 'no' );
	$today = gmdate( 'Y-m-d' );
	$ids   = array();

	/* Reference catalog (29 researched listings; availability unverified, prices per source status). */
	$import = sh_catalog_import( true );
	if ( is_wp_error( $import ) ) {
		return $import;
	}
	$pids = array();
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_sh_catalog_id' ) ) as $p ) {
		$pids[ get_post_meta( $p, '_sh_catalog_id', true ) ] = $p;
	}
	// Homepage selection: a balanced mix of equipment types (packages have their own section).
	foreach ( array( 'PV-008', 'PV-003', 'INV-001', 'INV-004', 'INV-003', 'BAT-001' ) as $sku ) {
		$p = wc_get_product( $pids[ $sku ] ?? 0 );
		if ( $p ) {
			$p->set_featured( true );
			$p->save();
		}
	}
	// Alternatives (upsells) and related items (cross-sells). Only same-family or same-source links;
	// no electrical compatibility is claimed.
	$link = function ( $sku, $upsells, $cross ) use ( $pids ) {
		$p = wc_get_product( $pids[ $sku ] ?? 0 );
		if ( ! $p ) {
			return;
		}
		$p->set_upsell_ids( array_filter( array_map( fn( $s ) => $pids[ $s ] ?? 0, $upsells ) ) );
		$p->set_cross_sell_ids( array_filter( array_map( fn( $s ) => $pids[ $s ] ?? 0, $cross ) ) );
		$p->save();
	};
	$link( 'PV-007', array( 'PV-008' ), array( 'ACC-001', 'ACC-002' ) );
	$link( 'PV-008', array( 'PV-007' ), array( 'ACC-001', 'ACC-002' ) );
	$link( 'PV-001', array( 'PV-004' ), array( 'ACC-001' ) );
	$link( 'PV-004', array( 'PV-001' ), array( 'ACC-001' ) );
	$link( 'INV-001', array( 'INV-002' ), array( 'BAT-001', 'BAT-002' ) );
	$link( 'INV-002', array( 'INV-001' ), array( 'BAT-001', 'BAT-002' ) );
	$link( 'INV-004', array( 'INV-005' ), array( 'ACC-001' ) );
	$link( 'INV-005', array( 'INV-004' ), array( 'ACC-001' ) );
	$link( 'BAT-001', array( 'BAT-002' ), array( 'INV-001', 'INV-002' ) );
	$link( 'BAT-002', array( 'BAT-001' ), array( 'INV-001', 'INV-002' ) );
	$link( 'KIT-001', array( 'KIT-002' ), array() );
	$link( 'KIT-002', array( 'KIT-001', 'KIT-003' ), array() );
	$link( 'KIT-003', array( 'KIT-002' ), array() );
	$link( 'PPS-001', array( 'PPS-002' ), array() );
	$link( 'PPS-002', array( 'PPS-001' ), array() );

	/* Industries, solutions, projects */
	$ind = array(
		'factory'    => sh_demo_term( 'کارخانه و کارگاه', 'sh_industry', 'factory' ),
		'retail'     => sh_demo_term( 'فروشگاه و دفتر', 'sh_industry', 'retail-office' ),
		'contractor' => sh_demo_term( 'پیمانکاران و نصابان', 'sh_industry', 'contractors' ),
		'agri'       => sh_demo_term( 'کشاورزی و پمپاژ', 'sh_industry', 'agriculture' ),
		'research'   => sh_demo_term( 'مراکز آموزشی و نوآوری', 'sh_industry', 'innovation' ),
	);
	$solutions = array(
		array( 'title' => 'کارخانه‌ها و کارگاه‌های تولیدی', 'slug' => 'factories', 'ind' => 'factory', 'order' => 1,
			'excerpt' => 'کاهش خرید برق در ساعات کاری روز با سیستم متصل به شبکه، با توجه به بارهای موتوری و انشعاب سه‌فاز.',
			'content' => 'بیشتر مصرف کارگاه‌ها در ساعات روز است؛ همان ساعاتی که تولید خورشیدی بیشترین مقدار را دارد. این هم‌زمانی باعث می‌شود سیستم متصل به شبکه برای مصرف داخلی معمولاً نقطه شروع منطقی باشد. اما بارهای موتوری، کیفیت برق و ظرفیت انشعاب باید پیش از انتخاب اینورتر بررسی شوند.',
			'meta' => array(
				'_sh_audience'      => 'مدیران کارخانه، مدیران فنی و کارشناسان تدارکات واحدهای تولیدی',
				'_sh_problems'      => "هزینه بالای برق در ساعات کاری روز\nبارهای موتوری با جریان راه‌اندازی بالا (کمپرسور، پمپ، دستگاه‌های تولید)\nفضای محدود بام یا سازه‌های قدیمی\nنیاز به زمان‌بندی اجرا بدون توقف تولید",
				'_sh_info_required' => "قبوض برق ۱۲ ماه اخیر یا حداقل چند ماه از فصل‌های مختلف\nنوع انشعاب (تک‌فاز، سه‌فاز، فشار متوسط) و ظرفیت قراردادی\nساعات کاری و شیفت‌ها\nمساحت و نوع بام یا زمین قابل استفاده، و عکس محل\nفهرست بارهای موتوری بزرگ",
				'_sh_approaches'    => "سیستم متصل به شبکه برای مصرف داخلی|پنل + اینورتر سه‌فاز متصل به شبکه؛ ساده‌ترین مسیر برای کاهش خرید برق روز. در قطعی شبکه برق تأمین نمی‌کند.\nسیستم هیبرید برای بارهای حیاتی|اگر برخی تجهیزات نباید در قطعی خاموش شوند، این بارها جدا شده و با اینورتر هیبرید و باتری تأمین می‌شوند.\nاجرای مرحله‌ای|شروع با بخشی از بام و توسعه بعدی؛ انتخاب اینورتر باید امکان توسعه را در نظر بگیرد.",
				'_sh_limitations'   => "پوشش کامل بارهای موتوری بزرگ با باتری معمولاً اقتصادی نیست و نیازمند بررسی تخصصی است.\nمحاسبات سازه بام و مجوزهای اتصال به شبکه خارج از برآورد اولیه است.\nتولید خورشیدی به فصل، سایه و آلودگی وابسته است.",
				'_sh_related_cats'  => 'solar-panels,ongrid-inverters,accessories',
				'_sh_form'          => 'assessment',
			) ),
		array( 'title' => 'فروشگاه‌ها و ساختمان‌های اداری', 'slug' => 'retail-office', 'ind' => 'retail', 'order' => 2,
			'excerpt' => 'برای فروشگاه و دفتر، اغلب سؤال اصلی تأمین بارهای ضروری در قطعی است؛ نه کل ساختمان.',
			'content' => 'در فروشگاه‌ها و دفاتر، قطعی برق معمولاً مهم‌تر از هزینه آن است: صندوق فروش، روشنایی، اینترنت و یخچال‌ها. تفاوت «پوشش کل ساختمان» و «پوشش بارهای انتخاب‌شده» در هزینه بسیار زیاد است؛ بنابراین ابتدا باید مشخص شود دقیقاً چه چیزی باید روشن بماند و برای چند ساعت.',
			'meta' => array(
				'_sh_audience'      => 'مالکان فروشگاه، مدیران دفاتر و ساختمان‌های تجاری',
				'_sh_problems'      => "توقف فروش و خدمات در زمان قطعی برق\nخرابی کالای یخچالی\nفضای محدود برای نصب پنل در ساختمان‌های چندطبقه\nساعات کاری که با ساعات تابش هم‌پوشانی کامل ندارد",
				'_sh_info_required' => "فهرست تجهیزاتی که باید روشن بمانند و توان تقریبی هر کدام\nمدت قطعی‌های معمول و مدت پوشش مورد نیاز\nساعات کاری\nامکان نصب پنل روی بام یا سایبان",
				'_sh_approaches'    => "پوشش بارهای انتخاب‌شده|تابلو بارهای ضروری جدا می‌شود و با اینورتر هیبرید و باتری تأمین می‌شود؛ هزینه قابل کنترل‌تر است.\nپوشش کل ساختمان|فقط وقتی توجیه دارد که مصرف کل ساختمان کم یا قطعی‌ها بسیار پرهزینه باشد؛ نیازمند ظرفیت بزرگ باتری.\nافزودن پنل برای شارژ باتری|پنل‌ها در روز باتری را شارژ و بخشی از مصرف را تأمین می‌کنند؛ پنل به‌تنهایی برق زمان قطعی را تأمین نمی‌کند.",
				'_sh_limitations'   => "مدت پوشش با ظرفیت قابل استفاده باتری (kWh) تعیین می‌شود، نه توان اینورتر (kW).\nکولرها و موتورها جریان راه‌اندازی بالا دارند و ممکن است اینورتر بزرگ‌تری لازم باشد.\nنصب در ساختمان‌های مشاع ممکن است به موافقت سایر مالکان نیاز داشته باشد.",
				'_sh_related_cats'  => 'backup-packages,hybrid-inverters,batteries',
				'_sh_form'          => 'backup',
			) ),
		array( 'title' => 'پیمانکاران و نصابان', 'slug' => 'contractors', 'ind' => 'contractor', 'order' => 3,
			'excerpt' => 'خرید عمده با فهرست اقلام، مستندات هر مدل، سیاست جایگزینی و زمان تحویل مشخص.',
			'content' => 'پیمانکاران معمولاً فهرست دقیق اقلام را دارند و آنچه نیاز دارند پاسخ سریع درباره موجودی، زمان تأمین، جایگزین‌های قابل قبول و مستندات است. می‌توانید فهرست خرید را یکجا بارگذاری کنید و برای هر قلم مشخص کنید آیا جایگزین معادل را می‌پذیرید یا نه.',
			'meta' => array(
				'_sh_audience'      => 'پیمانکاران EPC، نصابان و توسعه‌دهندگان پروژه',
				'_sh_problems'      => "نیاز به تأمین هم‌زمان چند قلم با مهلت مشخص\nتغییر موجودی بازار و نیاز به جایگزین معادل\nنیاز به دیتاشیت و مدارک گارانتی برای ارائه به کارفرما\nتحویل مرحله‌ای به محل پروژه",
				'_sh_info_required' => "فهرست اقلام با مدل دقیق یا مشخصات فنی و تعداد\nامکان پذیرش جایگزین برای هر قلم\nشهر و محل تحویل، و تاریخ مورد نیاز\nنیاز به تحویل مرحله‌ای",
				'_sh_approaches'    => "استعلام چندقلمی|افزودن اقلام از کاتالوگ به سبد استعلام یا وارد کردن فایل CSV.\nبارگذاری فهرست خرید|ارسال فایل اکسل یا PDF فهرست اقلام بدون ورود دستی.\nذخیره فهرست‌های پرتکرار|با حساب سازمانی، فهرست‌ها را ذخیره و دوباره استفاده کنید.",
				'_sh_limitations'   => "ثبت استعلام رزرو موجودی نیست؛ موجودی در پیش‌فاکتور تأیید می‌شود.\nسازگاری فنی جایگزین‌ها باید توسط طراح پروژه تأیید شود.\nقیمت‌های قبلی پیشنهاد جدید محسوب نمی‌شوند.",
				'_sh_related_cats'  => 'solar-panels,ongrid-inverters,accessories',
				'_sh_form'          => 'wholesale',
			) ),
	);
	foreach ( $solutions as $s ) {
		$id = wp_insert_post( array( 'post_type' => 'sh_solution', 'post_status' => 'publish', 'post_title' => $s['title'], 'post_name' => $s['slug'], 'post_excerpt' => $s['excerpt'], 'post_content' => $s['content'], 'menu_order' => $s['order'] ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_sh_demo', 1 );
			foreach ( $s['meta'] as $k => $v ) {
				update_post_meta( $id, $k, $v );
			}
			wp_set_object_terms( $id, array( $ind[ $s['ind'] ] ), 'sh_industry' );
		}
	}

	$projects = array(
		array( 'title' => 'نمونه آموزشی: تأمین تجهیزات سیستم پشت‌بامی یک کارگاه تولیدی', 'ind' => 'factory',
			'excerpt' => 'مطالعه موردی فرضی برای نمایش ساختار؛ نقش تأمین‌کننده فقط تأمین تجهیزات بوده است.',
			'meta' => array( '_sh_city' => 'اصفهان', '_sh_service_type' => 'supply', '_sh_capacity_kwp' => 44, '_sh_year' => 'نمونه', '_sh_problem' => 'هزینه برق ساعات کاری روز و بام فلزی با محدودیت وزن.', '_sh_site' => 'بام سوله با ورق فلزی، بدون سایه قابل توجه، انشعاب سه‌فاز.', '_sh_role' => 'فقط تأمین تجهیزات. طراحی و نصب توسط پیمانکار کارفرما انجام شده است (در این سناریوی فرضی).', '_sh_equipment' => "۸۰ عدد پنل ۵۵۰ وات\n۴ اینورتر ۱۰ کیلووات سه‌فاز\nسازه و متعلقات حفاظتی", '_sh_constraints' => 'تحویل در دو مرحله به‌دلیل فضای محدود انبار کارگاه.', '_sh_measured' => '', '_sh_measure_basis' => '', '_sh_estimated' => 'برآورد طراحی پیمانکار (نه اندازه‌گیری): تولید سالانه در محدوده ۶۵ تا ۷۵ مگاوات‌ساعت.', '_sh_evidence' => 'این پروژه فرضی است؛ عکس و سند واقعی ندارد.' ) ),
		array( 'title' => 'نمونه آموزشی: باتری و اینورتر هیبرید برای بارهای ضروری یک فروشگاه', 'ind' => 'retail',
			'excerpt' => 'سناریوی فرضی پوشش صندوق، روشنایی و یخچال‌ها در قطعی برق.',
			'meta' => array( '_sh_city' => 'تهران', '_sh_service_type' => 'supply_consult', '_sh_capacity_kwp' => 3.3, '_sh_year' => 'نمونه', '_sh_problem' => 'توقف فروش و خطر خرابی کالای یخچالی در قطعی‌های چندساعته.', '_sh_site' => 'مغازه همکف با سایبان کوچک؛ انشعاب تک‌فاز.', '_sh_role' => 'مشاوره انتخاب تجهیزات و تأمین. نصب توسط برقکار مشتری.', '_sh_equipment' => "اینورتر هیبرید ۵ کیلووات\nباتری لیتیومی ۹٫۲ کیلووات‌ساعت قابل استفاده\n۶ پنل ۵۵۰ وات روی سایبان", '_sh_constraints' => 'جداسازی تابلو بارهای ضروری پیش از نصب لازم بود.', '_sh_measured' => '', '_sh_estimated' => 'برآورد اولیه: پوشش حدود ۴ ساعت برای بارهای انتخاب‌شده با فرض مصرف هم‌زمان حدود ۲ کیلووات.', '_sh_evidence' => 'این پروژه فرضی است.' ) ),
		array( 'title' => 'سناریوی پیشنهادی بوت‌کمپ: تأمین تجهیزات برای یک مرکز نوآوری', 'ind' => 'research',
			'excerpt' => 'پیشنهاد آموزشی بدون قرارداد، بدون وابستگی سازمانی و بدون داده مصرف واقعی.',
			'meta' => array( '_sh_city' => '', '_sh_service_type' => 'proposal', '_sh_capacity_kwp' => '', '_sh_year' => 'بوت‌کمپ', '_sh_problem' => 'یک مرکز نوآوری فرضی می‌خواهد بخشی از مصرف روزانه کارگاه‌های آموزشی را با تولید خورشیدی تأمین کند.', '_sh_site' => 'نامشخص — نیازمند بازدید و دریافت اطلاعات مصرف.', '_sh_role' => 'فقط سناریوی آموزشی. هیچ قرارداد، خرید، تأیید یا همکاری واقعی وجود ندارد و از نام یا لوگوی هیچ سازمانی استفاده نشده است.', '_sh_equipment' => 'پس از دریافت داده مصرف تعیین می‌شود.', '_sh_constraints' => 'داده مصرف واقعی در دسترس نیست؛ هر عددی بدون آن گمراه‌کننده است.', '_sh_measured' => '', '_sh_estimated' => '', '_sh_evidence' => 'ندارد.' ) ),
	);
	foreach ( $projects as $p ) {
		$id = wp_insert_post( array( 'post_type' => 'sh_project', 'post_status' => 'publish', 'post_title' => $p['title'], 'post_excerpt' => $p['excerpt'], 'post_content' => $p['excerpt'] ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_sh_demo', 1 );
			foreach ( $p['meta'] as $k => $v ) {
				update_post_meta( $id, $k, $v );
			}
			wp_set_object_terms( $id, array( $ind[ $p['ind'] ] ), 'sh_industry' );
			$ids['projects'][] = $id;
		}
	}

	/* Knowledge articles */
	$kc = array(
		'selection'   => sh_demo_term( 'انتخاب تجهیزات', 'category', 'selection' ),
		'wholesale'   => sh_demo_term( 'خرید عمده', 'category', 'wholesale-buying' ),
		'design'      => sh_demo_term( 'طراحی اولیه', 'category', 'preliminary-design' ),
		'maintenance' => sh_demo_term( 'نگهداری', 'category', 'maintenance' ),
		'warranty'    => sh_demo_term( 'گارانتی', 'category', 'warranty' ),
		'faq'         => sh_demo_term( 'پرسش‌های فنی', 'category', 'technical-faq' ),
	);
	$articles = array(
		array( 'cat' => 'selection', 'title' => 'تولید خورشیدی یا برق پشتیبان؟ چرا پنل به‌تنهایی برق زمان قطعی را تأمین نمی‌کند', 'excerpt' => 'سیستم متصل به شبکه در قطعی خاموش می‌شود. برای برق پشتیبان به اینورتر مناسب و باتری نیاز است.', 'related' => 'INV-004,INV-001,KIT-001',
			'content' => "<p>بسیاری از خریداران تصور می‌کنند با نصب پنل، در قطعی برق هم برق خواهند داشت. در سیستم متصل به شبکه (On-grid)، اینورتر برای ایمنی تعمیرکاران شبکه، هنگام قطعی خاموش می‌شود؛ حتی اگر هوا آفتابی باشد.</p>\n<h2>دو هدف متفاوت</h2>\n<ul><li><strong>تولید برای مصرف داخلی:</strong> کاهش خرید برق در ساعات روز. معیار اصلی: انرژی تولیدی سالانه (kWh).</li><li><strong>برق پشتیبان:</strong> روشن ماندن بارهای انتخاب‌شده در قطعی. معیار اصلی: ظرفیت قابل استفاده باتری (kWh) و توان اینورتر (kW).</li></ul>\n<h2>چه اطلاعاتی لازم است؟</h2>\n<p>برای برق پشتیبان، فهرست تجهیزاتی که باید روشن بمانند، توان هر کدام و مدت پوشش مورد نیاز را آماده کنید. اگر نمی‌دانید، در فرم بررسی نیاز گزینه «نمی‌دانم» را انتخاب کنید.</p>" ),
		array( 'cat' => 'wholesale', 'title' => 'چک‌لیست اطلاعات لازم برای استعلام خرید عمده', 'excerpt' => 'با ارسال اطلاعات کامل، پیش‌فاکتور سریع‌تر و دقیق‌تر صادر می‌شود.', 'related' => 'PV-008,ACC-001',
			'content' => "<h2>چک‌لیست تدارکات</h2>\n<ul><li>مدل دقیق یا مشخصات فنی کامل هر قلم</li><li>تعداد هر قلم و واحد آن (عدد، متر، ست)</li><li>پذیرش یا عدم پذیرش جایگزین معادل برای هر قلم</li><li>شهر مقصد و نشانی تحویل</li><li>تاریخ مورد نیاز و امکان تحویل مرحله‌ای</li><li>نیاز به مستندات: دیتاشیت، گواهی، شرایط گارانتی</li></ul>\n<h2>اطلاعات حقوقی</h2>\n<p>برای استعلام اولیه لازم نیست. هنگام صدور پیش‌فاکتور رسمی، نام حقوقی، شناسه ملی و کد اقتصادی درخواست می‌شود.</p>" ),
		array( 'cat' => 'warranty', 'title' => 'گارانتی محصول و گارانتی عملکرد پنل چه تفاوتی دارند؟', 'excerpt' => 'گارانتی محصول نقص ساخت را پوشش می‌دهد و گارانتی عملکرد کاهش توان را.', 'related' => 'PV-003,PV-004',
			'content' => "<p><strong>گارانتی محصول</strong> نقص مواد و ساخت را پوشش می‌دهد؛ مثلاً جدا شدن لایه‌ها یا خرابی جعبه اتصال. <strong>گارانتی عملکرد</strong> تضمین می‌کند توان خروجی پنل در طول زمان از حد مشخصی کمتر نشود.</p>\n<h2>چه چیزهایی را بررسی کنید؟</h2>\n<ul><li>ارائه‌دهنده گارانتی: سازنده، نماینده یا فروشنده؟</li><li>مدت و شرایط هر دو گارانتی</li><li>موارد خارج از پوشش</li><li>روند ثبت درخواست و مدارک لازم</li></ul>" ),
	);
	$related_ids = function ( $skus ) use ( $pids ) {
		return implode( ',', array_filter( array_map( fn( $s ) => $pids[ trim( $s ) ] ?? 0, explode( ',', $skus ) ) ) );
	};
	foreach ( $articles as $a ) {
		$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'], 'post_category' => array( $kc[ $a['cat'] ] ) ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_sh_demo', 1 );
			update_post_meta( $id, '_sh_reviewed', $today );
			update_post_meta( $id, '_sh_reviewer', 'کارشناس فنی (نمونه)' );
			update_post_meta( $id, '_sh_related_products', $related_ids( $a['related'] ) );
		}
	}

	/* Organizations and users */
	$creds = array();
	$org_a = wp_insert_post( array( 'post_type' => 'sh_org', 'post_status' => 'private', 'post_title' => 'شرکت نمونه آلفا (فرضی)' ) );
	update_post_meta( $org_a, '_sh_demo', 1 );
	update_post_meta( $org_a, '_sh_approval_required', 1 );
	update_post_meta( $org_a, '_sh_delivery', "انبار نمونه آلفا — شهرک صنعتی فرضی\nدفتر مرکزی نمونه آلفا" );
	$org_b = wp_insert_post( array( 'post_type' => 'sh_org', 'post_status' => 'private', 'post_title' => 'شرکت نمونه بتا (فرضی)' ) );
	update_post_meta( $org_b, '_sh_demo', 1 );
	list( $buyer, $c1 )   = sh_demo_user( 'demo_buyer', 'کارشناس خرید آلفا (نمونه)', $org_a, 'purchaser' );
	list( $manager, $c2 ) = sh_demo_user( 'demo_manager', 'مدیر سازمان آلفا (نمونه)', $org_a, 'admin' );
	list( $viewer, $c3 )  = sh_demo_user( 'demo_viewer', 'مشاهده‌گر آلفا (نمونه)', $org_a, 'viewer' );
	list( $beta, $c4 )    = sh_demo_user( 'demo_beta', 'مدیر سازمان بتا (نمونه)', $org_b, 'admin' );
	$creds = array_filter( array( $c1, $c2, $c3, $c4 ) );

	/* Requests, proposal, ticket, restock */
	$line = function ( $sku, $qty, $subs = 'no', $note = '' ) use ( $pids ) {
		$pid = $pids[ $sku ] ?? 0;
		$b   = sh_product_brand( $pid );
		return array( 'product_id' => $pid, 'name' => get_the_title( $pid ), 'model' => (string) get_post_meta( $pid, '_sh_name_en', true ), 'brand' => $b ? $b->name : '', 'qty' => $qty, 'note' => $note, 'subs' => $subs, 'supply_label' => sh_supply_states()[ sh_product_supply( $pid ) ]['label'], 'price_text' => '' );
	};
	$admin_id = get_current_user_id();
	$r1 = sh_create_request( array( 'type' => 'quote', 'demo' => 1, 'contact' => array( 'name' => 'خریدار نمونه', 'phone' => '09000000001', 'company' => 'پیمانکاری نمونه (فرضی)', 'city' => 'شیراز' ), 'lines' => array( $line( 'PV-003', 40, 'yes', 'ترجیحاً از یک سری تولید' ), $line( 'INV-004', 2 ), $line( 'ACC-001', 300, 'yes', 'واحد: متر' ) ), 'needed_date' => gmdate( 'Y-m-d', strtotime( '+20 days' ) ), 'attribution' => array( 'utm_source' => 'demo-campaign', 'utm_medium' => 'cpc', 'landing' => '/wholesale/' ) ) );
	$r2 = sh_create_request( array( 'type' => 'assessment', 'demo' => 1, 'contact' => array( 'name' => 'صاحب کارگاه نمونه', 'phone' => '09000000002', 'company' => 'کارگاه نمونه (فرضی)', 'city' => 'اصفهان', 'contact_time' => 'صبح‌ها' ), 'answers' => array(
		array( 'key' => 'business_type', 'label' => 'نوع کسب‌وکار', 'value' => 'کارخانه یا کارگاه تولیدی' ),
		array( 'key' => 'objective', 'label' => 'هدف', 'value' => 'تولید برق برای مصرف داخلی' ),
		array( 'key' => 'site', 'label' => 'محل نصب', 'value' => 'بام تخت' ),
		array( 'key' => 'area', 'label' => 'مساحت قابل استفاده', 'value' => '۳۰۰ متر مربع' ),
		array( 'key' => 'supply', 'label' => 'نوع انشعاب', 'value' => 'سه‌فاز' ),
		array( 'key' => 'consumption', 'label' => 'مصرف ماهانه', 'value' => 'نمی‌دانم' ),
	) ) );
	if ( ! is_wp_error( $r2 ) ) {
		update_post_meta( $r2['id'], '_sh_owner', $admin_id );
		sh_request_set_status( $r2['id'], 'review', array( 'user' => $admin_id, 'note' => 'بررسی اولیه' ) );
		sh_push_meta( $r2['id'], '_sh_internal_notes', array( 'time' => time(), 'user' => $admin_id, 'text' => 'برای برآورد دقیق‌تر، تصویر قبوض ۶ ماه اخیر را بارگذاری یا ارسال کنید.', 'public' => true ) );
		update_post_meta( $r2['id'], '_sh_followup', gmdate( 'Y-m-d' ) );
	}
	$r3 = sh_create_request( array( 'type' => 'quote', 'demo' => 1, 'user' => $buyer, 'org' => $org_a, 'contact' => array( 'name' => 'کارشناس خرید آلفا (نمونه)', 'phone' => '09000000003', 'company' => 'شرکت نمونه آلفا (فرضی)', 'city' => 'تهران' ), 'lines' => array( $line( 'INV-001', 2 ), $line( 'BAT-001', 4, 'yes' ), $line( 'PV-008', 12 ) ) ) );
	if ( ! is_wp_error( $r3 ) ) {
		update_post_meta( $r3['id'], '_sh_owner', $admin_id );
		update_post_meta( $r3['id'], '_sh_approval_log', array( array( 'time' => time(), 'user' => $manager, 'action' => 'تأیید', 'comment' => '' ) ) );
		sh_request_set_status( $r3['id'], 'review', array( 'user' => $admin_id ) );
		$pf = wp_insert_post( array( 'post_type' => 'sh_proposal', 'post_status' => 'private', 'post_title' => 'پیش‌فاکتور نمونه' ) );
		update_post_meta( $pf, '_sh_demo', 1 );
		update_post_meta( $pf, '_sh_request', $r3['id'] );
		update_post_meta( $pf, '_sh_ref', sh_build_ref( 'PF', $pf ) );
		update_post_meta( $pf, '_sh_token', wp_generate_password( 32, false, false ) );
		$terms = array( 'currency' => 'toman', 'shipping' => 4500000, 'shipping_tax_rate' => 10, 'valid_until' => gmdate( 'Y-m-d', strtotime( '+7 days' ) ), 'stock_confirm' => 1, 'delivery_terms' => 'تحویل درب انبار مشتری در تهران، ۱۰ تا ۱۴ روز کاری پس از تأیید و پیش‌پرداخت.', 'payment_terms' => '۵۰٪ پیش‌پرداخت، ۵۰٪ پیش از ارسال.', 'notes' => 'قیمت‌های این سند نمونه از قیمت مرجع عمومی گرفته شده و پیشنهاد واقعی نیست. قیمت پنل‌ها پس از تأیید واحد پول و موجودی در نسخه بعد اعلام می‌شود.' );
		$v1 = array_merge( $terms, array( 'lines' => array(
			array( 'section' => 'equipment', 'product_id' => $pids['INV-001'], 'desc' => get_the_title( $pids['INV-001'] ), 'model' => 'Enervia EP-PLUS 6kW', 'qty' => 2, 'unit_price' => 105800000, 'discount' => 0, 'tax_rate' => 10 ),
			array( 'section' => 'equipment', 'product_id' => $pids['BAT-001'], 'desc' => get_the_title( $pids['BAT-001'] ), 'model' => 'Enervia EP-BAT 5kWh', 'qty' => 4, 'unit_price' => 300000000, 'discount' => 0, 'tax_rate' => 10 ),
			array( 'section' => 'service', 'product_id' => 0, 'desc' => 'بررسی فنی سازگاری باتری و اینورتر (خدمت نمونه)', 'model' => '', 'qty' => 1, 'unit_price' => 3000000, 'discount' => 0, 'tax_rate' => 10 ),
		) ) );
		sh_proposal_add_version( $pf, $v1, $admin_id );
		sh_proposal_customer_action( $pf, 'revision', 'لطفاً تعداد باتری به ۳ عدد کاهش یابد و تخفیف حجمی بررسی شود.', 1, $buyer );
		$v2 = $v1;
		$v2['lines'][1]['qty']      = 3;
		$v2['lines'][1]['discount'] = 0;
		$v2['change_note']          = 'به درخواست مشتری تعداد باتری به ۳ عدد کاهش یافت؛ تخفیف حجمی تأیید نشد.';
		sh_proposal_add_version( $pf, $v2, $admin_id );
		wp_update_post( array( 'ID' => $pf, 'post_title' => get_post_meta( $pf, '_sh_ref', true ) . ' / ' . $r3['ref'] ) );
		$ids['proposal'] = $pf;
	}
	$r4 = sh_create_request( array( 'type' => 'quote', 'demo' => 1, 'user' => $beta, 'org' => $org_b, 'contact' => array( 'name' => 'مدیر سازمان بتا (نمونه)', 'phone' => '09000000004', 'company' => 'شرکت نمونه بتا (فرضی)', 'city' => 'مشهد' ), 'lines' => array( $line( 'INV-008', 1 ) ) ) );
	if ( ! is_wp_error( $r4 ) ) {
		sh_request_set_status( $r4['id'], 'lost', array( 'user' => $admin_id, 'reason' => 'availability', 'detail' => 'زمان تأمین با برنامه مشتری سازگار نبود' ) );
	}

	$t = sh_create_ticket( array( 'demo' => 1, 'issue' => 'defect', 'product_id' => $pids['INV-001'], 'model' => 'Enervia EP-PLUS 6kW', 'serial' => 'DEMO-000123', 'purchase_date' => gmdate( 'Y-m-d', strtotime( '-90 days' ) ), 'desc' => 'اینورتر هنگام شارژ باتری کد خطای نمونه E-021 نمایش می‌دهد.', 'contact' => array( 'name' => 'کارشناس خرید آلفا (نمونه)', 'phone' => '09000000003' ), 'user' => $buyer, 'org' => $org_a ) );
	if ( ! is_wp_error( $t ) ) {
		update_post_meta( $t['id'], '_sh_status', 'info_needed' );
		sh_push_meta( $t['id'], '_sh_history', array( 'time' => time(), 'user' => $admin_id, 'to' => 'info_needed', 'note' => '' ) );
		sh_push_meta( $t['id'], '_sh_internal_notes', array( 'time' => time(), 'user' => $admin_id, 'text' => 'لطفاً عکس برچسب مشخصات و تنظیمات نوع باتری در اینورتر را ارسال کنید.', 'public' => true ) );
	}

	/* Menus */
	$menus = array();
	$primary = wp_create_nav_menu( 'منوی اصلی (نمایشی)' );
	if ( ! is_wp_error( $primary ) ) {
		$menus[] = $primary;
		$items   = array(
			array( 'محصولات', sh_shop_url() ),
			array( 'راهکارها', get_post_type_archive_link( 'sh_solution' ) ),
			array( 'پروژه‌ها', get_post_type_archive_link( 'sh_project' ) ),
			array( 'خدمات', sh_page_url( 'services' ) ),
			array( 'مقالات', sh_page_url( 'knowledge' ) ),
			array( 'درباره ما', sh_page_url( 'about' ) ),
		);
		foreach ( $items as $i => $it ) {
			wp_update_nav_menu_item( $primary, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1 ) );
		}
		$locations            = (array) get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $primary;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
	update_option( 'sh_demo_menus', $menus );
	update_option( 'sh_demo_ids', $ids );
	set_transient( 'sh_demo_credentials', array_values( $creds ), 10 * MINUTE_IN_SECONDS );
	return true;
}
