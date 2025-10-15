<?php
/**
 * Uninstall script.
 *
 * @package WPBench
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check if user wants to retain data.
$settings = get_option( 'wpbench_settings', array() );
if ( isset( $settings['retain_data_uninstall'] ) && $settings['retain_data_uninstall'] ) {
	// User wants to keep data, exit.
	return;
}

// Delete options.
delete_option( 'wpbench_version' );
delete_option( 'wpbench_settings' );

// Drop tables.
global $wpdb;

$tables = array(
	$wpdb->prefix . 'wpbench_runs',
	$wpdb->prefix . 'wpbench_samples',
	$wpdb->prefix . 'wpbench_urls',
);

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Clean up any test posts that might have been left behind.
$test_posts = get_posts(
	array(
		'post_type'      => 'wpbench_post',
		'posts_per_page' => -1,
		'post_status'    => 'any',
	)
);

foreach ( $test_posts as $post ) {
	wp_delete_post( $post->ID, true );
}

