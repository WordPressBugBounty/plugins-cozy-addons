<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$client_id = isset( $attributes['clientId'] ) ? str_replace( '-', '_', sanitize_key( wp_unslash( $attributes['clientId'] ) ) ) : '';

$block_id = 'cozyBlock_' . $client_id;

$styles = array(
	'gap'     => isset( $attributes['gap'] ) ? cozy_addons_sanitize_dimension( $attributes['gap'] ) : '',
	'padding' => isset( $attributes['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['padding'] ) : '',
	'margin'  => isset( $attributes['margin'] ) ? cozy_render_TRBL( 'margin', $attributes['margin'] ) : '',
	'border'  => isset( $attributes['border'] ) ? cozy_render_TRBL( 'border', $attributes['border'] ) : '',
	'radius'  => isset( $attributes['radius'] ) ? cozy_render_TRBL( 'border-radius', $attributes['radius'] ) : '',
	'shadow'  => array(
		'horizontal' => isset( $attributes['shadow']['horizontal'] ) ? cozy_addons_sanitize_dimension( $attributes['shadow']['horizontal'] ) : '',
		'vertical'   => isset( $attributes['shadow']['vertical'] ) ? cozy_addons_sanitize_dimension( $attributes['shadow']['vertical'] ) : '',
		'blur'       => isset( $attributes['shadow']['blur'] ) ? cozy_addons_sanitize_dimension( $attributes['shadow']['blur'] ) : '',
		'spread'     => isset( $attributes['shadow']['spread'] ) ? cozy_addons_sanitize_dimension( $attributes['shadow']['spread'] ) : '',
		'color'      => isset( $attributes['shadow']['color'] ) ? esc_attr( $attributes['shadow']['color'] ) : '',
		'position'   => isset( $attributes['shadow']['position'] ) ? esc_attr( sanitize_text_field( $attributes['shadow']['position'] ) ) : '',
	),
	'font'    => array(
		'size'   => isset( $attributes['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['font']['size'] ) : '',
		'weight' => isset( $attributes['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['font']['weight'] ) ) : '',
		'family' => isset( $attributes['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['font']['family'] ) ) : '',
	),
	'color'   => array(
		'text' => isset( $attributes['color']['text'] ) ? esc_attr( $attributes['color']['text'] ) : '',
		'bg'   => isset( $attributes['color']['bg'] ) ? esc_attr( $attributes['color']['bg'] ) : '',
	),
);

$label_styles = array(
	'padding'        => isset( $attributes['label']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['label']['padding'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['label']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['label']['font']['size'] ) : '',
		'weight' => isset( $attributes['label']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['label']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['label']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['label']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['label']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['label']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['label']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['label']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['label']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['label']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['label']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['label']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['label']['color']['text'] ) ? esc_attr( $attributes['label']['color']['text'] ) : '',
		'bg'   => isset( $attributes['label']['color']['bg'] ) ? esc_attr( $attributes['label']['color']['bg'] ) : '',
	),
);

$placeholder_styles = array(
	'font'           => array(
		'size'   => isset( $attributes['placeholder']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['placeholder']['font']['size'] ) : '',
		'weight' => isset( $attributes['placeholder']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['placeholder']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['placeholder']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['placeholder']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['placeholder']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['placeholder']['letterCase'] ) ) : '',
	'letter_spacing' => isset( $attributes['placeholder']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['placeholder']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['placeholder']['color']['text'] ) ? esc_attr( $attributes['placeholder']['color']['text'] ) : '',
	),
);

$text_styles = array(
	'textarea_height' => isset( $attributes['textStyles']['textareaHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['textStyles']['textareaHeight'] ) : '',
	'padding'         => isset( $attributes['textStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['textStyles']['padding'] ) : '',
	'border'          => isset( $attributes['textStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['textStyles']['border'] ) : '',
	'border_focus'    => isset( $attributes['textStyles']['borderFocus'] ) ? cozy_render_TRBL( 'border', $attributes['textStyles']['borderFocus'] ) : '',
	'radius'          => isset( $attributes['textStyles']['radius'] ) ? $attributes['textStyles']['radius'] : '',
	'font'            => array(
		'size'   => isset( $attributes['textStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['textStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['textStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['textStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['textStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['textStyles']['font']['family'] ) ) : '',
	),
	'letter_case'     => isset( $attributes['textStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['textStyles']['letterCase'] ) ) : '',
	'decoration'      => isset( $attributes['textStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['textStyles']['decoration'] ) ) : '',
	'line_height'     => isset( $attributes['textStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['textStyles']['lineHeight'] ) : '',
	'letter_spacing'  => isset( $attributes['textStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['textStyles']['letterSpacing'] ) : '',
	'color'           => array(
		'text'       => isset( $attributes['textStyles']['color']['text'] ) ? esc_attr( $attributes['textStyles']['color']['text'] ) : '',
		'text_focus' => isset( $attributes['textStyles']['color']['textFocus'] ) ? esc_attr( $attributes['textStyles']['color']['textFocus'] ) : '',
		'bg'         => isset( $attributes['textStyles']['color']['bg'] ) ? esc_attr( $attributes['textStyles']['color']['bg'] ) : '',
		'bg_focus'   => isset( $attributes['textStyles']['color']['bgFocus'] ) ? esc_attr( $attributes['textStyles']['color']['bgFocus'] ) : '',
	),
);

$date_styles = array(
	'padding'        => isset( $attributes['dateStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['dateStyles']['padding'] ) : '',
	'margin'         => isset( $attributes['dateStyles']['margin'] ) ? cozy_render_TRBL( 'margin', $attributes['dateStyles']['margin'] ) : '',
	'border'         => isset( $attributes['dateStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['dateStyles']['border'] ) : '',
	'border_focus'   => isset( $attributes['dateStyles']['borderFocus'] ) ? cozy_render_TRBL( 'border', $attributes['dateStyles']['borderFocus'] ) : '',
	'radius'         => isset( $attributes['dateStyles']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['dateStyles']['radius'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['dateStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['dateStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['dateStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['dateStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['dateStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['dateStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['dateStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['dateStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['dateStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['dateStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['dateStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['dateStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['dateStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['dateStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['dateStyles']['color']['text'] ) ? esc_attr( $attributes['dateStyles']['color']['text'] ) : '',
		'bg'   => isset( $attributes['dateStyles']['color']['bg'] ) ? esc_attr( $attributes['dateStyles']['color']['bg'] ) : '',
	),
);

$dropdown_styles = array(
	'width'          => isset( $attributes['dropdownStyles']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['dropdownStyles']['width'] ) : '',
	'padding'        => isset( $attributes['dropdownStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['dropdownStyles']['padding'] ) : '',
	'border'         => isset( $attributes['dropdownStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['dropdownStyles']['border'] ) : '',
	'border_focus'   => isset( $attributes['dropdownStyles']['borderFocus'] ) ? cozy_render_TRBL( 'border', $attributes['dropdownStyles']['borderFocus'] ) : '',
	'radius'         => isset( $attributes['dropdownStyles']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['dropdownStyles']['radius'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['dropdownStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['dropdownStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['dropdownStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['dropdownStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['dropdownStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['dropdownStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['dropdownStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['dropdownStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['dropdownStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['dropdownStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['dropdownStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['dropdownStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['dropdownStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['dropdownStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['dropdownStyles']['color']['text'] ) ? esc_attr( $attributes['dropdownStyles']['color']['text'] ) : '',
		'bg'   => isset( $attributes['dropdownStyles']['color']['bg'] ) ? esc_attr( $attributes['dropdownStyles']['color']['bg'] ) : '',
	),
);

$chkbx_styles = array(
	'padding'        => isset( $attributes['checkboxStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['checkboxStyles']['padding'] ) : '',
	'item_gap'       => isset( $attributes['checkboxStyles']['itemGap'] ) ? cozy_addons_sanitize_dimension( $attributes['checkboxStyles']['itemGap'] ) : '',
	'size'           => isset( $attributes['checkboxStyles']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['checkboxStyles']['size'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['checkboxStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['checkboxStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['checkboxStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['checkboxStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['checkboxStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['checkboxStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['checkboxStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['checkboxStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['checkboxStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['checkboxStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['checkboxStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['checkboxStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['checkboxStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['checkboxStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['checkboxStyles']['color']['text'] ) ? esc_attr( $attributes['checkboxStyles']['color']['text'] ) : '',
	),
);

$radio_styles = array(
	'padding'        => isset( $attributes['radioStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['radioStyles']['padding'] ) : '',
	'item_gap'       => isset( $attributes['radioStyles']['itemGap'] ) ? cozy_addons_sanitize_dimension( $attributes['radioStyles']['itemGap'] ) : '',
	'size'           => isset( $attributes['radioStyles']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['radioStyles']['size'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['radioStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['radioStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['radioStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['radioStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['radioStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['radioStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['radioStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['radioStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['radioStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['radioStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['radioStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['radioStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['radioStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['radioStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['radioStyles']['color']['text'] ) ? esc_attr( $attributes['radioStyles']['color']['text'] ) : '',
	),
);

$acceptance_styles = array(
	'padding'        => isset( $attributes['acceptanceStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['acceptanceStyles']['padding'] ) : '',
	'size'           => isset( $attributes['acceptanceStyles']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['acceptanceStyles']['size'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['acceptanceStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['acceptanceStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['acceptanceStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['acceptanceStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['acceptanceStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['acceptanceStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['acceptanceStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['acceptanceStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['acceptanceStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['acceptanceStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['acceptanceStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['acceptanceStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['acceptanceStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['acceptanceStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text' => isset( $attributes['acceptanceStyles']['color']['text'] ) ? esc_attr( $attributes['acceptanceStyles']['color']['text'] ) : '',
	),
);

$file_styles = array(
	'padding' => isset( $attributes['fileStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['fileStyles']['padding'] ) : '',
	'border'  => isset( $attributes['fileStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['fileStyles']['border'] ) : '',
	'radius'  => isset( $attributes['fileStyles']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['fileStyles']['radius'] ) : '',
	'color'   => array(
		'text'         => isset( $attributes['fileStyles']['color']['text'] ) ? esc_attr( $attributes['fileStyles']['color']['text'] ) : '',
		'text_hover'   => isset( $attributes['fileStyles']['color']['textHover'] ) ? esc_attr( $attributes['fileStyles']['color']['textHover'] ) : '',
		'bg'           => isset( $attributes['fileStyles']['color']['bg'] ) ? esc_attr( $attributes['fileStyles']['color']['bg'] ) : '',
		'bg_hover'     => isset( $attributes['fileStyles']['color']['bgHover'] ) ? esc_attr( $attributes['fileStyles']['color']['bgHover'] ) : '',
		'border_hover' => isset( $attributes['fileStyles']['color']['borderHover'] ) ? esc_attr( $attributes['fileStyles']['color']['borderHover'] ) : '',
	),
);

$btn_styles = array(
	'display'        => isset( $attributes['buttonStyles']['display'] ) ? esc_attr( sanitize_text_field( $attributes['buttonStyles']['display'] ) ) : '',
	'width'          => isset( $attributes['buttonStyles']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['width'] ) : '',
	'padding'        => isset( $attributes['buttonStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['buttonStyles']['padding'] ) : '',
	'margin'         => array(
		'top'    => isset( $attributes['buttonStyles']['margin']['top'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['margin']['top'] ) : '',
		'right'  => 'center' === $attributes['buttonStyles']['align'] ? 'auto' : '',
		'bottom' => isset( $attributes['buttonStyles']['margin']['bottom'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['margin']['bottom'] ) : '',
		'left'   => 'center' === $attributes['buttonStyles']['align'] || 'right' === $attributes['buttonStyles']['align'] ? 'auto' : '',
	),
	'border'         => isset( $attributes['buttonStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['buttonStyles']['border'] ) : '',
	'radius'         => isset( $attributes['buttonStyles']['radius'] ) ? cozy_render_TRBL( 'border-radius', $attributes['buttonStyles']['radius'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['buttonStyles']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['font']['size'] ) : '',
		'weight' => isset( $attributes['buttonStyles']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['buttonStyles']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['buttonStyles']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['buttonStyles']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['buttonStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['buttonStyles']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['buttonStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['buttonStyles']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['buttonStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['buttonStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['buttonStyles']['letterSpacing'] ) : '',
	'color'          => array(
		'text'         => isset( $attributes['buttonStyles']['color']['text'] ) ? esc_attr( $attributes['buttonStyles']['color']['text'] ) : '',
		'text_hover'   => isset( $attributes['buttonStyles']['color']['textHover'] ) ? esc_attr( $attributes['buttonStyles']['color']['textHover'] ) : '',
		'bg'           => isset( $attributes['buttonStyles']['color']['bg'] ) ? esc_attr( $attributes['buttonStyles']['color']['bg'] ) : '',
		'bg_hover'     => isset( $attributes['buttonStyles']['color']['bgHover'] ) ? esc_attr( $attributes['buttonStyles']['color']['bgHover'] ) : '',
		'border_hover' => isset( $attributes['buttonStyles']['color']['borderHover'] ) ? esc_attr( $attributes['buttonStyles']['color']['borderHover'] ) : '',
	),
);


$block_styles = "
#$block_id {
	{$styles['padding']}
	{$styles['margin']}
	{$styles['border']}
	{$styles['radius']}
	font-size: {$styles['font']['size']};
	font-weight: {$styles['font']['weight']};
	font-family: '{$styles['font']['family']}';
	color: {$styles['color']['text']};
	background-color: {$styles['color']['bg']};
}
#$block_id.has-box-shadow {
	box-shadow: {$styles['shadow']['horizontal']} {$styles['shadow']['vertical']} {$styles['shadow']['blur']} {$styles['shadow']['spread']} {$styles['shadow']['color']} {$styles['shadow']['position']};
}

#$block_id .wpcf7-form p:not(:last-child) {
	margin-bottom: {$styles['gap']};
}

#$block_id form > p > label {
	{$label_styles['padding']}
	font-size: {$label_styles['font']['size']};
	font-weight: {$label_styles['font']['weight']};
	font-family: '{$label_styles['font']['family']}';
	text-transform: {$label_styles['letter_case']};
	text-decoration: {$label_styles['decoration']};
	line-height: {$label_styles['line_height']};
	letter-spacing: {$label_styles['letter_spacing']};
	color: {$label_styles['color']['text']};
	background-color: {$label_styles['color']['bg']};
}

#$block_id form input::placeholder {
	font-size: {$placeholder_styles['font']['size']};
	font-weight: {$placeholder_styles['font']['weight']};
	font-family: {$placeholder_styles['font']['family']};
	text-transform: {$placeholder_styles['letter_case']};
	letter-spacing: {$placeholder_styles['letter_spacing']};
	color: {$placeholder_styles['color']['text']};
}

#$block_id form > p .wpcf7-text, #$block_id form > p .wpcf7-email, #$block_id form > p .wpcf7-textarea {
	{$text_styles['padding']}
	{$text_styles['border']}
	border-radius: {$text_styles['radius']};
	font-size: {$text_styles['font']['size']};
	font-weight: {$text_styles['font']['weight']};
	font-family: '{$text_styles['font']['family']}';
	text-transform: {$text_styles['letter_case']};
	text-decoration: {$text_styles['decoration']};
	line-height: {$text_styles['line_height']};
	letter-spacing: {$text_styles['letter_spacing']};
	color: {$text_styles['color']['text']};
	background-color: {$text_styles['color']['bg']};

	&:focus, &:focus-visible {
		{$text_styles['border_focus']}
		color: {$text_styles['color']['text_focus']};
		background-color: {$text_styles['color']['bg_focus']};
	}
}
#$block_id form > p .wpcf7-textarea {
	height: {$text_styles['textarea_height']};
}

#$block_id form > p .wpcf7-date {
	{$date_styles['padding']}
	{$date_styles['margin']}
	{$date_styles['border']}
	border-radius: {$date_styles['radius']};
	font-size: {$date_styles['font']['size']};
	font-weight: {$date_styles['font']['weight']};
	font-family: '{$date_styles['font']['family']}';
	text-transform: {$date_styles['letter_case']};
	text-decoration: {$date_styles['decoration']};
	line-height: {$date_styles['line_height']};
	letter-spacing: {$date_styles['letter_spacing']};
	color: {$date_styles['color']['text']};
	background-color: {$date_styles['color']['bg']};
}

#$block_id form > p .wpcf7-select {
	width: {$dropdown_styles['width']};
	{$dropdown_styles['padding']}
	{$dropdown_styles['border']}
	border-radius: {$dropdown_styles['radius']};
	font-size: {$dropdown_styles['font']['size']};
	font-weight: {$dropdown_styles['font']['weight']};
	font-family: '{$dropdown_styles['font']['family']}';
	text-transform: {$dropdown_styles['letter_case']};
	text-decoration: {$dropdown_styles['decoration']};
	line-height: {$dropdown_styles['line_height']};
	letter-spacing: {$dropdown_styles['letter_spacing']};
	color: {$dropdown_styles['color']['text']};
	background-color: {$dropdown_styles['color']['bg']};
}

#$block_id form > p .wpcf7-checkbox {
	{$chkbx_styles['padding']}
	font-size: {$chkbx_styles['font']['size']};
	font-weight: {$chkbx_styles['font']['weight']};
	font-family: '{$chkbx_styles['font']['family']}';
	text-transform: {$chkbx_styles['letter_case']};
	text-decoration: {$chkbx_styles['decoration']};
	line-height: {$chkbx_styles['line_height']};
	letter-spacing: {$chkbx_styles['letter_spacing']};
	color: {$chkbx_styles['color']['text']};

	& input[type='checkbox'] {
		width: {$chkbx_styles['size']};
		height: {$chkbx_styles['size']};
	}

	& .wpcf7-list-item:not(.first) {
		margin-left: {$chkbx_styles['item_gap']};
	}
}

#$block_id form > p .wpcf7-radio {
	{$radio_styles['padding']}
	font-size: {$radio_styles['font']['size']};
	font-weight: {$radio_styles['font']['weight']};
	font-family: '{$radio_styles['font']['family']}';
	text-transform: {$radio_styles['letter_case']};
	text-decoration: {$radio_styles['decoration']};
	line-height: {$radio_styles['line_height']};
	letter-spacing: {$radio_styles['letter_spacing']};
	color: {$radio_styles['color']['text']};

	& input[type='radio'] {
		width: {$radio_styles['size']};
		height: {$radio_styles['size']};
	}

	& .wpcf7-list-item:not(.first) {
		margin-left: {$radio_styles['item_gap']};
	}
}

#$block_id form > p .wpcf7-acceptance {
	{$acceptance_styles['padding']}
	font-size: {$acceptance_styles['font']['size']};
	font-weight: {$acceptance_styles['font']['weight']};
	font-family: '{$acceptance_styles['font']['family']}';
	text-transform: {$acceptance_styles['letter_case']};
	text-decoration: {$acceptance_styles['decoration']};
	line-height: {$acceptance_styles['line_height']};
	letter-spacing: {$acceptance_styles['letter_spacing']};
	color: {$acceptance_styles['color']['text']};

	& input[type='checkbox'] {
		width: {$acceptance_styles['size']};
		height: {$acceptance_styles['size']};
	}
}

#$block_id form > p .wpcf7-file {
	{$file_styles['padding']}
	{$file_styles['border']}
	border-radius: {$file_styles['radius']};
	color: {$file_styles['color']['text']};
	background-color: {$file_styles['color']['bg']};

	&:hover {
		color: {$file_styles['color']['text_hover']};
		background-color: {$file_styles['color']['bg_hover']};
		border-color: {$file_styles['color']['border_hover']};
	}
}

#$block_id form > p .wpcf7-submit {
	width: {$btn_styles['width']};
	display: {$btn_styles['display']};
	{$btn_styles['padding']}
	margin-top: {$btn_styles['margin']['top']};
	margin-right: {$btn_styles['margin']['right']};
	margin-bottom: {$btn_styles['margin']['bottom']};
	margin-left: {$btn_styles['margin']['left']};
	{$btn_styles['border']}
	{$btn_styles['radius']}
	font-size: {$btn_styles['font']['size']};
	font-weight: {$btn_styles['font']['weight']};
	font-family: '{$btn_styles['font']['family']}';
	text-transform: {$btn_styles['letter_case']};
	text-decoration: {$btn_styles['decoration']};
	line-height: {$btn_styles['line_height']};
	letter-spacing: {$btn_styles['letter_spacing']};
	color: {$btn_styles['color']['text']};
	background-color: {$btn_styles['color']['bg']};

	&:hover {
		color: {$btn_styles['color']['text_hover']};
		background-color: {$btn_styles['color']['bg_hover']};
		border-color: {$btn_styles['color']['border_hover']};
	}
}
";

$font_families = array();

if ( isset( $attributes['label']['font']['family'] ) && ! empty( $attributes['label']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['label']['font']['family'] );
}

if ( isset( $attributes['placeholder']['font']['family'] ) && ! empty( $attributes['placeholder']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['placeholder']['font']['family'] );
}

if ( isset( $attributes['textStyles']['font']['family'] ) && ! empty( $attributes['textStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['textStyles']['font']['family'] );
}

if ( isset( $attributes['dateStyles']['font']['family'] ) && ! empty( $attributes['dateStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['dateStyles']['font']['family'] );
}

if ( isset( $attributes['dropdownStyles']['font']['family'] ) && ! empty( $attributes['dropdownStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['dropdownStyles']['font']['family'] );
}

if ( isset( $attributes['checkboxStyles']['font']['family'] ) && ! empty( $attributes['checkboxStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['checkboxStyles']['font']['family'] );
}

if ( isset( $attributes['radioStyles']['font']['family'] ) && ! empty( $attributes['radioStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['radioStyles']['font']['family'] );
}

if ( isset( $attributes['acceptanceStyles']['font']['family'] ) && ! empty( $attributes['acceptanceStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['acceptanceStyles']['font']['family'] );
}

if ( isset( $attributes['buttonStyles']['font']['family'] ) && ! empty( $attributes['buttonStyles']['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['buttonStyles']['font']['family'] );
}

if ( isset( $attributes['font']['family'] ) && ! empty( $attributes['font']['family'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['font']['family'] );
}

// Remove duplicate font families.
$font_families = array_unique( $font_families );
$font_query    = '';
// Add other fonts.
foreach ( $font_families as $key => $family ) {
	if ( 0 === $key ) {
		$font_query .= 'family=' . str_replace( ' ', '+', esc_attr( $family ) ) . ':wght@100;200;300;400;500;600;700;800;900';
	} else {
		$font_query .= '&family=' . str_replace( ' ', '+', esc_attr( $family ) ) . ':wght@100;200;300;400;500;600;700;800;900';
	}
}
if ( ! empty( $font_query ) ) {
	// Generate the inline style for the Google Fonts link.
	$google_fonts_url = 'https://fonts.googleapis.com/css2?' . $font_query . '&display=swap';

	echo cozy_addons_google_fonts_link( $google_fonts_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper.
}

add_action(
	'wp_enqueue_scripts',
	function () use ( $block_styles ) {
		wp_add_inline_style( 'cozy-block--global-block-styles', cozy_addons_clean_empty_css( $block_styles ) );
	}
);

$wrapper_attributes = get_block_wrapper_attributes();

$form_shortcode = '';
if ( isset( $attributes['shortcode'] ) && ! empty( $attributes['shortcode'] ) && cozy_addons_is_valid_cf7_shortcode_format( $attributes['shortcode'] ) ) {
	$form_shortcode = sanitize_text_field( $attributes['shortcode'] );
} else {
	$form_hash      = isset( $attributes['shortcode'] ) ? esc_attr( sanitize_text_field( $attributes['shortcode'] ) ) : '';
	$form_title     = isset( $attributes['formTitle'] ) ? esc_attr( sanitize_text_field( $attributes['formTitle'] ) ) : '';
	$form_shortcode = "[contact-form-7 id='{$form_hash}' title='{$form_title}']";
}

$classes   = array();
$classes[] = 'cozy-block-cf7-styler';
$classes[] = $attributes['shadow']['enabled'] ? 'has-box-shadow' : '';
?>

<div class="cozy-block-wrapper">
	<div <?php echo $wrapper_attributes; ?>>
		<div id="<?php echo esc_attr( $block_id ); ?>" class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ); ?>">
			<div>
				<?php
				// Neutralise shortcode brackets in the rendered form so a later do_shortcode() pass
				// (e.g. on the_content) cannot execute visitor-supplied text echoed back by CF7.
				echo str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), do_shortcode( $form_shortcode ) );
				?>
			</div>
		</div>
	</div>
</div>