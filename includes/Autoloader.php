<?php
/**
 * Minimal PSR-4 autoloader for the plugin's own namespace.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps the Mednex\ThemeSetupWizard\ namespace prefix onto the includes/ directory.
 */
class Autoloader {

	/**
	 * Namespace prefix handled by this autoloader.
	 *
	 * @var string
	 */
	const PREFIX = __NAMESPACE__ . '\\';

	/**
	 * Base directory for the namespace prefix.
	 *
	 * @var string
	 */
	private static $base_dir;

	/**
	 * Registers the autoloader with the SPL autoload stack.
	 */
	public static function register() {
		self::$base_dir = __DIR__ . DIRECTORY_SEPARATOR;
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Resolves a fully-qualified class name to a file and requires it.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( self::PREFIX ) );
		$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
		$file           = self::$base_dir . $relative_path;

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
}
