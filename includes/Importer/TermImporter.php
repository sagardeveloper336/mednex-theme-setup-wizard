<?php
/**
 * Imports the taxonomy terms attached to an exported post.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

use Mednex\ThemeSetupWizard\Utils\Serialization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds-or-creates each term referenced in a post's exported `terms` data
 * and records old-id => new-id mappings on the shared IdMap.
 */
class TermImporter {

	/**
	 * @param IdMap $id_map Shared id map for the current import.
	 */
	public function __construct( IdMap $id_map ) {
		$this->id_map = $id_map;
	}

	/**
	 * Shared id map.
	 *
	 * @var IdMap
	 */
	private $id_map;

	/**
	 * Imports every term across every taxonomy for a single post.
	 *
	 * @param array $terms_by_taxonomy `terms` payload: taxonomy => [term, ...].
	 * @return array<string,int[]> taxonomy => new term ids, for wp_set_object_terms().
	 */
	public function import_for_post( array $terms_by_taxonomy ) {
		$result = array();

		foreach ( $terms_by_taxonomy as $taxonomy => $terms ) {
			if ( ! taxonomy_exists( $taxonomy ) || empty( $terms ) ) {
				continue;
			}

			$new_ids = array();

			foreach ( $terms as $term ) {
				$new_id = $this->import_term( $taxonomy, $term );
				if ( $new_id ) {
					$new_ids[] = $new_id;
				}
			}

			if ( $new_ids ) {
				$result[ $taxonomy ] = $new_ids;
			}
		}

		return $result;
	}

	/**
	 * Finds-or-creates a single term, importing its term meta.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $term     Exported term data.
	 * @return int New (or existing, matched) term id, 0 on failure.
	 */
	private function import_term( $taxonomy, array $term ) {
		$old_id = isset( $term['term_id'] ) ? (int) $term['term_id'] : 0;

		$mapped = $old_id ? $this->id_map->get_term( $taxonomy, $old_id ) : null;
		if ( $mapped ) {
			return $mapped;
		}

		$existing = get_term_by( 'slug', $term['slug'], $taxonomy );

		if ( $existing ) {
			$new_id = (int) $existing->term_id;
		} else {
			$parent_id = 0;
			if ( ! empty( $term['parent'] ) ) {
				$parent_id = (int) $this->id_map->get_term( $taxonomy, (int) $term['parent'] );
			}

			$inserted = wp_insert_term(
				$term['name'],
				$taxonomy,
				array(
					'slug'        => isset( $term['slug'] ) ? $term['slug'] : '',
					'description' => isset( $term['description'] ) ? $term['description'] : '',
					'parent'      => $parent_id,
				)
			);

			if ( is_wp_error( $inserted ) ) {
				return 0;
			}

			$new_id = (int) $inserted['term_id'];

			if ( ! empty( $term['meta'] ) && is_array( $term['meta'] ) ) {
				foreach ( $term['meta'] as $meta_key => $meta_value ) {
					update_term_meta( $new_id, $meta_key, Serialization::unserialize_safe( $meta_value ) );
				}
			}
		}

		if ( $old_id ) {
			$this->id_map->map_term( $taxonomy, $old_id, $new_id );
		}

		return $new_id;
	}
}
