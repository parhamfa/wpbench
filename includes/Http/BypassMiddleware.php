<?php
/**
 * Cache bypass middleware.
 *
 * @package WPBench
 */

namespace WPBench\Http;

/**
 * BypassMiddleware class.
 */
class BypassMiddleware {
	/**
	 * Whether bypass is active for this request.
	 *
	 * @var bool
	 */
	private $bypass_active = false;

	/**
	 * Request start time (float seconds since epoch).
	 *
	 * @var float|null
	 */
	private $request_start = null;

	/**
	 * Initialize middleware.
	 */
	public function init() {
		// Run bypass checks now (we are called during WP 'init').
		// This ensures we can still hook 'send_headers' for this request.
		$this->check_bypass();
	}

	/**
	 * Check if cache bypass is requested.
	 */
	public function check_bypass() {
		$bypass = false;

		// Check header.
		if ( isset( $_SERVER['HTTP_X_WPBENCH_BYPASS'] ) ) {
			$bypass = true;
		}

		// Check query parameter.
		if ( isset( $_GET['wpbench_nocache'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$bypass = true;
		}

		// Check cookie.
		if ( isset( $_COOKIE['wpbench_bypass_cache'] ) ) {
			$bypass = true;
		}

		if ( ! $bypass ) {
			return;
		}

		$this->bypass_active = true;

		// Capture request start as early as possible.
		// Prefer SERVER request-time float if available (set at SAPI start).
		if ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ) {
			$this->request_start = (float) $_SERVER['REQUEST_TIME_FLOAT'];
		} else {
			$this->request_start = microtime( true );
		}

		// Disable object cache if possible.
		if ( ! defined( 'WP_CACHE' ) ) {
			define( 'WP_CACHE', false );
		}

		// Disable page caching for common plugins.
		$this->disable_caching_plugins();

		// Set no-cache headers and emit timing header on first-byte.
		add_action( 'send_headers', array( $this, 'send_bypass_headers' ) );
	}

	/**
	 * Disable caching plugins.
	 */
	private function disable_caching_plugins() {
		// WP Super Cache.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		// W3 Total Cache.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		// WP Rocket.
		add_filter( 'do_rocket_generate_caching_files', '__return_false', 999 );

		// LiteSpeed Cache.
		if ( ! defined( 'LSCACHE_NO_CACHE' ) ) {
			define( 'LSCACHE_NO_CACHE', true );
		}

		// Autoptimize.
		add_filter( 'autoptimize_filter_noptimize', '__return_true', 999 );

		// Cache Enabler.
		if ( ! defined( 'CE_CACHE_DISABLED' ) ) {
			define( 'CE_CACHE_DISABLED', true );
		}

		// Comet Cache.
		if ( ! defined( 'COMET_CACHE_ALLOWED' ) ) {
			define( 'COMET_CACHE_ALLOWED', false );
		}
	}

	/**
	 * Send bypass-related headers, including X-WPBench-TTFB.
	 */
	public function send_bypass_headers() {
		// Always send no-cache directives when bypass is active.
		nocache_headers();
		header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Emit TTFB header if we have a start time captured.
		if ( $this->bypass_active && null !== $this->request_start ) {
			$now      = microtime( true );
			$ttfb_ms  = max( 0, ( $now - $this->request_start ) * 1000 );
			$ttfb_str = number_format( $ttfb_ms, 3, '.', '' );
			header( 'X-WPBench-TTFB: ' . $ttfb_str );
		}
	}
}

