<?php
/**
 * Imports sidebar widgets and their placement.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Utils\Filesystem;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `widget_options.json` (widget_{base_id} option payloads) and
 * `widget_positions.json` (the `sidebars_widgets` option shape) and
 * merges both into the live site, remapping any `post_id`/`image_id`/
 * `nav_menu` values inside widget instances via the shared IdMap.
 */
class WidgetImporter {

	/**
	 * @param IdMap $id_map Shared id map for the current import.
	 */
	public function __construct( IdMap $id_map ) {
		$this->id_map = $id_map;
	}

	/**
	 * @var IdMap
	 */
	private $id_map;

	/**
	 * Imports widget options + sidebar placement for a demo package.
	 *
	 * @param string $demo_path Absolute path to the demo content pack.
	 * @return bool
	 */
	public function import( $demo_path ) {
		$demo_path = rtrim( $demo_path, '/\\' );

		$widget_options   = Filesystem::read_json( $demo_path . '/widget_options.json' );
		$widget_positions = Filesystem::read_json( $demo_path . '/widget_positions.json' );

		if ( is_array( $widget_options ) ) {
			$this->import_widget_options( $widget_options );
		}

		if ( is_array( $widget_positions ) ) {
			$this->import_widget_positions( $widget_positions );
		}

		return true;
	}

	/**
	 * Merges each `widget_{base_id}` payload into the live option, remapping
	 * post/term references and preferring imported values on key conflicts.
	 *
	 * @param array $widget_options base_id => instances.
	 */
	private function import_widget_options( array $widget_options ) {
		foreach ( $widget_options as $base_id => $instances ) {
			if ( ! is_array( $instances ) ) {
				continue;
			}

			$remapped = array_map( array( $this, 'remap_widget_instance' ), $instances );
			$existing = get_option( 'widget_' . $base_id, array() );

			if ( ! is_array( $existing ) ) {
				$existing = array();
			}

			update_option( 'widget_' . $base_id, $remapped + $existing );
		}
	}

	/**
	 * Remaps known reference fields (`post_id`, `image_id`, `nav_menu`)
	 * inside a single widget instance's settings.
	 *
	 * @param mixed $instance Widget instance settings, or `_multiwidget` flag.
	 * @return mixed
	 */
	private function remap_widget_instance( $instance ) {
		if ( ! is_array( $instance ) ) {
			return $instance;
		}

		foreach ( array( 'post_id', 'image_id' ) as $post_ref_key ) {
			if ( ! empty( $instance[ $post_ref_key ] ) ) {
				$mapped = $this->id_map->get_post( (int) $instance[ $post_ref_key ] );
				if ( $mapped ) {
					$instance[ $post_ref_key ] = $mapped;
				}
			}
		}

		if ( ! empty( $instance['nav_menu'] ) ) {
			$mapped = $this->id_map->get_term( 'nav_menu', (int) $instance['nav_menu'] );
			if ( $mapped ) {
				$instance['nav_menu'] = $mapped;
			}
		}

		return $instance;
	}

	/**
	 * Merges sidebar => [widget ids] into `sidebars_widgets`, with the
	 * imported placement winning for any sidebar id present in both.
	 *
	 * @param array $widget_positions sidebar_id => [widget_base_id-instance, ...].
	 */
	private function import_widget_positions( array $widget_positions ) {
		$current = get_option( 'sidebars_widgets', array() );

		if ( ! is_array( $current ) ) {
			$current = array();
		}

		update_option( 'sidebars_widgets', array_merge( $current, $widget_positions ) );
	}
}
