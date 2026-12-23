<?php
/**
 * Wizard page CSS/JS registration.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Admin;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers (but only enqueues on the wizard screen) the wizard's assets.
 */
class Assets {

	const HANDLE = 'mednex-tsw';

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

		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
	}

	/**
	 * Enqueues styles/scripts only when the current request is for the
	 * wizard page.
	 */
	public function maybe_enqueue() {
		if ( ! self::is_wizard_request() ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			self::HANDLE,
			MEDNEX_TSW_URL . 'assets/css/wizard.css',
			array(),
			MEDNEX_TSW_VERSION
		);

		wp_enqueue_script(
			self::HANDLE,
			MEDNEX_TSW_URL . 'assets/js/wizard.js',
			array( 'jquery' ),
			MEDNEX_TSW_VERSION,
			true
		);

		wp_localize_script(
			self::HANDLE,
			'mednexTsw',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( Config::NONCE_ACTION ),
				'i18n'    => array(
					'installing' => __( 'Installing...', 'mednex-theme-setup-wizard' ),
					'verifying'  => __( 'Verifying...', 'mednex-theme-setup-wizard' ),
					'importing'  => __( 'Importing...', 'mednex-theme-setup-wizard' ),
					'skipped'    => __( 'Skipped', 'mednex-theme-setup-wizard' ),
					'failed'     => __( 'Failed', 'mednex-theme-setup-wizard' ),
					'done'       => __( 'Done', 'mednex-theme-setup-wizard' ),
				),
			)
		);
	}

	/**
	 * Whether the current admin request targets the wizard page.
	 *
	 * @return bool
	 */
	public static function is_wizard_request() {
		return isset( $_GET['page'] ) && Config::PAGE_SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
