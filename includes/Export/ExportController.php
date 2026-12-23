<?php
/**
 * Admin screen that runs ContentExporter: the "export a demo content
 * pack from the current site" tool.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Export;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Wizard\Chrome;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A dev/authoring-time tool, not part of the customer-facing wizard flow:
 * confirm screen, then a nonce-protected POST that runs the export and
 * reports where the files landed. Reachable at
 * `?page={wizard-slug}&export=1` for anyone who can manage_options, but
 * only when `WP_DEBUG` is on (same condition WelcomeStep uses to decide
 * whether to show the link) - the `mednex_tsw_enable_export` filter is the
 * single switch controlling both the endpoint and its link, so this tool
 * is inert on a production site unless explicitly turned on.
 */
class ExportController {

	const NONCE_ACTION = 'mednex_tsw_export';

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Shared standalone-page chrome.
	 *
	 * @var Chrome
	 */
	private $chrome;

	/**
	 * @param Config $config Wizard configuration.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
		$this->chrome = new Chrome( $config );
	}

	/**
	 * Hooks the request interception. Runs before WizardController
	 * (priority 30) so `?export=1` takes precedence over normal step routing.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'maybe_render' ), 25 );
	}

	/**
	 * If the current request is for the export tool, renders it and exits.
	 */
	public function maybe_render() {
		if ( ! isset( $_GET['page'], $_GET['export'] ) || Config::PAGE_SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! current_user_can( $this->config->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mednex-theme-setup-wizard' ) );
		}

		if ( ! $this->is_enabled() ) {
			wp_die( esc_html__( 'The export tool is disabled on this site.', 'mednex-theme-setup-wizard' ) );
		}

		$this->chrome->setup_current_screen( $this->chrome->hook_suffix( 'export' ) );

		if ( isset( $_POST['run_export'] ) ) {
			check_admin_referer( self::NONCE_ACTION );
			$this->render_results();
		} else {
			$this->render_confirm();
		}

		exit;
	}

	/**
	 * Whether the export tool is allowed to run at all. On by default only
	 * when `WP_DEBUG` is enabled, so it's inert on production sites unless
	 * explicitly turned on - same condition WelcomeStep uses to decide
	 * whether to show the link to it.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		return (bool) apply_filters( 'mednex_tsw_enable_export', defined( 'WP_DEBUG' ) && WP_DEBUG );
	}

	/**
	 * Renders the "here's what will happen, want to proceed?" screen.
	 */
	private function render_confirm() {
		$default_slug = 'export-' . gmdate( 'Y-m-d' );
		$this->chrome->print_header( __( 'Export Content', 'mednex-theme-setup-wizard' ) );
		?>
		<div class="mednex-tsw-content">
			<div class="mednex-tsw-panel">
				<p class="mednex-tsw-eyebrow"><?php esc_html_e( 'Developer Tool', 'mednex-theme-setup-wizard' ); ?></p>
				<h2><?php esc_html_e( 'Export Current Content as a Demo Pack', 'mednex-theme-setup-wizard' ); ?></h2>
				<p>
					<?php esc_html_e( 'This walks every post, page and other public content type on this site, along with menu locations, widgets, and a safe list of theme settings, and writes them out as a content pack the wizard\'s Content step can import elsewhere.', 'mednex-theme-setup-wizard' ); ?>
				</p>
				<p class="mednex-tsw-notice">
					<?php esc_html_e( 'Run this on a finished reference/staging site, not on a live customer site - it does not modify anything here, but it can take a while on a large site.', 'mednex-theme-setup-wizard' ); ?>
				</p>
				<form method="post">
					<?php wp_nonce_field( self::NONCE_ACTION ); ?>
					<p>
						<label for="mednex-tsw-export-slug"><?php esc_html_e( 'Pack name', 'mednex-theme-setup-wizard' ); ?></label><br />
						<input type="text" id="mednex-tsw-export-slug" name="demo_slug" value="<?php echo esc_attr( $default_slug ); ?>" class="regular-text" />
					</p>
					<p>
						<button type="submit" name="run_export" value="1" class="button button-primary">
							<?php esc_html_e( 'Run Export', 'mednex-theme-setup-wizard' ); ?>
						</button>
						<a href="<?php echo esc_url( remove_query_arg( 'export' ) ); ?>" class="button mednex-tsw-button-skip">
							<?php esc_html_e( 'Cancel', 'mednex-theme-setup-wizard' ); ?>
						</a>
					</p>
				</form>
			</div>
		</div>
		<?php
		$this->chrome->print_footer();
	}

	/**
	 * Runs the export and renders a summary of what was written and where.
	 */
	private function render_results() {
		$slug = isset( $_POST['demo_slug'] ) ? sanitize_key( wp_unslash( $_POST['demo_slug'] ) ) : '';
		$slug = $slug ? $slug : 'export-' . gmdate( 'Y-m-d' );

		/**
		 * Filters the base directory exported content packs are written under.
		 * Defaults to `wp-content/mednex-tsw-export/`.
		 *
		 * @param string $base_dir Absolute path, no trailing slash.
		 */
		$base_dir   = apply_filters( 'mednex_tsw_export_base_dir', WP_CONTENT_DIR . '/mednex-tsw-export' );
		$target_dir = trailingslashit( $base_dir ) . $slug;

		$exporter = new ContentExporter();
		$counts   = $exporter->export_to( $target_dir );

		$this->chrome->print_header( __( 'Export Complete', 'mednex-theme-setup-wizard' ) );
		?>
		<div class="mednex-tsw-content">
			<div class="mednex-tsw-panel">
				<p class="mednex-tsw-eyebrow"><?php esc_html_e( 'Developer Tool', 'mednex-theme-setup-wizard' ); ?></p>
				<h2><?php esc_html_e( 'Export Complete', 'mednex-theme-setup-wizard' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: absolute filesystem path */
						esc_html__( 'Files were written to: %s', 'mednex-theme-setup-wizard' ),
						'<code>' . esc_html( $target_dir ) . '</code>'
					);
					?>
				</p>

				<table class="mednex-tsw-content-rows widefat">
					<tbody>
						<?php foreach ( $counts as $key => $count ) : ?>
							<tr class="mednex-tsw-content-row">
								<td class="mednex-tsw-content-row-label"><?php echo esc_html( $this->count_label( $key ) ); ?></td>
								<td class="mednex-tsw-content-row-status"><?php echo esc_html( (string) $count ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="mednex-tsw-notice">
					<?php esc_html_e( 'To make this pack available in the Content step, move that folder into this plugin\'s content/ directory (or point a demo entry\'s "path" at it directly), then register it under demos in config/wizard-config.php.', 'mednex-theme-setup-wizard' ); ?>
				</p>

				<p>
					<a href="<?php echo esc_url( remove_query_arg( 'export' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Back to the Wizard', 'mednex-theme-setup-wizard' ); ?>
					</a>
				</p>
			</div>
		</div>
		<?php
		$this->chrome->print_footer();
	}

	/**
	 * Human-readable label for a counts-table row key.
	 *
	 * @param string $key Row key (post type slug, or a fixed key like 'menu_locations').
	 * @return string
	 */
	private function count_label( $key ) {
		$fixed = array(
			'menu_locations' => __( 'Menu locations', 'mednex-theme-setup-wizard' ),
			'options'        => __( 'Theme settings', 'mednex-theme-setup-wizard' ),
			'widgets'        => __( 'Widget types', 'mednex-theme-setup-wizard' ),
		);

		if ( isset( $fixed[ $key ] ) ) {
			return $fixed[ $key ];
		}

		$object = get_post_type_object( $key );

		return $object ? $object->labels->name : ucfirst( $key );
	}
}
