<?php
/**
 * Bootstrap subtest.
 *
 * @package WPBench
 */

namespace WPBench\Engine\Subtests;

use WPBench\Engine\SubtestInterface;

/**
 * Bootstrap class.
 */
class Bootstrap implements SubtestInterface {
	/**
	 * Get subtest ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'bootstrap';
	}

	/**
	 * Get subtest name.
	 *
	 * @return string
	 */
	public function get_name() {
		return __( 'Bootstrap', 'wpbench' );
	}

	/**
	 * Get subtest weight.
	 *
	 * @return float
	 */
	public function get_weight() {
		return 0.25;
	}

	/**
	 * Get baseline time in milliseconds.
	 * This is a reference value from a baseline system.
	 *
	 * @return float
	 */
	public function get_baseline() {
		return 20.0; // 20ms baseline for WordPress bootstrap operations.
	}

	/**
	 * Setup before test iterations.
	 */
	public function setup() {
		// Create test options with substantial data to prevent excessive caching.
		for ( $i = 0; $i < 50; $i++ ) {
			$data = array(
				'id'        => $i,
				'content'   => str_repeat( "Test data {$i} ", 500 ), // ~7KB per option
				'metadata'  => array(
					'created' => time(),
					'index'   => $i,
					'hash'    => md5( $i ),
				),
				'settings'  => array(
					'enabled' => ( $i % 2 === 0 ),
					'priority' => $i * 10,
					'values'  => range( 0, 50 ),
				),
			);
			update_option( "wpbench_test_option_{$i}", $data );
		}
		
		// Create test transients.
		for ( $i = 0; $i < 20; $i++ ) {
			set_transient( "wpbench_test_transient_{$i}", str_repeat( "x{$i}", 1000 ), 3600 );
		}
	}

	/**
	 * Run one iteration of the test.
	 * Simulates WordPress bootstrap related calls without re-firing core hooks.
	 */
	public function run() {
		// Core WordPress initialization operations.
		// These simulate what happens during a typical WordPress bootstrap.
		
		// Option loading (common during init) - load multiple core options.
		$core_options = array(
			'blogname',
			'siteurl',
			'home',
			'blogdescription',
			'active_plugins',
			'stylesheet',
			'template',
			'current_theme',
			'timezone_string',
			'date_format',
			'time_format',
			'users_can_register',
			'default_role',
			'permalink_structure',
			'category_base',
			'tag_base',
		);
		
		foreach ( $core_options as $option ) {
			get_option( $option );
		}
		
		// Load and process multiple test options (prevents caching effectiveness).
		$total = 0;
		for ( $i = 0; $i < 15; $i++ ) {
			$random_index = wp_rand( 0, 49 );
			$data = get_option( "wpbench_test_option_{$random_index}" );
			if ( $data && is_array( $data ) ) {
				// Process the data to force actual work.
				$total += strlen( $data['content'] ?? '' );
				if ( isset( $data['settings']['values'] ) && is_array( $data['settings']['values'] ) ) {
					$total += array_sum( $data['settings']['values'] );
				}
			}
		}
		
		// Load transients.
		for ( $i = 0; $i < 5; $i++ ) {
			$random_index = wp_rand( 0, 19 );
			$value = get_transient( "wpbench_test_transient_{$random_index}" );
			if ( $value ) {
				$total += strlen( $value );
			}
		}
		
		// User operations.
		is_user_logged_in();
		$user = wp_get_current_user();
		if ( $user->exists() ) {
			$user->get_role_caps();
			$user->has_cap( 'read' );
			$user->has_cap( 'edit_posts' );
		}
		
		// Common WordPress checks.
		is_admin();
		is_multisite();
		is_ssl();
		
		// Capability checks.
		current_user_can( 'read' );
		current_user_can( 'edit_posts' );
		current_user_can( 'publish_posts' );
		
		// Locale and translation operations.
		get_locale();
		is_rtl();
		
		// URL operations - build multiple URLs.
		home_url();
		admin_url();
		site_url();
		home_url( '/test-page/' );
		admin_url( 'admin.php?page=test' );
		content_url();
		includes_url();
		wp_upload_dir();
		
		// Taxonomy operations.
		$taxonomies = get_taxonomies( array(), 'objects' );
		foreach ( array_slice( $taxonomies, 0, 5 ) as $tax ) {
			$tax->name;
			$tax->label;
		}
		
		// Post type operations.
		$post_types = get_post_types( array(), 'objects' );
		foreach ( array_slice( $post_types, 0, 5 ) as $pt ) {
			$pt->name;
			$pt->label;
			$pt->public;
		}
		
		// Simulate plugin API operations.
		has_filter( 'the_content' );
		has_action( 'init' );
		has_action( 'wp_footer' );
		
		// Force some string operations to prevent over-optimization.
		$result = md5( (string) $total );
		strlen( $result );
	}

	/**
	 * Cleanup after test iterations.
	 */
	public function cleanup() {
		// Delete test options.
		for ( $i = 0; $i < 50; $i++ ) {
			delete_option( "wpbench_test_option_{$i}" );
		}
		
		// Delete test transients.
		for ( $i = 0; $i < 20; $i++ ) {
			delete_transient( "wpbench_test_transient_{$i}" );
		}
	}
}

