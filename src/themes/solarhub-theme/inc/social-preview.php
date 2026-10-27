<?php
/** Optional compatibility page linking to an independently configured social simulator. */

defined( 'ABSPATH' ) || exit;

const SH_SOCIAL_SLUG = 'social-preview';

add_action( 'init', function () {
	add_rewrite_rule( '^' . SH_SOCIAL_SLUG . '/?$', 'index.php?sh_social_preview=1', 'top' );
} );

/** Stored rewrite rules are cached in the database: refresh them once if this route is not in them yet. */
add_action( 'wp_loaded', function () {
	$rules = get_option( 'rewrite_rules' );
	if ( is_array( $rules ) && $rules && ! isset( $rules[ '^' . SH_SOCIAL_SLUG . '/?$' ] ) ) {
		flush_rewrite_rules( false );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'sh_social_preview';
	return $vars;
} );

function sh_is_social_preview() {
	return (bool) get_query_var( 'sh_social_preview' );
}

add_filter( 'template_include', function ( $template ) {
	return sh_is_social_preview() ? get_template_directory() . '/social-preview.php' : $template;
}, 98 );

add_filter( 'redirect_canonical', function ( $redirect ) {
	return sh_is_social_preview() ? false : $redirect;
} );

add_filter( 'pre_get_document_title', function ( $title ) {
	return sh_is_social_preview() ? 'Social Content Preview' : $title;
} );

add_filter( 'wp_robots', function ( $robots ) {
	if ( sh_is_social_preview() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

/** Optional HTTP(S) address, supplied by the website configuration. */
function sh_simulator_url() {
    $value = $GLOBALS['sh_env']['SIMULATOR_URL'] ?? getenv('SIMULATOR_URL') ?: '';
    $value = trim((string) $value);
    if (!$value || !in_array(strtolower((string) wp_parse_url($value, PHP_URL_SCHEME)), array('http', 'https'), true)) {
        return '';
    }
    return esc_url_raw($value, array('http', 'https'));
}
