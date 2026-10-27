<?php
/**
 * Public REST API (namespace solarhub/v1): product summaries, request/ticket/restock submission,
 * proposal customer actions, saved lists.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	$ns = 'solarhub/v1';
	register_rest_route( $ns, '/products', array( 'methods' => 'GET', 'callback' => 'sh_rest_products', 'permission_callback' => '__return_true' ) );
	register_rest_route( $ns, '/request', array( 'methods' => 'POST', 'callback' => 'sh_rest_request', 'permission_callback' => '__return_true' ) );
	register_rest_route( $ns, '/ticket', array( 'methods' => 'POST', 'callback' => 'sh_rest_ticket', 'permission_callback' => '__return_true' ) );
	register_rest_route( $ns, '/restock', array( 'methods' => 'POST', 'callback' => 'sh_rest_restock', 'permission_callback' => '__return_true' ) );
	register_rest_route( $ns, '/proposal-action', array( 'methods' => 'POST', 'callback' => 'sh_rest_proposal_action', 'permission_callback' => '__return_true' ) );
	register_rest_route( $ns, '/lists', array(
		'methods'             => 'POST',
		'callback'            => 'sh_rest_save_list',
		'permission_callback' => function () {
			return is_user_logged_in();
		},
	) );
} );

function sh_rest_error( $message, $fields = array(), $status = 400 ) {
	return new WP_Error( 'sh_invalid', $message, array( 'status' => $status, 'fields' => (object) $fields ) );
}

function sh_rest_products( WP_REST_Request $req ) {
	$products = array();
	if ( $req->get_param( 'ids' ) ) {
		$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $req->get_param( 'ids' ) ) ) ), 0, 100 );
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$products[] = $p;
			}
		}
	} elseif ( $req->get_param( 'skus' ) ) {
		$out = array();
		foreach ( array_slice( explode( ',', (string) $req->get_param( 'skus' ) ), 0, 200 ) as $sku ) {
			$sku = trim( sanitize_text_field( $sku ) );
			$id  = $sku ? wc_get_product_id_by_sku( $sku ) : 0;
			$data = $id ? sh_product_public_data( $id ) : null;
			$out[ $sku ] = $data;
		}
		return rest_ensure_response( array( 'bySku' => (object) $out ) );
	} elseif ( $req->get_param( 'cat' ) ) {
		$products = wc_get_products( array(
			'status'   => 'publish',
			'limit'    => min( 24, max( 1, (int) $req->get_param( 'limit' ) ?: 12 ) ),
			'category' => array( sanitize_title( $req->get_param( 'cat' ) ) ),
			'orderby'  => 'date',
			'order'    => 'DESC',
		) );
	}
	$data = array();
	foreach ( $products as $p ) {
		$d = sh_product_public_data( $p );
		if ( $d ) {
			$data[] = $d;
		}
	}
	return rest_ensure_response( array( 'products' => $data ) );
}

function sh_json_param( WP_REST_Request $req, $key ) {
	$v = $req->get_param( $key );
	if ( is_string( $v ) ) {
		$v = json_decode( wp_unslash( $v ), true );
	}
	return is_array( $v ) ? $v : array();
}

/** Sanitize a list of {label, value} rows (answers, estimate inputs/outputs). */
function sh_clean_rows( $rows, $max = 80 ) {
	$out = array();
	foreach ( array_slice( (array) $rows, 0, $max ) as $r ) {
		if ( ! is_array( $r ) || ! isset( $r['label'] ) ) {
			continue;
		}
		$out[] = array(
			'key'   => sanitize_key( $r['key'] ?? '' ),
			'label' => mb_substr( sanitize_text_field( (string) $r['label'] ), 0, 160 ),
			'value' => mb_substr( sanitize_textarea_field( is_scalar( $r['value'] ?? '' ) ? (string) ( $r['value'] ?? '' ) : wp_json_encode( $r['value'] ) ), 0, 2000 ),
		);
	}
	return $out;
}

/** Validate shared contact fields. */
function sh_validate_contact( WP_REST_Request $req, $require_city, &$errors ) {
	$c = array(
		'name'         => mb_substr( sanitize_text_field( (string) $req->get_param( 'name' ) ), 0, 120 ),
		'phone'        => sh_clean_phone( (string) $req->get_param( 'phone' ) ),
		'email'        => sanitize_email( (string) $req->get_param( 'email' ) ),
		'company'      => mb_substr( sanitize_text_field( (string) $req->get_param( 'company' ) ), 0, 160 ),
		'city'         => mb_substr( sanitize_text_field( (string) $req->get_param( 'city' ) ), 0, 80 ),
		'contact_time' => mb_substr( sanitize_text_field( (string) $req->get_param( 'contact_time' ) ), 0, 80 ),
	);
	$install = array( 'supply_only' => 'فقط تأمین تجهیزات', 'needs_install' => 'نیاز به نصب دارد', 'unknown' => 'هنوز نمی‌داند' );
	$c['installation'] = $install[ (string) $req->get_param( 'installation' ) ] ?? '';
	if ( mb_strlen( $c['name'] ) < 2 ) {
		$errors['name'] = 'نام و نام خانوادگی را وارد کنید.';
	}
	if ( ! $c['phone'] ) {
		$errors['phone'] = 'شماره تماس معتبر وارد کنید (مثلاً ۰۹۱۲۳۴۵۶۷۸۹ یا ۰۲۱۱۲۳۴۵۶۷۸).';
	}
	if ( $req->get_param( 'email' ) && ! is_email( $c['email'] ) ) {
		$errors['email'] = 'نشانی ایمیل معتبر نیست.';
	}
	if ( $require_city && '' === $c['city'] ) {
		$errors['city'] = 'شهر را وارد کنید.';
	}
	if ( ! $req->get_param( 'consent' ) ) {
		$errors['consent'] = 'برای ثبت درخواست، پذیرش شرایط حریم خصوصی لازم است.';
	}
	return $c;
}

/**
 * Idempotent execution: the same idempotency key always yields the same result, and concurrent
 * duplicates (double clicks) are rejected while the first is in progress.
 */
function sh_idempotent( $idem, $callback ) {
	$idem = preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $idem );
	if ( strlen( $idem ) < 16 ) {
		return sh_rest_error( 'شناسه ارسال نامعتبر است. صفحه را دوباره بارگذاری کنید.' );
	}
	$cache_key = 'sh_idem_' . md5( $idem );
	$cached    = get_transient( $cache_key );
	if ( $cached ) {
		$cached['duplicate'] = true;
		return rest_ensure_response( $cached );
	}
	$lock = 'sh_lock_' . md5( $idem );
	if ( ! add_option( $lock, time(), '', 'no' ) ) {
		if ( time() - (int) get_option( $lock ) < 60 ) {
			return sh_rest_error( 'این درخواست در حال ثبت است. لطفاً چند لحظه صبر کنید.', array(), 409 );
		}
		update_option( $lock, time(), 'no' );
	}
	try {
		$result = $callback( $idem );
	} finally {
		delete_option( $lock );
	}
	if ( is_array( $result ) ) {
		set_transient( $cache_key, $result, 2 * HOUR_IN_SECONDS );
		return rest_ensure_response( $result );
	}
	return $result;
}

function sh_rest_request( WP_REST_Request $req ) {
	if ( '' !== (string) $req->get_param( 'website' ) ) {
		return sh_rest_error( 'ارسال نامعتبر.' ); // Honeypot.
	}
	$types = sh_request_types();
	$type  = sanitize_key( (string) $req->get_param( 'type' ) );
	if ( ! isset( $types[ $type ] ) ) {
		return sh_rest_error( 'نوع درخواست نامعتبر است.' );
	}

	$errors  = array();
	$contact = sh_validate_contact( $req, in_array( $type, array( 'quote', 'wholesale', 'assessment', 'similar' ), true ), $errors );
	$user_id = get_current_user_id();
	$org     = $user_id ? sh_user_org( $user_id ) : 0;

	if ( $user_id && in_array( $type, array( 'quote', 'wholesale' ), true ) && ! sh_user_can_submit_requests( $user_id ) ) {
		return sh_rest_error( 'نقش شما در سازمان اجازه ثبت درخواست خرید را نمی‌دهد. با مدیر سازمان یا کارشناس خرید هماهنگ کنید.', array(), 403 );
	}

	// Line items (quote/wholesale/reorder).
	$lines = array();
	foreach ( array_slice( sh_json_param( $req, 'lines' ), 0, 100 ) as $i => $l ) {
		$qty  = (int) sh_parse_number( $l['qty'] ?? 0 );
		$subs = in_array( $l['subs'] ?? '', array( 'yes', 'no' ), true ) ? $l['subs'] : '';
		$note = mb_substr( sanitize_textarea_field( (string) ( $l['note'] ?? '' ) ), 0, 500 );
		if ( $qty < 1 || $qty > 1000000 ) {
			$errors[ 'line_' . $i ] = 'تعداد قلم ' . sh_fa_digits( $i + 1 ) . ' باید عددی مثبت باشد.';
			continue;
		}
		if ( '' === $subs ) {
			$errors[ 'line_' . $i ] = 'برای قلم ' . sh_fa_digits( $i + 1 ) . ' مشخص کنید آیا جایگزین معادل قابل قبول است یا نه.';
			continue;
		}
		if ( ! empty( $l['custom'] ) ) {
			$model = mb_substr( sanitize_text_field( (string) ( $l['model'] ?? '' ) ), 0, 200 );
			if ( '' === $model ) {
				$errors[ 'line_' . $i ] = 'برای قلم دلخواه ' . sh_fa_digits( $i + 1 ) . ' مدل یا مشخصات را وارد کنید.';
				continue;
			}
			$lines[] = array( 'product_id' => 0, 'name' => $model, 'model' => '', 'brand' => '', 'qty' => $qty, 'note' => $note, 'subs' => $subs, 'supply_label' => 'خارج از کاتالوگ', 'price_text' => '' );
			continue;
		}
		$p = wc_get_product( absint( $l['id'] ?? 0 ) );
		if ( ! $p || 'publish' !== $p->get_status() ) {
			$errors[ 'line_' . $i ] = 'قلم ' . sh_fa_digits( $i + 1 ) . ' دیگر در کاتالوگ موجود نیست؛ آن را حذف کنید.';
			continue;
		}
		$pid    = $p->get_id();
		$brand  = sh_product_brand( $pid );
		$price  = sh_product_price( $pid );
		$lines[] = array(
			'product_id'   => $pid,
			'name'         => $p->get_name(),
			'model'        => sh_product_model( $pid ),
			'brand'        => $brand ? $brand->name : '',
			'qty'          => $qty,
			'note'         => $note,
			'subs'         => $subs,
			'supply_label' => sh_supply_states()[ sh_product_supply( $pid ) ]['label'],
			// Snapshot of what the customer saw; not a binding price.
			'price_text'   => ( $price && ! $price['stale'] ) ? 'قیمت نمایش‌داده‌شده: ' . sh_money( $price['amount'], $price['currency'] ) . ' ' . sh_price_units()[ $price['unit'] ] . ' (' . ( 'firm' === $price['type'] ? 'قطعی' : 'تقریبی' ) . ')' : 'بدون قیمت عمومی',
		);
	}

	$files_raw = $req->get_file_params();
	$notes     = mb_substr( sanitize_textarea_field( (string) $req->get_param( 'notes' ) ), 0, 3000 );
	$topic     = mb_substr( sanitize_text_field( (string) $req->get_param( 'topic' ) ), 0, 40 );
	if ( $topic && '' !== trim( $notes ) ) {
		$notes = '[' . $topic . '] ' . $notes;
	}
	$answers   = sh_clean_rows( sh_json_param( $req, 'answers' ) );
	$estimate  = sh_json_param( $req, 'estimate' );
	$project   = absint( $req->get_param( 'project_ref' ) );

	if ( in_array( $type, array( 'quote', 'wholesale' ), true ) && ! $lines && empty( $files_raw['list_file']['name'] ) && '' === trim( $notes ) ) {
		$errors['items'] = 'حداقل یک قلم اضافه کنید، فهرست خرید را بارگذاری کنید یا اقلام مورد نیاز را در توضیحات بنویسید.';
	}
	if ( 'contact' === $type && '' === trim( $notes ) ) {
		$errors['notes'] = 'متن پیام را بنویسید.';
	}
	if ( 'assessment' === $type && ! $answers ) {
		$errors['answers'] = 'پاسخ‌های نیازسنجی دریافت نشد. لطفاً مراحل را دوباره بررسی کنید.';
	}
	if ( 'estimate' === $type && empty( $estimate['tool'] ) ) {
		$errors['estimate'] = 'نتیجه برآورد دریافت نشد. ابتدا محاسبه را انجام دهید.';
	}
	if ( $project && 'sh_project' !== get_post_type( $project ) ) {
		$project = 0;
	}
	if ( $errors ) {
		return sh_rest_error( 'لطفاً موارد مشخص‌شده را اصلاح کنید.', $errors );
	}

	if ( ! sh_rate_limit( 'request', 8, 10 * MINUTE_IN_SECONDS ) ) {
		return sh_rest_error( 'تعداد درخواست‌های ارسالی از این دستگاه زیاد است. چند دقیقه دیگر دوباره تلاش کنید.', array(), 429 );
	}

	return sh_idempotent( $req->get_param( 'idem' ), function ( $idem ) use ( $type, $contact, $lines, $files_raw, $notes, $answers, $estimate, $project, $req, $user_id, $org ) {
		$files = array();
		foreach ( array( 'list_file' => 'list', 'bill_file' => 'bill', 'photo_file' => 'photo', 'loads_file' => 'loads' ) as $field => $ctx ) {
			if ( empty( $files_raw[ $field ] ) ) {
				continue;
			}
			$stored = sh_store_uploads( $files_raw[ $field ], $ctx );
			if ( is_wp_error( $stored ) ) {
				return sh_rest_error( $stored->get_error_message(), array( $field => $stored->get_error_message() ) );
			}
			$files = array_merge( $files, $stored );
		}

		$attr_in = sh_json_param( $req, 'attribution' );
		$attr    = array();
		foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'landing', 'referrer' ) as $k ) {
			if ( ! empty( $attr_in[ $k ] ) ) {
				$attr[ $k ] = mb_substr( sanitize_text_field( (string) $attr_in[ $k ] ), 0, 200 );
			}
		}

		$clean_estimate = array();
		if ( $estimate ) {
			$clean_estimate = array(
				'tool'          => sanitize_key( $estimate['tool'] ?? '' ),
				'tool_label'    => sanitize_text_field( $estimate['tool_label'] ?? '' ),
				'model_version' => sanitize_text_field( $estimate['model_version'] ?? '' ),
				'project_name'  => mb_substr( sanitize_text_field( $estimate['project_name'] ?? '' ), 0, 160 ),
				'inputs'        => sh_clean_rows( $estimate['inputs'] ?? array() ),
				'outputs'       => sh_clean_rows( $estimate['outputs'] ?? array() ),
				'assumptions'   => sh_clean_rows( $estimate['assumptions'] ?? array() ),
				'time'          => time(),
			);
		}

		$status = ( $org && sh_org_requires_approval( $org ) && 'purchaser' === sh_user_org_role( $user_id ) && in_array( $type, array( 'quote', 'wholesale' ), true ) ) ? 'awaiting_org' : 'new';

		$res = sh_create_request( array(
			'type'        => $type,
			'contact'     => $contact,
			'lines'       => $lines,
			'answers'     => $answers,
			'estimate'    => $clean_estimate,
			'notes'       => $notes,
			'needed_date' => sh_clean_date( (string) $req->get_param( 'needed_date' ) ),
			'files'       => $files,
			'attribution' => $attr,
			'project_ref' => $project,
			'idem'        => $idem,
			'user'        => $user_id,
			'org'         => $org,
			'status'      => $status,
		) );
		if ( is_wp_error( $res ) ) {
			return sh_rest_error( 'ثبت درخواست با خطا مواجه شد. اطلاعات شما حفظ شده است؛ دوباره تلاش کنید.', array(), 500 );
		}
		return array(
			'ok'  => true,
			'ref' => $res['ref'],
			'url' => sh_page_url( 'confirmation', array( 'ref' => $res['ref'], 'key' => $res['key'] ) ),
		);
	} );
}

function sh_rest_ticket( WP_REST_Request $req ) {
	if ( '' !== (string) $req->get_param( 'website' ) ) {
		return sh_rest_error( 'ارسال نامعتبر.' );
	}
	$errors  = array();
	$contact = sh_validate_contact( $req, false, $errors );
	$issue   = sanitize_key( (string) $req->get_param( 'issue' ) );
	$model   = mb_substr( sanitize_text_field( (string) $req->get_param( 'model' ) ), 0, 120 );
	$desc    = mb_substr( sanitize_textarea_field( (string) $req->get_param( 'desc' ) ), 0, 4000 );
	if ( ! isset( sh_ticket_issue_types()[ $issue ] ) ) {
		$errors['issue'] = 'نوع مشکل را انتخاب کنید.';
	}
	if ( '' === $model ) {
		$errors['model'] = 'مدل محصول را وارد کنید.';
	}
	if ( mb_strlen( $desc ) < 10 ) {
		$errors['desc'] = 'شرح مشکل را با جزئیات بیشتری بنویسید.';
	}
	if ( $errors ) {
		return sh_rest_error( 'لطفاً موارد مشخص‌شده را اصلاح کنید.', $errors );
	}
	if ( ! sh_rate_limit( 'ticket', 5, 10 * MINUTE_IN_SECONDS ) ) {
		return sh_rest_error( 'تعداد ارسال‌ها زیاد است. چند دقیقه دیگر تلاش کنید.', array(), 429 );
	}
	return sh_idempotent( $req->get_param( 'idem' ), function ( $idem ) use ( $req, $contact, $issue, $model, $desc ) {
		$files = array();
		$raw   = $req->get_file_params();
		if ( ! empty( $raw['ticket_file'] ) ) {
			$files = sh_store_uploads( $raw['ticket_file'], 'ticket' );
			if ( is_wp_error( $files ) ) {
				return sh_rest_error( $files->get_error_message(), array( 'ticket_file' => $files->get_error_message() ) );
			}
		}
		$sku = wc_get_product_id_by_sku( $model );
		$uid = get_current_user_id();
		$res = sh_create_ticket( array(
			'issue'         => $issue,
			'product_id'    => $sku,
			'model'         => $model,
			'serial'        => mb_substr( sanitize_text_field( (string) $req->get_param( 'serial' ) ), 0, 120 ),
			'purchase_date' => sh_clean_date( (string) $req->get_param( 'purchase_date' ) ),
			'order_ref'     => mb_substr( sanitize_text_field( (string) $req->get_param( 'order_ref' ) ), 0, 60 ),
			'desc'          => $desc,
			'contact'       => $contact,
			'files'         => $files,
			'user'          => $uid,
			'org'           => $uid ? sh_user_org( $uid ) : 0,
			'idem'          => $idem,
		) );
		if ( is_wp_error( $res ) ) {
			return sh_rest_error( 'ثبت تیکت با خطا مواجه شد. دوباره تلاش کنید.', array(), 500 );
		}
		return array( 'ok' => true, 'ref' => $res['ref'], 'url' => sh_page_url( 'track', array( 'ref' => $res['ref'], 'key' => $res['key'], 'new' => 1 ) ) );
	} );
}

function sh_rest_restock( WP_REST_Request $req ) {
	$errors  = array();
	$product = wc_get_product( absint( $req->get_param( 'product_id' ) ) );
	$channel = 'sms' === $req->get_param( 'channel' ) ? 'sms' : 'email';
	$dest    = (string) $req->get_param( 'dest' );
	$dest    = 'sms' === $channel ? sh_clean_phone( $dest ) : sanitize_email( $dest );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return sh_rest_error( 'محصول پیدا نشد.' );
	}
	if ( 'unavailable' !== sh_product_supply( $product->get_id() ) ) {
		return sh_rest_error( 'این محصول ناموجود اعلام نشده است؛ می‌توانید مستقیم استعلام بگیرید.' );
	}
	if ( ! $dest || ( 'email' === $channel && ! is_email( $dest ) ) ) {
		$errors['dest'] = 'sms' === $channel ? 'شماره موبایل معتبر وارد کنید.' : 'ایمیل معتبر وارد کنید.';
	}
	if ( ! $req->get_param( 'consent' ) ) {
		$errors['consent'] = 'برای ثبت، پذیرش دریافت همین اطلاع‌رسانی لازم است.';
	}
	if ( $errors ) {
		return sh_rest_error( 'لطفاً موارد مشخص‌شده را اصلاح کنید.', $errors );
	}
	if ( ! sh_rate_limit( 'restock', 10, 10 * MINUTE_IN_SECONDS ) ) {
		return sh_rest_error( 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.', array(), 429 );
	}
	$res = sh_create_restock( array(
		'product_id'   => $product->get_id(),
		'channel'      => $channel,
		'dest'         => $dest,
		'qty'          => max( 0, (int) sh_parse_number( $req->get_param( 'qty' ) ) ),
		'alternatives' => (bool) $req->get_param( 'alternatives' ),
	) );
	if ( is_wp_error( $res ) ) {
		return sh_rest_error( 'ثبت انجام نشد. دوباره تلاش کنید.', array(), 500 );
	}
	$channel_label = 'sms' === $channel ? 'پیامک' : 'ایمیل';
	$msg = $res['duplicate']
		? 'برای این مدل و همین ' . $channel_label . ' قبلاً درخواست فعال ثبت شده است؛ پیام تکراری ارسال نمی‌شود.'
		: 'ثبت شد. پس از تأیید موجودی قابل فروش، از طریق ' . $channel_label . ' اطلاع‌رسانی می‌شود. این ثبت به معنی رزرو، سفارش یا تضمین قیمت نیست.';
	if ( ! $res['duplicate'] && sh_is_demo() ) {
		$msg .= ' (نسخه نمایشی: پیام واقعی ارسال نمی‌شود.)';
	}
	return rest_ensure_response( array( 'ok' => true, 'message' => $msg ) );
}

function sh_rest_proposal_action( WP_REST_Request $req ) {
	$id     = absint( $req->get_param( 'pf' ) );
	$token  = (string) $req->get_param( 't' );
	$uid    = get_current_user_id();
	$access = sh_proposal_check_token( $id, $token ) || ( $uid && 'sh_proposal' === get_post_type( $id ) && sh_user_can_access_record( $uid, $id ) );
	if ( ! $access ) {
		return sh_rest_error( 'دسترسی به این پیش‌فاکتور معتبر نیست.', array(), 403 );
	}
	if ( $uid && sh_user_org( $uid ) && ! sh_user_can_see_financial( $uid ) ) {
		return sh_rest_error( 'نقش شما امکان اقدام روی پیش‌فاکتور را ندارد.', array(), 403 );
	}
	$action = sanitize_key( (string) $req->get_param( 'action_type' ) );
	$text   = mb_substr( sanitize_textarea_field( (string) $req->get_param( 'message' ) ), 0, 3000 );
	if ( in_array( $action, array( 'question', 'revision' ), true ) && mb_strlen( $text ) < 3 ) {
		return sh_rest_error( 'متن پیام را بنویسید.', array( 'message' => 'متن پیام را بنویسید.' ) );
	}
	if ( ! sh_rate_limit( 'proposal', 10, 10 * MINUTE_IN_SECONDS ) ) {
		return sh_rest_error( 'تعداد ارسال‌ها زیاد است. کمی بعد دوباره تلاش کنید.', array(), 429 );
	}
	$latest = sh_proposal_latest( $id );
	$res    = sh_proposal_customer_action( $id, $action, $text, $latest ? $latest['v'] : 0, $uid );
	if ( is_wp_error( $res ) ) {
		return sh_rest_error( $res->get_error_message() );
	}
	$msg = array(
		'question' => 'سؤال شما ثبت شد و کارشناس فروش پاسخ را در همین صفحه درج می‌کند.',
		'revision' => 'درخواست اصلاح ثبت شد. نسخه جدید پیش‌فاکتور در همین صفحه منتشر می‌شود.',
		'proceed'  => 'تمایل شما به ادامه ثبت شد. این اعلام، پرداخت یا قرارداد نهایی نیست؛ کارشناس فروش برای مراحل بعدی با شما هماهنگ می‌کند.',
	);
	return rest_ensure_response( array( 'ok' => true, 'message' => $msg[ $action ] ) );
}

function sh_rest_save_list( WP_REST_Request $req ) {
	$name  = mb_substr( sanitize_text_field( (string) $req->get_param( 'name' ) ), 0, 80 );
	$lines = array();
	foreach ( array_slice( sh_json_param( $req, 'lines' ), 0, 100 ) as $l ) {
		$id = absint( $l['id'] ?? 0 );
		if ( $id && 'product' === get_post_type( $id ) ) {
			$lines[] = array( 'id' => $id, 'qty' => max( 1, (int) sh_parse_number( $l['qty'] ?? 1 ) ) );
		}
	}
	if ( '' === $name || ! $lines ) {
		return sh_rest_error( 'نام فهرست و حداقل یک محصول کاتالوگ لازم است.' );
	}
	$lists   = get_user_meta( get_current_user_id(), 'sh_lists', true );
	$lists   = is_array( $lists ) ? $lists : array();
	$lists[] = array( 'id' => wp_generate_password( 8, false, false ), 'name' => $name, 'lines' => $lines, 'time' => time() );
	update_user_meta( get_current_user_id(), 'sh_lists', array_slice( $lists, -30 ) );
	return rest_ensure_response( array( 'ok' => true, 'message' => 'فهرست «' . $name . '» در حساب کاربری شما ذخیره شد.' ) );
}
