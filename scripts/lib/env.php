<?php
/**
 * Reads the project's .env file and fills in defaults.
 * Shared by scripts/hub.php and the generated .site/wordpress/wp-config.php, so both see the same settings.
 * Real environment variables override .env values.
 */

function sh_env_defaults() {
	return array(
		'SITE_HOST'            => 'localhost',
		'SITE_PORT'            => '8080',
		'SITE_URL'             => '',
		'SITE_TITLE'           => 'SONVEST',
		'SIMULATOR_URL'        => '',
		'DB_HOST'              => '127.0.0.1',
		'DB_PORT'              => '3306',
		'DB_NAME'              => 'sonvest_demo',
		'DB_USER'              => 'root',
		'DB_PASSWORD'          => '',
		'DB_PREFIX'            => 'wp_',
		'WP_ADMIN_USER'        => 'admin',
		'WP_ADMIN_PASSWORD'    => '',
		'WP_ADMIN_EMAIL'       => 'admin@example.com',
		'WP_VERSION'           => '7.1.3',
		'WP_LOCALE'            => 'fa_IR',
		'WC_VERSION'           => '11.2.1',
		'WP_DEBUG'             => 'true',
		'WP_DIR'               => '.site/wordpress',
		'SUPPLIER_CATALOG_DIR' => 'data/supplier-catalog/Noursun-Catalog-1405-07-22',
		'MEDIA_DIR'            => 'media/sonvest-catalog',
		'SNAPSHOT_DIR'         => 'data/snapshot',
		'MYSQL_BIN_DIR'        => '',
	);
}

function sh_env_parse( $file ) {
	$out = array();
	if ( ! is_file( $file ) ) {
		return $out;
	}
	foreach ( file( $file, FILE_IGNORE_NEW_LINES ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '#' === $line[0] || false === strpos( $line, '=' ) ) {
			continue;
		}
		list( $key, $value ) = array_map( 'trim', explode( '=', $line, 2 ) );
		if ( strlen( $value ) >= 2 && ( '"' === $value[0] || "'" === $value[0] ) && substr( $value, -1 ) === $value[0] ) {
			$value = substr( $value, 1, -1 );
		}
		$out[ $key ] = $value;
	}
	return $out;
}

/** Project paths in .env are relative to the project root; absolute paths are used as given. */
function sh_env_path( $root, $path ) {
	return preg_match( '~^([A-Za-z]:)?[\\\\/]~', $path ) ? $path : $root . '/' . $path;
}

function sh_env_load( $root ) {
	$env = array_merge( sh_env_defaults(), sh_env_parse( $root . '/.env' ) );
	foreach ( array_keys( $env ) as $key ) {
		$real = getenv( $key );
		if ( false !== $real && '' !== $real ) {
			$env[ $key ] = $real;
		}
	}
	if ( '' === $env['SITE_URL'] ) {
		$env['SITE_URL'] = 'http://' . $env['SITE_HOST'] . ':' . $env['SITE_PORT'];
	}
	$env['SITE_URL'] = rtrim( $env['SITE_URL'], '/' );
	return $env;
}
