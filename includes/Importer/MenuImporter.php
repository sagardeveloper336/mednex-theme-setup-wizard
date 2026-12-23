<?php
/**
 * Assigns imported nav menus to their theme locations.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Utils\Filesystem;
use Mednex\ThemeSetupWizard\Utils\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `menu.json` (theme nav-menu-location slug => original `nav_menu`
 * term id) and, now that nav_menu terms have been imported and mapped in
 * IdMap, resolves each to its new term id and registers it against the
 * active theme's menu locations.
 */
class MenuImporter {

	/**
	 * @param IdMap  $id_map Shared id map for the current import.
	 * @param Logger $logger Shared log/error collector.
	 */
	public function __construct( IdMap $id_map, Logger $logger ) {
		$this->id_map = $id_map;
		$this->logger = $logger;
	}

	/**
	 * @var IdMap
	 */
	private $id_map;

	/**
	 * @var Logger
	 */
	private $logger;

	/**
	 * Imports the menu-location mapping for a demo package.
	 *
	 * @param string $demo_path Absolute path to the demo content pack.
	 * @return bool
	 */
	public function import( $demo_path ) {
		$map = Filesystem::read_json( rtrim( $demo_path, '/\\' ) . '/menu.json' );

		if ( ! is_array( $map ) || empty( $map ) ) {
			return true;
		}

		$locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! is_array( $locations ) ) {
			$locations = array();
		}

		$registered_locations = array_keys( get_registered_nav_menus() );

		foreach ( $map as $location_slug => $old_term_id ) {
			if ( ! in_array( $location_slug, $registered_locations, true ) ) {
				$this->logger->log(
					sprintf(
						/* translators: %s: menu location slug */
						__( 'Skipping unknown menu location "%s".', 'mednex-theme-setup-wizard' ),
						$location_slug
					)
				);
				continue;
			}

			$new_term_id = $this->id_map->get_term( 'nav_menu', (int) $old_term_id );

			if ( $new_term_id ) {
				$locations[ $location_slug ] = $new_term_id;
			}
		}

		set_theme_mod( 'nav_menu_locations', $locations );

		return true;
	}
}
