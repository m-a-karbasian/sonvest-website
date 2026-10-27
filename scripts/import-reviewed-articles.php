<?php
/** Run ONLY via WordPress WP-CLI: wp eval-file scripts/import-reviewed-articles.php dry-run|import USER_ID */
if (!defined('WP_CLI') || !WP_CLI) { fwrite(STDERR, "Run via WP-CLI.\n"); exit(1); }
$mode = $args[0] ?? 'dry-run';
$author = (int) ($args[1] ?? 0);
if (!in_array($mode, ['dry-run', 'import'], true)) { WP_CLI::error('Mode must be dry-run or import.'); }
if (!$author || !get_user_by('id', $author) || !user_can($author, 'edit_posts')) { WP_CLI::error('Supply an existing author USER_ID with edit_posts capability.'); }
$root = dirname(__DIR__) . '/';
$base = $root . 'data/articles/';
$manifest = json_decode(file_get_contents($base . 'manifest.json'), true);
if (!is_array($manifest) || ($manifest['schema_version'] ?? null) !== 1 || count($manifest['articles'] ?? []) !== 5) { WP_CLI::error('Invalid manifest.'); }
$all_stati = array_keys(get_post_stati());
$plan = []; $seen = []; $cover_hashes = []; $needs_upload = false;
foreach ($manifest['articles'] as $a) {
    $key = $a['key'];
    if (!preg_match('/^[a-z0-9-]+$/', $key) || isset($seen[$key])) { WP_CLI::error('Invalid/duplicate article key.'); }
    $seen[$key] = true;
    $file = $base . 'content/' . $key . '.html';
    if (!is_file($file) || hash_file('sha256', $file) !== ($a['content_sha256'] ?? '')) { WP_CLI::error('Missing or changed content: ' . $key); }
    $content = file_get_contents($file);
    if (preg_match('~<(?:html|head|body|h1|script)\b~i', $content)) { WP_CLI::error('Invalid content wrapper: ' . $key); }
    $exists = get_posts(['post_type'=>'post','post_status'=>$all_stati,'meta_key'=>'_sh_import_source_key','meta_value'=>$key,'numberposts'=>-1,'suppress_filters'=>true]);
    if (count($exists) > 1) { WP_CLI::error('Multiple existing posts have source key: ' . $key); }
    $existing = $exists ? $exists[0] : null;
    if (!$existing && get_page_by_path($key, OBJECT, ['post','page'])) { WP_CLI::error('Slug collision: ' . $key); }
    $sources = [];
    foreach ($a['sources'] as $source_id) {
        $s = $manifest['sources'][$source_id] ?? null;
        if (!$s || !filter_var($s['url'], FILTER_VALIDATE_URL)) { WP_CLI::error('Invalid source for: ' . $key); }
        $sources[] = $s['title'] . ' | ' . $s['url'];
    }
    // Featured image (optional): the file must match its manifest hash, type and dimensions. Attachments are
    // found again by image hash, so reruns never create a second copy of the same cover.
    $cover = null;
    if (isset($a['featured_image'])) {
        $fi = $a['featured_image'];
        $path = $root . ($fi['file'] ?? '');
        if (!preg_match('~^media/article-covers/[a-z0-9-]+\.webp$~', $fi['file'] ?? '') || !is_file($path) || hash_file('sha256', $path) !== ($fi['sha256'] ?? '')) { WP_CLI::error('Missing or changed cover image: ' . $key); }
        $size = @getimagesize($path);
        if (!$size || 'image/webp' !== $size['mime'] || $size[0] !== (int) ($fi['width'] ?? 0) || $size[1] !== (int) ($fi['height'] ?? 0) || '' === trim($fi['alt'] ?? '')) { WP_CLI::error('Invalid cover metadata: ' . $key); }
        if (isset($cover_hashes[$fi['sha256']])) { WP_CLI::error('Duplicate cover image: ' . $key . ' and ' . $cover_hashes[$fi['sha256']]); }
        $cover_hashes[$fi['sha256']] = $key;
        $att = get_posts(['post_type'=>'attachment','post_status'=>$all_stati,'meta_key'=>'_sh_import_image_sha256','meta_value'=>$fi['sha256'],'numberposts'=>-1,'fields'=>'ids','suppress_filters'=>true]);
        if (count($att) > 1) { WP_CLI::error('Multiple attachments have the cover hash of: ' . $key); }
        $cover = ['meta'=>$fi, 'path'=>$path, 'attachment'=>$att ? (int) $att[0] : 0];
        $needs_upload = $needs_upload || !$att;
    }
    $plan[] = [$a, $content, $existing, $sources, $cover];
}
// Without WebP support WordPress stores only the full-size file: no responsive sizes or srcset.
if ($needs_upload && !wp_image_editor_supports(['mime_type'=>'image/webp'])) {
    $msg = 'The PHP image editor cannot process WebP, so no responsive sizes would be generated. Enable the PHP gd extension (scripts\hub.cmd loads it automatically when it is bundled).';
    $mode === 'import' ? WP_CLI::error($msg) : WP_CLI::warning($msg);
}

/**
 * What to do with the cover of a post: [action, message]. Actions: set, ok, skip. A featured image chosen
 * by an editor, or a cover removed after import, is never replaced.
 */
function sh_import_cover_decision($post, $cover) {
    if ('trash' === $post->post_status) { return ['skip', 'article is in the trash; cover not added']; }
    $thumb = (int) get_post_thumbnail_id($post);
    if ($thumb && $thumb === $cover['attachment']) { return ['ok', 'cover already set (attachment ' . $thumb . ')']; }
    if ($thumb) {
        $imported = get_post_meta($thumb, '_sh_import_cover_key', true);
        return ['skip', 'CONFLICT: featured image ' . $thumb . ' ' . ($imported ? 'is an earlier package cover' : 'was chosen manually') . '; package cover not applied, review manually'];
    }
    if (get_post_meta($post->ID, '_sh_import_cover_sha256', true)) { return ['skip', 'cover was removed after import; not added again']; }
    return ['set', 'missing cover'];
}

/** Imports the cover into the Media Library once (WordPress generates the responsive sizes). Returns the attachment ID. */
function sh_import_cover_attachment($a, &$cover, $parent, $author) {
    if ($cover['attachment']) { return $cover['attachment']; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $fi = $cover['meta'];
    $tmp = wp_tempnam(basename($fi['file']));
    copy($cover['path'], $tmp); // sideloading moves the file; the package copy stays in place
    $previous = get_current_user_id();
    wp_set_current_user($author);
    $id = media_handle_sideload(['name'=>basename($fi['file']), 'tmp_name'=>$tmp], $parent, $fi['alt'], [
        'post_name'=>$a['key'] . '-cover', // the article itself uses the plain key as its slug
        'post_content'=>$fi['description'] ?? '',
    ]);
    wp_set_current_user($previous);
    if (is_wp_error($id)) { @unlink($tmp); WP_CLI::error('Cover import failed for ' . $a['key'] . ': ' . $id->get_error_message()); }
    update_post_meta($id, '_wp_attachment_image_alt', wp_slash($fi['alt']));
    update_post_meta($id, '_sh_import_cover_key', $a['key']);
    update_post_meta($id, '_sh_import_image_sha256', $fi['sha256']);
    $sizes = count(wp_get_attachment_metadata($id)['sizes'] ?? []);
    WP_CLI::log('  IMPORTED COVER ' . $id . ' ' . basename($fi['file']) . ' (' . $sizes . ' generated sizes)');
    return $cover['attachment'] = (int) $id;
}

function sh_import_apply_cover($post, $a, &$cover, $mode, $author, &$stats) {
    [$action, $message] = sh_import_cover_decision($post, $cover);
    if ('set' !== $action) {
        $stats[$action]++;
        WP_CLI::log('  COVER ' . strtoupper($action) . ' ' . $post->ID . ' ' . $a['key'] . ': ' . $message);
        if (0 === strpos($message, 'CONFLICT')) { $stats['conflicts'][] = $post->ID . ' ' . $a['key']; }
        return;
    }
    if ('dry-run' === $mode) {
        $stats['set']++;
        WP_CLI::log('  WOULD ' . ($cover['attachment'] ? 'SET COVER (attachment ' . $cover['attachment'] . ')' : 'IMPORT AND SET COVER') . ' ' . $a['key']);
        return;
    }
    $created = !$cover['attachment'];
    $att = sh_import_cover_attachment($a, $cover, $post->ID, $author);
    $stats['media'] += $created ? 1 : 0;
    set_post_thumbnail($post->ID, $att); // featured image only: text, status and dates are not touched
    update_post_meta($post->ID, '_sh_import_cover_sha256', $cover['meta']['sha256']);
    $stats['set']++;
    WP_CLI::log('  COVER SET ' . $post->ID . ' ' . $a['key'] . ' (attachment ' . $att . ')');
}

// Complete preflight above before any writes. Never change an existing article's text or status, including trash;
// only a missing featured image is added.
$created = 0;
$stats = ['set'=>0, 'ok'=>0, 'skip'=>0, 'media'=>0, 'conflicts'=>[]];
foreach ($plan as [$a, $content, $existing, $sources, $cover]) {
    if ($existing) {
        $changed = get_post_meta($existing->ID, '_sh_import_content_sha256', true) !== $a['content_sha256'];
        WP_CLI::log('SKIP ' . $existing->ID . ' ' . $a['key'] . ($changed ? ' (package differs; manual review required)' : ' (already imported; edits preserved)'));
        if ($cover) { sh_import_apply_cover($existing, $a, $cover, $mode, $author, $stats); }
        continue;
    }
    if ($mode === 'dry-run') {
        WP_CLI::log('WOULD CREATE DRAFT ' . $a['key']);
        if ($cover) { $stats['set']++; WP_CLI::log('  WOULD ' . ($cover['attachment'] ? 'SET COVER (attachment ' . $cover['attachment'] . ')' : 'IMPORT AND SET COVER') . ' ' . $a['key']); }
        continue;
    }
    $term = get_term_by('slug', $a['category'][0], 'category');
    if (!$term) {
        $term_result = wp_insert_term($a['category'][1], 'category', ['slug'=>$a['category'][0]]);
        if (is_wp_error($term_result)) { WP_CLI::error($term_result->get_error_message()); }
        $term_id = (int)$term_result['term_id'];
    } else { $term_id = (int)$term->term_id; }
    $id = wp_insert_post(wp_slash([
        'post_type'=>'post', 'post_status'=>'draft', 'post_name'=>$a['key'],
        'post_title'=>$a['title'], 'post_excerpt'=>$a['excerpt'], 'post_content'=>wp_kses_post($content),
        'post_author'=>$author, 'post_category'=>[$term_id],
        'meta_input'=>[
            '_sh_import_source_key'=>$a['key'],
            '_sh_import_content_sha256'=>$a['content_sha256'],
            '_sh_import_package'=>$manifest['package'],
            '_sh_sources'=>implode("\n", $sources),
            '_sh_editor_note'=>'Source-linked editorial rewrite checked 2026-10-22. No engineering sign-off or legal review is claimed. Verify rendering and actual author before publication.'
        ]
    ]), true);
    if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
    $created++;
    WP_CLI::log('CREATED ' . $id . ' ' . $a['key'] . ' ' . add_query_arg(['p'=>$id,'preview'=>'true'], home_url('/')));
    if ($cover) { sh_import_apply_cover(get_post($id), $a, $cover, $mode, $author, $stats); }
}
$covers = sprintf(' Covers: %d %s, %d already set, %d skipped, %d media attachments created.', $stats['set'], $mode === 'dry-run' ? 'would be set' : 'set', $stats['ok'], $stats['skip'], $stats['media']);
if ($stats['conflicts']) { WP_CLI::warning('Featured-image conflicts left unchanged: ' . implode(', ', $stats['conflicts'])); }
WP_CLI::success(($mode === 'dry-run' ? 'Dry-run complete; no changes made.' : 'Created ' . $created . ' drafts. Existing article text and status were never changed.') . $covers);
