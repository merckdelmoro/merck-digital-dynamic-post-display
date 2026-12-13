<?php
/**
 * Shared helpers.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Helpers;

defined( 'ABSPATH' ) || exit;

final class Utils {

	private const EXCLUDED_TYPES = array( 'attachment', 'elementor_library', 'e-floating-buttons' );

	/**
	 * Post types visitors can view, as slug => label.
	 *
	 * @return array<string,string>
	 */
	public static function post_types(): array {
		$types = array();
		foreach ( get_post_types( array(), 'objects' ) as $type ) {
			if ( is_post_type_viewable( $type ) && ! in_array( $type->name, self::EXCLUDED_TYPES, true ) ) {
				$types[ $type->name ] = $type->labels->name;
			}
		}

		/** Filters the post types the widget can display. */
		return (array) apply_filters( 'mddpd_post_types', $types );
	}

	/**
	 * Public taxonomies of a post type.
	 *
	 * @return string[]
	 */
	public static function taxonomies( string $post_type ): array {
		return array_keys( wp_filter_object_list( get_object_taxonomies( $post_type, 'objects' ), array( 'public' => true ) ) );
	}

	/** Plain text: React renders it as a text node, so entities must be decoded. */
	public static function plain( string $html ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * Packs widget configuration into a tamper-proof token.
	 *
	 * Visitors can read it but cannot change the query or request other meta keys.
	 */
	public static function sign( array $config ): string {
		$payload = base64_encode( (string) wp_json_encode( $config ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return $payload . '.' . self::signature( $payload );
	}

	/** Returns the configuration, or null when the token is missing or was altered. */
	public static function verify( string $token ): ?array {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) || ! hash_equals( self::signature( $parts[0] ), $parts[1] ) ) {
			return null;
		}
		$config = json_decode( (string) base64_decode( $parts[0], true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		return is_array( $config ) ? $config : null;
	}

	private static function signature( string $payload ): string {
		return hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) . 'dpd' );
	}
}
