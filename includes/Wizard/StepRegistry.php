<?php
/**
 * Ordered collection of wizard steps.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Wizard;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Plugins\PluginInstaller;
use Mednex\ThemeSetupWizard\Wizard\Steps\ContentStep;
use Mednex\ThemeSetupWizard\Wizard\Steps\PluginsStep;
use Mednex\ThemeSetupWizard\Wizard\Steps\ReadyStep;
use Mednex\ThemeSetupWizard\Wizard\Steps\WelcomeStep;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the default, ordered list of steps and lets themes/plugins
 * add, remove, or reorder them via the `mednex_tsw_steps` filter.
 */
class StepRegistry {

	/**
	 * Ordered map of step id => Step instance.
	 *
	 * @var Step[]
	 */
	private $steps = array();

	/**
	 * @param Config $config Wizard configuration.
	 */
	public function __construct( Config $config ) {
		$steps = array(
			'welcome' => new WelcomeStep( $config ),
		);

		if ( PluginInstaller::is_available() ) {
			$steps['plugins'] = new PluginsStep( $config );
		}

		$steps['content'] = new ContentStep( $config );
		$steps['ready']   = new ReadyStep( $config );

		/**
		 * Filters the ordered list of wizard steps.
		 *
		 * @param Step[] $steps  Ordered map of step id => Step instance.
		 * @param Config $config Wizard configuration.
		 */
		$steps = apply_filters( 'mednex_tsw_steps', $steps, $config );

		foreach ( $steps as $id => $step ) {
			if ( $step instanceof Step && $step->is_enabled() ) {
				$this->steps[ $id ] = $step;
			}
		}
	}

	/**
	 * Returns all enabled steps, in order.
	 *
	 * @return Step[]
	 */
	public function all() {
		return $this->steps;
	}

	/**
	 * Returns a single step by id.
	 *
	 * @param string $id Step id.
	 * @return Step|null
	 */
	public function get( $id ) {
		return isset( $this->steps[ $id ] ) ? $this->steps[ $id ] : null;
	}

	/**
	 * Whether the given step id exists.
	 *
	 * @param string $id Step id.
	 * @return bool
	 */
	public function has( $id ) {
		return isset( $this->steps[ $id ] );
	}

	/**
	 * Returns the first step's id.
	 *
	 * @return string
	 */
	public function first_id() {
		$keys = array_keys( $this->steps );

		return isset( $keys[0] ) ? $keys[0] : '';
	}

	/**
	 * Returns the id of the step following the given one, or '' if it's last.
	 *
	 * @param string $id Current step id.
	 * @return string
	 */
	public function next_id( $id ) {
		$keys = array_keys( $this->steps );
		$pos  = array_search( $id, $keys, true );

		if ( false === $pos || ! isset( $keys[ $pos + 1 ] ) ) {
			return '';
		}

		return $keys[ $pos + 1 ];
	}

	/**
	 * Returns the zero-based position of a step id.
	 *
	 * @param string $id Step id.
	 * @return int
	 */
	public function position( $id ) {
		$keys = array_keys( $this->steps );
		$pos  = array_search( $id, $keys, true );

		return false === $pos ? 0 : $pos;
	}
}
