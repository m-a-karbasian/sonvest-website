<?php
/**
 * Requests (quote, assessment, estimate, wholesale, contact, similar project): data model,
 * sales pipeline, admin workspace.
 */

defined( 'ABSPATH' ) || exit;

/** Capability mapping shared by all private SolarHub record types. */
function sh_cpt_caps() {
	return array(
		'edit_post'              => 'sh_manage',
		'read_post'              => 'sh_manage',
		'delete_post'            => 'sh_manage',
		'edit_posts'             => 'sh_manage',
		'edit_others_posts'      => 'sh_manage',
		'delete_posts'           => 'sh_manage',
		'delete_others_posts'    => 'sh_manage',
		'publish_posts'          => 'sh_manage',
		'read_private_posts'     => 'sh_manage',
		'edit_private_posts'     => 'sh_manage',
		'delete_private_posts'   => 'sh_manage',
		'edit_published_posts'   => 'sh_manage',
		'delete_published_posts' => 'sh_manage',
		'create_posts'           => 'sh_manage',
	);
}

function sh_register_post_types() {
	$base = array(
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'solarhub',
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'show_in_rest'        => false,
		'map_meta_cap'        => false,
		'capabilities'        => sh_cpt_caps(),
		'supports'            => array( 'title' ),
		'rewrite'             => false,
	);
	register_post_type( 'sh_request', array_merge( $base, array(
		'labels'       => array( 'name' => 'درخواست‌ها', 'singular_name' => 'درخواست', 'menu_name' => 'درخواست‌ها', 'all_items' => 'درخواست‌ها', 'edit_item' => 'جزئیات درخواست', 'search_items' => 'جستجوی درخواست', 'not_found' => 'درخواستی یافت نشد.' ),
		'capabilities' => array_merge( sh_cpt_caps(), array( 'create_posts' => 'do_not_allow' ) ),
	) ) );
	register_post_type( 'sh_proposal', array_merge( $base, array(
		'labels' => array( 'name' => 'پیش‌فاکتورها', 'singular_name' => 'پیش‌فاکتور', 'add_new' => 'پیش‌فاکتور جدید', 'add_new_item' => 'پیش‌فاکتور جدید', 'edit_item' => 'ویرایش پیش‌فاکتور', 'all_items' => 'پیش‌فاکتورها', 'not_found' => 'پیش‌فاکتوری یافت نشد.' ),
	) ) );
	register_post_type( 'sh_ticket', array_merge( $base, array(
		'labels'       => array( 'name' => 'تیکت‌های پشتیبانی', 'singular_name' => 'تیکت', 'edit_item' => 'جزئیات تیکت', 'all_items' => 'تیکت‌ها', 'not_found' => 'تیکتی یافت نشد.' ),
		'capabilities' => array_merge( sh_cpt_caps(), array( 'create_posts' => 'do_not_allow' ) ),
	) ) );
	register_post_type( 'sh_restock', array_merge( $base, array(
		'labels'       => array( 'name' => 'اطلاع از موجودی', 'singular_name' => 'درخواست اطلاع از موجودی', 'edit_item' => 'جزئیات اشتراک', 'all_items' => 'اطلاع از موجودی', 'not_found' => 'موردی یافت نشد.' ),
		'capabilities' => array_merge( sh_cpt_caps(), array( 'create_posts' => 'do_not_allow' ) ),
	) ) );
	register_post_type( 'sh_org', array_merge( $base, array(
		'labels' => array( 'name' => 'سازمان‌های مشتری', 'singular_name' => 'سازمان', 'add_new' => 'سازمان جدید', 'add_new_item' => 'سازمان جدید', 'edit_item' => 'ویرایش سازمان', 'all_items' => 'سازمان‌ها', 'not_found' => 'سازمانی یافت نشد.' ),
	) ) );
}
add_action( 'init', 'sh_register_post_types', 6 );

/* ---------------------------------------------------------------------------
 * Types and pipeline
 * ------------------------------------------------------------------------- */

function sh_request_types() {
	return array(
		'quote'      => 'استعلام تجهیزات',
		'assessment' => 'بررسی نیاز کسب‌وکار',
		'estimate'   => 'بررسی برآورد اولیه',
		'wholesale'  => 'خرید عمده',
		'similar'    => 'درخواست پروژه مشابه',
		'contact'    => 'پیام تماس',
	);
}

/**
 * Sales states. 'public' is the customer-facing label; 'next' explains what happens next.
 */
function sh_request_statuses() {
	return array(
		'awaiting_org' => array( 'label' => 'در انتظار تأیید داخلی مشتری', 'public' => 'در انتظار تأیید داخلی سازمان شما', 'tone' => 'neutral', 'next' => 'پس از تأیید مدیر خرید سازمان شما، درخواست برای کارشناس فروش ارسال می‌شود.' ),
		'org_returned' => array( 'label' => 'بازگشت برای اصلاح داخلی مشتری', 'public' => 'برای اصلاح به کارشناس خرید بازگشت', 'tone' => 'neutral', 'next' => 'مدیر سازمان شما درخواست اصلاح داده است. می‌توانید اقلام را به سبد بازگردانید و درخواست اصلاح‌شده ثبت کنید.' ),
		'new'          => array( 'label' => 'جدید', 'public' => 'دریافت شد', 'tone' => 'info', 'next' => 'کارشناس فروش درخواست را بررسی می‌کند و در صورت نیاز با شما تماس می‌گیرد.' ),
		'review'       => array( 'label' => 'در حال بررسی', 'public' => 'در حال بررسی', 'tone' => 'info', 'next' => 'موجودی، زمان تأمین و گزینه‌های مناسب در حال بررسی است.' ),
		'info_needed'  => array( 'label' => 'نیازمند اطلاعات تکمیلی', 'public' => 'نیازمند اطلاعات تکمیلی از شما', 'tone' => 'warning', 'next' => 'برای ادامه بررسی به اطلاعات بیشتری نیاز است؛ پیام کارشناس را ببینید.' ),
		'proposal_sent' => array( 'label' => 'پیش‌فاکتور ارسال شد', 'public' => 'پیش‌فاکتور آماده است', 'tone' => 'success', 'next' => 'پیش‌فاکتور را مطالعه کنید؛ می‌توانید سؤال بپرسید، اصلاح بخواهید یا تمایل به ادامه را اعلام کنید.' ),
		'negotiation'  => array( 'label' => 'در حال مذاکره', 'public' => 'در حال هماهنگی نهایی', 'tone' => 'info', 'next' => 'جزئیات نهایی با شما هماهنگ می‌شود.' ),
		'won'          => array( 'label' => 'موفق (تبدیل به سفارش)', 'public' => 'توافق نهایی شد', 'tone' => 'success', 'next' => 'مراحل سفارش و تحویل جداگانه با شما هماهنگ می‌شود.' ),
		'lost'         => array( 'label' => 'ناموفق', 'public' => 'بسته شد', 'tone' => 'neutral', 'next' => 'این درخواست بسته شده است. برای نیاز جدید می‌توانید درخواست تازه ثبت کنید.' ),
	);
}

/** Allowed transitions; requests need not pass through every state. */
function sh_request_transitions() {
	return array(
		'awaiting_org'  => array(),
		'org_returned'  => array(),
		'new'          => array( 'review', 'info_needed', 'proposal_sent', 'lost' ),
		'review'        => array( 'info_needed', 'proposal_sent', 'won', 'lost' ),
		'info_needed'   => array( 'review', 'proposal_sent', 'lost' ),
		'proposal_sent' => array( 'negotiation', 'info_needed', 'won', 'lost' ),
		'negotiation'   => array( 'proposal_sent', 'won', 'lost' ),
		'won'           => array( 'negotiation' ),
		'lost'          => array( 'review' ),
	);
}

function sh_lost_reasons() {
	return array(
		'price'        => 'قیمت',
		'availability' => 'عدم موجودی/زمان تأمین',
		'competitor'   => 'خرید از رقیب',
		'no_response'  => 'عدم پاسخ مشتری',
		'postponed'    => 'تعویق پروژه',
		'not_fit'      => 'خارج از دامنه خدمات',
		'other'        => 'سایر',
	);
}

function sh_request_status( $id ) {
	$s = get_post_meta( $id, '_sh_status', true );
	return isset( sh_request_statuses()[ $s ] ) ? $s : 'new';
}

/**
 * Change status with history. Returns true or WP_Error.
 */
function sh_request_set_status( $id, $to, $args = array() ) {
	$from = sh_request_status( $id );
	if ( $from === $to ) {
		return true;
	}
	$allowed = sh_request_transitions()[ $from ] ?? array();
	if ( empty( $args['force'] ) && ! in_array( $to, $allowed, true ) ) {
		return new WP_Error( 'sh_transition', 'این تغییر وضعیت مجاز نیست.' );
	}
	if ( 'lost' === $to && empty( $args['reason'] ) ) {
		return new WP_Error( 'sh_transition', 'برای وضعیت «ناموفق» انتخاب دلیل الزامی است.' );
	}
	update_post_meta( $id, '_sh_status', $to );
	if ( 'lost' === $to ) {
		update_post_meta( $id, '_sh_lost_reason', $args['reason'] );
		update_post_meta( $id, '_sh_lost_detail', $args['detail'] ?? '' );
	}
	if ( 'new' === $from && ! get_post_meta( $id, '_sh_first_response', true ) && 'awaiting_org' !== $to ) {
		update_post_meta( $id, '_sh_first_response', time() );
	}
	sh_push_meta( $id, '_sh_history', array(
		'time'   => time(),
		'user'   => $args['user'] ?? get_current_user_id(),
		'from'   => $from,
		'to'     => $to,
		'note'   => $args['note'] ?? '',
		'public' => true,
	) );
	do_action( 'sh_request_status_changed', $id, $from, $to );
	return true;
}

/**
 * Create a request. $data keys: type, contact[], lines[], answers[], estimate[], notes, needed_date,
 * files[], attribution[], project_ref, idem, user, org, status. Returns [id, ref, key].
 */
function sh_create_request( $data ) {
	$types = sh_request_types();
	$type  = isset( $types[ $data['type'] ?? '' ] ) ? $data['type'] : 'quote';
	$id    = wp_insert_post( array(
		'post_type'   => 'sh_request',
		'post_status' => 'private',
		'post_title'  => 'درخواست در حال ثبت',
	), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$ref = sh_build_ref( 'SR', $id );
	$key = sh_new_secret();
	$contact = $data['contact'] ?? array();
	wp_update_post( array(
		'ID'         => $id,
		'post_title' => $ref . ' — ' . ( $contact['company'] ?? '' ? $contact['company'] . ' / ' : '' ) . ( $contact['name'] ?? '' ),
	) );
	$status = $data['status'] ?? 'new';
	$meta = array(
		'_sh_ref'         => $ref,
		'_sh_key_hash'    => sh_hash_key( $key ),
		'_sh_type'        => $type,
		'_sh_status'      => $status,
		'_sh_contact'     => $contact,
		'_sh_lines'       => $data['lines'] ?? array(),
		'_sh_answers'     => $data['answers'] ?? array(),
		'_sh_estimate'    => $data['estimate'] ?? array(),
		'_sh_notes'       => $data['notes'] ?? '',
		'_sh_needed_date' => $data['needed_date'] ?? '',
		'_sh_files'       => $data['files'] ?? array(),
		'_sh_attribution' => $data['attribution'] ?? array(),
		'_sh_project_ref' => $data['project_ref'] ?? 0,
		'_sh_idem'        => $data['idem'] ?? '',
		'_sh_user'        => $data['user'] ?? 0,
		'_sh_org'         => $data['org'] ?? 0,
		'_sh_owner'       => 0,
		'_sh_history'     => array( array( 'time' => time(), 'user' => $data['user'] ?? 0, 'from' => '', 'to' => $status, 'note' => 'ثبت درخواست', 'public' => true ) ),
		'_sh_internal_notes' => array(),
		'_sh_demo'        => empty( $data['demo'] ) ? 0 : 1,
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	do_action( 'sh_request_created', $id, $data );
	return array( 'id' => $id, 'ref' => $ref, 'key' => $key );
}

/** Notify sales team about a new request (no customer data beyond the reference and type). */
add_action( 'sh_request_created', function ( $id ) {
	$to = sh_opt( 'notify_email' );
	if ( ! $to || sh_is_demo() || 'awaiting_org' === sh_request_status( $id ) ) {
		return;
	}
	$type = sh_request_types()[ get_post_meta( $id, '_sh_type', true ) ] ?? '';
	wp_mail( $to, 'درخواست جدید ' . get_post_meta( $id, '_sh_ref', true ), "نوع: {$type}\nمشاهده: " . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
} );

/**
 * Who may view a private record (request, proposal, ticket) in the customer area or file handler.
 * Staff always; otherwise the submitting user or an active member of the owning organization.
 */
function sh_user_can_access_record( $user_id, $post_id ) {
	if ( ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'sh_manage' ) ) {
		return true;
	}
	$type = get_post_type( $post_id );
	if ( 'sh_proposal' === $type ) {
		$post_id = (int) get_post_meta( $post_id, '_sh_request', true );
		if ( ! $post_id ) {
			return false;
		}
	}
	if ( ! in_array( get_post_type( $post_id ), array( 'sh_request', 'sh_ticket' ), true ) ) {
		return false;
	}
	if ( (int) get_post_meta( $post_id, '_sh_user', true ) === (int) $user_id && ! get_post_meta( $post_id, '_sh_org', true ) ) {
		return true;
	}
	$org = (int) get_post_meta( $post_id, '_sh_org', true );
	return $org && sh_user_org( $user_id ) === $org;
}

/* ---------------------------------------------------------------------------
 * Admin list
 * ------------------------------------------------------------------------- */

add_filter( 'manage_sh_request_posts_columns', function () {
	return array(
		'cb'        => '<input type="checkbox">',
		'title'     => 'درخواست',
		'sh_type'   => 'نوع',
		'sh_status' => 'وضعیت',
		'sh_owner'  => 'مسئول',
		'sh_city'   => 'شهر',
		'sh_follow' => 'پیگیری بعدی',
		'date'      => 'تاریخ ثبت',
	);
} );

add_action( 'manage_sh_request_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'sh_type':
			echo esc_html( sh_request_types()[ get_post_meta( $id, '_sh_type', true ) ] ?? '' );
			if ( sh_is_demo_record( $id ) ) {
				echo ' <span class="sh-pill">نمایشی</span>';
			}
			break;
		case 'sh_status':
			$s = sh_request_statuses()[ sh_request_status( $id ) ];
			echo '<span class="sh-status sh-tone-' . esc_attr( $s['tone'] ) . '">' . esc_html( $s['label'] ) . '</span>';
			break;
		case 'sh_owner':
			$o = (int) get_post_meta( $id, '_sh_owner', true );
			echo $o ? esc_html( sh_user_name( $o ) ) : '<span class="sh-muted">تعیین نشده</span>';
			break;
		case 'sh_city':
			$c = get_post_meta( $id, '_sh_contact', true );
			echo esc_html( $c['city'] ?? '' );
			break;
		case 'sh_follow':
			$f = get_post_meta( $id, '_sh_followup', true );
			if ( $f ) {
				$late = strtotime( $f ) < strtotime( 'today' ) && ! in_array( sh_request_status( $id ), array( 'won', 'lost' ), true );
				echo '<span class="' . ( $late ? 'sh-late' : '' ) . '">' . esc_html( sh_jdate_ymd( $f ) ) . '</span>';
			}
			break;
	}
}, 10, 2 );

add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( 'sh_request' !== $post_type ) {
		return;
	}
	$sel = function ( $name, $all, $options ) {
		$cur = sanitize_text_field( wp_unslash( $_GET[ $name ] ?? '' ) );
		echo '<select name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $all ) . '</option>';
		foreach ( $options as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, (string) $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
	};
	$sel( 'sh_type', 'همه انواع', sh_request_types() );
	$sel( 'sh_status', 'همه وضعیت‌ها', wp_list_pluck( sh_request_statuses(), 'label' ) );
	$owners = array( 'none' => 'بدون مسئول' );
	foreach ( sh_staff_users() as $u ) {
		$owners[ $u->ID ] = $u->display_name;
	}
	$sel( 'sh_owner', 'همه مسئولان', $owners );
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'sh_request' !== $q->get( 'post_type' ) ) {
		return;
	}
	$mq = array();
	foreach ( array( 'sh_type' => '_sh_type', 'sh_status' => '_sh_status' ) as $param => $key ) {
		if ( ! empty( $_GET[ $param ] ) ) {
			$mq[] = array( 'key' => $key, 'value' => sanitize_key( $_GET[ $param ] ) );
		}
	}
	if ( ! empty( $_GET['sh_owner'] ) ) {
		$o    = sanitize_key( $_GET['sh_owner'] );
		$mq[] = 'none' === $o ? array( 'key' => '_sh_owner', 'value' => '0' ) : array( 'key' => '_sh_owner', 'value' => absint( $o ) );
	}
	if ( $mq ) {
		$q->set( 'meta_query', $mq );
	}
	if ( $q->get( 's' ) ) {
		// Search by reference.
		$id = sh_find_by_ref( $q->get( 's' ), 'sh_request' );
		if ( $id ) {
			$q->set( 's', '' );
			$q->set( 'post__in', array( $id ) );
		}
	}
} );

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( in_array( $post->post_type, array( 'sh_request', 'sh_ticket', 'sh_restock' ), true ) ) {
		unset( $actions['inline hide-if-no-js'] );
	}
	return $actions;
}, 10, 2 );

/* ---------------------------------------------------------------------------
 * Admin detail
 * ------------------------------------------------------------------------- */

add_action( 'add_meta_boxes_sh_request', function () {
	remove_meta_box( 'submitdiv', 'sh_request', 'side' );
	add_meta_box( 'sh_req_workflow', 'گردش کار', 'sh_render_request_workflow', 'sh_request', 'side', 'high' );
	add_meta_box( 'sh_req_customer', 'مشتری و درخواست', 'sh_render_request_customer', 'sh_request', 'normal', 'high' );
	add_meta_box( 'sh_req_lines', 'اقلام درخواست', 'sh_render_request_lines', 'sh_request', 'normal', 'high' );
	add_meta_box( 'sh_req_answers', 'پاسخ‌های نیازسنجی / برآورد', 'sh_render_request_answers', 'sh_request', 'normal' );
	add_meta_box( 'sh_req_files', 'فایل‌های پیوست (خصوصی)', function ( $post ) {
		echo wp_kses_post( sh_files_list_html( $post->ID ) );
	}, 'sh_request', 'normal' );
	add_meta_box( 'sh_req_notes', 'یادداشت‌ها و پیام‌ها', 'sh_render_request_notes', 'sh_request', 'normal' );
	add_meta_box( 'sh_req_history', 'تاریخچه وضعیت', 'sh_render_request_history', 'sh_request', 'side' );
} );

function sh_render_request_workflow( $post ) {
	$id       = $post->ID;
	$status   = sh_request_status( $id );
	$statuses = sh_request_statuses();
	wp_nonce_field( 'sh_request_save', 'sh_request_nonce' );
	echo '<input type="hidden" name="post_status" value="private">';
	echo '<p><strong>وضعیت فعلی:</strong> <span class="sh-status sh-tone-' . esc_attr( $statuses[ $status ]['tone'] ) . '">' . esc_html( $statuses[ $status ]['label'] ) . '</span></p>';

	$allowed = sh_request_transitions()[ $status ] ?? array();
	if ( 'awaiting_org' === $status ) {
		echo '<p class="description">این درخواست در انتظار تأیید داخلی سازمان مشتری است و هنوز به فروش ارسال نشده است.</p>';
	} elseif ( $allowed ) {
		echo '<p><label for="sh_new_status">تغییر وضعیت به</label><br><select name="sh_new_status" id="sh_new_status" class="widefat"><option value="">— بدون تغییر —</option>';
		foreach ( $allowed as $s ) {
			echo '<option value="' . esc_attr( $s ) . '">' . esc_html( $statuses[ $s ]['label'] ) . '</option>';
		}
		echo '</select></p>';
		echo '<div class="sh-lost-fields"><p><label for="sh_lost_reason">دلیل ناموفق بودن (الزامی برای «ناموفق»)</label><select name="sh_lost_reason" id="sh_lost_reason" class="widefat"><option value="">—</option>';
		foreach ( sh_lost_reasons() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
		}
		echo '</select><input type="text" class="widefat" name="sh_lost_detail" placeholder="توضیح کوتاه (اختیاری)"></p></div>';
		echo '<p><label for="sh_status_note">توضیح تغییر وضعیت (داخلی)</label><input type="text" class="widefat" id="sh_status_note" name="sh_status_note"></p>';
	}
	if ( 'lost' === $status ) {
		echo '<p><strong>دلیل:</strong> ' . esc_html( sh_lost_reasons()[ get_post_meta( $id, '_sh_lost_reason', true ) ] ?? '' ) . ' ' . esc_html( get_post_meta( $id, '_sh_lost_detail', true ) ) . '</p>';
	}

	$owner = (int) get_post_meta( $id, '_sh_owner', true );
	echo '<p><label for="sh_owner">مسئول پیگیری</label><select name="sh_owner" id="sh_owner" class="widefat"><option value="0">— تعیین نشده —</option>';
	foreach ( sh_staff_users() as $u ) {
		echo '<option value="' . esc_attr( $u->ID ) . '" ' . selected( $owner, (int) $u->ID, false ) . '>' . esc_html( $u->display_name ) . '</option>';
	}
	echo '</select></p>';
	echo '<p><label for="sh_followup">تاریخ پیگیری بعدی</label><input type="date" class="widefat" id="sh_followup" name="sh_followup" value="' . esc_attr( get_post_meta( $id, '_sh_followup', true ) ) . '"></p>';
	submit_button( 'ذخیره', 'primary', 'save', false );

	$proposals = get_posts( array( 'post_type' => 'sh_proposal', 'post_status' => 'any', 'meta_key' => '_sh_request', 'meta_value' => $id, 'posts_per_page' => -1 ) );
	echo '<hr><p><strong>پیش‌فاکتورها</strong></p>';
	if ( $proposals ) {
		echo '<ul>';
		foreach ( $proposals as $p ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_post_meta( $p->ID, '_sh_ref', true ) . ' ' . get_post_meta( $p->ID, '_sh_alt_label', true ) ) . '</a></li>';
		}
		echo '</ul>';
	}
	if ( 'awaiting_org' !== $status ) {
		echo '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=sh_proposal&sh_request=' . $id ) ) . '">ایجاد پیش‌فاکتور از این درخواست</a>';
	}
}

function sh_render_request_customer( $post ) {
	$id   = $post->ID;
	$c    = (array) get_post_meta( $id, '_sh_contact', true );
	$type = sh_request_types()[ get_post_meta( $id, '_sh_type', true ) ] ?? '';
	$rows = array(
		'مرجع'            => get_post_meta( $id, '_sh_ref', true ),
		'نوع'             => $type,
		'نام'             => $c['name'] ?? '',
		'تلفن'            => $c['phone'] ?? '',
		'ایمیل'           => $c['email'] ?? '',
		'شرکت'            => $c['company'] ?? '',
		'شهر مقصد/محل'    => $c['city'] ?? '',
		'زمان مناسب تماس' => $c['contact_time'] ?? '',
		'نیاز به نصب'     => $c['installation'] ?? '',
		'تاریخ مورد نیاز' => sh_jdate_ymd( get_post_meta( $id, '_sh_needed_date', true ) ),
		'توضیحات مشتری'   => get_post_meta( $id, '_sh_notes', true ),
	);
	$org = (int) get_post_meta( $id, '_sh_org', true );
	if ( $org ) {
		$rows['سازمان'] = get_the_title( $org );
	}
	$user = (int) get_post_meta( $id, '_sh_user', true );
	if ( $user ) {
		$rows['حساب کاربری'] = sh_user_name( $user );
	}
	$pref = (int) get_post_meta( $id, '_sh_project_ref', true );
	if ( $pref ) {
		$rows['پروژه مرجع'] = get_the_title( $pref );
	}
	$scenario = (string) get_post_meta( $id, '_sh_scenario_key', true );
	if ( $scenario ) {
		$rows['سناریوی فرضی مبدأ'] = $scenario;
	}
	$attr = (array) get_post_meta( $id, '_sh_attribution', true );
	if ( $attr ) {
		$rows['منبع ورود'] = implode( ' · ', array_filter( array( $attr['utm_source'] ?? '', $attr['utm_medium'] ?? '', $attr['utm_campaign'] ?? '', $attr['landing'] ?? '' ) ) );
	}
	$approval = get_post_meta( $id, '_sh_approval_log', true );
	echo '<table class="widefat striped sh-kv"><tbody>';
	foreach ( $rows as $k => $v ) {
		if ( '' === (string) $v ) {
			continue;
		}
		echo '<tr><th>' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	if ( is_array( $approval ) && $approval ) {
		echo '<h4>تأیید داخلی سازمان مشتری</h4><ul>';
		foreach ( $approval as $a ) {
			echo '<li>' . esc_html( sh_jdate( $a['time'], true ) . ' — ' . sh_user_name( $a['user'] ) . ': ' . $a['action'] . ( $a['comment'] ? ' («' . $a['comment'] . '»)' : '' ) ) . '</li>';
		}
		echo '</ul>';
	}
}

function sh_render_request_lines( $post ) {
	$lines = get_post_meta( $post->ID, '_sh_lines', true );
	if ( ! is_array( $lines ) || ! $lines ) {
		echo '<p class="sh-muted">قلمی ثبت نشده است (ممکن است فهرست خرید پیوست شده باشد).</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>محصول / مدل</th><th>تعداد</th><th>جایگزین</th><th>یادداشت</th><th>وضعیت هنگام ثبت</th></tr></thead><tbody>';
	foreach ( $lines as $l ) {
		$name = $l['name'] . ( $l['model'] ? ' — ' . $l['model'] : '' );
		$link = ! empty( $l['product_id'] ) ? get_edit_post_link( $l['product_id'] ) : '';
		echo '<tr><td>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) . ' <span class="sh-pill">خارج از کاتالوگ</span>' ) . '</td>';
		echo '<td>' . esc_html( $l['qty'] ) . '</td>';
		echo '<td>' . esc_html( 'yes' === $l['subs'] ? 'می‌پذیرد' : 'فقط همین مدل' ) . '</td>';
		echo '<td>' . esc_html( $l['note'] ?? '' ) . '</td>';
		echo '<td>' . esc_html( $l['supply_label'] ?? '' ) . ( ! empty( $l['price_text'] ) ? '<br><small>' . esc_html( $l['price_text'] ) . '</small>' : '' ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function sh_render_request_answers( $post ) {
	$answers  = get_post_meta( $post->ID, '_sh_answers', true );
	$estimate = get_post_meta( $post->ID, '_sh_estimate', true );
	if ( ! $answers && ! $estimate ) {
		echo '<p class="sh-muted">—</p>';
		return;
	}
	if ( is_array( $answers ) && $answers ) {
		echo '<table class="widefat striped sh-kv"><tbody>';
		foreach ( $answers as $a ) {
			if ( is_array( $a ) && isset( $a['label'] ) ) {
				echo '<tr><th>' . esc_html( $a['label'] ) . '</th><td>' . nl2br( esc_html( $a['value'] ) ) . '</td></tr>';
			}
		}
		echo '</tbody></table>';
	}
	if ( is_array( $estimate ) && $estimate ) {
		echo '<h4>برآورد ارسال‌شده (نسخه مدل: ' . esc_html( $estimate['model_version'] ?? '' ) . ')</h4>';
		echo '<p>ابزار: ' . esc_html( $estimate['tool_label'] ?? ( $estimate['tool'] ?? '' ) ) . '</p>';
		foreach ( array( 'inputs' => 'ورودی‌ها', 'outputs' => 'نتایج نمایش‌داده‌شده به مشتری', 'assumptions' => 'فرض‌ها' ) as $k => $label ) {
			if ( empty( $estimate[ $k ] ) || ! is_array( $estimate[ $k ] ) ) {
				continue;
			}
			echo '<h5>' . esc_html( $label ) . '</h5><table class="widefat striped sh-kv"><tbody>';
			foreach ( $estimate[ $k ] as $row ) {
				if ( is_array( $row ) && isset( $row['label'] ) ) {
					echo '<tr><th>' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $row['value'] ) . '</td></tr>';
				}
			}
			echo '</tbody></table>';
		}
	}
}

function sh_render_request_notes( $post ) {
	$notes = get_post_meta( $post->ID, '_sh_internal_notes', true );
	echo '<div class="sh-notes">';
	if ( is_array( $notes ) && $notes ) {
		foreach ( array_reverse( $notes ) as $n ) {
			$public = ! empty( $n['public'] );
			echo '<div class="sh-note' . ( $public ? ' sh-note-public' : '' ) . '"><div class="sh-note-meta">' . esc_html( sh_user_name( $n['user'] ) . ' — ' . sh_jdate( $n['time'], true ) ) . ( $public ? ' <span class="sh-pill">قابل مشاهده برای مشتری</span>' : ' <span class="sh-pill sh-pill-muted">داخلی</span>' ) . '</div>' . nl2br( esc_html( $n['text'] ) ) . '</div>';
		}
	} else {
		echo '<p class="sh-muted">یادداشتی ثبت نشده است.</p>';
	}
	echo '</div><p><label for="sh_note_text"><strong>یادداشت جدید</strong></label><textarea id="sh_note_text" name="sh_note_text" class="widefat" rows="3"></textarea></p>';
	echo '<p><label><input type="checkbox" name="sh_note_public" value="1"> نمایش به مشتری در صفحه پیگیری (مثلاً درخواست اطلاعات تکمیلی). یادداشت‌های داخلی هرگز به مشتری نمایش داده نمی‌شوند.</label></p>';
}

function sh_render_request_history( $post ) {
	$h        = get_post_meta( $post->ID, '_sh_history', true );
	$statuses = sh_request_statuses();
	if ( ! is_array( $h ) ) {
		return;
	}
	echo '<ol class="sh-timeline">';
	foreach ( array_reverse( $h ) as $e ) {
		echo '<li><strong>' . esc_html( $statuses[ $e['to'] ]['label'] ?? $e['to'] ) . '</strong><br><small>' . esc_html( sh_jdate( $e['time'], true ) . ' — ' . sh_user_name( $e['user'] ) ) . '</small>' . ( $e['note'] ? '<br><small>' . esc_html( $e['note'] ) . '</small>' : '' ) . '</li>';
	}
	echo '</ol>';
}

add_action( 'save_post_sh_request', function ( $post_id ) {
	if ( ! isset( $_POST['sh_request_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sh_request_nonce'] ) ), 'sh_request_save' ) || ! current_user_can( 'sh_manage' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	$owner = absint( $_POST['sh_owner'] ?? 0 );
	$old   = (int) get_post_meta( $post_id, '_sh_owner', true );
	if ( $owner !== $old ) {
		update_post_meta( $post_id, '_sh_owner', $owner );
		sh_push_meta( $post_id, '_sh_internal_notes', array( 'time' => time(), 'user' => get_current_user_id(), 'text' => 'مسئول پیگیری: ' . ( $owner ? sh_user_name( $owner ) : 'تعیین نشده' ), 'public' => false ) );
	}
	update_post_meta( $post_id, '_sh_followup', sh_clean_date( wp_unslash( $_POST['sh_followup'] ?? '' ) ) );

	$note = sanitize_textarea_field( wp_unslash( $_POST['sh_note_text'] ?? '' ) );
	if ( '' !== $note ) {
		sh_push_meta( $post_id, '_sh_internal_notes', array( 'time' => time(), 'user' => get_current_user_id(), 'text' => $note, 'public' => ! empty( $_POST['sh_note_public'] ) ) );
	}

	$new = sanitize_key( $_POST['sh_new_status'] ?? '' );
	if ( $new ) {
		$res = sh_request_set_status( $post_id, $new, array(
			'reason' => sanitize_key( $_POST['sh_lost_reason'] ?? '' ),
			'detail' => sanitize_text_field( wp_unslash( $_POST['sh_lost_detail'] ?? '' ) ),
			'note'   => sanitize_text_field( wp_unslash( $_POST['sh_status_note'] ?? '' ) ),
		) );
		if ( is_wp_error( $res ) ) {
			set_transient( 'sh_admin_error_' . get_current_user_id(), $res->get_error_message(), 60 );
		}
	}
} );

add_action( 'admin_notices', function () {
	$msg = get_transient( 'sh_admin_error_' . get_current_user_id() );
	if ( $msg ) {
		delete_transient( 'sh_admin_error_' . get_current_user_id() );
		echo '<div class="notice notice-error"><p>' . esc_html( $msg ) . '</p></div>';
	}
} );

/** Remove the title field from request editing: title is the generated reference. */
add_action( 'admin_head', function () {
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->post_type, array( 'sh_request', 'sh_ticket', 'sh_restock' ), true ) && 'post' === $screen->base ) {
		echo '<style>#titlediv{pointer-events:none}#titlediv #title{background:#f6f7f7}</style>';
	}
} );

/**
 * Customer-facing timeline entries (status changes and public messages only).
 */
function sh_request_public_timeline( $id ) {
	$items    = array();
	$statuses = sh_request_statuses();
	foreach ( (array) get_post_meta( $id, '_sh_history', true ) as $e ) {
		if ( is_array( $e ) && ! empty( $e['public'] ) ) {
			$items[] = array( 'time' => $e['time'], 'title' => $statuses[ $e['to'] ]['public'] ?? '', 'text' => '' );
		}
	}
	foreach ( (array) get_post_meta( $id, '_sh_internal_notes', true ) as $n ) {
		if ( is_array( $n ) && ! empty( $n['public'] ) ) {
			$items[] = array( 'time' => $n['time'], 'title' => 'پیام کارشناس', 'text' => $n['text'] );
		}
	}
	usort( $items, function ( $a, $b ) {
		return $b['time'] <=> $a['time'];
	} );
	return $items;
}
