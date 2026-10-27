<?php
/**
 * Small helpers shared by the website and simulator launchers and routers (no WordPress, no database):
 *   - sh_serve_file(): static files with MIME types, Last-Modified/304 and HTTP byte ranges (video seeking)
 *   - sh_port_free(), sh_http_get(): port-conflict checks
 *   - sh_start_server(): start PHP's built-in server, wait until it answers, open the browser, keep it running
 */

/** MIME types for everything the website router and the simulator serve themselves. */
function sh_mime_type( $file ) {
	static $types = array(
		'html' => 'text/html; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
		'mjs' => 'text/javascript; charset=utf-8', 'json' => 'application/json; charset=utf-8', 'vtt' => 'text/vtt; charset=utf-8',
		'txt' => 'text/plain; charset=utf-8', 'md' => 'text/plain; charset=utf-8', 'svg' => 'image/svg+xml',
		'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif',
		'avif' => 'image/avif', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
		'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime', 'ogv' => 'video/ogg',
		'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'pdf' => 'application/pdf',
	);
	return $types[ strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ] ?? 'application/octet-stream';
}

/**
 * Sends a file with Range support from a script running in PHP's built-in server (which ignores Range itself).
 * Used by the website router for video/audio files.
 */
function sh_serve_file( $file, $cache = 'no-cache' ) {
	$size  = filesize( $file );
	$start = 0;
	$end   = $size - 1;
	header( 'Content-Type: ' . sh_mime_type( $file ) );
	header( 'Accept-Ranges: bytes' );
	header( 'Cache-Control: ' . $cache );
	header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', filemtime( $file ) ) . ' GMT' );
	header( 'X-Content-Type-Options: nosniff' );
	$range = sh_parse_range( $_SERVER['HTTP_RANGE'] ?? '', $size );
	if ( false === $range ) {
		http_response_code( 416 );
		header( "Content-Range: bytes */$size" );
		return;
	}
	if ( $range ) {
		list( $start, $end ) = $range;
		http_response_code( 206 );
		header( "Content-Range: bytes $start-$end/$size" );
	}
	header( 'Content-Length: ' . ( $end - $start + 1 ) );
	if ( 'HEAD' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
		return;
	}
	$fh   = fopen( $file, 'rb' );
	$left = $end - $start + 1;
	fseek( $fh, $start );
	while ( $left > 0 && ! feof( $fh ) && ! connection_aborted() ) {
		$data = fread( $fh, min( 1048576, $left ) );
		echo $data;
		flush();
		$left -= strlen( $data );
	}
	fclose( $fh );
}

/**
 * Parses a single "bytes=a-b" / "bytes=a-" / "bytes=-n" Range header for a file of $size bytes.
 * Returns [start, end] (inclusive), null when there is no usable range (send the whole file), false when unsatisfiable.
 */
function sh_parse_range( $header, $size ) {
	if ( ! preg_match( '/^bytes=(\d*)-(\d*)$/', trim( (string) $header ), $m ) || ( '' === $m[1] && '' === $m[2] ) ) {
		return null;
	}
	if ( '' === $m[1] ) { // Suffix range: the last N bytes.
		$start = max( 0, $size - (int) $m[2] );
		$end   = $size - 1;
	} else {
		$start = (int) $m[1];
		$end   = '' === $m[2] ? $size - 1 : min( $size - 1, (int) $m[2] );
	}
	return ( $start > $end || $start >= $size ) ? false : array( $start, $end );
}

/** Resolves $rel inside $base; null when it escapes the folder, is hidden (dot file) or does not exist. */
function sh_safe_path( $base, $rel ) {
	$rel = str_replace( '\\', '/', rawurldecode( $rel ) );
	if ( '' === $rel || preg_match( '~(^|/)\.~', $rel ) ) {
		return null;
	}
	$root = realpath( $base );
	$file = $root ? realpath( $root . '/' . $rel ) : false;
	if ( ! $file || ! is_file( $file ) ) {
		return null;
	}
	$root = rtrim( str_replace( '\\', '/', $root ), '/' ) . '/';
	return 0 === strncasecmp( str_replace( '\\', '/', $file ), $root, strlen( $root ) ) ? $file : null;
}

/* ---------- launching ---------- */

/**
 * True when nothing listens on host:port. Checked by connecting first: on Windows a program that set
 * SO_REUSEADDR lets a second server bind the same port, so a successful bind alone proves nothing.
 */
function sh_port_free( $host, $port ) {
	$h       = strtolower( $host );
	$targets = in_array( $h, array( 'localhost', '' ), true ) ? array( '127.0.0.1', '[::1]' )
		: ( in_array( $h, array( '0.0.0.0', '::', '[::]' ), true ) ? array( '127.0.0.1' ) : array( false !== strpos( $host, ':' ) && '[' !== $host[0] ? "[$host]" : $host ) );
	foreach ( $targets as $t ) {
		$c = @stream_socket_client( "tcp://$t:$port", $errno, $errstr, 0.5 );
		if ( $c ) {
			fclose( $c );
			return false;
		}
	}
	// Nothing answers; the port may still be reserved or need permissions.
	$srv = @stream_socket_server( 'tcp://' . $targets[0] . ":$port", $errno, $errstr );
	if ( ! $srv ) {
		return false;
	}
	fclose( $srv );
	return true;
}

/** Short HTTP GET; returns [status, body] or null when nothing answers. */
function sh_http_get( $url, $timeout = 2 ) {
	$ctx  = stream_context_create( array( 'http' => array( 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 0 ) ) );
	$body = @file_get_contents( $url, false, $ctx );
	if ( false === $body || empty( $http_response_header ) ) {
		return null;
	}
	preg_match( '~^HTTP/\S+\s+(\d+)~', $http_response_header[0], $m );
	return array( (int) ( $m[1] ?? 0 ), $body );
}

function sh_open_browser( $url ) {
	if ( DIRECTORY_SEPARATOR === '\\' ) {
		pclose( popen( 'start "" "' . $url . '"', 'r' ) );
	} else {
		pclose( popen( ( PHP_OS_FAMILY === 'Darwin' ? 'open ' : 'xdg-open ' ) . escapeshellarg( $url ) . ' >/dev/null 2>&1 &', 'r' ) );
	}
}

/**
 * Runs PHP's built-in server in this console: waits until $ready_url answers, then prints $banner and optionally
 * opens $open_url. Server output stays visible; Ctrl+C or closing the window stops it. Returns the exit code.
 * $cmd is an argument list (no shell), so paths with spaces need no quoting.
 */
function sh_start_server( array $cmd, $ready_url, $open_url, $banner, $browser ) {
	$proc = proc_open( $cmd, array( STDIN, STDOUT, STDERR ), $pipes );
	if ( ! is_resource( $proc ) ) {
		fwrite( STDERR, 'ERROR: could not start: ' . implode( ' ', $cmd ) . "\n" );
		return 1;
	}
	$ready = false;
	for ( $i = 0; $i < 150; $i++ ) { // up to ~30 s (the first WordPress request can be slow)
		$st = proc_get_status( $proc );
		if ( ! $st['running'] ) {
			fwrite( STDERR, PHP_EOL . 'ERROR: the server stopped during startup (exit code ' . $st['exitcode'] . '). See the messages above.' . PHP_EOL );
			return $st['exitcode'] ?: 1;
		}
		if ( sh_http_get( $ready_url, 2 ) ) {
			$ready = true;
			break;
		}
		usleep( 200000 );
	}
	fwrite( STDOUT, PHP_EOL . $banner . PHP_EOL . ( $ready ? '' : "(The server has not answered yet; open the address when it is ready.)\n" ) . 'Press Ctrl+C or close this window to stop.' . PHP_EOL . PHP_EOL );
	if ( $browser ) {
		sh_open_browser( $open_url );
	}
	return proc_close( $proc );
}
