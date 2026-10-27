<?php
// Router for PHP's built-in server: serve real files/dirs, send everything else to WordPress.
$root = $_SERVER['DOCUMENT_ROOT'];
$path = urldecode( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
if ( '/' !== $path && file_exists( $root . $path ) ) {
	// The built-in server ignores Range requests, which browsers need to play and seek video and audio.
	if ( is_file( $root . $path ) && preg_match( '/\.(mp4|m4v|webm|mov|ogv|mp3|m4a)$/i', $path ) ) {
		require __DIR__ . '/lib/serve.php';
		sh_serve_file( $root . $path, 'public, max-age=0' );
		return true;
	}
	return false;
}
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
chdir( $root );
require $root . '/index.php';
