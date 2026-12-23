<?php
/**
 * "Plugins" wizard step: installs/activates plugins registered with TGMPA.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard\Steps;

use Mednex\ThemeSetupWizard\Plugins\PluginInstaller;
use Mednex\ThemeSetupWizard\Wizard\Step;
use Mednex\ThemeSetupWizard\Wizard\WizardController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists required/recommended plugins and drives their install via a
 * sequential AJAX queue (see assets/js/wizard.js).
 */
class PluginsStep extends Step {

	/**
	 * {@inheritDoc}
	 */
	public function is_enabled() {
		return PluginInstaller::is_available();
	}

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'plugins';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Plugins', 'mednex-theme-setup-wizard' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( WizardController $wizard ) {
		$installer = new PluginInstaller( $this->config );
		$plugins   = $installer->get_plugins();
		$next_url  = $wizard->next_step_url( $this->id() );
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--plugins">
			<h2><?php esc_html_e( 'Install Plugins', 'mednex-theme-setup-wizard' ); ?></h2>
			<p><?php esc_html_e( 'The following plugins are required or recommended for this theme.', 'mednex-theme-setup-wizard' ); ?></p>

			<?php if ( empty( $plugins ) ) : ?>
				<p class="mednex-tsw-notice"><?php esc_html_e( 'All required plugins are already installed and active.', 'mednex-theme-setup-wizard' ); ?></p>
			<?php else : ?>
				<ul class="mednex-tsw-plugins" aria-live="polite" aria-atomic="false">
					<?php foreach ( $plugins as $plugin ) : ?>
						<?php $is_active = '' === $plugin['action']; ?>
						<li data-slug="<?php echo esc_attr( $plugin['slug'] ); ?>" class="mednex-tsw-plugin<?php echo $is_active ? ' is-complete' : ''; ?>">
							<span class="mednex-tsw-plugin-name"><?php echo esc_html( $plugin['name'] ); ?></span>
							<span class="mednex-tsw-plugin-status">
								<span class="mednex-tsw-pill <?php echo $is_active ? 'is-done' : 'is-pending'; ?>">
									<?php echo $is_active ? esc_html__( 'Active', 'mednex-theme-setup-wizard' ) : esc_html__( 'Pending', 'mednex-theme-setup-wizard' ); ?>
								</span>
								<span class="mednex-tsw-spinner" aria-hidden="true"></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( $next_url ); ?>" class="button button-primary mednex-tsw-button-next" data-callback="install_plugins">
					<?php esc_html_e( 'Install & Continue', 'mednex-theme-setup-wizard' ); ?>
				</a>
				<a href="<?php echo esc_url( $next_url ); ?>" class="button mednex-tsw-button-skip">
					<?php esc_html_e( 'Skip this step', 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
