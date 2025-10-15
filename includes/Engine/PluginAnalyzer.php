<?php
/**
 * Plugin Performance Analyzer
 *
 * @package WPBench
 */

namespace WPBench\Engine;

/**
 * Class PluginAnalyzer
 * Analyzes plugin performance impact
 */
class PluginAnalyzer {
	/**
	 * Analyze plugin performance
	 *
	 * @return array Plugin performance data
	 */
	public function analyze() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins    = get_plugins();
		$active_plugins = get_option( 'active_plugins', array() );
		$plugin_data    = array();

		foreach ( $active_plugins as $plugin_path ) {
			if ( ! isset( $all_plugins[ $plugin_path ] ) ) {
				continue;
			}

			$plugin_info = $all_plugins[ $plugin_path ];
			$plugin_slug = dirname( $plugin_path );

			// Analyze plugin impact
			$analysis = $this->analyze_plugin( $plugin_path, $plugin_info );

			$plugin_data[] = array(
				'name'        => $plugin_info['Name'],
				'version'     => $plugin_info['Version'],
				'slug'        => $plugin_slug,
				'path'        => $plugin_path,
				'load_time'   => $analysis['load_time'],
				'memory'      => $analysis['memory'],
				'hooks_count' => $analysis['hooks_count'],
				'impact'      => $analysis['impact'],
			);
		}

		// Sort by impact (high to low)
		usort( $plugin_data, function( $a, $b ) {
			$impact_order = array( 'high' => 3, 'medium' => 2, 'low' => 1 );
			$a_order      = isset( $impact_order[ $a['impact'] ] ) ? $impact_order[ $a['impact'] ] : 0;
			$b_order      = isset( $impact_order[ $b['impact'] ] ) ? $impact_order[ $b['impact'] ] : 0;
			return $b_order - $a_order;
		});

		return $plugin_data;
	}

	/**
	 * Analyze individual plugin
	 *
	 * @param string $plugin_path Plugin path
	 * @param array  $plugin_info Plugin info
	 * @return array Analysis results
	 */
	private function analyze_plugin( $plugin_path, $plugin_info ) {
		global $wp_filter;

		$analysis = array(
			'load_time'   => 0,
			'memory'      => 0,
			'hooks_count' => 0,
			'impact'      => 'low',
		);

		// Count hooks registered by this plugin
		$hooks_count = 0;
		$plugin_file = WP_PLUGIN_DIR . '/' . $plugin_path;
		$plugin_dir  = dirname( $plugin_file );

		foreach ( $wp_filter as $tag => $callbacks ) {
			foreach ( $callbacks as $priority => $functions ) {
				foreach ( $functions as $function ) {
					if ( isset( $function['function'] ) ) {
						$callback = $function['function'];

						// Check if callback belongs to this plugin
						if ( $this->callback_belongs_to_plugin( $callback, $plugin_dir ) ) {
							$hooks_count++;
						}
					}
				}
			}
		}

		$analysis['hooks_count'] = $hooks_count;

		// Estimate impact based on hooks count and known heavy plugins
		if ( $hooks_count > 100 ) {
			$analysis['impact'] = 'high';
		} elseif ( $hooks_count > 50 ) {
			$analysis['impact'] = 'medium';
		} else {
			$analysis['impact'] = 'low';
		}

		// Check for known heavy plugins
		$heavy_plugins = array(
			'woocommerce',
			'elementor',
			'jetpack',
			'wordfence',
			'wpml',
			'wp-rocket',
		);

		$plugin_slug = dirname( $plugin_path );
		if ( in_array( $plugin_slug, $heavy_plugins, true ) ) {
			$analysis['impact'] = 'high';
		}

		return $analysis;
	}

	/**
	 * Check if callback belongs to plugin
	 *
	 * @param mixed  $callback    Callback function
	 * @param string $plugin_dir  Plugin directory
	 * @return bool
	 */
	private function callback_belongs_to_plugin( $callback, $plugin_dir ) {
		if ( is_string( $callback ) && function_exists( $callback ) ) {
			$reflection = new \ReflectionFunction( $callback );
			$filename   = $reflection->getFileName();
			return $filename && strpos( $filename, $plugin_dir ) === 0;
		}

		if ( is_array( $callback ) && isset( $callback[0] ) ) {
			$object = $callback[0];
			if ( is_object( $object ) ) {
				$reflection = new \ReflectionClass( $object );
				$filename   = $reflection->getFileName();
				return $filename && strpos( $filename, $plugin_dir ) === 0;
			}
		}

		return false;
	}
}

