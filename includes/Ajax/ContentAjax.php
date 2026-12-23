<?php
/**
 * AJAX handler for the Content step.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Ajax;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Importer\ContentImporter;
use Mednex\ThemeSetupWizard\Plugins\PluginInstaller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles `mednex_tsw_import_content`: imports one content row's next
 * batch and reports back whether it's done or needs another round-trip.
 */
class ContentAjax {

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * @param Config $config Wizard configuration.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * AJAX callback.
	 */
	public function handle() {
		check_ajax_referer( Config::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( $this->config->capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'mednex-theme-setup-wizard' ) ) );
		}

		$content_key = isset( $_POST['content'] ) ? sanitize_text_field( wp_unslash( $_POST['content'] ) ) : '';

		if ( '' === $content_key ) {
			wp_send_json_error( array( 'message' => __( 'No content specified.', 'mednex-theme-setup-wizard' ) ) );
		}

		$demo_id = isset( $_POST['demo'] ) ? sanitize_key( wp_unslash( $_POST['demo'] ) ) : $this->config->default_demo_id();
		$retry_count = isset( $_POST['retry_count'] ) ? absint( $_POST['retry_count'] ) : 0;

		if ( PluginInstaller::is_available() ) {
			$pending = ( new PluginInstaller( $this->config ) )->get_pending_required_plugins();

			if ( ! empty( $pending ) ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: %s: comma-separated list of required plugin names */
							__( 'Cannot import content until required plugins are installed and active: %s', 'mednex-theme-setup-wizard' ),
							implode( ', ', $pending )
						),
					)
				);
			}
		}

		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$importer = new ContentImporter( $this->config );
		$result   = $importer->import( $demo_id, $content_key, $retry_count );

		if ( ! empty( $result['error'] ) ) {
			wp_send_json_error( $result );
		}

		wp_send_json_success( $result );
	}
}
