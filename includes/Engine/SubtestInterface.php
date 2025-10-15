<?php
/**
 * Subtest interface.
 *
 * @package WPBench
 */

namespace WPBench\Engine;

/**
 * SubtestInterface.
 */
interface SubtestInterface {
	/**
	 * Get subtest ID.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Get subtest name.
	 *
	 * @return string
	 */
	public function get_name();

	/**
	 * Get subtest weight for composite score.
	 *
	 * @return float
	 */
	public function get_weight();

	/**
	 * Get baseline time in milliseconds.
	 *
	 * @return float
	 */
	public function get_baseline();

	/**
	 * Setup before test iterations.
	 */
	public function setup();

	/**
	 * Run one iteration of the test.
	 *
	 * @return void
	 */
	public function run();

	/**
	 * Cleanup after test iterations.
	 */
	public function cleanup();
}

