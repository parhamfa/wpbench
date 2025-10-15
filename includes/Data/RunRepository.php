<?php
/**
 * Run repository.
 *
 * @package WPBench
 */

namespace WPBench\Data;

/**
 * RunRepository class.
 */
class RunRepository {
	/**
	 * Get table name.
	 *
	 * @return string
	 */
	private function get_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpbench_runs';
	}

	/**
	 * Create a new run.
	 *
	 * @param array $data Run data.
	 * @return int|false Run ID or false on failure.
	 */
	public function create( $data ) {
		global $wpdb;

		$defaults = array(
			'type'        => 'quick',
			'driver'      => 'wpcli',
			'iterations'  => 30,
			'settings'    => wp_json_encode( array() ),
			'fingerprint' => wp_json_encode( array() ),
			'warnings'    => null,
			'started_at'  => current_time( 'mysql' ),
			'ended_at'    => null,
			'status'      => 'running',
		);

		$data = wp_parse_args( $data, $defaults );

		// Ensure JSON fields are encoded.
		if ( is_array( $data['settings'] ) ) {
			$data['settings'] = wp_json_encode( $data['settings'] );
		}
		if ( is_array( $data['fingerprint'] ) ) {
			$data['fingerprint'] = wp_json_encode( $data['fingerprint'] );
		}
		if ( isset( $data['warnings'] ) && is_array( $data['warnings'] ) ) {
			$data['warnings'] = wp_json_encode( $data['warnings'] );
		}

		$result = $wpdb->insert(
			$this->get_table(),
			$data,
			array(
				'%s', // type
				'%s', // driver
				'%d', // iterations
				'%s', // settings
				'%s', // fingerprint
				'%s', // warnings
				'%s', // started_at
				'%s', // ended_at
				'%s', // status
			)
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update a run.
	 *
	 * @param int   $run_id Run ID.
	 * @param array $data   Data to update.
	 * @return bool Success.
	 */
	public function update( $run_id, $data ) {
		global $wpdb;

		// Ensure JSON fields are encoded.
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$data['settings'] = wp_json_encode( $data['settings'] );
		}
		if ( isset( $data['fingerprint'] ) && is_array( $data['fingerprint'] ) ) {
			$data['fingerprint'] = wp_json_encode( $data['fingerprint'] );
		}
		if ( isset( $data['warnings'] ) && is_array( $data['warnings'] ) ) {
			$data['warnings'] = wp_json_encode( $data['warnings'] );
		}

		$result = $wpdb->update(
			$this->get_table(),
			$data,
			array( 'id' => $run_id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get a run by ID.
	 *
	 * @param int $run_id Run ID.
	 * @return object|null
	 */
	public function get( $run_id ) {
		global $wpdb;
		$table = $this->get_table();
		$run   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $run_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $run ) {
			$run = $this->decode_json_fields( $run );
		}

		return $run;
	}

	/**
	 * Get all runs.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	public function get_all( $args = array() ) {
		global $wpdb;
		$table = $this->get_table();

		$defaults = array(
			'limit'   => 50,
			'offset'  => 0,
			'orderby' => 'started_at',
			'order'   => 'DESC',
			'type'    => null,
			'status'  => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = array();
		if ( $args['type'] ) {
			$where[] = $wpdb->prepare( 'type = %s', $args['type'] );
		}
		if ( $args['status'] ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}

		$where_sql = ! empty( $where ) ? 'WHERE ' . implode( ' AND ', $where ) : '';

		$query = "SELECT * FROM {$table} {$where_sql} ORDER BY {$args['orderby']} {$args['order']} LIMIT %d OFFSET %d";
		$runs  = $wpdb->get_results( $wpdb->prepare( $query, $args['limit'], $args['offset'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		foreach ( $runs as &$run ) {
			$run = $this->decode_json_fields( $run );
		}

		return $runs;
	}

	/**
	 * Delete a run and all related data.
	 *
	 * @param int $run_id Run ID.
	 * @return bool Success.
	 */
	public function delete( $run_id ) {
		global $wpdb;

		// Delete samples.
		$samples_table = $wpdb->prefix . 'wpbench_samples';
		$wpdb->delete( $samples_table, array( 'run_id' => $run_id ), array( '%d' ) );

		// Delete URLs.
		$urls_table = $wpdb->prefix . 'wpbench_urls';
		$wpdb->delete( $urls_table, array( 'run_id' => $run_id ), array( '%d' ) );

		// Delete run.
		$result = $wpdb->delete( $this->get_table(), array( 'id' => $run_id ), array( '%d' ) );

		return false !== $result;
	}

	/**
	 * Decode JSON fields in run object.
	 *
	 * @param object $run Run object.
	 * @return object
	 */
	private function decode_json_fields( $run ) {
		if ( isset( $run->settings ) ) {
			$run->settings = json_decode( $run->settings, true );
		}
		if ( isset( $run->fingerprint ) ) {
			$run->fingerprint = json_decode( $run->fingerprint, true );
		}
		if ( isset( $run->warnings ) && $run->warnings ) {
			$run->warnings = json_decode( $run->warnings, true );
		}
		if ( isset( $run->plugin_performance ) && $run->plugin_performance ) {
			$run->plugin_performance = json_decode( $run->plugin_performance, true );
		}
		if ( isset( $run->insights ) && $run->insights ) {
			$run->insights = json_decode( $run->insights, true );
		}
		return $run;
	}

	/**
	 * Get count of runs.
	 *
	 * @param array $args Query args.
	 * @return int
	 */
	public function count( $args = array() ) {
		global $wpdb;
		$table = $this->get_table();

		$where = array();
		if ( ! empty( $args['type'] ) ) {
			$where[] = $wpdb->prepare( 'type = %s', $args['type'] );
		}
		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}

		$where_sql = ! empty( $where ) ? 'WHERE ' . implode( ' AND ', $where ) : '';

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where_sql}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}

