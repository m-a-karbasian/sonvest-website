<?php
/**
 * Organizational accounts: members, roles, isolation, internal purchase approval.
 */

defined( 'ABSPATH' ) || exit;

function sh_org_roles() {
	return array(
		'admin'     => 'مدیر سازمان',
		'purchaser' => 'کارشناس خرید',
		'technical' => 'بازبین فنی',
		'viewer'    => 'مشاهده‌گر',
	);
}

/** Active organization of a user (0 when none or deactivated). */
function sh_user_org( $user_id ) {
	$org = (int) get_user_meta( $user_id, 'sh_org', true );
	if ( ! $org || 'sh_org' !== get_post_type( $org ) || '0' === (string) get_user_meta( $user_id, 'sh_org_active', true ) ) {
		return 0;
	}
	return $org;
}

function sh_user_org_role( $user_id ) {
	$r = get_user_meta( $user_id, 'sh_org_role', true );
	return isset( sh_org_roles()[ $r ] ) ? $r : 'viewer';
}

/** Financial details (prices, totals) are visible only to org admins and purchasers. */
function sh_user_can_see_financial( $user_id ) {
	if ( user_can( $user_id, 'sh_manage' ) ) {
		return true;
	}
	if ( ! sh_user_org( $user_id ) ) {
		return true; // Individual customer: their own requests.
	}
	return in_array( sh_user_org_role( $user_id ), array( 'admin', 'purchaser' ), true );
}

function sh_user_can_submit_requests( $user_id ) {
	return ! sh_user_org( $user_id ) || in_array( sh_user_org_role( $user_id ), array( 'admin', 'purchaser' ), true );
}

function sh_org_requires_approval( $org_id ) {
	return $org_id && sh_opt( 'approvals_enabled' ) && get_post_meta( $org_id, '_sh_approval_required', true );
}

function sh_org_members( $org_id ) {
	return get_users( array( 'meta_key' => 'sh_org', 'meta_value' => $org_id ) );
}

function sh_org_fields() {
	return array(
		'_sh_legal_name'     => array( 'label' => 'نام حقوقی', 'type' => 'text' ),
		'_sh_national_id'    => array( 'label' => 'شناسه ملی', 'type' => 'text' ),
		'_sh_economic_code'  => array( 'label' => 'کد اقتصادی', 'type' => 'text' ),
		'_sh_reg_no'         => array( 'label' => 'شماره ثبت', 'type' => 'text' ),
		'_sh_billing'        => array( 'label' => 'نشانی صورتحساب', 'type' => 'textarea' ),
		'_sh_delivery'       => array( 'label' => 'نشانی‌های تحویل (هر خط یک نشانی)', 'type' => 'textarea' ),
	);
}

add_action( 'add_meta_boxes_sh_org', function () {
	add_meta_box( 'sh_org_box', 'اطلاعات سازمان', function ( $post ) {
		wp_nonce_field( 'sh_org_save', 'sh_org_nonce' );
		echo '<div class="sh-box"><div class="sh-grid">';
		foreach ( sh_org_fields() as $k => $f ) {
			sh_admin_field( $k, $f['label'], get_post_meta( $post->ID, $k, true ), $f['type'] );
		}
		echo '</div><p class="sh-field"><label><input type="checkbox" name="_sh_approval_required" value="1" ' . checked( 1, (int) get_post_meta( $post->ID, '_sh_approval_required', true ), false ) . '> درخواست‌های کارشناس خرید پیش از ارسال به فروش، به تأیید مدیر سازمان نیاز دارد</label></p>';
		echo '<p class="sh-field"><label><input type="checkbox" name="_sh_demo" value="1" ' . checked( 1, (int) get_post_meta( $post->ID, '_sh_demo', true ), false ) . '> داده نمایشی</label></p>';
		$members = sh_org_members( $post->ID );
		echo '<h3>اعضا</h3>';
		if ( $members ) {
			echo '<ul>';
			foreach ( $members as $m ) {
				echo '<li><a href="' . esc_url( get_edit_user_link( $m->ID ) ) . '">' . esc_html( $m->display_name ) . '</a> — ' . esc_html( sh_org_roles()[ sh_user_org_role( $m->ID ) ] ) . ( '0' === (string) get_user_meta( $m->ID, 'sh_org_active', true ) ? ' (غیرفعال)' : '' ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="sh-muted">عضوی ندارد. از صفحه ویرایش کاربر، سازمان و نقش را تعیین کنید.</p>';
		}
		echo '</div>';
	}, 'sh_org', 'normal', 'high' );
} );

add_action( 'save_post_sh_org', function ( $post_id ) {
	if ( ! isset( $_POST['sh_org_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_org_nonce'] ) ), 'sh_org_save' ) || ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	foreach ( sh_org_fields() as $k => $f ) {
		$raw = wp_unslash( $_POST[ $k ] ?? '' );
		update_post_meta( $post_id, $k, 'textarea' === $f['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw ) );
	}
	update_post_meta( $post_id, '_sh_approval_required', empty( $_POST['_sh_approval_required'] ) ? 0 : 1 );
	update_post_meta( $post_id, '_sh_demo', empty( $_POST['_sh_demo'] ) ? 0 : 1 );
} );

/* User profile: organization membership (staff only). */
function sh_render_user_org_fields( $user ) {
	if ( ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	$orgs = get_posts( array( 'post_type' => 'sh_org', 'post_status' => 'any', 'posts_per_page' => -1 ) );
	$cur  = (int) get_user_meta( $user->ID, 'sh_org', true );
	$role = get_user_meta( $user->ID, 'sh_org_role', true );
	echo '<h2>سازمان مشتری (سانوست)</h2><table class="form-table"><tr><th><label for="sh_org">سازمان</label></th><td><select name="sh_org" id="sh_org"><option value="0">— بدون سازمان —</option>';
	foreach ( $orgs as $o ) {
		echo '<option value="' . esc_attr( $o->ID ) . '" ' . selected( $cur, $o->ID, false ) . '>' . esc_html( $o->post_title ) . '</option>';
	}
	echo '</select></td></tr><tr><th><label for="sh_org_role">نقش</label></th><td><select name="sh_org_role" id="sh_org_role">';
	foreach ( sh_org_roles() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $role, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></td></tr><tr><th>وضعیت عضویت</th><td><label><input type="checkbox" name="sh_org_active" value="1" ' . checked( '0' !== (string) get_user_meta( $user->ID, 'sh_org_active', true ), true, false ) . '> فعال</label></td></tr></table>';
	wp_nonce_field( 'sh_user_org', 'sh_user_org_nonce' );
}
add_action( 'show_user_profile', 'sh_render_user_org_fields' );
add_action( 'edit_user_profile', 'sh_render_user_org_fields' );

function sh_save_user_org_fields( $user_id ) {
	if ( ! current_user_can( 'sh_manage' ) || ! isset( $_POST['sh_user_org_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_user_org_nonce'] ) ), 'sh_user_org' ) ) {
		return;
	}
	update_user_meta( $user_id, 'sh_org', absint( $_POST['sh_org'] ?? 0 ) );
	$role = sanitize_key( $_POST['sh_org_role'] ?? '' );
	update_user_meta( $user_id, 'sh_org_role', isset( sh_org_roles()[ $role ] ) ? $role : 'viewer' );
	update_user_meta( $user_id, 'sh_org_active', empty( $_POST['sh_org_active'] ) ? '0' : '1' );
}
add_action( 'personal_options_update', 'sh_save_user_org_fields' );
add_action( 'edit_user_profile_update', 'sh_save_user_org_fields' );

/**
 * Internal approval decision by an organization admin. Separate from seller status.
 */
function sh_org_decide( $request_id, $user_id, $decision, $comment ) {
	$org = (int) get_post_meta( $request_id, '_sh_org', true );
	if ( ! $org || sh_user_org( $user_id ) !== $org || 'admin' !== sh_user_org_role( $user_id ) ) {
		return new WP_Error( 'sh_forbidden', 'فقط مدیر همین سازمان می‌تواند تصمیم بگیرد.' );
	}
	if ( 'awaiting_org' !== sh_request_status( $request_id ) ) {
		return new WP_Error( 'sh_state', 'این درخواست در انتظار تأیید داخلی نیست.' );
	}
	sh_push_meta( $request_id, '_sh_approval_log', array(
		'time'    => time(),
		'user'    => $user_id,
		'action'  => 'approve' === $decision ? 'تأیید' : 'درخواست اصلاح',
		'comment' => $comment,
	) );
	if ( 'approve' === $decision ) {
		update_post_meta( $request_id, '_sh_internal_approval', 'approved' );
		sh_request_set_status( $request_id, 'new', array( 'force' => true, 'user' => $user_id, 'note' => 'تأیید داخلی سازمان مشتری' ) );
		do_action( 'sh_request_created', $request_id, array() );
	} else {
		update_post_meta( $request_id, '_sh_internal_approval', 'changes' );
		sh_request_set_status( $request_id, 'org_returned', array( 'force' => true, 'user' => $user_id, 'note' => 'درخواست اصلاح داخلی: ' . $comment ) );
	}
	return true;
}
