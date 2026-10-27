<?php
/**
 * Category specification schemas. One config drives the admin meta box, cards, product spec
 * tables, catalog filters, comparison and guide recommendations.
 *
 * Field keys:
 *   label, unit, type (number|select|text), options (select), card (show on cards),
 *   filter ('multi' for select, 'range' for number with 'ranges'), group.
 */

defined( 'ABSPATH' ) || exit;

function sh_spec_groups() {
	return array(
		'electrical'   => 'مشخصات الکتریکی',
		'construction' => 'ساختار و فناوری',
		'mechanical'   => 'ابعاد و مکانیک',
		'operation'    => 'شرایط کارکرد',
	);
}

function sh_category_schemas() {
	$schemas = array(
		'solar-panels'    => array(
			'label'    => 'پنل خورشیدی',
			'icon'     => 'panel',
			'sort_key' => 'power_w',
			'specs'    => array(
				'power_w'         => array( 'label' => 'توان نامی', 'unit' => 'W', 'type' => 'number', 'card' => true, 'group' => 'electrical', 'filter' => 'range', 'ranges' => array( '0-499' => 'کمتر از ۵۰۰ وات', '500-599' => '۵۰۰ تا ۵۹۹ وات', '600-699' => '۶۰۰ تا ۶۹۹ وات', '700-9999' => '۷۰۰ وات و بیشتر' ) ),
				'cell_tech'       => array( 'label' => 'نوع سلول', 'type' => 'select', 'options' => array( 'n_type' => 'N-Type', 'topcon' => 'N-type TOPCon', 'perc' => 'Mono PERC', 'hjt' => 'HJT' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'facial'          => array( 'label' => 'ساختار دریافت نور', 'type' => 'select', 'options' => array( 'mono' => 'یک‌طرفه (Monofacial)', 'bi' => 'دوطرفه (Bifacial)' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'efficiency'      => array( 'label' => 'راندمان ماژول', 'unit' => '%', 'type' => 'number', 'group' => 'electrical' ),
				'cells'           => array( 'label' => 'تعداد سلول', 'type' => 'number', 'group' => 'construction' ),
				'glass'           => array( 'label' => 'ساختار شیشه', 'type' => 'text', 'group' => 'construction' ),
				'voc'             => array( 'label' => 'ولتاژ مدار باز (Voc)', 'unit' => 'V', 'type' => 'number', 'group' => 'electrical' ),
				'isc'             => array( 'label' => 'جریان اتصال کوتاه (Isc)', 'unit' => 'A', 'type' => 'number', 'group' => 'electrical' ),
				'vmp'             => array( 'label' => 'ولتاژ توان بیشینه (Vmp)', 'unit' => 'V', 'type' => 'number', 'group' => 'electrical' ),
				'imp'             => array( 'label' => 'جریان توان بیشینه (Imp)', 'unit' => 'A', 'type' => 'number', 'group' => 'electrical' ),
				'temp_coeff_pmax' => array( 'label' => 'ضریب دمایی Pmax', 'unit' => '%/°C', 'type' => 'number', 'group' => 'operation' ),
				'max_system_v'    => array( 'label' => 'حداکثر ولتاژ سیستم', 'unit' => 'V', 'type' => 'number', 'group' => 'operation' ),
				'length_mm'       => array( 'label' => 'طول', 'unit' => 'mm', 'type' => 'number', 'group' => 'mechanical' ),
				'width_mm'        => array( 'label' => 'عرض', 'unit' => 'mm', 'type' => 'number', 'group' => 'mechanical' ),
				'weight_kg'       => array( 'label' => 'وزن', 'unit' => 'kg', 'type' => 'number', 'group' => 'mechanical' ),
			),
		),
		'inverters'       => array(
			'label'    => 'اینورتر',
			'icon'     => 'inverter',
			'sort_key' => 'rated_kw',
			'sort_alt' => 'max_out_kw', // Used when the rated power is not known.
			'specs'    => array(
				'inv_type'  => array( 'label' => 'نوع اینورتر', 'type' => 'select', 'options' => array( 'ongrid' => 'متصل به شبکه (On-grid)', 'hybrid' => 'هیبرید (Hybrid)', 'offgrid' => 'مستقل از شبکه (Off-grid)' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'rated_kw'  => array( 'label' => 'توان نامی', 'unit' => 'kW', 'type' => 'number', 'card' => true, 'group' => 'electrical', 'filter' => 'range', 'ranges' => array( '0-9.99' => 'کمتر از ۱۰ کیلووات', '10-49.99' => '۱۰ تا ۵۰ کیلووات', '50-9999' => '۵۰ کیلووات و بیشتر' ) ),
				'max_out_kw' => array( 'label' => 'حداکثر توان خروجی', 'unit' => 'kW', 'type' => 'number', 'card' => true, 'group' => 'electrical', 'filter' => 'range', 'ranges' => array( '0-9.99' => 'کمتر از ۱۰ کیلووات', '10-49.99' => '۱۰ تا ۵۰ کیلووات', '50-9999' => '۵۰ کیلووات و بیشتر' ) ),
				'phase'     => array( 'label' => 'فاز', 'type' => 'select', 'options' => array( '1' => 'تک‌فاز', '3' => 'سه‌فاز' ), 'card' => true, 'group' => 'electrical', 'filter' => 'multi' ),
				'battery_v' => array( 'label' => 'ولتاژ باتری', 'unit' => 'V', 'type' => 'number', 'group' => 'electrical' ),
				'mppt'      => array( 'label' => 'تعداد MPPT', 'type' => 'number', 'group' => 'electrical' ),
				'max_dc_v'  => array( 'label' => 'حداکثر ولتاژ ورودی DC', 'unit' => 'V', 'type' => 'number', 'group' => 'electrical' ),
				'max_eff'   => array( 'label' => 'بیشینه راندمان', 'unit' => '%', 'type' => 'number', 'group' => 'electrical' ),
				'ip'        => array( 'label' => 'درجه حفاظت', 'type' => 'text', 'group' => 'operation' ),
				'weight_kg' => array( 'label' => 'وزن', 'unit' => 'kg', 'type' => 'number', 'group' => 'mechanical' ),
			),
		),
		'batteries'       => array(
			'label'    => 'باتری',
			'icon'     => 'battery',
			'sort_key' => 'nominal_kwh',
			'specs'    => array(
				'nominal_kwh' => array( 'label' => 'ظرفیت اسمی انرژی', 'unit' => 'kWh', 'type' => 'number', 'card' => true, 'group' => 'electrical', 'filter' => 'range', 'ranges' => array( '0-4.99' => 'کمتر از ۵ کیلووات‌ساعت', '5-9.99' => '۵ تا ۱۰ کیلووات‌ساعت', '10-9999' => '۱۰ کیلووات‌ساعت و بیشتر' ) ),
				'nominal_v'   => array( 'label' => 'ولتاژ نامی', 'unit' => 'V', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
				'capacity_ah' => array( 'label' => 'ظرفیت بار', 'unit' => 'Ah', 'type' => 'number', 'group' => 'electrical' ),
				'chemistry'   => array( 'label' => 'نوع شیمی', 'type' => 'select', 'options' => array( 'lfp' => 'لیتیوم آهن فسفات (LiFePO4)', 'agm' => 'سرب‌اسید AGM', 'gel' => 'سرب‌اسید ژل' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'usable_kwh'  => array( 'label' => 'ظرفیت قابل استفاده', 'unit' => 'kWh', 'type' => 'number', 'group' => 'electrical' ),
				'cycles'      => array( 'label' => 'عمر چرخه‌ای اعلام‌شده', 'unit' => 'cycles', 'type' => 'text', 'group' => 'operation' ),
				'dod'         => array( 'label' => 'عمق دشارژ توصیه‌شده', 'unit' => '%', 'type' => 'number', 'group' => 'operation' ),
				'weight_kg'   => array( 'label' => 'وزن', 'unit' => 'kg', 'type' => 'number', 'group' => 'mechanical' ),
			),
		),
		'backup-packages' => array(
			'label'    => 'بسته‌های برق اضطراری',
			'icon'     => 'battery',
			'sort_key' => 'battery_kwh',
			'specs'    => array(
				'inverter_kw'   => array( 'label' => 'توان اینورتر بسته', 'unit' => 'kW', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
				'battery_kwh'   => array( 'label' => 'ظرفیت اسمی باتری بسته', 'unit' => 'kWh', 'type' => 'number', 'card' => true, 'group' => 'electrical', 'filter' => 'range', 'ranges' => array( '0-9.99' => 'کمتر از ۱۰ کیلووات‌ساعت', '10-9999' => '۱۰ کیلووات‌ساعت و بیشتر' ) ),
				'includes'      => array( 'label' => 'اقلام بسته', 'type' => 'text', 'group' => 'construction' ),
				'panels_incl'   => array( 'label' => 'پنل خورشیدی', 'type' => 'select', 'options' => array( 'no' => 'شامل نمی‌شود', 'yes' => 'شامل می‌شود' ), 'card' => true, 'group' => 'construction' ),
			),
		),
		'portable-power'  => array(
			'label'    => 'منبع برق قابل حمل',
			'icon'     => 'battery',
			'sort_key' => 'output_w',
			'specs'    => array(
				'output_w'    => array( 'label' => 'توان خروجی', 'unit' => 'W', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
				'capacity_wh' => array( 'label' => 'ظرفیت انرژی', 'unit' => 'Wh', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
			),
		),
		'accessories'     => array(
			'label'    => 'حفاظت، اتصالات و متعلقات',
			'icon'     => 'tool',
			'sort_key' => '',
			'specs'    => array(
				'item_type'     => array( 'label' => 'نوع قطعه', 'type' => 'select', 'options' => array( 'cable' => 'کابل خورشیدی', 'tool' => 'ابزار نصب', 'connector' => 'کانکتور', 'protection' => 'تجهیز حفاظتی' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'cross_section' => array( 'label' => 'سطح مقطع', 'unit' => 'mm²', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
				'rated_voltage_v' => array( 'label' => 'ولتاژ نامی', 'unit' => 'V', 'type' => 'number', 'group' => 'electrical' ),
			),
		),
		'solar-lighting'  => array(
			'label'    => 'روشنایی خورشیدی',
			'icon'     => 'sun',
			'sort_key' => '',
			'specs'    => array(
				'lumen' => array( 'label' => 'شار نوری اعلام‌شده', 'unit' => 'lm', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
			),
		),
		'mounting'        => array(
			'label'    => 'سازه نصب',
			'icon'     => 'mount',
			'sort_key' => '',
			'specs'    => array(
				'mount_type' => array( 'label' => 'محل نصب', 'type' => 'select', 'options' => array( 'flat' => 'بام تخت', 'pitched' => 'بام شیب‌دار', 'ground' => 'زمینی', 'carport' => 'سایبان پارکینگ' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
				'material'   => array( 'label' => 'جنس', 'type' => 'select', 'options' => array( 'galv' => 'فولاد گالوانیزه گرم', 'alu' => 'آلومینیوم' ), 'card' => true, 'group' => 'construction', 'filter' => 'multi' ),
			),
		),
	);
	// Categories added with the supplier catalog.
	$schemas['all-in-one-systems'] = array(
		'label'    => 'سیستم خورشیدی یکپارچه',
		'icon'     => 'battery',
		'sort_key' => 'inverter_kw',
		'specs'    => array(
			'inverter_kw' => array( 'label' => 'حداکثر توان خروجی اینورتر', 'unit' => 'kW', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
			'battery_kwh' => array( 'label' => 'ظرفیت انرژی باتری', 'unit' => 'kWh', 'type' => 'number', 'card' => true, 'group' => 'electrical' ),
		),
	);
	$schemas['solar-water-pumps'] = array( 'label' => 'پمپ آب خورشیدی', 'icon' => 'sun', 'sort_key' => '', 'specs' => array() );
	$schemas['solar-cleaning']    = array( 'label' => 'تجهیزات نظافت پنل', 'icon' => 'tool', 'sort_key' => '', 'specs' => array() );
	$schemas['measurement-tools'] = array( 'label' => 'ابزار اندازه‌گیری', 'icon' => 'tool', 'sort_key' => '', 'specs' => array() );
	return apply_filters( 'sh_category_schemas', $schemas );
}

/**
 * Determine the schema key of a product category term (walks up parents).
 */
function sh_term_schema_key( $term ) {
	$schemas = sh_category_schemas();
	$term    = is_object( $term ) ? $term : get_term( $term, 'product_cat' );
	while ( $term && ! is_wp_error( $term ) ) {
		if ( isset( $schemas[ $term->slug ] ) ) {
			return $term->slug;
		}
		$term = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
	}
	return '';
}

function sh_product_schema_key( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$key = sh_term_schema_key( $t );
			if ( $key ) {
				return $key;
			}
		}
	}
	return '';
}

function sh_product_schema( $product_id ) {
	$key     = sh_product_schema_key( $product_id );
	$schemas = sh_category_schemas();
	return $key ? $schemas[ $key ] : null;
}

function sh_spec_raw( $product_id, $key ) {
	return get_post_meta( $product_id, '_sh_spec_' . $key, true );
}

/**
 * Plain display string of one spec value ('' when unknown).
 */
function sh_spec_text( $product_id, $key, $field ) {
	$raw = sh_spec_raw( $product_id, $key );
	if ( '' === $raw || null === $raw ) {
		return '';
	}
	if ( 'select' === $field['type'] ) {
		return $field['options'][ $raw ] ?? (string) $raw;
	}
	if ( 'number' === $field['type'] && is_numeric( $raw ) ) {
		$num = (float) $raw;
		$str = rtrim( rtrim( number_format( $num, 2, '.', ',' ), '0' ), '.' );
		return $str . ( ! empty( $field['unit'] ) ? ' ' . $field['unit'] : '' );
	}
	// Free-text values get the unit only when they are purely numeric (e.g. "6000" cycles, "15-30" degrees).
	$unit = ( ! empty( $field['unit'] ) && preg_match( '/^[\d.,\s\-–x×]+$/u', (string) $raw ) ) ? ' ' . $field['unit'] : '';
	return (string) $raw . $unit;
}

/** Spec value markup: Latin technical values are isolated LTR; unknown is labeled. */
function sh_spec_html( $product_id, $key, $field ) {
	$text = sh_spec_text( $product_id, $key, $field );
	if ( '' === $text ) {
		return '<span class="unknown">نامشخص</span>';
	}
	return preg_match( '/[\x{0600}-\x{06FF}]/u', $text ) ? esc_html( $text ) : sh_ltr( $text );
}

function sh_card_specs( $product_id ) {
	$schema = sh_product_schema( $product_id );
	$out    = array();
	if ( ! $schema ) {
		return $out;
	}
	foreach ( $schema['specs'] as $key => $field ) {
		// Unknown values are skipped so a later known field can take the slot.
		if ( ! empty( $field['card'] ) && '' !== sh_spec_text( $product_id, $key, $field ) ) {
			$out[ $key ] = array( 'label' => $field['label'], 'html' => sh_spec_html( $product_id, $key, $field ), 'text' => sh_spec_text( $product_id, $key, $field ) );
		}
		if ( count( $out ) >= 3 ) {
			break;
		}
	}
	return $out;
}

function sh_product_brand( $product_id ) {
	$terms = get_the_terms( $product_id, 'sh_brand' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/** Exact manufacturer model code; '' when it has not been confirmed. */
function sh_product_model( $product_id ) {
	return (string) get_post_meta( $product_id, '_sh_model_code', true );
}

/** Internal catalog reference (stored as the WooCommerce SKU), e.g. INV-001. */
function sh_product_ref( $product_id ) {
	return (string) get_post_meta( $product_id, '_sku', true );
}

/** Model text for customers: confirmed code, else the name used by the reference listing. */
function sh_product_model_label( $product_id ) {
	$code = sh_product_model( $product_id );
	return $code ? $code : (string) get_post_meta( $product_id, '_sh_name_en', true );
}

/**
 * Image provenance shown to customers. Statuses come from the catalog image manifest.
 * Returns a short Persian caption, or '' when the image needs no caveat.
 */
function sh_product_image_caption( $product_id ) {
	$custom = (string) get_post_meta( $product_id, '_sh_image_caption', true );
	if ( $custom ) {
		return $custom;
	}
	switch ( get_post_meta( $product_id, '_sh_image_status', true ) ) {
		case 'shared_family_image':
			return 'تصویر مشترک خانواده محصول؛ عکس دقیق همین مدل یا ظرفیت نیست.';
		case 'generic_image_needs_confirmation':
			return 'تصویر عمومی؛ مشخصات این مدل از روی تصویر قابل تأیید نیست.';
		case 'source_image':
			return 'تصویر منبع مرجع؛ ممکن است با نسخه دقیق تحویلی تفاوت داشته باشد.';
		case 'installation_context':
			return 'تصویر رسمی سازنده از محصول در محل نصب؛ ممکن است دقیقاً همین ظرفیت نباشد.';
	}
	return '';
}

/** Short badge for cards when the image is not model-specific. */
function sh_product_image_badge( $product_id ) {
	$status = get_post_meta( $product_id, '_sh_image_status', true );
	if ( 'shared_family_image' === $status ) {
		return 'تصویر خانواده محصول';
	}
	if ( 'generic_image_needs_confirmation' === $status ) {
		return 'تصویر عمومی';
	}
	if ( 'installation_context' === $status ) {
		return 'تصویر محل نصب';
	}
	return '';
}

function sh_document_types() {
	return array(
		'datasheet' => 'دیتاشیت',
		'manual'    => 'راهنمای نصب',
		'warranty'  => 'شرایط گارانتی',
		'cert'      => 'گواهی‌نامه/گزارش آزمون',
	);
}

/** Documents of a product: type => [url, filename] or null when unavailable. */
function sh_product_documents( $product_id ) {
	$out = array();
	foreach ( sh_document_types() as $type => $label ) {
		$att = (int) get_post_meta( $product_id, '_sh_doc_' . $type, true );
		$url = $att ? wp_get_attachment_url( $att ) : '';
		$out[ $type ] = $url ? array( 'label' => $label, 'url' => $url, 'file' => basename( get_attached_file( $att ) ?: $url ) ) : array( 'label' => $label, 'url' => '' );
	}
	// Imported document lists fill the typed slots that are still empty.
	if ( function_exists( 'sh_product_document_list' ) ) {
		foreach ( sh_product_document_list( $product_id ) as $d ) {
			if ( isset( $out[ $d['kind'] ] ) && '' === $out[ $d['kind'] ]['url'] ) {
				$out[ $d['kind'] ] = array( 'label' => $out[ $d['kind'] ]['label'], 'url' => $d['url'], 'file' => $d['download'] );
			}
		}
	}
	return $out;
}

/**
 * Category illustration for category tiles (never used as a product photo).
 */
function sh_placeholder_svg_url( $schema_key ) {
	$map = array(
		'solar-panels'    => 'panel',
		'inverters'       => 'inverter',
		'batteries'       => 'battery',
		'backup-packages' => 'battery',
		'portable-power'  => 'battery',
		'mounting'        => 'mount',
		'accessories'     => 'protection',
		'solar-lighting'  => 'protection',
		'all-in-one-systems' => 'battery',
	);
	$name = $map[ $schema_key ] ?? 'missing';
	return SH_CORE_URL . 'assets/img/' . $name . '.svg';
}

/**
 * Category image attachments, in display order: the illustrations set by scripts/import-product-illustrations.php,
 * else the category thumbnail chosen in wp-admin. Product images are never derived from these.
 */
function sh_category_image_ids( $term ) {
	$ids = array_map( 'intval', (array) get_term_meta( $term->term_id, '_sh_illustration_ids', true ) );
	if ( ! array_filter( $ids ) ) {
		$ids = array( (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) );
	}
	return array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
}

/** True for AI-generated representative illustrations (shown with «تصویر نمایشی محصول», never as a product photo). */
function sh_is_illustration( $attachment_id ) {
	return (bool) get_post_meta( $attachment_id, '_sh_illustration_key', true );
}

/** Neutral missing-image state for products without a verified, publishable image. */
function sh_missing_image_url() {
	return SH_CORE_URL . 'assets/img/missing.svg';
}

/**
 * Public, non-sensitive product summary used by the basket, compare and guide.
 */
function sh_product_public_data( $product ) {
	$product = is_object( $product ) ? $product : wc_get_product( $product );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return null;
	}
	$id         = $product->get_id();
	$schema_key = sh_product_schema_key( $id );
	$schema     = $schema_key ? sh_category_schemas()[ $schema_key ] : null;
	$brand      = sh_product_brand( $id );
	$supply     = sh_product_supply( $id );
	$states     = sh_supply_states();
	$price      = sh_product_price( $id );
	$img_id     = $product->get_image_id();
	$specs      = array();
	if ( $schema ) {
		foreach ( $schema['specs'] as $key => $field ) {
			$raw = sh_spec_raw( $id, $key );
			$specs[ $key ] = array(
				'label' => $field['label'],
				'raw'   => '' === $raw ? null : ( 'number' === $field['type'] && is_numeric( $raw ) ? (float) $raw : $raw ),
				'text'  => sh_spec_text( $id, $key, $field ),
				'card'  => ! empty( $field['card'] ),
			);
		}
	}
	return array(
		'id'          => $id,
		'name'        => $product->get_name(),
		'model'       => sh_product_model_label( $id ),
		'ref'         => function_exists( 'sh_product_public_ref' ) ? sh_product_public_ref( $id ) : sh_product_ref( $id ),
		'brand'       => $brand ? $brand->name : '',
		'url'         => get_permalink( $id ),
		'image'       => $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : sh_missing_image_url(),
		'image_alt'   => $img_id ? ( (string) get_post_meta( $id, '_sh_image_alt', true ) ?: (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) ) : 'تصویر تأییدشده در دسترس نیست',
		'image_is_placeholder' => ! $img_id,
		'category'    => $schema_key,
		'category_label' => $schema ? $schema['label'] : '',
		'supply'      => array( 'key' => $supply, 'label' => $states[ $supply ]['label'], 'tone' => $states[ $supply ]['tone'] ),
		'price_html'  => sh_price_html( $id, 'card' ),
		'has_price'   => $price && ! $price['stale'],
		'min_qty'     => max( 1, (int) get_post_meta( $id, '_sh_min_order', true ) ),
		'specs'       => $specs,
		'demo'        => sh_is_demo_record( $id ),
	);
}
