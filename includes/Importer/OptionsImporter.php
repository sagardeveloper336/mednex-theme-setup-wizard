<?php
/**
 * Imports flat site options (theme settings, page-builder config, etc.).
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
 * Reads `options.json` (a flat `option_name => option_value` map) and
 * writes each value with `update_option()`. Values pass through the
 * `mednex_tsw_import_option` filter first so a theme can remap embedded
 * ids (page ids, image ids) without this class needing to know about
 * any particular plugin's option schema.
 *
 * Only option names on an explicit allow-list are actually written -
 * anything else in options.json is skipped and logged. This mirrors
 * ContentExporter::build_options_json()'s include-list on the way out;
 * without it, a hand-edited or malformed content pack could overwrite
 * site-identity or capability-related options (`active_plugins`,
 * `template`, `default_role`, etc.) via a plain `update_option()` loop.
 */
class OptionsImporter {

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
	 * Imports options.json for a demo package.
	 *
	 * @param string $demo_path Absolute path to the demo content pack.
	 * @return bool
	 */
	public function import( $demo_path ) {
		$options = Filesystem::read_json( rtrim( $demo_path, '/\\' ) . '/options.json' );

		if ( ! is_array( $options ) ) {
			return true;
		}

		// These two store a raw post id from the exporting site; remap them
		// up front so "static front page" setups survive an import intact.
		foreach ( array( 'page_on_front', 'page_for_posts' ) as $post_ref_option ) {
			if ( ! empty( $options[ $post_ref_option ] ) ) {
				$new_id = $this->id_map->get_post( (int) $options[ $post_ref_option ] );
				if ( $new_id ) {
					$options[ $post_ref_option ] = $new_id;
				}
			}
		}

		$allowed = $this->allowed_option_names();

		foreach ( $options as $option_name => $option_value ) {
			if ( ! in_array( $option_name, $allowed, true ) ) {
				$this->logger->log(
					sprintf(
						/* translators: %s: option name */
						__( 'Skipping option "%s": not on the allowed import list.', 'mednex-theme-setup-wizard' ),
						$option_name
					)
				);
				continue;
			}

			/**
			 * Filters a single option's value before it's written, keyed
			 * by option name so a theme can target specific options.
			 *
			 * @param mixed $option_value Decoded option value.
			 * @param IdMap $id_map       Shared id map for the current import.
			 */
			$option_value = apply_filters( "mednex_tsw_import_option_{$option_name}", $option_value, $this->id_map );
			$option_value = apply_filters( 'mednex_tsw_import_option', $option_value, $option_name, $this->id_map );

			update_option( $option_name, $option_value );
		}

		return true;
	}

	/**
	 * Option names options.json is allowed to write. Defaults to the same
	 * set ContentExporter includes on the way out; broaden it via the
	 * filter (e.g. from a theme's own bootstrap) if a content pack needs
	 * to import additional, verified-safe options.
	 *
	 * @return string[]
	 */
	private function allowed_option_names() {
		$names = array(
			'theme_mods_' . get_option( 'stylesheet' ),
			'show_on_front',
			'page_on_front',
			'page_for_posts',
		);

		/**
		 * Filters which option names are allowed to be written during
		 * import. Anything in options.json that isn't in this list is
		 * skipped - on purpose, so a content pack can never overwrite
		 * arbitrary site options.
		 *
		 * @param string[] $names
		 */
		return apply_filters( 'mednex_tsw_import_allowed_options', $names );
	}
}
