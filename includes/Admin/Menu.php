<?php
/**
 * Admin menu registration for the wizard page.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Admin;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the wizard's admin page. Actual rendering happens earlier, on
 * `admin_init`, via WizardController - this callback is a required stub
 * that WordPress never actually reaches.
 */
class Menu {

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
	 * Hooks the admin menu registration.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
	}

	/**
	 * Adds the wizard page under the configured parent, or as a hidden
	 * top-level page when no parent is configured.
	 */
	public function add_menu_page() {
		$title      = $this->config->get( 'branding.name', __( 'Theme Setup Wizard', 'mednex-theme-setup-wizard' ) );
		$capability = $this->config->capability();
		$parent     = $this->config->menu_parent_slug();

		if ( $parent ) {
			add_submenu_page(
				$parent,
				$title,
				__( 'Theme Setup', 'mednex-theme-setup-wizard' ),
				$capability,
				Config::PAGE_SLUG,
				array( $this, 'render_placeholder' )
			);
		} else {
			add_menu_page(
				$title,
				__( 'Theme Setup', 'mednex-theme-setup-wizard' ),
				$capability,
				Config::PAGE_SLUG,
				array( $this, 'render_placeholder' ),
				'dashicons-admin-customizer'
			);
		}
	}

	/**
	 * Never actually renders: WizardController intercepts the request on
	 * `admin_init` (earlier in the request lifecycle) and exits before
	 * WordPress gets a chance to call this callback.
	 */
	public function render_placeholder() {}
}
