<?php
/**
 * Orchestrates the whole demo-content import: manifest building and
 * dispatch of a single chunked import step.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Config\Config;
use Mednex\ThemeSetupWizard\Utils\Filesystem;
use Mednex\ThemeSetupWizard\Utils\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point used by both the Content step's view (to list what will be
 * imported) and ContentAjax (to actually import it, one small batch at a
 * time so a large demo never risks a PHP timeout in a single request).
 */
class ContentImporter {

	/**
	 * Posts imported per AJAX round-trip.
	 *
	 * @var int
	 */
	const BATCH_SIZE = 8;

	/**
	 * Wizard configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * @param Config $config Wizard configuration.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Builds the ordered list of importable content "rows" for a demo
	 * package, used to render the Content step's checklist.
	 *
	 * @param string $demo_id Demo package id.
	 * @return array<string, array{label: string, default_checked: bool}>
	 */
	public function get_content_manifest( $demo_id ) {
		$demo = $this->config->demo( $demo_id );

		if ( ! $demo ) {
			return array();
		}

		$demo_path = rtrim( $demo['path'], '/\\' );
		$rows      = array();
		$default   = Filesystem::read_json( $demo_path . '/default.json' );

		if ( is_array( $default ) ) {
			foreach ( $default as $post_type => $posts ) {
				if ( empty( $posts ) || ! is_array( $posts ) ) {
					continue;
				}

				$rows[ 'content:' . $post_type ] = array(
					'label'           => sprintf(
						/* translators: 1: post type label, 2: number of items */
						__( 'Import %1$s (%2$d)', 'mednex-theme-setup-wizard' ),
						$this->post_type_label( $post_type ),
						count( $posts )
					),
					'default_checked' => true,
				);
			}
		}

		if ( null !== Filesystem::read_json( $demo_path . '/menu.json' ) ) {
			$rows['menu-locations'] = array(
				'label'           => __( 'Assign Menus', 'mednex-theme-setup-wizard' ),
				'default_checked' => true,
			);
		}

		if ( null !== Filesystem::read_json( $demo_path . '/widget_options.json' ) || null !== Filesystem::read_json( $demo_path . '/widget_positions.json' ) ) {
			$rows['widgets'] = array(
				'label'           => __( 'Import Widgets', 'mednex-theme-setup-wizard' ),
				'default_checked' => true,
			);
		}

		if ( null !== Filesystem::read_json( $demo_path . '/options.json' ) ) {
			$rows['settings'] = array(
				'label'           => __( 'Import Theme Settings', 'mednex-theme-setup-wizard' ),
				'default_checked' => true,
			);
		}

		if ( ! empty( $rows ) ) {
			$rows['finalize'] = array(
				'label'           => __( 'Finalizing', 'mednex-theme-setup-wizard' ),
				'default_checked' => true,
			);
		}

		/**
		 * Filters the content rows offered on the Content step.
		 *
		 * @param array  $rows    Ordered map of content key => row definition.
		 * @param string $demo_id Demo package id.
		 * @param Config $config  Wizard configuration.
		 */
		return apply_filters( 'mednex_tsw_content_manifest', $rows, $demo_id, $this->config );
	}

	/**
	 * Imports a single content row, one batch at a time.
	 *
	 * @param string $demo_id      Demo package id.
	 * @param string $content_key  Row key from get_content_manifest().
	 * @param int    $retry_count  Batch offset, for post-type rows.
	 * @return array Response payload for ContentAjax: 'done' or 'retry'/'retry_count',
	 *               plus 'logs'/'errors'.
	 */
	public function import( $demo_id, $content_key, $retry_count = 0 ) {
		$demo = $this->config->demo( $demo_id );

		if ( ! $demo ) {
			return array(
				'error'   => 1,
				'message' => __( 'Unknown demo package.', 'mednex-theme-setup-wizard' ),
			);
		}

		$demo_path = rtrim( $demo['path'], '/\\' );
		$id_map    = new IdMap( $demo_id );
		$logger    = new Logger();

		if ( 0 === strpos( $content_key, 'content:' ) ) {
			$post_type = substr( $content_key, strlen( 'content:' ) );
			$result    = $this->import_post_type_batch( $post_type, $demo_path, $id_map, $logger, (int) $retry_count );
		} elseif ( 'menu-locations' === $content_key ) {
			( new MenuImporter( $id_map, $logger ) )->import( $demo_path );
			$result = array( 'done' => 1 );
		} elseif ( 'widgets' === $content_key ) {
			( new WidgetImporter( $id_map ) )->import( $demo_path );
			$result = array( 'done' => 1 );
		} elseif ( 'settings' === $content_key ) {
			( new OptionsImporter( $id_map, $logger ) )->import( $demo_path );
			$result = array( 'done' => 1 );
		} elseif ( 'finalize' === $content_key ) {
			$this->finalize( $id_map, $logger );
			$id_map->clear();
			$result = array( 'done' => 1 );
		} else {
			/**
			 * Lets a theme/plugin handle a custom content row it added via
			 * `mednex_tsw_content_manifest`.
			 *
			 * @param array|null $result      Null by default; return an array to handle it.
			 * @param string     $content_key Row key.
			 * @param string     $demo_id     Demo package id.
			 * @param IdMap      $id_map      Shared id map for the current import.
			 * @param Logger     $logger      Shared log/error collector.
			 */
			$result = apply_filters( 'mednex_tsw_import_custom_content', null, $content_key, $demo_id, $id_map, $logger );

			if ( ! is_array( $result ) ) {
				$result = array(
					'error'   => 1,
					'message' => __( 'Unknown content type.', 'mednex-theme-setup-wizard' ),
				);
			}
		}

		$id_map->save();

		$result['logs']   = $logger->get_logs();
		$result['errors'] = $logger->get_errors();

		return $result;
	}

	/**
	 * Imports up to BATCH_SIZE posts of a single post type, starting at
	 * `$retry_count * BATCH_SIZE`.
	 *
	 * @param string $post_type Post type slug.
	 * @param string $demo_path Absolute path to the demo content pack.
	 * @param IdMap  $id_map    Shared id map for the current import.
	 * @param Logger $logger    Shared log/error collector.
	 * @param int    $retry_count Zero-based batch index.
	 * @return array
	 */
	private function import_post_type_batch( $post_type, $demo_path, IdMap $id_map, Logger $logger, $retry_count ) {
		$default = Filesystem::read_json( $demo_path . '/default.json' );
		$posts   = ( is_array( $default ) && ! empty( $default[ $post_type ] ) ) ? $default[ $post_type ] : array();

		$offset = $retry_count * self::BATCH_SIZE;
		$batch  = array_slice( $posts, $offset, self::BATCH_SIZE );

		if ( empty( $batch ) ) {
			return array( 'done' => 1 );
		}

		$importer = new PostImporter( $id_map, $logger );

		foreach ( $batch as $post_data ) {
			$importer->import( $post_type, $post_data, $demo_path );
		}

		if ( $offset + self::BATCH_SIZE < count( $posts ) ) {
			return array(
				'retry'       => 1,
				'retry_count' => $retry_count + 1,
			);
		}

		return array( 'done' => 1 );
	}

	/**
	 * Resolves everything that couldn't be linked up during the main
	 * import pass (parents, thumbnails referencing later-imported ids),
	 * and flushes rewrite rules now that all content exists.
	 *
	 * @param IdMap  $id_map Shared id map for the current import.
	 * @param Logger $logger Shared log/error collector.
	 */
	private function finalize( IdMap $id_map, Logger $logger ) {
		foreach ( $id_map->drain_pending() as $item ) {
			if ( 'post_parent' === $item['type'] ) {
				$new_parent = $id_map->get_post( $item['old_value'] );
				if ( $new_parent ) {
					wp_update_post(
						array(
							'ID'          => $item['new_id'],
							'post_parent' => $new_parent,
						)
					);
				} else {
					$logger->log(
						sprintf(
							/* translators: %d: post id */
							__( 'Could not resolve the parent for post #%d.', 'mednex-theme-setup-wizard' ),
							$item['new_id']
						)
					);
				}
			} elseif ( 'post_meta' === $item['type'] ) {
				$referenced_id = $id_map->get_post( $item['old_value'] );
				if ( $referenced_id ) {
					update_post_meta( $item['new_id'], $item['meta_key'], $referenced_id );
				}
			}
		}

		flush_rewrite_rules();

		/**
		 * Fires once all content rows for a demo package have imported.
		 *
		 * @param IdMap $id_map Shared id map for the completed import.
		 */
		do_action( 'mednex_tsw_content_import_finished', $id_map );
	}

	/**
	 * Human-readable label for a post type, used in the content checklist.
	 *
	 * @param string $post_type Post type slug.
	 * @return string
	 */
	private function post_type_label( $post_type ) {
		$object = get_post_type_object( $post_type );

		return $object ? $object->labels->name : ucfirst( $post_type );
	}
}
