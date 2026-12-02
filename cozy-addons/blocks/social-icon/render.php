<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Floating mode is Pro. On free sites (or when a licence ends) the block falls back to its inline icons.
if ( isset( $attributes['displayMode'] ) && 'floating' === $attributes['displayMode'] && cozy_addons_premium_access() ) {
	$floating = cozy_addons_social_icon_render_floating( $attributes, $block->parsed_block['innerBlocks'] ?? array() );

	if ( '' === $floating['html'] ) {
		return;
	}

	// Enqueued here, not with viewScript, so inline icons load no script.
	wp_enqueue_script( 'cozy-block--social-icon--frontend-script' );

	$output       = $floating['html'];
	$block_styles = $floating['css'];
} else {
	$content = cozy_addons_social_icon_list( $content );

	if ( '' === $content ) {
		return;
	}

	$client_id = ! empty( $attributes['blockClientId'] ) ? str_replace( array( ';', '=', '(', ')', ' ' ), '', wp_strip_all_tags( sanitize_key( $attributes['blockClientId'] ) ) ) : '';
	$block_id  = 'cozyBlock_' . str_replace( '-', '_', $client_id );

	$box_styles = isset( $attributes['boxStyles'] ) && is_array( $attributes['boxStyles'] ) ? $attributes['boxStyles'] : array();

	$styles = array(
		'gap'     => cozy_addons_social_icon_length( $attributes, 'gap', '10px' ),
		'padding' => array(
			'desktop' => cozy_addons_social_icon_padding( $box_styles, 'desktop', '10px' ),
			'tablet'  => cozy_addons_social_icon_padding( $box_styles, 'tablet' ),
			'mobile'  => cozy_addons_social_icon_padding( $box_styles, 'mobile' ),
		),
		'border'  => array(
			'width' => cozy_addons_social_icon_length( $box_styles, 'borderWidth', '1px' ),
			'style' => isset( $box_styles['borderType'] ) && in_array( $box_styles['borderType'], array( 'solid', 'double', 'dotted', 'dashed', 'groove' ), true ) ? $box_styles['borderType'] : 'none',
		),
		'radius'  => cozy_addons_social_icon_length( $box_styles, 'borderRadius', '50px', true ),
	);

	$icon_styles = array(
		'size'    => cozy_addons_social_icon_length( $attributes, 'iconSize', '20px' ),
		'opacity' => cozy_addons_social_icon_number( $attributes, 'iconOpacity', 1 ),
	);

	$color = array(
		'icon'         => cozy_addons_social_icon_color( $attributes, 'iconColor', '' ),
		'icon_hover'   => cozy_addons_social_icon_color( $attributes, 'iconColorHover', '' ),
		'bg'           => cozy_addons_social_icon_color( $box_styles, 'bgColor', '' ),
		'bg_hover'     => cozy_addons_social_icon_color( $box_styles, 'bgColorHover', '' ),
		'border'       => cozy_addons_social_icon_color( $box_styles, 'borderColor', '' ),
		'border_hover' => cozy_addons_social_icon_color( $box_styles, 'borderColorHover', '' ),
	);

	// Keep in sync with renderBlockStyles() in edit/styles.js. The default colors differ for every icon, so they
	// are inline styles: see cozy_addons_social_icon_styles().
	// No "<" in the media queries: in a classic theme this CSS is part of the content, where WordPress takes it for a
	// tag and stops formatting the text after it.
	$block_styles = "
#$block_id {
	gap: {$styles['gap']};
}
#$block_id .cozy-block-social-icon-picker svg {
	width: {$icon_styles['size']} !important;
	height: {$icon_styles['size']} !important;
	opacity: {$icon_styles['opacity']};
}

#$block_id.stacked .cozy-block-social-icon-picker {
	{$styles['padding']['desktop']}
	border: {$styles['border']['width']} {$styles['border']['style']};
	border-color: {$color['border']};
	border-radius: {$styles['radius']};
}
#$block_id.stacked .cozy-block-social-icon__link:is(a, .is-preview):is(:hover, :focus-visible) .cozy-block-social-icon-picker {
	border-color: {$color['border_hover']};
}
@media only screen and (max-width: 1024px) {
	#$block_id.stacked .cozy-block-social-icon-picker {
		{$styles['padding']['tablet']}
	}
}
@media only screen and (max-width: 767px) {
	#$block_id.stacked .cozy-block-social-icon-picker {
		{$styles['padding']['mobile']}
	}
}

#$block_id.stacked.icon-color-custom .cozy-block-social-icon-picker {
	background: {$color['bg']};
}
#$block_id.stacked.icon-color-custom .cozy-block-social-icon__link:is(a, .is-preview):is(:hover, :focus-visible) .cozy-block-social-icon-picker {
	background: {$color['bg_hover']};
}

#$block_id.fill.icon-color-custom .cozy-block-social-icon-picker svg {
	fill: {$color['icon']};
}
#$block_id.fill.icon-color-custom .cozy-block-social-icon__link:is(a, .is-preview):is(:hover, :focus-visible) svg {
	fill: {$color['icon_hover']};
}
#$block_id.outline.icon-color-custom .cozy-block-social-icon-picker svg {
	stroke: {$color['icon']};
}
#$block_id.outline.icon-color-custom .cozy-block-social-icon__link:is(a, .is-preview):is(:hover, :focus-visible) svg {
	stroke: {$color['icon_hover']};
}
";

	$output = '<div class="cozy-block-wrapper">' . $content . '</div>';
}

$block_styles = cozy_addons_clean_empty_css( $block_styles );

if ( did_action( 'wp_enqueue_scripts' ) ) {
	// Classic themes render the content after the head, when inline styles can no longer be added to it.
	echo '<style>' . $block_styles . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is sanitized above, or in cozy_addons_social_icon_settings().
} else {
	add_action(
		'wp_enqueue_scripts',
		function () use ( $block_styles ) {
			wp_add_inline_style( 'cozy-block--global-block-styles', $block_styles );
		}
	);
}

echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block content, or escaped in cozy_addons_social_icon_render_floating().
