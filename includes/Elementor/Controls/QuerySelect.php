<?php
/**
 * Select control that searches posts, terms, authors or meta keys over AJAX.
 *
 * Elementor Free has no such control, and listing every post up front does not scale.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Elementor\Controls;

use Elementor\Base_Data_Control;

defined( 'ABSPATH' ) || exit;

final class QuerySelect extends Base_Data_Control {

	public const TYPE = 'mddpd_query_select';

	public function get_type() {
		return self::TYPE;
	}

	protected function get_default_settings() {
		return array(
			'label_block' => true,
			'multiple'    => true,
			'object'      => 'post',
			'options'     => array(),
		);
	}

	/** Saved values are printed as options at once; the script then replaces IDs with names. */
	public function content_template() {
		?>
		<div class="elementor-control-field">
			<# if ( data.label ) { #>
				<label for="<?php $this->print_control_uid(); ?>" class="elementor-control-title">{{{ data.label }}}</label>
			<# } #>
			<div class="elementor-control-input-wrapper elementor-control-unit-5">
				<select id="<?php $this->print_control_uid(); ?>" class="elementor-select2" type="select2" {{ data.multiple ? 'multiple' : '' }} data-setting="{{ data.name }}">
					<# _.each( _.compact( [].concat( data.controlValue || [] ) ), function( value ) { #>
						<option value="{{ value }}" selected>{{ value }}</option>
					<# } ); #>
				</select>
			</div>
		</div>
		<# if ( data.description ) { #>
			<div class="elementor-control-field-description">{{{ data.description }}}</div>
		<# } #>
		<?php
	}
}
