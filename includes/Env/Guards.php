<?php
/**
 * Environment guards and warnings.
 *
 * @package WPBench
 */

namespace WPBench\Env;

/**
 * Guards class.
 */
class Guards {
	/**
	 * Check environment and return warnings.
	 *
	 * @return array Warnings.
	 */
	public function check() {
		$warnings = array();

		// Check system load.
		$load_warning = $this->check_system_load();
		if ( $load_warning ) {
			$warnings[] = $load_warning;
		}

		// Check OPcache.
		$opcache_warning = $this->check_opcache();
		if ( $opcache_warning ) {
			$warnings[] = $opcache_warning;
		}

		// Check debug mode.
		if ( WP_DEBUG ) {
			$warnings[] = array(
				'type'    => 'debug_mode',
				'message' => 'WP_DEBUG is enabled. This may affect benchmark accuracy.',
				'severity' => 'warning',
			);
		}

		// Check object cache.
		if ( wp_using_ext_object_cache() ) {
			$warnings[] = array(
				'type'    => 'object_cache',
				'message' => 'External object cache is active. Results may not be comparable to sites without caching.',
				'severity' => 'info',
			);
		}

		return $warnings;
	}

	/**
	 * Check system load average.
	 *
	 * @return array|null Warning or null.
	 */
	private function check_system_load() {
		if ( ! function_exists( 'sys_getloadavg' ) ) {
			return null;
		}

		$load = sys_getloadavg();
		if ( false === $load || empty( $load ) ) {
			return null;
		}

		$load_1min = $load[0];
		$threshold = 2.0; // Arbitrary threshold for 1-minute load average.

		if ( $load_1min > $threshold ) {
			return array(
				'type'     => 'high_load',
				'message'  => sprintf( 'System load is high (%.2f). Benchmark results may be affected by other processes.', $load_1min ),
				'severity' => 'warning',
				'value'    => $load_1min,
			);
		}

		return null;
	}

	/**
	 * Check OPcache status.
	 *
	 * @return array|null Warning or null.
	 */
	private function check_opcache() {
		if ( ! function_exists( 'opcache_get_status' ) ) {
			return array(
				'type'    => 'opcache_missing',
				'message' => 'OPcache is not available. Performance will be significantly lower.',
				'severity' => 'error',
			);
		}

		$status = opcache_get_status( false );
		if ( ! $status || ! $status['opcache_enabled'] ) {
			return array(
				'type'    => 'opcache_disabled',
				'message' => 'OPcache is disabled. Enable it for accurate performance measurements.',
				'severity' => 'error',
			);
		}

		return null;
	}

	/**
	 * Format warnings for display.
	 *
	 * @param array $warnings Warnings.
	 * @return string
	 */
	public function format_warnings( $warnings ) {
		if ( empty( $warnings ) ) {
			return '';
		}

		$lines = array();
		foreach ( $warnings as $warning ) {
			$icon = $this->get_severity_icon( $warning['severity'] );
			$lines[] = sprintf( '%s %s', $icon, $warning['message'] );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Get icon for severity.
	 *
	 * @param string $severity Severity level.
	 * @return string
	 */
	private function get_severity_icon( $severity ) {
		$icons = array(
			'error'   => '❌',
			'warning' => '⚠️',
			'info'    => 'ℹ️',
		);

		return $icons[ $severity ] ?? '•';
	}
}

