<?php
/**
 * Environment fingerprint collector.
 *
 * @package WPBench
 */

namespace WPBench\Env;

/**
 * FingerprintCollector class.
 */
class FingerprintCollector {
	/**
	 * Collect environment fingerprint.
	 *
	 * @return array
	 */
	public function collect() {
		return array(
			'cpu'          => $this->get_cpu_info(),
			'php'          => $this->get_php_info(),
			'opcache'      => $this->get_opcache_info(),
			'database'     => $this->get_database_info(),
			'wordpress'    => $this->get_wordpress_info(),
			'memory_limit' => $this->get_memory_limit(),
			'timestamp'    => current_time( 'timestamp' ),
		);
	}

	/**
	 * Get CPU information.
	 *
	 * @return array
	 */
	private function get_cpu_info() {
		$info = array(
			'model' => 'Unknown',
			'cores' => 1,
		);

		// Try to get CPU model from /proc/cpuinfo (Linux).
		if ( file_exists( '/proc/cpuinfo' ) && is_readable( '/proc/cpuinfo' ) ) {
			$cpuinfo = file_get_contents( '/proc/cpuinfo' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( preg_match( '/model name\s*:\s*(.+)$/im', $cpuinfo, $matches ) ) {
				$info['model'] = trim( $matches[1] );
			}
			$info['cores'] = preg_match_all( '/^processor\s*:/im', $cpuinfo );
		}

		// Try macOS sysctl.
		if ( 'Darwin' === PHP_OS_FAMILY ) {
			$model = shell_exec( 'sysctl -n machdep.cpu.brand_string 2>/dev/null' );
			if ( $model ) {
				$info['model'] = trim( $model );
			}
			$cores = shell_exec( 'sysctl -n hw.ncpu 2>/dev/null' );
			if ( $cores ) {
				$info['cores'] = (int) trim( $cores );
			}
		}

		return $info;
	}

	/**
	 * Get PHP information.
	 *
	 * @return array
	 */
	private function get_php_info() {
		return array(
			'version' => PHP_VERSION,
			'sapi'    => PHP_SAPI,
			'os'      => PHP_OS,
			'arch'    => PHP_INT_SIZE * 8 . '-bit',
		);
	}

	/**
	 * Get OPcache information.
	 *
	 * @return array
	 */
	private function get_opcache_info() {
		$opcache = array(
			'enabled' => false,
			'version' => null,
		);

		if ( function_exists( 'opcache_get_status' ) ) {
			$status = opcache_get_status( false );
			if ( $status ) {
				$opcache['enabled'] = $status['opcache_enabled'];
				$opcache['version'] = phpversion( 'Zend OPcache' );
			}
		}

		return $opcache;
	}

	/**
	 * Get database information.
	 *
	 * @return array
	 */
	private function get_database_info() {
		global $wpdb;

		$version = $wpdb->get_var( 'SELECT VERSION()' );

		return array(
			'version' => $version,
			'collate' => $wpdb->collate,
			'charset' => $wpdb->charset,
		);
	}

	/**
	 * Get WordPress information.
	 *
	 * @return array
	 */
	private function get_wordpress_info() {
		global $wp_version;

		$theme        = wp_get_theme();
		$all_plugins  = get_plugins();
		$plugins_hash = md5( wp_json_encode( array_keys( $all_plugins ) ) );

		return array(
			'version'      => $wp_version,
			'multisite'    => is_multisite(),
			'debug'        => WP_DEBUG,
			'theme'        => $theme->get( 'Name' ),
			'theme_version' => $theme->get( 'Version' ),
			'plugins_hash' => $plugins_hash,
			'plugins_count' => count( $all_plugins ),
			'table_stats'  => $this->get_table_stats(),
		);
	}

	/**
	 * Get table statistics.
	 *
	 * @return array
	 */
	private function get_table_stats() {
		global $wpdb;

		$tables = array( 'posts', 'postmeta', 'users', 'usermeta', 'options', 'terms', 'term_taxonomy' );
		$stats  = array();

		foreach ( $tables as $table ) {
			$full_table = $wpdb->prefix . $table;
			$count      = $wpdb->get_var( "SELECT COUNT(*) FROM {$full_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$stats[ $table ] = (int) $count;
		}

		return $stats;
	}

	/**
	 * Get memory limit.
	 *
	 * @return string
	 */
	private function get_memory_limit() {
		return defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : ini_get( 'memory_limit' );
	}

	/**
	 * Format fingerprint for display.
	 *
	 * @param array $fingerprint Fingerprint data.
	 * @return string
	 */
	public function format( $fingerprint ) {
		$lines = array();

		if ( isset( $fingerprint['cpu'] ) ) {
			$lines[] = sprintf( 'CPU: %s (%d cores)', $fingerprint['cpu']['model'], $fingerprint['cpu']['cores'] );
		}

		if ( isset( $fingerprint['php'] ) ) {
			$lines[] = sprintf( 'PHP: %s (%s, %s)', $fingerprint['php']['version'], $fingerprint['php']['sapi'], $fingerprint['php']['arch'] );
		}

		if ( isset( $fingerprint['opcache'] ) ) {
			$opcache_status = $fingerprint['opcache']['enabled'] ? 'enabled' : 'disabled';
			$lines[]        = sprintf( 'OPcache: %s', $opcache_status );
		}

		if ( isset( $fingerprint['database'] ) ) {
			$lines[] = sprintf( 'Database: %s', $fingerprint['database']['version'] );
		}

		if ( isset( $fingerprint['wordpress'] ) ) {
			$lines[] = sprintf( 'WordPress: %s', $fingerprint['wordpress']['version'] );
			$lines[] = sprintf( 'Theme: %s', $fingerprint['wordpress']['theme'] );
			$lines[] = sprintf( 'Plugins: %d', $fingerprint['wordpress']['plugins_count'] );
		}

		return implode( "\n", $lines );
	}
}

