<?php
/**
 * "Welcome" wizard step.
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
 * Introduces the wizard and links to the first real step.
 */
class WelcomeStep extends Step {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'welcome';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Welcome', 'mednex-theme-setup-wizard' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( WizardController $wizard ) {
		$branding    = $this->config->branding();
		$next_url    = $wizard->next_step_url( $this->id() );
		$was_done    = (bool) get_option( Plugin::OPTION_COMPLETE );
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--welcome">
			<h2><?php echo esc_html( isset( $branding['name'] ) ? $branding['name'] : '' ); ?></h2>
			<p class="mednex-tsw-lede"><?php echo esc_html( isset( $branding['description'] ) ? $branding['description'] : '' ); ?></p>

			<?php if ( $was_done ) : ?>
				<div class="mednex-tsw-notice">
					<?php esc_html_e( 'It looks like you already ran this wizard before. Running it again will let you reinstall plugins or reimport content.', 'mednex-theme-setup-wizard' ); ?>
				</div>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( $next_url ); ?>" class="button button-primary button-hero mednex-tsw-button-next">
					<?php esc_html_e( "Let's Go", 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>

			<?php if ( $this->export_tool_enabled() ) : ?>
				<p>
					<a href="<?php echo esc_url( $wizard->step_url( $this->id(), array( 'export' => 1 ) ) ); ?>" class="mednex-tsw-button-skip">
						<?php esc_html_e( 'Export current content as a demo pack', 'mednex-theme-setup-wizard' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Whether the "export a demo pack" dev tool link should be shown.
	 * On by default only when WP_DEBUG is enabled, so it doesn't show up
	 * on production sites unless explicitly turned on.
	 *
	 * @return bool
	 */
	private function export_tool_enabled() {
		return (bool) apply_filters( 'mednex_tsw_enable_export', defined( 'WP_DEBUG' ) && WP_DEBUG );
	}
}
