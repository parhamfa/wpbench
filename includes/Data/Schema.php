<?php
/**
 * Database schema management.
 *
 * @package WPBench
 */

namespace WPBench\Data;

/**
 * Schema class.
 */
class Schema {
	/**
	 * Get table names.
	 *
	 * @return array
	 */
	public function get_tables() {
		global $wpdb;
		return array(
			'runs'    => $wpdb->prefix . 'wpbench_runs',
			'samples' => $wpdb->prefix . 'wpbench_samples',
			'urls'    => $wpdb->prefix . 'wpbench_urls',
		);
	}

	/**
	 * Create database tables.
	 */
	public function create_tables() {
		global $wpdb;
		$tables          = $this->get_tables();
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Runs table.
		$sql_runs = "CREATE TABLE {$tables['runs']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			type varchar(20) NOT NULL DEFAULT 'quick',
			driver varchar(20) NOT NULL DEFAULT 'wpcli',
			iterations int(11) NOT NULL DEFAULT 30,
			settings longtext NOT NULL,
			fingerprint longtext NOT NULL,
			wpbench_score decimal(10,2) DEFAULT NULL,
			quick_score decimal(10,2) DEFAULT NULL,
			url_score decimal(10,2) DEFAULT NULL,
			bootstrap_score decimal(10,2) DEFAULT NULL,
			queryloop_score decimal(10,2) DEFAULT NULL,
			template_score decimal(10,2) DEFAULT NULL,
			plugin_performance longtext,
			insights longtext,
			warnings longtext,
			started_at datetime NOT NULL,
			ended_at datetime DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'running',
			PRIMARY KEY  (id),
			KEY type (type),
			KEY started_at (started_at),
			KEY status (status)
		) $charset_collate;";

		// Samples table.
		$sql_samples = "CREATE TABLE {$tables['samples']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			run_id bigint(20) unsigned NOT NULL,
			subtest_id varchar(50) DEFAULT NULL,
			url_id bigint(20) unsigned DEFAULT NULL,
			iteration int(11) NOT NULL,
			wall_ms decimal(10,3) NOT NULL,
			cpu_user_ms decimal(10,3) DEFAULT NULL,
			cpu_sys_ms decimal(10,3) DEFAULT NULL,
			mem_peak_bytes bigint(20) DEFAULT NULL,
			ttfb_ms decimal(10,3) DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY run_id (run_id),
			KEY subtest_id (subtest_id),
			KEY url_id (url_id)
		) $charset_collate;";

		// URLs table.
		$sql_urls = "CREATE TABLE {$tables['urls']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			run_id bigint(20) unsigned NOT NULL,
			url text NOT NULL,
			label varchar(255) DEFAULT NULL,
			list_order int(11) NOT NULL DEFAULT 0,
			median_wall_ms decimal(10,3) DEFAULT NULL,
			p95_wall_ms decimal(10,3) DEFAULT NULL,
			median_ttfb_ms decimal(10,3) DEFAULT NULL,
			score decimal(10,2) DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY run_id (run_id)
		) $charset_collate;";

		dbDelta( $sql_runs );
		dbDelta( $sql_samples );
		dbDelta( $sql_urls );
	}

	/**
	 * Maybe upgrade schema.
	 */
	public function maybe_upgrade() {
		// For future version upgrades.
		$this->create_tables(); // dbDelta is idempotent and safe to run.
	}

	/**
	 * Drop tables (for uninstall).
	 */
	public function drop_tables() {
		global $wpdb;
		$tables = $this->get_tables();

		foreach ( $tables as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
}

