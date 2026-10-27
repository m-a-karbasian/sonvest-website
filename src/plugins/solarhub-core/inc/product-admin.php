<?php
/**
 * Product edit screen: technical specs, supply, pricing, commercial terms, warranties, documents.
 */

defined( 'ABSPATH' ) || exit;

function sh_product_commercial_fields() {
	return array(
		'_sh_min_order'      => array( 'label' => 'حداقل سفارش (عدد)', 'type' => 'number' ),
		'_sh_units_package'  => array( 'label' => 'تعداد در هر بسته', 'type' => 'number' ),
		'_sh_units_pallet'   => array( 'label' => 'تعداد در هر پالت', 'type' => 'number' ),
		'_sh_dispatch'       => array( 'label' => 'محل بارگیری/ارسال', 'type' => 'text' ),
		'_sh_lead_time'      => array( 'label' => 'زمان تأمین تقریبی', 'type' => 'text' ),
		'_sh_shipping_terms' => array( 'label' => 'شرایط ارسال', 'type' => 'text' ),
		'_sh_tax'            => array( 'label' => 'وضعیت مالیات', 'type' => 'text' ),
	);
}

function sh_product_warranty_fields() {
	return array(
		'product'     => 'گارانتی محصول',
		'performance' => 'گارانتی عملکرد',
	);
}

function sh_warranty_parts() {
	return array(
		'provider'   => 'ارائه‌دهنده',
		'duration'   => 'مدت',
		'conditions' => 'شرایط',
		'exclusions' => 'موارد خارج از پوشش',
		'claim'      => 'روند درخواست',
	);
}

add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'sh_product', 'اطلاعات فنی و تجاری سانوست', 'sh_render_product_box', 'product', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	wp_enqueue_style( 'sh-admin', SH_CORE_URL . 'assets/admin.css', array(), SH_CORE_VERSION );
	wp_enqueue_script( 'sh-admin', SH_CORE_URL . 'assets/admin.js', array( 'jquery' ), SH_CORE_VERSION, true );
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
	}
} );

function sh_admin_field( $name, $label, $value, $type = 'text', $options = array(), $help = '' ) {
	$id = 'f' . md5( $name );
	echo '<p class="sh-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	if ( 'select' === $type ) {
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">— نامشخص —</option>';
		foreach ( $options as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
	} elseif ( 'textarea' === $type ) {
		echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="2">' . esc_textarea( $value ) . '</textarea>';
	} else {
		$t = in_array( $type, array( 'number', 'date' ), true ) ? $type : 'text';
		echo '<input type="' . esc_attr( $t ) . '" ' . ( 'number' === $t ? 'step="any"' : '' ) . ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}
	if ( $help ) {
		echo '<span class="description">' . esc_html( $help ) . '</span>';
	}
	echo '</p>';
}

function sh_render_product_box( $post ) {
	$id = $post->ID;
	wp_nonce_field( 'sh_product_save', 'sh_product_nonce' );
	$m = function ( $k ) use ( $id ) {
		return get_post_meta( $id, $k, true );
	};

	echo '<div class="sh-box">';

	echo '<h3>شناسه و جستجو</h3><div class="sh-grid">';
	sh_admin_field( '_sh_name_en', 'نام انگلیسی', $m( '_sh_name_en' ) );
	sh_admin_field( '_sh_aliases', 'نام‌ها و کدهای دیگر برای جستجو', $m( '_sh_aliases' ), 'text', array(), 'با فاصله جدا کنید.' );
	echo '<p class="sh-field"><label><input type="checkbox" name="_sh_demo" value="1" ' . checked( 1, (int) $m( '_sh_demo' ), false ) . '> داده نمایشی (با بازنشانی داده نمایشی حذف می‌شود)</label></p>';
	sh_admin_field( '_sh_model_code', 'کد مدل دقیق سازنده', $m( '_sh_model_code' ), 'text', array(), 'خالی = «نیازمند تأیید». فقط از دیتاشیت یا پلاک سازنده.' );
	echo '</div><p class="description">«شناسه محصول (SKU)» ووکامرس کد کاتالوگ داخلی است (مثلاً INV-001) و جستجوپذیر است.</p>';

	// Provenance from the reference catalog: internal only, never rendered on the public site.
	$src = $m( '_sh_source_page' );
	if ( $src || $m( '_sh_price_status' ) || $m( '_sh_internal_note' ) ) {
		$status_labels = array(
			'reference_excluding_vat' => 'قیمت مرجع تومانی بدون مالیات (منبع عمومی)',
			'currency_unverified'     => 'مبلغ با واحد پول تأییدنشده — نمایش «استعلام قیمت»',
			'quote_required'          => 'قیمت منتشر نشده — نمایش «استعلام قیمت»',
		);
		echo '<div class="notice-inline"><strong>منشأ داده (داخلی):</strong> ';
		echo 'منبع: ' . ( $src ? '<a href="' . esc_url( $src ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( urldecode( $src ) ) . '</a>' : '—' );
		echo ' · بررسی: ' . esc_html( $m( '_sh_source_checked' ) );
		echo ' · وضعیت قیمت: ' . esc_html( $status_labels[ $m( '_sh_price_status' ) ] ?? '—' );
		if ( '' !== (string) $m( '_sh_ref_amount_raw' ) && 'currency_unverified' === $m( '_sh_price_status' ) ) {
			echo ' · عدد ثبت‌شده در منبع: ' . esc_html( $m( '_sh_ref_amount_raw' ) ) . ' (واحد نامشخص؛ نمایش داده نمی‌شود)';
		}
		echo ' · وضعیت تصویر: ' . esc_html( $m( '_sh_image_status' ) );
		if ( $m( '_sh_internal_note' ) ) {
			echo '<br><strong>یادداشت:</strong> ' . esc_html( $m( '_sh_internal_note' ) );
		}
		echo '</div>';
	}
	echo '<div class="sh-grid">';
	sh_admin_field( '_sh_image_caption', 'توضیح منشأ تصویر (نمایش در صفحه محصول)', $m( '_sh_image_caption' ), 'text', array(), 'خالی = متن پیش‌فرض بر اساس وضعیت تصویر' );
	echo '</div>';

	$states = array();
	foreach ( sh_supply_states() as $k => $s ) {
		$states[ $k ] = $s['label'];
	}
	echo '<h3>وضعیت تأمین</h3><div class="sh-grid">';
	sh_admin_field( '_sh_supply', 'وضعیت', $m( '_sh_supply' ), 'select', $states );
	sh_admin_field( '_sh_supply_verified', 'تاریخ آخرین تأیید موجودی', $m( '_sh_supply_verified' ), 'date', array(), 'پس از ' . sh_opt( 'stock_stale_days', 14 ) . ' روز، «موجود» به «نیازمند تأیید» تبدیل می‌شود.' );
	echo '</div>';

	echo '<h3>قیمت عمومی</h3><p class="description">اگر قیمت معتبر ندارید خالی بگذارید تا «قیمت نیازمند استعلام» نمایش داده شود. قیمت منقضی‌شده به‌صورت خودکار پنهان می‌شود.</p><div class="sh-grid">';
	sh_admin_field( '_sh_price_amount', 'مبلغ', $m( '_sh_price_amount' ), 'number' );
	sh_admin_field( '_sh_price_currency', 'واحد پول', $m( '_sh_price_currency' ) ?: 'toman', 'select', sh_currencies() );
	sh_admin_field( '_sh_price_unit', 'مبنای قیمت', $m( '_sh_price_unit' ) ?: 'piece', 'select', sh_price_units() );
	sh_admin_field( '_sh_price_type', 'نوع قیمت', $m( '_sh_price_type' ) ?: 'indicative', 'select', array( 'indicative' => 'تقریبی', 'firm' => 'قطعی', 'reference' => 'قیمت مرجع منبع عمومی' ) );
	sh_admin_field( '_sh_price_vat', 'مالیات بر ارزش افزوده', $m( '_sh_price_vat' ), 'select', array( 'excluded' => 'بدون مالیات' ) );
	sh_admin_field( '_sh_price_updated', 'تاریخ به‌روزرسانی قیمت', $m( '_sh_price_updated' ), 'date' );
	sh_admin_field( '_sh_price_valid_days', 'مدت اعتبار (روز)', $m( '_sh_price_valid_days' ), 'number', array(), 'خالی = پیش‌فرض تنظیمات (' . sh_opt( 'price_stale_days', 30 ) . ' روز)' );
	echo '</div>';

	echo '<h3>شرایط تجاری</h3><div class="sh-grid">';
	foreach ( sh_product_commercial_fields() as $k => $f ) {
		sh_admin_field( $k, $f['label'], $m( $k ), $f['type'] );
	}
	echo '</div>';

	foreach ( sh_product_warranty_fields() as $wk => $wl ) {
		echo '<h3>' . esc_html( $wl ) . '</h3><div class="sh-grid">';
		foreach ( sh_warranty_parts() as $pk => $pl ) {
			sh_admin_field( '_sh_w_' . $wk . '_' . $pk, $pl, $m( '_sh_w_' . $wk . '_' . $pk ), in_array( $pk, array( 'conditions', 'exclusions', 'claim' ), true ) ? 'textarea' : 'text' );
		}
		echo '</div>';
	}

	echo '<h3>مستندات قابل دانلود</h3><p class="description">فقط فایل واقعی مربوط به همین مدل را پیوست کنید. سند پیوست‌نشده در سایت «در دسترس نیست» نمایش داده می‌شود.</p><div class="sh-grid">';
	foreach ( sh_document_types() as $dk => $dl ) {
		$att = (int) $m( '_sh_doc_' . $dk );
		echo '<p class="sh-field sh-media"><label>' . esc_html( $dl ) . '</label>';
		echo '<input type="hidden" name="_sh_doc_' . esc_attr( $dk ) . '" value="' . esc_attr( $att ?: '' ) . '">';
		echo '<span class="sh-media-name">' . ( $att ? esc_html( basename( (string) get_attached_file( $att ) ) ) : 'بدون فایل' ) . '</span> ';
		echo '<button type="button" class="button sh-media-pick">انتخاب فایل</button> <button type="button" class="button-link sh-media-clear">حذف</button></p>';
	}
	echo '</div>';

	$schema_key = sh_product_schema_key( $id );
	echo '<h3>مشخصات فنی</h3>';
	if ( ! $schema_key ) {
		echo '<p class="notice-inline">ابتدا یکی از دسته‌های اصلی (پنل، اینورتر، باتری، سازه، حفاظت) را انتخاب و محصول را ذخیره کنید تا فیلدهای فنی همان دسته نمایش داده شود.</p>';
	} else {
		$schema = sh_category_schemas()[ $schema_key ];
		echo '<p class="description">دسته: ' . esc_html( $schema['label'] ) . ' — مشخصات فقط برای همین مدل دقیق وارد شود.</p><div class="sh-grid">';
		foreach ( $schema['specs'] as $sk => $field ) {
			$label = $field['label'] . ( ! empty( $field['unit'] ) ? ' (' . $field['unit'] . ')' : '' );
			sh_admin_field( '_sh_spec_' . $sk, $label, $m( '_sh_spec_' . $sk ), 'select' === $field['type'] ? 'select' : ( 'number' === $field['type'] ? 'number' : 'text' ), $field['options'] ?? array() );
		}
		echo '</div><div class="sh-grid">';
		sh_admin_field( '_sh_spec_source', 'منبع مشخصات', $m( '_sh_spec_source' ), 'text', array(), 'مثلاً دیتاشیت سازنده، نسخه و تاریخ' );
		sh_admin_field( '_sh_spec_reviewed', 'تاریخ بازبینی مشخصات', $m( '_sh_spec_reviewed' ), 'date' );
		echo '</div>';
	}

	if ( function_exists( 'sh_restock_demand' ) ) {
		$d = sh_restock_demand( $id );
		echo '<h3>تقاضای اطلاع از موجودی</h3><p>' . esc_html( sprintf( '%d درخواست فعال، مجموع تعداد اعلام‌شده: %d (این عدد سفارش قطعی نیست).', $d['active'], $d['qty'] ) ) . '</p>';
	}
	echo '</div>';
}

add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
	if ( ! isset( $_POST['sh_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_product_nonce'] ) ), 'sh_product_save' ) ) {
		return;
	}
	$text = function ( $k ) {
		return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	};
	$area = function ( $k ) {
		return isset( $_POST[ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : '';
	};
	$num = function ( $k ) {
		$v = isset( $_POST[ $k ] ) ? sh_parse_number( wp_unslash( $_POST[ $k ] ) ) : null;
		return null === $v ? '' : $v;
	};

	$old_supply = get_post_meta( $post_id, '_sh_supply', true );

	update_post_meta( $post_id, '_sh_name_en', $text( '_sh_name_en' ) );
	update_post_meta( $post_id, '_sh_aliases', $text( '_sh_aliases' ) );
	update_post_meta( $post_id, '_sh_model_code', $text( '_sh_model_code' ) );
	update_post_meta( $post_id, '_sh_image_caption', $text( '_sh_image_caption' ) );
	update_post_meta( $post_id, '_sh_demo', empty( $_POST['_sh_demo'] ) ? 0 : 1 );

	$supply = $text( '_sh_supply' );
	update_post_meta( $post_id, '_sh_supply', isset( sh_supply_states()[ $supply ] ) ? $supply : 'confirm' );
	update_post_meta( $post_id, '_sh_supply_verified', sh_clean_date( $text( '_sh_supply_verified' ) ) );

	update_post_meta( $post_id, '_sh_price_amount', $num( '_sh_price_amount' ) );
	update_post_meta( $post_id, '_sh_price_currency', isset( sh_currencies()[ $text( '_sh_price_currency' ) ] ) ? $text( '_sh_price_currency' ) : 'toman' );
	update_post_meta( $post_id, '_sh_price_unit', isset( sh_price_units()[ $text( '_sh_price_unit' ) ] ) ? $text( '_sh_price_unit' ) : 'piece' );
	update_post_meta( $post_id, '_sh_price_type', in_array( $text( '_sh_price_type' ), array( 'firm', 'reference' ), true ) ? $text( '_sh_price_type' ) : 'indicative' );
	update_post_meta( $post_id, '_sh_price_vat', 'excluded' === $text( '_sh_price_vat' ) ? 'excluded' : '' );
	update_post_meta( $post_id, '_sh_price_updated', sh_clean_date( $text( '_sh_price_updated' ) ) );
	update_post_meta( $post_id, '_sh_price_valid_days', $num( '_sh_price_valid_days' ) );

	foreach ( sh_product_commercial_fields() as $k => $f ) {
		update_post_meta( $post_id, $k, 'number' === $f['type'] ? $num( $k ) : $text( $k ) );
	}
	foreach ( array_keys( sh_product_warranty_fields() ) as $wk ) {
		foreach ( array_keys( sh_warranty_parts() ) as $pk ) {
			update_post_meta( $post_id, '_sh_w_' . $wk . '_' . $pk, $area( '_sh_w_' . $wk . '_' . $pk ) );
		}
	}
	foreach ( array_keys( sh_document_types() ) as $dk ) {
		update_post_meta( $post_id, '_sh_doc_' . $dk, absint( $_POST[ '_sh_doc_' . $dk ] ?? 0 ) ?: '' );
	}

	$schema = sh_product_schema( $post_id );
	if ( $schema ) {
		foreach ( $schema['specs'] as $sk => $field ) {
			$k = '_sh_spec_' . $sk;
			if ( ! isset( $_POST[ $k ] ) ) {
				continue;
			}
			if ( 'number' === $field['type'] ) {
				update_post_meta( $post_id, $k, $num( $k ) );
			} elseif ( 'select' === $field['type'] ) {
				$v = $text( $k );
				update_post_meta( $post_id, $k, isset( $field['options'][ $v ] ) ? $v : '' );
			} else {
				update_post_meta( $post_id, $k, $text( $k ) );
			}
		}
		update_post_meta( $post_id, '_sh_spec_source', $text( '_sh_spec_source' ) );
		update_post_meta( $post_id, '_sh_spec_reviewed', sh_clean_date( $text( '_sh_spec_reviewed' ) ) );
	}

	sh_reindex_product( $post_id );

	$new_supply = get_post_meta( $post_id, '_sh_supply', true );
	if ( $old_supply !== $new_supply && in_array( $new_supply, array( 'in_stock', 'to_source' ), true ) ) {
		do_action( 'sh_product_became_available', $post_id );
	}
}, 20 );

/** Product list column for supply status. */
add_filter( 'manage_edit-product_columns', function ( $cols ) {
	$cols['sh_supply'] = 'وضعیت تأمین';
	return $cols;
} );
add_action( 'manage_product_posts_custom_column', function ( $col, $post_id ) {
	if ( 'sh_supply' === $col ) {
		$s = sh_supply_states()[ sh_product_supply( $post_id ) ];
		echo esc_html( $s['label'] );
		if ( sh_is_demo_record( $post_id ) ) {
			echo ' <span class="sh-pill">نمایشی</span>';
		}
	}
}, 10, 2 );
