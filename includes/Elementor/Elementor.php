<?php
/**
 * Registers the widget and its custom control with Elementor.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Elementor;

use MerckDigital\DynamicPostDisplay\Elementor\Controls\QuerySelect;
use MerckDigital\DynamicPostDisplay\Elementor\Widgets\DynamicPostDisplay;
use Elementor\Controls_Manager;
use Elementor\Widgets_Manager;

defined( 'ABSPATH' ) || exit;

final class Elementor {

	public function register(): void {
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	public function register_controls( Controls_Manager $manager ): void {
		$manager->register( new QuerySelect() );
	}

	public function register_widgets( Widgets_Manager $manager ): void {
		$manager->register( new DynamicPostDisplay() );
	}
}
