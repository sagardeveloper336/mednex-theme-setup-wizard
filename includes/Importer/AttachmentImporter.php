<?php
/**
 * Imports a single attachment: local demo-pack file first, remote fallback.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Utils\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media sideloader used by PostImporter for `attachment` post-type rows.
 * Prefers a copy of the file bundled inside the demo content pack
 * (content/{demo}/images/{file}) to avoid depending on a remote host at
 * import time, and falls back to fetching the original `guid` URL.
 */
class AttachmentImporter {

	/**
	 * @param Logger $logger Shared log/error collector.
	 */
	public function __construct( Logger $logger ) {
		$this->logger = $logger;
	}

	/**
	 * Log/error collector.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Downloads/copies the attachment's file and creates the local
	 * attachment post + metadata for it.
	 *
	 * @param string $remote_url Original `guid` URL from the export.
	 * @param string $demo_path  Absolute path to the demo content pack.
	 * @param int    $parent_id  New parent post id, if any.
	 * @return int 0 on failure, otherwise the new attachment id.
	 */
	public function import( $remote_url, $demo_path, $parent_id = 0 ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$filename = wp_basename( wp_parse_url( $remote_url, PHP_URL_PATH ) );
		$local_source = rtrim( $demo_path, '/\\' ) . '/images/' . $filename;

		$tmp_file = '';

		if ( file_exists( $local_source ) ) {
			$tmp_file = wp_tempnam( $filename );
			if ( ! copy( $local_source, $tmp_file ) ) {
				$tmp_file = '';
			}
		}

		if ( ! $tmp_file ) {
			$tmp_file = download_url( $remote_url );
			if ( is_wp_error( $tmp_file ) ) {
				$this->logger->error(
					sprintf(
						/* translators: 1: attachment URL, 2: error message */
						__( 'Could not fetch attachment %1$s: %2$s', 'mednex-theme-setup-wizard' ),
						$remote_url,
						$tmp_file->get_error_message()
					)
				);
				return 0;
			}
		}

		$file_array = array(
			'name'     => $filename,
			'tmp_name' => $tmp_file,
		);

		$attachment_id = media_handle_sideload( $file_array, $parent_id );

		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $tmp_file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$this->logger->error(
				sprintf(
					/* translators: 1: attachment URL, 2: error message */
					__( 'Could not import attachment %1$s: %2$s', 'mednex-theme-setup-wizard' ),
					$remote_url,
					$attachment_id->get_error_message()
				)
			);
			return 0;
		}

		return (int) $attachment_id;
	}
}
