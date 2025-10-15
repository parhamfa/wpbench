<?php
/**
 * WP-CLI commands.
 *
 * @package WPBench
 */

namespace WPBench\Cli;

use WPBench\Engine\BenchmarkRunner;
use WPBench\Data\ExportImport;
use WP_CLI;
use WP_CLI_Command;

/**
 * WPBench CLI commands.
 */
class Commands extends WP_CLI_Command {
	/**
	 * Run quick benchmark test.
	 *
	 * ## OPTIONS
	 *
	 * [--iterations=<number>]
	 * : Number of iterations to run.
	 * ---
	 * default: 30
	 * ---
	 *
	 * [--driver=<driver>]
	 * : Driver to use (wpcli or http).
	 * ---
	 * default: wpcli
	 * options:
	 *   - wpcli
	 *   - http
	 * ---
	 *
	 * [--output=<file>]
	 * : Output file for JSON export.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp wpbench quick
	 *     wp wpbench quick --iterations=50
	 *     wp wpbench quick --driver=http --format=json
	 *     wp wpbench quick --output=result.json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function quick( $args, $assoc_args ) {
		$iterations = isset( $assoc_args['iterations'] ) ? (int) $assoc_args['iterations'] : 30;
		$driver     = isset( $assoc_args['driver'] ) ? $assoc_args['driver'] : 'wpcli';
		$format     = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		$output     = isset( $assoc_args['output'] ) ? $assoc_args['output'] : null;

		WP_CLI::log( 'Starting quick benchmark test...' );
		WP_CLI::log( sprintf( 'Iterations: %d, Driver: %s', $iterations, $driver ) );
		WP_CLI::log( '' );

		$runner = new BenchmarkRunner();

		// Set progress callback.
		$runner->set_progress_callback(
			function ( $message, $progress ) {
				WP_CLI::log( sprintf( '[%3d%%] %s', (int) $progress, $message ) );
			}
		);

		// Run test.
		$result = $runner->run_quick_test(
			array(
				'iterations' => $iterations,
				'driver'     => $driver,
			)
		);

		WP_CLI::log( '' );
		WP_CLI::success( 'Benchmark completed!' );
		WP_CLI::log( '' );

		// Display results.
		if ( 'json' === $format ) {
			WP_CLI::log( wp_json_encode( $result, JSON_PRETTY_PRINT ) );
		} elseif ( 'yaml' === $format ) {
			WP_CLI::log( WP_CLI\Utils\mustache_render( '{{#result}}{{key}}: {{value}}\n{{/result}}', array( 'result' => $result ) ) );
		} else {
			$this->display_quick_results( $result );
		}

		// Export to file if requested.
		if ( $output ) {
			$exporter = new ExportImport();
			$success  = $exporter->export_to_file( $result->id, $output );
			if ( $success ) {
				WP_CLI::success( sprintf( 'Results exported to: %s', $output ) );
			} else {
				WP_CLI::error( 'Failed to export results.' );
			}
		}
	}

	/**
	 * Run URL-based benchmark test.
	 *
	 * ## OPTIONS
	 *
	 * [--file=<file>]
	 * : File containing URLs (one per line).
	 *
	 * [--url=<url>]
	 * : Single URL to test.
	 *
	 * [--iterations=<number>]
	 * : Number of iterations per URL.
	 * ---
	 * default: 20
	 * ---
	 *
	 * [--driver=<driver>]
	 * : Driver to use (wpcli or http).
	 * ---
	 * default: http
	 * options:
	 *   - wpcli
	 *   - http
	 * ---
	 *
	 * [--respect-cache]
	 * : Respect caches (don't bypass).
	 *
	 * [--output=<file>]
	 * : Output file for JSON export.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp wpbench urls --url="/"
	 *     wp wpbench urls --file=urls.txt --iterations=30
	 *     wp wpbench urls --url="/" --driver=wpcli
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function urls( $args, $assoc_args ) {
		$iterations   = isset( $assoc_args['iterations'] ) ? (int) $assoc_args['iterations'] : 20;
		$driver       = isset( $assoc_args['driver'] ) ? $assoc_args['driver'] : 'http';
		$format       = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		$output       = isset( $assoc_args['output'] ) ? $assoc_args['output'] : null;
		$bypass_cache = ! isset( $assoc_args['respect-cache'] );

		// Get URLs.
		$urls = array();

		if ( isset( $assoc_args['url'] ) ) {
			$urls[] = $assoc_args['url'];
		} elseif ( isset( $assoc_args['file'] ) ) {
			$file = $assoc_args['file'];
			if ( ! file_exists( $file ) ) {
				WP_CLI::error( sprintf( 'File not found: %s', $file ) );
			}
			$lines = file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file
			$urls  = array_filter( array_map( 'trim', $lines ) );
		} else {
			WP_CLI::error( 'Please provide --url or --file parameter.' );
		}

		if ( empty( $urls ) ) {
			WP_CLI::error( 'No URLs to test.' );
		}

		WP_CLI::log( 'Starting URL benchmark test...' );
		WP_CLI::log( sprintf( 'URLs: %d, Iterations: %d, Driver: %s', count( $urls ), $iterations, $driver ) );
		WP_CLI::log( '' );

		$runner = new BenchmarkRunner();

		// Set progress callback.
		$runner->set_progress_callback(
			function ( $message, $progress ) {
				WP_CLI::log( sprintf( '[%3d%%] %s', (int) $progress, $message ) );
			}
		);

		// Run test.
		$result = $runner->run_url_test(
			$urls,
			array(
				'iterations'   => $iterations,
				'driver'       => $driver,
				'bypass_cache' => $bypass_cache,
			)
		);

		WP_CLI::log( '' );
		WP_CLI::success( 'Benchmark completed!' );
		WP_CLI::log( '' );

		// Display results.
		if ( 'json' === $format ) {
			WP_CLI::log( wp_json_encode( $result, JSON_PRETTY_PRINT ) );
		} else {
			$this->display_url_results( $result );
		}

		// Export to file if requested.
		if ( $output ) {
			$exporter = new ExportImport();
			$success  = $exporter->export_to_file( $result->id, $output );
			if ( $success ) {
				WP_CLI::success( sprintf( 'Results exported to: %s', $output ) );
			} else {
				WP_CLI::error( 'Failed to export results.' );
			}
		}
	}

	/**
	 * Display quick test results.
	 *
	 * @param object $result Result object.
	 */
	private function display_quick_results( $result ) {
		WP_CLI::log( WP_CLI::colorize( '%GWPBench Score: %Y' . $result->wpbench_score . '%n' ) );
		WP_CLI::log( '' );

		// Subtest scores.
		WP_CLI::log( 'Subtest Scores:' );
		WP_CLI::log( sprintf( '  Bootstrap:     %.2f', $result->bootstrap_score ) );
		WP_CLI::log( sprintf( '  Query + Loop:  %.2f', $result->queryloop_score ) );
		WP_CLI::log( sprintf( '  Template:      %.2f', $result->template_score ) );
		WP_CLI::log( '' );

		// Environment.
		if ( ! empty( $result->fingerprint ) ) {
			WP_CLI::log( 'Environment:' );
			if ( isset( $result->fingerprint['cpu'] ) ) {
				WP_CLI::log( sprintf( '  CPU: %s (%d cores)', $result->fingerprint['cpu']['model'], $result->fingerprint['cpu']['cores'] ) );
			}
			if ( isset( $result->fingerprint['php'] ) ) {
				WP_CLI::log( sprintf( '  PHP: %s (%s)', $result->fingerprint['php']['version'], $result->fingerprint['php']['sapi'] ) );
			}
		}

		// Warnings.
		if ( ! empty( $result->warnings ) ) {
			WP_CLI::log( '' );
			WP_CLI::warning( 'Warnings:' );
			foreach ( $result->warnings as $warning ) {
				WP_CLI::log( '  ' . $warning['message'] );
			}
		}
	}

	/**
	 * Display URL test results.
	 *
	 * @param object $result Result object.
	 */
	private function display_url_results( $result ) {
		WP_CLI::log( WP_CLI::colorize( '%GWPB ench Score: %Y' . $result->url_score . '%n' ) );
		WP_CLI::log( '' );

		// Get URL details.
		$url_repo = new \WPBench\Data\UrlRepository();
		$urls     = $url_repo->get_by_run( $result->id );

		if ( ! empty( $urls ) ) {
			WP_CLI::log( 'URL Results:' );
			foreach ( $urls as $url ) {
				WP_CLI::log( sprintf( '  %s', $url->label ) );
				WP_CLI::log( sprintf( '    Median: %.2f ms, P95: %.2f ms, Score: %.2f', $url->median_wall_ms, $url->p95_wall_ms, $url->score ) );
			}
		}
	}
}

