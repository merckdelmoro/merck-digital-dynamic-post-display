<?php
/**
 * Registers compiled assets. Elementor enqueues them only where the widget is used.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay;

use MerckDigital\DynamicPostDisplay\Ajax\EditorSearchHandler;
use MerckDigital\DynamicPostDisplay\Ajax\NonceHandler;

defined( 'ABSPATH' ) || exit;

final class Assets {

	public const FRONTEND = 'mddpd-frontend';
	public const SLIDER   = 'mddpd-slider';

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor' ) );
		add_action( 'admin_notices', array( $this, 'missing_build_notice' ) );
	}

	public function register_assets(): void {
		$base = MDDPD_URL . 'assets/build/';

		wp_register_style( self::FRONTEND, $base . 'frontend.css', array(), self::version( 'frontend.css' ) );
		wp_register_script( self::SLIDER, $base . 'slider.js', array( 'react' ), self::version( 'slider.js' ), true );
		wp_register_script( self::FRONTEND, $base . 'frontend.js', array( 'react', 'react-dom' ), self::version( 'frontend.js' ), true );

		$config = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php', 'relative' ),
			'nonce'   => wp_create_nonce( NonceHandler::ACTION ),
			'i18n'    => array(
				'loading'      => __( 'Loading content', 'merck-digital-dynamic-post-display' ),
				'error'        => __( 'Something went wrong. Please try again.', 'merck-digital-dynamic-post-display' ),
				'retry'        => __( 'Try again', 'merck-digital-dynamic-post-display' ),
				'close'        => __( 'Close', 'merck-digital-dynamic-post-display' ),
				'pagination'   => __( 'Posts pagination', 'merck-digital-dynamic-post-display' ),
				/* translators: %d: page number. */
				'page'         => __( 'Page %d', 'merck-digital-dynamic-post-display' ),
				/* translators: %d: slide number. */
				'slide'        => __( 'Go to slide %d', 'merck-digital-dynamic-post-display' ),
				'carousel'     => __( 'Posts carousel', 'merck-digital-dynamic-post-display' ),
				'prevSlide'    => __( 'Previous slide', 'merck-digital-dynamic-post-display' ),
				'nextSlide'    => __( 'Next slide', 'merck-digital-dynamic-post-display' ),
				'openFullPage' => __( 'Open full page', 'merck-digital-dynamic-post-display' ),
				'by'           => __( 'By', 'merck-digital-dynamic-post-display' ),
				'updated'      => __( 'Updated', 'merck-digital-dynamic-post-display' ),
			),
		);

		wp_add_inline_script( self::FRONTEND, 'window.mddpdConfig=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	public function enqueue_editor(): void {
		wp_enqueue_script( 'mddpd-editor', MDDPD_URL . 'assets/editor/query-control.js', array( 'jquery', 'elementor-editor' ), MDDPD_VERSION, true );
		wp_localize_script(
			'mddpd-editor',
			'mddpdEditor',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => EditorSearchHandler::ACTION,
				'nonce'   => wp_create_nonce( EditorSearchHandler::ACTION ),
			)
		);
	}

	public function missing_build_notice(): void {
		if ( ! is_readable( MDDPD_PATH . 'assets/build/frontend.js' ) && current_user_can( 'activate_plugins' ) ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Merck Digital - Dynamic Post Display has no compiled assets. Run "npm install" and "npm run build" in the plugin folder.', 'merck-digital-dynamic-post-display' )
			);
		}
	}

	private static function version( string $file ): string {
		$path = MDDPD_PATH . 'assets/build/' . $file;
		return is_readable( $path ) ? MDDPD_VERSION . '.' . filemtime( $path ) : MDDPD_VERSION;
	}
}
