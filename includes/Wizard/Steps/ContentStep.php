<?php
/**
 * "Content" wizard step: demo package pick + import checklist.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard\Steps;

use Mednex\ThemeSetupWizard\Importer\ContentImporter;
use Mednex\ThemeSetupWizard\Plugins\PluginInstaller;
use Mednex\ThemeSetupWizard\Wizard\Step;
use Mednex\ThemeSetupWizard\Wizard\WizardController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets the user pick a demo content package (when more than one is
 * configured) and choose which parts of it to import, then drives the
 * import via a sequential AJAX queue (see assets/js/wizard.js).
 */
class ContentStep extends Step {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'content';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Content', 'mednex-theme-setup-wizard' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( WizardController $wizard ) {
		$pending_plugins = $this->pending_required_plugins();

		if ( ! empty( $pending_plugins ) ) {
			$this->render_pending_plugins_notice( $wizard, $pending_plugins );
			return;
		}

		$demos = $this->config->demos();

		if ( empty( $demos ) ) {
			$this->render_no_demos( $wizard );
			return;
		}

		$default_demo_id = $this->config->default_demo_id();
		$importer         = new ContentImporter( $this->config );
		$manifest         = $importer->get_content_manifest( $default_demo_id );
		$next_url         = $wizard->next_step_url( $this->id() );
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--content" data-demo="<?php echo esc_attr( $default_demo_id ); ?>">
			<h2><?php esc_html_e( 'Import Demo Content', 'mednex-theme-setup-wizard' ); ?></h2>

			<?php if ( count( $demos ) > 1 ) : ?>
				<ul class="mednex-tsw-demos">
					<?php foreach ( $demos as $demo_id => $demo ) : ?>
						<li>
							<label>
								<input
									type="radio"
									name="mednex_tsw_demo"
									value="<?php echo esc_attr( $demo_id ); ?>"
									<?php checked( $demo_id, $default_demo_id ); ?>
								/>
								<?php if ( ! empty( $demo['thumbnail'] ) ) : ?>
									<img src="<?php echo esc_url( $demo['thumbnail'] ); ?>" alt="<?php echo esc_attr( $demo['label'] ); ?>" />
								<?php endif; ?>
								<span><?php echo esc_html( $demo['label'] ); ?></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( empty( $manifest ) ) : ?>
				<p class="mednex-tsw-notice"><?php esc_html_e( 'This demo package has no importable content.', 'mednex-theme-setup-wizard' ); ?></p>
			<?php else : ?>
				<table class="mednex-tsw-content-rows widefat">
					<tbody aria-live="polite" aria-atomic="false">
						<?php foreach ( $manifest as $key => $row ) : ?>
							<?php $checkbox_id = 'mednex-tsw-content-' . sanitize_html_class( $key ); ?>
							<tr data-content="<?php echo esc_attr( $key ); ?>" class="mednex-tsw-content-row">
								<td class="mednex-tsw-content-row-check">
									<input
										type="checkbox"
										id="<?php echo esc_attr( $checkbox_id ); ?>"
										name="mednex_tsw_content[]"
										value="<?php echo esc_attr( $key ); ?>"
										<?php checked( ! empty( $row['default_checked'] ) ); ?>
									/>
								</td>
								<td class="mednex-tsw-content-row-label">
									<label for="<?php echo esc_attr( $checkbox_id ); ?>"><?php echo esc_html( $row['label'] ); ?></label>
								</td>
								<td class="mednex-tsw-content-row-status">
									<span class="mednex-tsw-pill mednex-tsw-status-text is-pending"><?php esc_html_e( 'Pending', 'mednex-theme-setup-wizard' ); ?></span>
									<span class="mednex-tsw-spinner" aria-hidden="true"></span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<p>
				<a href="<?php echo esc_url( $next_url ); ?>" class="button button-primary mednex-tsw-button-next" data-callback="install_content">
					<?php esc_html_e( 'Import & Continue', 'mednex-theme-setup-wizard' ); ?>
				</a>
				<a href="<?php echo esc_url( $next_url ); ?>" class="button mednex-tsw-button-skip">
					<?php esc_html_e( 'Skip this step', 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Renders a fallback when no demo content packages are configured.
	 *
	 * @param WizardController $wizard Controls step navigation/links.
	 */
	private function render_no_demos( WizardController $wizard ) {
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--content">
			<h2><?php esc_html_e( 'Import Demo Content', 'mednex-theme-setup-wizard' ); ?></h2>
			<p class="mednex-tsw-notice"><?php esc_html_e( 'No demo content packages are configured.', 'mednex-theme-setup-wizard' ); ?></p>
			<p>
				<a href="<?php echo esc_url( $wizard->next_step_url( $this->id() ) ); ?>" class="button button-primary mednex-tsw-button-next">
					<?php esc_html_e( 'Continue', 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Returns the display names of any required plugin that TGMPA doesn't
	 * yet consider active, so content import can be blocked until the
	 * post types/features it depends on actually exist.
	 *
	 * @return string[]
	 */
	private function pending_required_plugins() {
		if ( ! PluginInstaller::is_available() ) {
			return array();
		}

		return ( new PluginInstaller( $this->config ) )->get_pending_required_plugins();
	}

	/**
	 * Renders a blocking notice in place of the import UI while required
	 * plugins are still pending, with a link back to the Plugins step.
	 *
	 * @param WizardController $wizard  Controls step navigation/links.
	 * @param string[]         $pending Pending required plugin names.
	 */
	private function render_pending_plugins_notice( WizardController $wizard, array $pending ) {
		?>
		<div class="mednex-tsw-panel mednex-tsw-panel--content">
			<h2><?php esc_html_e( 'Import Demo Content', 'mednex-theme-setup-wizard' ); ?></h2>
			<p class="mednex-tsw-notice">
				<?php
				printf(
					/* translators: %s: comma-separated list of required plugin names */
					esc_html__( 'The following required plugins must be installed and active before demo content can be imported: %s', 'mednex-theme-setup-wizard' ),
					esc_html( implode( ', ', $pending ) )
				);
				?>
			</p>
			<p>
				<a href="<?php echo esc_url( $wizard->step_url( 'plugins' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Go to Plugins Step', 'mednex-theme-setup-wizard' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
