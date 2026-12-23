<?php
/**
 * Dashboard nags: "start the wizard" and "wrong theme active".
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Admin;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints admin notices nudging the user to run (or finish) the wizard,
 * and warns when the configured theme isn't the active one.
 */
class Notices {

	const OPTION_DISMISSED = 'mednex_tsw_notice_dismissed';
	const DISMISS_ACTION   = 'mednex_tsw_dismiss_notice';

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

		add_action( 'admin_init', array( $this, 'maybe_handle_dismiss' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Handles the "dismiss" link, if clicked.
	 */
	public function maybe_handle_dismiss() {
		if ( ! isset( $_GET[ self::DISMISS_ACTION ] ) ) {
			return;
		}

		check_admin_referer( self::DISMISS_ACTION );

		if ( ! current_user_can( $this->config->capability() ) ) {
			return;
		}

		update_option( self::OPTION_DISMISSED, true );

		wp_safe_redirect( remove_query_arg( array( self::DISMISS_ACTION, '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Renders whichever notice currently applies.
	 */
	public function render() {
		if ( ! current_user_can( $this->config->capability() ) || Assets::is_wizard_request() ) {
			return;
		}

		if ( ! $this->is_required_theme_active() ) {
			$this->render_wrong_theme_notice();
			return;
		}

		if ( get_option( Plugin::OPTION_COMPLETE ) ) {
			return;
		}

		if ( ! get_option( self::OPTION_DISMISSED ) ) {
			$this->render_start_notice();
		}
	}

	/**
	 * Whether the theme configured as required (if any) is active.
	 *
	 * @return bool
	 */
	private function is_required_theme_active() {
		$required = $this->config->required_theme_text_domain();

		if ( '' === $required ) {
			return true;
		}

		$theme = wp_get_theme( get_template() );

		return trim( (string) $theme->get( 'TextDomain' ) ) === $required;
	}

	/**
	 * Prints the "start the wizard" dashboard nag.
	 */
	private function render_start_notice() {
		$wizard_url  = admin_url( 'themes.php?page=' . Config::PAGE_SLUG );
		$dismiss_url = wp_nonce_url( add_query_arg( self::DISMISS_ACTION, '1' ), self::DISMISS_ACTION );
		$name        = $this->config->get( 'branding.name', __( 'Theme Setup Wizard', 'mednex-theme-setup-wizard' ) );
		?>
		<div class="notice notice-info is-dismissible mednex-tsw-notice">
			<p>
				<strong><?php echo esc_html( $name ); ?></strong>
				&mdash;
				<?php esc_html_e( 'Finish setting up your site in a few guided steps.', 'mednex-theme-setup-wizard' ); ?>
				<a href="<?php echo esc_url( $wizard_url ); ?>" class="button button-primary">
					<?php esc_html_e( 'Start the Wizard', 'mednex-theme-setup-wizard' ); ?>
				</a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button">
					<?php esc_html_e( 'Dismiss', 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints the "wrong theme active" warning.
	 */
	private function render_wrong_theme_notice() {
		?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'Mednex Theme Setup Wizard is active, but the required theme is not. Please activate the matching theme to use this wizard.', 'mednex-theme-setup-wizard' ); ?>
			</p>
		</div>
		<?php
	}
}
