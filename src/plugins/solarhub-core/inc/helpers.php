<?php
/**
 * Shared helpers: digits, Jalali dates, money, supply and price state, links.
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------
 * Digits and text normalization
 * ------------------------------------------------------------------------- */

function sh_fa_digits( $s ) {
	return strtr( (string) $s, array(
		'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
		'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
	) );
}

function sh_latin_digits( $s ) {
	return strtr( (string) $s, array(
		'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
		'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
		'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
		'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		'٫' => '.', '٬' => '',
	) );
}

/**
 * Normalize text for search matching: Persian letters, Latin digits, lowercase, single spaces.
 */
function sh_normalize_text( $s ) {
	$s = sh_latin_digits( wp_strip_all_tags( (string) $s ) );
	$s = strtr( $s, array(
		'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا',
		"\u{200C}" => ' ', "\u{200F}" => '', "\u{200E}" => '', 'ـ' => '',
	) );
	$s = function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
	return trim( preg_replace( '/\s+/u', ' ', $s ) );
}

/**
 * Parse a user-entered number (Persian or Latin digits, separators). Returns float or null.
 */
function sh_parse_number( $v ) {
	if ( is_int( $v ) || is_float( $v ) ) {
		return (float) $v;
	}
	$v = str_replace( array( ',', ' ' ), '', sh_latin_digits( trim( (string) $v ) ) );
	return ( '' !== $v && is_numeric( $v ) ) ? (float) $v : null;
}

function sh_num( $n, $decimals = 0 ) {
	return sh_fa_digits( number_format( (float) $n, $decimals, '٫', '٬' ) );
}

/** Wrap Latin/technical text so mixed-direction rendering stays stable. */
function sh_ltr( $s ) {
	return '<bdi dir="ltr">' . esc_html( $s ) . '</bdi>';
}

/* ---------------------------------------------------------------------------
 * Jalali dates
 * ------------------------------------------------------------------------- */

function sh_g2j( $gy, $gm, $gd ) {
	$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
	$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
	$jy    = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days %= 12053;
	$jy   += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	if ( $days < 186 ) {
		$jm = 1 + intdiv( $days, 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}
	return array( $jy, $jm, $jd );
}

function sh_to_timestamp( $value ) {
	if ( ! $value ) {
		return 0;
	}
	return is_numeric( $value ) ? (int) $value : (int) strtotime( (string) $value );
}

/**
 * Persian-friendly date, e.g. "۱۸ مهر ۱۴۰۵". Timestamps are UTC; display uses the site timezone.
 */
function sh_jdate( $value, $with_time = false ) {
	$ts = sh_to_timestamp( $value );
	if ( ! $ts ) {
		return '';
	}
	list( $jy, $jm, $jd ) = sh_g2j( (int) wp_date( 'Y', $ts ), (int) wp_date( 'n', $ts ), (int) wp_date( 'j', $ts ) );
	$months = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	$out    = $jd . ' ' . $months[ $jm - 1 ] . ' ' . $jy;
	if ( $with_time ) {
		$out .= '، ساعت ' . wp_date( 'H:i', $ts );
	}
	return sh_fa_digits( $out );
}

/** Calendar-only dates (Y-m-d) are interpreted at noon UTC so they never shift a day. */
function sh_jdate_ymd( $ymd ) {
	if ( ! $ymd || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return '';
	}
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $ymd ) );
	list( $jy, $jm, $jd ) = sh_g2j( $y, $m, $d );
	$months = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	return sh_fa_digits( $jd . ' ' . $months[ $jm - 1 ] . ' ' . $jy );
}

function sh_jyear() {
	list( $jy ) = sh_g2j( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) );
	return $jy;
}

function sh_clean_date( $v ) {
	$v = sh_latin_digits( sanitize_text_field( (string) $v ) );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
}

/* ---------------------------------------------------------------------------
 * Money
 * ------------------------------------------------------------------------- */

function sh_currencies() {
	return array( 'toman' => 'تومان', 'rial' => 'ریال' );
}

function sh_money( $amount, $currency = 'toman' ) {
	$c = sh_currencies();
	return sh_num( round( (float) $amount ) ) . ' ' . ( $c[ $currency ] ?? 'تومان' );
}

function sh_price_units() {
	return array(
		'piece'   => 'هر عدد',
		'watt'    => 'هر وات',
		'set'     => 'هر ست',
		'package' => 'هر بسته',
		'pallet'  => 'هر پالت',
		'meter'   => 'هر متر',
		'unspecified' => 'واحد فروش (متر یا حلقه) در منبع مشخص نیست',
	);
}

/* ---------------------------------------------------------------------------
 * Supply and price state
 * ------------------------------------------------------------------------- */

function sh_supply_states() {
	return array(
		'in_stock'    => array(
			'label' => 'موجود در انبار',
			'tone'  => 'success',
			'icon'  => 'check',
			'desc'  => 'موجودی در آخرین بررسی تأیید شده است. ثبت استعلام به معنی رزرو کالا نیست.',
		),
		'to_source'   => array(
			'label' => 'قابل تأمین',
			'tone'  => 'info',
			'icon'  => 'truck',
			'desc'  => 'در انبار نیست اما از طریق تأمین‌کننده قابل سفارش است. زمان تأمین در پیش‌فاکتور اعلام می‌شود.',
		),
		'confirm'     => array(
			'label' => 'نیازمند تأیید موجودی',
			'tone'  => 'neutral',
			'icon'  => 'clock',
			'desc'  => 'موجودی این مدل تأیید نشده است و پیش از صدور پیش‌فاکتور بررسی می‌شود.',
		),
		'unavailable' => array(
			'label' => 'فعلاً ناموجود',
			'tone'  => 'error',
			'icon'  => 'x',
			'desc'  => 'این مدل در حال حاضر قابل تأمین نیست. می‌توانید برای اطلاع از موجود شدن ثبت نام کنید یا جایگزین بخواهید.',
		),
	);
}

/**
 * Effective supply state. An in-stock claim older than the configured window degrades to "confirm".
 */
function sh_product_supply( $product_id ) {
	$states = sh_supply_states();
	$s      = get_post_meta( $product_id, '_sh_supply', true );
	if ( ! isset( $states[ $s ] ) ) {
		$s = 'confirm';
	}
	if ( 'in_stock' === $s ) {
		$verified = get_post_meta( $product_id, '_sh_supply_verified', true );
		$max_age  = max( 1, (int) sh_opt( 'stock_stale_days', 14 ) ) * DAY_IN_SECONDS;
		if ( ! $verified || ( time() - sh_to_timestamp( $verified ) ) > $max_age ) {
			$s = 'confirm';
		}
	}
	return $s;
}

function sh_supply_badge( $key, $with_icon = true ) {
	$states = sh_supply_states();
	$st     = $states[ $key ] ?? $states['confirm'];
	$icon   = $with_icon ? sh_icon( $st['icon'] ) : '';
	return '<span class="badge badge-' . esc_attr( $st['tone'] ) . '">' . $icon . esc_html( $st['label'] ) . '</span>';
}

/**
 * Public price data, or null when no valid public price exists.
 * Returns stale=true when the last update is older than its validity window; callers must not show
 * a stale amount as current.
 */
function sh_product_price( $product_id ) {
	$amount = get_post_meta( $product_id, '_sh_price_amount', true );
	if ( '' === $amount || ! is_numeric( $amount ) || (float) $amount <= 0 ) {
		return null;
	}
	$updated  = get_post_meta( $product_id, '_sh_price_updated', true );
	$validity = (int) get_post_meta( $product_id, '_sh_price_valid_days', true );
	if ( $validity <= 0 ) {
		$validity = max( 1, (int) sh_opt( 'price_stale_days', 30 ) );
	}
	$ts       = sh_to_timestamp( $updated );
	$currency = get_post_meta( $product_id, '_sh_price_currency', true );
	$unit     = get_post_meta( $product_id, '_sh_price_unit', true );
	$type     = get_post_meta( $product_id, '_sh_price_type', true );
	return array(
		'amount'      => (float) $amount,
		'currency'    => isset( sh_currencies()[ $currency ] ) ? $currency : 'toman',
		'unit'        => isset( sh_price_units()[ $unit ] ) ? $unit : 'piece',
		'type'        => in_array( $type, array( 'firm', 'reference' ), true ) ? $type : 'indicative',
		'vat'         => 'excluded' === get_post_meta( $product_id, '_sh_price_vat', true ) ? 'excluded' : '',
		'checked'     => get_post_meta( $product_id, '_sh_price_checked', true ),
		'updated'     => $updated,
		'valid_until' => $ts ? $ts + $validity * DAY_IN_SECONDS : 0,
		'stale'       => ! $ts || ( time() - $ts ) > $validity * DAY_IN_SECONDS,
	);
}

/**
 * Price markup for cards ("card") and the product page ("full").
 */
function sh_price_html( $product_id, $context = 'card' ) {
	$p    = sh_product_price( $product_id );
	$demo = sh_is_demo_record( $product_id ) ? ' <span class="demo-tag">قیمت نمونه</span>' : '';
	if ( ! $p ) {
		// Covers unpublished prices and amounts whose currency/unit is unverified (never shown as money).
		return '<div class="price price-none"><span class="price-label">استعلام قیمت</span></div>';
	}
	if ( $p['stale'] ) {
		$out = '<div class="price price-stale"><span class="price-label">قیمت نیازمند به‌روزرسانی؛ استعلام بگیرید</span>';
		if ( 'full' === $context && $p['updated'] ) {
			$out .= '<span class="price-meta">آخرین قیمت ثبت‌شده مربوط به ' . esc_html( sh_jdate( $p['updated'] ) ) . ' است و دیگر معتبر نیست.</span>';
		}
		return $out . '</div>';
	}
	$units = sh_price_units();
	$observed = get_post_meta( $product_id, '_sh_price_observed', true );
	if ( 'reference' === $p['type'] && $observed ) {
		// Supplier list price seen on the collection date: neither live nor our offer.
		$unit = 'unspecified' === $p['unit'] ? $units[ $p['unit'] ] : 'قیمت مرجع ' . $units[ $p['unit'] ];
		$out  = '<div class="price price-reference"><span class="price-amount">' . esc_html( sh_money( $p['amount'], $p['currency'] ) ) . '</span>';
		$out .= '<span class="price-unit">' . esc_html( $unit ) . '</span>';
		$out .= '<span class="price-meta">قیمت نهایی را استعلام کنید.</span>';
		if ( 'full' === $context ) {
			$out .= '<span class="price-meta">این مبلغ، قیمت عمومی فهرست تأمین‌کننده در تاریخ گردآوری ' . esc_html( sh_jdate_ymd( $observed ) ) . ' است؛ قیمت لحظه‌ای، پیشنهاد قطعی یا نشانه موجودی نیست. مالیات، ارسال و نصب در پیش‌فاکتور مشخص می‌شود.</span>';
		}
		return $out . '</div>';
	}
	if ( 'reference' === $p['type'] ) {
		// Published third-party reference price: not our offer, not a wholesale cost.
		$out  = '<div class="price price-reference"><span class="price-amount">' . esc_html( sh_money( $p['amount'], $p['currency'] ) ) . '</span>';
		$out .= '<span class="price-unit">قیمت مرجع ' . esc_html( $units[ $p['unit'] ] ) . ( 'excluded' === $p['vat'] ? ' · بدون مالیات بر ارزش افزوده' : '' ) . '</span>';
		$out .= '<span class="price-meta">قیمت نهایی را استعلام کنید.</span>' . ( sh_is_demo() ? ' <span class="demo-tag">نسخه نمایشی</span>' : '' );
		if ( 'full' === $context ) {
			$out .= '<span class="price-meta">این عدد قیمت مرجع منتشرشده در منبع عمومی است' . ( $p['updated'] ? ' (به‌روزرسانی منبع: ' . esc_html( sh_jdate_ymd( $p['updated'] ) ) . ( $p['checked'] ? '؛ بررسی: ' . esc_html( sh_jdate_ymd( $p['checked'] ) ) : '' ) . ')' : '' ) . ' و پیشنهاد قطعی، قیمت عمده یا تأیید موجودی ما نیست. هزینه ارسال و نصب جداگانه و پس از بررسی اعلام می‌شود.</span>';
		}
		return $out . '</div>';
	}
	$type  = 'firm' === $p['type'] ? 'قیمت قطعی' : 'قیمت تقریبی';
	$out   = '<div class="price"><span class="price-amount">' . esc_html( sh_money( $p['amount'], $p['currency'] ) ) . '</span>';
	$out  .= '<span class="price-unit">' . esc_html( $units[ $p['unit'] ] ) . ' · ' . esc_html( $type ) . '</span>' . $demo;
	if ( 'full' === $context ) {
		$out .= '<span class="price-meta">به‌روزرسانی: ' . esc_html( sh_jdate( $p['updated'] ) ) . ' · معتبر تا ' . esc_html( sh_jdate( $p['valid_until'] ) ) . '. مالیات و ارسال در پیش‌فاکتور مشخص می‌شود.</span>';
	}
	return $out . '</div>';
}

/* ---------------------------------------------------------------------------
 * Misc
 * ------------------------------------------------------------------------- */

function sh_is_demo() {
	return (bool) sh_opt( 'demo_mode', 1 );
}

function sh_is_demo_record( $post_id ) {
	return (bool) get_post_meta( $post_id, '_sh_demo', true );
}

function sh_demo_label( $text = 'نمونه نمایشی' ) {
	return '<span class="demo-tag">' . esc_html( $text ) . '</span>';
}

function sh_icon( $name, $class = '' ) {
	return '<svg class="icon icon-' . esc_attr( $name ) . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $name ) . '"></use></svg>';
}

/**
 * URL of a SolarHub page by key (see sh_page_definitions()).
 */
function sh_page_url( $key, $args = array() ) {
	$pages = (array) get_option( 'sh_pages', array() );
	$url   = '';
	if ( ! empty( $pages[ $key ] ) && 'publish' === get_post_status( $pages[ $key ] ) ) {
		$url = get_permalink( $pages[ $key ] );
	}
	if ( ! $url ) {
		$url = home_url( '/' . $key . '/' );
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

function sh_page_id( $key ) {
	$pages = (array) get_option( 'sh_pages', array() );
	return (int) ( $pages[ $key ] ?? 0 );
}

function sh_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

/** Normalize an Iranian phone number to Latin digits; returns '' when invalid. */
function sh_clean_phone( $v ) {
	$v = preg_replace( '/[^\d+]/', '', sh_latin_digits( (string) $v ) );
	if ( str_starts_with( $v, '+98' ) ) {
		$v = '0' . substr( $v, 3 );
	} elseif ( str_starts_with( $v, '0098' ) ) {
		$v = '0' . substr( $v, 4 );
	}
	return preg_match( '/^0\d{9,10}$/', $v ) ? $v : '';
}

function sh_mask_phone( $v ) {
	return strlen( $v ) > 6 ? substr( $v, 0, 4 ) . str_repeat( '•', strlen( $v ) - 6 ) . substr( $v, -2 ) : $v;
}

function sh_hash_key( $key ) {
	return hash_hmac( 'sha256', (string) $key, wp_salt( 'auth' ) );
}

function sh_new_secret() {
	return wp_generate_password( 20, false, false );
}

/**
 * Find a post of a given type by its reference meta.
 */
function sh_find_by_ref( $ref, $post_type ) {
	$ref = strtoupper( sanitize_text_field( sh_latin_digits( (string) $ref ) ) );
	if ( '' === $ref ) {
		return 0;
	}
	$ids = get_posts( array(
		'post_type'        => $post_type,
		'post_status'      => 'any',
		'meta_key'         => '_sh_ref',
		'meta_value'       => $ref,
		'fields'           => 'ids',
		'posts_per_page'   => 1,
		'suppress_filters' => true,
	) );
	return $ids ? (int) $ids[0] : 0;
}

/** Verify the secret key of a referenced record. */
function sh_check_key( $post_id, $key ) {
	$hash = get_post_meta( $post_id, '_sh_key_hash', true );
	return $hash && is_string( $key ) && '' !== $key && hash_equals( $hash, sh_hash_key( $key ) );
}

function sh_build_ref( $prefix, $post_id ) {
	return $prefix . '-' . sh_jyear() . '-' . str_pad( (string) $post_id, 6, '0', STR_PAD_LEFT );
}

/** Append an entry to an array meta (history, notes, messages). */
function sh_push_meta( $post_id, $key, $entry ) {
	$list = get_post_meta( $post_id, $key, true );
	$list = is_array( $list ) ? $list : array();
	$list[] = $entry;
	update_post_meta( $post_id, $key, $list );
	return $list;
}

function sh_user_name( $user_id ) {
	$u = $user_id ? get_userdata( $user_id ) : null;
	return $u ? $u->display_name : 'سیستم';
}

function sh_staff_users() {
	return get_users( array( 'capability' => 'sh_manage', 'fields' => array( 'ID', 'display_name' ) ) );
}

function sh_client_ip_hash() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	return substr( sh_hash_key( 'ip|' . $ip ), 0, 24 );
}

/** Simple fixed-window rate limit per IP. Returns true when allowed. */
function sh_rate_limit( $bucket, $max, $window ) {
	$key   = 'sh_rl_' . $bucket . '_' . sh_client_ip_hash();
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

/** Breadcrumb markup. $items = [ [label, url|null], ... ]. */
function sh_breadcrumbs( $items ) {
	$out = '<nav class="breadcrumbs" aria-label="مسیر صفحه"><ol>';
	$out .= '<li><a href="' . esc_url( home_url( '/' ) ) . '">خانه</a></li>';
	foreach ( $items as $i => $item ) {
		$last = ( count( $items ) - 1 === $i );
		$out .= '<li>' . ( ! empty( $item[1] ) && ! $last ? '<a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a>' : '<span' . ( $last ? ' aria-current="page"' : '' ) . '>' . esc_html( $item[0] ) . '</span>' ) . '</li>';
	}
	return $out . '</ol></nav>';
}
