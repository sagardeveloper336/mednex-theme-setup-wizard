<?php
/**
 * Persists old-id => new-id lookups across the chunked, multi-request import.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Importer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each AJAX request that imports a batch of content runs in its own PHP
 * process, so id remapping tables (old export id => new local id) have to
 * be persisted between requests. This class loads/saves that state via a
 * transient scoped to the current user + demo package.
 *
 * It also tracks "pending" references - parent posts, thumbnails, menu
 * item targets - that couldn't be resolved yet because the referenced
 * item hadn't been imported at the time, so they can be fixed up once
 * the rest of the content has landed.
 */
class IdMap {

	const TTL = DAY_IN_SECONDS;

	/**
	 * Transient key this map is stored under.
	 *
	 * @var string
	 */
	private $transient_key;

	/**
	 * old post id => new post id.
	 *
	 * @var array<int,int>
	 */
	private $posts = array();

	/**
	 * "{taxonomy}:{old term id}" => new term id.
	 *
	 * @var array<string,int>
	 */
	private $terms = array();

	/**
	 * old attachment URL => new attachment URL.
	 *
	 * @var array<string,string>
	 */
	private $urls = array();

	/**
	 * Pending references to resolve once more content has been imported.
	 * Each entry: array{new_id:int, field:string, old_value:mixed}.
	 *
	 * @var array
	 */
	private $pending = array();

	/**
	 * @param string $demo_id Demo package id this map belongs to.
	 */
	public function __construct( $demo_id ) {
		$this->transient_key = 'mednex_tsw_idmap_' . get_current_user_id() . '_' . $demo_id;
		$this->load();
	}

	/**
	 * Loads persisted state from the transient store.
	 */
	private function load() {
		$state = get_transient( $this->transient_key );

		if ( ! is_array( $state ) ) {
			return;
		}

		$this->posts   = isset( $state['posts'] ) ? $state['posts'] : array();
		$this->terms   = isset( $state['terms'] ) ? $state['terms'] : array();
		$this->urls    = isset( $state['urls'] ) ? $state['urls'] : array();
		$this->pending = isset( $state['pending'] ) ? $state['pending'] : array();
	}

	/**
	 * Persists current state to the transient store.
	 */
	public function save() {
		set_transient(
			$this->transient_key,
			array(
				'posts'   => $this->posts,
				'terms'   => $this->terms,
				'urls'    => $this->urls,
				'pending' => $this->pending,
			),
			self::TTL
		);
	}

	/**
	 * Deletes all persisted state for this map.
	 */
	public function clear() {
		delete_transient( $this->transient_key );
		$this->posts   = array();
		$this->terms   = array();
		$this->urls    = array();
		$this->pending = array();
	}

	/**
	 * Records an old post id => new post id mapping.
	 *
	 * @param int $old_id Original (export-time) post id.
	 * @param int $new_id Newly inserted post id.
	 */
	public function map_post( $old_id, $new_id ) {
		$this->posts[ (int) $old_id ] = (int) $new_id;
	}

	/**
	 * Resolves an old post id to its new id.
	 *
	 * @param int $old_id Original post id.
	 * @return int|null
	 */
	public function get_post( $old_id ) {
		return isset( $this->posts[ (int) $old_id ] ) ? $this->posts[ (int) $old_id ] : null;
	}

	/**
	 * Records an old term id => new term id mapping for a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param int    $old_id   Original term id.
	 * @param int    $new_id   Newly inserted term id.
	 */
	public function map_term( $taxonomy, $old_id, $new_id ) {
		$this->terms[ $taxonomy . ':' . (int) $old_id ] = (int) $new_id;
	}

	/**
	 * Resolves an old term id to its new id within a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param int    $old_id   Original term id.
	 * @return int|null
	 */
	public function get_term( $taxonomy, $old_id ) {
		$key = $taxonomy . ':' . (int) $old_id;

		return isset( $this->terms[ $key ] ) ? $this->terms[ $key ] : null;
	}

	/**
	 * Records an old attachment URL => new attachment URL mapping.
	 *
	 * @param string $old_url Original (remote) attachment URL.
	 * @param string $new_url New (local) attachment URL.
	 */
	public function map_url( $old_url, $new_url ) {
		$this->urls[ $old_url ] = $new_url;
	}

	/**
	 * Resolves an old attachment URL to its new local URL.
	 *
	 * @param string $old_url Original attachment URL.
	 * @return string|null
	 */
	public function get_url( $old_url ) {
		return isset( $this->urls[ $old_url ] ) ? $this->urls[ $old_url ] : null;
	}

	/**
	 * Queues a reference that couldn't be resolved yet.
	 *
	 * @param int    $new_id    The already-inserted item's new id.
	 * @param string $type      'post_parent'|'post_meta'|'term_meta'.
	 * @param mixed  $old_value The old id/value the field pointed at.
	 * @param string $meta_key  Meta key, when $type is *_meta.
	 */
	public function add_pending( $new_id, $type, $old_value, $meta_key = '' ) {
		$this->pending[] = array(
			'new_id'    => $new_id,
			'type'      => $type,
			'old_value' => $old_value,
			'meta_key'  => $meta_key,
		);
	}

	/**
	 * Returns and clears all pending references, so the caller can attempt
	 * to resolve them and re-queue whatever still fails.
	 *
	 * @return array
	 */
	public function drain_pending() {
		$pending       = $this->pending;
		$this->pending = array();

		return $pending;
	}
}
