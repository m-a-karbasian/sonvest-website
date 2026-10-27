<?php
/**
 * Support and warranty tickets.
 */

defined( 'ABSPATH' ) || exit;

function sh_ticket_issue_types() {
	return array(
		'defect'     => 'خرابی یا عملکرد نادرست',
		'warranty'   => 'درخواست بررسی گارانتی',
		'qty_diff'   => 'مغایرت تعداد در تحویل',
		'damage'     => 'آسیب حمل',
		'wrong_model' => 'ارسال مدل اشتباه',
		'docs'       => 'درخواست مستندات',
		'other'      => 'سایر',
	);
}

function sh_ticket_statuses() {
	return array(
		'received'    => array( 'label' => 'دریافت شد', 'tone' => 'info' ),
		'review'      => array( 'label' => 'در حال بررسی', 'tone' => 'info' ),
		'info_needed' => array( 'label' => 'نیازمند اطلاعات بیشتر', 'tone' => 'warning' ),
		'in_progress' => array( 'label' => 'در حال انجام', 'tone' => 'info' ),
		'closed'      => array( 'label' => 'بسته شد', 'tone' => 'neutral' ),
	);
}

function sh_ticket_decisions() {
	return array(
		''          => 'هنوز تصمیمی گرفته نشده',
		'covered'   => 'مشمول گارانتی',
		'partial'   => 'مشمول بخشی از گارانتی',
		'not_covered' => 'خارج از پوشش گارانتی',
		'not_applicable' => 'موضوع گارانتی نیست',
	);
}

function sh_create_ticket( $data ) {
	$id = wp_insert_post( array( 'post_type' => 'sh_ticket', 'post_status' => 'private', 'post_title' => 'تیکت در حال ثبت' ), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$ref = sh_build_ref( 'TK', $id );
	$key = sh_new_secret();
	wp_update_post( array( 'ID' => $id, 'post_title' => $ref . ' — ' . ( sh_ticket_issue_types()[ $data['issue'] ] ?? '' ) ) );
	$meta = array(
		'_sh_ref'      => $ref,
		'_sh_key_hash' => sh_hash_key( $key ),
		'_sh_status'   => 'received',
		'_sh_issue'    => $data['issue'],
		'_sh_product'  => $data['product_id'] ?? 0,
		'_sh_model'    => $data['model'] ?? '',
		'_sh_serial'   => $data['serial'] ?? '',
		'_sh_purchase_date' => $data['purchase_date'] ?? '',
		'_sh_order_ref' => $data['order_ref'] ?? '',
		'_sh_desc'     => $data['desc'] ?? '',
		'_sh_contact'  => $data['contact'] ?? array(),
		'_sh_files'    => $data['files'] ?? array(),
		'_sh_user'     => $data['user'] ?? 0,
		'_sh_org'      => $data['org'] ?? 0,
		'_sh_idem'     => $data['idem'] ?? '',
		'_sh_decision' => '',
		'_sh_decision_reason' => '',
		'_sh_history'  => array( array( 'time' => time(), 'user' => $data['user'] ?? 0, 'to' => 'received', 'note' => '' ) ),
		'_sh_internal_notes' => array(),
		'_sh_demo'     => empty( $data['demo'] ) ? 0 : 1,
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return array( 'id' => $id, 'ref' => $ref, 'key' => $key );
}

add_filter( 'manage_sh_ticket_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'تیکت', 'sh_model' => 'مدل', 'sh_status' => 'وضعیت', 'sh_decision' => 'نتیجه گارانتی', 'date' => 'تاریخ' );
} );
add_action( 'manage_sh_ticket_posts_custom_column', function ( $col, $id ) {
	if ( 'sh_model' === $col ) {
		echo esc_html( get_post_meta( $id, '_sh_model', true ) );
	} elseif ( 'sh_status' === $col ) {
		$s = sh_ticket_statuses()[ get_post_meta( $id, '_sh_status', true ) ] ?? null;
		echo $s ? '<span class="sh-status sh-tone-' . esc_attr( $s['tone'] ) . '">' . esc_html( $s['label'] ) . '</span>' : '';
	} elseif ( 'sh_decision' === $col ) {
		echo esc_html( sh_ticket_decisions()[ get_post_meta( $id, '_sh_decision', true ) ] ?? '' );
	}
}, 10, 2 );

add_action( 'add_meta_boxes_sh_ticket', function () {
	remove_meta_box( 'submitdiv', 'sh_ticket', 'side' );
	add_meta_box( 'sh_ticket_main', 'جزئیات تیکت', 'sh_render_ticket_main', 'sh_ticket', 'normal', 'high' );
	add_meta_box( 'sh_ticket_flow', 'وضعیت و تصمیم', 'sh_render_ticket_flow', 'sh_ticket', 'side', 'high' );
	add_meta_box( 'sh_ticket_files', 'پیوست‌ها (خصوصی)', function ( $post ) {
		echo wp_kses_post( sh_files_list_html( $post->ID ) );
	}, 'sh_ticket', 'normal' );
	add_meta_box( 'sh_ticket_notes', 'یادداشت‌ها و پیام‌ها', 'sh_render_request_notes', 'sh_ticket', 'normal' );
} );

function sh_render_ticket_main( $post ) {
	$id = $post->ID;
	$c  = (array) get_post_meta( $id, '_sh_contact', true );
	$rows = array(
		'مرجع'          => get_post_meta( $id, '_sh_ref', true ),
		'نوع مشکل'      => sh_ticket_issue_types()[ get_post_meta( $id, '_sh_issue', true ) ] ?? '',
		'مدل'           => get_post_meta( $id, '_sh_model', true ),
		'شماره سریال'   => get_post_meta( $id, '_sh_serial', true ),
		'تاریخ خرید'    => sh_jdate_ymd( get_post_meta( $id, '_sh_purchase_date', true ) ),
		'مرجع سفارش/درخواست' => get_post_meta( $id, '_sh_order_ref', true ),
		'شرح'           => get_post_meta( $id, '_sh_desc', true ),
		'نام'           => $c['name'] ?? '',
		'تلفن'          => $c['phone'] ?? '',
		'ایمیل'         => $c['email'] ?? '',
		'شرکت'          => $c['company'] ?? '',
	);
	echo '<table class="widefat striped sh-kv"><tbody>';
	foreach ( $rows as $k => $v ) {
		if ( '' !== (string) $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
	}
	echo '</tbody></table>';
}

function sh_render_ticket_flow( $post ) {
	wp_nonce_field( 'sh_ticket_save', 'sh_ticket_nonce' );
	echo '<input type="hidden" name="post_status" value="private">';
	$cur = get_post_meta( $post->ID, '_sh_status', true );
	echo '<p><label for="sh_t_status">وضعیت</label><select class="widefat" id="sh_t_status" name="sh_t_status">';
	foreach ( sh_ticket_statuses() as $k => $s ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, $k, false ) . '>' . esc_html( $s['label'] ) . '</option>';
	}
	echo '</select></p>';
	$dec = get_post_meta( $post->ID, '_sh_decision', true );
	echo '<p><label for="sh_t_decision">نتیجه بررسی گارانتی</label><select class="widefat" id="sh_t_decision" name="sh_t_decision">';
	foreach ( sh_ticket_decisions() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $dec, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></p>';
	echo '<p><label for="sh_t_reason">دلیل تصمیم (به مشتری نمایش داده می‌شود)</label><textarea class="widefat" rows="3" id="sh_t_reason" name="sh_t_reason">' . esc_textarea( get_post_meta( $post->ID, '_sh_decision_reason', true ) ) . '</textarea></p>';
	submit_button( 'ذخیره', 'primary', 'save', false );
}

add_action( 'save_post_sh_ticket', function ( $post_id ) {
	if ( ! isset( $_POST['sh_ticket_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_ticket_nonce'] ) ), 'sh_ticket_save' ) || ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	$new = sanitize_key( $_POST['sh_t_status'] ?? '' );
	$old = get_post_meta( $post_id, '_sh_status', true );
	if ( isset( sh_ticket_statuses()[ $new ] ) && $new !== $old ) {
		update_post_meta( $post_id, '_sh_status', $new );
		sh_push_meta( $post_id, '_sh_history', array( 'time' => time(), 'user' => get_current_user_id(), 'to' => $new, 'note' => '' ) );
	}
	$dec = sanitize_key( $_POST['sh_t_decision'] ?? '' );
	if ( isset( sh_ticket_decisions()[ $dec ] ) ) {
		update_post_meta( $post_id, '_sh_decision', $dec );
	}
	update_post_meta( $post_id, '_sh_decision_reason', sanitize_textarea_field( wp_unslash( $_POST['sh_t_reason'] ?? '' ) ) );
	$note = sanitize_textarea_field( wp_unslash( $_POST['sh_note_text'] ?? '' ) );
	if ( '' !== $note ) {
		sh_push_meta( $post_id, '_sh_internal_notes', array( 'time' => time(), 'user' => get_current_user_id(), 'text' => $note, 'public' => ! empty( $_POST['sh_note_public'] ) ) );
	}
} );

function sh_ticket_public_timeline( $id ) {
	$items = array();
	$st    = sh_ticket_statuses();
	foreach ( (array) get_post_meta( $id, '_sh_history', true ) as $e ) {
		if ( is_array( $e ) ) {
			$items[] = array( 'time' => $e['time'], 'title' => $st[ $e['to'] ]['label'] ?? '', 'text' => '' );
		}
	}
	foreach ( (array) get_post_meta( $id, '_sh_internal_notes', true ) as $n ) {
		if ( is_array( $n ) && ! empty( $n['public'] ) ) {
			$items[] = array( 'time' => $n['time'], 'title' => 'پیام پشتیبانی', 'text' => $n['text'] );
		}
	}
	usort( $items, function ( $a, $b ) {
		return $b['time'] <=> $a['time'];
	} );
	return $items;
}
