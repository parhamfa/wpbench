<?php
/**
 * URL repository.
 *
 * @package WPBench
 */

namespace WPBench\Data;

/**
 * UrlRepository class.
 */
class UrlRepository {
	/**
	 * Get table name.
	 *
	 * @return string
	 */
	private function get_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpbench_urls';
	}

	/**
	 * Insert a URL.
	 *
	 * @param array $data URL data.
	 * @return int|false URL ID or false on failure.
	 */
	public function insert( $data ) {
		global $wpdb;

		$defaults = array(
			'run_id'          => 0,
			'url'             => '',
			'label'           => null,
			'list_order'      => 0,
			'median_wall_ms'  => null,
			'p95_wall_ms'     => null,
			'median_ttfb_ms'  => null,
			'score'           => null,
		);

		$data = wp_parse_args( $data, $defaults );

		$result = $wpdb->insert(
			$this->get_table(),
			$data,
			array(
				'%d', // run_id
				'%s', // url
				'%s', // label
				'%d', // list_order
				'%f', // median_wall_ms
				'%f', // p95_wall_ms
				'%f', // median_ttfb_ms
				'%f', // score
			)
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update a URL.
	 *
	 * @param int   $url_id URL ID.
	 * @param array $data   Data to update.
	 * @return bool Success.
	 */
	public function update( $url_id, $data ) {
		global $wpdb;

		$result = $wpdb->update(
			$this->get_table(),
			$data,
			array( 'id' => $url_id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get URLs for a run.
	 *
	 * @param int $run_id Run ID.
	 * @return array
	 */
	public function get_by_run( $run_id ) {
		global $wpdb;
		$table = $this->get_table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE run_id = %d ORDER BY list_order ASC", $run_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get a URL by ID.
	 *
	 * @param int $url_id URL ID.
	 * @return object|null
	 */
	public function get( $url_id ) {
		global $wpdb;
		$table = $this->get_table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $url_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Delete URLs for a run.
	 *
	 * @param int $run_id Run ID.
	 * @return bool Success.
	 */
	public function delete_by_run( $run_id ) {
		global $wpdb;
		$result = $wpdb->delete( $this->get_table(), array( 'run_id' => $run_id ), array( '%d' ) );
		return false !== $result;
	}
}

