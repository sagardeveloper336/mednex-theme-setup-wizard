<?php
/**
 * Wizard configuration reader.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads config/wizard-config.php, applies the `mednex_tsw_config` filter,
 * and hands out typed accessors to the rest of the plugin.
 */
class Config {

	const PAGE_SLUG     = 'mednex-theme-setup-wizard';
	const NONCE_ACTION  = 'mednex_tsw_nonce';
	const TEXT_DOMAIN   = 'mednex-theme-setup-wizard';

	/**
	 * Resolved configuration data.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Loads and filters the configuration.
	 */
	public function __construct() {
		$defaults    = require MEDNEX_TSW_PATH . 'config/wizard-config.php';
		$this->data = apply_filters( 'mednex_tsw_config', $defaults );
	}

	/**
	 * Reads a dot-notation config value.
	 *
	 * @param string $key     Dot-notation key, e.g. 'menu.capability'.
	 * @param mixed  $default Fallback value if the key isn't set.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$segments = explode( '.', $key );
		$value    = $this->data;

		foreach ( $segments as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $default;
			}
			$value = $value[ $segment ];
		}

		return $value;
	}

	/**
	 * Returns the capability required to use the wizard.
	 *
	 * @return string
	 */
	public function capability() {
		return $this->get( 'menu.capability', 'manage_options' );
	}

	/**
	 * Returns the admin menu parent slug ('' for a standalone top-level page).
	 *
	 * @return string
	 */
	public function menu_parent_slug() {
		return (string) $this->get( 'menu.parent_slug', 'themes.php' );
	}

	/**
	 * Returns the configured demo content packages.
	 *
	 * @return array<string, array>
	 */
	public function demos() {
		return (array) $this->get( 'demos', array() );
	}

	/**
	 * Returns a single demo package definition.
	 *
	 * @param string $demo_id Demo package key.
	 * @return array|null
	 */
	public function demo( $demo_id ) {
		$demos = $this->demos();

		return isset( $demos[ $demo_id ] ) ? $demos[ $demo_id ] : null;
	}

	/**
	 * Returns the first configured demo package key.
	 *
	 * @return string
	 */
	public function default_demo_id() {
		$demos = $this->demos();
		$keys  = array_keys( $demos );

		return isset( $keys[0] ) ? $keys[0] : '';
	}

	/**
	 * Returns the theme text domain the wizard expects to be active, if any.
	 *
	 * @return string
	 */
	public function required_theme_text_domain() {
		return (string) $this->get( 'required_theme_text_domain', '' );
	}

	/**
	 * Returns the TGMPA menu slug configured for the active theme/plugin.
	 *
	 * @return string
	 */
	public function tgmpa_menu_slug() {
		return (string) $this->get( 'tgmpa.menu_slug', 'tgmpa-install-plugins' );
	}

	/**
	 * Returns branding text/assets for the wizard chrome.
	 *
	 * @return array
	 */
	public function branding() {
		return (array) $this->get( 'branding', array() );
	}
}
