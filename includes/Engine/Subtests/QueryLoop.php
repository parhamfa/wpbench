<?php
/**
 * Query+Loop subtest.
 *
 * @package WPBench
 */

namespace WPBench\Engine\Subtests;

use WPBench\Engine\SubtestInterface;
use WP_Query;

/**
 * QueryLoop class.
 */
class QueryLoop implements SubtestInterface {
	/**
	 * Test post IDs.
	 *
	 * @var array
	 */
	private $post_ids = array();

	/**
	 * Number of posts to create.
	 *
	 * @var int
	 */
	private $post_count = 200;

	/**
	 * Get subtest ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'queryloop';
	}

	/**
	 * Get subtest name.
	 *
	 * @return string
	 */
	public function get_name() {
		return __( 'Query + Loop', 'wpbench' );
	}

	/**
	 * Get subtest weight.
	 *
	 * @return float
	 */
	public function get_weight() {
		return 0.35;
	}

	/**
	 * Get baseline time in milliseconds.
	 *
	 * @return float
	 */
	public function get_baseline() {
		return 80.0; // 80ms baseline for query+loop with 200 posts.
	}

	/**
	 * Setup before test iterations.
	 * Create test posts.
	 */
	public function setup() {
		// Get dataset size from settings.
		$settings         = get_option( 'wpbench_settings', array() );
		$this->post_count = isset( $settings['dataset_size'] ) ? (int) $settings['dataset_size'] : 200;

		// Create test posts.
		for ( $i = 0; $i < $this->post_count; $i++ ) {
			$post_id = wp_insert_post(
				array(
					'post_title'   => 'WPBench Test Post ' . $i,
					'post_content' => $this->generate_content( $i ),
					'post_status'  => 'publish',
					'post_type'    => 'wpbench_post',
					'post_author'  => 1,
				),
				true
			);

			if ( ! is_wp_error( $post_id ) ) {
				$this->post_ids[] = $post_id;

				// Add some post meta.
				update_post_meta( $post_id, 'wpbench_test_number', $i );
				update_post_meta( $post_id, 'wpbench_test_data', array( 'value' => $i * 10 ) );
			}
		}
	}

	/**
	 * Generate post content.
	 *
	 * @param int $index Post index.
	 * @return string
	 */
	private function generate_content( $index ) {
		$paragraphs = array(
			'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
			'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
			'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
			'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
		);

		$content = '';
		for ( $i = 0; $i < 3; $i++ ) {
			$content .= '<p>' . $paragraphs[ ( $index + $i ) % count( $paragraphs ) ] . '</p>';
		}

		return $content;
	}

	/**
	 * Run one iteration of the test.
	 * Query posts and loop through them.
	 */
	public function run() {
		// Add randomness to prevent query caching.
		$random_offset = wp_rand( 0, 5 );
		
		// Query posts with random offset to bust cache.
		$query = new WP_Query(
			array(
				'post_type'      => 'wpbench_post',
				'posts_per_page' => 20,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'offset'         => $random_offset,
			)
		);

		// Loop through posts.
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();

				// Simulate typical operations.
				$post_id = get_the_ID();
				get_the_title();
				get_the_content();
				get_the_excerpt();
				get_the_permalink();
				get_the_date();
				get_the_author();
				get_post_meta( $post_id, 'wpbench_test_number', true );
				get_post_meta( $post_id, 'wpbench_test_data', true );
				
				// Simulate checking post status and capabilities.
				get_post_status( $post_id );
			}
			wp_reset_postdata();
		}

		// Run another query with different parameters and meta query.
		$random_value = wp_rand( 0, $this->post_count - 1 );
		$query2 = new WP_Query(
			array(
				'post_type'      => 'wpbench_post',
				'posts_per_page' => 10,
				'meta_query'     => array(
					array(
						'key'     => 'wpbench_test_number',
						'value'   => $random_value,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
				'orderby'        => 'meta_value_num',
				'meta_key'       => 'wpbench_test_number',
				'order'          => 'ASC',
			)
		);

		if ( $query2->have_posts() ) {
			while ( $query2->have_posts() ) {
				$query2->the_post();
				$post_id = get_the_ID();
				get_the_title();
				get_post_meta( $post_id, 'wpbench_test_number', true );
			}
			wp_reset_postdata();
		}
		
		// Third query: Tax query simulation.
		$query3 = new WP_Query(
			array(
				'post_type'      => 'wpbench_post',
				'posts_per_page' => 15,
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
		
		if ( $query3->have_posts() ) {
			while ( $query3->have_posts() ) {
				$query3->the_post();
				get_the_ID();
			}
			wp_reset_postdata();
		}
	}

	/**
	 * Cleanup after test iterations.
	 * Delete test posts.
	 */
	public function cleanup() {
		foreach ( $this->post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		$this->post_ids = array();
	}
}

