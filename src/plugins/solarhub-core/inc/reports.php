<?php
/**
 * Sales report: requests by stage, type, source and customer type; response time; loss reasons.
 * Only submitted requests are counted. Clicks and page views are not sales outcomes.
 */

defined( 'ABSPATH' ) || exit;

function sh_render_reports_page() {
	if ( ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	$days  = (int) ( $_GET['days'] ?? 90 );
	$days  = in_array( $days, array( 30, 90, 365 ), true ) ? $days : 90;
	$demo  = isset( $_GET['days'] ) ? (int) ! empty( $_GET['demo'] ) : 1;
	$args  = array(
		'post_type'      => 'sh_request',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'date_query'     => array( array( 'after' => $days . ' days ago' ) ),
	);
	if ( ! $demo ) {
		$args['meta_query'] = array( 'relation' => 'OR', array( 'key' => '_sh_demo', 'value' => '1', 'compare' => '!=' ), array( 'key' => '_sh_demo', 'compare' => 'NOT EXISTS' ) );
	}
	$ids = get_posts( $args );

	$by_status = $by_type = $by_source = $by_customer = $by_loss = array();
	$response  = array();
	$followups = array();
	$won = $closed = $proposals = 0;
	$customer_labels = array();
	foreach ( $ids as $id ) {
		$s = sh_request_status( $id );
		if ( in_array( $s, array( 'awaiting_org', 'org_returned' ), true ) ) {
			continue; // Not yet a sales request.
		}
		$by_status[ $s ] = ( $by_status[ $s ] ?? 0 ) + 1;
		$t = get_post_meta( $id, '_sh_type', true );
		$by_type[ $t ] = ( $by_type[ $t ] ?? 0 ) + 1;
		$attr = (array) get_post_meta( $id, '_sh_attribution', true );
		$src  = $attr['utm_source'] ?? ( ! empty( $attr['referrer'] ) ? 'ارجاع: ' . $attr['referrer'] : 'مستقیم/نامشخص' );
		$by_source[ $src ] = ( $by_source[ $src ] ?? 0 ) + 1;
		$cust = 'نامشخص';
		foreach ( (array) get_post_meta( $id, '_sh_answers', true ) as $a ) {
			if ( is_array( $a ) && 'business_type' === ( $a['key'] ?? '' ) ) {
				$cust = $a['value'];
			}
		}
		if ( 'نامشخص' === $cust && get_post_meta( $id, '_sh_org', true ) ) {
			$cust = 'حساب سازمانی';
		}
		$by_customer[ $cust ] = ( $by_customer[ $cust ] ?? 0 ) + 1;
		$first = (int) get_post_meta( $id, '_sh_first_response', true );
		if ( $first ) {
			$response[] = ( $first - get_post_time( 'U', true, $id ) ) / HOUR_IN_SECONDS;
		}
		if ( 'lost' === $s ) {
			$r = sh_lost_reasons()[ get_post_meta( $id, '_sh_lost_reason', true ) ] ?? 'نامشخص';
			$by_loss[ $r ] = ( $by_loss[ $r ] ?? 0 ) + 1;
		}
		if ( in_array( $s, array( 'won', 'lost' ), true ) ) {
			$closed++;
		}
		if ( 'won' === $s ) {
			$won++;
		}
		if ( sh_request_proposals( $id ) ) {
			$proposals++;
		}
		$f = get_post_meta( $id, '_sh_followup', true );
		if ( $f && ! in_array( $s, array( 'won', 'lost' ), true ) && strtotime( $f ) <= strtotime( 'today' ) ) {
			$followups[] = $id;
		}
	}
	$total = array_sum( $by_status );

	$table = function ( $title, $rows, $labels = array() ) use ( $total ) {
		echo '<div class="sh-report-card"><h2>' . esc_html( $title ) . '</h2>';
		if ( ! $rows ) {
			echo '<p class="sh-muted">داده‌ای وجود ندارد.</p></div>';
			return;
		}
		arsort( $rows );
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $k => $n ) {
			echo '<tr><th>' . esc_html( $labels[ $k ] ?? $k ) . '</th><td>' . esc_html( sh_fa_digits( $n ) ) . '</td><td>' . esc_html( $total ? sh_fa_digits( round( 100 * $n / $total ) ) . '٪' : '' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	};

	echo '<div class="wrap sh-admin"><h1>گزارش فروش</h1>';
	echo '<form method="get" class="sh-report-filter"><input type="hidden" name="page" value="solarhub"><label>بازه <select name="days">';
	foreach ( array( 30 => '۳۰ روز اخیر', 90 => '۹۰ روز اخیر', 365 => 'یک سال اخیر' ) as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $days, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></label> <label><input type="checkbox" name="demo" value="1" ' . checked( 1, $demo, false ) . '> شامل داده نمایشی</label> <button class="button">اعمال</button></form>';
	echo '<p class="description">این گزارش فقط درخواست‌های ثبت‌شده را می‌شمارد. کلیک روی دکمه تماس یا بازدید صفحه، تماس انجام‌شده یا فروش محسوب نمی‌شود.</p>';

	$avg = $response ? array_sum( $response ) / count( $response ) : null;
	echo '<div class="sh-kpis">';
	echo '<div class="sh-kpi"><span>درخواست‌ها</span><strong>' . esc_html( sh_fa_digits( $total ) ) . '</strong></div>';
	echo '<div class="sh-kpi"><span>درخواست دارای پیش‌فاکتور</span><strong>' . esc_html( sh_fa_digits( $proposals ) ) . '</strong></div>';
	echo '<div class="sh-kpi"><span>موفق / بسته‌شده</span><strong>' . esc_html( sh_fa_digits( $won ) . ' / ' . sh_fa_digits( $closed ) ) . '</strong></div>';
	echo '<div class="sh-kpi"><span>میانگین زمان اولین پاسخ</span><strong>' . ( null === $avg ? '—' : esc_html( sh_num( $avg, 1 ) . ' ساعت' ) ) . '</strong></div>';
	echo '</div>';

	if ( $followups ) {
		echo '<div class="notice notice-warning inline"><p><strong>پیگیری‌های سررسیدشده:</strong> ';
		foreach ( $followups as $id ) {
			echo '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_post_meta( $id, '_sh_ref', true ) ) . '</a> ';
		}
		echo '</p></div>';
	}

	echo '<div class="sh-report-grid">';
	$table( 'مرحله فروش', $by_status, wp_list_pluck( sh_request_statuses(), 'label' ) );
	$table( 'نوع درخواست', $by_type, sh_request_types() );
	$table( 'منبع ورود', $by_source );
	$table( 'نوع مشتری', $by_customer );
	$table( 'دلایل ناموفق بودن', $by_loss );
	echo '</div>';

	$restock = get_posts( array( 'post_type' => 'sh_restock', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_sh_status', 'value' => array( 'active', 'ready' ), 'compare' => 'IN' ) ) ) );
	$demand  = array();
	foreach ( $restock as $r ) {
		$p = (int) get_post_meta( $r, '_sh_product', true );
		$demand[ $p ] = $demand[ $p ] ?? array( 'n' => 0, 'qty' => 0 );
		$demand[ $p ]['n']++;
		$demand[ $p ]['qty'] += (int) get_post_meta( $r, '_sh_qty', true );
	}
	echo '<div class="sh-report-card"><h2>تقاضای اطلاع از موجودی (نشانه تقاضا، نه سفارش)</h2>';
	if ( $demand ) {
		echo '<table class="widefat striped"><thead><tr><th>محصول</th><th>مشترک فعال</th><th>تعداد اعلام‌شده</th></tr></thead><tbody>';
		foreach ( $demand as $p => $d ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></td><td>' . esc_html( sh_fa_digits( $d['n'] ) ) . '</td><td>' . esc_html( sh_fa_digits( $d['qty'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p class="sh-muted">موردی وجود ندارد.</p>';
	}
	echo '</div></div>';
}
