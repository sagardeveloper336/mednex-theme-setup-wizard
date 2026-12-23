<?php
/**
 * Exports the current site's content into the JSON schema the importer expects.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Export;

use Mednex\ThemeSetupWizard\Utils\Filesystem;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The authoring-time counterpart to `includes/Importer/*`: walks the
 * *current* site (meant to be run on a fully-built reference/staging
 * install) and writes `default.json`, `menu.json`, `options.json`,
 * `widget_options.json` and `widget_positions.json` in exactly the shape
 * PostImporter/MenuImporter/OptionsImporter/WidgetImporter read back in.
 * See content/README.md for the schema.
 */
class ContentExporter {

	/**
	 * Post types never exported (internal/noisy, not real content).
	 *
	 * @var string[]
	 */
	private $excluded_post_types = array(
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_global_styles',
		'wp_navigation',
		'wp_template',
		'wp_template_part',
		'wp_font_family',
		'wp_font_face',
	);

	/**
	 * Meta keys never exported (internal/stale, not meaningful content).
	 *
	 * @var string[]
	 */
	private $excluded_meta_keys = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );

	/**
	 * Running counts of what was exported, for the results screen.
	 *
	 * @var array<string,int>
	 */
	private $counts = array();

	/**
	 * Runs the full export and writes every file into `$target_dir`.
	 *
	 * @param string $target_dir Absolute path, trailing slash optional.
	 * @return array<string,int> Counts per output, keyed by post type / 'menu_locations' / 'options' / 'widgets'.
	 */
	public function export_to( $target_dir ) {
		$target_dir = trailingslashit( $target_dir );
		wp_mkdir_p( $target_dir . 'images' );

		$default = $this->build_default_json( $target_dir . 'images/' );
		Filesystem::write( $target_dir . 'default.json', $this->encode( $default ) );

		$menu = $this->build_menu_json();
		Filesystem::write( $target_dir . 'menu.json', $this->encode( $menu ) );

		$options = $this->build_options_json();
		Filesystem::write( $target_dir . 'options.json', $this->encode( $options ) );

		list( $widget_options, $widget_positions ) = $this->build_widgets_json();
		Filesystem::write( $target_dir . 'widget_options.json', $this->encode( $widget_options ) );
		Filesystem::write( $target_dir . 'widget_positions.json', $this->encode( $widget_positions ) );

		return $this->counts;
	}

	/**
	 * Builds the `default.json` payload: post type => [post, post, ...],
	 * with `nav_menu_item` always last so menu items import after
	 * whatever they point at.
	 *
	 * @param string $images_dir Where to copy attachment files.
	 * @return array
	 */
	private function build_default_json( $images_dir ) {
		$post_types = $this->exportable_post_types();
		$default    = array();

		foreach ( $post_types as $post_type ) {
			$posts = $this->export_post_type( $post_type, $images_dir );
			if ( $posts ) {
				$default[ $post_type ] = $posts;
			}
			$this->counts[ $post_type ] = count( $posts );
		}

		$menu_items = $this->export_post_type( 'nav_menu_item', $images_dir );
		if ( $menu_items ) {
			$default['nav_menu_item'] = $menu_items;
		}
		$this->counts['nav_menu_item'] = count( $menu_items );

		return $default;
	}

	/**
	 * Post types to export, in export order (nav_menu_item excluded here,
	 * it's always appended last separately).
	 *
	 * @return string[]
	 */
	private function exportable_post_types() {
		$types = get_post_types( array(), 'names' );
		$types = array_diff( $types, $this->excluded_post_types );

		/**
		 * Filters which post types get exported (nav_menu_item is always
		 * exported last regardless of this list).
		 *
		 * @param string[] $types
		 */
		return array_values( apply_filters( 'mednex_tsw_export_post_types', $types ) );
	}

	/**
	 * Exports every publish/private/inherit post of a single post type.
	 *
	 * @param string $post_type  Post type slug.
	 * @param string $images_dir Where to copy attachment files.
	 * @return array
	 */
	private function export_post_type( $post_type, $images_dir ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'private', 'inherit' ),
				'numberposts'    => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'suppress_filters' => false,
			)
		);

		$rows = array();

		foreach ( $posts as $post ) {
			$rows[] = $this->export_post( $post, $images_dir );
		}

		return $rows;
	}

	/**
	 * Builds a single post's exported row.
	 *
	 * @param \WP_Post $post       Post object.
	 * @param string   $images_dir Where to copy the file, if this is an attachment.
	 * @return array
	 */
	private function export_post( \WP_Post $post, $images_dir ) {
		$guid = $post->guid;

		if ( 'attachment' === $post->post_type ) {
			$guid = wp_get_attachment_url( $post->ID );
			$this->copy_attachment_file( $post->ID, $images_dir );
		}

		return array(
			'post_id'        => $post->ID,
			'post_title'     => $post->post_title,
			'post_status'    => $post->post_status,
			'post_name'      => $post->post_name,
			'post_content'   => $post->post_content,
			'post_excerpt'   => $post->post_excerpt,
			'post_parent'    => (int) $post->post_parent,
			'menu_order'     => (int) $post->menu_order,
			'post_date'      => $post->post_date,
			'post_date_gmt'  => $post->post_date_gmt,
			'guid'           => $guid,
			'post_mime_type' => $post->post_mime_type,
			'meta'           => $this->export_meta( $post->ID ),
			'terms'          => $this->export_terms( $post ),
		);
	}

	/**
	 * Copies an attachment's underlying file into the pack's images/ folder.
	 *
	 * @param int    $attachment_id Attachment post id.
	 * @param string $images_dir    Destination directory.
	 */
	private function copy_attachment_file( $attachment_id, $images_dir ) {
		$file = get_attached_file( $attachment_id );

		if ( ! $file || ! file_exists( $file ) ) {
			return;
		}

		copy( $file, $images_dir . wp_basename( $file ) );
	}

	/**
	 * Exports a post's meta, unwrapping single-value arrays and skipping
	 * internal keys that shouldn't round-trip.
	 *
	 * @param int $post_id Post id.
	 * @return array
	 */
	private function export_meta( $post_id ) {
		$meta   = get_post_meta( $post_id );
		$result = array();

		foreach ( $meta as $key => $values ) {
			if ( in_array( $key, $this->excluded_meta_keys, true ) ) {
				continue;
			}

			$result[ $key ] = 1 === count( $values ) ? maybe_unserialize( $values[0] ) : array_map( 'maybe_unserialize', $values );
		}

		return $result;
	}

	/**
	 * Exports every term (with its meta) attached to a post, grouped by taxonomy.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<string,array>
	 */
	private function export_terms( \WP_Post $post ) {
		$taxonomies = get_object_taxonomies( $post->post_type );
		$result     = array();

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_post_terms( $post->ID, $taxonomy );

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$result[ $taxonomy ] = array_map( array( $this, 'export_term' ), $terms );
		}

		return $result;
	}

	/**
	 * Builds a single term's exported row, including its term meta.
	 *
	 * @param \WP_Term $term Term object.
	 * @return array
	 */
	private function export_term( \WP_Term $term ) {
		$meta_raw = get_term_meta( $term->term_id );
		$meta     = array();

		foreach ( $meta_raw as $key => $values ) {
			$meta[ $key ] = 1 === count( $values ) ? maybe_unserialize( $values[0] ) : array_map( 'maybe_unserialize', $values );
		}

		return array(
			'term_id'     => $term->term_id,
			'name'        => $term->name,
			'slug'        => $term->slug,
			'parent'      => (int) $term->parent,
			'description' => $term->description,
			'meta'        => $meta,
		);
	}

	/**
	 * Builds `menu.json`: theme location slug => currently assigned menu's term id.
	 *
	 * @return array<string,int>
	 */
	private function build_menu_json() {
		$locations  = get_nav_menu_locations();
		$registered = get_registered_nav_menus();
		$map        = array_intersect_key( $locations, $registered );

		$this->counts['menu_locations'] = count( $map );

		return $map;
	}

	/**
	 * Builds `options.json` from a filterable, safe include-list (never
	 * site-identity options like siteurl/home/active_plugins).
	 *
	 * @return array<string,mixed>
	 */
	private function build_options_json() {
		$names = array(
			'theme_mods_' . get_option( 'stylesheet' ),
			'show_on_front',
			'page_on_front',
			'page_for_posts',
		);

		/**
		 * Filters the option names included in options.json. Only add
		 * options you've verified are safe to copy verbatim onto another
		 * site - this is an include-list on purpose.
		 *
		 * @param string[] $names
		 */
		$names = apply_filters( 'mednex_tsw_export_option_names', $names );

		$options = array();

		foreach ( array_unique( $names ) as $name ) {
			if ( false !== get_option( $name, false ) ) {
				$options[ $name ] = get_option( $name );
			}
		}

		$this->counts['options'] = count( $options );

		return $options;
	}

	/**
	 * Builds `widget_options.json` and `widget_positions.json` from the
	 * live `sidebars_widgets` option and each referenced `widget_{base}` option.
	 *
	 * @return array{0: array, 1: array}
	 */
	private function build_widgets_json() {
		$positions = get_option( 'sidebars_widgets', array() );
		$base_ids  = array();

		foreach ( $positions as $sidebar_id => $widgets ) {
			if ( ! is_array( $widgets ) ) {
				continue;
			}
			foreach ( $widgets as $widget_id ) {
				$base_ids[ $this->widget_base_id( $widget_id ) ] = true;
			}
		}

		$widget_options = array();

		foreach ( array_keys( $base_ids ) as $base_id ) {
			if ( '' === $base_id ) {
				continue;
			}
			$widget_options[ $base_id ] = get_option( 'widget_' . $base_id, array() );
		}

		$this->counts['widgets'] = count( $widget_options );

		return array( $widget_options, $positions );
	}

	/**
	 * Strips the trailing `-{instance_number}` off a `sidebars_widgets` entry.
	 *
	 * @param string $widget_id e.g. 'search-2'.
	 * @return string e.g. 'search'.
	 */
	private function widget_base_id( $widget_id ) {
		return (string) preg_replace( '/-\d+$/', '', $widget_id );
	}

	/**
	 * JSON-encodes for a readable, diff-friendly output file.
	 *
	 * @param mixed $data Data to encode.
	 * @return string
	 */
	private function encode( $data ) {
		return (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
