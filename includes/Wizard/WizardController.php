<?php
/**
 * Request controller for the wizard page: routing, chrome, step dispatch.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Wizard\Steps\ReadyStep;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Intercepts requests for the wizard page on `admin_init` (before
 * WordPress prints any admin chrome) and renders a self-contained page:
 * own <html>, own header/footer, one step's view in between.
 */
class WizardController {

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Registered steps.
	 *
	 * @var StepRegistry
	 */
	private $steps;

	/**
	 * Id of the step currently being rendered.
	 *
	 * @var string
	 */
	private $current_step_id = '';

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
	 * Hooks the request interception.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'maybe_render' ), 30 );
	}

	/**
	 * Wizard configuration accessor, used by steps.
	 *
	 * @return Config
	 */
	public function config() {
		return $this->config;
	}

	/**
	 * If the current request is for the wizard page, renders it and exits.
	 */
	public function maybe_render() {
		if ( ! isset( $_GET['page'] ) || Config::PAGE_SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! current_user_can( $this->config->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mednex-theme-setup-wizard' ) );
		}

		$this->chrome->setup_current_screen( $this->chrome->hook_suffix() );

		$this->steps = new StepRegistry( $this->config );

		$requested_step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$this->current_step_id = $this->steps->has( $requested_step ) ? $requested_step : $this->steps->first_id();

		$step = $this->steps->get( $this->current_step_id );

		if ( ! $step ) {
			wp_die( esc_html__( 'This wizard has no steps configured.', 'mednex-theme-setup-wizard' ) );
		}

		$handled = false;

		if ( isset( $_POST['save_step'] ) ) {
			check_admin_referer( Config::NONCE_ACTION );
			$handled = $step->handle( $this );
		}

		if ( ! $handled ) {
			$this->render_page( $step );
		}

		exit;
	}

	/**
	 * Prints the full standalone page: header, step nav, step body, footer.
	 *
	 * @param Step $step Step to render.
	 */
	private function render_page( Step $step ) {
		$this->chrome->print_header();
		$this->print_step_nav();
		echo '<div class="mednex-tsw-content">';
		$this->print_step_eyebrow( $step );
		$step->render( $this );
		echo '</div>';
		$this->chrome->print_footer();
	}

	/**
	 * Prints the "Step X of N" label above each step's own heading.
	 *
	 * @param Step $step Step being rendered.
	 */
	private function print_step_eyebrow( Step $step ) {
		$total    = count( $this->steps->all() );
		$position = $this->steps->position( $step->id() ) + 1;
		?>
		<p class="mednex-tsw-eyebrow">
			<?php
			printf(
				/* translators: 1: current step number, 2: total number of steps */
				esc_html__( 'Step %1$d of %2$d', 'mednex-theme-setup-wizard' ),
				(int) $position,
				(int) $total
			);
			?>
		</p>
		<?php
	}

	/**
	 * Returns the URL for a given step.
	 *
	 * @param string $step_id Step id.
	 * @param array  $args    Extra query args to append.
	 * @return string
	 */
	public function step_url( $step_id, $args = array() ) {
		$args['page'] = Config::PAGE_SLUG;
		$args['step'] = $step_id;

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Returns the URL for the step after the given one. When that step is
	 * the Ready step, the link carries the nonce ReadyStep requires before
	 * it will run its one-time "wizard complete" side effects - see
	 * ReadyStep::maybe_complete().
	 *
	 * @param string $step_id Current step id.
	 * @return string
	 */
	public function next_step_url( $step_id ) {
		$next = $this->steps->next_id( $step_id );

		if ( ! $next ) {
			return admin_url();
		}

		$url = $this->step_url( $next );

		return 'ready' === $next ? wp_nonce_url( $url, ReadyStep::COMPLETE_NONCE_ACTION ) : $url;
	}

	/**
	 * Returns the currently rendering step id.
	 *
	 * @return string
	 */
	public function current_step_id() {
		return $this->current_step_id;
	}

	/**
	 * Returns the step registry for the current request.
	 *
	 * @return StepRegistry
	 */
	public function steps() {
		return $this->steps;
	}

	/**
	 * Prints the step progress bar.
	 */
	private function print_step_nav() {
		$current_position = $this->steps->position( $this->current_step_id );
		?>
		<ol class="mednex-tsw-steps" style="--mednex-tsw-step-count: <?php echo (int) count( $this->steps->all() ); ?>;">
			<?php foreach ( array_values( $this->steps->all() ) as $position => $step ) : ?>
				<?php
				$css_class = 'mednex-tsw-step';
				if ( $position === $current_position ) {
					$css_class .= ' is-active';
				} elseif ( $position < $current_position ) {
					$css_class .= ' is-done';
				}
				?>
				<li class="<?php echo esc_attr( $css_class ); ?>"<?php echo $position === $current_position ? ' aria-current="step"' : ''; ?>>
					<?php if ( $position < $current_position ) : ?>
						<a href="<?php echo esc_url( $this->step_url( $step->id() ) ); ?>">
							<span class="mednex-tsw-step-badge" aria-hidden="true"></span>
							<span class="mednex-tsw-step-label"><?php echo esc_html( $step->label() ); ?></span>
						</a>
					<?php else : ?>
						<span class="mednex-tsw-step-badge" aria-hidden="true"><?php echo esc_html( (string) ( $position + 1 ) ); ?></span>
						<span class="mednex-tsw-step-label"><?php echo esc_html( $step->label() ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php
	}
}
