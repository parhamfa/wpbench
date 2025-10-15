<?php
/**
 * Template render subtest.
 *
 * @package WPBench
 */

namespace WPBench\Engine\Subtests;

use WPBench\Engine\SubtestInterface;

/**
 * Template class.
 */
class Template implements SubtestInterface {
	/**
	 * Get subtest ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'template';
	}

	/**
	 * Get subtest name.
	 *
	 * @return string
	 */
	public function get_name() {
		return __( 'Template Render', 'wpbench' );
	}

	/**
	 * Get subtest weight.
	 *
	 * @return float
	 */
	public function get_weight() {
		return 0.40;
	}

	/**
	 * Get baseline time in milliseconds.
	 *
	 * @return float
	 */
	public function get_baseline() {
		return 60.0; // 60ms baseline for template rendering.
	}

	/**
	 * Setup before test iterations.
	 */
	public function setup() {
		// Register a test sidebar for widget simulation.
		if ( ! is_active_sidebar( 'wpbench-test-sidebar' ) ) {
			register_sidebar( array(
				'id'            => 'wpbench-test-sidebar',
				'name'          => 'WPBench Test Sidebar',
				'description'   => 'Temporary sidebar for benchmarking',
				'before_widget' => '<div class="widget">',
				'after_widget'  => '</div>',
			) );
		}
	}

	/**
	 * Run one iteration of the test.
	 * Simulates template rendering operations without re-firing global hooks.
	 */
	public function run() {
		// Start output buffering to capture rendered content.
		ob_start();

		// Simulate typical template operations.
		$this->simulate_header();
		$this->simulate_content();
		$this->simulate_sidebar();
		$this->simulate_footer();
		
		// Additional template operations.
		$this->simulate_comments();
		$this->simulate_navigation();

		// Clean output buffer.
		ob_end_clean();
	}

	/**
	 * Simulate header rendering.
	 */
	private function simulate_header() {
		bloginfo( 'name' );
		bloginfo( 'description' );
		bloginfo( 'charset' );
		bloginfo( 'language' );
		wp_title( '|', false, 'right' );
		body_class();
		get_custom_logo();
		
		// Simulate theme mod access.
		get_theme_mod( 'header_textcolor' );
		get_theme_mod( 'background_color' );
	}

	/**
	 * Simulate content rendering.
	 */
	private function simulate_content() {
		// Add randomness to prevent caching.
		$random_offset = wp_rand( 0, 3 );
		
		// Simulate getting and rendering posts.
		$recent_posts = get_posts(
			array(
				'numberposts' => 10,
				'post_status' => 'publish',
				'offset'      => $random_offset,
			)
		);

		foreach ( $recent_posts as $post ) {
			setup_postdata( $post );
			get_the_title( $post );
			get_the_content( null, false, $post );
			get_the_excerpt( $post );
			get_the_permalink( $post );
			get_the_date( '', $post );
			get_the_modified_date( '', $post );
			get_the_author_meta( 'display_name', $post->post_author );
			get_the_author_meta( 'user_url', $post->post_author );
			get_post_class( '', $post );
			has_post_thumbnail( $post );
		}
		wp_reset_postdata();

		// Simulate shortcode processing.
		$content = '[gallery] Some content with [wpbench_test] shortcode.';
		do_shortcode( $content );
		
		// Simulate content filters.
		apply_filters( 'the_content', 'Test content' );
		apply_filters( 'the_excerpt', 'Test excerpt' );
	}

	/**
	 * Simulate sidebar rendering.
	 */
	private function simulate_sidebar() {
		// Simulate widget operations with test sidebar.
		if ( is_active_sidebar( 'wpbench-test-sidebar' ) ) {
			ob_start();
			dynamic_sidebar( 'wpbench-test-sidebar' );
			ob_end_clean();
		}

		// Simulate common sidebar queries.
		get_categories( array( 'number' => 15 ) );
		get_tags( array( 'number' => 15 ) );
		wp_get_archives( array( 'type' => 'monthly', 'limit' => 12, 'echo' => false ) );
		wp_list_pages( array( 'echo' => false, 'depth' => 2 ) );
		
		// Calendar widget simulation.
		get_calendar( false );
	}

	/**
	 * Simulate footer rendering.
	 */
	private function simulate_footer() {
		wp_nav_menu(
			array(
				'theme_location' => 'footer',
				'echo'           => false,
			)
		);
		
		// Footer text and credits.
		bloginfo( 'name' );
		get_bloginfo( 'url' );
	}
	
	/**
	 * Simulate comments section.
	 */
	private function simulate_comments() {
		// Get recent comments.
		$comments = get_comments( array(
			'number' => 10,
			'status' => 'approve',
		) );
		
		foreach ( $comments as $comment ) {
			get_comment_author( $comment );
			get_comment_date( '', $comment );
			get_comment_text( $comment );
			get_comment_link( $comment );
		}
	}
	
	/**
	 * Simulate navigation menus.
	 */
	private function simulate_navigation() {
		// Primary menu.
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'echo'           => false,
		) );
		
		// Breadcrumbs simulation.
		get_post_ancestors( get_the_ID() );
		
		// Pagination.
		paginate_links( array(
			'total' => 10,
			'current' => 1,
		) );
	}

	/**
	 * Cleanup after test iterations.
	 */
	public function cleanup() {
		// Unregister test sidebar.
		unregister_sidebar( 'wpbench-test-sidebar' );
	}
}

