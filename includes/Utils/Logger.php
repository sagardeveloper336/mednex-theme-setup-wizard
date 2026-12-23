<?php
/**
 * Simple in-request log collector, shipped back over AJAX for console output.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accumulates informational and error messages produced while importing
 * content, so they can be surfaced to the browser console via AJAX
 * responses instead of being lost server-side.
 */
class Logger {

	/**
	 * Informational messages.
	 *
	 * @var string[]
	 */
	private $logs = array();

	/**
	 * Error messages.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * Records an informational message.
	 *
	 * @param string $message Message text.
	 */
	public function log( $message ) {
		$this->logs[] = $message;
	}

	/**
	 * Records an error message.
	 *
	 * @param string $message Message text.
	 */
	public function error( $message ) {
		$this->errors[] = $message;
	}

	/**
	 * Returns collected informational messages.
	 *
	 * @return string[]
	 */
	public function get_logs() {
		return $this->logs;
	}

	/**
	 * Returns collected error messages.
	 *
	 * @return string[]
	 */
	public function get_errors() {
		return $this->errors;
	}

	/**
	 * Whether any errors have been recorded.
	 *
	 * @return bool
	 */
	public function has_errors() {
		return ! empty( $this->errors );
	}
}
