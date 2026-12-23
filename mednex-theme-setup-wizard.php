<?php
/**
 * Plugin Name:       Mednex Theme Setup Wizard
 * Plugin URI:        https://ptinfotech.com/
 * Description:       A standalone, step-by-step setup wizard for the Mednex theme: installs required plugins, imports demo content, sets up widgets and menus, and gets a fresh install ready to go.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            PT Infotech Team
 * Author URI:        https://ptinfotech.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mednex-theme-setup-wizard
 * Domain Path:       /languages
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEDNEX_TSW_VERSION', '1.0.0' );
define( 'MEDNEX_TSW_FILE', __FILE__ );
define( 'MEDNEX_TSW_PATH', plugin_dir_path( __FILE__ ) );
define( 'MEDNEX_TSW_URL', plugin_dir_url( __FILE__ ) );
define( 'MEDNEX_TSW_BASENAME', plugin_basename( __FILE__ ) );

require_once MEDNEX_TSW_PATH . 'includes/Autoloader.php';

Autoloader::register();

/**
 * Boots the plugin on `init`, once every other plugin and the active
 * theme have had a chance to load (so integrations such as TGMPA are
 * available) and, crucially, no earlier - `Config` immediately evaluates
 * translated strings from config/wizard-config.php, and translation
 * functions must not run before `init` fires (see
 * https://make.wordpress.org/core/2024/10/21/i18n-improvements-6-7/).
 * Hooking this on `plugins_loaded` was firing WordPress 6.7+'s
 * "translation loading triggered too early" notice.
 */
function boot() {
	Plugin::instance()->init();
}
add_action( 'init', __NAMESPACE__ . '\\boot' );

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deactivate' ) );
