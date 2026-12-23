<?php
/**
 * AJAX handler for the Plugins step.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Ajax;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Plugins\PluginInstaller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles `mednex_tsw_install_plugins`: for a single plugin slug, returns
 * either "nothing to do" or a payload the browser should POST directly to
 * TGMPA's own bulk-installer endpoint (this plugin never touches
 * WP_Upgrader itself; it only orchestrates TGMPA's existing one).
 */
class PluginsAjax {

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

		$slug = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';

		if ( '' === $slug ) {
			wp_send_json_error( array( 'message' => __( 'No plugin slug supplied.', 'mednex-theme-setup-wizard' ) ) );
		}

		$installer = new PluginInstaller( $this->config );
		$payload   = $installer->bulk_action_payload( $slug );

		if ( null === $payload ) {
			wp_send_json_success(
				array(
					'done'    => 1,
					'message' => __( 'Done', 'mednex-theme-setup-wizard' ),
				)
			);
		}

		$payload['hash'] = md5( wp_json_encode( $payload ) );

		wp_send_json_success( $payload );
	}
}
