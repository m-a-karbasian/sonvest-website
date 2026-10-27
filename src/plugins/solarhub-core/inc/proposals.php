<?php
/**
 * Proposals (پیش‌فاکتور): created from a request, immutable versions, customer actions via secure link.
 */

defined( 'ABSPATH' ) || exit;

function sh_proposal_sections() {
	return array(
		'equipment' => 'تجهیزات',
		'service'   => 'خدمات (طراحی، بازدید، نصب و ...)',
	);
}

function sh_proposal_actions() {
	return array(
		'question' => 'سؤال درباره پیش‌فاکتور',
		'revision' => 'درخواست اصلاح',
		'proceed'  => 'اعلام تمایل به ادامه',
	);
}

/** Integer money math; returns computed lines and totals. */
function sh_proposal_compute( $lines, $shipping, $shipping_tax_rate ) {
	$out    = array();
	$totals = array( 'equipment' => 0, 'service' => 0, 'discount' => 0, 'tax' => 0, 'shipping' => 0, 'total' => 0 );
	foreach ( $lines as $l ) {
		$qty      = max( 0, (float) $l['qty'] );
		$unit     = max( 0, (int) round( (float) $l['unit_price'] ) );
		$gross    = (int) round( $qty * $unit );
		$discount = min( $gross, max( 0, (int) round( (float) $l['discount'] ) ) );
		$net      = $gross - $discount;
		$rate     = max( 0, min( 100, (float) $l['tax_rate'] ) );
		$tax      = (int) round( $net * $rate / 100 );
		$section  = isset( sh_proposal_sections()[ $l['section'] ] ) ? $l['section'] : 'equipment';
		$out[]    = array_merge( $l, array( 'section' => $section, 'qty' => $qty, 'unit_price' => $unit, 'discount' => $discount, 'tax_rate' => $rate, 'gross' => $gross, 'net' => $net, 'tax' => $tax, 'total' => $net + $tax ) );
		$totals[ $section ] += $gross;
		$totals['discount'] += $discount;
		$totals['tax']      += $tax;
	}
	$ship              = max( 0, (int) round( (float) $shipping ) );
	$ship_tax          = (int) round( $ship * max( 0, min( 100, (float) $shipping_tax_rate ) ) / 100 );
	$totals['shipping'] = $ship;
	$totals['tax']     += $ship_tax;
	$totals['total']    = $totals['equipment'] + $totals['service'] - $totals['discount'] + $totals['tax'] + $ship;
	return array( $out, $totals );
}

function sh_proposal_versions( $id ) {
	$v = get_post_meta( $id, '_sh_versions', true );
	return is_array( $v ) ? $v : array();
}

function sh_proposal_latest( $id ) {
	$v = sh_proposal_versions( $id );
	return $v ? end( $v ) : null;
}

function sh_proposal_url( $id, $version = 0 ) {
	$args = array( 'pf' => $id, 't' => get_post_meta( $id, '_sh_token', true ) );
	if ( $version ) {
		$args['v'] = $version;
	}
	return sh_page_url( 'proposal', $args );
}

function sh_proposal_check_token( $id, $token ) {
	$stored = (string) get_post_meta( $id, '_sh_token', true );
	return 'sh_proposal' === get_post_type( $id ) && $stored && is_string( $token ) && hash_equals( $stored, $token );
}

/**
 * Build and append a new immutable version. $data matches the admin form shape.
 */
function sh_proposal_add_version( $id, $data, $user_id = 0 ) {
	$versions = sh_proposal_versions( $id );
	if ( $versions && '' === trim( (string) ( $data['change_note'] ?? '' ) ) ) {
		return new WP_Error( 'sh_proposal', 'برای نسخه جدید، توضیح تغییرات الزامی است.' );
	}
	$lines = array();
	foreach ( (array) ( $data['lines'] ?? array() ) as $l ) {
		$desc = sanitize_text_field( $l['desc'] ?? '' );
		if ( '' === $desc ) {
			continue;
		}
		$lines[] = array(
			'section'    => sanitize_key( $l['section'] ?? 'equipment' ),
			'product_id' => absint( $l['product_id'] ?? 0 ),
			'desc'       => $desc,
			'model'      => sanitize_text_field( $l['model'] ?? '' ),
			'qty'        => (float) sh_parse_number( $l['qty'] ?? 0 ),
			'unit_price' => (float) sh_parse_number( $l['unit_price'] ?? 0 ),
			'discount'   => (float) sh_parse_number( $l['discount'] ?? 0 ),
			'tax_rate'   => (float) sh_parse_number( $l['tax_rate'] ?? 0 ),
		);
	}
	if ( ! $lines ) {
		return new WP_Error( 'sh_proposal', 'پیش‌فاکتور باید حداقل یک قلم داشته باشد.' );
	}
	list( $computed, $totals ) = sh_proposal_compute( $lines, sh_parse_number( $data['shipping'] ?? 0 ), sh_parse_number( $data['shipping_tax_rate'] ?? 0 ) );
	$request = (int) get_post_meta( $id, '_sh_request', true );
	$contact = $request ? (array) get_post_meta( $request, '_sh_contact', true ) : array();
	$version = array(
		'v'                  => count( $versions ) + 1,
		'time'               => time(),
		'user'               => $user_id,
		'change_note'        => sanitize_textarea_field( $data['change_note'] ?? '' ),
		'currency'           => isset( sh_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'toman',
		'lines'              => $computed,
		'shipping'           => $totals['shipping'],
		'shipping_tax_rate'  => (float) sh_parse_number( $data['shipping_tax_rate'] ?? 0 ),
		'totals'             => $totals,
		'valid_until'        => sh_clean_date( $data['valid_until'] ?? '' ),
		'stock_confirm'      => ! empty( $data['stock_confirm'] ),
		'delivery_terms'     => sanitize_textarea_field( $data['delivery_terms'] ?? '' ),
		'payment_terms'      => sanitize_textarea_field( $data['payment_terms'] ?? '' ),
		'notes'              => sanitize_textarea_field( $data['notes'] ?? '' ),
		'customer'           => array( 'name' => $contact['name'] ?? '', 'company' => $contact['company'] ?? '', 'city' => $contact['city'] ?? '' ),
	);
	$versions[] = $version;
	update_post_meta( $id, '_sh_versions', $versions );

	if ( $request && in_array( sh_request_status( $request ), array( 'new', 'review', 'info_needed', 'negotiation' ), true ) ) {
		sh_request_set_status( $request, 'proposal_sent', array( 'user' => $user_id, 'note' => 'پیش‌فاکتور ' . get_post_meta( $id, '_sh_ref', true ) . ' نسخه ' . $version['v'] ) );
	}
	return $version;
}

/** Version-to-version material changes, for the customer explanation. */
function sh_proposal_diff( $prev, $cur ) {
	$changes = array();
	if ( ! $prev ) {
		return $changes;
	}
	if ( $prev['totals']['total'] !== $cur['totals']['total'] ) {
		$changes[] = 'مبلغ کل از ' . sh_money( $prev['totals']['total'], $prev['currency'] ) . ' به ' . sh_money( $cur['totals']['total'], $cur['currency'] ) . ' تغییر کرد.';
	}
	if ( count( $prev['lines'] ) !== count( $cur['lines'] ) ) {
		$changes[] = 'تعداد اقلام از ' . sh_fa_digits( count( $prev['lines'] ) ) . ' به ' . sh_fa_digits( count( $cur['lines'] ) ) . ' تغییر کرد.';
	}
	if ( $prev['valid_until'] !== $cur['valid_until'] ) {
		$changes[] = 'تاریخ اعتبار به ' . sh_jdate_ymd( $cur['valid_until'] ) . ' تغییر کرد.';
	}
	if ( $prev['delivery_terms'] !== $cur['delivery_terms'] ) {
		$changes[] = 'شرایط تحویل تغییر کرد.';
	}
	if ( $prev['payment_terms'] !== $cur['payment_terms'] ) {
		$changes[] = 'شرایط پرداخت تغییر کرد.';
	}
	return $changes;
}

/* ---------------------------------------------------------------------------
 * Admin
 * ------------------------------------------------------------------------- */

add_action( 'add_meta_boxes_sh_proposal', function () {
	add_meta_box( 'sh_prop_editor', 'اقلام و شرایط پیش‌فاکتور', 'sh_render_proposal_editor', 'sh_proposal', 'normal', 'high' );
	add_meta_box( 'sh_prop_versions', 'نسخه‌ها (غیرقابل ویرایش)', 'sh_render_proposal_versions', 'sh_proposal', 'normal' );
	add_meta_box( 'sh_prop_messages', 'پیام‌های مشتری و پاسخ‌ها', 'sh_render_proposal_messages', 'sh_proposal', 'normal' );
	add_meta_box( 'sh_prop_link', 'لینک مشتری', 'sh_render_proposal_link', 'sh_proposal', 'side', 'high' );
} );

function sh_render_proposal_link( $post ) {
	$req = (int) get_post_meta( $post->ID, '_sh_request', true );
	if ( ! $req && isset( $_GET['sh_request'] ) ) {
		$req = absint( $_GET['sh_request'] );
	}
	echo '<p><strong>درخواست مرتبط:</strong> ' . ( $req ? '<a href="' . esc_url( get_edit_post_link( $req ) ) . '">' . esc_html( get_post_meta( $req, '_sh_ref', true ) ) . '</a>' : '—' ) . '</p>';
	echo '<input type="hidden" name="sh_request_link" value="' . esc_attr( $req ) . '">';
	echo '<p><label for="sh_alt_label">برچسب گزینه (برای پیشنهادهای جایگزین)</label><input type="text" class="widefat" id="sh_alt_label" name="sh_alt_label" value="' . esc_attr( get_post_meta( $post->ID, '_sh_alt_label', true ) ) . '" placeholder="مثلاً گزینه الف"></p>';
	if ( sh_proposal_versions( $post->ID ) ) {
		echo '<p><a class="button" target="_blank" href="' . esc_url( sh_proposal_url( $post->ID ) ) . '">نمایش نسخه مشتری</a></p>';
		echo '<p class="description">این لینک امن را برای مشتری بفرستید. مشتری همچنین از صفحه پیگیری درخواست یا حساب کاربری به آن دسترسی دارد.</p>';
	}
	if ( sh_is_demo() ) {
		echo '<p class="description">در نسخه نمایشی، پیش‌فاکتورها با برچسب «نمونه — فاکتور رسمی نیست» نمایش داده می‌شوند.</p>';
	}
}

function sh_render_proposal_editor( $post ) {
	wp_nonce_field( 'sh_proposal_save', 'sh_proposal_nonce' );
	$latest = sh_proposal_latest( $post->ID );
	$data   = $latest;
	if ( ! $data ) {
		$req   = absint( $_GET['sh_request'] ?? get_post_meta( $post->ID, '_sh_request', true ) );
		$lines = array();
		foreach ( (array) ( $req ? get_post_meta( $req, '_sh_lines', true ) : array() ) as $l ) {
			$price = ! empty( $l['product_id'] ) ? sh_product_price( $l['product_id'] ) : null;
			$lines[] = array(
				'section'    => 'equipment',
				'product_id' => $l['product_id'] ?? 0,
				'desc'       => $l['name'] ?? '',
				'model'      => $l['model'] ?? '',
				'qty'        => $l['qty'] ?? 1,
				// Prefill only our own current toman prices; third-party reference prices are not offers.
				'unit_price' => ( $price && ! $price['stale'] && 'reference' !== $price['type'] && 'toman' === $price['currency'] && 'piece' === $price['unit'] ) ? $price['amount'] : '',
				'discount'   => 0,
				'tax_rate'   => 10,
			);
		}
		$data = array(
			'currency'          => 'toman',
			'lines'             => $lines ? $lines : array( array( 'section' => 'equipment', 'product_id' => 0, 'desc' => '', 'model' => '', 'qty' => 1, 'unit_price' => '', 'discount' => 0, 'tax_rate' => 10 ) ),
			'shipping'          => 0,
			'shipping_tax_rate' => 10,
			'valid_until'       => gmdate( 'Y-m-d', strtotime( '+7 days' ) ),
			'stock_confirm'     => true,
			'delivery_terms'    => '',
			'payment_terms'     => '',
			'notes'             => '',
		);
		echo '<div class="notice-inline">اقلام از درخواست مشتری پیش‌پر شده‌اند. قیمت فقط برای اقلامی پر شده که قیمت معتبر تومانی و «هر عدد» دارند؛ بقیه را بررسی و وارد کنید.</div>';
	} else {
		echo '<div class="notice-inline">ویرایش این فرم و ذخیره، <strong>نسخه جدید</strong> می‌سازد؛ نسخه‌های قبلی تغییر نمی‌کنند.</div>';
	}

	echo '<p><label>واحد پول <select name="sh_p[currency]">';
	foreach ( sh_currencies() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $data['currency'], $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></label></p>';

	echo '<table class="widefat sh-lines-editor"><thead><tr><th>بخش</th><th>شرح</th><th>مدل</th><th>تعداد</th><th>قیمت واحد</th><th>تخفیف (مبلغ)</th><th>مالیات ٪</th><th></th></tr></thead><tbody>';
	$row = function ( $i, $l ) {
		echo '<tr class="sh-line">';
		echo '<td><select name="sh_p[lines][' . esc_attr( $i ) . '][section]">';
		foreach ( sh_proposal_sections() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $l['section'], $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select><input type="hidden" name="sh_p[lines][' . esc_attr( $i ) . '][product_id]" value="' . esc_attr( $l['product_id'] ) . '"></td>';
		echo '<td><input type="text" name="sh_p[lines][' . esc_attr( $i ) . '][desc]" value="' . esc_attr( $l['desc'] ) . '"></td>';
		echo '<td><input type="text" dir="ltr" name="sh_p[lines][' . esc_attr( $i ) . '][model]" value="' . esc_attr( $l['model'] ) . '"></td>';
		echo '<td><input type="number" step="any" min="0" name="sh_p[lines][' . esc_attr( $i ) . '][qty]" value="' . esc_attr( $l['qty'] ) . '"></td>';
		echo '<td><input type="number" step="1" min="0" name="sh_p[lines][' . esc_attr( $i ) . '][unit_price]" value="' . esc_attr( $l['unit_price'] ) . '"></td>';
		echo '<td><input type="number" step="1" min="0" name="sh_p[lines][' . esc_attr( $i ) . '][discount]" value="' . esc_attr( $l['discount'] ) . '"></td>';
		echo '<td><input type="number" step="any" min="0" max="100" name="sh_p[lines][' . esc_attr( $i ) . '][tax_rate]" value="' . esc_attr( $l['tax_rate'] ) . '"></td>';
		echo '<td><button type="button" class="button-link sh-line-remove" aria-label="حذف ردیف">حذف</button></td></tr>';
	};
	foreach ( array_values( $data['lines'] ) as $i => $l ) {
		$row( $i, $l );
	}
	echo '</tbody></table>';
	echo '<template id="sh-line-template">';
	$row( '__i__', array( 'section' => 'equipment', 'product_id' => 0, 'desc' => '', 'model' => '', 'qty' => 1, 'unit_price' => '', 'discount' => 0, 'tax_rate' => 10 ) );
	echo '</template>';
	echo '<p><button type="button" class="button sh-line-add">افزودن ردیف</button></p>';

	echo '<div class="sh-grid">';
	sh_admin_field( 'sh_p[shipping]', 'هزینه ارسال', $data['shipping'], 'number' );
	sh_admin_field( 'sh_p[shipping_tax_rate]', 'مالیات ارسال ٪', $data['shipping_tax_rate'], 'number' );
	sh_admin_field( 'sh_p[valid_until]', 'اعتبار پیش‌فاکتور تا', $data['valid_until'], 'date' );
	echo '<p class="sh-field"><label><input type="checkbox" name="sh_p[stock_confirm]" value="1" ' . checked( ! empty( $data['stock_confirm'] ), true, false ) . '> موجودی هنوز نیازمند تأیید نهایی است</label></p>';
	echo '</div><div class="sh-grid">';
	sh_admin_field( 'sh_p[delivery_terms]', 'شرایط تحویل', $data['delivery_terms'], 'textarea' );
	sh_admin_field( 'sh_p[payment_terms]', 'شرایط پرداخت', $data['payment_terms'], 'textarea' );
	sh_admin_field( 'sh_p[notes]', 'توضیحات برای مشتری', $data['notes'], 'textarea' );
	if ( $latest ) {
		sh_admin_field( 'sh_p[change_note]', 'توضیح تغییرات این نسخه (الزامی)', '', 'textarea' );
	}
	echo '</div>';
	echo '<input type="hidden" name="sh_p[fingerprint]" value="' . esc_attr( $latest ? md5( wp_json_encode( sh_proposal_fingerprint( $latest ) ) ) : '' ) . '">';
}

/** Fields that define whether a submitted form differs from the latest version. */
function sh_proposal_fingerprint( $v ) {
	$lines = array();
	foreach ( $v['lines'] as $l ) {
		$lines[] = array( $l['section'], (int) $l['product_id'], $l['desc'], $l['model'], (float) $l['qty'], (int) round( (float) $l['unit_price'] ), (int) round( (float) $l['discount'] ), (float) $l['tax_rate'] );
	}
	return array( $v['currency'], $lines, (int) round( (float) $v['shipping'] ), (float) $v['shipping_tax_rate'], $v['valid_until'], (bool) $v['stock_confirm'], $v['delivery_terms'], $v['payment_terms'], $v['notes'] );
}

function sh_render_proposal_versions( $post ) {
	$versions = sh_proposal_versions( $post->ID );
	if ( ! $versions ) {
		echo '<p class="sh-muted">هنوز نسخه‌ای منتشر نشده است.</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>نسخه</th><th>تاریخ</th><th>توسط</th><th>مبلغ کل</th><th>اعتبار</th><th>تغییرات</th><th></th></tr></thead><tbody>';
	foreach ( array_reverse( $versions ) as $v ) {
		echo '<tr><td>' . esc_html( sh_fa_digits( $v['v'] ) ) . '</td><td>' . esc_html( sh_jdate( $v['time'], true ) ) . '</td><td>' . esc_html( sh_user_name( $v['user'] ) ) . '</td><td>' . esc_html( sh_money( $v['totals']['total'], $v['currency'] ) ) . '</td><td>' . esc_html( sh_jdate_ymd( $v['valid_until'] ) ) . '</td><td>' . esc_html( $v['change_note'] ) . '</td><td><a target="_blank" href="' . esc_url( sh_proposal_url( $post->ID, $v['v'] ) ) . '">نمایش</a></td></tr>';
	}
	echo '</tbody></table>';
}

function sh_render_proposal_messages( $post ) {
	$msgs    = get_post_meta( $post->ID, '_sh_messages', true );
	$actions = sh_proposal_actions();
	if ( is_array( $msgs ) && $msgs ) {
		echo '<div class="sh-notes">';
		foreach ( array_reverse( $msgs ) as $m ) {
			$who = 'customer' === $m['from'] ? 'مشتری' : sh_user_name( $m['user'] );
			echo '<div class="sh-note' . ( 'customer' === $m['from'] ? ' sh-note-public' : '' ) . '"><div class="sh-note-meta">' . esc_html( $who . ' — ' . sh_jdate( $m['time'], true ) . ( isset( $actions[ $m['action'] ?? '' ] ) ? ' — ' . $actions[ $m['action'] ] : '' ) . ( ! empty( $m['version'] ) ? ' — نسخه ' . sh_fa_digits( $m['version'] ) : '' ) ) . '</div>' . nl2br( esc_html( $m['text'] ) ) . '</div>';
		}
		echo '</div>';
	} else {
		echo '<p class="sh-muted">پیامی ثبت نشده است.</p>';
	}
	echo '<p><label for="sh_reply"><strong>پاسخ به مشتری</strong> (در صفحه پیش‌فاکتور نمایش داده می‌شود)</label><textarea class="widefat" rows="3" id="sh_reply" name="sh_reply"></textarea></p>';
}

add_action( 'save_post_sh_proposal', function ( $post_id, $post ) {
	if ( ! isset( $_POST['sh_proposal_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_proposal_nonce'] ) ), 'sh_proposal_save' ) || ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! get_post_meta( $post_id, '_sh_ref', true ) ) {
		update_post_meta( $post_id, '_sh_ref', sh_build_ref( 'PF', $post_id ) );
		update_post_meta( $post_id, '_sh_token', wp_generate_password( 32, false, false ) );
	}
	$req = absint( $_POST['sh_request_link'] ?? 0 );
	if ( $req && 'sh_request' === get_post_type( $req ) ) {
		update_post_meta( $post_id, '_sh_request', $req );
	}
	update_post_meta( $post_id, '_sh_alt_label', sanitize_text_field( wp_unslash( $_POST['sh_alt_label'] ?? '' ) ) );

	$p = isset( $_POST['sh_p'] ) && is_array( $_POST['sh_p'] ) ? wp_unslash( $_POST['sh_p'] ) : array();
	if ( $p ) {
		$latest = sh_proposal_latest( $post_id );
		$probe  = sh_proposal_preview_fingerprint( $p );
		if ( ! $latest || md5( wp_json_encode( $probe ) ) !== md5( wp_json_encode( sh_proposal_fingerprint( $latest ) ) ) ) {
			$res = sh_proposal_add_version( $post_id, $p, get_current_user_id() );
			if ( is_wp_error( $res ) ) {
				set_transient( 'sh_admin_error_' . get_current_user_id(), $res->get_error_message(), 60 );
			}
		}
	}

	$reply = sanitize_textarea_field( wp_unslash( $_POST['sh_reply'] ?? '' ) );
	if ( '' !== $reply ) {
		sh_push_meta( $post_id, '_sh_messages', array( 'time' => time(), 'from' => 'staff', 'user' => get_current_user_id(), 'text' => $reply ) );
	}

	// Keep a readable title.
	$title = get_post_meta( $post_id, '_sh_ref', true ) . ( $req ? ' / ' . get_post_meta( $req, '_sh_ref', true ) : '' );
	if ( $post->post_title !== $title ) {
		remove_all_actions( 'save_post_sh_proposal' );
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $title, 'post_status' => 'private' ) );
	}
}, 10, 2 );

/** Fingerprint of submitted form data, normalized like a stored version. */
function sh_proposal_preview_fingerprint( $p ) {
	$lines = array();
	foreach ( (array) ( $p['lines'] ?? array() ) as $l ) {
		$desc = sanitize_text_field( $l['desc'] ?? '' );
		if ( '' === $desc ) {
			continue;
		}
		$lines[] = array(
			isset( sh_proposal_sections()[ $l['section'] ?? '' ] ) ? $l['section'] : 'equipment',
			absint( $l['product_id'] ?? 0 ),
			$desc,
			sanitize_text_field( $l['model'] ?? '' ),
			max( 0, (float) sh_parse_number( $l['qty'] ?? 0 ) ),
			max( 0, (int) round( (float) sh_parse_number( $l['unit_price'] ?? 0 ) ) ),
			(int) round( (float) sh_parse_number( $l['discount'] ?? 0 ) ),
			max( 0, min( 100, (float) sh_parse_number( $l['tax_rate'] ?? 0 ) ) ),
		);
	}
	return array(
		isset( sh_currencies()[ $p['currency'] ?? '' ] ) ? $p['currency'] : 'toman',
		$lines,
		max( 0, (int) round( (float) sh_parse_number( $p['shipping'] ?? 0 ) ) ),
		(float) sh_parse_number( $p['shipping_tax_rate'] ?? 0 ),
		sh_clean_date( $p['valid_until'] ?? '' ),
		! empty( $p['stock_confirm'] ),
		sanitize_textarea_field( $p['delivery_terms'] ?? '' ),
		sanitize_textarea_field( $p['payment_terms'] ?? '' ),
		sanitize_textarea_field( $p['notes'] ?? '' ),
	);
}

add_filter( 'manage_sh_proposal_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'پیش‌فاکتور / درخواست', 'sh_ver' => 'نسخه', 'sh_total' => 'مبلغ کل (آخرین نسخه)', 'sh_valid' => 'اعتبار', 'sh_msgs' => 'پیام‌ها', 'date' => 'تاریخ' );
} );
add_action( 'manage_sh_proposal_posts_custom_column', function ( $col, $id ) {
	$v = sh_proposal_latest( $id );
	if ( 'sh_ver' === $col ) {
		echo $v ? esc_html( sh_fa_digits( $v['v'] ) ) : '—';
	} elseif ( 'sh_total' === $col && $v ) {
		echo esc_html( sh_money( $v['totals']['total'], $v['currency'] ) );
	} elseif ( 'sh_valid' === $col && $v ) {
		$expired = $v['valid_until'] && strtotime( $v['valid_until'] ) < strtotime( 'today' );
		echo '<span class="' . ( $expired ? 'sh-late' : '' ) . '">' . esc_html( sh_jdate_ymd( $v['valid_until'] ) ) . ( $expired ? ' (منقضی)' : '' ) . '</span>';
	} elseif ( 'sh_msgs' === $col ) {
		$m = get_post_meta( $id, '_sh_messages', true );
		echo esc_html( sh_fa_digits( is_array( $m ) ? count( $m ) : 0 ) );
	}
}, 10, 2 );

/** Proposals linked to a request. */
function sh_request_proposals( $request_id ) {
	return get_posts( array(
		'post_type'      => 'sh_proposal',
		'post_status'    => 'any',
		'meta_key'       => '_sh_request',
		'meta_value'     => $request_id,
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );
}

/**
 * Record a customer action. Never treated as payment, signed agreement or order.
 */
function sh_proposal_customer_action( $id, $action, $text, $version, $user_id = 0 ) {
	if ( ! isset( sh_proposal_actions()[ $action ] ) ) {
		return new WP_Error( 'sh_action', 'نوع درخواست نامعتبر است.' );
	}
	sh_push_meta( $id, '_sh_messages', array( 'time' => time(), 'from' => 'customer', 'user' => $user_id, 'action' => $action, 'version' => (int) $version, 'text' => $text ) );
	$req = (int) get_post_meta( $id, '_sh_request', true );
	if ( $req ) {
		sh_push_meta( $req, '_sh_internal_notes', array( 'time' => time(), 'user' => $user_id, 'text' => 'پیام مشتری روی ' . get_post_meta( $id, '_sh_ref', true ) . ' (' . sh_proposal_actions()[ $action ] . '): ' . $text, 'public' => false ) );
		if ( 'proposal_sent' === sh_request_status( $req ) ) {
			sh_request_set_status( $req, 'negotiation', array( 'user' => $user_id, 'note' => 'اقدام مشتری روی پیش‌فاکتور' ) );
		}
	}
	return true;
}
