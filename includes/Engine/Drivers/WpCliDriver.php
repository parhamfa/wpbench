<?php
/**
 * WP-CLI driver.
 *
 * @package WPBench
 */

namespace WPBench\Engine\Drivers;

/**
 * WpCliDriver class.
 */
class WpCliDriver {
	/**
	 * Run a URL test.
	 *
	 * @param string $url       URL to test.
	 * @param array  $options   Test options.
	 * @param int    $iteration Iteration number.
	 * @return array Metrics.
	 */
	public function run_url( $url, $options = array(), $iteration = 0 ) {
		// Parse URL to get path.
		$parsed = wp_parse_url( $url );
		$path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';
		$query  = isset( $parsed['query'] ) ? $parsed['query'] : '';

		// Setup environment.
		$_SERVER['REQUEST_URI']    = $path . ( $query ? '?' . $query : '' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['HTTP_HOST']      = isset( $parsed['host'] ) ? $parsed['host'] : wp_parse_url( home_url(), PHP_URL_HOST );

		// Start measurement.
		$start      = $this->get_time();
		$cpu_before = $this->get_cpu_time();
		$mem_before = memory_get_peak_usage( true );

		// Execute WordPress request.
		ob_start();
		try {
			// Avoid re-firing global hooks which will already have run.

			// Parse request.
			global $wp;
			$wp->parse_request();
			$wp->query_posts();
			$wp->handle_404();
			$wp->register_globals();

			// Load template.
			if ( ! empty( $wp->query_vars ) ) {
				template_loader();
			}

			// Do not call 'wp_footer' again.
		} catch ( \Exception $e ) {
			// Catch any errors to ensure measurement completes.
		}
		$content = ob_get_clean();

		// Stop measurement.
		$end       = $this->get_time();
		$cpu_after = $this->get_cpu_time();
		$mem_after = memory_get_peak_usage( true );

		return array(
			'wall_ms'        => ( $end - $start ) * 1000,
			'ttfb_ms'        => null, // Not applicable for in-process.
			'cpu_user_ms'    => isset( $cpu_after['user'] ) ? ( $cpu_after['user'] - $cpu_before['user'] ) * 1000 : null,
			'cpu_sys_ms'     => isset( $cpu_after['sys'] ) ? ( $cpu_after['sys'] - $cpu_before['sys'] ) * 1000 : null,
			'mem_peak_bytes' => $mem_after - $mem_before,
			'content_length' => strlen( $content ),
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
	 * Get CPU time.
	 *
	 * @return array CPU time (user, sys) in seconds.
	 */
	private function get_cpu_time() {
		if ( ! function_exists( 'getrusage' ) ) {
			return array( 'user' => 0, 'sys' => 0 );
		}

		$ru = getrusage();
		return array(
			'user' => $ru['ru_utime.tv_sec'] + $ru['ru_utime.tv_usec'] / 1e6,
			'sys'  => $ru['ru_stime.tv_sec'] + $ru['ru_stime.tv_usec'] / 1e6,
		);
	}
}

