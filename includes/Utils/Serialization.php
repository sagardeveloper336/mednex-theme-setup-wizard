<?php
/**
 * Safe unserialize helper for content coming from a demo pack.
 *
 * @package Mednex\ThemeSetupWizard
 */

namespace Mednex\ThemeSetupWizard\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `maybe_unserialize()` runs PHP's `unserialize()` with no class
 * restriction, so a serialized-object payload sitting in an untrusted
 * demo pack's meta value can instantiate arbitrary autoloadable classes
 * (PHP Object Injection) once it reaches `update_post_meta()`/
 * `update_term_meta()`. `unserialize_safe()` does the same job for plain
 * arrays/scalars but disallows object instantiation entirely.
 */
class Serialization {

	/**
	 * Unserializes a value if it looks serialized, with object
	 * instantiation disabled; returns the value unchanged otherwise.
	 *
	 * @param mixed $value Decoded JSON value.
	 * @return mixed
	 */
	public static function unserialize_safe( $value ) {
		if ( ! is_string( $value ) || ! is_serialized( $value ) ) {
			return $value;
		}

		$result = @unserialize( trim( $value ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		return false === $result && 'b:0;' !== trim( $value ) ? $value : $result;
	}
}
