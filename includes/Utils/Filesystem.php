<?php
/**
 * WP_Filesystem convenience wrapper.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin helper around WP_Filesystem for reading/writing plugin files
 * (content packs, exported demo data) without touching the filesystem
 * directly.
 */
class Filesystem {

	/**
	 * Ensures WP_Filesystem is initialised and returns it.
	 *
	 * @return \WP_Filesystem_Base|null
	 */
	public static function get() {
		global $wp_filesystem;

		if ( ! $wp_filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem;
	}

	/**
	 * Reads and JSON-decodes a file.
	 *
	 * @param string $path Absolute file path.
	 * @return array|null Decoded data, or null if unreadable/invalid.
	 */
	public static function read_json( $path ) {
		$fs = self::get();

		if ( ! $fs || ! $fs->exists( $path ) ) {
			return null;
		}

		$contents = $fs->get_contents( $path );

		if ( false === $contents || '' === $contents ) {
			return null;
		}

		$data = json_decode( $contents, true );

		return ( JSON_ERROR_NONE === json_last_error() ) ? $data : null;
	}

	/**
	 * Writes data to a file as JSON.
	 *
	 * @param string $path Absolute file path.
	 * @param mixed  $data Data to encode.
	 * @return bool
	 */
	public static function write_json( $path, $data ) {
		$fs = self::get();

		if ( ! $fs ) {
			return false;
		}

		return (bool) $fs->put_contents( $path, wp_json_encode( $data ), FS_CHMOD_FILE );
	}

	/**
	 * Writes plain text/content to a file, creating parent directories
	 * as needed.
	 *
	 * @param string $path    Absolute file path.
	 * @param string $content File content.
	 * @return bool
	 */
	public static function write( $path, $content ) {
		$fs = self::get();

		if ( ! $fs ) {
			return false;
		}

		$dir = dirname( $path );

		if ( ! $fs->is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		return (bool) $fs->put_contents( $path, $content, FS_CHMOD_FILE );
	}
}
