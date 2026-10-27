<?php
/**
 * Central settings: brand, contact, commitments, services, modules, commerce rules, demo mode.
 */

defined( 'ABSPATH' ) || exit;

function sh_settings_fields() {
	return array(
		'brand'       => array(
			'title'  => 'هویت برند',
			'fields' => array(
				'brand_name'    => array( 'label' => 'نام برند (فارسی)', 'type' => 'text', 'default' => 'سانوست' ),
				'brand_name_en' => array( 'label' => 'نام لاتین', 'type' => 'text', 'default' => 'SONVEST' ),
				'tagline'       => array( 'label' => 'شعار کوتاه', 'type' => 'text', 'default' => 'تأمین پنل خورشیدی و تجهیزات برای کسب‌وکارها' ),
				'color_primary' => array( 'label' => 'رنگ اصلی (سبز تیره)', 'type' => 'color', 'default' => '#103F3A' ),
				'color_accent'  => array( 'label' => 'رنگ تأکیدی (کهربایی خورشیدی)', 'type' => 'color', 'default' => '#FFB627' ),
			),
		),
		'contact'     => array(
			'title'  => 'اطلاعات تماس',
			'desc'   => 'هر فیلدی که خالی بماند در سایت نمایش داده نمی‌شود. از اطلاعات تماس واقعی و مجاز استفاده کنید.',
			'fields' => array(
				'phone_sales'   => array( 'label' => 'تلفن فروش', 'type' => 'text', 'default' => '' ),
				'phone_support' => array( 'label' => 'تلفن پشتیبانی', 'type' => 'text', 'default' => '' ),
				'email_sales'   => array( 'label' => 'ایمیل فروش', 'type' => 'email', 'default' => '' ),
				'email_support' => array( 'label' => 'ایمیل پشتیبانی', 'type' => 'email', 'default' => '' ),
				'address'       => array( 'label' => 'نشانی', 'type' => 'textarea', 'default' => '' ),
				'hours'         => array( 'label' => 'ساعات پاسخ‌گویی', 'type' => 'text', 'default' => '' ),
				'service_area'  => array( 'label' => 'محدوده خدمات و ارسال', 'type' => 'text', 'default' => '' ),
				'legal_info'    => array( 'label' => 'اطلاعات حقوقی قابل انتشار', 'type' => 'textarea', 'default' => '' ),
				'notify_email'  => array( 'label' => 'ایمیل اطلاع‌رسانی درخواست جدید به تیم فروش', 'type' => 'email', 'default' => '' ),
			),
		),
		'commitments' => array(
			'title'  => 'تعهدات قابل انتشار',
			'desc'   => 'فقط تعهداتی را فعال کنید که از نظر عملیاتی پشتیبانی می‌شوند.',
			'fields' => array(
				'response_time_enabled' => array( 'label' => 'نمایش زمان پاسخ‌گویی', 'type' => 'checkbox', 'default' => 0 ),
				'response_time_text'    => array( 'label' => 'متن زمان پاسخ‌گویی', 'type' => 'text', 'default' => 'حداکثر یک روز کاری' ),
				'benefits'              => array(
					'label'   => 'نوار مزایای صفحه اصلی (هر خط: عنوان|توضیح)',
					'type'    => 'textarea',
					'default' => "مشخصات شفاف هر مدل|مشخصات ثبت‌شده و موارد تأییدنشده جدا نمایش داده می‌شود\nاستعلام عمده و پروژه‌ای|ثبت چند قلم یا بارگذاری فهرست خرید در یک درخواست\nقیمت با وضعیت روشن|قیمت مرجع، بدون مالیات یا نیازمند استعلام؛ بدون عدد حدسی\nپیگیری امن درخواست|کد پیگیری اختصاصی برای هر درخواست",
				),
			),
		),
		'services'    => array(
			'title'  => 'خدمات فعال',
			'desc'   => 'فقط خدماتی را فعال کنید که کسب‌وکار واقعاً ارائه می‌دهد. خدمات غیرفعال در سایت نمایش داده نمی‌شوند.',
			'fields' => array(
				'svc_consult'     => array( 'label' => 'بررسی نیاز و مشاوره انتخاب تجهیزات', 'type' => 'checkbox', 'default' => 1 ),
				'svc_design'      => array( 'label' => 'طراحی سیستم', 'type' => 'checkbox', 'default' => 0 ),
				'svc_visit'       => array( 'label' => 'بازدید از محل', 'type' => 'checkbox', 'default' => 0 ),
				'svc_install'     => array( 'label' => 'نصب و راه‌اندازی', 'type' => 'checkbox', 'default' => 0 ),
				'svc_maintenance' => array( 'label' => 'نگهداری و سرویس دوره‌ای', 'type' => 'checkbox', 'default' => 0 ),
			),
		),
		'modules'     => array(
			'title'  => 'ماژول‌ها',
			'fields' => array(
				'projects_enabled'  => array( 'label' => 'نمایش بخش پروژه‌ها (فقط با محتوای معتبر یا نمونه برچسب‌دار)', 'type' => 'checkbox', 'default' => 1 ),
				'approvals_enabled' => array( 'label' => 'امکان تأیید داخلی خرید برای سازمان‌ها', 'type' => 'checkbox', 'default' => 1 ),
				'estimator_enabled' => array( 'label' => 'ابزارهای برآورد اولیه', 'type' => 'checkbox', 'default' => 1 ),
			),
		),
		'commerce'    => array(
			'title'  => 'قواعد تجاری',
			'fields' => array(
				'price_stale_days' => array( 'label' => 'اعتبار پیش‌فرض قیمت (روز)', 'type' => 'number', 'default' => 30 ),
				'stock_stale_days' => array( 'label' => 'اعتبار تأیید موجودی (روز)', 'type' => 'number', 'default' => 14 ),
				'upload_max_mb'    => array( 'label' => 'حداکثر حجم هر فایل بارگذاری (مگابایت)', 'type' => 'number', 'default' => 8 ),
			),
		),
		'system'      => array(
			'title'  => 'سیستم و نسخه نمایشی',
			'fields' => array(
				'demo_mode'    => array( 'label' => 'نسخه نمایشی (برچسب «نسخه نمایشی»، بدون ارسال پیام واقعی)', 'type' => 'checkbox', 'default' => 1 ),
				'remote_fonts' => array( 'label' => 'بارگذاری فونت وزیرمتن از Google Fonts (در صورت نبود فایل محلی)', 'type' => 'checkbox', 'default' => 1 ),
				'datalayer'    => array( 'label' => 'ارسال رویدادهای بدون اطلاعات شخصی به dataLayer', 'type' => 'checkbox', 'default' => 1 ),
			),
		),
	);
}

function sh_settings_defaults() {
	$out = array();
	foreach ( sh_settings_fields() as $section ) {
		foreach ( $section['fields'] as $key => $f ) {
			$out[ $key ] = $f['default'];
		}
	}
	return $out;
}

function sh_opt( $key, $default = null ) {
	static $opts = null;
	if ( null === $opts || doing_action( 'update_option_sh_settings' ) ) {
		$opts = wp_parse_args( (array) get_option( 'sh_settings', array() ), sh_settings_defaults() );
	}
	return array_key_exists( $key, $opts ) ? $opts[ $key ] : $default;
}

function sh_enabled_services() {
	$all = array(
		'consult'     => array( 'title' => 'بررسی نیاز و مشاوره انتخاب تجهیزات', 'desc' => 'اطلاعات کسب‌وکار، محل و مصرف شما بررسی می‌شود و مسیر مناسب، دسته‌های تجهیزات و اطلاعات تکمیلی لازم اعلام می‌شود.', 'icon' => 'clipboard' ),
		'design'      => array( 'title' => 'طراحی سیستم', 'desc' => 'طراحی آرایش پنل، انتخاب اینورتر و حفاظت بر اساس داده‌های تأییدشده محل.', 'icon' => 'grid' ),
		'visit'       => array( 'title' => 'بازدید از محل', 'desc' => 'بازدید کارشناس برای بررسی سازه، سایه، دسترسی و تأسیسات برق.', 'icon' => 'map' ),
		'install'     => array( 'title' => 'نصب و راه‌اندازی', 'desc' => 'اجرای نصب، راه‌اندازی و تحویل مستندات.', 'icon' => 'tool' ),
		'maintenance' => array( 'title' => 'نگهداری و سرویس دوره‌ای', 'desc' => 'بازدیدهای دوره‌ای، شست‌وشو و بررسی عملکرد طبق قرارداد.', 'icon' => 'refresh' ),
	);
	$out = array();
	foreach ( $all as $key => $svc ) {
		if ( sh_opt( 'svc_' . $key ) ) {
			$out[ $key ] = $svc;
		}
	}
	return $out;
}

/** Contact items that actually have values. */
function sh_contact_items() {
	$items = array();
	$map   = array(
		'phone_sales'   => array( 'تلفن فروش', 'phone', 'tel' ),
		'phone_support' => array( 'تلفن پشتیبانی', 'phone', 'tel' ),
		'email_sales'   => array( 'ایمیل فروش', 'mail', 'mailto' ),
		'email_support' => array( 'ایمیل پشتیبانی', 'mail', 'mailto' ),
	);
	foreach ( $map as $key => $m ) {
		$v = trim( (string) sh_opt( $key ) );
		if ( '' !== $v ) {
			$items[ $key ] = array( 'label' => $m[0], 'icon' => $m[1], 'value' => $v, 'href' => $m[2] . ':' . preg_replace( '/[^\d+@.\w-]/', '', sh_latin_digits( $v ) ) );
		}
	}
	return $items;
}

add_action( 'admin_menu', function () {
	add_menu_page( 'سانوست', 'سانوست', 'sh_manage', 'solarhub', 'sh_render_reports_page', 'dashicons-lightbulb', 25 );
	add_submenu_page( 'solarhub', 'گزارش فروش', 'گزارش فروش', 'sh_manage', 'solarhub', 'sh_render_reports_page' );
}, 9 );

add_action( 'admin_menu', function () {
	add_submenu_page( 'solarhub', 'تنظیمات سانوست', 'تنظیمات', 'manage_options', 'solarhub-settings', 'sh_render_settings_page' );
}, 20 );

add_action( 'admin_init', function () {
	register_setting( 'sh_settings_group', 'sh_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'sh_sanitize_settings',
		'default'           => array(),
	) );
} );

function sh_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( sh_settings_fields() as $section ) {
		foreach ( $section['fields'] as $key => $f ) {
			$v = $input[ $key ] ?? null;
			switch ( $f['type'] ) {
				case 'checkbox':
					$out[ $key ] = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$out[ $key ] = max( 1, absint( sh_latin_digits( (string) $v ) ) );
					break;
				case 'color':
					$out[ $key ] = sanitize_hex_color( (string) $v ) ?: $f['default'];
					break;
				case 'email':
					$out[ $key ] = sanitize_email( (string) $v );
					break;
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( (string) $v );
					break;
				default:
					$out[ $key ] = sanitize_text_field( (string) $v );
			}
		}
	}
	return $out;
}

function sh_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = wp_parse_args( (array) get_option( 'sh_settings', array() ), sh_settings_defaults() );
	echo '<div class="wrap sh-admin"><h1>تنظیمات سانوست</h1>';
	echo '<p>نام، لوگو (از بخش سفارشی‌سازی پوسته)، رنگ‌ها و اطلاعات تماس از این‌جا در کل سایت اعمال می‌شود.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'sh_settings_group' );
	foreach ( sh_settings_fields() as $section ) {
		echo '<h2>' . esc_html( $section['title'] ) . '</h2>';
		if ( ! empty( $section['desc'] ) ) {
			echo '<p class="description">' . esc_html( $section['desc'] ) . '</p>';
		}
		echo '<table class="form-table" role="presentation">';
		foreach ( $section['fields'] as $key => $f ) {
			$id   = 'sh_' . $key;
			$name = 'sh_settings[' . $key . ']';
			$val  = $opts[ $key ];
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label></th><td>';
			switch ( $f['type'] ) {
				case 'checkbox':
					echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( 1, (int) $val, false ) . '>';
					break;
				case 'textarea':
					echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
					break;
				case 'color':
					echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
					break;
				case 'number':
					echo '<input type="number" min="1" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
					break;
				default:
					echo '<input type="' . ( 'email' === $f['type'] ? 'email' : 'text' ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
	submit_button( 'ذخیره تنظیمات' );
	echo '</form></div>';
}
