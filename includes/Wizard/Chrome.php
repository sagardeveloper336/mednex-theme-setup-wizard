<?php
/**
 * Standalone-page chrome shared by the wizard and the content exporter.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the bare `<html>`/`<head>`/`<body>` wrapper both admin_init-level
 * controllers (WizardController, ExportController) render inside - no
 * wp-admin chrome, own header/footer, own current-screen setup.
 */
class Chrome {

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
	 * Sets the current screen and `$hook_suffix` global to match this page.
	 *
	 * Core WordPress normally does this itself, but only *after* firing
	 * `admin_init` (see wp-admin/admin.php) - and callers of this class fire
	 * `admin_enqueue_scripts` and friends themselves from inside their own
	 * `admin_init` callback, earlier than core normally would. Without this,
	 * any plugin hooking those actions that expects `get_current_screen()`
	 * to be set (Kirki, Site Health, etc.) hits a null screen and throws
	 * warnings.
	 *
	 * @param string $hook_suffix Hook suffix identifying the current page.
	 */
	public function setup_current_screen( $hook_suffix ) {
		$GLOBALS['hook_suffix'] = $hook_suffix;
		set_current_screen( $hook_suffix );
	}

	/**
	 * Resolves the hook suffix WordPress would have used for the wizard's
	 * registered admin page (or a sub-page identified by `$suffix`).
	 *
	 * @param string $suffix Distinguishes a secondary screen (e.g. 'export') sharing the same page slug.
	 * @return string
	 */
	public function hook_suffix( $suffix = '' ) {
		$parent           = $this->config->menu_parent_slug();
		$effective_parent = $parent ? $parent : Config::PAGE_SLUG;
		$hook             = get_plugin_page_hookname( Config::PAGE_SLUG, $effective_parent );

		return $suffix ? $hook . '-' . $suffix : $hook;
	}

	/**
	 * Prints an opening `<html>`/`<head>`/`<body>` with no WP admin chrome.
	 *
	 * @param string $title Optional page title override (defaults to branding name).
	 */
	public function print_header( $title = '' ) {
		remove_action( 'admin_notices', 'wp_admin_bar_render' );

		$branding = $this->config->branding();
		$title    = $title ? $title : ( isset( $branding['name'] ) ? $branding['name'] : '' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo esc_html( $title ); ?></title>
	<?php
	do_action( 'admin_enqueue_scripts', $this->hook_suffix() );
	do_action( 'admin_print_styles' );
	do_action( 'admin_print_scripts' );
	do_action( 'admin_head' );
	?>
</head>
<body class="mednex-tsw-body">
	<div class="mednex-tsw-wrap">
		<div class="mednex-tsw-header">
			<?php if ( ! empty( $branding['logo'] ) ) : ?>
				<img class="mednex-tsw-logo" src="<?php echo esc_url( $branding['logo'] ); ?>" alt="<?php echo esc_attr( isset( $branding['name'] ) ? $branding['name'] : '' ); ?>" />
			<?php else : ?>
				<h1><?php echo esc_html( isset( $branding['name'] ) ? $branding['name'] : '' ); ?></h1>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Prints the closing `</body></html>`.
	 */
	public function print_footer() {
		?>
	</div><!-- .mednex-tsw-wrap -->
	<?php
	do_action( 'admin_print_footer_scripts' );
	do_action( 'admin_footer' );
	?>
</body>
</html>
		<?php
	}
}
