<?php
/**
 * REST API controller.
 *
 * @package WPBench
 */

namespace WPBench\Http;

use WPBench\Engine\BenchmarkRunner;
use WPBench\Data\RunRepository;
use WPBench\Data\SampleRepository;
use WPBench\Data\UrlRepository;
use WPBench\Data\Schema;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * RestController class.
 */
class RestController {
	/**
	 * Namespace.
	 *
	 * @var string
	 */
	private $namespace = 'wpbench/v1';

	/**
	 * Ensure database tables exist.
	 */
	private function ensure_tables_exist() {
		$schema = new Schema();
		$schema->create_tables();
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes() {
		// Run quick test.
		register_rest_route(
			$this->namespace,
			'/test/quick',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'run_quick_test' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Run URL test.
		register_rest_route(
			$this->namespace,
			'/test/url',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'run_url_test' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Get runs.
		register_rest_route(
			$this->namespace,
			'/runs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_runs' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Get run.
		register_rest_route(
			$this->namespace,
			'/runs/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_run' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Delete run.
		register_rest_route(
			$this->namespace,
			'/runs/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_run' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Export run.
		register_rest_route(
			$this->namespace,
			'/runs/(?P<id>\d+)/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'export_run' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Import run.
		register_rest_route(
			$this->namespace,
			'/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_run' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Get settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_settings' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Update settings.
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_settings' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Check permission.
	 *
	 * @return bool
	 */
	public function check_permission() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Run quick test.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function run_quick_test( $request ) {
		$this->ensure_tables_exist();
		
		$iterations = $request->get_param( 'iterations' );
		$driver     = $request->get_param( 'driver' );

		$runner = new BenchmarkRunner();
		$result = $runner->run_quick_test(
			array(
				'iterations' => $iterations ? (int) $iterations : 30,
				'driver'     => $driver ? sanitize_text_field( $driver ) : 'wpcli',
			)
		);

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Run URL test.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function run_url_test( $request ) {
		$this->ensure_tables_exist();
		
		$urls        = $request->get_param( 'urls' );
		$iterations  = $request->get_param( 'iterations' );
		$driver      = $request->get_param( 'driver' );
		$bypass_cache = $request->get_param( 'bypass_cache' );

		if ( empty( $urls ) || ! is_array( $urls ) ) {
			return new WP_Error( 'invalid_urls', 'URLs are required and must be an array.', array( 'status' => 400 ) );
		}

		$runner = new BenchmarkRunner();
		$result = $runner->run_url_test(
			$urls,
			array(
				'iterations'   => $iterations ? (int) $iterations : 20,
				'driver'       => $driver ? sanitize_text_field( $driver ) : 'http',
				'bypass_cache' => ! is_null( $bypass_cache ) ? (bool) $bypass_cache : true,
			)
		);

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Get runs.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response.
	 */
	public function get_runs( $request ) {
		$this->ensure_tables_exist();
		
		$repo = new RunRepository();
		$type = $request->get_param( 'type' );
		$limit = $request->get_param( 'limit' );

		$args = array(
			'limit' => $limit ? (int) $limit : 50,
		);

		if ( $type ) {
			$args['type'] = sanitize_text_field( $type );
		}

		$runs = $repo->get_all( $args );
		$count = $repo->count( $args );

		return new WP_REST_Response(
			array(
				'runs'  => $runs,
				'total' => $count,
			),
			200
		);
	}

	/**
	 * Get run.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function get_run( $request ) {
		$run_id = (int) $request->get_param( 'id' );
		$repo   = new RunRepository();
		$run    = $repo->get( $run_id );

		if ( ! $run ) {
			return new WP_Error( 'run_not_found', 'Run not found.', array( 'status' => 404 ) );
		}

		// Get samples.
		$sample_repo = new SampleRepository();
		$samples     = $sample_repo->get_by_run( $run_id );

		// Get URLs if applicable.
		$urls = array();
		if ( 'url' === $run->type ) {
			$url_repo = new UrlRepository();
			$urls     = $url_repo->get_by_run( $run_id );
		}

		return new WP_REST_Response(
			array(
				'run'     => $run,
				'samples' => $samples,
				'urls'    => $urls,
			),
			200
		);
	}

	/**
	 * Delete run.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function delete_run( $request ) {
		$run_id = (int) $request->get_param( 'id' );
		$repo   = new RunRepository();
		$result = $repo->delete( $run_id );

		if ( ! $result ) {
			return new WP_Error( 'delete_failed', 'Failed to delete run.', array( 'status' => 500 ) );
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Export run.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function export_run( $request ) {
		$run_id = (int) $request->get_param( 'id' );

		$exporter = new \WPBench\Data\ExportImport();
		$data     = $exporter->export( $run_id );

		if ( ! $data ) {
			return new WP_Error( 'export_failed', 'Failed to export run.', array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * Import run.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	public function import_run( $request ) {
		$data = $request->get_param( 'data' );

		if ( empty( $data ) ) {
			return new WP_Error( 'invalid_data', 'Import data is required.', array( 'status' => 400 ) );
		}

		$importer = new \WPBench\Data\ExportImport();
		$run_id   = $importer->import( $data );

		if ( ! $run_id ) {
			return new WP_Error( 'import_failed', 'Failed to import run.', array( 'status' => 500 ) );
		}

		return new WP_REST_Response( array( 'run_id' => $run_id ), 200 );
	}

	/**
	 * Get settings.
	 *
	 * @return WP_REST_Response Response.
	 */
	public function get_settings() {
		$settings = get_option( 'wpbench_settings', array() );
		return new WP_REST_Response( $settings, 200 );
	}

	/**
	 * Update settings.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response.
	 */
	public function update_settings( $request ) {
		$settings = $request->get_json_params();
		update_option( 'wpbench_settings', $settings );
		return new WP_REST_Response( $settings, 200 );
	}
}

