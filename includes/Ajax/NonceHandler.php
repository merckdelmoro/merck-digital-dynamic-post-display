<?php
/**
 * Nonce checks, and renewal for pages served from a full-page cache.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Ajax;

defined( 'ABSPATH' ) || exit;

final class NonceHandler {

	public const ACTION = 'mddpd_frontend';

	public function register(): void {
		add_action( 'wp_ajax_mddpd_refresh_nonce', array( $this, 'refresh' ) );
		add_action( 'wp_ajax_nopriv_mddpd_refresh_nonce', array( $this, 'refresh' ) );
	}

	public function refresh(): void {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::ACTION ) ) );
	}

	/** Ends the request with a recognisable code so the client can renew and retry once. */
	public static function require_valid(): void {
		if ( ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			self::fail( 'invalid_nonce', __( 'Your session has expired. Please try again.', 'merck-digital-dynamic-post-display' ), 403 );
		}
	}

	public static function fail( string $code, string $message, int $status ): never {
		wp_send_json_error(
			array(
				'code'    => $code,
				'message' => $message,
			),
			$status
		);
		exit;
	}
}
