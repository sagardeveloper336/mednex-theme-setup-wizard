<?php
/**
 * Registers every AJAX endpoint the wizard's JS talks to.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Ajax;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires `wp_ajax_*` hooks to their handler classes.
 */
class AjaxController {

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
	 * Registers all AJAX hooks.
	 */
	public function register() {
		$plugins_ajax = new PluginsAjax( $this->config );
		$content_ajax = new ContentAjax( $this->config );

		add_action( 'wp_ajax_mednex_tsw_install_plugins', array( $plugins_ajax, 'handle' ) );
		add_action( 'wp_ajax_mednex_tsw_import_content', array( $content_ajax, 'handle' ) );
	}
}
