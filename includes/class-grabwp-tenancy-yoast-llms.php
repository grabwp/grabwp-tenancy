<?php
/** Tenant storage and delivery for Yoast's llms.txt. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class GrabWP_Tenancy_Yoast_Llms {
	const MAX_BYTES = 1048576;

	public static function directory() {
		return GRABWP_TENANCY_BASE_DIR . '/' . GRABWP_TENANCY_TENANT_ID . '/yoast-llms';
	}

	public static function unavailable() {
		$suspended = GRABWP_TENANCY_BASE_DIR . '/suspended/' . GRABWP_TENANCY_TENANT_ID . '.php';
		return '1' !== (string) get_option( 'blog_public' ) || ( is_file( $suspended ) && function_exists( 'grabwp_tenancy_read_suspension_flag' ) && grabwp_tenancy_read_suspension_flag( $suspended ) );
	}

	public static function path( $original ) {
		$dir = self::directory();
		// Reads on public front-end requests must not create tenant directories.
		$write_context = is_admin() || wp_doing_cron() || wp_doing_ajax()
			|| ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] );
		if ( $write_context ) {
			if ( self::unavailable() ) {
				register_shutdown_function( array( __CLASS__, 'remove_unavailable_file' ) );
			} elseif ( ! is_dir( $dir ) ) {
				wp_mkdir_p( $dir );
			}
		}
		return $dir;
	}

	public static function remove_unavailable_file() {
		$file = self::directory() . '/llms.txt';
		if ( is_file( $file ) || is_link( $file ) ) { @unlink( $file ); }
	}

	public static function response( $uri, $method, $home_path, $public, $file ) {
		$path = explode( '?', $uri, 2 )[0];
		$expected = rtrim( $home_path, '/' ) . '/llms.txt';
		if ( ( $path !== $expected && $path !== '/llms.txt' ) || ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) { return null; }
		if ( ! $public ) { return array( 404, '' ); }
		if ( ! file_exists( $file ) && ! is_link( $file ) ) { return null; }
		if ( is_link( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) { return array( 404, '' ); }
		$handle = @fopen( $file, 'rb' );
		if ( ! $handle ) { return array( 404, '' ); }
		$content = stream_get_contents( $handle, self::MAX_BYTES + 1 );
		fclose( $handle );
		if ( false === $content || strlen( $content ) > self::MAX_BYTES ) { return array( 404, '' ); }
		return array( 200, 'HEAD' === $method ? '' : $content );
	}

	public static function serve() {
		if ( ! defined( 'WPSEO_VERSION' ) ) { return; }
		$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$response = self::response( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '', $home_path, ! self::unavailable(), self::directory() . '/llms.txt' );
		if ( null === $response ) { return; }
		if ( self::unavailable() ) { self::remove_unavailable_file(); }
		status_header( $response[0] );
		nocache_headers();
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $response[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Exact text file bytes.
		exit;
	}
}
