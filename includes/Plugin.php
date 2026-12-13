<?php
/**
 * Plugin bootstrap.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay;

use MerckDigital\DynamicPostDisplay\Ajax\EditorSearchHandler;
use MerckDigital\DynamicPostDisplay\Ajax\NonceHandler;
use MerckDigital\DynamicPostDisplay\Ajax\PopupContentHandler;
use MerckDigital\DynamicPostDisplay\Ajax\PostQueryHandler;
use MerckDigital\DynamicPostDisplay\Elementor\Elementor;
use MerckDigital\DynamicPostDisplay\Services\ContentService;
use MerckDigital\DynamicPostDisplay\Services\ElementorRenderService;
use MerckDigital\DynamicPostDisplay\Services\PostQueryService;
use MerckDigital\DynamicPostDisplay\Services\QueryCache;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		if ( ! did_action( 'elementor/loaded' ) ) {
			self::admin_notice(
				static fn(): string => __( 'Merck Digital - Dynamic Post Display needs Elementor to be installed and active.', 'merck-digital-dynamic-post-display' )
			);
			return;
		}

		if ( version_compare( ELEMENTOR_VERSION, MDDPD_MIN_ELEMENTOR_VERSION, '<' ) ) {
			self::admin_notice(
				static fn(): string => sprintf(
					/* translators: %s: minimum Elementor version. */
					__( 'Merck Digital - Dynamic Post Display needs Elementor %s or newer.', 'merck-digital-dynamic-post-display' ),
					MDDPD_MIN_ELEMENTOR_VERSION
				)
			);
			return;
		}

		$cache   = new QueryCache();
		$content = new ContentService( new ElementorRenderService() );

		$cache->register();
		( new Assets() )->register();
		( new Elementor() )->register();
		( new NonceHandler() )->register();
		( new PostQueryHandler( new PostQueryService( $content ), $cache ) )->register();
		( new PopupContentHandler( $content ) )->register();
		( new EditorSearchHandler() )->register();
	}

	/**
	 * The message is a callback so translation happens after init.
	 */
	private static function admin_notice( callable $message ): void {
		add_action(
			'admin_notices',
			static function () use ( $message ): void {
				if ( current_user_can( 'activate_plugins' ) ) {
					printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message() ) );
				}
			}
		);
	}
}
