<?php
/**
 * HTTP driver.
 *
 * @package WPBench
 */

namespace WPBench\Engine\Drivers;

/**
 * HttpDriver class.
 */
class HttpDriver {
	/**
	 * Run a URL test via HTTP.
	 *
	 * @param string $url       URL to test.
	 * @param array  $options   Test options.
	 * @param int    $iteration Iteration number.
	 * @return array Metrics.
	 */
	public function run_url( $url, $options = array(), $iteration = 0 ) {
		$defaults = array(
			'bypass_cache' => true,
			'headers'      => array(),
			'timeout'      => 30,
		);

		$options = wp_parse_args( $options, $defaults );

		// Prepare headers.
		$headers = $options['headers'];

		if ( $options['bypass_cache'] ) {
			$headers['X-WPBench-Bypass'] = '1';
			$headers['Cache-Control']    = 'no-cache, no-store, must-revalidate';
			$headers['Pragma']           = 'no-cache';
		}

		// Normalize URL to absolute. Support relative paths like "/" or "/blog".
		$test_url = $url;
		$scheme   = wp_parse_url( $test_url, PHP_URL_SCHEME );
		if ( empty( $scheme ) ) {
			// $url is relative; prefix with home_url.
			$test_url = home_url( $test_url );
		}

		// Add cache bypass to URL if needed.
		if ( $options['bypass_cache'] ) {
			$separator = strpos( $test_url, '?' ) !== false ? '&' : '?';
			$test_url .= $separator . 'wpbench_nocache=' . time() . '_' . $iteration;
		}

		// Make request with detailed timing.
		$start = $this->get_time();

		$response = wp_remote_get(
			$test_url,
			array(
				'timeout'     => $options['timeout'],
				'headers'     => $headers,
				'redirection' => 0,
				'sslverify'   => false, // For local testing.
			)
		);

		$end = $this->get_time();

		// Check for errors.
		if ( is_wp_error( $response ) ) {
			return array(
				'error'          => $response->get_error_message(),
				'wall_ms'        => ( $end - $start ) * 1000,
				'ttfb_ms'        => null,
				'cpu_user_ms'    => null,
				'cpu_sys_ms'     => null,
				'mem_peak_bytes' => null,
				'content_length' => 0,
				'status_code'    => 0,
			);
		}

		// Extract timing from response headers if available (case-insensitive).
		$ttfb_ms = null;
		if ( isset( $response['headers'] ) ) {
			// WP HTTP headers are case-insensitive; check both typical cases.
			if ( isset( $response['headers']['x-wpbench-ttfb'] ) ) {
				$ttfb_ms = (float) $response['headers']['x-wpbench-ttfb'];
			} elseif ( isset( $response['headers']['X-WPBench-TTFB'] ) ) {
				$ttfb_ms = (float) $response['headers']['X-WPBench-TTFB'];
			}
		}

		$body          = wp_remote_retrieve_body( $response );
		$status_code   = wp_remote_retrieve_response_code( $response );
		$content_length = strlen( $body );

		return array(
			'wall_ms'        => ( $end - $start ) * 1000,
			'ttfb_ms'        => $ttfb_ms,
			'cpu_user_ms'    => null, // Not available via HTTP.
			'cpu_sys_ms'     => null, // Not available via HTTP.
			'mem_peak_bytes' => null, // Not available via HTTP.
			'content_length' => $content_length,
			'status_code'    => $status_code,
		);
	}

	/**
	 * Get high-resolution time.
	 *
	 * @return float Time in seconds.
	 */
	private function get_time() {
		if ( function_exists( 'hrtime' ) ) {
			return hrtime( true ) / 1e9;
		}
		return microtime( true );
	}

	/**
	 * Warm up URL (call once without measuring).
	 *
	 * @param string $url     URL to warm up.
	 * @param array  $options Options.
	 */
	public function warmup( $url, $options = array() ) {
		wp_remote_get(
			$url,
			array(
				'timeout'     => 30,
				'sslverify'   => false,
				'redirection' => 0,
			)
		);
	}
}

