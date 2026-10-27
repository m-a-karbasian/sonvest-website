<?php
/**
 * Supplementary product images (packages such as media/product-image-completion-1405-07-29).
 *
 * Fills missing featured images of supplier-catalog products from a local package of manufacturer images.
 * Rules (see the package's IMPORT-PROMPT.md):
 * - Products are matched only by the exact SKU of each update; unmatched or ambiguous SKUs are skipped.
 * - Products that already have a valid thumbnail are never changed; nothing else on the product is touched.
 * - One attachment per asset, found again by asset key and SHA-256, so a rerun creates no duplicates.
 * - Images are representative product-family images (status shared_family_image) with the package's alt text
 *   and display note; rights stay "not verified".
 * - Attachments carry _sh_supplement_key, not _sh_media_key, so the supplier import treats them as staff-chosen
 *   and never removes them. Every run writes a rollback log; rollback only removes attachments it created.
 *
 * The PHP build has no image editor: renditions come from scripts/prepare_image_supplement.py.
 */

defined( 'ABSPATH' ) || exit;

/** Product meta written by this importer (saved in the rollback log before the first change). */
function sh_supplement_product_keys() {
	return array( '_sh_image_status', '_sh_image_caption', '_sh_image_alt', '_sh_image_source', '_sh_image_license', '_sh_image_supplement' );
}

/** Originals smaller than this (long side, px) are shown at natural size, never enlarged. */
const SH_SUPPLEMENT_NATURAL_MAX = 600;

/** Reads the package and the prepared renditions. Returns array or WP_Error. */
function sh_supplement_load( $dir, $rend_dir ) {
	$dir      = trailingslashit( wp_normalize_path( (string) realpath( $dir ) ) );
	$rend_dir = trailingslashit( wp_normalize_path( (string) realpath( $rend_dir ) ) );
	$updates  = json_decode( (string) @file_get_contents( $dir . 'product-image-updates.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$rend     = json_decode( (string) @file_get_contents( $rend_dir . 'renditions.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( '/' === $dir || empty( $updates['updates'] ) || empty( $updates['metadata'] ) ) {
		return new WP_Error( 'sh_supplement', 'فایل product-image-updates.json در پوشه بسته خوانده نشد: ' . $dir );
	}
	if ( '/' === $rend_dir || empty( $rend['images'] ) ) {
		return new WP_Error( 'sh_supplement', 'renditions.json پیدا نشد؛ ابتدا scripts/prepare_image_supplement.py را اجرا کنید.' );
	}
	return array( 'dir' => $dir, 'rend_dir' => $rend_dir, 'name' => basename( untrailingslashit( $dir ) ), 'meta' => $updates['metadata'], 'updates' => $updates['updates'], 'renditions' => $rend['images'] );
}

/** True when the attachment exists, is an image and its file is readable. */
function sh_supplement_valid_attachment( $id ) {
	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	$file = get_attached_file( $id );
	return $file && is_readable( $file );
}

/** Attachment previously imported for an asset (by key, else by SHA-256), or 0. */
function sh_supplement_find_attachment( $key, $sha ) {
	foreach ( array( '_sh_supplement_key' => $key, '_sh_supplement_sha256' => $sha ) as $meta_key => $value ) {
		$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => $meta_key, 'meta_value' => $value, 'fields' => 'ids', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC' ) );
		if ( $found ) {
			return (int) $found[0];
		}
	}
	return 0;
}

/** Products with exactly this SKU (any status except trash), as [id => post_type]. */
function sh_supplement_products_by_sku( $sku ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_type FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_sku' AND m.meta_value = %s AND p.post_type IN ('product','product_variation') AND p.post_status <> 'trash'", $sku ) );
	return wp_list_pluck( $rows, 'post_type', 'ID' );
}

/**
 * One row per update: what would happen and why. Actions: import, already_imported, skip, fail.
 * Asset checks (file present, SHA-256, renditions) are done once per key.
 */
function sh_supplement_plan( $pkg ) {
	$rows   = array();
	$assets = array();
	foreach ( $pkg['updates'] as $u ) {
		$sku = (string) ( $u['sku'] ?? '' );
		$img = (array) ( $u['image'] ?? array() );
		$key = (string) ( $u['image_key'] ?? '' );
		$row = array( 'sku' => $sku, 'supplier_id' => (int) ( $u['supplier_product_id'] ?? 0 ), 'product_id' => 0, 'product_title' => '', 'current_thumbnail' => 0, 'current_thumbnail_state' => '', 'image_key' => $key, 'proposed' => (string) ( $img['local_path'] ?? '' ), 'attachment' => 0, 'action' => 'skip', 'reason' => '' );

		// Asset.
		if ( ! isset( $assets[ $key ] ) ) {
			$path = $pkg['dir'] . ltrim( (string) ( $img['local_path'] ?? '' ), '/' );
			$rend = $pkg['renditions'][ $key ] ?? null;
			$err  = '';
			if ( ! $key || ( $img['key'] ?? '' ) !== $key || ! preg_match( '#^images/[a-z0-9-]+\.(webp|png|jpe?g)$#', (string) ( $img['local_path'] ?? '' ) ) ) {
				$err = 'invalid_asset_record';
			} elseif ( ! is_readable( $path ) ) {
				$err = 'asset_file_missing';
			} elseif ( hash_file( 'sha256', $path ) !== ( $img['sha256'] ?? '' ) ) {
				$err = 'asset_hash_mismatch';
			} elseif ( ! $rend || $rend['sha256'] !== $img['sha256'] ) {
				$err = 'renditions_missing_or_stale';
			} elseif ( 'manufacturer_product_family' !== ( $img['match_type'] ?? '' ) ) {
				$err = 'unexpected_match_type';
			}
			$att = $err ? 0 : sh_supplement_find_attachment( $key, $img['sha256'] );
			if ( $att && ( get_post_meta( $att, '_sh_supplement_sha256', true ) !== $img['sha256'] || ! sh_supplement_valid_attachment( $att ) ) ) {
				$err = 'existing_attachment_conflict';
			}
			$assets[ $key ] = array( 'error' => $err, 'path' => $path, 'attachment' => $att );
		}
		$asset             = $assets[ $key ];
		$row['attachment'] = $asset['attachment'];

		// Product: exact SKU only.
		$found = preg_match( '/^NOURSUN-\d+$/', $sku ) ? sh_supplement_products_by_sku( $sku ) : array();
		if ( ! preg_match( '/^NOURSUN-\d+$/', $sku ) ) {
			$row['reason'] = 'invalid_sku';
		} elseif ( ! $found ) {
			$row['reason'] = 'unmatched_sku';
		} elseif ( count( $found ) > 1 ) {
			$row['reason'] = 'ambiguous_sku (' . implode( ',', array_keys( $found ) ) . ')';
		} elseif ( 'product' !== reset( $found ) ) {
			$row['reason'] = 'sku_is_a_variation';
		}
		if ( $row['reason'] ) {
			$rows[] = $row;
			continue;
		}
		$pid                  = (int) key( $found );
		$row['product_id']    = $pid;
		$row['product_title'] = get_the_title( $pid );
		$src_id               = get_post_meta( $pid, '_sh_source_id', true );
		$current              = (int) get_post_thumbnail_id( $pid );
		$row['current_thumbnail'] = $current;
		$row['current_thumbnail_state'] = ! $current ? 'none' : ( sh_supplement_valid_attachment( $current ) ? 'valid' : 'broken' );

		if ( '' !== $src_id && (int) $src_id !== $row['supplier_id'] ) {
			$row['reason'] = 'supplier_id_mismatch (product has ' . $src_id . ')';
		} elseif ( ! in_array( $row['supplier_id'], array_map( 'intval', (array) ( $img['product_ids'] ?? array() ) ), true ) ) {
			$row['reason'] = 'not_in_image_mapping';
		} elseif ( $current && $current === $asset['attachment'] ) {
			$row['action'] = 'already_imported';
			$row['reason'] = 'thumbnail_is_this_asset';
		} elseif ( 'valid' === $row['current_thumbnail_state'] ) {
			$row['reason'] = 'has_valid_thumbnail';
		} elseif ( $asset['error'] ) {
			$row['action'] = 'fail';
			$row['reason'] = $asset['error'];
		} else {
			$row['action'] = 'import';
			$row['reason'] = 'broken' === $row['current_thumbnail_state'] ? 'replaces_broken_thumbnail' : 'missing_thumbnail';
		}
		$row['proposed'] .= $asset['attachment'] ? ' (reuse attachment #' . $asset['attachment'] . ')' : ' (new attachment)';
		$rows[] = $row;
	}
	return $rows;
}

/** Provenance stored on attachments and products. */
function sh_supplement_provenance( $pkg, $u ) {
	$img = $u['image'];
	return array(
		'package'                  => $pkg['name'],
		'image_key'                => $img['key'],
		'sha256'                   => $img['sha256'],
		'classification'           => 'representative_product_family',
		'match_type'               => $img['match_type'],
		'model_family'             => $img['model_family'],
		'evidence_note'            => $img['evidence_note'] ?? '',
		'mapped_supplier_ids'      => array_map( 'intval', (array) $img['product_ids'] ),
		'source_image'             => esc_url_raw( $img['source_image'] ),
		'source_page'              => esc_url_raw( $img['source_page'] ),
		'retrieved_at_jalali'      => $img['retrieved_at_jalali'],
		'retrieved_at_gregorian'   => $img['retrieved_at_gregorian'],
		'catalog_collected_jalali' => $pkg['meta']['catalog_original_collection_date_jalali'] ?? '',
		'license_status'           => sanitize_key( $img['license_status'] ),
		'review'                   => $img['review'] ?? '',
	);
}

/**
 * Imports one asset through the media library (original file kept byte-identical) and registers the prepared
 * renditions as its sizes. Returns [attachment id, created files] or WP_Error.
 */
function sh_supplement_create_attachment( $pkg, $u, $path ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$img  = $u['image'];
	$prov = sh_supplement_provenance( $pkg, $u );
	$tmp  = wp_tempnam( basename( $path ) );
	if ( ! $tmp || ! copy( $path, $tmp ) ) {
		return new WP_Error( 'sh_supplement', 'copy_failed' );
	}
	$desc = 'تصویر نماینده سری محصول ' . $img['model_family'] . '؛ عکس دقیق تک‌تک مدل‌ها یا ظرفیت‌ها نیست. منبع سازنده: ' . $prov['source_page'] . ' — دریافت ' . $prov['retrieved_at_jalali'] . ' (' . $prov['retrieved_at_gregorian'] . '). حق بازنشر تجاری بررسی نشده است.';
	$id   = media_handle_sideload( array( 'name' => $img['key'] . '.' . strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), 'tmp_name' => $tmp ), 0, $img['model_family'] . ' — تصویر سری محصول', array( 'post_content' => $desc ) );
	if ( is_wp_error( $id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return $id;
	}
	$file  = get_attached_file( $id );
	$files = array( $file );
	if ( hash_file( 'sha256', $file ) !== $img['sha256'] ) {
		wp_delete_attachment( $id, true );
		return new WP_Error( 'sh_supplement', 'stored_file_hash_mismatch' );
	}
	$meta = wp_get_attachment_metadata( $id );
	$meta = is_array( $meta ) ? $meta : array();
	$rend = $pkg['renditions'][ $img['key'] ];
	$base = pathinfo( $file, PATHINFO_FILENAME );
	$meta['width']    = (int) $rend['width'];
	$meta['height']   = (int) $rend['height'];
	$meta['filesize'] = filesize( $file );
	$meta['sizes']    = array();
	foreach ( $rend['sizes'] as $name => $s ) {
		$target = $base . '-' . (int) $s['width'] . 'x' . (int) $s['height'] . '.webp';
		if ( ! copy( $pkg['rend_dir'] . 'renditions/' . $s['file'], dirname( $file ) . '/' . $target ) ) {
			continue;
		}
		$files[]                = dirname( $file ) . '/' . $target;
		$meta['sizes'][ $name ] = array( 'file' => $target, 'width' => (int) $s['width'], 'height' => (int) $s['height'], 'mime-type' => 'image/webp', 'filesize' => (int) $s['bytes'] );
	}
	wp_update_attachment_metadata( $id, $meta );
	$one = 1 === count( (array) $img['product_ids'] );
	update_post_meta( $id, '_wp_attachment_image_alt', $one ? $u['alt_fa'] : 'تصویر سری محصول ' . $img['model_family'] );
	update_post_meta( $id, '_sh_supplement_key', $img['key'] );
	update_post_meta( $id, '_sh_supplement_sha256', $img['sha256'] );
	update_post_meta( $id, '_sh_supplement_provenance', $prov );
	update_post_meta( $id, '_sh_image_source', $prov['source_page'] );
	update_post_meta( $id, '_sh_image_license', $prov['license_status'] );
	if ( max( (int) $rend['width'], (int) $rend['height'] ) < SH_SUPPLEMENT_NATURAL_MAX ) {
		update_post_meta( $id, '_sh_display_natural', 1 );
	}
	return array( $id, $files );
}

/**
 * Runs the plan; with $dry_run nothing is written to the site. Returns [rows, stats, log] or WP_Error.
 * The log (rollback data) is returned for the caller to save.
 */
function sh_supplement_import( $pkg, $dry_run = true ) {
	$rows  = sh_supplement_plan( $pkg );
	$log   = array( 'package' => $pkg['name'], 'started_at' => gmdate( 'c' ), 'dry_run' => $dry_run, 'attachments_created' => array(), 'products' => array() );
	$stats = array( 'updates' => count( $rows ), 'eligible' => 0, 'imported' => 0, 'already_imported' => 0, 'skipped' => 0, 'failed' => 0, 'attachments_created' => 0, 'attachments_reused' => 0 );
	$by    = array();
	foreach ( $pkg['updates'] as $u ) {
		$by[ $u['sku'] ] = $u;
	}
	$made = array();
	foreach ( $rows as &$row ) {
		if ( 'import' !== $row['action'] ) {
			$stats[ 'already_imported' === $row['action'] ? 'already_imported' : ( 'fail' === $row['action'] ? 'failed' : 'skipped' ) ]++;
			continue;
		}
		$stats['eligible']++;
		if ( $dry_run ) {
			continue;
		}
		$u   = $by[ $row['sku'] ];
		$key = $row['image_key'];
		$att = $made[ $key ] ?? ( $row['attachment'] ?: sh_supplement_find_attachment( $key, $u['image']['sha256'] ) );
		if ( ! $att ) {
			$res = sh_supplement_create_attachment( $pkg, $u, $pkg['dir'] . $u['image']['local_path'] );
			if ( is_wp_error( $res ) ) {
				$row['action'] = 'fail';
				$row['reason'] = 'attachment_failed: ' . $res->get_error_message();
				$stats['failed']++;
				$stats['eligible']--;
				continue;
			}
			list( $att, $files ) = $res;
			$log['attachments_created'][] = array( 'id' => $att, 'key' => $key, 'files' => $files );
			$stats['attachments_created']++;
		} elseif ( ! isset( $made[ $key ] ) ) {
			$stats['attachments_reused']++;
		}
		$made[ $key ] = $att;

		$pid  = $row['product_id'];
		$prev = array( 'thumbnail' => $row['current_thumbnail'], 'meta' => array() );
		foreach ( sh_supplement_product_keys() as $k ) {
			$prev['meta'][ $k ] = metadata_exists( 'post', $pid, $k ) ? get_post_meta( $pid, $k, true ) : null;
		}
		$prov = sh_supplement_provenance( $pkg, $u ) + array( 'alt_fa' => $u['alt_fa'], 'display_note_fa' => $u['display_note_fa'], 'attachment_id' => $att, 'previous_thumbnail_id' => $row['current_thumbnail'], 'imported_at' => gmdate( 'c' ) );
		set_post_thumbnail( $pid, $att );
		sh_meta_set( $pid, '_sh_image_status', 'shared_family_image' );
		sh_meta_set( $pid, '_sh_image_caption', $u['display_note_fa'] );
		sh_meta_set( $pid, '_sh_image_alt', $u['alt_fa'] );
		sh_meta_set( $pid, '_sh_image_source', $prov['source_page'] );
		sh_meta_set( $pid, '_sh_image_license', $prov['license_status'] );
		sh_meta_set( $pid, '_sh_image_supplement', $prov );
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $pid );
		}
		clean_post_cache( $pid );
		$log['products'][] = array( 'product_id' => $pid, 'sku' => $row['sku'], 'attachment_id' => $att, 'previous' => $prev );
		$row['attachment'] = $att;
		$row['action']     = 'imported';
		$stats['imported']++;
	}
	unset( $row );
	$log['finished_at'] = gmdate( 'c' );
	return array( $rows, $stats, $log );
}

/** Supplier-catalog products and all products still without a valid featured image. */
function sh_supplement_missing_counts() {
	$out = array( 'noursun_products' => 0, 'noursun_missing' => 0, 'all_products' => 0, 'all_missing' => 0 );
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $pid ) {
		$noursun = 0 === strpos( (string) get_post_meta( $pid, '_sku', true ), 'NOURSUN-' );
		$missing = ! sh_supplement_valid_attachment( (int) get_post_thumbnail_id( $pid ) );
		$out['all_products']++;
		$out['all_missing']     += $missing ? 1 : 0;
		$out['noursun_products'] += $noursun ? 1 : 0;
		$out['noursun_missing']  += $noursun && $missing ? 1 : 0;
	}
	return $out;
}

/** True when any attachment uses this uploads-relative file as its file or one of its sizes. */
function sh_supplement_file_referenced( $rel ) {
	global $wpdb;
	$name = wp_basename( $rel );
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE ( meta_key = '_wp_attached_file' AND meta_value = %s ) OR ( meta_key = '_wp_attachment_metadata' AND meta_value LIKE %s ) LIMIT 1", $rel, '%"' . $wpdb->esc_like( $name ) . '"%' ) );
}

/**
 * Undoes one import run from its log. Products changed since then are left alone; attachments are removed only
 * when the run created them and nothing uses them any more. Returns stats.
 */
function sh_supplement_rollback( $log ) {
	$stats = array( 'restored' => 0, 'left_unchanged' => array(), 'attachments_deleted' => 0, 'attachments_kept' => array() );
	foreach ( array_reverse( (array) $log['products'] ) as $p ) {
		$pid = (int) $p['product_id'];
		if ( (int) get_post_thumbnail_id( $pid ) !== (int) $p['attachment_id'] ) {
			$stats['left_unchanged'][] = $p['sku'];
			continue;
		}
		if ( $p['previous']['thumbnail'] ) {
			update_post_meta( $pid, '_thumbnail_id', (int) $p['previous']['thumbnail'] );
		} else {
			delete_post_thumbnail( $pid );
		}
		foreach ( $p['previous']['meta'] as $k => $v ) {
			if ( ! in_array( $k, sh_supplement_product_keys(), true ) ) {
				continue;
			}
			if ( null === $v ) {
				delete_post_meta( $pid, $k );
			} else {
				sh_meta_set( $pid, $k, $v );
			}
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $pid );
		}
		$stats['restored']++;
	}
	foreach ( (array) $log['attachments_created'] as $a ) {
		$id = (int) $a['id'];
		if ( ! get_post_meta( $id, '_sh_supplement_key', true ) ) {
			continue; // Not ours (or already gone).
		}
		$used = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'meta_key' => '_thumbnail_id', 'meta_value' => $id, 'fields' => 'ids', 'posts_per_page' => 1 ) );
		if ( $used ) {
			$stats['attachments_kept'][] = $id;
			continue;
		}
		wp_delete_attachment( $id, true );
		$stats['attachments_deleted']++;
		// Files this run copied that WordPress left behind (only paths recorded in the log, inside uploads).
		$base = trailingslashit( wp_normalize_path( wp_upload_dir()['basedir'] ) );
		foreach ( (array) ( $a['files'] ?? array() ) as $f ) {
			$f = wp_normalize_path( $f );
			if ( 0 === strpos( $f, $base ) && is_file( $f ) && ! sh_supplement_file_referenced( substr( $f, strlen( $base ) ) ) ) {
				wp_delete_file( $f );
				$stats['leftover_files_removed'][] = substr( $f, strlen( $base ) );
			}
		}
	}
	return $stats;
}

/* ---------------------------------------------------------------------------
 * WP-CLI: wp sh-catalog-images import --dir=<package> --renditions=<folder> [--log-dir=<folder>] [--dry-run]
 *         wp sh-catalog-images rollback <log.json>
 * ------------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'sh-catalog-images', new class() {
		/**
		 * Fill missing featured images from a supplementary image package (repeatable; matched by SKU).
		 *
		 * --dir=<dir>
		 * : Package folder containing product-image-updates.json and images/.
		 *
		 * --renditions=<dir>
		 * : Output folder of scripts/prepare_image_supplement.py (renditions.json).
		 *
		 * [--log-dir=<dir>]
		 * : Where reports and rollback logs are written. Defaults to <renditions>/logs.
		 *
		 * [--dry-run]
		 * : Only report what would happen.
		 */
		public function import( $args, $assoc ) {
			$pkg = sh_supplement_load( $assoc['dir'] ?? '', $assoc['renditions'] ?? '' );
			if ( is_wp_error( $pkg ) ) {
				WP_CLI::error( $pkg->get_error_message() );
			}
			$dry = ! empty( $assoc['dry-run'] );
			$dir = trailingslashit( wp_normalize_path( $assoc['log-dir'] ?? $pkg['rend_dir'] . 'logs' ) );
			wp_mkdir_p( $dir );
			list( $rows, $stats, $log ) = sh_supplement_import( $pkg, $dry );
			$stats['after'] = sh_supplement_missing_counts();
			$log['stats']   = $stats;
			$log['rows']    = $rows;
			$name = ( $dry ? 'dry-run-' : 'import-' ) . gmdate( 'Ymd-His' );
			file_put_contents( $dir . $name . '.json', wp_json_encode( $log, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) );
			$csv = fopen( $dir . $name . '.csv', 'w' );
			fwrite( $csv, "\xEF\xBB\xBF" ); // Excel reads the Persian titles as UTF-8.
			fputcsv( $csv, array_keys( $rows[0] ) );
			foreach ( $rows as $r ) {
				fputcsv( $csv, $r );
			}
			fclose( $csv );
			WP_CLI\Utils\format_items( 'table', $rows, array( 'sku', 'product_id', 'current_thumbnail', 'image_key', 'attachment', 'action', 'reason' ) );
			WP_CLI::log( wp_json_encode( $stats, JSON_PRETTY_PRINT ) );
			WP_CLI::success( ( $dry ? 'Dry run' : 'Import' ) . ' finished. Report: ' . $dir . $name . '.json' );
		}

		/**
		 * Undo one import run.
		 *
		 * <log>
		 * : The import-*.json log written by the run.
		 */
		public function rollback( $args ) {
			$log = json_decode( (string) @file_get_contents( $args[0] ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( empty( $log ) || ! empty( $log['dry_run'] ) || ! isset( $log['products'], $log['attachments_created'] ) ) {
				WP_CLI::error( 'Not an import log: ' . $args[0] );
			}
			WP_CLI::log( wp_json_encode( sh_supplement_rollback( $log ), JSON_PRETTY_PRINT ) );
			WP_CLI::success( 'Rollback finished.' );
		}
	} );
}
