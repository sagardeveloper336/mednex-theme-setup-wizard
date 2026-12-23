<?php
/**
 * Base class for a single wizard step.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard;

use Mednex\ThemeSetupWizard\Config\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wizard step renders itself into the page body and, optionally,
 * handles its own form submission (`save_step`).
 */
abstract class Step {

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	protected $config;

	/**
	 * @param Config $config Wizard configuration.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Unique, URL-safe step identifier used in `?step=`.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Short label shown in the step progress bar.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Whether this step should appear in the wizard at all. Steps can
	 * disable themselves based on environment (e.g. no TGMPA present).
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return true;
	}

	/**
	 * Renders the step body.
	 *
	 * @param WizardController $wizard Controls step navigation/links.
	 */
	abstract public function render( WizardController $wizard );

	/**
	 * Handles a `save_step` POST for this step.
	 *
	 * @param WizardController $wizard Controls step navigation/links.
	 * @return bool True if this method already produced the full response
	 *              (e.g. redirected), false to fall through to render().
	 */
	public function handle( WizardController $wizard ) {
		return false;
	}
}
