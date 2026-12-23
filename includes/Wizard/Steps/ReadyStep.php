<?php
/**
 * "Ready" wizard step: marks the wizard complete.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard\Steps;

use Mednex\ThemeSetupWizard\Plugin;
use Mednex\ThemeSetupWizard\Wizard\Step;
use Mednex\ThemeSetupWizard\Wizard\WizardController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Final step: flags the wizard as complete and offers next steps
 * (visit the site, open the Customizer).
 */
class ReadyStep extends Step {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'ready';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Ready!', 'mednex-theme-setup-wizard' );
	}

	/**
	 * Nonce action protecting the one-time "mark complete" side effects,
	 * appended by WizardController::next_step_url() to any link that
	 * lands here. Required so simply loading this step's URL (e.g. a
	 * forged link in a CSRF attempt, or a repeat page load) can't
	 * silently re-trigger `mednex_tsw_wizard_complete` or self-deactivation.
	 *
	 * @var string
	 */
	const COMPLETE_NONCE_ACTION = 'mednex_tsw_complete_wizard';

	/**
	 * {@inheritDoc}
	 */
	public function render( WizardController $wizard ) {
		$this->maybe_complete();
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--ready">
			<h2><?php esc_html_e( 'All Done!', 'mednex-theme-setup-wizard' ); ?></h2>
			<p><?php esc_html_e( 'Your site has been set up. Here are some places to go next:', 'mednex-theme-setup-wizard' ); ?></p>

			<ul class="mednex-tsw-next-steps">
				<li>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'View Your Site', 'mednex-theme-setup-wizard' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>" class="button">
						<?php esc_html_e( 'Open the Customizer', 'mednex-theme-setup-wizard' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url() ); ?>" class="button">
						<?php esc_html_e( 'Return to Dashboard', 'mednex-theme-setup-wizard' ); ?>
					</a>
				</li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Runs the "wizard finished" side effects exactly once, and only on a
	 * request carrying a valid nonce for this specific transition - never
	 * as an unconditional effect of loading this step's URL.
	 */
	private function maybe_complete() {
		if ( get_option( Plugin::OPTION_COMPLETE ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! wp_verify_nonce( $nonce, self::COMPLETE_NONCE_ACTION ) ) {
			return;
		}

		update_option( Plugin::OPTION_COMPLETE, time() );

		/**
		 * Fires once the wizard reaches its final step, marked complete.
		 */
		do_action( 'mednex_tsw_wizard_complete' );

		/**
		 * Whether the wizard plugin should deactivate itself once finished.
		 * Off by default; some deployments prefer to keep it active so
		 * the wizard can be re-run later.
		 *
		 * @param bool $deactivate
		 */
		if ( apply_filters( 'mednex_tsw_deactivate_on_complete', false ) ) {
			deactivate_plugins( MEDNEX_TSW_BASENAME );
		}
	}
}
