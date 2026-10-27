<?php
/**
 * Private uploads: stored outside public listing with random names, served only after a permission check.
 */

defined( 'ABSPATH' ) || exit;

function sh_upload_contexts() {
	return array(
		'list'  => array( 'label' => 'فهرست خرید', 'mimes' => array( 'csv' => 'text/csv', 'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pdf' => 'application/pdf', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png' ) ),
		'bill'  => array( 'label' => 'قبض برق', 'mimes' => array( 'pdf' => 'application/pdf', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png' ) ),
		'photo' => array( 'label' => 'عکس', 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ),
		'ticket' => array( 'label' => 'پیوست تیکت', 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' ) ),
		'loads' => array( 'label' => 'فهرست تجهیزات ضروری', 'mimes' => array( 'csv' => 'text/csv', 'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pdf' => 'application/pdf', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png' ) ),
	);
}

/** Human-readable description of accepted formats (shown before upload). */
function sh_upload_hint( $context ) {
	$ctx  = sh_upload_contexts()[ $context ] ?? null;
	if ( ! $ctx ) {
		return '';
	}
	$exts = array();
	foreach ( array_keys( $ctx['mimes'] ) as $e ) {
		$exts[] = strtoupper( explode( '|', $e )[0] );
	}
	return 'قالب‌های مجاز: ' . implode( '، ', $exts ) . ' — حداکثر ' . sh_fa_digits( (int) sh_opt( 'upload_max_mb', 8 ) ) . ' مگابایت برای هر فایل، حداکثر ' . sh_fa_digits( 5 ) . ' فایل.';
}

function sh_upload_accept( $context ) {
	$ctx = sh_upload_contexts()[ $context ] ?? null;
	if ( ! $ctx ) {
		return '';
	}
	$out = array();
	foreach ( array_keys( $ctx['mimes'] ) as $e ) {
		foreach ( explode( '|', $e ) as $x ) {
			$out[] = '.' . $x;
		}
	}
	return implode( ',', $out );
}

function sh_private_dir() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'solarhub-private';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
		file_put_contents( $dir . '/web.config', '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' );
		file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" );
	}
	return $dir;
}

/**
 * Normalize $_FILES-style arrays (single or multiple) into a flat list.
 */
function sh_flatten_files( $file ) {
	$out = array();
	if ( empty( $file ) || ! isset( $file['name'] ) ) {
		return $out;
	}
	if ( is_array( $file['name'] ) ) {
		foreach ( $file['name'] as $i => $name ) {
			if ( '' === $name ) {
				continue;
			}
			$out[] = array(
				'name'     => $name,
				'tmp_name' => $file['tmp_name'][ $i ],
				'error'    => $file['error'][ $i ],
				'size'     => $file['size'][ $i ],
			);
		}
	} elseif ( '' !== $file['name'] ) {
		$out[] = $file;
	}
	return $out;
}

/**
 * Validate and store uploaded files. Returns array of stored file records or WP_Error.
 * Nothing is stored unless every file is valid.
 */
function sh_store_uploads( $files, $context ) {
	$contexts = sh_upload_contexts();
	if ( ! isset( $contexts[ $context ] ) ) {
		return new WP_Error( 'sh_upload', 'نوع بارگذاری نامعتبر است.' );
	}
	$files = sh_flatten_files( $files );
	if ( ! $files ) {
		return array();
	}
	if ( count( $files ) > 5 ) {
		return new WP_Error( 'sh_upload', 'حداکثر ۵ فایل برای ' . $contexts[ $context ]['label'] . ' مجاز است.' );
	}
	$max   = (int) sh_opt( 'upload_max_mb', 8 ) * MB_IN_BYTES;
	$mimes = $contexts[ $context ]['mimes'];
	$ok    = array();
	foreach ( $files as $f ) {
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			return new WP_Error( 'sh_upload', 'بارگذاری فایل «' . sanitize_file_name( $f['name'] ) . '» کامل نشد. دوباره تلاش کنید.' );
		}
		if ( (int) $f['size'] > $max ) {
			return new WP_Error( 'sh_upload', 'حجم فایل «' . sanitize_file_name( $f['name'] ) . '» بیش از حد مجاز است.' );
		}
		$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $mimes );
		if ( empty( $check['ext'] ) ) {
			// CSV files are often reported as text/plain; accept them by extension only.
			$ext = strtolower( pathinfo( $f['name'], PATHINFO_EXTENSION ) );
			if ( 'csv' === $ext && isset( $mimes['csv'] ) ) {
				$check = array( 'ext' => 'csv', 'type' => 'text/csv' );
			} else {
				return new WP_Error( 'sh_upload', 'قالب فایل «' . sanitize_file_name( $f['name'] ) . '» مجاز نیست. ' . sh_upload_hint( $context ) );
			}
		}
		$ok[] = array( $f, $check );
	}
	$dir    = sh_private_dir();
	$sub    = gmdate( 'Y/m' );
	wp_mkdir_p( $dir . '/' . $sub );
	$stored = array();
	foreach ( $ok as list( $f, $check ) ) {
		$rel = $sub . '/' . bin2hex( random_bytes( 16 ) ) . '.' . $check['ext'];
		if ( ! move_uploaded_file( $f['tmp_name'], $dir . '/' . $rel ) ) {
			return new WP_Error( 'sh_upload', 'ذخیره فایل ممکن نشد. لطفاً دوباره تلاش کنید.' );
		}
		$stored[] = array(
			'context' => $context,
			'name'    => sanitize_file_name( $f['name'] ),
			'path'    => $rel,
			'type'    => $check['type'],
			'size'    => (int) $f['size'],
			'time'    => time(),
		);
	}
	return $stored;
}

/**
 * Secure download URL for file index $i attached to a record.
 */
function sh_file_url( $post_id, $i ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=sh_file&post=' . (int) $post_id . '&i=' . (int) $i ), 'sh_file_' . $post_id . '_' . $i );
}

function sh_files_list_html( $post_id ) {
	$files = get_post_meta( $post_id, '_sh_files', true );
	if ( ! is_array( $files ) || ! $files ) {
		return '<p class="muted">فایلی پیوست نشده است.</p>';
	}
	$ctx = sh_upload_contexts();
	$out = '<ul class="sh-files">';
	foreach ( $files as $i => $f ) {
		$out .= '<li><a href="' . esc_url( sh_file_url( $post_id, $i ) ) . '">' . esc_html( $f['name'] ) . '</a> <span class="muted">(' . esc_html( $ctx[ $f['context'] ]['label'] ?? '' ) . '، ' . esc_html( size_format( $f['size'] ) ) . ')</span></li>';
	}
	return $out . '</ul>';
}

add_action( 'admin_post_sh_file', function () {
	$post_id = absint( $_GET['post'] ?? 0 );
	$i       = absint( $_GET['i'] ?? 0 );
	check_admin_referer( 'sh_file_' . $post_id . '_' . $i );
	if ( ! sh_user_can_access_record( get_current_user_id(), $post_id ) ) {
		wp_die( 'اجازه دسترسی به این فایل را ندارید.', 403 );
	}
	$files = get_post_meta( $post_id, '_sh_files', true );
	$f     = is_array( $files ) ? ( $files[ $i ] ?? null ) : null;
	$path  = $f ? sh_private_dir() . '/' . $f['path'] : '';
	if ( ! $f || false !== strpos( $f['path'], '..' ) || ! file_exists( $path ) ) {
		wp_die( 'فایل پیدا نشد.', 404 );
	}
	nocache_headers();
	header( 'Content-Type: ' . $f['type'] );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: attachment; filename="' . rawurlencode( $f['name'] ) . '"; filename*=UTF-8\'\'' . rawurlencode( $f['name'] ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path );
	exit;
} );

/** Remove stored files when a record is permanently deleted. */
add_action( 'before_delete_post', function ( $post_id ) {
	if ( ! in_array( get_post_type( $post_id ), array( 'sh_request', 'sh_ticket' ), true ) ) {
		return;
	}
	$files = get_post_meta( $post_id, '_sh_files', true );
	if ( is_array( $files ) ) {
		foreach ( $files as $f ) {
			$path = sh_private_dir() . '/' . $f['path'];
			if ( false === strpos( $f['path'], '..' ) && file_exists( $path ) ) {
				wp_delete_file( $path );
			}
		}
	}
} );
