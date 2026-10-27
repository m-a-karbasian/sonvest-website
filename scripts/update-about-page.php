<?php
/** Run ONLY via WordPress WP-CLI: wp eval-file scripts/update-about-page.php dry-run|apply [force] */
// Updates the existing «درباره ما» page (sh_pages['about']) in place from
// src/plugins/solarhub-core/data/pages/about.html. Never creates a page; title, slug, status, template and
// other meta are not touched. A content change made in wp-admin after the last apply is reported as a
// CONFLICT and left alone unless "force" is given. The replaced content is saved as a revision first.
if (!defined('WP_CLI') || !WP_CLI) { fwrite(STDERR, "Run via WP-CLI.\n"); exit(1); }
$mode = $args[0] ?? 'dry-run';
$force = in_array('force', $args, true);
if (!in_array($mode, ['dry-run', 'apply'], true)) { WP_CLI::error('Mode must be dry-run or apply.'); }
if (!function_exists('sh_about_page_content')) { WP_CLI::error('solarhub-core is not active.'); }

$id = sh_page_id('about');
$page = $id ? get_post($id) : null;
if (!$page || 'page' !== $page->post_type || 'trash' === $page->post_status) { WP_CLI::error('The «درباره ما» page (sh_pages[about]) was not found; run setup first. No page was created.'); }

$admin = get_users(['role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID']);
if (!$admin) { WP_CLI::error('No administrator account found.'); }
wp_set_current_user((int) $admin[0]); // ids, classes and <bdi> are saved as an administrator would save them

$new = sh_about_page_content();
if ('' === trim($new) || false !== strpos($new, '{{')) { WP_CLI::error('Content file is missing or has unresolved placeholders.'); }
$current_hash = hash('sha256', $page->post_content);
$applied_hash = get_post_meta($id, '_sh_content_sha256', true);
$label = $id . ' ' . get_permalink($id);

if ($page->post_content === $new) {
    WP_CLI::success('UNCHANGED ' . $label . ' (already up to date).');
    return;
}
if ($applied_hash && $applied_hash !== $current_hash && !$force) {
    WP_CLI::warning('CONFLICT ' . $label . ': the page was edited after the last update; left unchanged. Review the edit, then rerun with "force" to replace it.');
    return;
}
if ('dry-run' === $mode) {
    WP_CLI::success('WOULD UPDATE ' . $label . ' (' . strlen($page->post_content) . ' -> ' . strlen($new) . ' bytes). Dry-run; no changes made.');
    return;
}
wp_save_post_revision($id); // keep the content being replaced (WordPress only revisions the new state on update)
$result = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $new]), true);
if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
clean_post_cache($id);
$saved = get_post($id)->post_content;
if ($saved !== $new) { WP_CLI::error('Saved content differs from the source (filtered on save).'); }
update_post_meta($id, '_sh_content_source', 'data/pages/about.html');
update_post_meta($id, '_sh_content_sha256', hash('sha256', $saved));
WP_CLI::success('UPDATED ' . $label . '. The replaced content is kept as a WordPress revision.');
