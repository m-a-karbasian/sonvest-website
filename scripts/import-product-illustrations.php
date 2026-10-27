<?php
/** Run ONLY via WordPress WP-CLI: wp eval-file scripts/import-product-illustrations.php dry-run|import */
// Imports the representative product illustrations listed in "عکس محصولات/mapping.json" (WebP files prepared by
// scripts/prepare_product_illustrations.py) into the Media Library and sets them as category images.
// - One attachment per illustration, found again by _sh_illustration_key and SHA-256: reruns create nothing.
// - WordPress builds the responsive sizes (needs gd/imagick with WebP; scripts\hub.cmd loads gd).
// - Category: thumbnail_id is set when empty or already ours; a category image chosen in wp-admin is a CONFLICT and
//   is left unchanged. The ordered list of illustrations is kept in term meta _sh_illustration_ids.
// - Products are never changed. Attachments carry no _sh_media_key, so the supplier import never removes them.
// Every import run writes "عکس محصولات/logs/import-*.json" with what it created and the previous category meta.
if (!defined('WP_CLI') || !WP_CLI) { fwrite(STDERR, "Run via WP-CLI.\n"); exit(1); }
$mode = $args[0] ?? 'dry-run';
if (!in_array($mode, ['dry-run', 'import'], true)) { WP_CLI::error('Mode must be dry-run or import.'); }
$root = dirname(__DIR__) . '/';
$base = $root . 'عکس محصولات/';
$mapping = json_decode((string) file_get_contents($base . 'mapping.json'), true);
if (!is_array($mapping) || ($mapping['schema_version'] ?? null) !== 1 || empty($mapping['illustrations'])) { WP_CLI::error('Invalid mapping.json.'); }
if (!wp_image_editor_supports(['mime_type' => 'image/webp'])) { WP_CLI::error('No image editor with WebP support; run through scripts\hub.cmd so gd is loaded.'); }
$all_stati = array_keys(get_post_stati());

function sh_ill_find($key, $sha) {
    foreach (['_sh_illustration_key' => $key, '_sh_illustration_sha256' => $sha] as $meta_key => $value) {
        $found = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => $meta_key, 'meta_value' => $value, 'fields' => 'ids', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true]);
        if (count($found) > 1) { WP_CLI::error("Several attachments have $meta_key=$value: " . implode(',', $found)); }
        if ($found) { return (int) $found[0]; }
    }
    return 0;
}

// Preflight: everything is checked before anything is written.
$plan = []; $keys = []; $hashes = []; $terms = [];
foreach ($mapping['illustrations'] as $it) {
    $key = (string) ($it['key'] ?? '');
    $img = (array) ($it['image'] ?? []);
    if (!preg_match('/^[a-z0-9-]+$/', $key) || isset($keys[$key])) { WP_CLI::error('Invalid or duplicate key: ' . $key); }
    $keys[$key] = true;
    $path = $root . ($img['file'] ?? '');
    if (empty($img['sha256']) || !is_file($path)) { WP_CLI::warning("MISSING $key: prepared file not found; run scripts/prepare_product_illustrations.py. Skipped."); continue; }
    if (hash_file('sha256', $path) !== $img['sha256']) { WP_CLI::error("Changed file for $key (hash differs from mapping.json)."); }
    if (isset($hashes[$img['sha256']])) { WP_CLI::error("Duplicate image: $key and " . $hashes[$img['sha256']]); }
    $hashes[$img['sha256']] = $key;
    if (trim((string) ($it['alt_fa'] ?? '')) === '') { WP_CLI::error("Missing alt text: $key"); }
    $t = $it['target'] ?? [];
    $term = ('product_cat' === ($t['type'] ?? '')) ? get_term_by('slug', $t['slug'], 'product_cat') : null;
    if (!$term || is_wp_error($term) || $term->slug !== $t['slug']) { WP_CLI::error("Target category not found or slug differs for $key: " . wp_json_encode($t)); }
    if (!empty($it['candidate_product'])) {
        $c = $it['candidate_product'];
        $p = function_exists('wc_get_product') ? wc_get_product(wc_get_product_id_by_sku($c['sku'])) : null;
        if (!$p || $p->get_sku() !== $c['sku'] || !has_term($c['category'], 'product_cat', $p->get_id())) { WP_CLI::error("Candidate product record does not match the catalog for $key: " . wp_json_encode($c, JSON_UNESCAPED_UNICODE)); }
    }
    $att = sh_ill_find($key, $img['sha256']);
    if ($att) {
        $ok = get_post_meta($att, '_sh_illustration_key', true) === $key && get_post_meta($att, '_sh_illustration_sha256', true) === $img['sha256'] && is_readable((string) get_attached_file($att));
        if (!$ok) { WP_CLI::error("Existing attachment $att does not match $key (key, hash or file); resolve it before importing."); }
    }
    $plan[$key] = ['item' => $it, 'path' => $path, 'term' => $term, 'attachment' => $att];
    $terms[$term->term_id][(int) $t['position']] = $key;
}

$log = ['package' => $mapping['package'], 'mode' => $mode, 'started_at' => gmdate('c'), 'attachments_created' => [], 'terms' => []];
$stats = ['created' => 0, 'reused' => 0, 'terms_set' => 0, 'terms_ok' => 0, 'conflicts' => 0];

// Attachments.
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach ($plan as $key => &$row) {
    $it = $row['item'];
    if ($row['attachment']) {
        $stats['reused']++;
        WP_CLI::log("REUSE $key attachment {$row['attachment']}");
        continue;
    }
    if ('dry-run' === $mode) { WP_CLI::log("WOULD IMPORT $key ({$it['image']['file']})"); continue; }
    $tmp = wp_tempnam($it['file']);
    if (!$tmp || !copy($row['path'], $tmp)) { WP_CLI::error("Copy failed: $key"); }
    $desc = $mapping['provenance_fa'] . "\n" . $mapping['provenance_en'] . "\nموضوع / Subject: " . $it['subject'] . "\nفایل اصلی / Original: " . $it['source_original'];
    $id = media_handle_sideload(['name' => $it['file'], 'tmp_name' => $tmp], 0, $it['alt_fa'], ['post_content' => $desc, 'post_excerpt' => $mapping['caption_fa']]);
    if (is_wp_error($id)) { @unlink($tmp); WP_CLI::error("$key: " . $id->get_error_message()); }
    if (hash_file('sha256', (string) get_attached_file($id)) !== $it['image']['sha256']) { wp_delete_attachment($id, true); WP_CLI::error("Stored file differs from the prepared file: $key"); }
    update_post_meta($id, '_wp_attachment_image_alt', $it['alt_fa']);
    update_post_meta($id, '_sh_illustration_key', $key);
    update_post_meta($id, '_sh_illustration_sha256', $it['image']['sha256']);
    update_post_meta($id, '_sh_illustration_package', $mapping['package']);
    update_post_meta($id, '_sh_image_license', 'ai_generated_illustration');
    update_post_meta($id, '_sh_illustration_provenance', [
        'classification' => 'ai_generated_representative_illustration',
        'subject' => $it['subject'],
        'original_file' => $it['image']['original'],
        'original_sha256' => $it['image']['original_sha256'],
        'target' => $it['target'],
        'candidate_product' => $it['candidate_product'],
        'decision' => $it['decision'],
        'reason' => $it['reason'],
        'imported_at' => gmdate('c'),
    ]);
    $sizes = array_keys((array) (wp_get_attachment_metadata($id)['sizes'] ?? []));
    $log['attachments_created'][] = ['id' => $id, 'key' => $key, 'file' => get_attached_file($id), 'sizes' => $sizes];
    $row['attachment'] = $id;
    $stats['created']++;
    WP_CLI::log("CREATED $key attachment $id (" . count($sizes) . ' sizes: ' . implode(', ', $sizes) . ')');
}
unset($row);

// Category images.
foreach ($terms as $term_id => $by_pos) {
    ksort($by_pos);
    $ids = array_values(array_filter(array_map(fn($k) => (int) $plan[$k]['attachment'], $by_pos)));
    $term = get_term($term_id, 'product_cat');
    $thumb = (int) get_term_meta($term_id, 'thumbnail_id', true);
    $list = array_map('intval', (array) get_term_meta($term_id, '_sh_illustration_ids', true));
    $label = "$term_id {$term->slug} [" . implode(', ', array_values($by_pos)) . ']';
    if ($thumb && !get_post_meta($thumb, '_sh_illustration_key', true)) {
        $stats['conflicts']++;
        WP_CLI::warning("CONFLICT $label: category image $thumb was chosen in wp-admin; left unchanged.");
        continue;
    }
    if ('dry-run' === $mode) {
        WP_CLI::log(($ids && $thumb === $ids[0] && array_filter($list) === $ids ? 'OK ' : 'WOULD SET ') . $label);
        continue;
    }
    if (!$ids) { continue; }
    if ($thumb === $ids[0] && $list === $ids) {
        $stats['terms_ok']++;
        WP_CLI::log("OK $label thumbnail $thumb");
        continue;
    }
    $log['terms'][] = ['term_id' => $term_id, 'slug' => $term->slug, 'previous' => ['thumbnail_id' => $thumb ?: null, '_sh_illustration_ids' => array_filter($list) ?: null], 'new' => ['thumbnail_id' => $ids[0], '_sh_illustration_ids' => $ids]];
    update_term_meta($term_id, 'thumbnail_id', $ids[0]);
    update_term_meta($term_id, '_sh_illustration_ids', $ids);
    $stats['terms_set']++;
    WP_CLI::log("SET $label thumbnail {$ids[0]}, illustrations " . implode(',', $ids));
}

if ('import' === $mode && ($log['attachments_created'] || $log['terms'])) {
    wp_mkdir_p($base . 'logs');
    $log['finished_at'] = gmdate('c');
    $log['stats'] = $stats;
    $file = $base . 'logs/import-' . gmdate('Ymd-His') . '.json';
    file_put_contents($file, wp_json_encode($log, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    WP_CLI::log('Log: ' . $file);
}
$summary = sprintf('%d illustrations: %d created, %d reused; categories: %d set, %d already set, %d conflicts.', count($plan), $stats['created'], $stats['reused'], $stats['terms_set'], $stats['terms_ok'], $stats['conflicts']);
WP_CLI::success(('dry-run' === $mode ? 'Dry run; no changes made. ' : '') . $summary);
