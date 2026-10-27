<?php
/**
 * Restock notifications ("موجود شد، خبرم کن"). Demand signals, never orders or reservations.
 */

defined( 'ABSPATH' ) || exit;

function sh_restock_statuses() {
	return array(
		'active'    => 'فعال — در انتظار موجود شدن',
		'ready'     => 'موجود شد — آماده اطلاع‌رسانی',
		'notified'  => 'تحویل به سرویس پیام شد',
		'cancelled' => 'لغو شده',
	);
}

function sh_create_restock( $data ) {
	$product_id = (int) $data['product_id'];
	// One active subscription per destination and product prevents repeat messages.
	$dupe = get_posts( array(
		'post_type'      => 'sh_restock',
		'post_status'    => 'any',
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'meta_query'     => array(
			array( 'key' => '_sh_product', 'value' => $product_id ),
			array( 'key' => '_sh_dest_hash', 'value' => sh_hash_key( $data['channel'] . '|' . $data['dest'] ) ),
			array( 'key' => '_sh_status', 'value' => array( 'active', 'ready' ), 'compare' => 'IN' ),
		),
	) );
	if ( $dupe ) {
		return array( 'id' => $dupe[0], 'duplicate' => true );
	}
	$product = wc_get_product( $product_id );
	$id      = wp_insert_post( array( 'post_type' => 'sh_restock', 'post_status' => 'private', 'post_title' => ( $product ? $product->get_name() : '' ) . ' — ' . ( 'sms' === $data['channel'] ? 'پیامک' : 'ایمیل' ) ), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$token = wp_generate_password( 24, false, false );
	foreach ( array(
		'_sh_product'      => $product_id,
		'_sh_model'        => sh_product_model( $product_id ),
		'_sh_channel'      => $data['channel'],
		'_sh_dest'         => $data['dest'],
		'_sh_dest_hash'    => sh_hash_key( $data['channel'] . '|' . $data['dest'] ),
		'_sh_qty'          => (int) $data['qty'],
		'_sh_alternatives' => ! empty( $data['alternatives'] ) ? 1 : 0,
		'_sh_status'       => 'active',
		'_sh_token'        => $token,
		'_sh_log'          => array( array( 'time' => time(), 'text' => 'ثبت درخواست اطلاع‌رسانی' ) ),
		'_sh_demo'         => empty( $data['demo'] ) ? 0 : 1,
	) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return array( 'id' => $id, 'duplicate' => false, 'token' => $token );
}

function sh_restock_demand( $product_id ) {
	$ids = get_posts( array(
		'post_type'      => 'sh_restock',
		'post_status'    => 'any',
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'meta_query'     => array(
			array( 'key' => '_sh_product', 'value' => $product_id ),
			array( 'key' => '_sh_status', 'value' => array( 'active', 'ready' ), 'compare' => 'IN' ),
		),
	) );
	$qty = 0;
	foreach ( $ids as $id ) {
		$qty += (int) get_post_meta( $id, '_sh_qty', true );
	}
	return array( 'active' => count( $ids ), 'qty' => $qty );
}

function sh_restock_message( $sub_id ) {
	$product_id = (int) get_post_meta( $sub_id, '_sh_product', true );
	$cancel     = add_query_arg( array( 'sh_restock_cancel' => $sub_id, 't' => get_post_meta( $sub_id, '_sh_token', true ) ), home_url( '/' ) );
	return sprintf(
		"%s: مدل %s اکنون قابل تأمین است.\nمشاهده محصول: %s\nبرای دریافت قیمت روز، استعلام ثبت کنید: %s\nلغو اطلاع‌رسانی: %s",
		sh_opt( 'brand_name' ),
		get_post_meta( $sub_id, '_sh_model', true ) ?: get_the_title( $product_id ),
		get_permalink( $product_id ),
		sh_page_url( 'quote' ),
		$cancel
	);
}

/**
 * Stock confirmed: mark subscriptions ready and hand them to a delivery channel when one exists.
 * In demo mode nothing is sent; administrators see a message preview instead.
 */
add_action( 'sh_product_became_available', function ( $product_id ) {
	$subs = get_posts( array(
		'post_type'      => 'sh_restock',
		'post_status'    => 'any',
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'meta_query'     => array(
			array( 'key' => '_sh_product', 'value' => $product_id ),
			array( 'key' => '_sh_status', 'value' => 'active' ),
		),
	) );
	foreach ( $subs as $sub ) {
		update_post_meta( $sub, '_sh_status', 'ready' );
		sh_push_meta( $sub, '_sh_log', array( 'time' => time(), 'text' => 'موجودی تأیید شد.' ) );
		if ( sh_is_demo() ) {
			sh_push_meta( $sub, '_sh_log', array( 'time' => time(), 'text' => 'نسخه نمایشی: پیامی ارسال نشد؛ پیش‌نمایش در همین صفحه است.' ) );
			continue;
		}
		$msg     = sh_restock_message( $sub );
		$dest    = get_post_meta( $sub, '_sh_dest', true );
		$handled = false;
		if ( 'email' === get_post_meta( $sub, '_sh_channel', true ) ) {
			$handled = wp_mail( $dest, 'موجود شد: ' . get_the_title( $product_id ), $msg );
		} else {
			// No SMS gateway ships with the plugin. A gateway integration can hook here and return true.
			$handled = (bool) apply_filters( 'solarhub_send_sms', false, $dest, $msg );
		}
		if ( $handled ) {
			update_post_meta( $sub, '_sh_status', 'notified' );
			sh_push_meta( $sub, '_sh_log', array( 'time' => time(), 'text' => 'پیام به سرویس ارسال تحویل شد (تحویل نهایی به گیرنده تأیید نشده است).' ) );
		} else {
			sh_push_meta( $sub, '_sh_log', array( 'time' => time(), 'text' => 'سرویس ارسال در دسترس نبود؛ اطلاع‌رسانی دستی لازم است.' ) );
		}
	}
} );

/* Cancellation link. */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['sh_restock_cancel'] ) ) {
		return;
	}
	$id = absint( $_GET['sh_restock_cancel'] );
	$t  = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
	$ok = 'sh_restock' === get_post_type( $id ) && hash_equals( (string) get_post_meta( $id, '_sh_token', true ), $t );
	if ( $ok ) {
		update_post_meta( $id, '_sh_status', 'cancelled' );
		sh_push_meta( $id, '_sh_log', array( 'time' => time(), 'text' => 'لغو توسط مشترک' ) );
	}
	wp_safe_redirect( sh_page_url( 'track', array( 'notice' => $ok ? 'restock_cancelled' : 'restock_invalid' ) ) );
	exit;
} );

add_filter( 'manage_sh_restock_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'محصول', 'sh_channel' => 'کانال', 'sh_qty' => 'تعداد اعلام‌شده', 'sh_alt' => 'جایگزین مشابه', 'sh_status' => 'وضعیت', 'date' => 'تاریخ' );
} );
add_action( 'manage_sh_restock_posts_custom_column', function ( $col, $id ) {
	if ( 'sh_channel' === $col ) {
		echo esc_html( ( 'sms' === get_post_meta( $id, '_sh_channel', true ) ? 'پیامک: ' : 'ایمیل: ' ) . get_post_meta( $id, '_sh_dest', true ) );
	} elseif ( 'sh_qty' === $col ) {
		$q = (int) get_post_meta( $id, '_sh_qty', true );
		echo $q ? esc_html( sh_fa_digits( $q ) ) : '—';
	} elseif ( 'sh_alt' === $col ) {
		echo get_post_meta( $id, '_sh_alternatives', true ) ? 'بله' : 'خیر';
	} elseif ( 'sh_status' === $col ) {
		echo esc_html( sh_restock_statuses()[ get_post_meta( $id, '_sh_status', true ) ] ?? '' );
	}
}, 10, 2 );

add_action( 'add_meta_boxes_sh_restock', function () {
	remove_meta_box( 'submitdiv', 'sh_restock', 'side' );
	add_meta_box( 'sh_restock_box', 'جزئیات و پیش‌نمایش پیام', function ( $post ) {
		wp_nonce_field( 'sh_restock_save', 'sh_restock_nonce' );
		echo '<input type="hidden" name="post_status" value="private">';
		$cur = get_post_meta( $post->ID, '_sh_status', true );
		echo '<p><label>وضعیت <select name="sh_r_status">';
		foreach ( sh_restock_statuses() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></label> ';
		submit_button( 'ذخیره', 'primary', 'save', false );
		echo '</p><p class="description">این درخواست نشانه تقاضاست و سفارش، رزرو یا تضمین قیمت نیست.</p>';
		echo '<h4>پیش‌نمایش پیام</h4><pre class="sh-preview">' . esc_html( sh_restock_message( $post->ID ) ) . '</pre>';
		echo '<h4>رویدادها</h4><ul>';
		foreach ( (array) get_post_meta( $post->ID, '_sh_log', true ) as $l ) {
			echo '<li>' . esc_html( sh_jdate( $l['time'], true ) . ' — ' . $l['text'] ) . '</li>';
		}
		echo '</ul>';
	}, 'sh_restock', 'normal', 'high' );
} );

add_action( 'save_post_sh_restock', function ( $post_id ) {
	if ( ! isset( $_POST['sh_restock_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_restock_nonce'] ) ), 'sh_restock_save' ) || ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	$s = sanitize_key( $_POST['sh_r_status'] ?? '' );
	if ( isset( sh_restock_statuses()[ $s ] ) && get_post_meta( $post_id, '_sh_status', true ) !== $s ) {
		update_post_meta( $post_id, '_sh_status', $s );
		sh_push_meta( $post_id, '_sh_log', array( 'time' => time(), 'text' => 'تغییر وضعیت توسط ' . sh_user_name( get_current_user_id() ) . ': ' . sh_restock_statuses()[ $s ] ) );
	}
} );
