<?php
/**
 * Customer dashboard inside WooCommerce My Account: requests, proposals, tickets, saved lists,
 * internal approvals and organization members.
 */

defined( 'ABSPATH' ) || exit;

function sh_account_endpoints() {
	return array(
		'sh-requests'  => 'درخواست‌ها و پیش‌فاکتورها',
		'sh-tickets'   => 'تیکت‌های پشتیبانی',
		'sh-lists'     => 'فهرست‌های خرید',
		'sh-approvals' => 'تأییدهای داخلی',
		'sh-org'       => 'اعضای سازمان',
	);
}

add_filter( 'woocommerce_get_query_vars', function ( $vars ) {
	foreach ( array_keys( sh_account_endpoints() ) as $e ) {
		$vars[ $e ] = $e;
	}
	return $vars;
} );

add_action( 'init', function () {
	foreach ( array_keys( sh_account_endpoints() ) as $e ) {
		add_rewrite_endpoint( $e, EP_ROOT | EP_PAGES );
	}
}, 7 );

add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$uid  = get_current_user_id();
	$org  = sh_user_org( $uid );
	$out  = array( 'dashboard' => 'پیشخوان' );
	foreach ( sh_account_endpoints() as $k => $label ) {
		if ( 'sh-approvals' === $k && ! ( $org && sh_org_requires_approval( $org ) && 'admin' === sh_user_org_role( $uid ) ) ) {
			continue;
		}
		if ( 'sh-org' === $k && ! ( $org && 'admin' === sh_user_org_role( $uid ) ) ) {
			continue;
		}
		$out[ $k ] = $label;
	}
	$out['edit-address']    = 'نشانی‌ها';
	$out['edit-account']    = 'جزئیات حساب';
	$out['customer-logout'] = 'خروج';
	return $out;
}, 20 );

add_filter( 'woocommerce_endpoint_sh-requests_title', fn() => 'درخواست‌ها و پیش‌فاکتورها' );
add_filter( 'woocommerce_endpoint_sh-tickets_title', fn() => 'تیکت‌های پشتیبانی' );
add_filter( 'woocommerce_endpoint_sh-lists_title', fn() => 'فهرست‌های خرید' );
add_filter( 'woocommerce_endpoint_sh-approvals_title', fn() => 'تأییدهای داخلی' );
add_filter( 'woocommerce_endpoint_sh-org_title', fn() => 'اعضای سازمان' );

/** Requests visible to a user: own (individual) or their organization's. */
function sh_user_requests( $uid, $post_type = 'sh_request', $extra = array() ) {
	$org = sh_user_org( $uid );
	$mq  = $org ? array( array( 'key' => '_sh_org', 'value' => $org ) ) : array( array( 'key' => '_sh_user', 'value' => $uid ), array( 'key' => '_sh_org', 'value' => 0 ) );
	return get_posts( array_merge( array(
		'post_type'      => $post_type,
		'post_status'    => 'any',
		'posts_per_page' => 50,
		'meta_query'     => array_merge( array( 'relation' => 'AND' ), $mq, $extra ),
		'orderby'        => 'modified',
		'order'          => 'DESC',
	) ) );
}

function sh_request_last_update( $id ) {
	$h = (array) get_post_meta( $id, '_sh_history', true );
	$n = (array) get_post_meta( $id, '_sh_internal_notes', true );
	$t = 0;
	foreach ( $h as $e ) {
		$t = max( $t, (int) ( $e['time'] ?? 0 ) );
	}
	foreach ( $n as $e ) {
		if ( ! empty( $e['public'] ) ) {
			$t = max( $t, (int) $e['time'] );
		}
	}
	return $t ?: get_post_time( 'U', true, $id );
}

function sh_status_badge( $label, $tone ) {
	return '<span class="badge badge-' . esc_attr( 'neutral' === $tone ? 'neutral' : $tone ) . '">' . esc_html( $label ) . '</span>';
}

/* Dashboard: what needs attention, what happens next. */
add_action( 'woocommerce_account_dashboard', function () {
	$uid       = get_current_user_id();
	$requests  = sh_user_requests( $uid );
	$statuses  = sh_request_statuses();
	$attention = array();
	foreach ( $requests as $r ) {
		$s = sh_request_status( $r->ID );
		if ( in_array( $s, array( 'info_needed', 'proposal_sent', 'org_returned' ), true ) || ( 'awaiting_org' === $s && 'admin' === sh_user_org_role( $uid ) ) ) {
			$attention[] = $r;
		}
	}
	$org = sh_user_org( $uid );
	echo '<section class="account-section">';
	if ( $org ) {
		echo '<p class="muted">سازمان: <strong>' . esc_html( get_the_title( $org ) ) . '</strong> — نقش شما: ' . esc_html( sh_org_roles()[ sh_user_org_role( $uid ) ] ) . '</p>';
	}
	echo '<h2>نیازمند اقدام شما</h2>';
	if ( $attention ) {
		echo '<ul class="attention-list">';
		foreach ( $attention as $r ) {
			$s = $statuses[ sh_request_status( $r->ID ) ];
			echo '<li class="card card-pad"><div class="row-between"><strong>' . sh_ltr( get_post_meta( $r->ID, '_sh_ref', true ) ) . '</strong>' . sh_status_badge( $s['public'], $s['tone'] ) . '</div><p>' . esc_html( $s['next'] ) . '</p><a class="btn btn-secondary btn-sm" href="' . esc_url( wc_get_account_endpoint_url( 'sh-requests' ) . $r->ID . '/' ) . '">مشاهده و اقدام</a></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="muted">در حال حاضر موردی نیازمند اقدام شما نیست.</p>';
	}
	$open = array_filter( $requests, function ( $r ) {
		return ! in_array( sh_request_status( $r->ID ), array( 'won', 'lost', 'org_returned' ), true );
	} );
	echo '<h2>درخواست‌های باز</h2>';
	sh_account_requests_table( array_slice( $open, 0, 5 ) );
	echo '<p><a href="' . esc_url( sh_page_url( 'quote' ) ) . '" class="btn btn-primary">درخواست پیش‌فاکتور جدید</a> <a href="' . esc_url( wc_get_account_endpoint_url( 'sh-lists' ) ) . '" class="btn btn-secondary">فهرست‌های خرید</a></p>';
	echo '</section>';
}, 5 );

function sh_account_requests_table( $requests ) {
	if ( ! $requests ) {
		echo '<p class="muted">درخواستی ثبت نشده است.</p>';
		return;
	}
	$statuses = sh_request_statuses();
	echo '<div class="table-scroll" role="region" aria-label="فهرست درخواست‌ها" tabindex="0"><table class="data-table"><thead><tr><th>مرجع</th><th>نوع</th><th>وضعیت</th><th>آخرین به‌روزرسانی</th><th>اقدام بعدی</th><th></th></tr></thead><tbody>';
	foreach ( $requests as $r ) {
		$s = $statuses[ sh_request_status( $r->ID ) ];
		echo '<tr><td>' . sh_ltr( get_post_meta( $r->ID, '_sh_ref', true ) ) . '</td><td>' . esc_html( sh_request_types()[ get_post_meta( $r->ID, '_sh_type', true ) ] ?? '' ) . '</td><td>' . sh_status_badge( $s['public'], $s['tone'] ) . '</td><td>' . esc_html( sh_jdate( sh_request_last_update( $r->ID ) ) ) . '</td><td>' . esc_html( $s['next'] ) . '</td><td><a href="' . esc_url( wc_get_account_endpoint_url( 'sh-requests' ) . $r->ID . '/' ) . '">جزئیات</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'woocommerce_account_sh-requests_endpoint', function ( $value ) {
	$uid = get_current_user_id();
	$id  = absint( $value );
	if ( ! $id ) {
		sh_account_requests_table( sh_user_requests( $uid ) );
		return;
	}
	if ( 'sh_request' !== get_post_type( $id ) || ! sh_user_can_access_record( $uid, $id ) ) {
		echo '<div class="alert alert-error" role="alert">' . sh_icon( 'alert' ) . '<div>این درخواست پیدا نشد یا به آن دسترسی ندارید.</div></div>';
		return;
	}
	sh_render_request_detail_customer( $id, true );
} );

/**
 * Customer-facing request detail: summary, timeline, proposals, reorder. Shared with the tracking page.
 */
function sh_render_request_detail_customer( $id, $in_account = false, $access_key = '' ) {
	$statuses = sh_request_statuses();
	$status   = sh_request_status( $id );
	$s        = $statuses[ $status ];
	$uid      = get_current_user_id();
	$fin      = ! $in_account || sh_user_can_see_financial( $uid );
	$lines    = (array) get_post_meta( $id, '_sh_lines', true );

	echo '<div class="request-detail">';
	echo '<div class="row-between"><h2 class="h3">درخواست ' . sh_ltr( get_post_meta( $id, '_sh_ref', true ) ) . '</h2>' . sh_status_badge( $s['public'], $s['tone'] ) . '</div>';
	echo '<p class="muted">' . esc_html( sh_request_types()[ get_post_meta( $id, '_sh_type', true ) ] ?? '' ) . ' — ثبت‌شده در ' . esc_html( sh_jdate( get_post_time( 'U', true, $id ), true ) ) . '</p>';
	echo '<div class="alert alert-info" role="status">' . sh_icon( 'info' ) . '<div><strong>مرحله بعد:</strong> ' . esc_html( $s['next'] ) . '</div></div>';

	if ( $lines ) {
		echo '<h3 class="h4">اقلام</h3><div class="table-scroll" role="region" aria-label="اقلام درخواست" tabindex="0"><table class="data-table"><thead><tr><th>محصول</th><th>مدل</th><th>تعداد</th><th>جایگزین</th><th>یادداشت</th></tr></thead><tbody>';
		foreach ( $lines as $l ) {
			echo '<tr><td>' . esc_html( $l['name'] ) . '</td><td>' . ( $l['model'] ? sh_ltr( $l['model'] ) : '—' ) . '</td><td>' . esc_html( sh_fa_digits( $l['qty'] ) ) . '</td><td>' . esc_html( 'yes' === $l['subs'] ? 'قابل قبول' : 'فقط همین مدل' ) . '</td><td>' . esc_html( $l['note'] ?? '' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		$reorder = array();
		foreach ( $lines as $l ) {
			if ( ! empty( $l['product_id'] ) && 'publish' === get_post_status( $l['product_id'] ) ) {
				$reorder[] = array( 'id' => (int) $l['product_id'], 'qty' => (int) $l['qty'], 'note' => $l['note'] ?? '', 'subs' => $l['subs'] );
			}
		}
		if ( $reorder && $in_account && sh_user_can_submit_requests( $uid ) ) {
			echo '<p><button type="button" class="btn btn-secondary" data-sh-reorder="' . esc_attr( wp_json_encode( $reorder ) ) . '">' . sh_icon( 'refresh' ) . 'افزودن این اقلام به سبد استعلام</button> <span class="muted small">قیمت و موجودی دوباره بررسی می‌شود؛ قیمت‌های قبلی پیشنهاد جدید محسوب نمی‌شوند.</span></p>';
		}
	}

	$proposals = sh_request_proposals( $id );
	$visible   = array_filter( $proposals, function ( $p ) {
		return (bool) sh_proposal_latest( $p->ID );
	} );
	if ( $visible ) {
		echo '<h3 class="h4">پیش‌فاکتورها</h3><ul class="plain-list">';
		foreach ( $visible as $p ) {
			$v = sh_proposal_latest( $p->ID );
			echo '<li class="card card-pad"><div class="row-between"><strong>' . sh_ltr( get_post_meta( $p->ID, '_sh_ref', true ) ) . ' ' . esc_html( get_post_meta( $p->ID, '_sh_alt_label', true ) ) . '</strong><span>نسخه ' . esc_html( sh_fa_digits( $v['v'] ) ) . '</span></div>';
			if ( $fin ) {
				echo '<p>مبلغ کل: <strong>' . esc_html( sh_money( $v['totals']['total'], $v['currency'] ) ) . '</strong> — اعتبار تا ' . esc_html( sh_jdate_ymd( $v['valid_until'] ) ) . '</p>';
				echo '<a class="btn btn-primary btn-sm" href="' . esc_url( sh_proposal_url( $p->ID ) ) . '">مشاهده پیش‌فاکتور</a>';
			} else {
				echo '<p class="muted">جزئیات مالی برای نقش شما نمایش داده نمی‌شود.</p>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	if ( 'awaiting_org' === $status && $in_account && 'admin' === sh_user_org_role( $uid ) ) {
		sh_render_approval_form( $id );
	}

	echo '<h3 class="h4">تاریخچه</h3><ol class="timeline">';
	foreach ( sh_request_public_timeline( $id ) as $e ) {
		echo '<li><span class="timeline-title">' . esc_html( $e['title'] ) . '</span><span class="timeline-time">' . esc_html( sh_jdate( $e['time'], true ) ) . '</span>' . ( $e['text'] ? '<p>' . nl2br( esc_html( $e['text'] ) ) . '</p>' : '' ) . '</li>';
	}
	echo '</ol></div>';
}

function sh_render_approval_form( $id ) {
	echo '<form method="post" class="card card-pad approval-form"><h3 class="h4">تأیید داخلی</h3><p>این درخواست توسط کارشناس خرید سازمان شما آماده شده و پیش از ارسال به فروشنده به تأیید شما نیاز دارد. تأیید داخلی، پذیرش فروشنده یا سفارش قطعی نیست.</p>';
	wp_nonce_field( 'sh_approval_' . $id, 'sh_approval_nonce' );
	echo '<input type="hidden" name="sh_approval_request" value="' . esc_attr( $id ) . '">';
	echo '<div class="field"><label for="sh_approval_comment">توضیح (اختیاری برای تأیید، الزامی برای اصلاح)</label><textarea id="sh_approval_comment" name="sh_approval_comment" rows="3"></textarea></div>';
	echo '<div class="btn-row"><button class="btn btn-primary" name="sh_approval_decision" value="approve">تأیید و ارسال به فروشنده</button><button class="btn btn-secondary" name="sh_approval_decision" value="changes">درخواست اصلاح</button></div></form>';
}

add_action( 'template_redirect', function () {
	if ( empty( $_POST['sh_approval_request'] ) || ! is_user_logged_in() ) {
		return;
	}
	$id = absint( $_POST['sh_approval_request'] );
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_approval_nonce'] ?? '' ) ), 'sh_approval_' . $id ) ) {
		return;
	}
	$decision = 'approve' === ( $_POST['sh_approval_decision'] ?? '' ) ? 'approve' : 'changes';
	$comment  = sanitize_textarea_field( wp_unslash( $_POST['sh_approval_comment'] ?? '' ) );
	if ( 'changes' === $decision && '' === $comment ) {
		wc_add_notice( 'برای درخواست اصلاح، توضیح بنویسید.', 'error' );
		return;
	}
	$res = sh_org_decide( $id, get_current_user_id(), $decision, $comment );
	wc_add_notice( is_wp_error( $res ) ? $res->get_error_message() : ( 'approve' === $decision ? 'درخواست تأیید و برای فروشنده ارسال شد.' : 'درخواست برای اصلاح به کارشناس خرید بازگشت.' ), is_wp_error( $res ) ? 'error' : 'success' );
	wp_safe_redirect( wc_get_account_endpoint_url( 'sh-approvals' ) );
	exit;
} );

add_action( 'woocommerce_account_sh-approvals_endpoint', function () {
	$uid = get_current_user_id();
	if ( 'admin' !== sh_user_org_role( $uid ) || ! sh_user_org( $uid ) ) {
		echo '<p class="muted">این بخش فقط برای مدیر سازمان است.</p>';
		return;
	}
	$pending = sh_user_requests( $uid, 'sh_request', array( array( 'key' => '_sh_status', 'value' => 'awaiting_org' ) ) );
	if ( ! $pending ) {
		echo '<p class="muted">درخواستی در انتظار تأیید شما نیست.</p>';
		return;
	}
	foreach ( $pending as $r ) {
		echo '<div class="card card-pad stack">';
		sh_render_request_detail_customer( $r->ID, true );
		echo '</div>';
	}
} );

add_action( 'woocommerce_account_sh-tickets_endpoint', function () {
	$tickets = sh_user_requests( get_current_user_id(), 'sh_ticket' );
	echo '<p><a class="btn btn-primary" href="' . esc_url( sh_page_url( 'support' ) . '#ticket' ) . '">ثبت تیکت جدید</a></p>';
	if ( ! $tickets ) {
		echo '<p class="muted">تیکتی ثبت نشده است.</p>';
		return;
	}
	$st = sh_ticket_statuses();
	echo '<div class="table-scroll" role="region" aria-label="تیکت‌ها" tabindex="0"><table class="data-table"><thead><tr><th>مرجع</th><th>مدل</th><th>وضعیت</th><th>نتیجه بررسی</th><th>آخرین پیام</th></tr></thead><tbody>';
	foreach ( $tickets as $t ) {
		$s    = $st[ get_post_meta( $t->ID, '_sh_status', true ) ] ?? $st['received'];
		$tl   = sh_ticket_public_timeline( $t->ID );
		$dec  = get_post_meta( $t->ID, '_sh_decision', true );
		echo '<tr><td>' . sh_ltr( get_post_meta( $t->ID, '_sh_ref', true ) ) . '</td><td>' . sh_ltr( get_post_meta( $t->ID, '_sh_model', true ) ) . '</td><td>' . sh_status_badge( $s['label'], $s['tone'] ) . '</td><td>' . esc_html( $dec ? sh_ticket_decisions()[ $dec ] . ( get_post_meta( $t->ID, '_sh_decision_reason', true ) ? ' — ' . get_post_meta( $t->ID, '_sh_decision_reason', true ) : '' ) : 'در انتظار بررسی' ) . '</td><td>' . esc_html( $tl ? sh_jdate( $tl[0]['time'] ) : '' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
} );

add_action( 'woocommerce_account_sh-lists_endpoint', function () {
	$uid   = get_current_user_id();
	$lists = get_user_meta( $uid, 'sh_lists', true );
	$lists = is_array( $lists ) ? array_reverse( $lists ) : array();
	echo '<p class="muted">فهرست‌های پرتکرار خرید را از صفحه سبد استعلام ذخیره کنید و هر بار با یک کلیک به سبد بازگردانید. قیمت و موجودی هر بار از نو بررسی می‌شود.</p>';
	if ( ! $lists ) {
		echo '<p class="muted">فهرستی ذخیره نشده است.</p>';
		return;
	}
	foreach ( $lists as $list ) {
		echo '<div class="card card-pad stack"><div class="row-between"><h3 class="h4">' . esc_html( $list['name'] ) . '</h3><span class="muted small">' . esc_html( sh_jdate( $list['time'] ) ) . '</span></div><ul>';
		$reorder = array();
		foreach ( $list['lines'] as $l ) {
			$p = wc_get_product( $l['id'] );
			if ( ! $p || 'publish' !== $p->get_status() ) {
				echo '<li class="muted">محصول حذف‌شده یا بایگانی‌شده — برای جایگزین از کارشناس بپرسید.</li>';
				continue;
			}
			$supply = sh_product_supply( $p->get_id() );
			echo '<li>' . esc_html( $p->get_name() ) . ' — ' . sh_ltr( sh_product_model( $p->get_id() ) ) . ' × ' . esc_html( sh_fa_digits( $l['qty'] ) ) . ' ' . sh_supply_badge( $supply, false ) . '</li>';
			$reorder[] = array( 'id' => $p->get_id(), 'qty' => (int) $l['qty'], 'note' => '', 'subs' => '' );
		}
		echo '</ul><div class="btn-row">';
		if ( $reorder ) {
			echo '<button type="button" class="btn btn-secondary btn-sm" data-sh-reorder="' . esc_attr( wp_json_encode( $reorder ) ) . '">افزودن به سبد استعلام</button>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'sh_list_delete', 'sh_list_nonce' );
		echo '<button class="btn btn-ghost btn-sm" name="sh_list_delete" value="' . esc_attr( $list['id'] ) . '">حذف فهرست</button></form></div></div>';
	}
} );

add_action( 'template_redirect', function () {
	if ( empty( $_POST['sh_list_delete'] ) || ! is_user_logged_in() || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_list_nonce'] ?? '' ) ), 'sh_list_delete' ) ) {
		return;
	}
	$uid   = get_current_user_id();
	$del   = sanitize_text_field( wp_unslash( $_POST['sh_list_delete'] ) );
	$lists = (array) get_user_meta( $uid, 'sh_lists', true );
	update_user_meta( $uid, 'sh_lists', array_values( array_filter( $lists, function ( $l ) use ( $del ) {
		return is_array( $l ) && $l['id'] !== $del;
	} ) ) );
	wc_add_notice( 'فهرست حذف شد.', 'success' );
	wp_safe_redirect( wc_get_account_endpoint_url( 'sh-lists' ) );
	exit;
} );

/* Organization members (org admin): invite, role change, deactivate. */
add_action( 'woocommerce_account_sh-org_endpoint', function () {
	$uid = get_current_user_id();
	$org = sh_user_org( $uid );
	if ( ! $org || 'admin' !== sh_user_org_role( $uid ) ) {
		echo '<p class="muted">این بخش فقط برای مدیر سازمان است.</p>';
		return;
	}
	$roles = sh_org_roles();
	echo '<h2 class="h4">' . esc_html( get_the_title( $org ) ) . '</h2>';
	echo '<ul class="member-list plain-list">';
	foreach ( sh_org_members( $org ) as $m ) {
		$active = '0' !== (string) get_user_meta( $m->ID, 'sh_org_active', true );
		echo '<li class="card card-pad member"><div><strong>' . esc_html( $m->display_name ) . '</strong> ' . sh_ltr( $m->user_email ) . '<br><span class="muted small">' . ( $active ? 'فعال' : 'غیرفعال' ) . '</span></div>';
		if ( $m->ID === $uid ) {
			echo '<div>' . esc_html( $roles[ sh_user_org_role( $m->ID ) ] ) . ' (شما)</div></li>';
			continue;
		}
		echo '<form method="post" class="inline-form">';
		wp_nonce_field( 'sh_org_member', 'sh_org_nonce' );
		echo '<input type="hidden" name="sh_member" value="' . esc_attr( $m->ID ) . '"><label for="role-' . esc_attr( $m->ID ) . '">نقش</label><select id="role-' . esc_attr( $m->ID ) . '" name="sh_member_role">';
		foreach ( $roles as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( sh_user_org_role( $m->ID ), $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select><button class="btn btn-ghost btn-sm" name="sh_member_action" value="role">ذخیره نقش</button><button class="btn btn-ghost btn-sm" name="sh_member_action" value="' . ( $active ? 'deactivate' : 'activate' ) . '">' . ( $active ? 'غیرفعال کردن' : 'فعال کردن' ) . '</button></form></li>';
	}
	echo '</ul>';
	echo '<form method="post" class="card card-pad stack"><h3 class="h4">دعوت عضو جدید</h3>';
	wp_nonce_field( 'sh_org_member', 'sh_org_nonce' );
	echo '<div class="form-grid"><div class="field"><label for="inv_name">نام</label><input id="inv_name" name="sh_inv_name" required></div><div class="field"><label for="inv_email">ایمیل</label><input id="inv_email" type="email" dir="ltr" name="sh_inv_email" required></div><div class="field"><label for="inv_role">نقش</label><select id="inv_role" name="sh_inv_role">';
	foreach ( $roles as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( 'viewer', $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></div></div><p class="muted small">برای عضو جدید حساب ساخته می‌شود و پیوند تعیین رمز از طریق ایمیل وردپرس ارسال می‌شود. تحویل ایمیل به پیکربندی سرویس ایمیل سایت بستگی دارد' . ( sh_is_demo() ? '؛ در نسخه نمایشی ایمیلی ارسال نمی‌شود.' : '.' ) . '</p><button class="btn btn-primary" name="sh_member_action" value="invite">ایجاد عضو</button></form>';
} );

add_action( 'template_redirect', function () {
	if ( empty( $_POST['sh_member_action'] ) || ! is_user_logged_in() || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_org_nonce'] ?? '' ) ), 'sh_org_member' ) ) {
		return;
	}
	$uid = get_current_user_id();
	$org = sh_user_org( $uid );
	if ( ! $org || 'admin' !== sh_user_org_role( $uid ) ) {
		return;
	}
	$action = sanitize_key( $_POST['sh_member_action'] );
	if ( 'invite' === $action ) {
		$email = sanitize_email( wp_unslash( $_POST['sh_inv_email'] ?? '' ) );
		$name  = sanitize_text_field( wp_unslash( $_POST['sh_inv_name'] ?? '' ) );
		$role  = sanitize_key( $_POST['sh_inv_role'] ?? 'viewer' );
		if ( ! is_email( $email ) || email_exists( $email ) ) {
			wc_add_notice( 'ایمیل نامعتبر است یا قبلاً حساب دارد. برای افزودن حساب موجود با پشتیبانی هماهنگ کنید.', 'error' );
		} else {
			$new = wp_insert_user( array( 'user_login' => 'org' . $org . '_' . wp_generate_password( 6, false, false ), 'user_email' => $email, 'display_name' => $name, 'first_name' => $name, 'user_pass' => wp_generate_password( 24 ), 'role' => 'customer' ) );
			if ( is_wp_error( $new ) ) {
				wc_add_notice( 'ایجاد عضو ممکن نشد.', 'error' );
			} else {
				update_user_meta( $new, 'sh_org', $org );
				update_user_meta( $new, 'sh_org_role', isset( sh_org_roles()[ $role ] ) ? $role : 'viewer' );
				update_user_meta( $new, 'sh_org_active', '1' );
				if ( ! sh_is_demo() ) {
					wp_new_user_notification( $new, null, 'user' );
				}
				wc_add_notice( 'عضو جدید ایجاد شد.' . ( sh_is_demo() ? ' (نسخه نمایشی: ایمیل دعوت ارسال نشد.)' : ' ایمیل تعیین رمز به سرویس ایمیل تحویل داده شد.' ), 'success' );
			}
		}
	} else {
		$member = absint( $_POST['sh_member'] ?? 0 );
		if ( $member && $member !== $uid && (int) get_user_meta( $member, 'sh_org', true ) === $org ) {
			if ( 'role' === $action ) {
				$role = sanitize_key( $_POST['sh_member_role'] ?? '' );
				if ( isset( sh_org_roles()[ $role ] ) ) {
					update_user_meta( $member, 'sh_org_role', $role );
				}
			} elseif ( in_array( $action, array( 'deactivate', 'activate' ), true ) ) {
				update_user_meta( $member, 'sh_org_active', 'activate' === $action ? '1' : '0' );
			}
			sh_push_meta( $org, '_sh_member_log', array( 'time' => time(), 'user' => $uid, 'member' => $member, 'action' => $action ) );
			wc_add_notice( 'تغییرات عضو ذخیره شد.', 'success' );
		}
	}
	wp_safe_redirect( wc_get_account_endpoint_url( 'sh-org' ) );
	exit;
} );

add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	unset( $items['orders'], $items['downloads'], $items['payment-methods'] );
	return $items;
}, 30 );
