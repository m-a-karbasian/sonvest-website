<?php
/** First-run demo content. Run using the repository's WP-CLI wrapper. */
if (!defined('WP_CLI') || !WP_CLI) { exit(1); }
$root = dirname(__DIR__);
// Remove only the core-generated sample article on a newly installed demo database.
if ('fresh' === ($args[0] ?? '')) {
    $sample = get_page_by_path('hello-world', OBJECT, 'post');
    if ($sample && $sample->post_title === 'Hello world!') { wp_delete_post($sample->ID, true); }
}

$admins = get_users(array('role'=>'administrator', 'number'=>1, 'fields'=>'ID'));
if (!$admins) { WP_CLI::error('No administrator exists.'); }
wp_set_current_user((int) $admins[0]);
WP_CLI::runcommand('sh-articles setup', array('exit_error'=>true, 'launch'=>false));
WP_CLI::runcommand('eval-file ' . escapeshellarg($root . '/scripts/import-reviewed-articles.php') . ' import ' . (int) $admins[0], array('exit_error'=>true, 'launch'=>false));
// Publish only the five explicitly reviewed demo articles; never publish unrelated drafts.
$manifest = json_decode(file_get_contents($root . '/data/articles/manifest.json'), true);
foreach ($manifest['articles'] as $article) {
    if (get_option('sh_export_content_initialized')) { continue; } // Preserve later editorial status changes.
    $posts = get_posts(array('post_type'=>'post', 'post_status'=>'draft', 'numberposts'=>-1,
        'meta_key'=>'_sh_import_source_key', 'meta_value'=>$article['key']));
    foreach ($posts as $post) { wp_update_post(array('ID'=>$post->ID, 'post_status'=>'publish')); }
}
WP_CLI::runcommand('eval-file ' . escapeshellarg($root . '/scripts/update-about-page.php') . ' apply', array('exit_error'=>true, 'launch'=>false));
WP_CLI::runcommand('eval-file ' . escapeshellarg($root . '/scripts/import-product-illustrations.php') . ' import', array('exit_error'=>true, 'launch'=>false));
// Call the importer directly: nested WP-CLI parsing of quoted --dir values differs on Windows.
$package = sh_supplement_load($root . '/media/product-image-completion-1405-07-29', $root . '/data/image-supplement/1405-07-29');
if (is_wp_error($package)) { WP_CLI::error($package->get_error_message()); }
list($rows, $stats, $log) = sh_supplement_import($package, false);
foreach ($rows as $row) {
    if ($row['action'] === 'fail') { WP_CLI::error('Supplementary image failed: ' . $row['sku'] . ' / ' . $row['reason']); }
}
WP_CLI::log('Supplementary image results: ' . wp_json_encode($stats));
WP_CLI::success('Reviewed articles, covers, about page, category illustrations and supplementary product images initialized.');
