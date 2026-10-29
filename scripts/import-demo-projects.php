<?php
/** Run ONLY via WordPress WP-CLI: wp eval-file scripts/import-demo-projects.php dry-run|apply [force] */
// Imports the three hypothetical case studies in data/demo-projects/cases.json as published sh_project posts, with
// their hero images from media/demo-projects/, then moves the retired seeded examples (retire_legacy) to Trash.
// - Posts are found again by _sh_scenario_key, images by _sh_demo_project_image_key and SHA-256: reruns create nothing.
// - Fictional status is structured metadata: _sh_case_kind = hypothetical (plus _sh_demo = 1, _sh_service_type = scenario).
// - A case edited in wp-admin since the last import (title, text, excerpt, slug, card fields or status) is a CONFLICT and
//   is left unchanged; "force" overwrites it (WordPress keeps a revision). A case moved to Trash is never restored
//   without "force". A featured image chosen in wp-admin is never replaced (CONFLICT).
// - Legacy entries are trashed only when all cases are published with their images, and only if they still carry the
//   seeded title and _sh_demo = 1 without a scenario key. Real projects and other content are never touched.
// Every apply run that changes something writes data/demo-projects/logs/import-*.json.
if (!defined('WP_CLI') || !WP_CLI) { fwrite(STDERR, "Run via WP-CLI.\n"); exit(1); }
$mode  = $args[0] ?? 'dry-run';
$force = in_array('force', array_slice($args, 1), true);
if (!in_array($mode, ['dry-run', 'apply'], true)) { WP_CLI::error('Mode must be dry-run or apply (optionally followed by force).'); }
$dry  = 'dry-run' === $mode;
$root = dirname(__DIR__) . '/';
$data = json_decode((string) file_get_contents($root . 'data/demo-projects/cases.json'), true);
if (!is_array($data) || ($data['schema_version'] ?? null) !== 1 || 'hypothetical' !== ($data['case_kind'] ?? '')) { WP_CLI::error('Invalid data/demo-projects/cases.json.'); }
if (!post_type_exists('sh_project') || !function_exists('sh_scenario_results')) { WP_CLI::error('SolarHub Core (sh_project, scenarios module) is not active.'); }
if (!wp_image_editor_supports(['mime_type' => 'image/webp'])) { WP_CLI::error('No image editor with WebP support; run through scripts\hub.cmd so gd is loaded.'); }

$industry_names = ['factory' => 'کارخانه و کارگاه', 'retail-office' => 'فروشگاه و دفتر', 'agriculture' => 'کشاورزی و پمپاژ'];

function sh_dp_find($post_type, $meta_key, $value) {
    $found = get_posts(['post_type' => $post_type, 'post_status' => 'any,trash', 'meta_key' => $meta_key, 'meta_value' => $value, 'fields' => 'ids', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true]);
    if (count($found) > 1) { WP_CLI::error("Several $post_type records have $meta_key=$value: " . implode(',', $found)); }
    return $found ? (int) $found[0] : 0;
}

/** Fingerprint of everything the importer manages, as WordPress stores it (detects edits made in wp-admin). */
function sh_dp_state($id, $meta_keys) {
    $p = get_post($id);
    $s = ['title' => $p->post_title, 'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'name' => $p->post_name, 'status' => $p->post_status];
    foreach ($meta_keys as $k) { $s[$k] = get_post_meta($id, $k, true); }
    return md5(wp_json_encode($s));
}

// Preflight: everything is checked before anything is written.
$cases = $data['cases'] ?? [];
if (3 !== count($cases)) { WP_CLI::error('Expected exactly 3 cases, found ' . count($cases) . '.'); }
$plan = []; $hashes = [];
foreach ($cases as $c) {
    $key = (string) ($c['key'] ?? '');
    if (!preg_match('/^demo-[a-z0-9-]+$/', $key) || isset($plan[$key])) { WP_CLI::error('Invalid or duplicate key: ' . $key); }
    $content_path = $root . $c['content'];
    if (!is_file($content_path)) { WP_CLI::error("Missing content file for $key: {$c['content']}"); }
    $img = $c['image'];
    $img_path = $root . $img['file'];
    if (!is_file($img_path)) { WP_CLI::error("MISSING IMAGE for $key: {$img['file']} (run scripts/prepare_demo_projects.py). Another case's image is never substituted."); }
    if (basename($img['file'], '.webp') !== $key) { WP_CLI::error("Image file for $key must be named $key.webp"); }
    if (empty($img['sha256']) || hash_file('sha256', $img_path) !== $img['sha256']) { WP_CLI::error("Changed or unprepared image for $key (hash differs from cases.json)."); }
    if (isset($hashes[$img['sha256']])) { WP_CLI::error("Duplicate image: $key and " . $hashes[$img['sha256']]); }
    $hashes[$img['sha256']] = $key;
    if (trim((string) ($img['alt_fa'] ?? '')) === '') { WP_CLI::error("Missing alt text: $key"); }
    if (!sh_scenario_results($c['calc'])) { WP_CLI::error("Unknown calculation type for $key"); }
    if (!isset($industry_names[$c['industry']])) { WP_CLI::error("Unknown industry for $key: {$c['industry']}"); }

    $post_id = sh_dp_find('sh_project', '_sh_scenario_key', $key);
    $slug_owner = get_page_by_path($key, OBJECT, 'sh_project');
    if ($slug_owner && (int) $slug_owner->ID !== $post_id) { WP_CLI::error("Slug $key is used by another project ({$slug_owner->ID}); resolve it before importing."); }
    $att = sh_dp_find('attachment', '_sh_demo_project_image_key', $key) ?: sh_dp_find('attachment', '_sh_demo_project_image_sha256', $img['sha256']);
    if ($att && (get_post_meta($att, '_sh_demo_project_image_key', true) !== $key || get_post_meta($att, '_sh_demo_project_image_sha256', true) !== $img['sha256'] || !is_readable((string) get_attached_file($att)))) {
        WP_CLI::error("Existing attachment $att does not match $key (key, hash or file); resolve it before importing.");
    }
    $content = trim((string) file_get_contents($content_path)) . "\n";
    $meta = [
        '_sh_scenario_key'   => $key,
        '_sh_case_kind'      => 'hypothetical',
        '_sh_demo'           => 1,
        '_sh_service_type'   => 'scenario',
        '_sh_city'           => (string) $c['region_fa'],
        '_sh_capacity_kwp'   => $c['capacity_kwp'],
        '_sh_capacity_label' => (string) $c['capacity_label_fa'],
        '_sh_sector'         => (string) $c['sector_fa'],
        '_sh_objective'      => (string) $c['objective_fa'],
        '_sh_year'           => '',
        '_sh_measured'       => '',
        '_sh_measure_basis'  => '',
        '_sh_evidence'       => 'سناریوی فرضی برای نمایش فرایند بررسی؛ مشتری، قرارداد، اجرا و اندازه‌گیری واقعی ندارد.',
        '_sh_scenario'       => ['type' => $c['calc']['type'], 'inputs' => $c['calc']['inputs'], 'guide' => $c['guide']],
    ];
    $source_hash = md5(wp_json_encode([$c['title'], $c['excerpt'], $content, $meta, $c['order'], $c['industry']]));
    $plan[$key] = ['case' => $c, 'post' => $post_id, 'att' => $att, 'content' => $content, 'meta' => $meta, 'source_hash' => $source_hash, 'img_path' => $img_path];
}
$admins = get_users(['role' => 'administrator', 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID', 'number' => 1]);
$author = (int) ($admins[0] ?? 0);

$log   = ['package' => $data['package'], 'mode' => $mode, 'force' => $force, 'started_at' => gmdate('c'), 'attachments_created' => [], 'posts' => [], 'trashed' => [], 'conflicts' => []];
$stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'images_created' => 0, 'images_reused' => 0, 'trashed' => 0, 'conflicts' => 0];
$conflict = function ($msg) use (&$stats, &$log) { $stats['conflicts']++; $log['conflicts'][] = $msg; WP_CLI::warning('CONFLICT ' . $msg); };

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
kses_remove_filters(); // Trusted, reviewed HTML from the repository (tables, details/summary).

// Industry terms.
$term_ids = [];
foreach ($plan as $key => $row) {
    $slug = $row['case']['industry'];
    $t = get_term_by('slug', $slug, 'sh_industry');
    if (!$t && !$dry) {
        $r = wp_insert_term($industry_names[$slug], 'sh_industry', ['slug' => $slug]);
        if (is_wp_error($r)) { WP_CLI::error("Industry term $slug: " . $r->get_error_message()); }
        $t = get_term($r['term_id'], 'sh_industry');
        WP_CLI::log("CREATED industry term $slug");
    }
    $term_ids[$key] = $t ? (int) $t->term_id : 0;
}

foreach ($plan as $key => &$row) {
    $c = $row['case'];
    // Image.
    if ($row['att']) {
        $stats['images_reused']++;
        WP_CLI::log("REUSE image $key attachment {$row['att']}");
    } elseif ($dry) {
        WP_CLI::log("WOULD IMPORT image $key ({$c['image']['file']})");
    } else {
        $tmp = wp_tempnam($key . '.webp');
        if (!$tmp || !copy($row['img_path'], $tmp)) { WP_CLI::error("Copy failed: $key"); }
        $desc = $data['image_description'] . "\nموضوع / Subject: " . $c['image']['subject'] . "\nفایل اصلی / Original: " . $c['image']['original'];
        $id = media_handle_sideload(['name' => $key . '.webp', 'tmp_name' => $tmp], 0, $c['image']['alt_fa'], ['post_content' => $desc, 'post_excerpt' => $data['image_caption_fa']]);
        if (is_wp_error($id)) { @unlink($tmp); WP_CLI::error("$key: " . $id->get_error_message()); }
        if (hash_file('sha256', (string) get_attached_file($id)) !== $c['image']['sha256']) { wp_delete_attachment($id, true); WP_CLI::error("Stored file differs from the prepared file: $key"); }
        update_post_meta($id, '_wp_attachment_image_alt', wp_slash($c['image']['alt_fa']));
        update_post_meta($id, '_sh_demo_project_image_key', $key);
        update_post_meta($id, '_sh_demo_project_image_sha256', $c['image']['sha256']);
        update_post_meta($id, '_sh_image_license', 'ai_generated_illustration');
        update_post_meta($id, '_sh_illustration_provenance', wp_slash(['classification' => 'ai_generated_conceptual_illustration', 'subject' => $c['image']['subject'], 'original_file' => $c['image']['original'], 'original_sha256' => $c['image']['original_sha256'], 'scenario_key' => $key, 'imported_at' => gmdate('c')]));
        $sizes = array_keys((array) (wp_get_attachment_metadata($id)['sizes'] ?? []));
        $log['attachments_created'][] = ['id' => $id, 'key' => $key, 'sizes' => $sizes];
        $row['att'] = $id;
        $stats['images_created']++;
        WP_CLI::log("CREATED image $key attachment $id (" . count($sizes) . ' sizes: ' . implode(', ', $sizes) . ')');
    }

    // Post.
    $postarr = ['post_type' => 'sh_project', 'post_status' => 'publish', 'post_title' => $c['title'], 'post_name' => $key, 'post_excerpt' => $c['excerpt'], 'post_content' => $row['content'], 'menu_order' => (int) $c['order'], 'comment_status' => 'closed', 'ping_status' => 'closed'];
    $meta_keys = array_keys($row['meta']);
    $pid = $row['post'];
    $action = 'create';
    if ($pid) {
        $status = get_post_status($pid);
        $edited = get_post_meta($pid, '_sh_import_state', true) !== sh_dp_state($pid, $meta_keys);
        if ('trash' === $status && !$force) { $conflict("$key: post $pid is in Trash (removed in wp-admin); not restored. Use force to restore."); continue; }
        if ($edited && !$force) { $conflict("$key: post $pid was edited in wp-admin since the last import; left unchanged. Use force to overwrite."); $action = 'skip'; }
        elseif (!$edited && get_post_meta($pid, '_sh_import_source', true) === $row['source_hash']) { $action = 'unchanged'; }
        else { $action = 'update'; }
    }
    if ('create' === $action || 'update' === $action) {
        if ($dry) {
            WP_CLI::log(('create' === $action ? 'WOULD CREATE' : 'WOULD UPDATE') . " $key «{$c['title']}» (publish)");
        } else {
            if ($pid) { $postarr['ID'] = $pid; } else { $postarr['post_author'] = $author; }
            $res = $pid ? wp_update_post(wp_slash($postarr), true) : wp_insert_post(wp_slash($postarr), true);
            if (is_wp_error($res)) { WP_CLI::error("$key: " . $res->get_error_message()); }
            $pid = (int) $res;
            foreach ($row['meta'] as $k => $v) { update_post_meta($pid, $k, wp_slash($v)); }
            if ($term_ids[$key]) { wp_set_object_terms($pid, [$term_ids[$key]], 'sh_industry'); }
            update_post_meta($pid, '_sh_import_source', $row['source_hash']);
            update_post_meta($pid, '_sh_import_package', $data['package']);
            $stats['create' === $action ? 'created' : 'updated']++;
            $log['posts'][] = ['id' => $pid, 'key' => $key, 'action' => $action];
            WP_CLI::log(strtoupper($action === 'create' ? 'created' : 'updated') . " $key post $pid " . get_permalink($pid));
        }
    } elseif ('unchanged' === $action) {
        $stats['unchanged']++;
        WP_CLI::log("OK $key post $pid (unchanged, " . get_post_status($pid) . ')');
    }

    // Featured image.
    if ($pid && $row['att']) {
        $thumb = (int) get_post_thumbnail_id($pid);
        if ($thumb === (int) $row['att']) {
            WP_CLI::log("OK featured image $key");
        } elseif ($thumb && !get_post_meta($thumb, '_sh_demo_project_image_key', true)) {
            $conflict("$key: featured image $thumb was chosen in wp-admin; left unchanged.");
        } elseif ($dry) {
            WP_CLI::log("WOULD SET featured image $key");
        } else {
            set_post_thumbnail($pid, $row['att']);
            WP_CLI::log("SET featured image $key attachment {$row['att']}");
        }
    } elseif ($dry) {
        WP_CLI::log("WOULD SET featured image $key");
    }
    if ($pid && !$dry && 'skip' !== $action) {
        update_post_meta($pid, '_sh_import_state', sh_dp_state($pid, $meta_keys));
    }
    $row['post'] = $pid;
}
unset($row);

// Retire the earlier seeded examples, only once every case is published with its image.
$ready = !$dry && array_reduce($plan, fn($ok, $r) => $ok && $r['post'] && 'publish' === get_post_status($r['post']) && (int) get_post_thumbnail_id($r['post']) === (int) $r['att'], true);
foreach ((array) ($data['retire_legacy'] ?? []) as $legacy) {
    $ids = get_posts(['post_type' => 'sh_project', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'title' => $legacy['title'], 'fields' => 'ids', 'numberposts' => -1, 'suppress_filters' => true]);
    $ids = array_values(array_filter($ids, fn($id) => '1' === (string) get_post_meta($id, '_sh_demo', true) && '' === sh_scenario_key($id)));
    if (!$ids) { WP_CLI::log("OK legacy «{$legacy['title']}»: not present or already in Trash"); continue; }
    foreach ($ids as $id) {
        if ($dry) { WP_CLI::log("WOULD TRASH legacy $id «{$legacy['title']}» (after the cases are published)"); continue; }
        if (!$ready) { $conflict("legacy $id not trashed: the new cases are not all published with their images."); continue; }
        if (!wp_trash_post($id)) { WP_CLI::error("Could not trash $id"); }
        $stats['trashed']++;
        $log['trashed'][] = ['id' => $id, 'title' => $legacy['title']];
        WP_CLI::log("TRASHED legacy $id «{$legacy['title']}»");
    }
}

if (!$dry && ($log['attachments_created'] || $log['posts'] || $log['trashed'] || $log['conflicts'])) {
    wp_mkdir_p($root . 'data/demo-projects/logs');
    $log['finished_at'] = gmdate('c');
    $log['stats'] = $stats;
    $file = $root . 'data/demo-projects/logs/import-' . gmdate('Ymd-His') . '.json';
    file_put_contents($file, wp_json_encode($log, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    WP_CLI::log('Log: ' . $file);
}
$summary = sprintf('%d cases: %d created, %d updated, %d unchanged; images: %d created, %d reused; legacy trashed: %d; conflicts: %d.', count($plan), $stats['created'], $stats['updated'], $stats['unchanged'], $stats['images_created'], $stats['images_reused'], $stats['trashed'], $stats['conflicts']);
if ($stats['conflicts']) { WP_CLI::warning('Conflicts: ' . implode(' | ', $log['conflicts'])); }
WP_CLI::success(($dry ? 'Dry run; no changes made. ' : '') . $summary);
