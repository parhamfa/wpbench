<?php
/**
 * Sample repository.
 *
 * @package WPBench
 */

namespace WPBench\Data;

/**
 * SampleRepository class.
 */
class SampleRepository {
	/**
	 * Get table name.
	 *
	 * @return string
	 */
	private function get_table() {
		global $wpdb;
		return $wpdb->prefix . 'wpbench_samples';
	}

	/**
	 * Insert a sample.
	 *
	 * @param array $data Sample data.
	 * @return int|false Sample ID or false on failure.
	 */
	public function insert( $data ) {
		global $wpdb;

		$defaults = array(
			'run_id'         => 0,
			'subtest_id'     => null,
			'url_id'         => null,
			'iteration'      => 0,
			'wall_ms'        => 0,
			'cpu_user_ms'    => null,
			'cpu_sys_ms'     => null,
			'mem_peak_bytes' => null,
			'ttfb_ms'        => null,
		);

		$data = wp_parse_args( $data, $defaults );

		$result = $wpdb->insert(
			$this->get_table(),
			$data,
			array(
				'%d', // run_id
				'%s', // subtest_id
				'%d', // url_id
				'%d', // iteration
				'%f', // wall_ms
				'%f', // cpu_user_ms
				'%f', // cpu_sys_ms
				'%d', // mem_peak_bytes
				'%f', // ttfb_ms
			)
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Get samples for a run.
	 *
	 * @param int   $run_id Run ID.
	 * @param array $args   Query args.
	 * @return array
	 */
	public function get_by_run( $run_id, $args = array() ) {
		global $wpdb;
		$table = $this->get_table();

		$defaults = array(
			'subtest_id' => null,
			'url_id'     => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = array( $wpdb->prepare( 'run_id = %d', $run_id ) );

		if ( $args['subtest_id'] ) {
			$where[] = $wpdb->prepare( 'subtest_id = %s', $args['subtest_id'] );
		}

		if ( $args['url_id'] ) {
			$where[] = $wpdb->prepare( 'url_id = %d', $args['url_id'] );
		}

		$where_sql = implode( ' AND ', $where );

		return $wpdb->get_results( "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY iteration ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Calculate statistics for samples.
	 *
	 * @param array  $samples Samples.
	 * @param string $field   Field to calculate stats for.
	 * @return array Stats (median, p95, mean, min, max).
	 */
	public function calculate_stats( $samples, $field = 'wall_ms' ) {
		if ( empty( $samples ) ) {
			return array(
				'median' => null,
				'p95'    => null,
				'mean'   => null,
				'min'    => null,
				'max'    => null,
			);
		}

		$values = array_map(
			function ( $sample ) use ( $field ) {
				return (float) $sample->$field;
			},
			$samples
		);

		sort( $values );

		$count  = count( $values );
		$median = $this->percentile( $values, 50 );
		$p95    = $this->percentile( $values, 95 );
		$mean   = array_sum( $values ) / $count;
		$min    = min( $values );
		$max    = max( $values );

		return compact( 'median', 'p95', 'mean', 'min', 'max' );
	}

	/**
	 * Calculate percentile.
	 *
	 * @param array $values Sorted values.
	 * @param float $p      Percentile (0-100).
	 * @return float
	 */
	private function percentile( $values, $p ) {
		$count = count( $values );
		if ( 0 === $count ) {
			return 0;
		}

		$index = ( $p / 100 ) * ( $count - 1 );
		$lower = floor( $index );
		$upper = ceil( $index );

		if ( $lower === $upper ) {
			return $values[ (int) $lower ];
		}

		$fraction = $index - $lower;
		return $values[ (int) $lower ] + $fraction * ( $values[ (int) $upper ] - $values[ (int) $lower ] );
	}

	/**
	 * Delete samples for a run.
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

