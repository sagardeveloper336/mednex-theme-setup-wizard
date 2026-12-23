<?php
/**
 * Imports a single exported post (of any post type, including attachments).
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Utils\Logger;
use Mednex\ThemeSetupWizard\Utils\Serialization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recreates one post-type row from `default.json`: dedupes against
 * existing content, inserts the post, its meta, thumbnail and terms, and
 * defers any reference (parent, thumbnail) that points at an id not yet
 * imported so it can be resolved later by ContentImporter::finalize().
 *
 * Meta keys that are internal to WordPress or clearly stale (edit locks,
 * revision pointers) are skipped; everything else is imported as-is, with
 * a `mednex_tsw_import_post_meta` filter so a theme can remap plugin-
 * specific serialized references (Elementor data, gallery shortcodes, etc.)
 * without this class needing to know about them.
 *
 * @phpstan-type ExportedPost array{
 *     post_id:int, post_title:string, post_status:string, post_name:string,
 *     post_content:string, post_excerpt:string, post_parent:int, menu_order:int,
 *     post_date:string, post_date_gmt:string, guid:string, post_mime_type:string,
 *     meta:array<string,mixed>, terms:array<string,array>
 * }
 */
class PostImporter {

	/**
	 * Meta keys never imported verbatim.
	 *
	 * @var string[]
	 */
	private $skip_meta_keys = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );

	/**
	 * @param IdMap  $id_map Shared id map for the current import.
	 * @param Logger $logger Shared log/error collector.
	 */
	public function __construct( IdMap $id_map, Logger $logger ) {
		$this->id_map  = $id_map;
		$this->logger  = $logger;
		$this->terms   = new TermImporter( $id_map );
		$this->attachments = null; // Lazily created, needs the demo path.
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
	 * @var TermImporter
	 */
	private $terms;

	/**
	 * @var AttachmentImporter|null
	 */
	private $attachments;

	/**
	 * Imports one exported post object.
	 *
	 * @param string $post_type Post type slug.
	 * @param array  $data      Exported post data.
	 * @param string $demo_path Absolute path to the demo content pack (for local attachment files).
	 * @return int New (or matched-existing) post id, 0 on failure.
	 */
	public function import( $post_type, array $data, $demo_path ) {
		$data = apply_filters( 'mednex_tsw_import_post_data', $data, $post_type );

		$existing_id = $this->find_existing( $post_type, $data );
		if ( $existing_id ) {
			$this->id_map->map_post( (int) $data['post_id'], $existing_id );
			return $existing_id;
		}

		if ( 'attachment' === $post_type ) {
			return $this->import_attachment( $data, $demo_path );
		}

		$parent_new_id = 0;
		$old_parent    = isset( $data['post_parent'] ) ? (int) $data['post_parent'] : 0;
		if ( $old_parent ) {
			$mapped = $this->id_map->get_post( $old_parent );
			$parent_new_id = $mapped ? $mapped : 0;
		}

		$postarr = array(
			'post_type'    => $post_type,
			'post_title'   => isset( $data['post_title'] ) ? $data['post_title'] : '',
			'post_name'    => isset( $data['post_name'] ) ? $data['post_name'] : '',
			'post_status'  => isset( $data['post_status'] ) ? $data['post_status'] : 'publish',
			'post_content' => isset( $data['post_content'] ) ? $data['post_content'] : '',
			'post_excerpt' => isset( $data['post_excerpt'] ) ? $data['post_excerpt'] : '',
			'post_parent'  => $parent_new_id,
			'menu_order'   => isset( $data['menu_order'] ) ? (int) $data['menu_order'] : 0,
			'post_date'    => isset( $data['post_date'] ) ? $data['post_date'] : '',
		);

		$new_id = wp_insert_post( wp_slash( $postarr ), true );

		if ( is_wp_error( $new_id ) ) {
			$this->logger->error(
				sprintf(
					/* translators: 1: post title, 2: error message */
					__( 'Could not import "%1$s": %2$s', 'mednex-theme-setup-wizard' ),
					$postarr['post_title'],
					$new_id->get_error_message()
				)
			);
			return 0;
		}

		$this->id_map->map_post( (int) $data['post_id'], $new_id );

		if ( $old_parent && ! $parent_new_id ) {
			$this->id_map->add_pending( $new_id, 'post_parent', $old_parent );
		}

		$this->import_meta( $new_id, $data );
		$this->import_terms( $new_id, $data );

		/**
		 * Fires after a demo post has been fully imported, so a theme can
		 * run its own finalization (e.g. rewriting page-builder ids).
		 *
		 * @param int    $new_id    Newly inserted post id.
		 * @param array  $data      Original exported post data.
		 * @param string $post_type Post type slug.
		 * @param IdMap  $id_map    Shared id map for the current import.
		 */
		do_action( 'mednex_tsw_after_import_post', $new_id, $data, $post_type, $this->id_map );

		return $new_id;
	}

	/**
	 * Imports an `attachment` post via AttachmentImporter, then applies its meta.
	 *
	 * @param array  $data      Exported post data.
	 * @param string $demo_path Absolute path to the demo content pack.
	 * @return int
	 */
	private function import_attachment( array $data, $demo_path ) {
		if ( null === $this->attachments ) {
			$this->attachments = new AttachmentImporter( $this->logger );
		}

		$remote_url = ! empty( $data['guid'] ) ? $data['guid'] : '';
		if ( ! $remote_url ) {
			return 0;
		}

		$new_id = $this->attachments->import( $remote_url, $demo_path );

		if ( ! $new_id ) {
			return 0;
		}

		$this->id_map->map_post( (int) $data['post_id'], $new_id );
		$this->id_map->map_url( $remote_url, wp_get_attachment_url( $new_id ) );

		if ( ! empty( $data['post_excerpt'] ) || ! empty( $data['post_content'] ) ) {
			wp_update_post(
				array(
					'ID'           => $new_id,
					'post_excerpt' => isset( $data['post_excerpt'] ) ? $data['post_excerpt'] : '',
					'post_content' => isset( $data['post_content'] ) ? $data['post_content'] : '',
				)
			);
		}

		$this->import_meta( $new_id, $data );

		return $new_id;
	}

	/**
	 * Imports a post's meta, remapping `_thumbnail_id` and deferring it
	 * if the referenced attachment hasn't been imported yet.
	 *
	 * @param int   $new_id New post id.
	 * @param array $data   Exported post data.
	 */
	private function import_meta( $new_id, array $data ) {
		if ( empty( $data['meta'] ) || ! is_array( $data['meta'] ) ) {
			return;
		}

		foreach ( $data['meta'] as $meta_key => $meta_value ) {
			if ( in_array( $meta_key, $this->skip_meta_keys, true ) ) {
				continue;
			}

			$meta_value = Serialization::unserialize_safe( $meta_value );

			if ( '_thumbnail_id' === $meta_key ) {
				$old_thumb_id = (int) $meta_value;
				$new_thumb_id = $this->id_map->get_post( $old_thumb_id );

				if ( $new_thumb_id ) {
					update_post_meta( $new_id, '_thumbnail_id', $new_thumb_id );
				} else {
					$this->id_map->add_pending( $new_id, 'post_meta', $old_thumb_id, '_thumbnail_id' );
				}
				continue;
			}

			$meta_value = apply_filters( 'mednex_tsw_import_post_meta', $meta_value, $meta_key, $new_id, $this->id_map );

			update_post_meta( $new_id, $meta_key, $meta_value );
		}
	}

	/**
	 * Imports and assigns a post's taxonomy terms.
	 *
	 * @param int   $new_id New post id.
	 * @param array $data   Exported post data.
	 */
	private function import_terms( $new_id, array $data ) {
		if ( empty( $data['terms'] ) || ! is_array( $data['terms'] ) ) {
			return;
		}

		$terms_by_taxonomy = $this->terms->import_for_post( $data['terms'] );

		foreach ( $terms_by_taxonomy as $taxonomy => $term_ids ) {
			wp_set_object_terms( $new_id, $term_ids, $taxonomy );
		}
	}

	/**
	 * Looks for an already-imported post with the same slug/type, so
	 * re-running the wizard doesn't create duplicates.
	 *
	 * @param string $post_type Post type slug.
	 * @param array  $data      Exported post data.
	 * @return int 0 if nothing matched.
	 */
	private function find_existing( $post_type, array $data ) {
		if ( empty( $data['post_name'] ) ) {
			return 0;
		}

		$existing = get_page_by_path( $data['post_name'], OBJECT, $post_type );

		return $existing ? (int) $existing->ID : 0;
	}
}
