<?php
/**
 * Content types: projects/case studies, industry solutions, knowledge articles, campaign landing pages.
 */

defined( 'ABSPATH' ) || exit;

function sh_register_content_types() {
	register_taxonomy( 'sh_industry', array( 'sh_project', 'sh_solution' ), array(
		'labels'            => array( 'name' => 'صنایع', 'singular_name' => 'صنعت', 'add_new_item' => 'افزودن صنعت' ),
		'public'            => true,
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'industry' ),
	) );
	register_post_type( 'sh_project', array(
		'labels'       => array( 'name' => 'پروژه‌ها', 'singular_name' => 'پروژه', 'add_new' => 'پروژه جدید', 'add_new_item' => 'افزودن پروژه', 'edit_item' => 'ویرایش پروژه', 'all_items' => 'همه پروژه‌ها' ),
		'public'       => true,
		'has_archive'  => 'projects',
		'rewrite'      => array( 'slug' => 'projects' ),
		'menu_icon'    => 'dashicons-portfolio',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		'show_in_rest' => true,
	) );
	register_post_type( 'sh_solution', array(
		'labels'       => array( 'name' => 'راهکارها', 'singular_name' => 'راهکار', 'add_new' => 'راهکار جدید', 'add_new_item' => 'افزودن راهکار', 'edit_item' => 'ویرایش راهکار', 'all_items' => 'همه راهکارها' ),
		'public'       => true,
		'has_archive'  => 'solutions',
		'rewrite'      => array( 'slug' => 'solutions' ),
		'menu_icon'    => 'dashicons-building',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'sh_register_content_types', 6 );

function sh_project_service_types() {
	return array(
		'supply'         => 'فقط تأمین تجهیزات',
		'supply_consult' => 'تأمین تجهیزات و مشاوره انتخاب',
		'design_supply'  => 'طراحی و تأمین',
		'turnkey'        => 'طراحی، تأمین و نصب (کامل)',
		'proposal'       => 'پیشنهاد/سناریوی بوت‌کمپ (بدون قرارداد واقعی)',
		'scenario'       => 'سناریوی پیشنهادی فرضی (اجرا نشده)',
	);
}

function sh_content_field_sets() {
	return array(
		'sh_project'  => array(
			'title'  => 'ساختار مطالعه موردی',
			'fields' => array(
				'_sh_city'          => array( 'label' => 'شهر', 'type' => 'text' ),
				'_sh_service_type'  => array( 'label' => 'نقش و نوع خدمت', 'type' => 'select', 'options' => sh_project_service_types() ),
				'_sh_capacity_kwp'  => array( 'label' => 'ظرفیت (kWp)', 'type' => 'number' ),
				'_sh_year'          => array( 'label' => 'سال اجرا', 'type' => 'text' ),
				'_sh_problem'       => array( 'label' => 'مسئله مشتری', 'type' => 'textarea' ),
				'_sh_site'          => array( 'label' => 'شرایط محل', 'type' => 'textarea' ),
				'_sh_role'          => array( 'label' => 'نقش دقیق تأمین‌کننده', 'type' => 'textarea' ),
				'_sh_equipment'     => array( 'label' => 'تجهیزات و دامنه کار', 'type' => 'textarea' ),
				'_sh_constraints'   => array( 'label' => 'محدودیت‌ها و فرایند', 'type' => 'textarea' ),
				'_sh_measured'      => array( 'label' => 'نتایج اندازه‌گیری‌شده', 'type' => 'textarea' ),
				'_sh_measure_basis' => array( 'label' => 'دوره و مبنای اندازه‌گیری', 'type' => 'text' ),
				'_sh_estimated'     => array( 'label' => 'برآوردهای طراحی (جدا از نتایج واقعی)', 'type' => 'textarea' ),
				'_sh_evidence'      => array( 'label' => 'مستندات و مجوز انتشار (عکس، بازخورد، اسناد)', 'type' => 'textarea' ),
				'_sh_demo'          => array( 'label' => 'نمونه نمایشی (با برچسب «نمونه آموزشی» نمایش داده می‌شود)', 'type' => 'checkbox' ),
				'_sh_case_kind'     => array( 'label' => 'نوع مطالعه موردی («فرضی» با برچسب «مطالعه موردی فرضی» نمایش داده می‌شود)', 'type' => 'select', 'options' => sh_case_kinds() ),
				'_sh_sector'        => array( 'label' => 'بخش (روی کارت)', 'type' => 'text' ),
				'_sh_objective'     => array( 'label' => 'هدف اصلی (روی کارت)', 'type' => 'text' ),
				'_sh_capacity_label' => array( 'label' => 'شرح ظرفیت پیشنهادی (روی کارت)', 'type' => 'text' ),
			),
		),
		'sh_solution' => array(
			'title'  => 'ساختار صفحه راهکار',
			'fields' => array(
				'_sh_audience'      => array( 'label' => 'مخاطب (یک خط)', 'type' => 'text' ),
				'_sh_problems'      => array( 'label' => 'مسائل واقعی مشتری (هر خط یک مورد)', 'type' => 'textarea' ),
				'_sh_info_required' => array( 'label' => 'اطلاعات لازم برای بررسی (هر خط یک مورد)', 'type' => 'textarea' ),
				'_sh_approaches'    => array( 'label' => 'رویکردهای قابل ارائه (هر خط: عنوان|توضیح)', 'type' => 'textarea' ),
				'_sh_limitations'   => array( 'label' => 'محدودیت‌ها و نکات مهم (هر خط یک مورد)', 'type' => 'textarea' ),
				'_sh_related_cats'  => array( 'label' => 'دسته‌های مرتبط (نامک‌ها با کاما)', 'type' => 'text' ),
				'_sh_form'          => array( 'label' => 'فرم مناسب', 'type' => 'select', 'options' => array( 'assessment' => 'بررسی نیاز کسب‌وکار', 'backup' => 'بررسی نیاز برق پشتیبان', 'wholesale' => 'خرید عمده', 'quote' => 'سبد استعلام' ) ),
				'_sh_demo'          => array( 'label' => 'داده نمایشی', 'type' => 'checkbox' ),
			),
		),
		'post'        => array(
			'title'  => 'منابع، بازبینی و پیوند به کاتالوگ',
			'fields' => array(
				'_sh_reviewed'         => array( 'label' => 'تاریخ آخرین بازبینی', 'type' => 'date' ),
				'_sh_reviewer'         => array( 'label' => 'بازبینی‌کننده/مسئول فنی', 'type' => 'text' ),
				'_sh_sources'          => array( 'label' => 'منابع معتبر؛ هر خط یک منبع: «عنوان | نشانی اینترنتی» (الزامی برای ادعای فنی، مقررات، تعرفه و تسهیلات)', 'type' => 'textarea' ),
				'_sh_related_products' => array( 'label' => 'محصولات مرتبط (شناسه یا SKU، با کاما)', 'type' => 'text' ),
				'_sh_related_cats'     => array( 'label' => 'دسته‌های مرتبط کاتالوگ (زیر مقاله نمایش داده می‌شوند)', 'type' => 'product_cats' ),
				'_sh_editor_note'      => array( 'label' => 'یادداشت داخلی سردبیری (در سایت نمایش داده نمی‌شود)', 'type' => 'textarea' ),
				'_sh_demo'             => array( 'label' => 'داده نمایشی', 'type' => 'checkbox' ),
			),
		),
		'page'        => array(
			'title'  => 'تنظیمات صفحه کمپین (فقط برای قالب «صفحه کمپین»)',
			'fields' => array(
				'_sh_landing_route' => array( 'label' => 'مسیر اقدام اصلی', 'type' => 'select', 'options' => array( 'wholesale' => 'درخواست خرید عمده', 'backup' => 'بررسی نیاز برق پشتیبان', 'assessment' => 'بررسی نیاز کسب‌وکار', 'quote' => 'سبد استعلام' ) ),
				'_sh_landing_offer' => array( 'label' => 'پیشنهاد اصلی (یک جمله)', 'type' => 'text' ),
				'_sh_landing_evidence' => array( 'label' => 'شواهد مرتبط (هر خط یک مورد قابل اثبات)', 'type' => 'textarea' ),
			),
		),
	);
}

add_action( 'add_meta_boxes', function ( $post_type, $post ) {
	$sets = sh_content_field_sets();
	if ( ! isset( $sets[ $post_type ] ) ) {
		return;
	}
	if ( 'page' === $post_type && 'page-templates/landing.php' !== get_post_meta( $post->ID, '_wp_page_template', true ) ) {
		return;
	}
	add_meta_box( 'sh_content_' . $post_type, $sets[ $post_type ]['title'], function ( $post ) use ( $sets, $post_type ) {
		wp_nonce_field( 'sh_content_save', 'sh_content_nonce' );
		echo '<div class="sh-box"><div class="sh-grid">';
		foreach ( $sets[ $post_type ]['fields'] as $k => $f ) {
			$v = get_post_meta( $post->ID, $k, true );
			if ( 'checkbox' === $f['type'] ) {
				echo '<p class="sh-field"><label><input type="checkbox" name="' . esc_attr( $k ) . '" value="1" ' . checked( 1, (int) $v, false ) . '> ' . esc_html( $f['label'] ) . '</label></p>';
			} elseif ( 'product_cats' === $f['type'] ) {
				$chosen = sh_csv_list( $v );
				$terms  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
				echo '<fieldset class="sh-field sh-field-wide"><legend>' . esc_html( $f['label'] ) . '</legend><div class="sh-checks">';
				foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
					echo '<label><input type="checkbox" name="' . esc_attr( $k ) . '[]" value="' . esc_attr( $t->slug ) . '" ' . checked( in_array( $t->slug, $chosen, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
				}
				echo '</div></fieldset>';
			} else {
				sh_admin_field( $k, $f['label'], $v, $f['type'], $f['options'] ?? array() );
			}
		}
		echo '</div></div>';
	}, $post_type, 'normal', 'high' );
}, 10, 2 );

add_action( 'save_post', function ( $post_id, $post ) {
	$sets = sh_content_field_sets();
	if ( ! isset( $sets[ $post->post_type ] ) || ! isset( $_POST['sh_content_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_content_nonce'] ) ), 'sh_content_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( $sets[ $post->post_type ]['fields'] as $k => $f ) {
		$raw = wp_unslash( $_POST[ $k ] ?? '' );
		switch ( $f['type'] ) {
			case 'product_cats':
				$v = implode( ',', array_filter( array_map( 'sanitize_title', (array) $raw ), fn( $s ) => term_exists( $s, 'product_cat' ) ) );
				break;
			case 'checkbox':
				$v = empty( $raw ) ? 0 : 1;
				break;
			case 'textarea':
				$v = sanitize_textarea_field( $raw );
				break;
			case 'number':
				$n = sh_parse_number( $raw );
				$v = null === $n ? '' : $n;
				break;
			case 'date':
				$v = sh_clean_date( $raw );
				break;
			case 'select':
				$v = isset( $f['options'][ $raw ] ) ? $raw : '';
				break;
			default:
				$v = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, $k, $v );
	}
}, 10, 2 );

/** Split a textarea meta into trimmed non-empty lines. */
function sh_meta_lines( $post_id, $key ) {
	return array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $post_id, $key, true ) ) ) ) );
}

/** Comma-separated meta value as a list of trimmed, non-empty strings. */
function sh_csv_list( $value ) {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
}

/** Resolve related product references (IDs or SKUs) to product objects. */
function sh_resolve_products( $refs ) {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $refs ) ) ) as $ref ) {
		$id = ctype_digit( $ref ) ? (int) $ref : wc_get_product_id_by_sku( $ref );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( $p && 'publish' === $p->get_status() ) {
			$out[] = $p;
		}
	}
	return $out;
}

/** Project archive filtering by industry, city, service type and capacity. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'sh_project' ) ) {
		return;
	}
	$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	$mq = array();
	if ( ! empty( $_GET['city'] ) ) {
		$mq[] = array( 'key' => '_sh_city', 'value' => sanitize_text_field( wp_unslash( $_GET['city'] ) ) );
	}
	if ( ! empty( $_GET['service'] ) && isset( sh_project_service_types()[ $_GET['service'] ] ) ) {
		$mq[] = array( 'key' => '_sh_service_type', 'value' => sanitize_key( $_GET['service'] ) );
	}
	$caps = sh_project_capacity_buckets();
	if ( ! empty( $_GET['capacity'] ) && isset( $caps[ $_GET['capacity'] ] ) ) {
		list( $min, $max ) = array_map( 'floatval', explode( '-', sanitize_text_field( wp_unslash( $_GET['capacity'] ) ) ) );
		$mq[] = array( 'key' => '_sh_capacity_kwp', 'value' => array( $min, $max ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(12,2)' );
	}
	if ( $mq ) {
		$q->set( 'meta_query', $mq );
	}
	if ( ! empty( $_GET['industry'] ) ) {
		$q->set( 'tax_query', array( array( 'taxonomy' => 'sh_industry', 'field' => 'slug', 'terms' => sanitize_title( wp_unslash( $_GET['industry'] ) ) ) ) );
	}
} );

function sh_project_capacity_buckets() {
	return array(
		'0-49.99'    => 'کمتر از ۵۰ کیلووات',
		'50-199.99'  => '۵۰ تا ۲۰۰ کیلووات',
		'200-999999' => '۲۰۰ کیلووات و بیشتر',
	);
}

/** Hide the projects section entirely when the module is disabled. */
add_action( 'template_redirect', function () {
	if ( ! sh_opt( 'projects_enabled' ) && ( is_post_type_archive( 'sh_project' ) || is_singular( 'sh_project' ) ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
} );
