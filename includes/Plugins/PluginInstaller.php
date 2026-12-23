<?php
/**
 * Bridge to TGM Plugin Activation (TGMPA), if the active theme/plugin ships it.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Plugins;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * This plugin doesn't bundle TGMPA itself - it expects the active theme
 * (or another plugin) to register required plugins with TGMPA. This class
 * only orchestrates the wizard's plugin step against whatever TGMPA
 * instance it finds in the global scope.
 */
class PluginInstaller {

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
	 * Whether a TGMPA instance is present to drive the Plugins step.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return class_exists( 'TGM_Plugin_Activation' ) && ! empty( $GLOBALS['tgmpa'] );
	}

	/**
	 * Returns the live TGMPA instance, if any.
	 *
	 * @return \TGM_Plugin_Activation|null
	 */
	private function tgmpa() {
		return self::is_available() ? $GLOBALS['tgmpa'] : null;
	}

	/**
	 * Returns the URL TGMPA's own bulk installer lives at, resolved from
	 * the live TGMPA instance so it matches however the theme configured it.
	 *
	 * @return string
	 */
	public function tgmpa_admin_url() {
		$tgmpa = $this->tgmpa();
		$menu  = $tgmpa && ! empty( $tgmpa->menu ) ? $tgmpa->menu : $this->config->tgmpa_menu_slug();
		$parent = ( $tgmpa && ! empty( $tgmpa->parent_slug ) && 'themes.php' === $tgmpa->parent_slug ) ? 'themes.php' : 'admin.php';

		return admin_url( add_query_arg( 'page', $menu, $parent ) );
	}

	/**
	 * Returns every plugin TGMPA knows about, bucketed by what needs doing.
	 *
	 * @return array<int, array{slug: string, name: string, action: string}>
	 */
	public function get_plugins() {
		$tgmpa = $this->tgmpa();

		if ( ! $tgmpa || empty( $tgmpa->plugins ) ) {
			return array();
		}

		$plugins = array();

		foreach ( $tgmpa->plugins as $slug => $plugin ) {
			$plugins[] = array(
				'slug'   => $slug,
				'name'   => $plugin['name'],
				'action' => $this->action_for_slug( $slug ),
			);
		}

		return $plugins;
	}

	/**
	 * Determines what TGMPA bulk action a given plugin slug currently needs:
	 * 'activate', 'update', 'install', or '' if nothing is required.
	 *
	 * @param string $slug Plugin slug.
	 * @return string
	 */
	public function action_for_slug( $slug ) {
		$tgmpa = $this->tgmpa();

		if ( ! $tgmpa || ! isset( $tgmpa->plugins[ $slug ] ) ) {
			return '';
		}

		if ( $tgmpa->is_plugin_installed( $slug ) && ! $tgmpa->is_plugin_active( $slug ) && $tgmpa->can_plugin_activate( $slug ) ) {
			return 'activate';
		}

		if ( $tgmpa->is_plugin_installed( $slug ) && $tgmpa->does_plugin_have_update( $slug ) ) {
			return 'update';
		}

		if ( ! $tgmpa->is_plugin_installed( $slug ) ) {
			return 'install';
		}

		return '';
	}

	/**
	 * Returns the display names of every *required* (not merely
	 * recommended) plugin that isn't installed and active yet. Used to
	 * gate steps - such as demo content import - that depend on those
	 * plugins already being functional.
	 *
	 * @return string[] Plugin display names, empty if none are pending.
	 */
	public function get_pending_required_plugins() {
		$tgmpa = $this->tgmpa();

		if ( ! $tgmpa || empty( $tgmpa->plugins ) ) {
			return array();
		}

		$pending = array();

		foreach ( $tgmpa->plugins as $slug => $plugin ) {
			if ( empty( $plugin['required'] ) ) {
				continue;
			}

			if ( ! $tgmpa->is_plugin_active( $slug ) ) {
				$pending[] = $plugin['name'];
			}
		}

		return $pending;
	}

	/**
	 * Builds the payload the wizard JS should POST to TGMPA's own bulk
	 * installer endpoint to install/update/activate a single plugin.
	 *
	 * @param string $slug Plugin slug.
	 * @return array|null Null if the plugin needs nothing further.
	 */
	public function bulk_action_payload( $slug ) {
		$action = $this->action_for_slug( $slug );

		if ( '' === $action ) {
			return null;
		}

		$messages = array(
			'activate' => __( 'Activating Plugin', 'mednex-theme-setup-wizard' ),
			'update'   => __( 'Updating Plugin', 'mednex-theme-setup-wizard' ),
			'install'  => __( 'Installing Plugin', 'mednex-theme-setup-wizard' ),
		);

		return array(
			'url'          => $this->tgmpa_admin_url(),
			'plugin'       => array( $slug ),
			'tgmpa-page'   => $this->config->tgmpa_menu_slug(),
			'plugin_status' => 'all',
			'_wpnonce'     => wp_create_nonce( 'bulk-plugins' ),
			'action'       => 'tgmpa-bulk-' . $action,
			'action2'      => -1,
			'message'      => $messages[ $action ],
		);
	}
}
