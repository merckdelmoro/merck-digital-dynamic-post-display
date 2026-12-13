<?php
/**
 * Turns raw values into a strict, typed query configuration.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Helpers;

defined( 'ABSPATH' ) || exit;

final class Sanitizer {

	public const MAX_PER_PAGE = 100;
	private const ORDERBY     = array( 'date', 'title', 'modified', 'menu_order', 'rand' );

	/**
	 * Normalises a query configuration.
	 *
	 * @param array $raw Untrusted configuration.
	 */
	public static function config( array $raw ): array {
		$post_type = sanitize_key( self::text( $raw['postType'] ?? '' ) );
		$types     = Utils::post_types();
		$orderby   = self::text( $raw['orderby'] ?? '' );

		return array(
			'postType'      => isset( $types[ $post_type ] ) ? $post_type : 'post',
			'termsInclude'  => self::ids( $raw['termsInclude'] ?? array() ),
			'termsExclude'  => self::ids( $raw['termsExclude'] ?? array() ),
			'termsRelation' => 'AND' === ( $raw['termsRelation'] ?? '' ) ? 'AND' : 'OR',
			'includeIds'    => self::ids( $raw['includeIds'] ?? array() ),
			'excludeIds'    => self::ids( $raw['excludeIds'] ?? array() ),
			'authors'       => self::ids( $raw['authors'] ?? array() ),
			'search'        => sanitize_text_field( self::text( $raw['search'] ?? '' ) ),
			'perPage'       => self::per_page( $raw['perPage'] ?? 6 ),
			'perPageSizes'  => self::per_page_sizes( $raw['perPageSizes'] ?? array() ),
			'limit'         => max( 0, (int) ( $raw['limit'] ?? 0 ) ),
			'offset'        => max( 0, (int) ( $raw['offset'] ?? 0 ) ),
			'orderby'       => in_array( $orderby, self::ORDERBY, true ) ? $orderby : 'date',
			'order'         => 'ASC' === ( $raw['order'] ?? '' ) ? 'ASC' : 'DESC',
			'seed'          => max( 1, (int) ( $raw['seed'] ?? 1 ) ),
			'elements'      => array_values( array_map( 'sanitize_key', array_filter( (array) ( $raw['elements'] ?? array() ), 'is_string' ) ) ),
			'imageSize'     => sanitize_text_field( self::text( $raw['imageSize'] ?? 'large' ) ),
			'excerptLength' => max( 0, min( 500, (int) ( $raw['excerptLength'] ?? 20 ) ) ),
			'contentLength' => max( 0, min( 2000, (int) ( $raw['contentLength'] ?? 60 ) ) ),
			'dateFormat'    => sanitize_text_field( self::text( $raw['dateFormat'] ?? '' ) ),
			'customFields'  => self::custom_fields( $raw['customFields'] ?? array() ),
			'popup'         => ! empty( $raw['popup'] ),
		);
	}

	/**
	 * Accepts an array or a comma separated string.
	 *
	 * @return int[]
	 */
	public static function ids( mixed $value ): array {
		$value = is_string( $value ) ? explode( ',', $value ) : (array) $value;
		$value = array_filter( $value, 'is_scalar' );
		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	private static function per_page( mixed $value ): int {
		return max( 1, min( self::MAX_PER_PAGE, is_scalar( $value ) ? (int) $value : 1 ) );
	}

	/**
	 * Page sizes a visitor's device may request. Empty values inherit, so they add nothing.
	 *
	 * @return int[]
	 */
	private static function per_page_sizes( mixed $values ): array {
		$values = array_filter( (array) $values, 'is_numeric' );
		return array_values( array_unique( array_map( array( self::class, 'per_page' ), $values ) ) );
	}

	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Protected meta (leading underscore) is dropped unless a site explicitly allows the key.
	 */
	private static function custom_fields( mixed $fields ): array {
		$clean = array();
		foreach ( (array) $fields as $field ) {
			$key = is_array( $field ) ? sanitize_text_field( self::text( $field['key'] ?? '' ) ) : '';
			if ( '' === $key ) {
				continue;
			}
			/** Filters whether a protected meta key may be shown publicly. */
			if ( is_protected_meta( $key, 'post' ) && ! apply_filters( 'mddpd_allow_protected_meta', false, $key ) ) {
				continue;
			}
			$clean[] = array(
				'key'   => $key,
				'label' => sanitize_text_field( self::text( $field['label'] ?? '' ) ),
			);
		}
		return $clean;
	}
}
