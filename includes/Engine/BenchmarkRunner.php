<?php
/**
 * Benchmark runner.
 *
 * @package WPBench
 */

namespace WPBench\Engine;

use WPBench\Data\RunRepository;
use WPBench\Data\SampleRepository;
use WPBench\Env\FingerprintCollector;
use WPBench\Env\Guards;

/**
 * BenchmarkRunner class.
 */
class BenchmarkRunner {
	/**
	 * Run repository.
	 *
	 * @var RunRepository
	 */
	private $run_repo;

	/**
	 * Sample repository.
	 *
	 * @var SampleRepository
	 */
	private $sample_repo;

	/**
	 * Fingerprint collector.
	 *
	 * @var FingerprintCollector
	 */
	private $fingerprint;

	/**
	 * Guards.
	 *
	 * @var Guards
	 */
	private $guards;

	/**
	 * Current run ID.
	 *
	 * @var int
	 */
	private $run_id;

	/**
	 * Progress callback.
	 *
	 * @var callable
	 */
	private $progress_callback;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->run_repo    = new RunRepository();
		$this->sample_repo = new SampleRepository();
		$this->fingerprint = new FingerprintCollector();
		$this->guards      = new Guards();
	}

	/**
	 * Run quick test.
	 *
	 * @param array $options Test options.
	 * @return array Results.
	 */
	public function run_quick_test( $options = array() ) {
		$defaults = array(
			'iterations' => 30,
			'driver'     => 'wpcli',
			'warmup'     => 3,
		);

		$options = wp_parse_args( $options, $defaults );

		// Create run record.
		$fingerprint_data = $this->fingerprint->collect();
		$warnings         = $this->guards->check();

		$this->run_id = $this->run_repo->create(
			array(
				'type'        => 'quick',
				'driver'      => $options['driver'],
				'iterations'  => $options['iterations'],
				'settings'    => $options,
				'fingerprint' => $fingerprint_data,
				'warnings'    => $warnings,
			)
		);

		// Get subtests.
		$subtests = $this->get_quick_subtests();

		// Run each subtest.
		$total_iterations = $options['warmup'] + $options['iterations'];
		$current_iter     = 0;

		foreach ( $subtests as $subtest ) {
			$this->report_progress( sprintf( 'Running %s...', $subtest->get_name() ), 0 );

			// Setup.
			$subtest->setup();

			// Warm-up iterations.
			for ( $i = 0; $i < $options['warmup']; $i++ ) {
				$subtest->run();
				$current_iter++;
				$this->report_progress( sprintf( 'Warming up %s...', $subtest->get_name() ), ( $current_iter / ( $total_iterations * count( $subtests ) ) ) * 100 );
			}

			// Timed iterations.
			for ( $i = 0; $i < $options['iterations']; $i++ ) {
				// Flush object cache before each iteration to prevent unrealistic caching.
				wp_cache_flush();
				
				$metrics = $this->measure( array( $subtest, 'run' ) );

				// Save sample.
				$this->sample_repo->insert(
					array(
						'run_id'         => $this->run_id,
						'subtest_id'     => $subtest->get_id(),
						'iteration'      => $i,
						'wall_ms'        => $metrics['wall_ms'],
						'cpu_user_ms'    => $metrics['cpu_user_ms'],
						'cpu_sys_ms'     => $metrics['cpu_sys_ms'],
						'mem_peak_bytes' => $metrics['mem_peak_bytes'],
					)
				);

				$current_iter++;
				$this->report_progress( sprintf( 'Running %s...', $subtest->get_name() ), ( $current_iter / ( $total_iterations * count( $subtests ) ) ) * 100 );
			}

			// Cleanup.
			$subtest->cleanup();
		}

		// Calculate scores.
		$scores = $this->calculate_quick_scores();

		// Generate plugin analysis and insights.
		$plugin_analyzer = new PluginAnalyzer();
		$plugin_data     = $plugin_analyzer->analyze();

		$insights_generator = new InsightsGenerator();
		$run_data           = array_merge(
			array(
				'type'           => 'quick',
				'wpbench_score'  => $scores['wpbench_score'],
				'bootstrap_score' => $scores['bootstrap_score'],
				'queryloop_score' => $scores['queryloop_score'],
				'template_score' => $scores['template_score'],
			)
		);
		$insights           = $insights_generator->generate( $run_data, $fingerprint_data );

		// Update run with scores, plugin data, and insights.
		$this->run_repo->update(
			$this->run_id,
			array(
				'status'              => 'completed',
				'ended_at'            => current_time( 'mysql' ),
				'wpbench_score'       => $scores['wpbench_score'],
				'quick_score'         => $scores['wpbench_score'],
				'bootstrap_score'     => $scores['bootstrap_score'],
				'queryloop_score'     => $scores['queryloop_score'],
				'template_score'      => $scores['template_score'],
				'plugin_performance'  => wp_json_encode( $plugin_data ),
				'insights'            => wp_json_encode( $insights ),
			)
		);

		$this->report_progress( 'Test completed!', 100 );

		// Return results.
		return $this->run_repo->get( $this->run_id );
	}

	/**
	 * Get quick test subtests.
	 *
	 * @return array
	 */
	private function get_quick_subtests() {
		return array(
			new Subtests\Bootstrap(),
			new Subtests\QueryLoop(),
			new Subtests\Template(),
		);
	}

	/**
	 * Measure execution of a callable.
	 *
	 * @param callable $callable Callable to measure.
	 * @return array Metrics.
	 */
	private function measure( $callable ) {
		// Get baseline memory.
		$mem_before = memory_get_peak_usage( true );

		// Get baseline CPU time.
		$cpu_before = $this->get_cpu_time();

		// Start timing.
		$start = $this->get_time();

		// Execute callable.
		call_user_func( $callable );

		// Stop timing.
		$end = $this->get_time();

		// Get CPU time after.
		$cpu_after = $this->get_cpu_time();

		// Get memory after.
		$mem_after = memory_get_peak_usage( true );

		return array(
			'wall_ms'        => ( $end - $start ) * 1000,
			'cpu_user_ms'    => isset( $cpu_after['user'] ) ? ( $cpu_after['user'] - $cpu_before['user'] ) * 1000 : null,
			'cpu_sys_ms'     => isset( $cpu_after['sys'] ) ? ( $cpu_after['sys'] - $cpu_before['sys'] ) * 1000 : null,
			'mem_peak_bytes' => $mem_after - $mem_before,
		);
	}

	/**
	 * Get high-resolution time.
	 *
	 * @return float Time in seconds.
	 */
	private function get_time() {
		if ( function_exists( 'hrtime' ) ) {
			return hrtime( true ) / 1e9;
		}
		return microtime( true );
	}

	/**
	 * Get CPU time.
	 *
	 * @return array CPU time (user, sys) in seconds.
	 */
	private function get_cpu_time() {
		if ( ! function_exists( 'getrusage' ) ) {
			return array( 'user' => 0, 'sys' => 0 );
		}

		$ru = getrusage();
		return array(
			'user' => $ru['ru_utime.tv_sec'] + $ru['ru_utime.tv_usec'] / 1e6,
			'sys'  => $ru['ru_stime.tv_sec'] + $ru['ru_stime.tv_usec'] / 1e6,
		);
	}

	/**
	 * Calculate quick test scores.
	 *
	 * @return array Scores.
	 */
	private function calculate_quick_scores() {
		$subtests = $this->get_quick_subtests();
		$scores   = array();
		$total    = 0;

		foreach ( $subtests as $subtest ) {
			$samples = $this->sample_repo->get_by_run( $this->run_id, array( 'subtest_id' => $subtest->get_id() ) );
			$stats   = $this->sample_repo->calculate_stats( $samples, 'wall_ms' );

			// Calculate score: 1000 * (baseline / median).
			$score = 0;
			if ( $stats['median'] > 0 ) {
				$score = 1000 * ( $subtest->get_baseline() / $stats['median'] );
			}

			$scores[ $subtest->get_id() . '_score' ] = round( $score, 2 );
			$total += $score * $subtest->get_weight();
		}

		$scores['wpbench_score'] = round( $total, 2 );

		return $scores;
	}

	/**
	 * Set progress callback.
	 *
	 * @param callable $callback Progress callback.
	 */
	public function set_progress_callback( $callback ) {
		$this->progress_callback = $callback;
	}

	/**
	 * Report progress.
	 *
	 * @param string $message  Progress message.
	 * @param float  $progress Progress percentage (0-100).
	 */
	private function report_progress( $message, $progress ) {
		if ( is_callable( $this->progress_callback ) ) {
			call_user_func( $this->progress_callback, $message, $progress );
		}
	}

	/**
	 * Run URL-based test.
	 *
	 * @param array $urls    URLs to test.
	 * @param array $options Test options.
	 * @return array Results.
	 */
	public function run_url_test( $urls, $options = array() ) {
		$defaults = array(
			'iterations'    => 20,
			'driver'        => 'http',
			'warmup'        => 1,
			'bypass_cache'  => true,
		);

		$options = wp_parse_args( $options, $defaults );

		// Create run record.
		$fingerprint_data = $this->fingerprint->collect();
		$warnings         = $this->guards->check();

		$this->run_id = $this->run_repo->create(
			array(
				'type'        => 'url',
				'driver'      => $options['driver'],
				'iterations'  => $options['iterations'],
				'settings'    => $options,
				'fingerprint' => $fingerprint_data,
				'warnings'    => $warnings,
			)
		);

		// Initialize driver.
		$driver = $this->get_driver( $options['driver'] );

		// Create URL repository.
		$url_repo = new \WPBench\Data\UrlRepository();

		$total_iterations = ( $options['warmup'] + $options['iterations'] ) * count( $urls );
		$current_iter     = 0;

		// Test each URL.
		foreach ( $urls as $index => $url_data ) {
			$url   = is_array( $url_data ) ? $url_data['url'] : $url_data;
			$label = is_array( $url_data ) && isset( $url_data['label'] ) ? $url_data['label'] : $url;

			$this->report_progress( sprintf( 'Testing URL: %s', $label ), ( $current_iter / $total_iterations ) * 100 );

			// Create URL record.
			$url_id = $url_repo->insert(
				array(
					'run_id'     => $this->run_id,
					'url'        => $url,
					'label'      => $label,
					'list_order' => $index,
				)
			);

			// Warm-up.
			for ( $i = 0; $i < $options['warmup']; $i++ ) {
				$driver->run_url( $url, $options, -1 );
				$current_iter++;
			}

			// Timed iterations.
			for ( $i = 0; $i < $options['iterations']; $i++ ) {
				$metrics = $driver->run_url( $url, $options, $i );

				// Save sample.
				$this->sample_repo->insert(
					array(
						'run_id'         => $this->run_id,
						'url_id'         => $url_id,
						'iteration'      => $i,
						'wall_ms'        => $metrics['wall_ms'],
						'cpu_user_ms'    => $metrics['cpu_user_ms'],
						'cpu_sys_ms'     => $metrics['cpu_sys_ms'],
						'mem_peak_bytes' => $metrics['mem_peak_bytes'],
						'ttfb_ms'        => $metrics['ttfb_ms'],
					)
				);

				$current_iter++;
				$this->report_progress( sprintf( 'Testing URL: %s', $label ), ( $current_iter / $total_iterations ) * 100 );
			}

			// Calculate URL stats.
			$samples = $this->sample_repo->get_by_run( $this->run_id, array( 'url_id' => $url_id ) );
			$stats   = $this->sample_repo->calculate_stats( $samples, 'wall_ms' );

			$ttfb_stats = null;
			if ( 'http' === $options['driver'] ) {
				$ttfb_stats = $this->sample_repo->calculate_stats( $samples, 'ttfb_ms' );
			}

			// Update URL record with stats.
			$url_repo->update(
				$url_id,
				array(
					'median_wall_ms' => $stats['median'],
					'p95_wall_ms'    => $stats['p95'],
					'median_ttfb_ms' => $ttfb_stats ? $ttfb_stats['median'] : null,
				)
			);
		}

		// Calculate overall URL score.
		$url_score = $this->calculate_url_score();

		// Update run with score.
		$this->run_repo->update(
			$this->run_id,
			array(
				'status'        => 'completed',
				'ended_at'      => current_time( 'mysql' ),
				'url_score'     => $url_score,
				'wpbench_score' => $url_score,
			)
		);

		$this->report_progress( 'Test completed!', 100 );

		// Return results.
		return $this->run_repo->get( $this->run_id );
	}

	/**
	 * Get driver instance.
	 *
	 * @param string $driver Driver name.
	 * @return object Driver instance.
	 */
	private function get_driver( $driver ) {
		switch ( $driver ) {
			case 'http':
				return new Drivers\HttpDriver();
			case 'wpcli':
			default:
				return new Drivers\WpCliDriver();
		}
	}

	/**
	 * Calculate URL score.
	 *
	 * @return float Score.
	 */
	private function calculate_url_score() {
		$url_repo = new \WPBench\Data\UrlRepository();
		$urls     = $url_repo->get_by_run( $this->run_id );

		if ( empty( $urls ) ) {
			return 0;
		}

		// Calculate average normalized score.
		// Using a baseline of 200ms for a typical WordPress page.
		$baseline = 200.0;
		$scores   = array();

		foreach ( $urls as $url ) {
			if ( $url->median_wall_ms > 0 ) {
				$score = 1000 * ( $baseline / $url->median_wall_ms );
				$scores[] = $score;

				// Update URL with its score.
				$url_repo->update( $url->id, array( 'score' => round( $score, 2 ) ) );
			}
		}

		// Return average.
		return ! empty( $scores ) ? round( array_sum( $scores ) / count( $scores ), 2 ) : 0;
	}

	/**
	 * Get current run ID.
	 *
	 * @return int
	 */
	public function get_run_id() {
		return $this->run_id;
	}
}

