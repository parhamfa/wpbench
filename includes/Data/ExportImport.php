<?php
/**
 * Export/Import functionality.
 *
 * @package WPBench
 */

namespace WPBench\Data;

/**
 * ExportImport class.
 */
class ExportImport {
	/**
	 * Export a run to JSON.
	 *
	 * @param int $run_id Run ID.
	 * @return array|false Export data or false on failure.
	 */
	public function export( $run_id ) {
		$run_repo    = new RunRepository();
		$sample_repo = new SampleRepository();
		$url_repo    = new UrlRepository();

		$run = $run_repo->get( $run_id );
		if ( ! $run ) {
			return false;
		}

		// Get samples.
		$samples = $sample_repo->get_by_run( $run_id );

		// Get URLs if applicable.
		$urls = array();
		if ( 'url' === $run->type ) {
			$urls = $url_repo->get_by_run( $run_id );
		}

		// Build export data.
		$data = array(
			'version'     => WPBENCH_VERSION,
			'exported_at' => current_time( 'mysql' ),
			'run'         => $run,
			'samples'     => $samples,
			'urls'        => $urls,
			'signature'   => '', // Placeholder for signature.
		);

		// Generate signature.
		$data['signature'] = $this->generate_signature( $data );

		return $data;
	}

	/**
	 * Import a run from JSON.
	 *
	 * @param array $data Import data.
	 * @return int|false Run ID or false on failure.
	 */
	public function import( $data ) {
		// Validate data.
		if ( ! $this->validate_import_data( $data ) ) {
			return false;
		}

		// Verify signature.
		if ( ! $this->verify_signature( $data ) ) {
			// Note: We continue even if signature fails, but log it.
			error_log( 'WPBench: Import signature verification failed.' );
		}

		$run_repo    = new RunRepository();
		$sample_repo = new SampleRepository();
		$url_repo    = new UrlRepository();

		// Create new run (exclude ID).
		$run_data = (array) $data['run'];
		unset( $run_data['id'] );
		$run_data['started_at'] = current_time( 'mysql' );

		$new_run_id = $run_repo->create( $run_data );
		if ( ! $new_run_id ) {
			return false;
		}

		// Import samples.
		if ( ! empty( $data['samples'] ) ) {
			foreach ( $data['samples'] as $sample ) {
				$sample_data           = (array) $sample;
				$sample_data['run_id'] = $new_run_id;
				unset( $sample_data['id'] );
				$sample_repo->insert( $sample_data );
			}
		}

		// Import URLs.
		if ( ! empty( $data['urls'] ) ) {
			foreach ( $data['urls'] as $url ) {
				$url_data           = (array) $url;
				$url_data['run_id'] = $new_run_id;
				unset( $url_data['id'] );
				$url_repo->insert( $url_data );
			}
		}

		return $new_run_id;
	}

	/**
	 * Validate import data.
	 *
	 * @param array $data Import data.
	 * @return bool Valid.
	 */
	private function validate_import_data( $data ) {
		if ( ! is_array( $data ) ) {
			return false;
		}

		if ( ! isset( $data['version'] ) || ! isset( $data['run'] ) ) {
			return false;
		}

		// Check version compatibility (simple check).
		$import_version = $data['version'];
		$current_version = WPBENCH_VERSION;

		// Allow imports from same major version.
		$import_major = explode( '.', $import_version )[0];
		$current_major = explode( '.', $current_version )[0];

		if ( $import_major !== $current_major ) {
			return false;
		}

		return true;
	}

	/**
	 * Generate signature for export data.
	 *
	 * @param array $data Export data.
	 * @return string Signature.
	 */
	private function generate_signature( $data ) {
		// Remove signature field if present.
		unset( $data['signature'] );

		// Use WordPress auth key as secret.
		$secret = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'wpbench-default-secret';

		// Generate HMAC signature.
		$payload   = wp_json_encode( $data );
		$signature = hash_hmac( 'sha256', $payload, $secret );

		return $signature;
	}

	/**
	 * Verify signature of import data.
	 *
	 * @param array $data Import data.
	 * @return bool Valid.
	 */
	private function verify_signature( $data ) {
		if ( ! isset( $data['signature'] ) ) {
			return false;
		}

		$provided_signature = $data['signature'];
		$expected_signature = $this->generate_signature( $data );

		return hash_equals( $expected_signature, $provided_signature );
	}

	/**
	 * Export run to JSON file.
	 *
	 * @param int    $run_id   Run ID.
	 * @param string $filename Output filename.
	 * @return bool Success.
	 */
	public function export_to_file( $run_id, $filename ) {
		$data = $this->export( $run_id );
		if ( ! $data ) {
			return false;
		}

		$json = wp_json_encode( $data, JSON_PRETTY_PRINT );
		return file_put_contents( $filename, $json ) !== false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Import run from JSON file.
	 *
	 * @param string $filename Input filename.
	 * @return int|false Run ID or false on failure.
	 */
	public function import_from_file( $filename ) {
		if ( ! file_exists( $filename ) ) {
			return false;
		}

		$json = file_get_contents( $filename ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( $json, true );

		if ( ! $data ) {
			return false;
		}

		return $this->import( $data );
	}
}

