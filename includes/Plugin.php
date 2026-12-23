<?php
/**
 * Main plugin orchestrator.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard;

use Mednex\ThemeSetupWizard\Admin\Assets;
use Mednex\ThemeSetupWizard\Admin\Menu;
use Mednex\ThemeSetupWizard\Admin\Notices;
use Mednex\ThemeSetupWizard\Ajax\AjaxController;
use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Export\ExportController;
use Mednex\ThemeSetupWizard\Wizard\WizardController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots and wires together every plugin subsystem.
 */
final class Plugin {

	const OPTION_ACTIVATED_AT = 'mednex_tsw_activated_at';
	const OPTION_COMPLETE     = 'mednex_tsw_complete';
	const OPTION_REDIRECT     = 'mednex_tsw_do_activation_redirect';

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Admin menu handler.
	 *
	 * @var Menu
	 */
	private $menu;

	/**
	 * Wizard request controller.
	 *
	 * @var WizardController
	 */
	private $wizard;

	/**
	 * Returns the shared plugin instance, creating it on first access.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor, use instance() instead.
	 */
	private function __construct() {}

	/**
	 * Wires up every subsystem. Called on `init` (not `plugins_loaded` -
	 * see the boot() docblock in the main plugin file for why).
	 */
	public function init() {
		$this->load_textdomain();

		$this->config = new Config();

		$this->menu = new Menu( $this->config );
		$this->menu->register();

		new Assets( $this->config );
		new Notices( $this->config );

		$this->wizard = new WizardController( $this->config );
		$this->wizard->register();

		( new ExportController( $this->config ) )->register();

		( new AjaxController( $this->config ) )->register();

		add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );
	}

	/**
	 * Returns the shared wizard configuration.
	 *
	 * @return Config
	 */
	public function config() {
		return $this->config;
	}

	/**
	 * Loads plugin translations.
	 */
	private function load_textdomain() {
		load_plugin_textdomain( 'mednex-theme-setup-wizard', false, dirname( MEDNEX_TSW_BASENAME ) . '/languages' );
	}

	/**
	 * Sends a first-time activator to the wizard's welcome step.
	 */
	public function maybe_redirect_to_wizard() {
		if ( ! get_option( self::OPTION_REDIRECT ) ) {
			return;
		}

		delete_option( self::OPTION_REDIRECT );

		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'themes.php?page=' . Config::PAGE_SLUG ) );
		exit;
	}

	/**
	 * Runs on plugin activation: flags the first-run redirect.
	 */
	public static function activate() {
		if ( ! get_option( self::OPTION_ACTIVATED_AT ) ) {
			add_option( self::OPTION_ACTIVATED_AT, time() );
		}
		add_option( self::OPTION_REDIRECT, true );
	}

	/**
	 * Runs on plugin deactivation: clears transient wizard state.
	 */
	public static function deactivate() {
		delete_option( self::OPTION_REDIRECT );
	}

	/**
	 * Prevents cloning of the singleton instance.
	 */
	private function __clone() {}
}
