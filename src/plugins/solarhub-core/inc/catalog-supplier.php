<?php
/**
 * Supplier catalog import (Noursun snapshot of 1405/07/22 = 2026-10-14).
 *
 * Repeatable: products are matched by the catalog's stable SKU, attachments by a media key, so a rerun
 * updates records instead of duplicating them. Rules (see data/supplier-catalog/Noursun-Catalog-1405-07-22/WEBSITE-INTEGRATION-PROMPT-EN.md):
 * - Prices are TOMAN reference prices observed on the collection date; null means "contact for price".
 * - The supplier's orderable quantity is internal only; supply stays "needs confirmation".
 * - Technical values are kept as the original strings. Numeric filter values are derived only from
 *   plain "<number> <unit>" values (never from "/" values) and never from disputed fields.
 * - Products with conflicting source data are flagged for review and their disputed fields are marked.
 * - Staff edits to the product name or description are kept on rerun (only importer-written values update).
 *
 * Media comes from scripts/prepare_catalog_media.py (the PHP build has no image editor) and lives in
 * uploads/sonvest-catalog/.
 */

defined( 'ABSPATH' ) || exit;

const SH_SUPPLIER_SYSTEM = 'noursun';
const SH_SUPPLIER_MEDIA  = 'sonvest-catalog';

/** Folder of the supplier catalog (products.json etc.). Read-only. */
function sh_supplier_dir() {
	$dir = defined( 'SH_SUPPLIER_CATALOG_DIR' ) ? SH_SUPPLIER_CATALOG_DIR : (string) get_option( 'sh_supplier_catalog_dir', '' );
	return $dir ? trailingslashit( wp_normalize_path( $dir ) ) : '';
}

/** Supplier category slug => site category slug. */
function sh_supplier_category_map() {
	return array(
		'on-grid-inverter'         => 'ongrid-inverters',
		'off-grid-inverter'        => 'offgrid-inverters',
		'hybrid-inverter'          => 'hybrid-inverters',
		'solar-battery'            => 'batteries',
		'solar-panel'              => 'solar-panels',
		'solar-lighting'           => 'solar-lighting',
		'protection-connectors'    => 'accessories',
		'backup-power-package'     => 'backup-packages',
		'all-in-one-solar-system'  => 'all-in-one-systems',
		'solar-water-pump'         => 'solar-water-pumps',
		'solar-cleaning'           => 'solar-cleaning',
		'solar-mounting-structure' => 'mounting',
		'measurement-tools'        => 'measurement-tools',
	);
}

/** Categories the supplier catalog adds to the existing tree. */
function sh_supplier_new_categories() {
	return array(
		'all-in-one-systems' => array( 'سیستم خورشیدی یکپارچه (All-in-One)', 'اینورتر و باتری در یک مجموعه. ظرفیت و توان هر مدل در جدول مشخصات آمده و باید با نیاز بار بررسی شود.' ),
		'solar-water-pumps'  => array( 'پمپ آب خورشیدی', 'پمپ‌های آب با تغذیه خورشیدی. ارتفاع پمپاژ و آبدهی به پنل، عمق چاه و شرایط محل بستگی دارد.' ),
		'solar-cleaning'     => array( 'تجهیزات نظافت پنل خورشیدی', 'برس و ابزار شست‌وشوی پنل خورشیدی.' ),
		'mounting'           => array( 'سازه نصب', 'سازه و اتصالات نصب پنل خورشیدی. محاسبه سازه برای محل نصب جداگانه لازم است.' ),
		'measurement-tools'  => array( 'ابزار اندازه‌گیری', 'تجهیزات اندازه‌گیری دما و کیفیت توان برای نصب و نگهداری.' ),
	);
}

/** Supplier brand => [site slug, display name, Persian search aliases]. Existing brand slugs are reused. */
function sh_supplier_brands() {
	return array(
		'JinkoSolar'      => array( 'jinko', 'Jinko Solar', 'جینکو سولار' ),
		'LONGi'           => array( 'longi', 'LONGi', 'لانگی' ),
		'JA Solar'        => array( 'ja-solar', 'JA Solar', 'جی‌ای سولار' ),
		'Trina solar'     => array( 'trina', 'Trina Solar', 'ترینا سولار' ),
		'Voltronic'       => array( 'voltronic', 'Voltronic Power', 'ولترونیک' ),
		'Kaco'            => array( 'kaco', 'KACO', 'کاکو' ),
		'KSTAR'           => array( 'kstar', 'KSTAR', 'کی‌استار' ),
		'HUAWEI'          => array( 'huawei', 'Huawei', 'هواوی' ),
		'Growatt'         => array( 'growatt', 'Growatt', 'گرووات' ),
		'CFE'             => array( 'cfe', 'CFE', 'سی‌اف‌ای' ),
		'brightsun'       => array( 'brightsun', 'BrightSun', 'برایت‌سان' ),
		'Solis'           => array( 'solis', 'Solis', 'سولیس' ),
		'Suntree'         => array( 'suntree', 'Suntree', 'سانتری' ),
		'Noursun'         => array( 'noursun', 'Noursun', 'نورسان' ),
		'LUXPOWER'        => array( 'luxpower', 'Luxpower', 'لوکس پاور' ),
		'Deye'            => array( 'deye', 'Deye', 'دای دیه' ),
		'PTT Solar'       => array( 'ptt-solar', 'PTT Solar', 'پی‌تی‌تی سولار' ),
		'Canadian Solar'  => array( 'canadian-solar', 'Canadian Solar', 'کانادین سولار' ),
		'MUST ENERGY'     => array( 'must-energy', 'MUST Energy', 'ماست' ),
		'Lithium Valley'  => array( 'lithium-valley', 'Lithium Valley', 'لیتیوم ولی' ),
		'SolaX'           => array( 'solax', 'SolaX', 'سولاکس' ),
		'Afore'           => array( 'afore', 'Afore', 'افور' ),
		'MARSRIVA'        => array( 'marsriva', 'MARSRIVA', 'مارس ریوا' ),
		'SUNGROW'         => array( 'sungrow', 'Sungrow', 'سانگرو' ),
		'TW Solar'        => array( 'tw-solar', 'TW Solar', 'تانگوی' ),
		'LIVOLTEK'        => array( 'livoltek', 'LIVOLTEK', 'لیولتک' ),
		'Anern'           => array( 'anern', 'Anern', 'آنرن' ),
		'INVT'            => array( 'invt', 'INVT', 'اینوت' ),
		'CHINT'           => array( 'chint', 'CHINT', 'چینت' ),
		'Carspa'          => array( 'carspa', 'Carspa', 'کارسپا' ),
		'Dyness'          => array( 'dyness', 'Dyness', 'داینس' ),
		'DAH Solar'       => array( 'dah-solar', 'DAH Solar', 'دا سولار' ),
		'Knox'            => array( 'knox', 'Knox', 'ناکس' ),
		'UNIwatt'         => array( 'uniwatt', 'UNIwatt', 'یونی وات' ),
		'Jetion Solar'    => array( 'jetion-solar', 'Jetion Solar', 'جتیون' ),
		'Larens'          => array( 'larens', 'Larens', 'لارنس' ),
		'HUASUN'          => array( 'huasun', 'HUASUN', 'هواسان' ),
		'Go Green'        => array( 'go-green', 'Go Green', 'گو گرین' ),
		'LVTOPSUN'        => array( 'lvtopsun', 'LVTOPSUN', 'ال‌وی تاپ سان' ),
		'Testo'           => array( 'testo', 'Testo', 'تستو' ),
		'Osda Solar'      => array( 'osda-solar', 'Osda Solar', 'اوسدا' ),
		'CHAUVIN ARNOUX'  => array( 'chauvin-arnoux', 'Chauvin Arnoux', 'شوون آرنو' ),
	);
}

/**
 * Fields whose source values contradict each other (from quality-report.json, checked by hand).
 * '@model' = model label, '@category' = category assignment, other entries = specification names.
 */
function sh_supplier_disputed() {
	return array(
		'NOURSUN-25'  => array( '@model', 'حداکثر توان خروجی' ),
		'NOURSUN-65'  => array( 'جریان' ),
		'NOURSUN-92'  => array( '@model', 'حداکثر توان خروجی' ),
		'NOURSUN-157' => array( '@category' ),
		'NOURSUN-245' => array( 'ظرفیت کل ذخیره‌سازی', 'توان نامی' ),
		'NOURSUN-258' => array( 'حداکثر توان خروجی' ),
		'NOURSUN-259' => array( 'حداکثر توان خروجی' ),
		'NOURSUN-260' => array( '@model' ),
	);
}

/** Review level from quality flags: 'conflict' (public caution), 'check' or 'incomplete' (staff only), ''. */
function sh_supplier_review_level( $sku, $flags ) {
	if ( isset( sh_supplier_disputed()[ $sku ] ) || preg_grep( '/تعارض|تطبیق نام مدل|واحد توان|طبقه‌بندی/u', $flags ) ) {
		return 'conflict';
	}
	if ( preg_grep( '/دسته‌بندی اصلی|جدول مشخصات کامل/u', $flags ) ) {
		return 'check';
	}
	return $flags ? 'incomplete' : '';
}

function sh_supplier_review_labels() {
	return array(
		'conflict'   => 'تعارض در داده منبع',
		'check'      => 'نیازمند بررسی دسته/مشخصات',
		'incomplete' => 'مقدار ناقص یا سند پیوست‌نشده',
	);
}

/** True when a source spec value is missing (the source writes "<value> <unit>" with an empty value). */
function sh_src_value_empty( $v ) {
	$v = (string) $v;
	$t = trim( $v );
	return '' === $t || '-' === $t || preg_match( '/^\s/u', $v ) || preg_match( '/^-\s/u', $t );
}

/**
 * Plain number of a "<number> <unit>" value with exactly the given unit, else null. Values containing
 * "/" (ratio, list or Persian decimal) or ranges are never converted.
 */
function sh_src_number( $value, $unit ) {
	$v = trim( str_replace( "\u{200C}", ' ', sh_latin_digits( (string) $value ) ) );
	$u = preg_quote( $unit, '/' );
	return preg_match( '/^(\d+(?:\.\d+)?)\s*' . $u . '$/u', $v, $m ) ? (float) $m[1] : null;
}

/** Spec value markup: the leading numeric/Latin part is an LTR isolate; Persian units stay in flow. */
function sh_src_value_html( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^([^\x{0600}-\x{06FF}]*[0-9A-Za-z][^\x{0600}-\x{06FF}]*?)(\s+[\x{0600}-\x{06FF}].*)?$/u', $value, $m ) ) {
		return sh_ltr( trim( $m[1] ) ) . ( isset( $m[2] ) ? esc_html( $m[2] ) : '' );
	}
	return esc_html( $value );
}

/** Model label without the supplier's name, for slugs and file names. */
function sh_supplier_clean_model( $model ) {
	return trim( preg_replace( '/\s+/', ' ', preg_replace( '/noursun/i', '', (string) $model ) ) );
}

/** Derived schema spec values (for filters, cards, sorting and comparison) from plain source values. */
function sh_supplier_derived_specs( $schema_key, $r, $specs, $disputed ) {
	$by = array();
	foreach ( $specs as $s ) {
		if ( ! in_array( $s['name'], $disputed, true ) && ! sh_src_value_empty( $s['value'] ) ) {
			$by[ $s['name'] ] = $by[ $s['name'] ] ?? $s['value'];
		}
	}
	$rules = array(
		'inverters'          => array( 'max_out_kw' => array( 'حداکثر توان خروجی', 'کیلووات' ), 'mppt' => array( 'تعداد MPPT', 'عدد' ), 'max_dc_v' => array( 'حداکثر ولتاژ ورودی', 'ولت' ), 'max_eff' => array( 'راندمان', 'درصد' ), 'weight_kg' => array( 'وزن', 'کیلوگرم' ) ),
		'solar-panels'       => array( 'power_w' => array( 'توان', 'وات' ), 'efficiency' => array( 'راندمان', 'درصد' ), 'cells' => array( 'تعداد سلول', 'عدد' ), 'voc' => array( 'ولتاژ مدار باز', 'ولت' ), 'isc' => array( 'جریان اتصال کوتاه', 'آمپر' ), 'length_mm' => array( 'طول', 'میلی متر' ), 'width_mm' => array( 'عرض', 'میلی متر' ), 'weight_kg' => array( 'وزن', 'کیلوگرم' ) ),
		'batteries'          => array( 'nominal_kwh' => array( 'ظرفیت', 'کیلووات ساعت' ), 'capacity_ah' => array( 'ظرفیت', 'آمپر ساعت' ), 'weight_kg' => array( 'وزن', 'کیلوگرم' ) ),
		'backup-packages'    => array( 'inverter_kw' => array( 'توان نامی', 'کیلووات' ), 'battery_kwh' => array( 'ظرفیت کل ذخیره‌سازی', 'کیلووات ساعت' ) ),
		'all-in-one-systems' => array( 'inverter_kw' => array( 'حداکثر توان خروجی', 'کیلووات' ), 'battery_kwh' => array( 'توان باتری', 'کیلووات ساعت' ) ),
	);
	$out = array();
	foreach ( $rules[ $schema_key ] ?? array() as $key => list( $name, $unit ) ) {
		if ( isset( $by[ $name ] ) ) {
			$n = sh_src_number( $by[ $name ], $unit );
			if ( null !== $n ) {
				$out[ $key ] = $n;
			}
		}
	}
	// Facts stated explicitly in the product title or model label.
	$title = str_replace( "\u{200C}", ' ', $r['title_fa'] . ' ' . $r['model_label_source'] );
	if ( 'inverters' === $schema_key ) {
		if ( preg_match( '/سه\s*فاز|three[\s-]*phase/iu', $title ) ) {
			$out['phase'] = '3';
		} elseif ( preg_match( '/تک\s*فاز|single[\s-]*phase/iu', $title ) ) {
			$out['phase'] = '1';
		}
	}
	if ( 'solar-panels' === $schema_key ) {
		if ( preg_match( '/دو\s*طرفه|bifacial/iu', $title ) ) {
			$out['facial'] = 'bi';
		} elseif ( preg_match( '/مونوفشیال|mono\s*facial/iu', $title ) ) {
			$out['facial'] = 'mono';
		}
		if ( preg_match( '/topcon/i', $title ) ) {
			$out['cell_tech'] = 'topcon';
		} elseif ( preg_match( '/hjt/i', $title ) ) {
			$out['cell_tech'] = 'hjt';
		} elseif ( preg_match( '/perc/i', $title ) ) {
			$out['cell_tech'] = 'perc';
		} elseif ( preg_match( '/n[\s-]*type/i', $title ) ) {
			$out['cell_tech'] = 'n_type';
		}
	}
	return $out;
}

/** Document kind from its original file name. */
function sh_supplier_doc_kind( $name ) {
	$n = strtolower( $name );
	if ( preg_match( '/certificate|test[\s_-]*sheet|ce[\s_-]*(emc|lvd)/', $n ) ) {
		return 'cert';
	}
	if ( false !== strpos( $n, 'manual' ) ) {
		return 'manual';
	}
	if ( preg_match( '/catalog|catalogue|brochure|flyer|pamphl/', $n ) ) {
		return 'brochure';
	}
	if ( preg_match( '/\.(jpe?g|png|webp)$/', $n ) ) {
		return 'sheet_image';
	}
	if ( preg_match( '/data[\s_-]*sheet|^ds[\s_-]|دیتاشیت/u', $n ) ) {
		return 'datasheet';
	}
	return 'document';
}

function sh_supplier_doc_kinds() {
	return array(
		'datasheet'   => array( 'دیتاشیت', 'datasheet' ),
		'manual'      => array( 'راهنمای کاربری یا نصب', 'manual' ),
		'cert'        => array( 'گواهی‌نامه یا گزارش آزمون', 'certificate' ),
		'brochure'    => array( 'کاتالوگ سازنده', 'catalog' ),
		'sheet_image' => array( 'برگه مشخصات (تصویر)', 'spec-sheet' ),
		'document'    => array( 'سند فنی', 'technical-document' ),
	);
}

/** Store meta exactly (update_post_meta unslashes its input). */
function sh_meta_set( $post_id, $key, $value ) {
	update_post_meta( $post_id, $key, wp_slash( $value ) );
}

/** Attachment for a file in uploads/sonvest-catalog, found by media key; created when missing. */
function sh_supplier_attachment( $media_key, $rel_file, $mime, $title, $metadata = null ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_sh_media_key', 'meta_value' => $media_key, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	$path  = trailingslashit( wp_upload_dir()['basedir'] ) . SH_SUPPLIER_MEDIA . '/' . $rel_file;
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	if ( $found ) {
		$id = (int) $found[0];
		wp_update_post( array( 'ID' => $id, 'post_title' => $title, 'post_mime_type' => $mime ) );
	} else {
		$id = wp_insert_attachment( array( 'post_title' => $title, 'post_mime_type' => $mime, 'post_status' => 'inherit', 'guid' => trailingslashit( wp_upload_dir()['baseurl'] ) . SH_SUPPLIER_MEDIA . '/' . $rel_file ), $path, 0, true );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_sh_media_key', $media_key );
	}
	update_attached_file( $id, $path );
	if ( $metadata ) {
		wp_update_attachment_metadata( $id, $metadata );
	} else {
		wp_update_attachment_metadata( $id, array( 'filesize' => filesize( $path ) ) );
	}
	return $id;
}

/** Make sure a term is real data, not removable by the demo reset. */
function sh_supplier_claim_term( $term_id ) {
	delete_term_meta( $term_id, '_sh_demo' );
	update_term_meta( $term_id, '_sh_source_system', SH_SUPPLIER_SYSTEM );
}

/**
 * Import or update the supplier catalog. Returns stats array or WP_Error.
 */
function sh_supplier_import( $dir = '' ) {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return new WP_Error( 'sh_supplier', 'ووکامرس فعال نیست.' );
	}
	$dir = $dir ? trailingslashit( wp_normalize_path( $dir ) ) : sh_supplier_dir();
	$src = json_decode( (string) @file_get_contents( $dir . 'products.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( empty( $src['products'] ) || empty( $src['metadata'] ) ) {
		return new WP_Error( 'sh_supplier', 'فایل products.json در پوشه کاتالوگ خوانده نشد: ' . $dir );
	}
	$media_dir = trailingslashit( wp_upload_dir()['basedir'] ) . SH_SUPPLIER_MEDIA . '/';
	$media     = json_decode( (string) @file_get_contents( $media_dir . 'media-manifest.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! is_array( $media ) ) {
		return new WP_Error( 'sh_supplier', 'media-manifest.json پیدا نشد؛ ابتدا scripts/prepare_catalog_media.py را اجرا کنید.' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 0 );
	}
	wp_defer_term_counting( true );
	$meta_src  = $src['metadata'];
	$collected = sanitize_text_field( $meta_src['collected_on_gregorian'] ); // 2026-10-14
	$stats     = array( 'products' => 0, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'images' => 0, 'with_image' => 0, 'documents' => 0, 'priced' => 0, 'contact_for_price' => 0, 'review' => array(), 'skipped' => array(), 'missing_from_source' => array() );

	// Categories: map onto the existing tree, add the new ones.
	$cat_ids = array();
	$new     = sh_supplier_new_categories();
	foreach ( array_unique( sh_supplier_category_map() ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term && isset( $new[ $slug ] ) ) {
			$t    = wp_insert_term( $new[ $slug ][0], 'product_cat', array( 'slug' => $slug, 'description' => $new[ $slug ][1] ) );
			$term = is_wp_error( $t ) ? null : get_term( $t['term_id'], 'product_cat' );
		}
		if ( $term ) {
			$cat_ids[ $slug ] = (int) $term->term_id;
			sh_supplier_claim_term( $term->term_id );
			if ( $term->parent ) {
				sh_supplier_claim_term( $term->parent );
			}
		}
	}
	// The protection/connector products widen the former "cables" category; rename unless staff renamed it.
	$acc = get_term_by( 'slug', 'accessories', 'product_cat' );
	if ( $acc && 'کابل و متعلقات' === $acc->name ) {
		wp_update_term( $acc->term_id, 'product_cat', array( 'name' => 'حفاظت، اتصالات و متعلقات', 'description' => 'کابل، کانکتور، فیوز، کلید ایزولاتور، سرج ارستر و ابزار نصب. مشخصات هر قطعه را با جریان و ولتاژ سیستم تطبیق دهید.' ) );
	}

	// Brands.
	$brand_ids = array();
	foreach ( sh_supplier_brands() as $source => list( $slug, $name, $fa ) ) {
		$term = get_term_by( 'slug', $slug, 'sh_brand' );
		if ( ! $term ) {
			$t    = wp_insert_term( $name, 'sh_brand', array( 'slug' => $slug, 'description' => $fa ) );
			$term = is_wp_error( $t ) ? null : get_term( $t['term_id'], 'sh_brand' );
		} elseif ( false === mb_strpos( (string) $term->description, $fa ) ) {
			wp_update_term( $term->term_id, 'sh_brand', array( 'description' => trim( $term->description . ' ' . $fa ) ) );
		}
		if ( $term ) {
			$brand_ids[ $source ] = (int) $term->term_id;
			sh_supplier_claim_term( $term->term_id );
		}
	}

	// Image attachments (one per manufacturer image; family images are shared by several products).
	$img_att = array();
	foreach ( $media['images'] as $key => $info ) {
		$sizes = array();
		foreach ( $info['sizes'] as $name => $s ) {
			$sizes[ $name ] = array( 'file' => $s['file'], 'width' => $s['width'], 'height' => $s['height'], 'mime-type' => 'image/webp', 'filesize' => $s['bytes'] );
		}
		$meta = array( 'width' => $info['width'], 'height' => $info['height'], 'file' => SH_SUPPLIER_MEDIA . '/' . $info['file'], 'filesize' => $info['bytes'], 'sizes' => $sizes, 'image_meta' => array() );
		$id   = sh_supplier_attachment( 'img:' . $key, $info['file'], 'image/webp', $key, $meta );
		if ( $id ) {
			$img_att[ $key ] = $id;
			$stats['images']++;
		}
	}

	$disputed_all = sh_supplier_disputed();
	$kinds        = sh_supplier_doc_kinds();
	$seen         = array();
	$doc_att      = array();
	foreach ( $src['products'] as $r ) {
		$sku = sanitize_text_field( (string) ( $r['sku'] ?? '' ) );
		if ( ! preg_match( '/^[A-Z]+-\d+$/', $sku ) ) {
			$stats['skipped'][] = $sku ?: '(بدون SKU)';
			continue;
		}
		$seen[] = $sku;
		$stats['products']++;
		$hash     = md5( wp_json_encode( $r ) );
		$flags    = array_map( 'sanitize_text_field', (array) $r['quality_flags'] );
		$disputed = $disputed_all[ $sku ] ?? array();
		$level    = sh_supplier_review_level( $sku, $flags );
		$brand    = sanitize_text_field( $r['brand'] );
		$model    = sanitize_text_field( $r['model_label_source'] );
		$title    = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( $r['title_fa'] ) ) );

		// Category: source category, or for the one uncategorized record its separately recorded product type.
		$cat_slug = sh_supplier_category_map()[ $r['category_slug'] ?? '' ] ?? '';
		$cat_note = '';
		if ( ! $cat_slug && false !== mb_strpos( (string) $r['product_type_source'], 'کانکتور' ) ) {
			$cat_slug = 'accessories';
			$cat_note = 'دسته اصلی در منبع خالی بود؛ بر اساس نوع محصول ثبت‌شده در منبع («' . sanitize_text_field( $r['product_type_source'] ) . '») در دسته اتصالات قرار گرفت.';
		}
		if ( ! $cat_slug || empty( $cat_ids[ $cat_slug ] ) ) {
			$stats['skipped'][] = $sku;
			continue;
		}

		$pid     = wc_get_product_id_by_sku( $sku );
		$is_new  = ! $pid;
		$product = $pid ? wc_get_product( $pid ) : new WC_Product_Simple();
		$same    = ! $is_new && get_post_meta( $pid, '_sh_source_hash', true ) === $hash;
		$stats[ $is_new ? 'created' : ( $same ? 'unchanged' : 'updated' ) ]++;

		// Specifications as original strings.
		$specs   = array();
		$missing = array();
		foreach ( (array) $r['specifications'] as $s ) {
			$row = array( 'group' => sanitize_text_field( $s['group_fa'] ), 'name' => sanitize_text_field( $s['name_fa'] ), 'value' => sanitize_text_field( $s['value_source'] ) );
			if ( sh_src_value_empty( $s['value_source'] ) ) {
				$missing[] = $row['name'];
				continue;
			}
			$row['disputed'] = in_array( $row['name'], $disputed, true );
			$specs[]         = $row;
		}

		// Name and description: update only while they are still the importer's own values.
		$desc = sh_supplier_description( $r, $title, $brand, $model, $specs, $disputed, get_term( $cat_ids[ $cat_slug ], 'product_cat' )->name );
		if ( $is_new || md5( get_post_field( 'post_title', $pid, 'raw' ) ) === get_post_meta( $pid, '_sh_import_name_md5', true ) ) {
			$product->set_name( $title );
		}
		if ( $is_new || md5( get_post_field( 'post_content', $pid, 'raw' ) ) === get_post_meta( $pid, '_sh_import_desc_md5', true ) ) {
			$product->set_description( $desc );
		}
		if ( $is_new ) {
			$product->set_sku( $sku );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$b    = sh_supplier_brands()[ $brand ][1] ?? $brand;
			$m    = sh_supplier_clean_model( $model );
			$slug = sanitize_title( $m );
			if ( $disputed ) {
				$slug = sanitize_title( $b . ' ' . $cat_slug . ' ' . $r['id'] ); // Conflicting labels/values stay out of the URL.
			} elseif ( 0 !== strpos( $slug, sanitize_title( $b ) ) ) {
				$slug = sanitize_title( $b . ' ' . $m );
			}
			$product->set_slug( $slug );
		}
		$product->set_category_ids( array( $cat_ids[ $cat_slug ] ) );
		$product->set_manage_stock( false );
		$product->set_regular_price( '' ); // Never a WooCommerce sale price: checkout stays disabled.
		$pid = $product->save();
		// Hash what was stored (after content filters), so the next run recognises its own values.
		clean_post_cache( $pid );
		update_post_meta( $pid, '_sh_import_name_md5', md5( get_post_field( 'post_title', $pid, 'raw' ) ) );
		update_post_meta( $pid, '_sh_import_desc_md5', md5( get_post_field( 'post_content', $pid, 'raw' ) ) );

		// Taxonomies.
		wp_set_object_terms( $pid, isset( $brand_ids[ $brand ] ) ? array( $brand_ids[ $brand ] ) : array(), 'sh_brand' );
		$tags = array_unique( array_filter( array_map( fn( $t ) => trim( preg_replace( '/[_\s]+/u', ' ', sanitize_text_field( $t ) ) ), (array) $r['tags'] ) ) );
		wp_set_object_terms( $pid, array_values( $tags ), 'product_tag' );

		// Traceability (staff only).
		$meta = array(
			'_sh_source_system'      => SH_SUPPLIER_SYSTEM,
			'_sh_source_id'          => (int) $r['id'],
			'_sh_source_url'         => esc_url_raw( $r['source_product_url'] ),
			'_sh_source_api_url'     => esc_url_raw( $r['source_api_url'] ),
			'_sh_source_collected'   => $collected,
			'_sh_source_hash'        => $hash,
			'_sh_source_record'      => wp_json_encode( $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			'_sh_source_missing'     => '',
			'_sh_source_orderable'   => is_numeric( $r['orderable_count_source'] ) ? (int) $r['orderable_count_source'] : '',
			'_sh_source_type'        => sanitize_text_field( $r['product_type_source'] ),
			'_sh_name_en'            => $model,
			'_sh_aliases'            => trim( $model . ' ' . preg_replace( '/[\s\-_.\/]/', '', $model ) . ' ' . sanitize_text_field( $r['source_slug'] ) ),
			'_sh_model_code'         => '', // Source label is not a datasheet-confirmed manufacturer code.
			'_sh_supply'             => 'confirm',
			'_sh_supply_verified'    => '',
			'_sh_source_specs'       => $specs,
			'_sh_spec_missing'       => $missing,
			'_sh_disputed'           => $disputed,
			'_sh_quality_flags'      => $flags,
			'_sh_review_level'       => $level,
			'_sh_internal_note'      => $cat_note,
			'_sh_spec_source'        => 'مشخصات اعلام‌شده در فهرست عمومی تأمین‌کننده (گردآوری ' . sh_jdate_ymd( $collected ) . ')؛ با دیتاشیت سازنده به‌طور مستقل تطبیق داده نشده است.',
			'_sh_spec_note'          => '',
		);
		// Review: keep a staff approval while the source record is unchanged.
		if ( ! $level ) {
			$meta['_sh_review_status'] = '';
		} elseif ( ! ( $same && 'approved' === get_post_meta( $pid, '_sh_review_status', true ) ) ) {
			$meta['_sh_review_status'] = 'pending';
			$stats['review'][ $level ] = ( $stats['review'][ $level ] ?? 0 ) + 1;
		}

		// Price: TOMAN reference price observed on the collection date; null stays "contact for price".
		$amount = $r['price']['amount_toman'];
		$meta['_sh_price_status']   = is_numeric( $amount ) && $amount > 0 ? 'reference_toman_snapshot' : 'contact_for_price';
		$meta['_sh_ref_amount_raw'] = wp_json_encode( $r['price'], JSON_UNESCAPED_UNICODE );
		$meta['_sh_ref_currency_raw'] = sanitize_text_field( $r['price']['currency'] );
		if ( 'IRT' === $r['price']['currency'] && is_numeric( $amount ) && $amount > 0 ) {
			$stats['priced']++;
			$meta += array(
				'_sh_price_amount'     => (float) $amount,
				'_sh_price_currency'   => 'toman',
				'_sh_price_unit'       => 'backup-packages' === $cat_slug ? 'package' : ( false !== mb_strpos( $title, 'کابل' ) ? 'unspecified' : 'piece' ),
				'_sh_price_type'       => 'reference',
				'_sh_price_vat'        => '',
				'_sh_price_updated'    => $collected, // Validity window start; shown as the observation date.
				'_sh_price_checked'    => $collected,
				'_sh_price_observed'   => $collected,
				'_sh_price_valid_days' => 30,
			);
		} else {
			$stats['contact_for_price']++;
			foreach ( array( '_sh_price_amount', '_sh_price_currency', '_sh_price_unit', '_sh_price_type', '_sh_price_vat', '_sh_price_updated', '_sh_price_checked', '_sh_price_observed', '_sh_price_valid_days' ) as $k ) {
				$meta[ $k ] = '';
			}
		}

		// Derived numeric specs (replace earlier imported values only).
		$schema_key = sh_term_schema_key( get_term( $cat_ids[ $cat_slug ], 'product_cat' ) );
		foreach ( (array) get_post_meta( $pid, '_sh_derived_keys', true ) as $old ) {
			if ( $old ) {
				delete_post_meta( $pid, '_sh_spec_' . $old );
			}
		}
		$derived = $schema_key ? sh_supplier_derived_specs( $schema_key, $r, $specs, $disputed ) : array();
		$inv     = array( 'ongrid-inverters' => 'ongrid', 'offgrid-inverters' => 'offgrid', 'hybrid-inverters' => 'hybrid' );
		if ( isset( $inv[ $cat_slug ] ) && ! in_array( '@category', $disputed, true ) ) {
			$derived['inv_type'] = $inv[ $cat_slug ];
		}
		foreach ( $derived as $k => $v ) {
			$meta[ '_sh_spec_' . $k ] = $v;
		}
		$meta['_sh_derived_keys'] = array_keys( $derived );

		// Image: only the manifest's verified association; staff-chosen images are never replaced.
		$current  = (int) $product->get_image_id();
		$managed  = ! $current || get_post_meta( $current, '_sh_media_key', true );
		$img      = $r['image'];
		$img_key  = $img['key'] ?? '';
		$img_ok   = $img && isset( $img_att[ $img_key ] ) && in_array( (int) $r['id'], array_map( 'intval', (array) $img['product_ids'] ), true );
		if ( $managed ) {
			if ( $img_ok ) {
				set_post_thumbnail( $pid, $img_att[ $img_key ] );
			} elseif ( $current ) {
				delete_post_thumbnail( $pid );
			}
		}
		$in_context = $img_ok && 'manufacturer_product_in_context' === $img['match_type'];
		// A supplementary package image (inc/catalog-image-supplement.php) keeps its own status, alt and provenance.
		if ( $managed || ! get_post_meta( $current, '_sh_supplement_key', true ) ) {
			$meta['_sh_image_status']  = $img_ok ? ( $in_context ? 'installation_context' : 'shared_family_image' ) : 'missing';
			$meta['_sh_image_alt']     = $img_ok ? ( $in_context ? 'نمای نصب‌شده ' : 'تصویر خانواده محصول ' ) . sh_supplier_brands()[ $brand ][1] . ' مرتبط با ' . $title : '';
			$meta['_sh_image_source']  = $img_ok ? esc_url_raw( $img['source_page'] ) : '';
			$meta['_sh_image_license'] = $img_ok ? sanitize_key( $img['license_status'] ) : '';
		}
		if ( $img_ok ) {
			$stats['with_image']++;
			update_post_meta( $img_att[ $img_key ], '_wp_attachment_image_alt', 'تصویر رسمی سازنده: ' . sh_supplier_brands()[ $brand ][1] . ' ' . $model );
			update_post_meta( $img_att[ $img_key ], '_sh_image_source', esc_url_raw( $img['source_page'] ) );
			update_post_meta( $img_att[ $img_key ], '_sh_image_license', sanitize_key( $img['license_status'] ) );
		}

		// Documents.
		$list = array();
		$n    = array();
		foreach ( (array) $r['documents'] as $d ) {
			$lp = (string) ( $d['local_path'] ?? '' );
			if ( ! isset( $media['docs'][ $lp ] ) || ! preg_match( '#^datasheets/[0-9a-f]{16}\.[A-Za-z]{3,4}$#', $lp ) ) {
				continue;
			}
			$info = $media['docs'][ $lp ];
			if ( ! isset( $doc_att[ $lp ] ) ) {
				$ext            = strtolower( pathinfo( $info['file'], PATHINFO_EXTENSION ) );
				$mime           = 'pdf' === $ext ? 'application/pdf' : 'image/jpeg';
				$doc_att[ $lp ] = sh_supplier_attachment( 'doc:' . $lp, $info['file'], $mime, sanitize_text_field( $info['original_name'] ) );
				if ( $doc_att[ $lp ] ) {
					update_post_meta( $doc_att[ $lp ], '_sh_source_url', esc_url_raw( $info['source_url'] ) );
					$stats['documents']++;
				}
			}
			if ( ! $doc_att[ $lp ] ) {
				continue;
			}
			$kind       = sh_supplier_doc_kind( $info['original_name'] );
			$n[ $kind ] = ( $n[ $kind ] ?? 0 ) + 1;
			$base       = sanitize_title( ( sh_supplier_brands()[ $brand ][1] ?? $brand ) . ' ' . sh_supplier_clean_model( $model ) );
			$list[]     = array(
				'att'      => $doc_att[ $lp ],
				'kind'     => $kind,
				'download' => $base . '-' . $kinds[ $kind ][1] . ( $n[ $kind ] > 1 ? '-' . $n[ $kind ] : '' ) . '.' . strtolower( pathinfo( $info['file'], PATHINFO_EXTENSION ) ),
			);
		}
		$meta['_sh_doc_list'] = $list;
		// Primary datasheet for the download center (only when the field is empty or importer-managed).
		$primary = 0;
		foreach ( array( 'datasheet', 'brochure', 'document', 'sheet_image' ) as $want ) {
			foreach ( $list as $l ) {
				if ( $l['kind'] === $want ) {
					$primary = $l['att'];
					break 2;
				}
			}
		}
		$cur_doc = (int) get_post_meta( $pid, '_sh_doc_datasheet', true );
		if ( ! $cur_doc || get_post_meta( $cur_doc, '_sh_media_key', true ) ) {
			$meta['_sh_doc_datasheet'] = $primary ?: '';
		}

		foreach ( $meta as $k => $v ) {
			sh_meta_set( $pid, $k, $v );
		}
		sh_reindex_product( $pid );
	}

	// Records no longer in the source are reported, never deleted or unpublished automatically.
	$known = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_sh_source_system', 'meta_value' => SH_SUPPLIER_SYSTEM ) );
	foreach ( $known as $id ) {
		$sku = get_post_meta( $id, '_sku', true );
		if ( ! in_array( $sku, $seen, true ) ) {
			update_post_meta( $id, '_sh_source_missing', $collected );
			$stats['missing_from_source'][] = $sku;
		}
	}
	wp_defer_term_counting( false );
	update_option( 'sh_supplier_catalog_dir', untrailingslashit( $dir ), false );
	update_option( 'sh_supplier_last_import', array( 'time' => time(), 'collected' => $collected, 'stats' => $stats ), false );
	return $stats;
}

/** Customer-facing description from source facts only; disputed values are left out. */
function sh_supplier_description( $r, $title, $brand, $model, $specs, $disputed, $cat_name ) {
	$b    = sh_supplier_brands()[ $brand ][1] ?? $brand;
	$intro = esc_html( $title ) . '، از برند ' . sh_ltr( $b ) . ' در گروه «' . esc_html( $cat_name ) . '»';
	if ( ! in_array( '@model', $disputed, true ) && preg_match( '/[A-Z0-9]/', $model ) ) {
		$intro .= '، با نام مدل ' . sh_ltr( $model ) . ' در فهرست تأمین‌کننده';
	}
	$out   = '<p>' . $intro . '.</p>';
	$facts = array();
	$main  = array_keys( (array) $r['main_attributes_source'] );
	foreach ( $specs as $s ) {
		if ( ! $s['disputed'] && in_array( $s['name'], $main, true ) && count( $facts ) < 4 ) {
			$facts[] = '<bdi>' . esc_html( $s['name'] ) . '</bdi>: ' . sh_src_value_html( $s['value'] ); // Isolate keeps "MPPT:" in order.
		}
	}
	if ( $facts ) {
		$out .= '<p>مشخصات اصلی اعلام‌شده: ' . implode( '؛ ', $facts ) . '.</p>';
	}
	$out .= '<p>جدول کامل مشخصات' . ( $r['documents'] ? ' و مستندات فنی سازنده' : '' ) . ' در ادامه همین صفحه آمده است. پیش از صدور پیش‌فاکتور، مدل و مشخصات با دیتاشیت سازنده تطبیق داده می‌شود.</p>';
	return wp_kses_post( $out );
}

/** Source specification rows grouped by source group, or [] for products without them. */
function sh_product_source_specs( $product_id ) {
	$rows = get_post_meta( $product_id, '_sh_source_specs', true );
	if ( ! is_array( $rows ) || ! $rows ) {
		return array();
	}
	$out = array();
	foreach ( $rows as $row ) {
		$out[ $row['group'] ][] = $row;
	}
	return $out;
}

/** True when public pages should caution that some source values conflict. */
function sh_product_has_open_conflict( $product_id ) {
	return 'conflict' === get_post_meta( $product_id, '_sh_review_level', true ) && 'approved' !== get_post_meta( $product_id, '_sh_review_status', true );
}

/** Disputed fields still open (empty after staff approval). */
function sh_product_disputed( $product_id ) {
	return sh_product_has_open_conflict( $product_id ) ? (array) get_post_meta( $product_id, '_sh_disputed', true ) : array();
}

/** Public reference text for cards and the basket: the source model label, never the supplier SKU. */
function sh_product_public_ref( $product_id ) {
	if ( get_post_meta( $product_id, '_sh_source_system', true ) ) {
		return in_array( '@model', sh_product_disputed( $product_id ), true ) ? '' : (string) get_post_meta( $product_id, '_sh_name_en', true );
	}
	return sh_product_ref( $product_id );
}

/** All documents of a product with labels, URLs, sizes and meaningful download names. */
function sh_product_document_list( $product_id ) {
	$kinds = sh_supplier_doc_kinds();
	$out   = array();
	foreach ( (array) get_post_meta( $product_id, '_sh_doc_list', true ) as $d ) {
		$url  = ! empty( $d['att'] ) ? wp_get_attachment_url( $d['att'] ) : '';
		$file = $url ? get_attached_file( $d['att'] ) : '';
		if ( ! $url || ! $file || ! file_exists( $file ) ) {
			continue;
		}
		$out[] = array(
			'label'    => $kinds[ $d['kind'] ][0] ?? 'سند فنی',
			'url'      => $url,
			'download' => sanitize_file_name( $d['download'] ),
			'type'     => strtoupper( pathinfo( $file, PATHINFO_EXTENSION ) ),
			'size'     => size_format( filesize( $file ), 1 ),
			'kind'     => $d['kind'],
		);
	}
	return $out;
}

/** Allow <bdi> (direction isolate for model codes and values) in product content. */
add_filter( 'wp_kses_allowed_html', function ( $tags, $context ) {
	if ( 'post' === $context ) {
		$tags['bdi'] = array( 'dir' => true );
	}
	return $tags;
}, 10, 2 );

/** Search: tags and Persian brand aliases are indexed. */
add_filter( 'sh_search_index_parts', function ( $parts, $product_id ) {
	$tags = get_the_terms( $product_id, 'product_tag' );
	if ( $tags && ! is_wp_error( $tags ) ) {
		foreach ( $tags as $t ) {
			$parts[] = $t->name;
		}
	}
	return $parts;
}, 10, 2 );

/* ---------------------------------------------------------------------------
 * Product JSON-LD and meta description (only facts present on the page; no offers, ratings or stock)
 * ------------------------------------------------------------------------- */

add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$id      = get_queried_object_id();
	$product = wc_get_product( $id );
	if ( ! $product ) {
		return;
	}
	$desc = wp_trim_words( wp_strip_all_tags( $product->get_description() ), 40, '…' );
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	$brand = sh_product_brand( $id );
	$data  = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $product->get_name(),
		'url'         => get_permalink( $id ),
		'description' => $desc,
	);
	if ( $brand ) {
		$data['brand'] = array( '@type' => 'Brand', 'name' => $brand->name );
	}
	$model = sh_product_model( $id ) ?: sh_product_public_ref( $id );
	if ( $model && ! sh_product_has_open_conflict( $id ) ) {
		$data['model'] = $model;
	}
	$terms = get_the_terms( $id, 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$data['category'] = $terms[0]->name;
	}
	if ( $product->get_image_id() ) {
		$data['image'] = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_single' );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 5 );

/** WooCommerce's own Product structured data includes offers; the site does not sell online. */
add_filter( 'woocommerce_structured_data_product', '__return_empty_array' );

/* ---------------------------------------------------------------------------
 * WP-CLI: wp sh-catalog import [--dir=<catalog folder>] | wp sh-catalog report
 * ------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'sh-catalog', new class() {
		/**
		 * Import or update the supplier catalog (repeatable; matched by SKU).
		 *
		 * [--dir=<dir>]
		 * : Catalog folder containing products.json. Defaults to the last used folder.
		 */
		public function import( $args, $assoc ) {
			$res = sh_supplier_import( $assoc['dir'] ?? '' );
			if ( is_wp_error( $res ) ) {
				WP_CLI::error( $res->get_error_message() );
			}
			WP_CLI::log( wp_json_encode( $res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );
			WP_CLI::success( 'Import finished.' );
		}

		/**
		 * Print the review queue as CSV.
		 */
		public function report() {
			$out = fopen( 'php://output', 'w' );
			foreach ( sh_supplier_review_rows() as $row ) {
				fputcsv( $out, $row );
			}
		}
	} );
}
