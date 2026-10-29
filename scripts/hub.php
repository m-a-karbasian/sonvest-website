<?php
/**
 * SolarHub local environment tool. Everything is resolved from the project folder, so the project can live anywhere.
 *
 *   php scripts/hub.php doctor              check PHP, database server, links and optional tools
 *   php scripts/hub.php setup [--fresh]     download WordPress + WooCommerce into .site/, create the database,
 *                                           build fresh synthetic demo data (no database snapshot is distributed)
 *   php scripts/hub.php run [--no-browser]  start the website (built-in PHP server) at SITE_URL (run-website.bat)
 *   php scripts/hub.php wp <args>           run WP-CLI against the local site
 *   php scripts/hub.php snapshot            save the current database and uploads to data/snapshot/
 *
 * The setup.* and run.* files in the project root are thin wrappers around this script.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

define( 'ROOT', str_replace( '\\', '/', dirname( __DIR__ ) ) );
define( 'IS_WIN', DIRECTORY_SEPARATOR === '\\' );
require __DIR__ . '/lib/env.php';

if ( ! is_file( ROOT . '/.env' ) && is_file( ROOT . '/.env.example' ) ) {
	copy( ROOT . '/.env.example', ROOT . '/.env' );
	say( 'Created .env from .env.example. Review it, then run this again if anything needs changing.' );
}
$ENV = sh_env_load( ROOT );
define( 'WP_DIR', str_replace( '\\', '/', sh_env_path( ROOT, $ENV['WP_DIR'] ) ) );
define( 'WP_CLI', ROOT . '/scripts/bin/wp-cli.phar' );

$args = array_slice( $argv, 1 );
$cmd  = array_shift( $args ) ?? 'help';
$opts = array_filter( $args, fn( $a ) => strpos( $a, '--' ) === 0 );

switch ( $cmd ) {
	case 'doctor':
		exit( doctor( $ENV ) ? 0 : 1 );
	case 'setup':
		setup( $ENV, in_array( '--fresh', $opts, true ) );
		exit( 0 );
	case 'run':
		run( $ENV, ! in_array( '--no-browser', $opts, true ) );
		exit( 0 );
	case 'wp':
		mysql_on_path( $ENV );
		exit( wp( $args, false ) );
	case 'snapshot':
		snapshot( $ENV );
		exit( 0 );
	default:
		echo implode( "\n", array_slice( file( __FILE__, FILE_IGNORE_NEW_LINES ), 2, 10 ) ) . "\n";
		exit( 'help' === $cmd ? 0 : 1 );
}

/* ------------------------------------------------------------------------- */

function say( $msg ) {
	fwrite( STDOUT, $msg . PHP_EOL );
}

function fail( $msg ) {
	fwrite( STDERR, PHP_EOL . 'ERROR: ' . $msg . PHP_EOL );
	exit( 1 );
}

function step( $msg ) {
	say( PHP_EOL . '== ' . $msg );
}

/** Folder with mysqld/mysql/mysqldump: MYSQL_BIN_DIR, else a standard XAMPP install, else none (use PATH). */
function mysql_bin_dir( $env ) {
	if ( '' !== $env['MYSQL_BIN_DIR'] ) {
		return rtrim( str_replace( '\\', '/', $env['MYSQL_BIN_DIR'] ), '/' );
	}
	if ( IS_WIN && is_file( 'C:/xampp/mysql/bin/mysqld.exe' ) ) {
		return 'C:/xampp/mysql/bin';
	}
	return '';
}

function mysql_on_path( $env ) {
	$dir = mysql_bin_dir( $env );
	if ( $dir ) {
		putenv( 'PATH=' . str_replace( '/', DIRECTORY_SEPARATOR, $dir ) . PATH_SEPARATOR . getenv( 'PATH' ) );
	}
}

function q( $s ) {
	return IS_WIN ? '"' . str_replace( '/', '\\', $s ) . '"' : escapeshellarg( $s );
}

/** True when the zip extension is loaded or can be loaded with -d extension=zip (bundled but disabled in XAMPP). */
function zip_available() {
	return extension_loaded( 'zip' ) || is_file( ini_get( 'extension_dir' ) . '/' . ( IS_WIN ? 'php_zip.dll' : 'zip.so' ) )
		|| is_file( dirname( PHP_BINARY ) . '/ext/php_zip.dll' );
}

/** True when gd can be loaded with -d extension=gd (bundled but disabled in XAMPP); WordPress needs it for image sizes. */
function gd_available() {
	$dll = IS_WIN ? 'php_gd.dll' : 'gd.so';
	return ! extension_loaded( 'gd' ) && ( is_file( ini_get( 'extension_dir' ) . '/' . $dll ) || is_file( dirname( PHP_BINARY ) . '/ext/' . $dll ) );
}

/** Runs WP-CLI with the PHP that runs this script. Returns the exit code, or the output when $capture. */
function wp( array $args, $capture = false ) {
	$ini = ( ! extension_loaded( 'zip' ) && zip_available() ? ' -d extension=zip' : '' ) . ( gd_available() ? ' -d extension=gd' : '' );
	$cmd = q( PHP_BINARY ) . $ini . ' ' . q( WP_CLI ) . ' --path=' . q( WP_DIR );
	foreach ( $args as $a ) {
		$cmd .= ' ' . ( preg_match( '~^[\w./:=,@%+-]+$~', $a ) ? $a : escapeshellarg( $a ) );
	}
	if ( $capture ) {
		exec( $cmd . ( IS_WIN ? ' 2>NUL' : ' 2>/dev/null' ), $out, $code );
		return 0 === $code ? trim( implode( "\n", $out ) ) : null;
	}
	passthru( $cmd, $code );
	return $code;
}

function wp_or_fail( array $args ) {
	if ( 0 !== wp( $args ) ) {
		fail( 'WP-CLI command failed; inspect the command error above (arguments withheld).' );
	}
}

/* --- database --------------------------------------------------------- */

function db_connect( $env, $with_db = false ) {
	mysqli_report( MYSQLI_REPORT_OFF );
	$db = @mysqli_init();
	@$db->options( MYSQLI_OPT_CONNECT_TIMEOUT, 3 );
	$ok = @$db->real_connect( $env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $with_db ? $env['DB_NAME'] : null, (int) $env['DB_PORT'] );
	if ( ! $ok ) {
		return null;
	}
	$db->set_charset( 'utf8mb4' );
	return $db;
}

/** Makes sure the database server answers; on Windows, starts a local MariaDB/MySQL from MYSQL_BIN_DIR if needed. */
function ensure_db_server( $env ) {
	if ( db_connect( $env ) ) {
		return;
	}
	$dir    = mysql_bin_dir( $env );
	$mysqld = $dir . '/mysqld' . ( IS_WIN ? '.exe' : '' );
	if ( IS_WIN && $dir && is_file( $mysqld ) ) {
		say( "Database server not reachable at {$env['DB_HOST']}:{$env['DB_PORT']}; starting $mysqld ..." );
		$ini  = is_file( $dir . '/my.ini' ) ? ' --defaults-file=' . q( $dir . '/my.ini' ) : '';
		pclose( popen( 'start "SolarHub database" /MIN ' . q( $mysqld ) . $ini . ' --standalone --console', 'r' ) );
		for ( $i = 0; $i < 30; $i++ ) {
			sleep( 1 );
			if ( db_connect( $env ) ) {
				say( 'Database server started (close its window to stop it).' );
				return;
			}
		}
	}
	fail( "Cannot connect to the database server at {$env['DB_HOST']}:{$env['DB_PORT']} as '{$env['DB_USER']}'.\n"
		. "Start MariaDB/MySQL (for XAMPP: XAMPP Control Panel > MySQL > Start), or set MYSQL_BIN_DIR in .env so it can be started\n"
		. 'automatically, and check DB_HOST, DB_PORT, DB_USER and DB_PASSWORD in .env.' );
}

function db_installed( $env ) {
	$db = db_connect( $env, true );
	if ( ! $db ) {
		return false;
	}
	$r = $db->query( "SHOW TABLES LIKE '" . $db->real_escape_string( $env['DB_PREFIX'] ) . "options'" );
	return $r && $r->num_rows > 0;
}

function db_option( $env, $name ) {
	$db = db_connect( $env, true );
	$r  = $db ? $db->query( "SELECT option_value FROM `{$env['DB_PREFIX']}options` WHERE option_name = '" . $db->real_escape_string( $name ) . "'" ) : null;
	$row = $r ? $r->fetch_row() : null;
	return $row ? $row[0] : null;
}

/** Imports a mysqldump file statement by statement (no mysql client binary needed). */
function db_import( $env, $file ) {
	$db = db_connect( $env, true );
	$fh = fopen( $file, 'rb' );
	$sql = '';
	$n   = 0;
	while ( ( $line = fgets( $fh ) ) !== false ) {
		$t = rtrim( $line );
		if ( '' === $sql && ( '' === $t || strpos( $t, '--' ) === 0 ) ) {
			continue;
		}
		$sql .= $line;
		if ( substr( $t, -1 ) === ';' ) {
			if ( ! $db->query( $sql ) ) {
				fail( 'SQL import failed: ' . $db->error . "\n" . substr( $sql, 0, 300 ) );
			}
			$sql = '';
			$n++;
		}
	}
	fclose( $fh );
	say( "Imported $n SQL statements." );
}

/* --- files and links ---------------------------------------------------- */

function same_path( $a, $b ) {
	$a = realpath( $a );
	$b = realpath( $b );
	return $a && $b && strtolower( $a ) === strtolower( $b );
}

/** Creates or repairs a directory link (junction on Windows, symlink elsewhere). Never deletes a real folder. */
function ensure_link( $link, $target ) {
	if ( ! is_dir( $target ) ) {
		fail( "Missing project folder: $target" );
	}
	if ( same_path( $link, $target ) ) {
		return;
	}
	// PHP on Windows reports junctions as neither links nor folders, so compare resolved paths instead.
	$real   = realpath( $link );
	$parent = realpath( dirname( $link ) );
	if ( $real && $parent && strtolower( $real ) === strtolower( $parent . DIRECTORY_SEPARATOR . basename( $link ) ) ) {
		fail( "$link is a real folder, not a link. Move it away, then run setup again." );
	}
	if ( $real || is_link( $link ) || @readlink( $link ) ) { // A stale link, e.g. after the project folder was moved.
		IS_WIN ? @rmdir( $link ) : @unlink( $link );
	}
	if ( ! is_dir( dirname( $link ) ) ) {
		mkdir( dirname( $link ), 0777, true );
	}
	if ( IS_WIN ) {
		exec( 'mklink /J ' . q( $link ) . ' ' . q( $target ) . ' >NUL', $o, $code );
	} else {
		$code = symlink( $target, $link ) ? 0 : 1;
	}
	if ( 0 !== $code || ! same_path( $link, $target ) ) {
		fail( "Could not link $link -> $target" );
	}
	say( 'Linked ' . substr( $link, strlen( ROOT ) + 1 ) . ' -> ' . substr( $target, strlen( ROOT ) + 1 ) );
}

function ensure_links( $env ) {
	$content = WP_DIR . '/wp-content';
	ensure_link( $content . '/plugins/solarhub-core', ROOT . '/src/plugins/solarhub-core' );
	ensure_link( $content . '/themes/solarhub-theme', ROOT . '/src/themes/solarhub-theme' );
	ensure_link( $content . '/uploads/sonvest-catalog', str_replace( '\\', '/', sh_env_path( ROOT, $env['MEDIA_DIR'] ) ) );
}

function copy_tree( $from, $to ) {
	$n  = 0;
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
	foreach ( $it as $item ) {
		$dest = $to . '/' . str_replace( '\\', '/', substr( $item->getPathname(), strlen( $from ) + 1 ) );
		if ( $item->isDir() ) {
			is_dir( $dest ) || mkdir( $dest, 0777, true );
		} elseif ( ! is_file( $dest ) ) {
			copy( $item->getPathname(), $dest );
			$n++;
		}
	}
	return $n;
}

function rm_tree( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $item ) {
		$item->isDir() && ! $item->isLink() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
	rmdir( $dir );
}

/** wp-config.php reads .env at runtime, so it never needs editing; salts are generated once per machine. */
function write_wp_config( $env ) {
	$salts = dirname( WP_DIR ) . '/salts.php';
	if ( ! is_file( $salts ) ) {
		$php = "<?php\n// Generated once per machine by scripts/hub.php. Not part of the project; do not share.\n";
		foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as $k ) {
			$php .= "define( '$k', '" . bin2hex( random_bytes( 32 ) ) . "' );\n";
		}
		file_put_contents( $salts, $php );
	}
	$rel_root = rel_path( WP_DIR, ROOT );
	$config   = <<<PHP
<?php
// Generated by scripts/hub.php. Settings come from the project's .env file; edit .env, not this file.
\$sh_root = realpath( __DIR__ . '/$rel_root' );
require \$sh_root . '/scripts/lib/env.php';
\$sh_env = sh_env_load( \$sh_root );

define( 'DB_NAME', \$sh_env['DB_NAME'] );
define( 'DB_USER', \$sh_env['DB_USER'] );
define( 'DB_PASSWORD', \$sh_env['DB_PASSWORD'] );
define( 'DB_HOST', \$sh_env['DB_HOST'] . ':' . \$sh_env['DB_PORT'] );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
\$table_prefix = \$sh_env['DB_PREFIX'];

require __DIR__ . '/../salts.php';

define( 'WP_HOME', \$sh_env['SITE_URL'] );
define( 'WP_SITEURL', \$sh_env['SITE_URL'] );
// Supplier catalog folder used by `wp sh-catalog import` and the admin import page.
define( 'SH_SUPPLIER_CATALOG_DIR', sh_env_path( \$sh_root, \$sh_env['SUPPLIER_CATALOG_DIR'] ) );

define( 'WP_DEBUG', filter_var( \$sh_env['WP_DEBUG'], FILTER_VALIDATE_BOOLEAN ) );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISABLE_WP_CRON', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';

PHP;
	file_put_contents( WP_DIR . '/wp-config.php', $config );
}

function rel_path( $from, $to ) {
	$f = explode( '/', trim( str_replace( '\\', '/', $from ), '/' ) );
	$t = explode( '/', trim( str_replace( '\\', '/', $to ), '/' ) );
	while ( $f && $t && strtolower( $f[0] ) === strtolower( $t[0] ) ) {
		array_shift( $f );
		array_shift( $t );
	}
	return implode( '/', array_merge( array_fill( 0, count( $f ), '..' ), $t ) ) ?: '.';
}

/** Rewrites stored URLs when SITE_URL changed (other port, other host name). */
function sync_site_url( $env ) {
	$old = rtrim( (string) db_option( $env, 'home' ), '/' );
	if ( $old && $old !== $env['SITE_URL'] ) {
		say( "Site URL changed: $old -> {$env['SITE_URL']}" );
		wp_or_fail( array( 'search-replace', $old, $env['SITE_URL'], '--all-tables-with-prefix', '--precise', '--report-changed-only' ) );
	}
}

/** WooCommerce stores its approved download folder as an absolute path; point it at this machine's uploads folder. */
function sync_local_paths( $env ) {
	$db    = db_connect( $env, true );
	$table = $env['DB_PREFIX'] . 'wc_product_download_directories';
	$r     = $db ? $db->query( "SHOW TABLES LIKE '" . $db->real_escape_string( $table ) . "'" ) : null;
	if ( ! $r || ! $r->num_rows ) {
		return;
	}
	$url = $db->real_escape_string( 'file://' . WP_DIR . '/wp-content/uploads/woocommerce_uploads/' );
	$db->query( "UPDATE `$table` SET url = '$url' WHERE url LIKE 'file://%/wp-content/uploads/woocommerce_uploads/' AND url <> '$url'" );
	if ( $db->affected_rows > 0 ) {
		say( 'Updated the WooCommerce download folder for this location.' );
	}
}

/* --- commands ------------------------------------------------------------ */

function doctor( $env ) {
	$ok    = true;
	$check = function ( $label, $pass, $hint = '', $required = true ) use ( &$ok ) {
		say( sprintf( '  [%s] %s%s', $pass ? ' OK ' : ( $required ? 'FAIL' : 'warn' ), $label, $pass || '' === $hint ? '' : "\n         -> $hint" ) );
		$ok = $ok && ( $pass || ! $required );
	};
	step( 'Checking requirements' );
	$check( 'PHP ' . PHP_VERSION . ' (' . PHP_BINARY . ')', version_compare( PHP_VERSION, '8.0', '>=' ), 'PHP 8.0 or newer is required (8.2 recommended).' );
	foreach ( array( 'mysqli', 'openssl', 'mbstring', 'curl', 'fileinfo' ) as $ext ) {
		$check( "PHP extension $ext", extension_loaded( $ext ), "Enable extension=$ext in php.ini (" . ( php_ini_loaded_file() ?: 'no php.ini loaded' ) . ').' );
	}
	$check( 'PHP extension zip (loaded or loadable)', zip_available(), 'Needed to unpack WordPress downloads; otherwise the system tar command is used.', false );
	$check( 'WP-CLI (scripts/bin/wp-cli.phar)', is_file( WP_CLI ), 'The file is part of the project; copy it again from the original.' );
	$db = db_connect( $env );
	$mysqld = mysql_bin_dir( $env );
	$check( "Database server {$env['DB_HOST']}:{$env['DB_PORT']}" . ( $db ? ' (' . $db->server_info . ')' : '' ), (bool) $db,
		$mysqld ? "Not running; setup/run will try to start it from $mysqld." : 'Start MariaDB/MySQL or set MYSQL_BIN_DIR in .env.', ! $mysqld );
	$check( 'WordPress files in ' . substr( WP_DIR, strlen( ROOT ) + 1 ), is_file( WP_DIR . '/wp-includes/version.php' ), 'Run setup.', false );
	$check( 'Supplier catalog folder', is_file( sh_env_path( ROOT, $env['SUPPLIER_CATALOG_DIR'] ) . '/products.json' ), 'Needed only to re-import the supplier catalog.', false );
	$check( 'Catalog media (media-manifest.json)', is_file( sh_env_path( ROOT, $env['MEDIA_DIR'] ) . '/media-manifest.json' ), 'Generate it with scripts/prepare_catalog_media.py.', false );
	exec( ( IS_WIN ? 'where python' : 'command -v python3' ) . ( IS_WIN ? ' 2>NUL' : ' 2>/dev/null' ), $py, $pc );
	$check( 'Python 3 (optional: media/brand scripts and checks)', 0 === $pc, 'Install Python 3.9+ only if you need the scripts in scripts/ or tests/.', false );
	return $ok;
}

function setup( $env, $fresh ) {
	if ( ! doctor( $env ) ) {
		fail( 'Fix the failed checks above, then run setup again.' );
	}
	ensure_db_server( $env );
	mysql_on_path( $env );

	if ( '' === $env['WP_ADMIN_PASSWORD'] ) {
		$env['WP_ADMIN_PASSWORD'] = bin2hex( random_bytes( 8 ) );
		$dotenv = file_get_contents( ROOT . '/.env' );
		$dotenv = preg_match( '/^WP_ADMIN_PASSWORD=.*$/m', $dotenv ) ? preg_replace( '/^WP_ADMIN_PASSWORD=.*$/m', 'WP_ADMIN_PASSWORD=' . $env['WP_ADMIN_PASSWORD'], $dotenv ) : $dotenv . "\nWP_ADMIN_PASSWORD=" . $env['WP_ADMIN_PASSWORD'] . "\n";
		file_put_contents( ROOT . '/.env', $dotenv );
		say( 'Generated an admin password and saved it in .env (WP_ADMIN_PASSWORD).' );
	}

	step( "WordPress {$env['WP_VERSION']} in " . substr( WP_DIR, strlen( ROOT ) + 1 ) );
	if ( ! is_file( WP_DIR . '/wp-includes/version.php' ) ) {
		is_dir( WP_DIR ) || mkdir( WP_DIR, 0777, true );
		// The zip package can skip default themes/plugins; without zip support WP-CLI falls back to the tar.gz package.
		wp_or_fail( array_merge( array( 'core', 'download', '--version=' . $env['WP_VERSION'], '--force' ), zip_available() ? array( '--skip-content' ) : array() ) );
	} else {
		say( 'Already downloaded.' );
	}
	foreach ( array( 'plugins', 'themes', 'uploads' ) as $d ) {
		is_dir( WP_DIR . "/wp-content/$d" ) || mkdir( WP_DIR . "/wp-content/$d", 0777, true );
	}
	write_wp_config( $env );
	ensure_links( $env );

	step( "Database '{$env['DB_NAME']}'" );
	$db = db_connect( $env );
	if ( ! $db->query( 'CREATE DATABASE IF NOT EXISTS `' . str_replace( '`', '', $env['DB_NAME'] ) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci' ) ) {
		fail( 'Could not create the database: ' . $db->error );
	}
	$snapshot = sh_env_path( ROOT, $env['SNAPSHOT_DIR'] );
	$build    = false;
	if ( db_installed( $env ) ) {
		say( 'Already contains a WordPress site; leaving its data unchanged.' );
	} else {
		say( 'Installing a new, empty site.' );
		wp_or_fail( array( 'core', 'install', '--url=' . $env['SITE_URL'], '--title=' . $env['SITE_TITLE'], '--admin_user=' . $env['WP_ADMIN_USER'],
			'--admin_password=' . $env['WP_ADMIN_PASSWORD'], '--admin_email=' . $env['WP_ADMIN_EMAIL'], '--skip-email' ) );
		$build = true;
	}
	sync_site_url( $env );
	sync_local_paths( $env );

	step( "WooCommerce {$env['WC_VERSION']} and translations ({$env['WP_LOCALE']})" );
	if ( ! is_file( WP_DIR . '/wp-content/plugins/woocommerce/woocommerce.php' ) ) {
		wp_or_fail( array( 'plugin', 'install', 'woocommerce', '--version=' . $env['WC_VERSION'] ) );
	} else {
		say( 'WooCommerce already installed.' );
	}
	if ( 'en_US' !== $env['WP_LOCALE'] ) {
		wp( array( 'language', 'core', 'install', $env['WP_LOCALE'] ) );
		wp( array( 'language', 'plugin', 'install', 'woocommerce', $env['WP_LOCALE'] ) );
	}

	if ( $build ) {
		step( 'Building the site and demo data (first run only)' );
		wp_or_fail( array( 'site', 'switch-language', $env['WP_LOCALE'] ) );
		wp_or_fail( array( 'option', 'update', 'timezone_string', 'Asia/Tehran' ) );
		wp_or_fail( array( 'rewrite', 'structure', '/%postname%/' ) );
		wp_or_fail( array( 'plugin', 'activate', 'woocommerce' ) );
		wp_or_fail( array( 'plugin', 'activate', 'solarhub-core' ) );
		wp_or_fail( array( 'theme', 'activate', 'solarhub-theme' ) );
		// No double quotes: escapeshellarg() on Windows replaces them.
		wp_or_fail( array( 'eval', '$r = sh_demo_seed(); if ( is_wp_error( $r ) ) { WP_CLI::error( $r->get_error_message() ); } WP_CLI::success( \'Demo data loaded.\' );' ) );
		if ( is_file( sh_env_path( ROOT, $env['SUPPLIER_CATALOG_DIR'] ) . '/products.json' ) ) {
			wp_or_fail( array( 'sh-catalog', 'import' ) );
		}
	}

	if ( $build || '1' !== wp( array( 'option', 'get', 'sh_export_content_initialized' ), true ) ) {
		wp_or_fail( array( 'eval-file', ROOT . '/scripts/demo-content.php', $build ? 'fresh' : 'resume' ) );
		wp_or_fail( array( 'option', 'update', 'sh_export_content_initialized', '1' ) );
	}

	step( 'Admin account' );
	$user = $env['WP_ADMIN_USER'];
	if ( null !== wp( array( 'user', 'get', $user, '--field=ID' ), true ) ) {
		wp_or_fail( array( 'user', 'update', $user, '--user_pass=' . $env['WP_ADMIN_PASSWORD'], '--skip-email' ) );
	} else {
		wp_or_fail( array( 'user', 'create', $user, $env['WP_ADMIN_EMAIL'], '--role=administrator', '--user_pass=' . $env['WP_ADMIN_PASSWORD'] ) );
	}
	step( 'Articles section' );
	// Repeatable: «مقالات» page, menu item and categories. Starter drafts only on a fresh demo build, never
	// on an existing or snapshot-loaded site (never duplicated or overwritten).
	wp( array_merge( array( 'sh-articles', 'setup' ), $build ? array( '--with-starters' ) : array() ) );
	step( 'Hypothetical case studies' );
	// Repeatable import; existing editorial edits and manually selected images are preserved.
	wp_or_fail( array( 'eval-file', ROOT . '/scripts/import-demo-projects.php', 'apply' ) );
	wp( array( 'rewrite', 'flush' ) );

	step( 'Done' );
	say( "Start the site with run.bat (Windows) or ./run.sh, then open {$env['SITE_URL']}/" );
	say( "Admin: {$env['SITE_URL']}/wp-admin/  user '{$user}', password in .env (WP_ADMIN_PASSWORD)." );
}

function run( $env, $browser ) {
	require_once __DIR__ . '/lib/serve.php';
	if ( ! is_file( WP_DIR . '/wp-includes/version.php' ) ) {
		fail( 'WordPress is not set up yet. Run setup.bat (Windows) or ./setup.sh first.' );
	}
	$url  = $env['SITE_URL'] . '/';
	$port = $env['SITE_PORT'];
	if ( ! sh_port_free( $env['SITE_HOST'], $port ) ) {
		// Already our site (e.g. started in another window)? Then just show it.
		$probe = sh_http_get( $url, 10 );
		if ( $probe && false !== strpos( $probe[1], 'solarhub-theme' ) ) {
			say( PHP_EOL . "The website is already running at $url (in another window). Use that window to stop it." );
			if ( $browser ) {
				sh_open_browser( $url );
			}
			return;
		}
		$find = IS_WIN ? "netstat -ano | findstr :$port" : "lsof -i :$port";
		fail( "Port $port is already used by another program" . ( 8081 === (int) $port ? ' (8081 is the simulator\'s default port)' : '' ) . ".\n"
			. "       Set SITE_PORT=" . ( 8081 === (int) $port ? 8082 : (int) $port + 2 ) . " in .env and run again (stored site URLs are updated automatically).\n"
			. "       To see which program uses it: $find" );
	}
	ensure_db_server( $env );
	if ( ! db_installed( $env ) ) {
		fail( "Database '{$env['DB_NAME']}' has no site yet. Run setup first." );
	}
	write_wp_config( $env );
	ensure_links( $env );
	sync_site_url( $env );
	sync_local_paths( $env );

	$cmd = array( PHP_BINARY, '-d', 'upload_max_filesize=16M', '-d', 'post_max_size=40M', '-d', 'memory_limit=512M' );
	if ( gd_available() ) {
		array_push( $cmd, '-d', 'extension=gd' ); // Media Library uploads get responsive sizes
	}
	array_push( $cmd, '-S', $env['SITE_HOST'] . ':' . $port, '-t', WP_DIR, ROOT . '/scripts/router.php' );
	exit( sh_start_server( $cmd, 'http://' . $env['SITE_HOST'] . ':' . $port . '/wp-includes/version.php', $url,
		"SONVEST website is running at $url  (admin: {$url}wp-admin/)", $browser ) );
}

function snapshot( $env ) {
	ensure_db_server( $env );
	if ( ! db_installed( $env ) ) {
		fail( 'Nothing to save: the database has no site.' );
	}
	$dir  = sh_env_path( ROOT, $env['SNAPSHOT_DIR'] );
	$bin  = mysql_bin_dir( $env );
	$dump = ( $bin ? $bin . '/' : '' ) . 'mysqldump' . ( IS_WIN ? '.exe' : '' );
	is_dir( $dir ) || mkdir( $dir, 0777, true );
	putenv( 'MYSQL_PWD=' . $env['DB_PASSWORD'] );
	$cmd = q( $dump ) . ' --host=' . escapeshellarg( $env['DB_HOST'] ) . ' --port=' . (int) $env['DB_PORT'] . ' --user=' . escapeshellarg( $env['DB_USER'] )
		. ' --single-transaction --default-character-set=utf8mb4 --net-buffer-length=262144 --skip-dump-date --no-tablespaces '
		. escapeshellarg( $env['DB_NAME'] ) . ' > ' . q( $dir . '/database.sql.tmp' );
	passthru( $cmd, $code );
	putenv( 'MYSQL_PWD' );
	if ( 0 !== $code || filesize( $dir . '/database.sql.tmp' ) < 1000 ) {
		@unlink( $dir . '/database.sql.tmp' );
		fail( 'mysqldump failed. Set MYSQL_BIN_DIR in .env to the folder that contains mysqldump.' );
	}
	rename( $dir . '/database.sql.tmp', $dir . '/database.sql' );
	say( 'Saved ' . substr( $dir, strlen( ROOT ) + 1 ) . '/database.sql (' . round( filesize( $dir . '/database.sql' ) / 1e6, 1 ) . ' MB)' );

	// Uploaded files that belong to the database: everything except the linked catalog media, logs and caches.
	rm_tree( $dir . '/uploads' );
	$src = WP_DIR . '/wp-content/uploads';
	$n   = 0;
	foreach ( scandir( $src ) as $entry ) {
		if ( in_array( $entry, array( '.', '..', 'sonvest-catalog', 'social-content', 'wc-logs', 'cache' ), true ) ) {
			continue;
		}
		if ( is_dir( "$src/$entry" ) ) {
			mkdir( "$dir/uploads/$entry", 0777, true );
			$n += copy_tree( "$src/$entry", "$dir/uploads/$entry" );
		} else {
			is_dir( "$dir/uploads" ) || mkdir( "$dir/uploads", 0777, true );
			copy( "$src/$entry", "$dir/uploads/$entry" );
			$n++;
		}
	}
	say( "Saved $n uploaded files to " . substr( $dir, strlen( ROOT ) + 1 ) . '/uploads' );
}
