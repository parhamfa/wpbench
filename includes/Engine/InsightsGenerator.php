<?php
/**
 * Insights and Recommendations Generator
 *
 * @package WPBench
 */

namespace WPBench\Engine;

/**
 * Class InsightsGenerator
 * Generates insights and recommendations based on benchmark results
 */
class InsightsGenerator {
	/**
	 * Generate insights from benchmark results
	 *
	 * @param array $run_data   Run data
	 * @param array $fingerprint Environment fingerprint
	 * @return array Insights array
	 */
	public function generate( $run_data, $fingerprint ) {
		$insights = array();

		// Analyze score
		$score = isset( $run_data['wpbench_score'] ) ? floatval( $run_data['wpbench_score'] ) : 0;
		$insights = array_merge( $insights, $this->analyze_score( $score ) );

		// Analyze OPcache
		if ( isset( $fingerprint['opcache'] ) ) {
			$insights = array_merge( $insights, $this->analyze_opcache( $fingerprint['opcache'] ) );
		}

		// Analyze PHP version
		if ( isset( $fingerprint['php'] ) ) {
			$insights = array_merge( $insights, $this->analyze_php( $fingerprint['php'] ) );
		}

		// Analyze database
		if ( isset( $fingerprint['database'] ) ) {
			$insights = array_merge( $insights, $this->analyze_database( $fingerprint['database'] ) );
		}

		// Analyze WordPress
		if ( isset( $fingerprint['wordpress'] ) ) {
			$insights = array_merge( $insights, $this->analyze_wordpress( $fingerprint['wordpress'] ) );
		}

		// Analyze subtest performance for quick tests
		if ( isset( $run_data['type'] ) && $run_data['type'] === 'quick' ) {
			$insights = array_merge( $insights, $this->analyze_subtests( $run_data ) );
		}

		return $insights;
	}

	/**
	 * Analyze overall score
	 *
	 * @param float $score Benchmark score
	 * @return array Insights
	 */
	private function analyze_score( $score ) {
		$insights = array();

		if ( $score >= 1500 ) {
			$insights[] = array(
				'type'        => 'success',
				'icon'        => 'lightbulb',
				'title'       => __( 'Excellent Performance', 'wpbench' ),
				'description' => __( 'Your WordPress site is running significantly faster than the baseline. Great hardware and configuration!', 'wpbench' ),
			);
		} elseif ( $score >= 1000 ) {
			$insights[] = array(
				'type'        => 'success',
				'icon'        => 'lightbulb',
				'title'       => __( 'Good Performance', 'wpbench' ),
				'description' => __( 'Your WordPress site is performing well. Performance is at or above the baseline.', 'wpbench' ),
			);
		} elseif ( $score >= 700 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'warning',
				'title'       => __( 'Below Average Performance', 'wpbench' ),
				'description' => __( 'Your site is performing below the baseline. Consider upgrading your hosting or optimizing your configuration.', 'wpbench' ),
			);
		} else {
			$insights[] = array(
				'type'        => 'danger',
				'icon'        => 'warning',
				'title'       => __( 'Poor Performance', 'wpbench' ),
				'description' => __( 'Your site is significantly slower than the baseline. Immediate action recommended to improve performance.', 'wpbench' ),
			);
		}

		return $insights;
	}

	/**
	 * Analyze OPcache configuration
	 *
	 * @param array $opcache OPcache data
	 * @return array Insights
	 */
	private function analyze_opcache( $opcache ) {
		$insights = array();

		if ( ! $opcache['enabled'] ) {
			$insights[] = array(
				'type'        => 'danger',
				'icon'        => 'warning',
				'title'       => __( 'OPcache Disabled', 'wpbench' ),
				'description' => __( 'OPcache is disabled. Enabling OPcache can dramatically improve PHP performance (typically 2-3x faster). Contact your hosting provider to enable it.', 'wpbench' ),
			);
		} else {
			// Check memory settings
			if ( isset( $opcache['memory_consumption'] ) && $opcache['memory_consumption'] < 64 ) {
				$insights[] = array(
					'type'        => 'warning',
					'icon'        => 'lightbulb',
					'title'       => __( 'Low OPcache Memory', 'wpbench' ),
					'description' => sprintf(
						__( 'OPcache memory is set to %dMB. Consider increasing to at least 128MB for better performance.', 'wpbench' ),
						$opcache['memory_consumption']
					),
				);
			}
		}

		return $insights;
	}

	/**
	 * Analyze PHP version
	 *
	 * @param array $php PHP data
	 * @return array Insights
	 */
	private function analyze_php( $php ) {
		$insights = array();

		$version = isset( $php['version'] ) ? $php['version'] : '';
		$major_version = (int) explode( '.', $version )[0];

		if ( $major_version < 8 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'lightbulb',
				'title'       => __( 'Outdated PHP Version', 'wpbench' ),
				'description' => sprintf(
					__( 'You are running PHP %s. Upgrading to PHP 8.0+ can provide significant performance improvements (20-40%% faster).', 'wpbench' ),
					$version
				),
			);
		} elseif ( $major_version >= 8 ) {
			$insights[] = array(
				'type'        => 'success',
				'icon'        => 'lightbulb',
				'title'       => __( 'Modern PHP Version', 'wpbench' ),
				'description' => sprintf(
					__( 'Great! You are running PHP %s, which provides excellent performance.', 'wpbench' ),
					$version
				),
			);
		}

		return $insights;
	}

	/**
	 * Analyze database
	 *
	 * @param array $database Database data
	 * @return array Insights
	 */
	private function analyze_database( $database ) {
		$insights = array();

		$version = isset( $database['version'] ) ? $database['version'] : '';

		// Check for MySQL version
		if ( strpos( strtolower( $version ), 'mysql' ) !== false ) {
			preg_match( '/(\d+)\.(\d+)/', $version, $matches );
			if ( isset( $matches[1] ) ) {
				$major = (int) $matches[1];
				if ( $major < 8 ) {
					$insights[] = array(
						'type'        => 'info',
						'icon'        => 'lightbulb',
						'title'       => __( 'Consider MySQL Upgrade', 'wpbench' ),
						'description' => sprintf(
							__( 'You are running %s. MySQL 8.0+ offers improved performance and features.', 'wpbench' ),
							$version
						),
					);
				}
			}
		}

		return $insights;
	}

	/**
	 * Analyze WordPress configuration
	 *
	 * @param array $wordpress WordPress data
	 * @return array Insights
	 */
	private function analyze_wordpress( $wordpress ) {
		$insights = array();

		$plugins_count = isset( $wordpress['plugins_count'] ) ? intval( $wordpress['plugins_count'] ) : 0;

		if ( $plugins_count > 30 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'warning',
				'title'       => __( 'Many Active Plugins', 'wpbench' ),
				'description' => sprintf(
					__( 'You have %d active plugins. Each plugin adds overhead. Consider reviewing and deactivating unused plugins.', 'wpbench' ),
					$plugins_count
				),
			);
		}

		return $insights;
	}

	/**
	 * Analyze subtest performance
	 *
	 * @param array $run_data Run data
	 * @return array Insights
	 */
	private function analyze_subtests( $run_data ) {
		$insights = array();

		$bootstrap_score = isset( $run_data['bootstrap_score'] ) ? floatval( $run_data['bootstrap_score'] ) : 0;
		$queryloop_score = isset( $run_data['queryloop_score'] ) ? floatval( $run_data['queryloop_score'] ) : 0;
		$template_score  = isset( $run_data['template_score'] ) ? floatval( $run_data['template_score'] ) : 0;

		// Check for bottlenecks
		$avg_score = ( $bootstrap_score + $queryloop_score + $template_score ) / 3;

		if ( $bootstrap_score < $avg_score * 0.7 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'lightbulb',
				'title'       => __( 'Slow Bootstrap Performance', 'wpbench' ),
				'description' => __( 'WordPress core loading is slower than expected. This could be due to server I/O performance or PHP configuration.', 'wpbench' ),
			);
		}

		if ( $queryloop_score < $avg_score * 0.7 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'warning',
				'title'       => __( 'Database Performance Issue', 'wpbench' ),
				'description' => __( 'Database queries are slower than expected. Consider optimizing your database, adding indexes, or upgrading your database server.', 'wpbench' ),
			);
		}

		if ( $template_score < $avg_score * 0.7 ) {
			$insights[] = array(
				'type'        => 'warning',
				'icon'        => 'lightbulb',
				'title'       => __( 'Template Rendering Slow', 'wpbench' ),
				'description' => __( 'Template rendering is slower than expected. This could be due to complex theme code or insufficient server resources.', 'wpbench' ),
			);
		}

		return $insights;
	}
}

