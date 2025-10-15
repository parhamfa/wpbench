<?php
/**
 * Plugin Name: WPBench
 * Plugin URI: https://github.com/parhamfa/wpbench
 * Description: Hardware-focused WordPress benchmarking. Compare CPU performance across hosting environments with reproducible, single-thread tests.
 * Version: 1.0.1
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Author: Parham Fatemi
 * Author URI: https://github.com/parhamfa
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wpbench
 * Domain Path: /languages
 *
 * @package WPBench
 */

namespace WPBench;

defined( 'ABSPATH' ) || exit;

// Define plugin constants.
define( 'WPBENCH_VERSION', '1.0.1' );
define( 'WPBENCH_FILE', __FILE__ );
define( 'WPBENCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPBENCH_URL', plugin_dir_url( __FILE__ ) );
define( 'WPBENCH_BASENAME', plugin_basename( __FILE__ ) );

// Composer autoloader.
if ( file_exists( WPBENCH_PATH . 'vendor/autoload.php' ) ) {
	require_once WPBENCH_PATH . 'vendor/autoload.php';
}

// Manual autoloader fallback for non-composer environments.
spl_autoload_register(
	function ( $class ) {
		$prefix   = 'WPBench\\';
		$base_dir = WPBENCH_PATH . 'includes/';

		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

/**
 * Main plugin class.
 */
final class Plugin {
	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		register_activation_hook( WPBENCH_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( WPBENCH_FILE, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade_db' ) );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		// CLI commands.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'wpbench', 'WPBench\\Cli\\Commands' );
		}
	}

	/**
	 * Activation hook.
	 */
	public function activate() {
		$schema = new Data\Schema();
		$schema->create_tables();
		$schema->maybe_upgrade();

		// Set default options.
		add_option( 'wpbench_version', WPBENCH_VERSION );
		add_option(
			'wpbench_settings',
			array(
				'quick_iterations'     => 30,
				'url_iterations'       => 20,
				'dataset_size'         => 200,
				'bypass_cache'         => true,
				'retain_data_uninstall' => false,
			)
		);

		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook.
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Load text domain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wpbench', false, dirname( WPBENCH_BASENAME ) . '/languages' );
	}

	/**
	 * Check if database needs upgrading.
	 */
	public function maybe_upgrade_db() {
		$installed_version = get_option( 'wpbench_version', '0.0.0' );
		if ( version_compare( $installed_version, WPBENCH_VERSION, '<' ) ) {
			$schema = new Data\Schema();
			$schema->create_tables();
			$schema->maybe_upgrade();
			update_option( 'wpbench_version', WPBENCH_VERSION );
		}
	}

	/**
	 * Initialize plugin.
	 */
	public function init() {
		// Check version and maybe upgrade schema.
		$installed_version = get_option( 'wpbench_version', '0.0.0' );
		if ( version_compare( $installed_version, WPBENCH_VERSION, '<' ) ) {
			$schema = new Data\Schema();
			$schema->maybe_upgrade();
			update_option( 'wpbench_version', WPBENCH_VERSION );
		}

		// Register custom post type for test data.
		register_post_type(
			'wpbench_post',
			array(
				'public'   => false,
				'supports' => array( 'title', 'editor', 'author', 'custom-fields' ),
			)
		);

		// Initialize bypass middleware.
		$bypass = new Http\BypassMiddleware();
		$bypass->init();
	}

	/**
	 * Register admin menu.
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'WPBench', 'wpbench' ),
			__( 'WPBench', 'wpbench' ),
			'manage_options',
			'wpbench',
			array( $this, 'render_admin_page' ),
			'dashicons-performance',
			30
		);
	}

	/**
	 * Render admin page.
	 */
	public function render_admin_page() {
		echo '<div id="wpbench-admin-root"></div>';
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_wpbench' !== $hook ) {
			return;
		}

		$asset_file = WPBENCH_PATH . 'admin/assets/build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			'wpbench-admin',
			WPBENCH_URL . 'admin/assets/build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'wpbench-admin',
			WPBENCH_URL . 'admin/assets/build/style-index.css',
			array( 'wp-components' ),
			$asset['version']
		);

		wp_localize_script(
			'wpbench-admin',
			'wpbenchSettings',
			array(
				'apiUrl'      => rest_url( 'wpbench/v1' ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'siteUrl'     => home_url(),
				'pluginUrl'   => WPBENCH_URL,
				'version'     => WPBENCH_VERSION,
				'settings'    => get_option( 'wpbench_settings', array() ),
			)
		);
	}

	/**
	 * Register REST routes.
	 */
	public function register_rest_routes() {
		$controller = new Http\RestController();
		$controller->register_routes();
	}
}

// Initialize plugin.
Plugin::instance();

