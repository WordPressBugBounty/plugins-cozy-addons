<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$client_id = ! empty( $attributes['clientId'] ) ? str_replace( array( ';', '=', '(', ')', ' ' ), '', wp_strip_all_tags( sanitize_key( $attributes['clientId'] ) ) ) : '';
$block_id  = 'cozyBlock_' . str_replace( '-', '_', $client_id );

$attributes['isUserLoggedIn'] = is_user_logged_in();
$attributes['cartNonce']      = wp_create_nonce( 'cozy_block_wishlist_add_to_cart' );
$attributes['wishlistNonce']  = wp_create_nonce( 'cozy_block_wishlist_update_user_wishlist' );
$attributes['ajaxUrl']        = admin_url( 'admin-ajax.php' );
$attributes['userID']         = get_current_user_id();
$attributes['sidebarNonce']   = wp_create_nonce( 'cozy_block_wishlist_render_data_sidebar' );
$attributes['quickViewNonce'] = wp_create_nonce( 'cozy_block_quick_view_render_data_lightbox' );

wp_localize_script( 'cozy-block--featured-product-tabs--frontend-script', $block_id, $attributes );
wp_add_inline_script( 'cozy-block--featured-product-tabs--frontend-script', 'document.addEventListener("DOMContentLoaded", function(event) { window.cozyBlockFeaturedProductTabs( ' . wp_json_encode( $client_id ) . ' ) }) ' );

$toast_card = array(
	'font'     => array(
		'size'   => isset( $attributes['toast']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['toast']['font']['size'] ) : '',
		'family' => isset( $attributes['toast']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['toast']['font']['family'] ) ) : '',
		'weight' => isset( $attributes['toast']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['toast']['font']['size'] ) ) : '',
	),
	'color'    => array(
		'text' => isset( $attributes['toast']['color']['text'] ) ? esc_attr( $attributes['toast']['color']['text'] ) : '',
		'bg'   => isset( $attributes['toast']['color']['bg'] ) ? esc_attr( $attributes['toast']['color']['bg'] ) : '',
	),
	'padding'  => isset( $attributes['toast']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['toast']['padding'] ) : '',
	'border'   => isset( $attributes['toast']['border'] ) ? cozy_render_TRBL( 'border', $attributes['toast']['border'] ) : '',
	'radius'   => isset( $attributes['toast']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['toast']['radius'] ) : '',
	'position' => array(
		'vertical'   => isset( $attributes['toast']['position']['vertical'] ) ? esc_attr( $attributes['toast']['position']['vertical'] ) : '',
		'horizontal' => isset( $attributes['toast']['position']['horizontal'] ) ? esc_attr( $attributes['toast']['position']['horizontal'] ) : '',
	),
);

$heading_color = array(
	'text' => isset( $attributes['tabHeading']['color'] ) ? esc_attr( $attributes['tabHeading']['color'] ) : '',
);
$tab_heading   = array(
	'font'           => array(
		'size'   => isset( $attributes['tabHeading']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['tabHeading']['fontSize'] ) : '',
		'weight' => isset( $attributes['tabHeading']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['tabHeading']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['tabHeading']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['tabHeading']['fontFamily'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['tabHeading']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['tabHeading']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['tabHeading']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['tabHeading']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['tabHeading']['lineHeight'] ) ? esc_attr( $attributes['tabHeading']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['tabHeading']['letterSpacing'] ) ? esc_attr( $attributes['tabHeading']['letterSpacing'] ) : '',
);

$separator_padding = isset( $attributes['separatorStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['separatorStyles']['padding'] ) : '';
$separator_border  = isset( $attributes['separatorStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['separatorStyles']['border'] ) : '';
$separator_radius  = isset( $attributes['separatorStyles']['radius'] ) ? cozy_render_TRBL( 'border-radius', $attributes['separatorStyles']['radius'] ) : '';
$separator_styles  = array(
	'margin'   => array(
		'top'    => isset( $attributes['tabStyles']['marginTop'] ) ? esc_attr( $attributes['tabStyles']['marginTop'] ) : '',
		'bottom' => isset( $attributes['tabStyles']['marginBottom'] ) ? esc_attr( $attributes['tabStyles']['marginBottom'] ) : '',
	),
	'bg_color' => isset( $attributes['separatorStyles']['bgColor'] ) ? $attributes['separatorStyles']['bgColor'] : '',
);

$tab_padding        = isset( $attributes['tabStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['tabStyles']['padding'] ) : '';
$tab_border_radius  = isset( $attributes['tabStyles']['radius'] ) ? cozy_render_TRBL( 'border-radius', $attributes['tabStyles']['radius'] ) : '';
$default_tab_border = isset( $attributes['tabStyles']['default']['border'] ) ? cozy_render_TRBL( 'border', $attributes['tabStyles']['default']['border'] ) : '';
$active_tab_border  = isset( $attributes['tabStyles']['active']['border'] ) ? cozy_render_TRBL( 'border', $attributes['tabStyles']['active']['border'] ) : '';
$tab_styles         = array(
	'gap'              => isset( $attributes['tabGap'] ) ? esc_attr( $attributes['tabGap'] ) : '',
	'font'             => array(
		'size'   => isset( $attributes['tabStyles']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['tabStyles']['fontSize'] ) : '',
		'weight' => isset( $attributes['tabStyles']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['tabStyles']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['tabStyles']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['tabStyles']['fontFamily'] ) ) : '',
	),
	'letter_case'      => isset( $attributes['tabStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['tabStyles']['letterCase'] ) ) : '',
	'decoration'       => isset( $attributes['tabStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['tabStyles']['decoration'] ) ) : '',
	'line_height'      => isset( $attributes['tabStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['tabStyles']['lineHeight'] ) : '',
	'letter_spacing'   => isset( $attributes['tabStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['tabStyles']['letterSpacing'] ) : '',
	'default_color'    => isset( $attributes['tabStyles']['default']['color'] ) ? esc_attr( $attributes['tabStyles']['default']['color'] ) : '',
	'default_bg_color' => isset( $attributes['tabStyles']['default']['bgColor'] ) ? esc_attr( $attributes['tabStyles']['default']['bgColor'] ) : '',
	'active_color'     => isset( $attributes['tabStyles']['active']['color'] ) ? esc_attr( $attributes['tabStyles']['active']['color'] ) : '',
	'active_bg_color'  => isset( $attributes['tabStyles']['active']['bgColor'] ) ? esc_attr( $attributes['tabStyles']['active']['bgColor'] ) : '',
);

$active_tab_overlay = isset( $attributes['separatorStyles']['border']['bottom']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['separatorStyles']['border']['bottom']['width'] ) : '';

$icon_box_padding = isset( $attributes['iconBox']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['iconBox']['padding'] ) : '';
$icon_box_border  = isset( $attributes['iconBox']['border'] ) ? cozy_render_TRBL( 'border', $attributes['iconBox']['border'] ) : '';
$icon_box_styles  = array(
	'radius'              => isset( $attributes['iconBox']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['iconBox']['radius'] ) : '',
	'bg_color'            => isset( $attributes['iconBox']['bgColor'] ) ? $attributes['iconBox']['bgColor'] : '',
	'bg_color_active'     => isset( $attributes['iconBox']['bgColorActive'] ) ? $attributes['iconBox']['bgColorActive'] : '',
	'border_color_active' => isset( $attributes['iconBox']['borderColorActive'] ) ? $attributes['iconBox']['borderColorActive'] : '',
);
$icon_opacity     = number_format( ( floatval( $attributes['icon']['opacity'] ) / 100 ), 2 );
$icon_styles      = array(
	'size'           => isset( $attributes['icon']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['icon']['size'] ) : '',
	'stroke_width'   => 'outline' === $attributes['icon']['layout'] ? cozy_addons_sanitize_dimension( $attributes['icon']['strokeWidth'] ) : '',
	'stroke_opacity' => 'outline' === $attributes['icon']['layout'] ? number_format( floatval( $attributes['icon']['opacity'] / 100 ), 2 ) : '',
);

$styles = array(
	'column'   => isset( $attributes['gridOptions']['columnCount'] ) ? cozy_addons_sanitize_dimension( $attributes['gridOptions']['columnCount'] ) : '',
	'gap'      => isset( $attributes['gridOptions']['gap'] ) ? cozy_addons_sanitize_dimension( $attributes['gridOptions']['gap'] ) : '',
	'list_gap' => isset( $attributes['listOptions']['gap'] ) ? cozy_addons_sanitize_dimension( $attributes['listOptions']['gap'] ) : '',
	'height'   => isset( $attributes['sliderOptions']['height'] ) ? cozy_addons_sanitize_dimension( $attributes['sliderOptions']['height'] ) : '',
);

$item_padding    = cozy_render_TRBL( 'padding', $attributes['itemStyles']['padding'] );
$item_border     = isset( $attributes['itemStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['itemStyles']['border'] ) : '';
$item_text_align = isset( $attributes['itemStyles']['textAlignment'] ) ? $attributes['itemStyles']['textAlignment'] : 'left';
$item_styles     = array(
	'radius' => isset( $attributes['itemStyles']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['itemStyles']['radius'] ) : '',
	'shadow' => array(
		'horizontal' => isset( $attributes['itemStyles']['shadow']['horizontal'] ) ? esc_attr( $attributes['itemStyles']['shadow']['horizontal'] ) : '',
		'vertical'   => isset( $attributes['itemStyles']['shadow']['vertical'] ) ? esc_attr( $attributes['itemStyles']['shadow']['vertical'] ) : '',
		'blur'       => isset( $attributes['itemStyles']['shadow']['blur'] ) ? esc_attr( $attributes['itemStyles']['shadow']['blur'] ) : '',
		'spread'     => isset( $attributes['itemStyles']['shadow']['spread'] ) ? esc_attr( $attributes['itemStyles']['shadow']['spread'] ) : '',
		'position'   => isset( $attributes['itemStyles']['shadow']['position'] ) ? esc_attr( sanitize_text_field( $attributes['itemStyles']['shadow']['position'] ) ) : '',
	),
);
$item_color      = array(
	'shadow'       => isset( $attributes['itemStyles']['shadow']['color'] ) ? $attributes['itemStyles']['shadow']['color'] : '',
	'bg'           => isset( $attributes['itemStyles']['bgColor'] ) ? $attributes['itemStyles']['bgColor'] : '',
	'bg_hover'     => isset( $attributes['itemStyles']['bgColorHover'] ) ? $attributes['itemStyles']['bgColorHover'] : '',
	'border_hover' => isset( $attributes['itemStyles']['borderColorHover'] ) ? $attributes['itemStyles']['borderColorHover'] : '',
);

$img_radius    = cozy_render_TRBL( 'border-radius', $attributes['imageStyles']['radius'] );
$product_image = array(
	'margin'   => isset( $attributes['imageStyles']['margin'] ) ? cozy_render_TRBL( 'margin', $attributes['imageStyles']['margin'] ) : '',
	'width'    => isset( $attributes['imageStyles']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['imageStyles']['width'] ) : '',
	'height'   => isset( $attributes['imageStyles']['height'] ) ? cozy_addons_sanitize_dimension( $attributes['imageStyles']['height'] ) : '',
	'fit'      => isset( $attributes['imageStyles']['objectFit'] ) ? esc_attr( sanitize_text_field( $attributes['imageStyles']['objectFit'] ) ) : '',
	'position' => isset( $attributes['imageStyles']['objectPosition'] ) ? esc_attr( sanitize_text_field( $attributes['imageStyles']['objectPosition'] ) ) : '',
	'color'    => array(
		'overlay' => isset( $attributes['imageStyles']['overlay'] ) ? esc_attr( $attributes['imageStyles']['overlay'] ) : '',
	),
);

$sale_badge_padding = cozy_render_TRBL( 'padding', $attributes['saleBadge']['padding'] );
$sale_badge_border  = isset( $attributes['saleBadge']['border'] ) ? cozy_render_TRBL( 'border', $attributes['saleBadge']['border'] ) : '';
$sale_badge_color   = array(
	'text' => isset( $attributes['saleBadge']['color'] ) ? $attributes['saleBadge']['color'] : '',
	'bg'   => isset( $attributes['saleBadge']['bgColor'] ) ? $attributes['saleBadge']['bgColor'] : '',
);
$sale_badge_styles  = array(
	'top'            => isset( $attributes['saleBadge']['top'] ) ? esc_attr( $attributes['saleBadge']['top'] ) : '',
	'left'           => isset( $attributes['saleBadge']['left'] ) ? esc_attr( $attributes['saleBadge']['left'] ) : '',
	'right'          => isset( $attributes['saleBadge']['right'] ) ? esc_attr( $attributes['saleBadge']['right'] ) : '',
	'rotate'         => isset( $attributes['saleBadge']['rotate'] ) ? esc_attr( $attributes['saleBadge']['rotate'] ) : '',
	'radius'         => isset( $attributes['saleBadge']['radius'] ) ? esc_attr( $attributes['saleBadge']['radius'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['saleBadge']['fontSize'] ) ? esc_attr( $attributes['saleBadge']['fontSize'] ) : '',
		'weight' => isset( $attributes['saleBadge']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['saleBadge']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['saleBadge']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['saleBadge']['fontFamily'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['saleBadge']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['saleBadge']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['saleBadge']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['saleBadge']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['saleBadge']['lineHeight'] ) ? esc_attr( $attributes['saleBadge']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['saleBadge']['letterSpacing'] ) ? esc_attr( $attributes['saleBadge']['letterSpacing'] ) : '',
);

$util_icon = array(
	'size'       => isset( $attributes['utilIcon']['size'] ) ? esc_attr( $attributes['utilIcon']['size'] ) : '',
	'gap'        => isset( $attributes['utilIcon']['gap'] ) ? esc_attr( $attributes['utilIcon']['gap'] ) : '',
	'margin'     => array(
		'top'    => 'top' === $attributes['utilIcon']['align']['vertical'] ? esc_attr( $attributes['utilIcon']['margin']['top'] ) . 'px' : '',
		'right'  => 'right' === $attributes['utilIcon']['align']['horizontal'] ? esc_attr( $attributes['utilIcon']['margin']['right'] ) : '',
		'bottom' => 'bottom' === $attributes['utilIcon']['align']['vertical'] ? esc_attr( $attributes['utilIcon']['margin']['top'] ) . 'px' : '',
		'left'   => 'left' === $attributes['utilIcon']['align']['horizontal'] ? esc_attr( $attributes['utilIcon']['margin']['left'] ) : '',
	),
	'box_width'  => isset( $attributes['utilIcon']['box']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['utilIcon']['box']['width'] ) : '',
	'box_height' => isset( $attributes['utilIcon']['box']['height'] ) ? cozy_addons_sanitize_dimension( $attributes['utilIcon']['box']['height'] ) : '',
	'border'     => isset( $attributes['utilIcon']['box']['border'] ) ? cozy_render_TRBL( 'border', $attributes['utilIcon']['box']['border'] ) : '',
	'radius'     => isset( $attributes['utilIcon']['box']['radius'] ) ? esc_attr( $attributes['utilIcon']['box']['radius'] ) : '',
	'color'      => array(
		'text'          => isset( $attributes['utilIcon']['color']['text'] ) ? esc_attr( $attributes['utilIcon']['color']['text'] ) : '',
		'text_hover'    => isset( $attributes['utilIcon']['color']['textHover'] ) ? esc_attr( $attributes['utilIcon']['color']['textHover'] ) : '',
		'text_active'   => isset( $attributes['utilIcon']['color']['textActive'] ) ? esc_attr( $attributes['utilIcon']['color']['textActive'] ) : '',
		'bg'            => isset( $attributes['utilIcon']['color']['bg'] ) ? esc_attr( $attributes['utilIcon']['color']['bg'] ) : '',
		'bg_hover'      => isset( $attributes['utilIcon']['color']['bgHover'] ) ? esc_attr( $attributes['utilIcon']['color']['bgHover'] ) : '',
		'bg_active'     => isset( $attributes['utilIcon']['color']['bgActive'] ) ? esc_attr( $attributes['utilIcon']['color']['bgActive'] ) : '',
		'border_hover'  => isset( $attributes['utilIcon']['color']['borderHover'] ) ? esc_attr( $attributes['utilIcon']['color']['borderHover'] ) : '',
		'border_active' => isset( $attributes['utilIcon']['color']['borderActive'] ) ? esc_attr( $attributes['utilIcon']['color']['borderActive'] ) : '',
	),
);

$cat_padding = isset( $attributes['categoryStyles']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['categoryStyles']['padding'] ) : '';
$cat_border  = isset( $attributes['categoryStyles']['border'] ) ? cozy_render_TRBL( 'border', $attributes['categoryStyles']['border'] ) : '';
$cat_styles  = array(
	'gap'                => isset( $attributes['categoryStyles']['gap'] ) ? esc_attr( $attributes['categoryStyles']['gap'] ) : '',
	'margin'             => array(
		'top'    => isset( $attributes['categoryStyles']['marginTop'] ) ? esc_attr( $attributes['categoryStyles']['marginTop'] ) : '',
		'bottom' => isset( $attributes['categoryStyles']['marginBottom'] ) ? esc_attr( $attributes['categoryStyles']['marginBottom'] ) : '',
	),
	'radius'             => isset( $attributes['categoryStyles']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['categoryStyles']['radius'] ) : '',
	'font'               => array(
		'size'   => isset( $attributes['categoryStyles']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['categoryStyles']['fontSize'] ) : '',
		'weight' => isset( $attributes['categoryStyles']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['categoryStyles']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['categoryStyles']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['categoryStyles']['fontFamily'] ) ) : '',
	),
	'letter_case'        => isset( $attributes['categoryStyles']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['categoryStyles']['letterCase'] ) ) : '',
	'decoration'         => isset( $attributes['categoryStyles']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['categoryStyles']['decoration'] ) ) : '',
	'line_height'        => isset( $attributes['categoryStyles']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['categoryStyles']['lineHeight'] ) : '',
	'letter_spacing'     => isset( $attributes['categoryStyles']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['categoryStyles']['letterSpacing'] ) : '',
	'color'              => isset( $attributes['categoryStyles']['color'] ) ? esc_attr( $attributes['categoryStyles']['color'] ) : '',
	'color_hover'        => isset( $attributes['categoryStyles']['colorHover'] ) ? esc_attr( $attributes['categoryStyles']['colorHover'] ) : '',
	'bg_color'           => isset( $attributes['categoryStyles']['bgColor'] ) ? esc_attr( $attributes['categoryStyles']['bgColor'] ) : '',
	'bg_color_hover'     => isset( $attributes['categoryStyles']['bgColorHover'] ) ? esc_attr( $attributes['categoryStyles']['bgColorHover'] ) : '',
	'border_color_hover' => isset( $attributes['categoryStyles']['borderColorHover'] ) ? esc_attr( $attributes['categoryStyles']['borderColorHover'] ) : '',
);

$title_color  = array(
	'text'       => isset( $attributes['title']['color'] ) ? esc_attr( $attributes['title']['color'] ) : '',
	'text_hover' => isset( $attributes['title']['colorHover'] ) ? esc_attr( $attributes['title']['colorHover'] ) : '',
);
$title_styles = array(
	'margin'         => array(
		'top'    => isset( $attributes['title']['marginTop'] ) ? esc_attr( $attributes['title']['marginTop'] ) : '',
		'bottom' => isset( $attributes['title']['marginBottom'] ) ? esc_attr( $attributes['title']['marginBottom'] ) : '',
	),
	'font'           => array(
		'size'   => isset( $attributes['title']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['title']['fontSize'] ) : '',
		'weight' => isset( $attributes['title']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['title']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['title']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['title']['fontFamily'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['title']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['title']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['title']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['title']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['title']['lineHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['title']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['title']['letterSpacing'] ) ? cozy_addons_sanitize_dimension( $attributes['title']['letterSpacing'] ) : '',
);

$price_color  = array(
	'text' => isset( $attributes['price']['color'] ) ? esc_attr( $attributes['price']['color'] ) : '',
);
$price_styles = array(
	'margin'         => array(
		'top'    => isset( $attributes['price']['marginTop'] ) ? cozy_addons_sanitize_dimension( $attributes['price']['marginTop'] ) : '',
		'bottom' => isset( $attributes['price']['marginBottom'] ) ? cozy_addons_sanitize_dimension( $attributes['price']['marginBottom'] ) : '',
	),
	'font'           => array(
		'size'   => isset( $attributes['price']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['price']['fontSize'] ) : '',
		'weight' => isset( $attributes['price']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['price']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['price']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['price']['fontFamily'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['price']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['price']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['price']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['price']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['price']['lineHeight'] ) ? esc_attr( $attributes['price']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['price']['letterSpacing'] ) ? esc_attr( $attributes['price']['letterSpacing'] ) : '',
);

$rating_color  = array(
	'text' => isset( $attributes['rating']['color'] ) ? esc_attr( $attributes['rating']['color'] ) : '',
);
$rating_styles = array(
	'margin'         => array(
		'top'    => isset( $attributes['rating']['marginTop'] ) ? esc_attr( $attributes['rating']['marginTop'] ) : '',
		'bottom' => isset( $attributes['rating']['marginBottom'] ) ? esc_attr( $attributes['rating']['marginBottom'] ) : '',
	),
	'font'           => array(
		'size'   => isset( $attributes['rating']['fontSize'] ) ? cozy_addons_sanitize_dimension( $attributes['rating']['fontSize'] ) : '',
		'weight' => isset( $attributes['rating']['fontWeight'] ) ? esc_attr( sanitize_text_field( $attributes['rating']['fontWeight'] ) ) : '',
		'family' => isset( $attributes['rating']['fontFamily'] ) ? esc_attr( sanitize_text_field( $attributes['rating']['fontFamily'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['rating']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['rating']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['rating']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['rating']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['rating']['lineHeight'] ) ? esc_attr( $attributes['rating']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['rating']['letterSpacing'] ) ? esc_attr( $attributes['rating']['letterSpacing'] ) : '',
);

$cart_button = array(
	'width'          => isset( $attributes['cartButton']['width'] ) ? cozy_addons_sanitize_dimension( $attributes['cartButton']['width'] ) : '',
	'margin'         => isset( $attributes['cartButton']['margin'] ) ? cozy_render_TRBL( 'margin', $attributes['cartButton']['margin'] ) : '',
	'padding'        => isset( $attributes['cartButton']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['cartButton']['padding'] ) : '',
	'border'         => isset( $attributes['cartButton']['border'] ) ? cozy_render_TRBL( 'border', $attributes['cartButton']['border'] ) : '',
	'radius'         => isset( $attributes['cartButton']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['cartButton']['radius'] ) : '',
	'font'           => array(
		'size'   => isset( $attributes['cartButton']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['cartButton']['font']['size'] ) : '',
		'weight' => isset( $attributes['cartButton']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['cartButton']['font']['weight'] ) ) : '',
		'family' => isset( $attributes['cartButton']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['cartButton']['font']['family'] ) ) : '',
	),
	'letter_case'    => isset( $attributes['cartButton']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['cartButton']['letterCase'] ) ) : '',
	'decoration'     => isset( $attributes['cartButton']['decoration'] ) ? esc_attr( sanitize_text_field( $attributes['cartButton']['decoration'] ) ) : '',
	'line_height'    => isset( $attributes['cartButton']['lineHeight'] ) ? esc_attr( $attributes['cartButton']['lineHeight'] ) : '',
	'letter_spacing' => isset( $attributes['cartButton']['letterSpacing'] ) ? esc_attr( $attributes['cartButton']['letterSpacing'] ) : '',
	'color'          => array(
		'text'         => isset( $attributes['cartButton']['color']['text'] ) ? esc_attr( $attributes['cartButton']['color']['text'] ) : '',
		'text_hover'   => isset( $attributes['cartButton']['color']['textHover'] ) ? esc_attr( $attributes['cartButton']['color']['textHover'] ) : '',
		'bg'           => isset( $attributes['cartButton']['color']['bg'] ) ? esc_attr( $attributes['cartButton']['color']['bg'] ) : '',
		'bg_hover'     => isset( $attributes['cartButton']['color']['bgHover'] ) ? esc_attr( $attributes['cartButton']['color']['bgHover'] ) : '',
		'border_hover' => isset( $attributes['cartButton']['color']['borderHover'] ) ? esc_attr( $attributes['cartButton']['color']['borderHover'] ) : '',
	),
);

$quick_view_modal = array(
	'title'       => array(
		'font'         => array(
			'size'   => isset( $attributes['quickViewModal']['productTitle']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['productTitle']['font']['size'] ) : '',
			'family' => isset( $attributes['quickViewModal']['productTitle']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productTitle']['font']['family'] ) ) : '',
			'weight' => isset( $attributes['quickViewModal']['productTitle']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productTitle']['font']['weight'] ) ) : '',
		),
		'lettercase'   => isset( $attributes['quickViewModal']['productTitle']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productTitle']['letterCase'] ) ) : '',
		'color'        => array(
			'text'       => isset( $attributes['quickViewModal']['productTitle']['color']['text'] ) ? esc_attr( $attributes['quickViewModal']['productTitle']['color']['text'] ) : '',
			'text_hover' => isset( $attributes['quickViewModal']['productTitle']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['productTitle']['color']['textHover'] ) : '',
		),
		'marginTop'    => isset( $attributes['quickViewModal']['productTitle']['marginTop'] ) ? esc_attr( $attributes['quickViewModal']['productTitle']['marginTop'] ) : '',
		'marginBottom' => isset( $attributes['quickViewModal']['productTitle']['marginBottom'] ) ? esc_attr( $attributes['quickViewModal']['productTitle']['marginBottom'] ) : '',
	),
	'categories'  => array(
		'padding'    => array( $attributes['quickViewModal']['productCategories']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['quickViewModal']['productCategories']['padding'] ) : '',
		'font'       => array(
			'size'   => isset( $attributes['quickViewModal']['productCategories']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['productCategories']['font']['size'] ) : '',
			'family' => isset( $attributes['quickViewModal']['productCategories']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productCategories']['font']['family'] ) ) : '',
			'weight' => isset( $attributes['quickViewModal']['productCategories']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productCategories']['font']['weight'] ) ) : '',
		),
		'lettercase' => isset( $attributes['quickViewModal']['productCategories']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productCategories']['letterCase'] ) ) : '',
		'color'      => array(
			'text'             => isset( $attributes['quickViewModal']['productCategories']['color']['text'] ) ? esc_attr( $attributes['quickViewModal']['productCategories']['color']['text'] ) : '',
			'text_hover'       => isset( $attributes['quickViewModal']['productCategories']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['productCategories']['color']['textHover'] ) : '',
			'background'       => isset( $attributes['quickViewModal']['productCategories']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['productCategories']['color']['bg'] ) : '',
			'background_hover' => isset( $attributes['quickViewModal']['productCategories']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['productCategories']['color']['bgHover'] ) : '',
		),
	),
	'content'     => array(
		'font'         => array(
			'size'   => isset( $attributes['quickViewModal']['productContent']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['productContent']['font']['size'] ) : '',
			'family' => isset( $attributes['quickViewModal']['productContent']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productContent']['font']['family'] ) ) : '',
			'weight' => isset( $attributes['quickViewModal']['productContent']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productContent']['font']['weight'] ) ) : '',
		),
		'lettercase'   => isset( $attributes['quickViewModal']['productContent']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['productContent']['letterCase'] ) ) : '',
		'color'        => array(
			'text' => isset( $attributes['quickViewModal']['productContent']['color']['text'] ) ? esc_attr( $attributes['quickViewModal']['productContent']['color']['text'] ) : '',
		),
		'marginTop'    => isset( $attributes['quickViewModal']['productContent']['marginTop'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['productContent']['marginTop'] ) : '',
		'marginBottom' => isset( $attributes['quickViewModal']['productContent']['marginBottom'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['productContent']['marginBottom'] ) : '',
	),
	'price'       => array(
		'font'       => array(
			'size'   => isset( $attributes['quickViewModal']['productPrice']['font']['size'] ) ? $attributes['quickViewModal']['productPrice']['font']['size'] : '',
			'family' => isset( $attributes['quickViewModal']['productPrice']['font']['family'] ) ? $attributes['quickViewModal']['productPrice']['font']['family'] : '',
			'weight' => isset( $attributes['quickViewModal']['productPrice']['font']['weight'] ) ? $attributes['quickViewModal']['productPrice']['font']['weight'] : '',
		),
		'lettercase' => isset( $attributes['quickViewModal']['productPrice']['letterCase'] ) ? $attributes['quickViewModal']['productPrice']['letterCase'] : '',
		'color'      => array(
			'text' => isset( $attributes['quickViewModal']['productPrice']['color']['text'] ) ? $attributes['quickViewModal']['productPrice']['color']['text'] : '',
		),
	),
	'cart_button' => array(
		'padding'    => isset( $attributes['quickViewModal']['cartButton']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['quickViewModal']['cartButton']['padding'] ) : '',
		'font'       => array(
			'size'   => isset( $attributes['quickViewModal']['cartButton']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['cartButton']['font']['size'] ) : '',
			'family' => isset( $attributes['quickViewModal']['cartButton']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['cartButton']['font']['family'] ) ) : '',
			'weight' => isset( $attributes['quickViewModal']['cartButton']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['cartButton']['font']['weight'] ) ) : '',
		),
		'lettercase' => isset( $attributes['quickViewModal']['cartButton']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['cartButton']['letterCase'] ) ) : '',
		'border'     => isset( $attributes['quickViewModal']['cartButton']['border'] ) ? cozy_render_TRBL( 'border', $attributes['quickViewModal']['cartButton']['border'] ) : '',
		'radius'     => isset( $attributes['quickViewModal']['cartButton']['radius'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['cartButton']['radius'] ) : '',
		'color'      => array(
			'text'       => isset( $attributes['quickViewModal']['cartButton']['color']['text'] ) ? esc_attr( $attributes['quickViewModal']['cartButton']['color']['text'] ) : '',
			'text_hover' => isset( $attributes['quickViewModal']['cartButton']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['cartButton']['color']['textHover'] ) : '',
			'bg'         => isset( $attributes['quickViewModal']['cartButton']['color']['bg'] ) ? esc_attr( $attributes['quickViewModal']['cartButton']['color']['bg'] ) : '',
			'bg_hover'   => isset( $attributes['quickViewModal']['cartButton']['color']['bgHover'] ) ? esc_attr( $attributes['quickViewModal']['cartButton']['color']['bgHover'] ) : '',
		),
	),
	'view_button' => array(
		'padding'    => isset( $attributes['quickViewModal']['viewCartButton']['padding'] ) ? cozy_render_TRBL( 'padding', $attributes['quickViewModal']['viewCartButton']['padding'] ) : '',
		'font'       => array(
			'size'   => isset( $attributes['quickViewModal']['viewCartButton']['font']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['quickViewModal']['viewCartButton']['font']['size'] ) : '',
			'family' => isset( $attributes['quickViewModal']['viewCartButton']['font']['family'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['viewCartButton']['font']['family'] ) ) : '',
			'weight' => isset( $attributes['quickViewModal']['viewCartButton']['font']['weight'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['viewCartButton']['font']['weight'] ) ) : '',
		),
		'lettercase' => isset( $attributes['quickViewModal']['viewCartButton']['letterCase'] ) ? esc_attr( sanitize_text_field( $attributes['quickViewModal']['viewCartButton']['letterCase'] ) ) : '',
		'border'     => isset( $attributes['quickViewModal']['viewCartButton']['border'] ) ? cozy_render_TRBL( 'border', $attributes['quickViewModal']['viewCartButton']['border'] ) : '',
		'radius'     => isset( $attributes['quickViewModal']['viewCartButton']['radius'] ) ? esc_attr( $attributes['quickViewModal']['viewCartButton']['radius'] ) : '',
		'color'      => array(
			'text'       => isset( $attributes['quickViewModal']['viewCartButton']['color']['text'] ) ? esc_attr( $attributes['quickViewModal']['viewCartButton']['color']['text'] ) : '',
			'text_hover' => isset( $attributes['quickViewModal']['viewCartButton']['color']['textHover'] ) ? esc_attr( $attributes['quickViewModal']['viewCartButton']['color']['textHover'] ) : '',
			'bg'         => isset( $attributes['quickViewModal']['viewCartButton']['color']['bg'] ) ? esc_attr( $attributes['quickViewModal']['viewCartButton']['color']['bg'] ) : '',
			'bg_hover'   => isset( $attributes['quickViewModal']['viewCartButton']['color']['bgHover'] ) ? esc_attr( $attributes['quickViewModal']['viewCartButton']['color']['bgHover'] ) : '',
		),
	),
);

$nav_border = isset( $attributes['navigation']['border'] ) ? cozy_render_TRBL( 'border', $attributes['navigation']['border'] ) : '';
$nav_styles = array(
	'box_width'          => isset( $attributes['navigation']['boxWidth'] ) ? cozy_addons_sanitize_dimension( $attributes['navigation']['boxWidth'] ) : '',
	'box_height'         => isset( $attributes['navigation']['boxHeight'] ) ? cozy_addons_sanitize_dimension( $attributes['navigation']['boxHeight'] ) : '',
	'size'               => isset( $attributes['navigation']['size'] ) ? cozy_addons_sanitize_dimension( $attributes['navigation']['size'] ) : '',
	'radius'             => isset( $attributes['navigation']['radius'] ) ? esc_attr( $attributes['navigation']['radius'] ) : '',
	'color'              => isset( $attributes['navigation']['color'] ) ? esc_attr( $attributes['navigation']['color'] ) : '',
	'color_hover'        => isset( $attributes['navigation']['colorHover'] ) ? esc_attr( $attributes['navigation']['colorHover'] ) : '',
	'bg_color'           => isset( $attributes['navigation']['bgColor'] ) ? esc_attr( $attributes['navigation']['bgColor'] ) : '',
	'bg_color_hover'     => isset( $attributes['navigation']['bgColorHover'] ) ? esc_attr( $attributes['navigation']['bgColorHover'] ) : '',
	'border_color_hover' => isset( $attributes['navigation']['borderColorHover'] ) ? esc_attr( $attributes['navigation']['borderColorHover'] ) : '',
);

$bullet_outline = isset( $attributes['pagination']['active']['border'] ) ? cozy_render_TRBL( 'outline', $attributes['pagination']['active']['border'] ) : '';
$bullet         = array(
	'gap'                 => isset( $attributes['pagination']['gap'] ) ? esc_attr( $attributes['pagination']['gap'] ) : '',
	'bottom'              => isset( $attributes['pagination']['verticalPosition'] ) ? esc_attr( $attributes['pagination']['verticalPosition'] ) : '',
	'align'               => isset( $attributes['pagination']['align'] ) ? esc_attr( sanitize_text_field( $attributes['pagination']['align'] ) ) : 'center',
	'left'                => isset( $attributes['pagination']['align'], $attributes['pagination']['left'] ) && 'left' === $attributes['pagination']['align'] ? esc_attr( $attributes['pagination']['left'] ) : '',
	'right'               => isset( $attributes['pagination']['align'], $attributes['pagination']['right'] ) && 'right' === $attributes['pagination']['align'] ? esc_attr( $attributes['pagination']['right'] ) : '',
	'width'               => isset( $attributes['pagination']['default']['width'] ) ? esc_attr( $attributes['pagination']['default']['width'] ) : '',
	'height'              => isset( $attributes['pagination']['default']['height'] ) ? esc_attr( $attributes['pagination']['default']['height'] ) : '',
	'radius'              => isset( $attributes['pagination']['default']['radius'] ) ? esc_attr( $attributes['pagination']['default']['radius'] ) : '',
	'active'              => array(
		'width'  => isset( $attributes['pagination']['active']['width'] ) ? esc_attr( $attributes['pagination']['active']['width'] ) : '',
		'height' => isset( $attributes['pagination']['active']['height'] ) ? esc_attr( $attributes['pagination']['active']['height'] ) : '',
		'radius' => isset( $attributes['pagination']['active']['radius'] ) ? esc_attr( $attributes['pagination']['active']['radius'] ) : '',
		'offset' => isset( $attributes['pagination']['active']['offset'] ) ? esc_attr( $attributes['pagination']['active']['offset'] ) : '',
	),
	'default_color'       => isset( $attributes['pagination']['default']['color'] ) ? esc_attr( $attributes['pagination']['default']['color'] ) : '',
	'default_color_hover' => isset( $attributes['pagination']['default']['colorHover'] ) ? esc_attr( $attributes['pagination']['default']['colorHover'] ) : '',
	'active_color'        => isset( $attributes['pagination']['active']['color'] ) ? esc_attr( $attributes['pagination']['active']['color'] ) : '',
	'active_color_hover'  => isset( $attributes['pagination']['active']['colorHover'] ) ? esc_attr( $attributes['pagination']['active']['colorHover'] ) : '',
);

$column1 = $attributes['gridOptions']['columnCount'] <= 3 ? $attributes['gridOptions']['columnCount'] : 3;
$column2 = $attributes['gridOptions']['columnCount'] <= 2 ? $attributes['gridOptions']['columnCount'] : 2;

$block_styles = "
body #$block_id.cozy-featured-product-tabs.toast-message {
	{$toast_card['padding']}
    {$toast_card['border']}
	font-size: {$toast_card['font']['size']};
	font-family: '{$toast_card['font']['family']}';
	font-weight: {$toast_card['font']['weight']};
	color: {$toast_card['color']['text']};
	background-color: {$toast_card['color']['bg']};
	margin-right:{$toast_card['position']['horizontal']};
	margin-bottom:{$toast_card['position']['vertical']};
}
#$block_id .cozy-block-featured-product-tabs__tab-heading {
	font-size: clamp(18px, calc(3vw + 4px), {$tab_heading['font']['size']});
	font-weight: {$tab_heading['font']['weight']};
	font-family: '{$tab_heading['font']['family']}';
	text-transform: {$tab_heading['letter_case']};
	text-decoration: {$tab_heading['decoration']};
	line-height: {$tab_heading['line_height']};
	letter-spacing: {$tab_heading['letter_spacing']};
	color: {$heading_color['text']};
}

#$block_id .cozy-block-featured-product-tabs__header-wrap {
	{$separator_padding}
	{$separator_border}
	{$separator_radius}
	margin-top: {$separator_styles['margin']['top']};
	margin-bottom: {$separator_styles['margin']['bottom']};
}
	
#$block_id .cozy-block-featured-product-tabs__tabs {
	gap: {$tab_styles['gap']};
	background-color: {$separator_styles['bg_color']};
}

#$block_id .cozy-block-featured-product-tabs__tab {
    {$tab_padding}
    {$tab_border_radius}
    {$default_tab_border}
    background-color: {$tab_styles['default_bg_color']};
    color: {$tab_styles['default_color']};
	font-size: clamp(16px, calc(3vw + 4px), {$tab_styles['font']['size']});
    font-weight: {$tab_styles['font']['weight']};
    font-family: '{$tab_styles['font']['family']}';
	text-transform: {$tab_styles['letter_case']};
	text-decoration: {$tab_styles['decoration']};
	line-height: {$tab_styles['line_height']};
	letter-spacing: {$tab_styles['letter_spacing']};
}
#$block_id .cozy-block-featured-product-tabs__tab.active-tab {
    {$active_tab_border}
    background-color: {$tab_styles['active_bg_color']};
    color: {$tab_styles['active_color']};
}
#$block_id.has-tab-overlay .cozy-block-featured-product-tabs__tab.active-tab {
    margin-bottom: -{$active_tab_overlay};
}

#$block_id .cozy-block-featured-product-tabs__icon-wrapper.view-stacked {
	{$icon_box_padding}
	{$icon_box_border}
    border-radius: {$icon_box_styles['radius']};
    background-color: {$icon_box_styles['bg_color']};
}
#$block_id .active-tab .cozy-block-featured-product-tabs__icon-wrapper.view-stacked {
    background-color: {$icon_box_styles['bg_color_active']};
    border-color: {$icon_box_styles['border_color_active']};
}
#$block_id .cozy-block-featured-product-tabs__icon {
    width: {$icon_styles['size']};
    height: {$icon_styles['size']};
}
#$block_id .layout-fill .cozy-block-featured-product-tabs__icon {
    opacity: {$icon_opacity};
    fill: {$tab_styles['default_color']};
    stroke: none;
}
#$block_id .layout-outline .cozy-block-featured-product-tabs__icon {
    stroke: {$tab_styles['default_color']};
    fill: none;
}
#$block_id .active-tab .layout-fill .cozy-block-featured-product-tabs__icon {
    fill: {$tab_styles['active_color']};
    stroke: none;
}
#$block_id .active-tab .layout-outline .cozy-block-featured-product-tabs__icon {
    stroke: {$tab_styles['active_color']};
    fill: none;
}

#$block_id .cozy-block-featured-product-tabs__grid-wrapper {
    grid-template-columns: repeat({$styles['column']}, 1fr);
    gap: {$styles['gap']};
}
@media screen and (max-width: 1024px) { 
    #$block_id .cozy-block-featured-product-tabs__grid-wrapper {
        grid-template-columns: repeat({$column1}, 1fr) !important;
    }
}
@media screen and (max-width: 768px) { 
    #$block_id .cozy-block-featured-product-tabs__grid-wrapper {
        grid-template-columns: repeat({$column2}, 1fr) !important;
    }
}
@media screen and (max-width: 400px) { 
    #$block_id .cozy-block-featured-product-tabs__grid-wrapper {
        grid-template-columns: repeat(1, 1fr) !important;
    }
}

#$block_id .cozy-block-featured-product-tabs__list-wrapper .cozy-block-featured-product-tabs__item {
    margin-bottom: {$styles['list_gap']};
}

#$block_id.swiper-vertical .swiper-wrapper {
    height: {$styles['height']};
}

#$block_id .cozy-block-featured-product-tabs__item {
	{$item_padding}
	{$item_border}
	border-radius: {$item_styles['radius']};
	background-color: {$item_color['bg']};
	text-align: {$item_text_align};
}
#$block_id.item-has-shadow .cozy-block-featured-product-tabs__item {
	box-shadow: {$item_styles['shadow']['horizontal']}px {$item_styles['shadow']['vertical']}px {$item_styles['shadow']['blur']}px {$item_styles['shadow']['spread']}px {$item_color['shadow']} {$item_styles['shadow']['position']};
}
#$block_id.item-has-shadow .cozy-block-featured-product-tabs__item:hover {
	border-color: {$item_color['border_hover']};
	background-color: {$item_color['bg_hover']};
}

#$block_id .cozy-block-featured-product-tabs__featured-image {
    max-height: {$product_image['height']};
	{$product_image['margin']}
    {$img_radius}
}
#$block_id:not(.display-list) .cozy-block-featured-product-tabs__featured-image {
    max-width: {$product_image['width']};
}
#$block_id.display-list .cozy-block-featured-product-tabs__featured-image {
    min-width: {$product_image['width']};
}
#$block_id .cozy-block-featured-product-tabs__featured-image img {
    height: {$product_image['height']};
    {$img_radius}
	object-fit: {$product_image['fit']};
	object-position: {$product_image['position']};
}
@media only screen and (max-width: 1024px) {
	#$block_id.display-list .cozy-block-featured-product-tabs__featured-image {
    	max-width: 100%;
	}

	#$block_id .cozy-block-featured-product-tabs__featured-image img {
    	max-height: {$product_image['height']};
	}
}

#$block_id .post__image-background {
    {$img_radius}
	background-color: {$product_image['color']['overlay']};
}

#$block_id .cozy-block-featured-product-tabs__sale-badge {
    {$sale_badge_padding}
    {$sale_badge_border}
    border-radius: {$sale_badge_styles['radius']};
    color: {$sale_badge_color['text']};
    background-color: {$sale_badge_color['bg']};
    font-size: {$sale_badge_styles['font']['size']};
    font-weight: {$sale_badge_styles['font']['weight']};
    font-family: '{$sale_badge_styles['font']['family']}';
	text-transform: {$sale_badge_styles['letter_case']};
	text-decoration: {$sale_badge_styles['decoration']};
	line-height: {$sale_badge_styles['line_height']};
	letter-spacing: {$sale_badge_styles['letter_spacing']};
    top: {$sale_badge_styles['top']}px;
    transform: rotate({$sale_badge_styles['rotate']}deg);
}
#$block_id .cozy-block-featured-product-tabs__sale-badge.position-left {
    left: {$sale_badge_styles['left']}px;
}
#$block_id .cozy-block-featured-product-tabs__sale-badge.position-right {
    right: {$sale_badge_styles['right']}px;
}

#$block_id .cozy-block-featured-product-tabs__icon-container {
    margin-top: {$util_icon['margin']['top']};
    margin-right: {$util_icon['margin']['right']};
    margin-bottom: {$util_icon['margin']['bottom']};
    margin-left: {$util_icon['margin']['left']};
    gap: {$util_icon['gap']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper {
    width: {$util_icon['box_width']};
    height: {$util_icon['box_height']};
    {$util_icon['border']}
    border-radius: {$util_icon['radius']};
    background-color: {$util_icon['color']['bg']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper:hover {
    background-color: {$util_icon['color']['bg_hover']};
    border-color: {$util_icon['color']['border_hover']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper.is-active {
    background-color: {$util_icon['color']['bg_active']};
    border-color: {$util_icon['color']['border_active']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper svg{
    width: {$util_icon['size']};
    height: {$util_icon['size']};
    fill: {$util_icon['color']['text']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper.is-loading-spinner::after{
		border-color:{$util_icon['color']['text']} !important;
	border-top-color:{$util_icon['color']['bg']} !important;
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper:hover svg {
    fill: {$util_icon['color']['text_hover']};
}
#$block_id .cozy-block-featured-product-tabs__util-icon-wrapper.is-active svg {
    fill: {$util_icon['color']['text_active']};
}

#$block_id .cozy-block-featured-product-tabs__product-categories {
	gap: {$cat_styles['gap']};
	margin-top: {$cat_styles['margin']['top']};
	margin-bottom: {$cat_styles['margin']['bottom']};
	font-size: {$cat_styles['font']['size']};
	font-weight: {$cat_styles['font']['weight']};
	font-family: '{$cat_styles['font']['family']}';
	text-transform: {$cat_styles['letter_case']};
	line-height: {$cat_styles['line_height']};
	letter-spacing: {$cat_styles['letter_spacing']};
}
#$block_id .cozy-block-featured-product-tabs__product-categories a {
	{$cat_padding}
	{$cat_border}
	border-radius: {$cat_styles['radius']};
	text-decoration: {$cat_styles['decoration']};
	color: {$cat_styles['color']};
	background-color: {$cat_styles['bg_color']};
}
#$block_id .cozy-block-featured-product-tabs__product-categories a:hover {
	color: {$cat_styles['color_hover']};
	background-color: {$cat_styles['bg_color_hover']};
	border-color: {$cat_styles['border_color_hover']};
}

#$block_id .cozy-block-featured-product-tabs__product-title, #$block_id .post__title {
	margin-top: {$title_styles['margin']['top']};
	margin-bottom: {$title_styles['margin']['bottom']};
    font-size: clamp(16px, calc(3vw + 4px), {$title_styles['font']['size']});
    font-weight: {$title_styles['font']['weight']};
    font-family: '{$title_styles['font']['family']}';
	text-transform: {$title_styles['letter_case']};
	line-height: {$title_styles['line_height']};
	letter-spacing: {$title_styles['letter_spacing']};
}
#$block_id .cozy-block-featured-product-tabs__product-title a, #$block_id .post__title a {
	text-decoration: {$title_styles['decoration']};
	color: {$title_color['text']};
}
#$block_id .cozy-block-featured-product-tabs__product-title a:hover, #$block_id .post__title a:hover {
	color: {$title_color['text_hover']};
}

#$block_id .cozy-block-featured-product-tabs__product-price, #$block_id .post__price {
    margin-top: {$price_styles['margin']['top']};
    margin-bottom: {$price_styles['margin']['bottom']};
    font-size: {$price_styles['font']['size']};
    font-weight: {$price_styles['font']['weight']};
    font-family: '{$price_styles['font']['family']}';
	text-transform: {$price_styles['letter_case']};
	text-decoration: {$price_styles['decoration']};
	line-height: {$price_styles['line_height']};
	letter-spacing: {$price_styles['letter_spacing']};
    color: {$price_color['text']};
}

#$block_id .cozy-block-featured-product-tabs__product-rating, #$block_id .post__rating {
    margin-top: {$rating_styles['margin']['top']};
    margin-bottom: {$rating_styles['margin']['bottom']};
    font-size: {$rating_styles['font']['size']};
    font-weight: {$rating_styles['font']['weight']};
    font-family: '{$rating_styles['font']['family']}';
	text-transform: {$rating_styles['letter_case']};
	text-decoration: {$rating_styles['decoration']};
	line-height: {$rating_styles['line_height']};
	letter-spacing: {$rating_styles['letter_spacing']};
    color: {$rating_color['text']};
}

#$block_id .cozy-block-featured-product-tabs__product-detail .post__cart-button-has-link,
#$block_id .cozy-block-featured-product-tabs__product-detail .post__cart-button {
	width: {$cart_button['width']};
    {$cart_button['padding']}
    {$cart_button['margin']}
    {$cart_button['border']}
    border-radius: {$cart_button['radius']};
    font-size: {$cart_button['font']['size']};
    font-weight: {$cart_button['font']['weight']};
    font-family: '{$cart_button['font']['family']}';
	text-transform: {$cart_button['letter_case']};
	text-decoration: {$cart_button['decoration']};
	line-height: {$cart_button['line_height']};
	letter-spacing: {$cart_button['letter_spacing']};
    color: {$cart_button['color']['text']};
    background-color: {$cart_button['color']['bg']};
}
#$block_id .post__cart-button-has-link:hover,
#$block_id .post__cart-button:hover {
    color: {$cart_button['color']['text_hover']};
    background-color: {$cart_button['color']['bg_hover']};
    border-color: {$cart_button['color']['border_hover']};
}

#$block_id .quick-view__lightbox-body .quick-view__product-detail .post__title{
	margin-top: {$quick_view_modal['title']['marginTop']};
	margin-bottom: {$quick_view_modal['title']['marginBottom']};
	font-size: {$quick_view_modal['title']['font']['size']};
	font-family: '{$quick_view_modal['title']['font']['family']}';
	font-weight:{$quick_view_modal['title']['font']['weight']};
	text-transform: {$quick_view_modal['title']['lettercase']};
	color:{$quick_view_modal['title']['color']['text']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .post__title a:hover{
	color: {$quick_view_modal['title']['color']['text_hover']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__product-category{
	{$quick_view_modal['categories']['padding']}
	font-size: {$quick_view_modal['categories']['font']['size']};
	font-family: '{$quick_view_modal['categories']['font']['family']}';
	font-weight:{$quick_view_modal['categories']['font']['weight']};
	text-transform: {$quick_view_modal['categories']['lettercase']};
	color:{$quick_view_modal['categories']['color']['text']};
	background-color: {$quick_view_modal['categories']['color']['background']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__product-category:hover{
	color:{$quick_view_modal['categories']['color']['text_hover']};
	background-color:{$quick_view_modal['categories']['color']['background_hover']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .post__content{
	margin-top:{$quick_view_modal['content']['marginTop']};
	margin-bottom:{$quick_view_modal['content']['marginBottom']};
	font-size:{$quick_view_modal['content']['font']['size']};
	font-family: '{$quick_view_modal['content']['font']['family']}';
	font-weight:{$quick_view_modal['content']['font']['weight']};
	text-transform:{$quick_view_modal['content']['lettercase']};
	color:{$quick_view_modal['content']['color']['text']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .post__price{
	font-size:{$quick_view_modal['price']['font']['size']};
	font-family: '{$quick_view_modal['price']['font']['family']}';
	font-weight:{$quick_view_modal['price']['font']['weight']};
	text-transform:{$quick_view_modal['price']['lettercase']};
	color:{$quick_view_modal['price']['color']['text']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__cart-wrapper .quick-view__cart-button{
	{$quick_view_modal['cart_button']['padding']}
	{$quick_view_modal['cart_button']['border']}
	border-radius:{$quick_view_modal['cart_button']['radius']};
	color:{$quick_view_modal['cart_button']['color']['text']};
	background-color:{$quick_view_modal['cart_button']['color']['bg']};
	font-size:{$quick_view_modal['cart_button']['font']['size']};
	font-family: '{$quick_view_modal['cart_button']['font']['family']}';
	font-weight:{$quick_view_modal['cart_button']['font']['weight']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__cart-wrapper .quick-view__cart-button:hover{
	color:{$quick_view_modal['cart_button']['color']['text_hover']};
	background-color:{$quick_view_modal['cart_button']['color']['bg_hover']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__cart-wrapper .quick-view__cart-view{
	{$quick_view_modal['view_button']['padding']}
	{$quick_view_modal['view_button']['border']}
	border-radius:{$quick_view_modal['view_button']['radius']};
	color:{$quick_view_modal['view_button']['color']['text']};
	background-color:{$quick_view_modal['view_button']['color']['bg']};
	font-size:{$quick_view_modal['view_button']['font']['size']};
	font-family: '{$quick_view_modal['view_button']['font']['family']}';
	font-weight:{$quick_view_modal['view_button']['font']['weight']};
}
#$block_id .quick-view__lightbox-body .quick-view__product-detail .quick-view__cart-wrapper .quick-view__cart-view:hover{
	color:{$quick_view_modal['view_button']['color']['text_hover']};
	background-color:{$quick_view_modal['view_button']['color']['bg_hover']};
}

#$block_id .swiper-button-prev::after,
#$block_id .swiper-button-next::after {
	font-size: {$nav_styles['size']};
}
#$block_id .swiper-button-prev,
#$block_id .swiper-button-next {
	width: {$nav_styles['box_width']};
	height: {$nav_styles['box_height']};
	{$nav_border}
	border-radius: {$nav_styles['radius']};
	color: {$nav_styles['color']};
	background-color: {$nav_styles['bg_color']};
}
#$block_id .swiper-button-prev:hover,
#$block_id .swiper-button-next:hover {
	color: {$nav_styles['color_hover']};
	background-color: {$nav_styles['bg_color_hover']};
	border-color: {$nav_styles['border_color_hover']};
}

#$block_id .swiper-pagination {
	bottom: {$bullet['bottom']}px;
    text-align: {$bullet['align']};
    padding-left: {$bullet['left']};
    padding-right: {$bullet['right']};
}
#$block_id .swiper-pagination .swiper-pagination-bullet {
	width: {$bullet['width']};
	height: {$bullet['height']};
	border-radius: {$bullet['radius']};
	background-color: {$bullet['default_color']};
}
#$block_id .swiper-pagination .swiper-pagination-bullet-active {
	width: {$bullet['active']['width']};
	height: {$bullet['active']['height']};
	border-radius: {$bullet['active']['radius']};
	background-color: {$bullet['active_color']};
	{$bullet_outline}
	outline-offset: {$bullet['active']['offset']};
}
#$block_id .swiper-pagination .swiper-pagination-bullet:hover {
	background-color: {$bullet['default_color_hover']};
}
#$block_id .swiper-pagination .swiper-pagination-bullet-active:hover {
	background-color: {$bullet['active_color_hover']};
}
#$block_id:has(.swiper-horizontal) .swiper-pagination-bullets .swiper-pagination-bullet {
	margin: 0 var(--swiper-pagination-bullet-horizontal-gap, {$bullet['gap']});
}
#$block_id:has(.swiper-vertical) .swiper-pagination-bullets .swiper-pagination-bullet {
	margin: var(--swiper-pagination-bullet-vertical-gap, {$bullet['gap']}) 0;
}
";

$classes   = array();
$classes[] = 'cozy-block-featured-product-tabs';
$classes[] = 'display-' . $attributes['display'];
$classes[] = $attributes['navigation']['hoverShow'] ? 'nav-hover-show' : '';
$classes[] = $attributes['tabStyles']['active']['tabOverlay'] ? 'has-tab-overlay' : '';
$classes[] = $attributes['itemStyles']['shadow']['enabled'] ? 'item-has-shadow' : '';
$output    = '<div class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '" id="' . esc_attr( $block_id ) . '">';

// Tabs.
$inline_styles   = array();
$inline_styles[] = 'display:flex';
$inline_styles[] = 'flex-wrap:wrap';
$inline_styles[] = 'align-items:center';
$inline_styles[] = 'justify-content:' . sanitize_text_field( $attributes['tabJustification'] );
$inline_styles[] = 'gap:' . cozy_addons_sanitize_dimension( $attributes['tabHeading']['gap'] );

$output .= '<div class="cozy-block-featured-product-tabs__header-wrap" style="' . esc_attr( implode( ';', $inline_styles ) ) . '">';

$allowed_tags = array(
	'h1',
	'h2',
	'h3',
	'h4',
	'h5',
	'h6',
	'p',
	'div',
	'span',
);
if ( $attributes['tabHeading']['enabled'] ) {
	$heading_content = esc_html( $attributes['tabHeading']['content'] );
	$title_tag       = isset( $attributes['tabHeading']['tag'] ) && in_array( $attributes['tabHeading']['tag'], $allowed_tags, true ) ? sanitize_text_field( $attributes['tabHeading']['tag'] ) : '';
	$output         .= sprintf( '<%1$s class="cozy-block-featured-product-tabs__tab-heading">%2$s</%1$s>', esc_attr( $title_tag ), esc_html( $heading_content ) );
}

$output .= '<article class="cozy-block-featured-product-tabs__tabs">';

$cozy_featured_product_tabs = array(
	'latest' => esc_html__( 'Latest', 'cozy-addons' ),
	'seller' => esc_html__( 'Best Seller', 'cozy-addons' ),
	'rated'  => esc_html__( 'Top Rated', 'cozy-addons' ),
	'sale'   => esc_html__( 'On Sale', 'cozy-addons' ),
);

$set_first_tab = false;
$first_tab     = '';

$index = 0;
foreach ( $cozy_featured_product_tabs as $key => $label ) {
	if ( $attributes['enableOptions'][ $key ] ) {
		$active_class = ! $set_first_tab ? ' active-tab' : '';
		if ( ! $set_first_tab ) {
			$first_tab = $key;
		}
		$set_first_tab = true;
		$output       .= '<div class="cozy-block-featured-product-tabs__tab' . esc_attr( $active_class ) . '" id="' . esc_attr( $key ) . '" data-index="' . esc_attr( $index ) . '">';
		++$index;
		if ( $attributes['icon']['enabled'] ) {
			$output .= '<div style="display:flex;flex-wrap:wrap;gap:' . esc_attr( sanitize_html_class( $attributes['icon']['gap'] ) ) . ';align-items:center;">';
			if ( 'icon-only' === $attributes['icon']['position'] ) {
				$output .= '<div class="cozy-block-featured-product-tabs__icon-wrapper view-' . esc_attr( sanitize_html_class( $attributes['icon']['view'] ) ) . ' layout-' . esc_attr( sanitize_html_class( $attributes['icon']['layout'] ) ) . '">';
				$output .= '<svg class="cozy-block-featured-product-tabs__icon" xmlns="http://www.w3.org/2000/svg"	aria-hidden="true" viewBox="' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vx'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vy'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vw'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vh'] ) ) . '" stroke-width="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_width'] ) . '" stroke-opacity="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_opacity'] ) . '">';
				$output .= '<path d="' . esc_attr( $attributes['icon'][ $key ]['path'] ) . '"></path>';
				$output .= '</svg>';
				$output .= '</div>';
			} elseif ( 'before' === $attributes['icon']['position'] ) {
				$output .= '<div class="cozy-block-featured-product-tabs__icon-wrapper view-' . esc_attr( sanitize_html_class( $attributes['icon']['view'] ) ) . ' layout-' . esc_attr( sanitize_html_class( $attributes['icon']['layout'] ) ) . '">';
				$output .= '<svg class="cozy-block-featured-product-tabs__icon" xmlns="http://www.w3.org/2000/svg"	aria-hidden="true" viewBox="' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vx'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vy'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vw'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vh'] ) ) . '" stroke-width="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_width'] ) . '" stroke-opacity="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_opacity'] ) . '">';
				$output .= '<path d="' . esc_attr( $attributes['icon'][ $key ]['path'] ) . '"></path>';
				$output .= '</svg>';
				$output .= '</div>';
				$output .= '<p>' . $label . '</p>';
			} else {
				$output .= '<p>' . $label . '</p>';
				$output .= '<div class="cozy-block-featured-product-tabs__icon-wrapper view-' . esc_attr( sanitize_html_class( $attributes['icon']['view'] ) ) . ' layout-' . esc_attr( sanitize_html_class( $attributes['icon']['layout'] ) ) . '">';
				$output .= '<svg class="cozy-block-featured-product-tabs__icon" xmlns="http://www.w3.org/2000/svg"	aria-hidden="true" viewBox="' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vx'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vy'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vw'] ) ) . ' ' . esc_attr( intval( $attributes['icon'][ $key ]['viewBox']['vh'] ) ) . '" stroke-width="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_width'] ) . '" stroke-opacity="' . cozy_addons_sanitize_dimension( $icon_styles['stroke_opacity'] ) . '">';
				$output .= '<path d="' . esc_attr( $attributes['icon'][ $key ]['path'] ) . '"></path>';
				$output .= '</svg>';
				$output .= '</div>';
			}
			$output .= '</div>';
		} else {
			$output .= esc_html( $label );
		}
		$output .= '</div>';
	}
}
$output .= '</article>';
$output .= '</div>';
// End Tabs.

// Content.
if ( ! function_exists( 'render_cozy_block_featured_product_tab_data' ) ) {
	function render_cozy_block_featured_product_tab_data( $type, $attributes, &$output ) {
		$per_page = $attributes['perPage'][ $type ] ?? 3;

		$args = array();

		switch ( $type ) {
			case 'seller':
				$args = array(
					'post_type'      => 'product',
					'order'          => 'DESC',
					'posts_per_page' => $per_page,
					'meta_key'       => 'total_sales',
					'orderby'        => 'total_sales',
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'key'     => 'total_sales',
							'compare' => 'EXISTS',
						),
						array(
							'key'     => 'total_sales',
							'value'   => '0',
							'compare' => '>',
						),
					),
				);
				break;

			case 'rated':
				$args = array(
					'post_type'      => 'product',
					'order'          => 'DESC',
					'posts_per_page' => $per_page,
					'meta_key'       => '_wc_average_rating',
					'orderby'        => '_wc_average_rating',
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'key'     => '_wc_average_rating',
							'compare' => 'EXISTS',
						),
						array(
							'key'     => '_wc_average_rating',
							'value'   => '0',
							'compare' => '>',
						),
						array(
							'key'     => '_wc_review_count',
							'value'   => '0',
							'compare' => '>',
						),
					),
				);
				break;

			case 'sale':
				$args = array(
					'post_type'      => 'product',
					'order'          => 'DESC',
					'posts_per_page' => $per_page,
					'orderby'        => 'date',
					'meta_query'     => array(
						array(
							'key'     => '_sale_price',
							'value'   => 0,
							'compare' => '>',
							'type'    => 'NUMERIC',
						),
					),
				);
				break;

			default:
				$args = array(
					'post_type'      => 'product',
					'order'          => 'DESC',
					'posts_per_page' => $per_page,
					'orderby'        => 'date',
				);
		}

		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			return '';
		}

		$products = array();

		while ( $query->have_posts() ) {
			$query->the_post();
			// Get the product object.
			$product = wc_get_product( get_the_ID() );

			$price               = '';
			$discount_amt        = '';
			$discount_percentage = '';
			// Check if the product has a sale price.
			if ( $product->is_on_sale() ) {
				$price         = wc_format_sale_price( $product->get_regular_price(), $product->get_sale_price() );
				$regular_price = $product->get_regular_price();
				$sale_price    = $product->get_sale_price();

				// Check if both regular and sale prices are numeric before calculating discount amount
				if ( is_numeric( $regular_price ) && is_numeric( $sale_price ) ) {
					$discount_amt        = wc_price( $regular_price - $sale_price );
					$discount_percentage = ( ( $product->get_regular_price() - $product->get_sale_price() ) / $product->get_regular_price() ) * 100;
					$discount_percentage = number_format( $discount_percentage, 1 );
					$discount_percentage = preg_replace( '/\.0+$/', '', $discount_percentage ) . '%';
				}
			} else {
				$price = wc_price( $product->get_regular_price() );
			}

			// Get categories and their links.
			$categories         = get_the_terms(
				get_the_ID(),
				'product_cat'
			);
			$product_categories = array();
			if ( $categories ) {
				foreach ( $categories as $category ) {
					$product_categories[] = array(
						'name'        => $category->name,
						'link'        => get_category_link( $category->term_id ),
						'count'       => $category->count,
						'description' => $category->description,
						'slug'        => $category->slug,
						'taxonomy'    => $category->taxonomy,
						'parent'      => $category->parent,
					);
				}
			}

			// Check if the product is valid
			if ( $product ) {
				$product_id = $product->get_id();

				$products[] = array(
					'id'                  => $product_id,
					'image_url'           => get_the_post_thumbnail_url( $product_id, 'full' ),
					'title'               => $product->get_name(),
					'content'             => apply_filters( 'the_content', $product->get_description() ),
					'link'                => 'external' === $product->get_type() ? $product->get_product_url() : get_permalink( $product_id ),
					'product_type'        => $product->get_type(),
					'price'               => $price,
					'discount_amt'        => $discount_amt,
					'discount_percentage' => $discount_percentage,
					'on_sale'             => $product->is_on_sale(),
					'rating'              => $product->get_average_rating(),
					'review_count'        => $product->get_review_count(), // Note: get_review_count() is often more accurate for display
					'categories'          => $product_categories,
				);
			}
		}

		wp_reset_postdata();

		// Render Product Data.
		foreach ( $products as $product_data ) {
			$classes   = array();
			$classes[] = 'cozy-block-featured-product-tabs__item';
			$classes[] = 'carousel' === $attributes['display'] ? 'swiper-slide' : '';
			$output   .= '<li class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '" data-product-id="' . $product_data['id'] . '">';

			// Toast
			$output .= '<div class="post__toast visibility-hidden">';
			$output .= '<div id="tick-icon" style="display:none;">';
			$output .= '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">';
			$output .= '<path d="M6.66668 10.1133L12.7947 3.986L13.7373 4.92867L6.66668 11.9993L2.42401 7.75667L3.36668 6.814L6.66668 10.1133Z" />';
			$output .= '</svg>';
			$output .= '</div>';
			$output .= '<div id="cross-icon" style="display:none;">';
			$output .= '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">';
			$output .= '<path d="M7.99999 7.058L11.3 3.758L12.2427 4.70067L8.94266 8.00067L12.2427 11.3007L11.2993 12.2433L7.99932 8.94334L4.69999 12.2433L3.75732 11.3L7.05732 8L3.75732 4.7L4.69999 3.75867L7.99999 7.058Z" />';
			$output .= '</svg>';
			$output .= '</div>';
			$output .= '<div class="toast__message"></div>';
			$output .= '</div>';

			if ( $attributes['productOptions']['image'] && ! empty( $product_data['image_url'] ) ) {
				$classes   = array();
				$classes[] = 'cozy-block-featured-product-tabs__featured-image';
				$classes[] = $attributes['imageStyles']['hoverEffect'] ? 'has-hover-effect' : '';
				$output   .= '<figure class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
				$output   .= '<img src="' . esc_url( $product_data['image_url'] ) . '" />';

				$has_post_link = isset( $attributes['productOptions']['imgLinkPost'] ) && $attributes['productOptions']['imgLinkPost'] ? 'href="' . esc_url( $product_data['link'] ) . '"' : '';
				$open_new_tab  = isset( $attributes['productOptions']['imgLinkPost'], $attributes['productOptions']['imgLinkNewTab'] ) && $attributes['productOptions']['imgLinkPost'] && $attributes['productOptions']['imgLinkNewTab'] ? '_blank' : '';
				$output       .= '<a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener">';
				$output       .= '<span class="post__image-background">';
				$output       .= '</span>';
				$output       .= '</a>';

				if ( $attributes['productOptions']['saleBadge'] && $product_data['on_sale'] ) {
					$classes   = array();
					$classes[] = 'cozy-block-featured-product-tabs__sale-badge';
					$classes[] = 'position-' . $attributes['saleBadge']['position'];
					switch ( $attributes['saleBadge']['contentType'] ) {
						case 'amount':
							if ( isset( $product_data['discount_amt'] ) && ! empty( $product_data['discount_amt'] ) ) {
								$output .= '<span class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
								$output .= esc_html( $attributes['saleBadge']['labelBefore'] );
								$output .= '<span>' . $product_data['discount_amt'] . '</span>';
								$output .= esc_html( $attributes['saleBadge']['labelAfter'] );
								$output .= '</span>';
							}
							break;

						case 'percentage':
							if ( isset( $product_data['discount_percentage'] ) && ! empty( $product_data['discount_percentage'] ) ) {
								$output .= '<span class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
								$output .= esc_html( $attributes['saleBadge']['labelBefore'] );
								$output .= $product_data['discount_percentage'];
								$output .= esc_html( $attributes['saleBadge']['labelAfter'] );
								$output .= '</span>';
							}
							break;

						default:
							$output .= '<span class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
							$output .= esc_html( $attributes['saleBadge']['labelBefore'] );
							$output .= esc_html__( 'Sale', 'cozy-addons' );
							$output .= esc_html( $attributes['saleBadge']['labelAfter'] );
							$output .= '</span>';
					}
				}

				if ( ( isset( $attributes['productOptions']['cart'] ) && $attributes['productOptions']['cart'] ) || ( isset( $attributes['productOptions']['wishlist'] ) && $attributes['productOptions']['wishlist'] ) || ( isset( $attributes['productOptions']['quickView'] ) && $attributes['productOptions']['quickView'] ) ) {
					$classes   = array();
					$classes[] = 'cozy-block-featured-product-tabs__icon-container';
					$classes[] = 'direction-' . ( isset( $attributes['utilIcon']['direction'] ) && ! empty( $attributes['utilIcon']['direction'] ) ? $attributes['utilIcon']['direction'] : 'vertical' );
					$classes[] = 'align-vertical-' . ( isset( $attributes['utilIcon']['align']['vertical'] ) && ! empty( $attributes['utilIcon']['align']['vertical'] ) ? $attributes['utilIcon']['align']['vertical'] : 'top' );
					$classes[] = 'align-horizontal-' . ( isset( $attributes['utilIcon']['align']['horizontal'] ) && ! empty( $attributes['utilIcon']['align']['horizontal'] ) ? $attributes['utilIcon']['align']['horizontal'] : 'right' );
					$classes[] = $attributes['utilIcon']['hoverShow'] ? 'has-hover-show' : '';
					$output   .= '<div class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
					if ( isset( $attributes['productOptions']['cart'] ) && $attributes['productOptions']['cart'] ) {
						// Toggle wrapper class based on product type
						$output .= '<div class="cozy-block-featured-product-tabs__util-icon-wrapper ' . ( in_array( $product_data['product_type'], array( 'variable', 'grouped', 'external' ) ) ? 'view-product__icon-wrapper' : 'cart__icon-wrapper' ) . '" data-product-id="' . esc_attr( $product_data['id'] ) . '">';

						if ( in_array( $product_data['product_type'], array( 'variable', 'grouped', 'external' ) ) ) {
							// Redirect link for Variable, Grouped, or External products
							$output .= '<a href="' . esc_url( $product_data['link'] ) . '" class="cozy-util-link">';
							$output .= '<svg viewBox="0 0 12 15" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">';
							$output .= '<path d="M4 3.99999C4 3.46956 4.21071 2.96085 4.58579 2.58578C4.96086 2.2107 5.46957 1.99999 6 1.99999C6.53043 1.99999 7.03914 2.2107 7.41421 2.58578C7.78929 2.96085 8 3.46956 8 3.99999H4ZM2.66667 3.99999H0.666667C0.489856 3.99999 0.320286 4.07023 0.195262 4.19525C0.0702379 4.32028 0 4.48985 0 4.66666V14C0 14.1768 0.0702379 14.3464 0.195262 14.4714C0.320286 14.5964 0.489856 14.6667 0.666667 14.6667H11.3333C11.5101 14.6667 11.6797 14.5964 11.8047 14.4714C11.9298 14.3464 12 14.1768 12 14V4.66666C12 4.48985 11.9298 4.32028 11.8047 4.19525C11.6797 4.07023 11.5101 3.99999 11.3333 3.99999H9.33333C9.33333 3.11593 8.98214 2.26809 8.35702 1.64297C7.7319 1.01785 6.88406 0.666656 6 0.666656C5.11595 0.666656 4.2681 1.01785 3.64298 1.64297C3.01786 2.26809 2.66667 3.11593 2.66667 3.99999ZM4 6.66666C4 7.19709 4.21071 7.7058 4.58579 8.08087C4.96086 8.45594 5.46957 8.66666 6 8.66666C6.53043 8.66666 7.03914 8.45594 7.41421 8.08087C7.78929 7.7058 8 7.19709 8 6.66666H9.33333C9.33333 7.55071 8.98214 8.39856 8.35702 9.02368C7.7319 9.6488 6.88406 9.99999 6 9.99999C5.11595 9.99999 4.2681 9.6488 3.64298 9.02368C3.01786 8.39856 2.66667 7.55071 2.66667 6.66666H4Z" /></svg>';
							$output .= '</a>';
						} else {
							// Standard cart icon for Simple products
							$output .= '<svg viewBox="0 0 12 15" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">';
							$output .= '<path d="M4 3.99999C4 3.46956 4.21071 2.96085 4.58579 2.58578C4.96086 2.2107 5.46957 1.99999 6 1.99999C6.53043 1.99999 7.03914 2.2107 7.41421 2.58578C7.78929 2.96085 8 3.46956 8 3.99999H4ZM2.66667 3.99999H0.666667C0.489856 3.99999 0.320286 4.07023 0.195262 4.19525C0.0702379 4.32028 0 4.48985 0 4.66666V14C0 14.1768 0.0702379 14.3464 0.195262 14.4714C0.320286 14.5964 0.489856 14.6667 0.666667 14.6667H11.3333C11.5101 14.6667 11.6797 14.5964 11.8047 14.4714C11.9298 14.3464 12 14.1768 12 14V4.66666C12 4.48985 11.9298 4.32028 11.8047 4.19525C11.6797 4.07023 11.5101 3.99999 11.3333 3.99999H9.33333C9.33333 3.11593 8.98214 2.26809 8.35702 1.64297C7.7319 1.01785 6.88406 0.666656 6 0.666656C5.11595 0.666656 4.2681 1.01785 3.64298 1.64297C3.01786 2.26809 2.66667 3.11593 2.66667 3.99999ZM4 6.66666C4 7.19709 4.21071 7.7058 4.58579 8.08087C4.96086 8.45594 5.46957 8.66666 6 8.66666C6.53043 8.66666 7.03914 8.45594 7.41421 8.08087C7.78929 7.7058 8 7.19709 8 6.66666H9.33333C9.33333 7.55071 8.98214 8.39856 8.35702 9.02368C7.7319 9.6488 6.88406 9.99999 6 9.99999C5.11595 9.99999 4.2681 9.6488 3.64298 9.02368C3.01786 8.39856 2.66667 7.55071 2.66667 6.66666H4Z" /></svg>';
						}
						$output .= '</div>';
					}

					if ( isset( $attributes['productOptions']['wishlist'] ) && $attributes['productOptions']['wishlist'] ) {
						$wishlist_user_meta = get_user_meta( $attributes['userID'], 'cozy_block_wishlist_data', true );
						$classes            = array();
						$classes[]          = 'cozy-block-featured-product-tabs__util-icon-wrapper';
						$classes[]          = 'wishlist__icon-wrapper';
						$classes[]          = is_array( $wishlist_user_meta ) && is_user_logged_in() && in_array( intval( $product_data['id'] ), $wishlist_user_meta ) ? 'is-active' : '';
						$output            .= '<div class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '" data-product-id="' . esc_attr( $product_data['id'] ) . '" data-product-name="' . esc_attr( $product_data['title'] ) . '">';
						$output            .= '<svg viewBox="0 0 14 12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">';
						$output            .= '<path d="M12.6411 0.820517C11.1427 -0.430353 8.91423 -0.205357 7.53886 1.1848L7.0002 1.72854L6.46154 1.1848C5.08891 -0.205357 2.8577 -0.430353 1.35929 0.820517C-0.357861 2.25621 -0.448093 4.83294 1.0886 6.38917L6.37951 11.7409C6.7213 12.0864 7.27637 12.0864 7.61816 11.7409L12.9091 6.38917C14.4485 4.83294 14.3583 2.25621 12.6411 0.820517Z" />';
						$output            .= '</svg>';
						$output            .= '</div>';
					}

					if ( isset( $attributes['productOptions']['quickView'] ) && $attributes['productOptions']['quickView'] ) {
						$output .= '<div class="cozy-block-featured-product-tabs__util-icon-wrapper quick-view__icon-wrapper" data-product-id="' . esc_attr( $product_data['id'] ) . '">';
						$output .= '<svg viewBox="0 0 18 12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
									<path d="M17.8913 5.54375C16.1966 2.23719 12.8416 0 9 0C5.15843 0 1.80249 2.23875 0.108733 5.54406C0.0372461 5.68547 0 5.8417 0 6.00016C0 6.15861 0.0372461 6.31484 0.108733 6.45625C1.80342 9.76281 5.15843 12 9 12C12.8416 12 16.1975 9.76125 17.8913 6.45594C17.9628 6.31453 18 6.1583 18 5.99984C18 5.84139 17.9628 5.68516 17.8913 5.54375ZM9 10.5C8.10998 10.5 7.23995 10.2361 6.49993 9.74161C5.75991 9.24715 5.18313 8.54434 4.84253 7.72208C4.50194 6.89981 4.41282 5.99501 4.58646 5.12209C4.76009 4.24918 5.18868 3.44736 5.81801 2.81802C6.44735 2.18868 7.24918 1.7601 8.12209 1.58647C8.99501 1.41283 9.89981 1.50195 10.7221 1.84254C11.5443 2.18314 12.2472 2.75991 12.7416 3.49993C13.2361 4.23995 13.5 5.10998 13.5 6C13.5003 6.59103 13.3841 7.17632 13.1581 7.72242C12.932 8.26851 12.6005 8.7647 12.1826 9.18262C11.7647 9.60054 11.2685 9.932 10.7224 10.158C10.1763 10.3841 9.59103 10.5003 9 10.5ZM9 3C8.73223 3.00374 8.46618 3.04358 8.20906 3.11844C8.42101 3.40646 8.52271 3.7609 8.49574 4.11748C8.46876 4.47406 8.31489 4.80917 8.06203 5.06203C7.80917 5.31489 7.47406 5.46876 7.11748 5.49574C6.7609 5.52271 6.40646 5.42101 6.11843 5.20906C5.95442 5.81331 5.98403 6.45377 6.20308 7.04031C6.42214 7.62685 6.81961 8.12993 7.33956 8.47874C7.85951 8.82754 8.47575 9.00452 9.10155 8.98475C9.72735 8.96498 10.3312 8.74946 10.8281 8.36853C11.325 7.9876 11.6899 7.46044 11.8715 6.86125C12.0531 6.26205 12.0422 5.62099 11.8404 5.0283C11.6386 4.43561 11.256 3.92114 10.7465 3.55728C10.2369 3.19343 9.62611 2.99853 9 3Z" />';
						$output .= '</svg>';
						$output .= '</div>';
					}
					$output .= '</div>';
				}

				$output .= '</figure>';
			}

			$output .= '<div class="cozy-block-featured-product-tabs__product-detail">';

			if ( $attributes['productOptions']['categories'] && ! empty( $product_data['categories'] ) ) {
				$classes      = array();
				$classes[]    = 'cozy-block-featured-product-tabs__product-categories';
				$classes[]    = $attributes['categoryStyles']['hoverEffect'] ? 'has-hover-effect' : '';
				$output      .= '<div class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
				$open_new_tab = isset( $attributes['productOptions']['linkCat'], $attributes['productOptions']['catNewTab'] ) && $attributes['productOptions']['linkCat'] && $attributes['productOptions']['catNewTab'] ? '_blank' : '';
				foreach ( $product_data['categories'] as $cat_data ) {
					$has_cat_link = isset( $attributes['productOptions']['linkCat'] ) && $attributes['productOptions']['linkCat'] ? 'href="' . esc_url( $cat_data['link'] ) . '"' : '';
					$output      .= '<a ' . $has_cat_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $cat_data['name'] ) . '</a>';
				}
				$output .= '</div>';
			}

			if ( $attributes['productOptions']['title'] ) {
				$output       .= '<h4 class="cozy-block-featured-product-tabs__product-title">';
				$has_post_link = isset( $attributes['productOptions']['titleLinkPost'] ) && $attributes['productOptions']['titleLinkPost'] ? 'href="' . esc_url( $product_data['link'] ) . '"' : '';
				$open_new_tab  = isset( $attributes['productOptions']['titleLinkPost'], $attributes['productOptions']['titleLinkNewTab'] ) && $attributes['productOptions']['titleLinkPost'] && $attributes['productOptions']['titleLinkNewTab'] ? '_blank' : '';
				$output       .= '<a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $product_data['title'] ) . '</a>';
				$output       .= '</h4>';
			}

			if ( $attributes['productOptions']['content'] ) {
				$output .= '<p>' . cozy_create_excerpt( $product_data['content'], $attributes['productOptions']['excerpt'] ) . '</p>';
			}

			$price_rating_display = isset( $attributes['priceRatingWrapper']['display'] ) ? $attributes['priceRatingWrapper']['display'] : 'flex';

			$inline_styles   = array();
			$inline_styles[] = 'display:' . $price_rating_display . ';';
			$inline_styles[] = 'align-items:center';
			$inline_styles[] = 'flex-wrap:wrap';
			$inline_styles[] = 'justify-content:' . sanitize_text_field( $attributes['priceRatingWrapper']['justifyContent'] );
			$inline_styles[] = 'gap:' . cozy_addons_sanitize_dimension( $attributes['priceRatingWrapper']['gap'] );
			$output         .= '<div style="' . esc_attr( implode( ';', $inline_styles ) ) . '">';
			if ( $attributes['productOptions']['price'] ) {
				$output .= '<p class="cozy-block-featured-product-tabs__product-price">' . $product_data['price'] . '</p>';
			}
			if ( $attributes['productOptions']['rating'] && $product_data['review_count'] > 0 ) {
				$rating_percent = ( $product_data['rating'] / 5 * 100 ) . '%';
				$output        .= '<div class="cozy-block-featured-product-tabs__product-rating" style="font-size:14px;">';
				$output        .= '<div class="post__rating" style="display:inline;background: linear-gradient(90deg, #fcb900 ' . $rating_percent . ', rgba(0, 0, 0, 0.2) ' . $rating_percent . ')">';
				$output        .= '★★★★★';
				$output        .= '</div>';
				$output        .= '<span style="display:block;">(' . number_format( floatval( $product_data['rating'] ), 1 ) . ' out of ' . esc_html( $product_data['review_count'] ) . ' ' . _n( 'review', 'reviews', $product_data['review_count'], 'cozy-addons' ) . '.)</span>';
				$output        .= '</div>';
			}
			$output .= '</div>';

			if ( isset( $attributes['productOptions']['cartButton'] ) && $attributes['productOptions']['cartButton'] ) {
				$wc_product   = wc_get_product( $product_data['id'] );
				$product_type = $wc_product ? $wc_product->get_type() : 'simple';
				$in_stock     = $wc_product ? $wc_product->is_in_stock() : false;
				$use_link     = ( 'simple' !== $product_type ) || ! $in_stock;

				$cart_label = $wc_product ? $wc_product->add_to_cart_text() : __( 'Add to cart', 'cozy-addons' );

				$loader_svg = '<svg class="loader-icon display-none" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
        <path d="M7.99998 2.66666C9.72665 2.66666 11.2626 3.48666 12.238 4.762L10.6666 6.33333H14.6666V2.33333L13.1873 3.81266C12.5631 3.03781 11.773 2.41284 10.8753 1.98376C9.97754 1.55467 8.99499 1.33241 7.99998 1.33333C4.31798 1.33333 1.33331 4.318 1.33331 8H2.66665C2.66665 6.58551 3.22855 5.22896 4.22874 4.22876C5.22894 3.22857 6.58549 2.66666 7.99998 2.66666ZM13.3333 8C13.3333 9.11533 12.9837 10.2026 12.3336 11.1089C11.6835 12.0151 10.7656 12.6948 9.7091 13.0522C8.65259 13.4096 7.51062 13.4268 6.44382 13.1014C5.37703 12.776 4.4391 12.1243 3.76198 11.238L5.33331 9.66666H1.33331V13.6667L2.81265 12.1873C3.43687 12.9622 4.22694 13.5872 5.12468 14.0162C6.02242 14.4453 7.00497 14.6676 7.99998 14.6667C11.682 14.6667 14.6666 11.682 14.6666 8H13.3333Z" />
    </svg>';

				if ( $use_link ) {
					$product_link = ( 'external' === $product_type ) ? $wc_product->get_product_url() : $product_data['link'];
					$output      .= '<a href="' . esc_url( $product_link ) . '" class="post__cart-button-has-link">';
					$output      .= '<span class="cart-button__label">' . esc_html( $cart_label ) . '</span>';
					$output      .= '</a>';
				} else {
					$output .= '<div class="post__cart-button" data-product-id="' . esc_attr( $product_data['id'] ) . '">';
					$output .= $loader_svg;
					$output .= '<span class="cart-button__label">' . esc_html( $cart_label ) . '</span>';
					$output .= '</div>';
				}
			}

			$output .= '</div>';

			$output .= '</li>';
		}
	}
}

$index = 0;
foreach ( $cozy_featured_product_tabs as $key => $label ) {
	if ( $attributes['enableOptions'][ $key ] ) {
		$classes   = array();
		$classes[] = 'cozy-block-featured-product-tabs__body';
		$classes[] = 0 === $index ? 'active-content' : '';

		$output   .= '<div class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
		$classes   = array();
		$classes[] = 'cozy-block-featured-product-tabs__' . $attributes['display'] . '-wrapper';
		$classes[] = 'carousel' === $attributes['display'] ? 'swiper-wrapper' : '';
		$output   .= '<ul class="' . esc_attr( trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) ) . '">';
		// $output   .= $cozy_featured_product_tabs[ $key ];
		$output .= render_cozy_block_featured_product_tab_data( $key, $attributes, $output );
		$output .= '</ul>';
		$output .= '</div>';

		++$index;
	}
}
// End Content.

if ( 'carousel' === $attributes['display'] ) {
	if ( $attributes['navigation']['enabled'] ) {
		$output .= '<div class="swiper-button-prev"></div><div class="swiper-button-next"></div>';
	}
	if ( $attributes['pagination']['enabled'] ) {
		$output .= '<div class="swiper-pagination"></div>';
	}
}

/* Toast */
$output .= '<div class="cozy-block-featured-product-tabs__toast visibility-hidden"></div>';

if ( isset( $attributes['productOptions']['quickView'] ) && $attributes['productOptions']['quickView'] ) {
	/* Lightbox Wrapper*/
	$output .= '<div class="quick-view__lightbox-wrapper visibility-hidden">';
	$output .= '<div class="quick-view__lightbox">';
	$output .= '<div class="quick-view__lightbox-body-wrapper">';

	$output .= '<div class="spinner visibility-hidden"></div>';

	/* Lightbox Body */
	$output .= '<div class="quick-view__lightbox-body">';
	$output .= '</div>';

	$output .= '</div>';
	/* End Lightbox Body */

	$output .= '</div>';

	$output .= '</div>';
	/* End Lightbox Wrapper */
}

$output .= '</div>';

$font_families = array();

if ( isset( $attributes['tabHeading']['fontFamily'] ) && ! empty( $attributes['tabHeading']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['tabHeading']['fontFamily'] );
}
if ( isset( $attributes['tabStyles']['fontFamily'] ) && ! empty( $attributes['tabStyles']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['tabStyles']['fontFamily'] );
}
if ( isset( $attributes['saleBadge']['fontFamily'] ) && ! empty( $attributes['saleBadge']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['saleBadge']['fontFamily'] );
}
if ( isset( $attributes['categoryStyles']['fontFamily'] ) && ! empty( $attributes['categoryStyles']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['categoryStyles']['fontFamily'] );
}
if ( isset( $attributes['title']['fontFamily'] ) && ! empty( $attributes['title']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['title']['fontFamily'] );
}
if ( isset( $attributes['price']['fontFamily'] ) && ! empty( $attributes['price']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['price']['fontFamily'] );
}
if ( isset( $attributes['rating']['fontFamily'] ) && ! empty( $attributes['rating']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['rating']['fontFamily'] );
}
if ( isset( $attributes['cartButton']['fontFamily'] ) && ! empty( $attributes['cartButton']['fontFamily'] ) ) {
	$font_families[] = sanitize_text_field( $attributes['cartButton']['fontFamily'] );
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

$render = sprintf( '<div class="cozy-block-wrapper cozy-block-featured-product-tabs-wrapper"><div %1$s>%2$s</div></div>', $wrapper_attributes, $output );
echo $render;
