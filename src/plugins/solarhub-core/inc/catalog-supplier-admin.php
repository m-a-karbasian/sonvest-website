<?php
/**
 * Staff tools for the supplier catalog: import, review queue (with CSV export), product list column and
 * provenance/review controls on the product edit screen. Nothing here is rendered on public pages.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'solarhub', 'کاتالوگ تأمین‌کننده', 'کاتالوگ تأمین‌کننده', 'manage_options', 'solarhub-supplier', 'sh_render_supplier_page' );
}, 22 );

/** Review queue rows: header first. */
function sh_supplier_review_rows( $only_open = false ) {
	$rows   = array( array( 'SKU', 'source_id', 'title', 'brand', 'review_level', 'review_status', 'disputed_fields', 'quality_flags', 'image', 'price', 'source_url', 'edit_url' ) );
	$ids    = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_sh_review_level', 'value' => array_keys( sh_supplier_review_labels() ), 'compare' => 'IN' ) ), 'orderby' => 'ID', 'order' => 'ASC' ) );
	$labels = sh_supplier_review_labels();
	foreach ( $ids as $id ) {
		$status = get_post_meta( $id, '_sh_review_status', true );
		if ( $only_open && 'approved' === $status ) {
			continue;
		}
		$brand  = sh_product_brand( $id );
		$amount = get_post_meta( $id, '_sh_price_amount', true );
		$rows[] = array(
			get_post_meta( $id, '_sku', true ),
			get_post_meta( $id, '_sh_source_id', true ),
			get_the_title( $id ),
			$brand ? $brand->name : '',
			$labels[ get_post_meta( $id, '_sh_review_level', true ) ] ?? '',
			'approved' === $status ? 'تأیید کارشناس' : 'در انتظار بازبینی',
			implode( ' | ', (array) get_post_meta( $id, '_sh_disputed', true ) ),
			implode( ' | ', (array) get_post_meta( $id, '_sh_quality_flags', true ) ),
			get_post_meta( $id, '_sh_image_status', true ),
			'' !== $amount ? $amount . ' TOMAN' : 'contact_for_price',
			get_post_meta( $id, '_sh_source_url', true ),
			admin_url( 'post.php?post=' . $id . '&action=edit' ),
		);
	}
	return $rows;
}

add_action( 'admin_post_sh_supplier', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.', 403 );
	}
	check_admin_referer( 'sh_supplier' );
	$op = sanitize_key( $_REQUEST['op'] ?? '' );
	if ( 'csv' === $op ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=supplier-catalog-review.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		foreach ( sh_supplier_review_rows() as $row ) {
			fputcsv( $out, $row );
		}
		exit;
	}
	if ( 'import' === $op ) {
		$dir = sanitize_text_field( wp_unslash( $_POST['dir'] ?? '' ) );
		$res = sh_supplier_import( $dir );
		set_transient( 'sh_supplier_msg', is_wp_error( $res ) ? $res->get_error_message() : 'ورود اطلاعات انجام شد.', 60 );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=solarhub-supplier' ) );
	exit;
} );

function sh_render_supplier_page() {
	$msg  = get_transient( 'sh_supplier_msg' );
	$last = get_option( 'sh_supplier_last_import' );
	delete_transient( 'sh_supplier_msg' );
	echo '<div class="wrap sh-admin"><h1>کاتالوگ تأمین‌کننده</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>ورود اطلاعات تکرارپذیر است: محصولات با SKU پایدار تطبیق داده می‌شوند و اجرای دوباره رکورد تکراری نمی‌سازد. نام و توضیحی که کارشناس ویرایش کرده، تصویر انتخابی کارشناس، شرایط تجاری و گارانتی بازنویسی نمی‌شود. قیمت‌ها تومان و مربوط به تاریخ گردآوری‌اند؛ موجودی همه محصولات «نیازمند تأیید» است و فروش آنلاین فعال نمی‌شود.</p>';
	if ( is_array( $last ) ) {
		$s = $last['stats'];
		echo '<p><strong>آخرین اجرا:</strong> ' . esc_html( sh_jdate( $last['time'], true ) ) . ' · داده گردآوری‌شده در ' . esc_html( sh_jdate_ymd( $last['collected'] ) ) . ' · ' . esc_html( sprintf( '%d محصول (%d جدید، %d به‌روزشده، %d بدون تغییر)، %d دارای تصویر، %d سند، %d دارای قیمت، %d «تماس برای قیمت»', $s['products'], $s['created'], $s['updated'], $s['unchanged'], $s['with_image'], $s['documents'], $s['priced'], $s['contact_for_price'] ) ) . '</p>';
		if ( $s['missing_from_source'] ) {
			echo '<div class="notice notice-warning inline"><p>این محصولات در آخرین فایل منبع نبودند (حذف یا پنهان نشده‌اند): ' . esc_html( implode( '، ', $s['missing_from_source'] ) ) . '</p></div>';
		}
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'sh_supplier' );
	echo '<input type="hidden" name="action" value="sh_supplier"><p><label>پوشه کاتالوگ: <input type="text" class="regular-text" dir="ltr" name="dir" value="' . esc_attr( untrailingslashit( sh_supplier_dir() ) ) . '"></label> ';
	echo '<button class="button button-primary" name="op" value="import">ورود / به‌روزرسانی</button> <button class="button" name="op" value="csv">دریافت گزارش بازبینی (CSV)</button></p>';
	echo '<p class="description">پیش از ورود، تصاویر و مستندات با <code>scripts/prepare_catalog_media.py</code> آماده می‌شوند. از خط فرمان: <code dir="ltr">wp sh-catalog import --dir=&lt;folder&gt;</code></p></form>';

	$rows = sh_supplier_review_rows();
	array_shift( $rows );
	echo '<h2>صف بازبینی (' . esc_html( count( $rows ) ) . ')</h2><p>«تعارض» در صفحه محصول با هشدار عمومی و علامت روی مقادیر مورد اختلاف نمایش داده می‌شود و این مقادیر در فیلتر، کارت و داده ساخت‌یافته استفاده نمی‌شوند. پس از تطبیق با دیتاشیت، در صفحه ویرایش محصول «بازبینی شد» را بزنید. با تغییر رکورد منبع، وضعیت دوباره «در انتظار» می‌شود.</p>';
	echo '<table class="widefat striped"><thead><tr><th>SKU</th><th>محصول</th><th>سطح</th><th>وضعیت</th><th>موارد</th></tr></thead><tbody>';
	usort( $rows, fn( $a, $b ) => strcmp( $a[4], $b[4] ) );
	foreach ( $rows as $r ) {
		echo '<tr><td dir="ltr">' . esc_html( $r[0] ) . '</td><td><a href="' . esc_url( $r[11] ) . '">' . esc_html( $r[2] ) . '</a></td><td>' . esc_html( $r[4] ) . '</td><td>' . esc_html( $r[5] ) . '</td><td>' . esc_html( $r[7] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/* Product list: review column and filter. */

add_filter( 'manage_edit-product_columns', function ( $cols ) {
	$cols['sh_review'] = 'بازبینی داده';
	return $cols;
}, 20 );

add_action( 'manage_product_posts_custom_column', function ( $col, $post_id ) {
	if ( 'sh_review' !== $col ) {
		return;
	}
	$level = get_post_meta( $post_id, '_sh_review_level', true );
	if ( ! $level ) {
		echo '—';
		return;
	}
	$approved = 'approved' === get_post_meta( $post_id, '_sh_review_status', true );
	echo '<span class="sh-pill">' . esc_html( sh_supplier_review_labels()[ $level ] ?? $level ) . '</span> ' . ( $approved ? '✓ تأیید شد' : 'در انتظار' );
}, 10, 2 );

add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( 'product' !== $post_type ) {
		return;
	}
	$cur = sanitize_key( $_GET['sh_review'] ?? '' );
	echo '<select name="sh_review"><option value="">همه وضعیت‌های بازبینی</option><option value="pending" ' . selected( $cur, 'pending', false ) . '>در انتظار بازبینی</option><option value="conflict" ' . selected( $cur, 'conflict', false ) . '>دارای تعارض</option></select>';
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'product' !== $q->get( 'post_type' ) || empty( $_GET['sh_review'] ) ) {
		return;
	}
	$v  = sanitize_key( $_GET['sh_review'] );
	$mq = (array) $q->get( 'meta_query' );
	if ( 'pending' === $v ) {
		$mq[] = array( 'key' => '_sh_review_status', 'value' => 'pending' );
	} elseif ( 'conflict' === $v ) {
		$mq[] = array( 'key' => '_sh_review_level', 'value' => 'conflict' );
	}
	$q->set( 'meta_query', $mq );
} );

/* Product edit screen: provenance and review approval. */

add_action( 'add_meta_boxes_product', function ( $post ) {
	if ( get_post_meta( $post->ID, '_sh_source_system', true ) ) {
		add_meta_box( 'sh_supplier_source', 'منبع داده و بازبینی (داخلی)', 'sh_render_supplier_box', 'product', 'side', 'high' );
	}
} );

function sh_render_supplier_box( $post ) {
	$id = $post->ID;
	$m  = fn( $k ) => get_post_meta( $id, $k, true );
	wp_nonce_field( 'sh_supplier_review', 'sh_supplier_review_nonce' );
	echo '<p><strong>شناسه منبع:</strong> <span dir="ltr">' . esc_html( $m( '_sh_source_id' ) ) . '</span> · <a href="' . esc_url( $m( '_sh_source_url' ) ) . '" target="_blank" rel="noopener noreferrer">صفحه منبع</a> · <a href="' . esc_url( $m( '_sh_source_api_url' ) ) . '" target="_blank" rel="noopener noreferrer">API</a></p>';
	echo '<p><strong>تاریخ گردآوری:</strong> ' . esc_html( sh_jdate_ymd( $m( '_sh_source_collected' ) ) ) . ' (<span dir="ltr">' . esc_html( $m( '_sh_source_collected' ) ) . '</span>)</p>';
	echo '<p><strong>قیمت منبع:</strong> ' . ( '' !== (string) $m( '_sh_price_amount' ) ? esc_html( sh_money( $m( '_sh_price_amount' ) ) ) : 'ندارد (تماس برای قیمت)' ) . '<br><strong>تعداد قابل سفارش در منبع:</strong> ' . esc_html( '' === (string) $m( '_sh_source_orderable' ) ? '—' : $m( '_sh_source_orderable' ) ) . ' (موجودی ما نیست)</p>';
	$img = $m( '_sh_image_status' );
	echo '<p><strong>تصویر:</strong> ' . esc_html( $img ) . ( $m( '_sh_image_source' ) ? ' · <a href="' . esc_url( $m( '_sh_image_source' ) ) . '" target="_blank" rel="noopener noreferrer">منبع سازنده</a><br>مجوز بازنشر: ' . esc_html( $m( '_sh_image_license' ) ) : '' ) . '</p>';
	if ( $m( '_sh_source_missing' ) ) {
		echo '<p class="notice-inline">این محصول در آخرین فایل منبع نبود.</p>';
	}
	if ( $m( '_sh_internal_note' ) ) {
		echo '<p><strong>یادداشت:</strong> ' . esc_html( $m( '_sh_internal_note' ) ) . '</p>';
	}
	$flags = (array) $m( '_sh_quality_flags' );
	if ( $flags ) {
		echo '<p><strong>موارد کیفیت داده:</strong></p><ul class="ul-disc">';
		foreach ( $flags as $f ) {
			echo '<li>' . esc_html( $f ) . '</li>';
		}
		echo '</ul>';
	}
	$level = $m( '_sh_review_level' );
	if ( $level ) {
		$approved = 'approved' === $m( '_sh_review_status' );
		echo '<p><label><input type="checkbox" name="sh_review_approved" value="1" ' . checked( $approved, true, false ) . '> بازبینی شد؛ داده با دیتاشیت سازنده تطبیق داده شد</label></p>';
		if ( $approved && $m( '_sh_review_at' ) ) {
			echo '<p class="description">تأیید: ' . esc_html( sh_user_name( (int) $m( '_sh_review_by' ) ) ) . '، ' . esc_html( sh_jdate( $m( '_sh_review_at' ) ) ) . '</p>';
		}
		if ( 'conflict' === $level ) {
			echo '<p class="description">تا پیش از تأیید، صفحه عمومی هشدار ناسازگاری و علامت روی موارد زیر را نشان می‌دهد: ' . esc_html( implode( '، ', (array) $m( '_sh_disputed' ) ) ) . '</p>';
		}
	}
}

add_action( 'save_post_product', function ( $post_id ) {
	if ( ! isset( $_POST['sh_supplier_review_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_supplier_review_nonce'] ) ), 'sh_supplier_review' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$was = 'approved' === get_post_meta( $post_id, '_sh_review_status', true );
	$now = ! empty( $_POST['sh_review_approved'] );
	if ( $now && ! $was ) {
		update_post_meta( $post_id, '_sh_review_status', 'approved' );
		update_post_meta( $post_id, '_sh_review_by', get_current_user_id() );
		update_post_meta( $post_id, '_sh_review_at', time() );
	} elseif ( ! $now && $was ) {
		update_post_meta( $post_id, '_sh_review_status', 'pending' );
	}
} );
