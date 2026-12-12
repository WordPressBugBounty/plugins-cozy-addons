<?php
/**
 * Server side of the Social Icons block: contact channels, display rules and the floating layouts.
 *
 * Ported from the Floating Icons module of the standalone Cozy Contact Hub plugin. Every setting lives on the
 * block (there is no option, post type or admin page), and nothing is shared with that plugin, so both can be
 * active together. Floating mode is Pro; src/social-icon/render.php checks for it.
 *
 * @package CozyAddons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Early, so other filters on this block get the final markup.
add_filter( 'render_block_cozy-block/social-icon-picker', 'cozy_addons_social_icon_render_child', 1, 3 );
add_filter( 'render_block_context', 'cozy_addons_social_icon_child_context', 10, 3 );

/**
 * Built-in channels and their default labels. Keep the ids in sync with CHANNELS in src/social-icon/edit/utils.js.
 *
 * @return array<string,string> Channel id => default label.
 */
function cozy_addons_social_icon_channels() {
	return array(
		'whatsapp'  => __( 'Chat on WhatsApp', 'cozy-addons' ),
		'call'      => __( 'Call Us', 'cozy-addons' ),
		'email'     => __( 'Email Us', 'cozy-addons' ),
		'facebook'  => __( 'Facebook', 'cozy-addons' ),
		'instagram' => __( 'Instagram', 'cozy-addons' ),
		'youtube'   => __( 'YouTube', 'cozy-addons' ),
		'tiktok'    => __( 'TikTok', 'cozy-addons' ),
		'messenger' => __( 'Messenger', 'cozy-addons' ),
		'linkedin'  => __( 'LinkedIn', 'cozy-addons' ),
		'viber'     => __( 'Viber', 'cozy-addons' ),
	);
}

/**
 * Reads one value from an attribute array as a trimmed, single-line string.
 *
 * @param mixed  $source   Attribute array.
 * @param string $key      Key to read.
 * @param string $fallback Returned when the key is missing or not a scalar.
 * @return string
 */
function cozy_addons_social_icon_text( $source, $key, $fallback = '' ) {
	return is_array( $source ) && isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? trim( sanitize_text_field( (string) $source[ $key ] ) ) : $fallback;
}

/**
 * Reads a destination or message without sanitize_text_field(), which strips encoded characters such as "%2B".
 * Callers validate the result, and it is escaped when printed.
 *
 * @param mixed  $source Attribute array.
 * @param string $key    Key to read.
 * @return string
 */
function cozy_addons_social_icon_raw( $source, $key ) {
	return is_array( $source ) && isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? trim( preg_replace( '/[\x00-\x09\x0B-\x1F\x7F]/', '', (string) $source[ $key ] ) ) : '';
}

/**
 * Reads one CSS colour or gradient. Anything that could load a file or end the declaration is dropped.
 *
 * @param mixed  $source   Attribute array.
 * @param string $key      Key to read.
 * @param string $fallback Returned when the value is missing or unsafe.
 * @return string
 */
function cozy_addons_social_icon_color( $source, $key, $fallback ) {
	$value = is_array( $source ) && isset( $source[ $key ] ) ? cozy_addons_form_css_value( $source[ $key ] ) : '';

	return preg_match( '/^[#a-z0-9(),.%\s\/_-]+$/i', $value ) && false === stripos( $value, 'url(' ) && false === strpos( $value, '/*' ) && false === strpos( $value, '//' ) ? $value : $fallback;
}

/**
 * Reads one number for CSS. PHP 7 writes floats with the decimal comma of the server's locale.
 *
 * @param mixed     $source   Attribute array.
 * @param string    $key      Key to read.
 * @param int|float $fallback Returned when the value is missing or not a number.
 * @return string
 */
function cozy_addons_social_icon_number( $source, $key, $fallback ) {
	$value = is_array( $source ) && isset( $source[ $key ] ) && is_numeric( $source[ $key ] ) ? (float) $source[ $key ] : $fallback;

	return str_replace( ',', '.', (string) $value );
}

/**
 * Reads one size for CSS. Mirrored by getLength() in src/social-icon/edit/utils.js.
 *
 * @param mixed  $source   Attribute array.
 * @param string $key      Key to read. A number is in px: sizes were saved without a unit before the controls had one.
 * @param string $fallback Returned when the size is missing or not valid.
 * @param bool   $percent  Whether it may be a percentage. Only for a radius, an offset or the padding.
 * @return string Size with its unit, also for 0, as calc() and min() need one.
 */
function cozy_addons_social_icon_length( $source, $key, $fallback, $percent = false ) {
	$value = cozy_addons_social_icon_text( $source, $key );

	if ( is_numeric( $value ) ) {
		return str_replace( ',', '.', (string) max( 0, (float) $value ) ) . 'px';
	}

	return preg_match( '/^(?:\d+\.?\d*|\.\d+)(px|em|rem|vw|vh|%)$/iD', $value, $match ) && ( $percent || '%' !== $match[1] ) ? $value : $fallback;
}

/**
 * Padding of the icon box on one device. Mirrored by renderBlockStyles() in src/social-icon/edit/styles.js.
 *
 * @param array  $box_styles The boxStyles attribute. Older blocks have one padding for every device.
 * @param string $device     desktop, tablet or mobile.
 * @param string $fallback   Used for a side without a valid size. When empty, the side keeps the size of the larger device.
 * @return string Declarations, without the empty ones.
 */
function cozy_addons_social_icon_padding( array $box_styles, $device, $fallback = '' ) {
	$padding = isset( $box_styles[ $device ]['padding'] ) ? $box_styles[ $device ]['padding'] : null;
	if ( null === $padding && 'desktop' === $device && isset( $box_styles['padding'] ) ) {
		$padding = $box_styles['padding'];
	}

	$css = '';
	foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
		$size = cozy_addons_social_icon_length( $padding, $side, $fallback, true );
		$css .= '' !== $size ? "padding-$side: $size;" : '';
	}

	return $css;
}

/* ---------- Icon colors ---------- */

/**
 * An icon's own colors, for its style attributes. They differ for every icon, so they are not part of the block's
 * CSS in render.php. With custom colors there are none, as the block's CSS sets them.
 *
 * Keep in sync with getIconStyles() in src/social-icon/edit/styles.js.
 *
 * @param array  $attrs        Icon block attributes.
 * @param string $view         stacked (a colored box) or default (only the icon).
 * @param string $layout       fill or outline.
 * @param string $color_layout default or custom.
 * @return array{box:string,icon:string} Declarations for the box and for the svg. Unescaped, may be empty.
 */
function cozy_addons_social_icon_styles( array $attrs, $view = 'stacked', $layout = 'fill', $color_layout = 'default' ) {
	$styles = array(
		'box'  => '',
		'icon' => '',
	);

	if ( 'custom' === $color_layout ) {
		return $styles;
	}

	if ( 'stacked' === $view ) {
		// The same color as the icon in the Default view. Without a background, the white icon could not be seen.
		// A gradient it cannot read a color from (named colors) stays, as a background can be a gradient.
		$background    = cozy_addons_social_icon_color( $attrs, 'bgDefaultColor', '#5253F9' );
		$solid         = cozy_addons_social_icon_solid( $background );
		$styles['box'] = 'background:' . ( '' !== $solid ? $solid : $background );
		$color         = cozy_addons_social_icon_color( $attrs, 'iconColor', '#fff' );
	} else {
		$color = cozy_addons_social_icon_solid( cozy_addons_social_icon_color( $attrs, 'iconDefaultColor', '' ) );
	}

	if ( '' !== $color ) {
		$styles['icon'] = ( 'outline' === $layout ? 'stroke:' : 'fill:' ) . $color;
	}

	return $styles;
}

/**
 * A gradient's first color. Brand colors are plain, and an SVG cannot be painted with a gradient.
 *
 * Instagram's library color was a gradient up to 2.2.31, and icons saved it: it becomes the current one.
 * Keep in sync with solid() in src/social-icon/edit/styles.js.
 *
 * @param string $color Sanitized color or gradient.
 * @return string Color, or an empty string for a gradient without a color it can read.
 */
function cozy_addons_social_icon_solid( $color ) {
	if ( 'linear-gradient(180deg,#da5353-38.62%,#595ff461.38%)' === strtolower( preg_replace( '/\s+/', '', $color ) ) ) {
		return '#f00075';
	}
	if ( false === stripos( $color, 'gradient(' ) ) {
		return $color;
	}

	return preg_match( '/#[0-9a-f]{3,8}\b|(?:rgb|hsl)a?\([^()]*\)/i', $color, $match ) ? $match[0] : '';
}

/**
 * Prints declarations as a style attribute, or nothing.
 *
 * @param string $declarations Sanitized CSS declarations.
 * @return string
 */
function cozy_addons_social_icon_style_attr( $declarations ) {
	return '' !== $declarations ? ' style="' . esc_attr( $declarations ) . '"' : '';
}

/**
 * Gives the Icon blocks the layout options of their list. They are only registered in JS, so WordPress does not
 * pass them the block context on the server.
 *
 * @param array         $context Block context.
 * @param array         $parsed  Parsed block.
 * @param WP_Block|null $parent  Parent block.
 * @return array
 */
function cozy_addons_social_icon_child_context( $context, $parsed, $parent = null ) {
	if ( isset( $parsed['blockName'] ) && 'cozy-block/social-icon-picker' === $parsed['blockName'] && $parent instanceof WP_Block ) {
		foreach ( array( 'view', 'layout', 'iconColorLayout' ) as $option ) {
			if ( isset( $parent->attributes[ $option ] ) ) {
				$context[ $option ] = $parent->attributes[ $option ];
			}
		}
	}

	return $context;
}

/* ---------- Destinations ---------- */

/**
 * Protocols a link may use. They are passed to each esc_url() call; the site's own list is not changed.
 *
 * @param string $channel Channel id, empty for a custom link.
 * @return string[]
 */
function cozy_addons_social_icon_protocols( $channel ) {
	$protocols = array( 'http', 'https', 'tel', 'mailto', 'sms' );
	if ( 'viber' === $channel ) {
		$protocols[] = 'viber';
	}

	return $protocols;
}

/**
 * Validates a full web address.
 *
 * @param string $value Address.
 * @return string The address, or an empty string.
 */
function cozy_addons_social_icon_web_url( $value ) {
	$url = esc_url_raw( $value, array( 'http', 'https' ) );
	if ( $url && filter_var( $url, FILTER_VALIDATE_URL ) ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( $host && false !== strpos( $host, '.' ) ) {
			return $url;
		}
	}

	return '';
}

/**
 * Builds a profile link from a full address or a username.
 *
 * @param string $value Address or username.
 * @param string $base  Address the username is added to.
 * @param int    $min   Shortest username.
 * @return string
 */
function cozy_addons_social_icon_profile_url( $value, $base, $min = 2 ) {
	if ( preg_match( '#^https?://#i', $value ) ) {
		return cozy_addons_social_icon_web_url( $value );
	}
	$user = ltrim( $value, '@' );

	return preg_match( '/^[\w.]{' . (int) $min . ',64}$/', $user ) ? $base . $user : '';
}

/**
 * Link of one Icon block. Keep the rules in sync with check() in src/social-icon/edit/utils.js.
 *
 * @param array $attrs Attributes of the cozy-block/social-icon-picker block.
 * @return string Unescaped link, or an empty string when there is no valid destination.
 */
function cozy_addons_social_icon_href( array $attrs ) {
	$channel = cozy_addons_social_icon_text( $attrs, 'channel' );

	if ( '' === $channel ) {
		$url = cozy_addons_social_icon_raw( $attrs, 'url' );

		return '' === $url || '#' === $url ? '' : esc_url_raw( $url, cozy_addons_social_icon_protocols( '' ) );
	}

	$value  = cozy_addons_social_icon_raw( $attrs, 'value' );
	$extra  = cozy_addons_social_icon_raw( $attrs, 'extra' );
	$digits = preg_replace( '/\D/', '', $value );
	$phone  = strlen( $digits ) >= 7;

	switch ( $channel ) {
		case 'whatsapp':
			return $phone ? 'https://wa.me/' . $digits . ( '' !== $extra ? '?text=' . rawurlencode( $extra ) : '' ) : '';
		case 'call':
			return $phone ? 'tel:' . ( 0 === strpos( $value, '+' ) ? '+' : '' ) . $digits : '';
		case 'email':
			return is_email( $value ) ? 'mailto:' . $value . ( '' !== $extra ? '?subject=' . rawurlencode( $extra ) : '' ) : '';
		case 'facebook':
		case 'youtube':
		case 'linkedin':
			return cozy_addons_social_icon_web_url( $value );
		case 'instagram':
			return cozy_addons_social_icon_profile_url( $value, 'https://www.instagram.com/' );
		case 'tiktok':
			return cozy_addons_social_icon_profile_url( $value, 'https://www.tiktok.com/@' );
		case 'messenger':
			return cozy_addons_social_icon_profile_url( $value, 'https://m.me/', 3 );
		case 'viber':
			if ( preg_match( '#^viber://\S+$#i', $extra ) ) {
				return esc_url_raw( $extra, array( 'viber' ) );
			}
			if ( preg_match( '#^https?://#i', $extra ) ) {
				return cozy_addons_social_icon_web_url( $extra );
			}
			return $phone ? 'viber://chat?number=%2B' . $digits : '';
	}

	return '';
}

/**
 * The drawing of one Icon block.
 *
 * The block is only registered in JS, so its default icon is filled in here. Keep it in sync with
 * src/social-icon/social-icon-picker/attributes.js.
 *
 * @param array $attrs Icon block attributes.
 * @return array{path:string,view_box:string} Unescaped.
 */
function cozy_addons_social_icon_shape( array $attrs ) {
	$box      = isset( $attrs['iconViewBox'] ) && is_array( $attrs['iconViewBox'] ) ? $attrs['iconViewBox'] : array();
	$view_box = array();
	foreach ( array(
		'vx' => 0,
		'vy' => 0,
		'vw' => 14,
		'vh' => 25,
	) as $key => $fallback ) {
		$view_box[] = cozy_addons_social_icon_number( $box, $key, $fallback );
	}

	return array(
		'path'     => cozy_addons_social_icon_text( $attrs, 'iconPath', 'M12.5122 14.0625L13.2065 9.53809H8.86523V6.60205C8.86523 5.36426 9.47168 4.15771 11.416 4.15771H13.3896V0.305664C13.3896 0.305664 11.5986 0 9.88623 0C6.31104 0 3.97412 2.16699 3.97412 6.08984V9.53809H0V14.0625H3.97412V25H8.86523V14.0625H12.5122Z' ),
		'view_box' => implode( ' ', $view_box ),
	);
}

/**
 * Name of a library icon, found by its path. Older blocks do not save which icon they use.
 *
 * @param string $path SVG path.
 * @return string Name, or an empty string for an icon that is not in the library.
 */
function cozy_addons_social_icon_library_name( $path ) {
	static $names = null;

	if ( null === $names ) {
		$names = array();
		foreach ( \CozyAddons\Icons::get_cozy_social_icon_collection() as $icon ) {
			if ( preg_match( '/d="([^"]+)"/', $icon['logo'], $match ) ) {
				$names[ $match[1] ] = $icon['name'];
			}
		}
	}

	return isset( $names[ $path ] ) ? $names[ $path ] : '';
}

/**
 * Name of one Icon block: its label, the channel, the library icon, or the site it links to.
 *
 * Mirrored by getLabel() in src/social-icon/edit/utils.js.
 *
 * @param array  $attrs Icon block attributes.
 * @param string $href  Link.
 * @return string
 */
function cozy_addons_social_icon_label( array $attrs, $href ) {
	$label = cozy_addons_social_icon_text( $attrs, 'label' );
	if ( '' !== $label ) {
		return $label;
	}

	$channels = cozy_addons_social_icon_channels();
	$channel  = cozy_addons_social_icon_text( $attrs, 'channel' );
	if ( isset( $channels[ $channel ] ) ) {
		return $channels[ $channel ];
	}

	$name = cozy_addons_social_icon_library_name( cozy_addons_social_icon_shape( $attrs )['path'] );
	if ( '' !== $name ) {
		return $name;
	}

	$host = preg_match( '#^https?://#i', $href ) ? (string) wp_parse_url( $href, PHP_URL_HOST ) : '';

	return '' !== $host ? preg_replace( '/^www\./i', '', $host ) : __( 'Link', 'cozy-addons' );
}

/**
 * Adds the new tab notice to a name.
 *
 * @param string $label   Name.
 * @param bool   $new_tab Whether the link opens in a new tab.
 * @return string
 */
function cozy_addons_social_icon_spoken_label( $label, $new_tab ) {
	/* translators: %s: name of the link */
	return $new_tab ? sprintf( __( '%s (opens in a new tab)', 'cozy-addons' ), $label ) : $label;
}

/**
 * Whether an Icon block is turned on.
 *
 * @param array $attrs Icon block attributes.
 * @return bool
 */
function cozy_addons_social_icon_enabled( array $attrs ) {
	return ! isset( $attrs['enabled'] ) || false !== $attrs['enabled'];
}

/**
 * Inline icons: one list item.
 *
 * Built from the attributes, not from the saved markup, so published pages get the same accessible markup
 * whichever version of the block saved them. Keep it in sync with src/social-icon/social-icon-picker/save.js.
 *
 * @param string        $content  Saved markup.
 * @param array         $block    Parsed block.
 * @param WP_Block|null $instance Block, with the layout options of the list in its context.
 * @return string
 */
function cozy_addons_social_icon_render_child( $content, $block, $instance = null ) {
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

	// Already removed by another filter (e.g. a visibility plugin), or turned off.
	if ( '' === trim( (string) $content ) || ! cozy_addons_social_icon_enabled( $attrs ) ) {
		return '';
	}

	$channel = cozy_addons_social_icon_text( $attrs, 'channel' );
	$href    = cozy_addons_social_icon_href( $attrs );
	$link    = '' !== $href ? esc_url( $href, cozy_addons_social_icon_protocols( $channel ) ) : '';
	if ( '' === $link && '' !== $channel ) {
		return '';
	}
	if ( '' === $link && '#' === cozy_addons_social_icon_raw( $attrs, 'url' ) ) {
		$link = '#';
	}

	$new_tab = '' !== $link && ! preg_match( '/^(#|tel:|mailto:|sms:|viber:)/i', $link );
	$shape   = cozy_addons_social_icon_shape( $attrs );
	$context = $instance instanceof WP_Block ? $instance->context : array();
	$styles  = cozy_addons_social_icon_styles( $attrs, $context['view'] ?? 'stacked', $context['layout'] ?? 'fill', $context['iconColorLayout'] ?? 'default' );

	$classes = array( 'wp-block-cozy-block-social-icon-picker', 'cozy-block-social-icon__item' );
	if ( isset( $attrs['className'] ) && is_string( $attrs['className'] ) ) {
		$classes = array_merge( $classes, preg_split( '/\s+/', $attrs['className'], -1, PREG_SPLIT_NO_EMPTY ) );
	}

	$inner  = '<span class="cozy-block-social-icon-picker"' . cozy_addons_social_icon_style_attr( $styles['box'] ) . '>';
	$inner .= '<svg viewBox="' . esc_attr( $shape['view_box'] ) . '" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"' . cozy_addons_social_icon_style_attr( $styles['icon'] ) . '><path d="' . esc_attr( $shape['path'] ) . '"></path></svg></span>';
	$inner .= '<span class="cozy-block-social-icon__label">' . esc_html( cozy_addons_social_icon_spoken_label( cozy_addons_social_icon_label( $attrs, $href ), $new_tab ) ) . '</span>';

	// Without a destination there is nothing to follow, so it is not a link.
	$inner = '' !== $link
		? '<a class="cozy-block-social-icon__link" href="' . $link . '"' . ( $new_tab ? ' target="_blank"' : '' ) . ' rel="noopener">' . $inner . '</a>'
		: '<span class="cozy-block-social-icon__link">' . $inner . '</span>';

	return '<li class="' . esc_attr( cozy_addons_sanitize_html_class( $classes ) ) . '">' . $inner . '</li>';
}

/**
 * Inline icons: makes the wrapper a list. It was saved as a <div> before the icons became list items.
 *
 * @param string $content Social Icons block content.
 * @return string Empty when there are no icons to show, as an empty list should not be announced.
 */
function cozy_addons_social_icon_list( $content ) {
	if ( false === strpos( $content, '<li ' ) ) {
		return '';
	}

	return preg_replace( '/^(\s*)<div(\s+class="cozy-block-social-icon\b.*)<\/div>(\s*)$/s', '$1<ul role="list"$2</ul>$3', $content );
}

/* ---------- Floating mode (Pro) ---------- */

/**
 * Fills in and validates the floating settings. A saved object replaces the whole block.json default, so any key
 * may be missing. Keep the defaults and limits in sync with block.json and src/social-icon/edit/utils.js.
 * Texts have no block.json default, so the ones below can be translated. An empty text stays empty.
 *
 * @param array $attributes Social Icons block attributes.
 * @return array{floating:array,rules:array,hours:array}
 */
function cozy_addons_social_icon_settings( array $attributes ) {
	$group = static function ( $key ) use ( $attributes ) {
		return isset( $attributes[ $key ] ) && is_array( $attributes[ $key ] ) ? $attributes[ $key ] : array();
	};
	$flag  = static function ( $source, $key, $fallback ) {
		return isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? rest_sanitize_boolean( $source[ $key ] ) : $fallback;
	};
	$int   = static function ( $source, $key, $fallback, $min, $max ) {
		return isset( $source[ $key ] ) && is_numeric( $source[ $key ] ) ? max( $min, min( $max, (int) $source[ $key ] ) ) : $fallback;
	};
	$pick  = static function ( $source, $key, array $allowed ) {
		return isset( $source[ $key ] ) && in_array( $source[ $key ], $allowed, true ) ? $source[ $key ] : $allowed[0];
	};
	$time  = static function ( $source, $key, $fallback ) {
		return isset( $source[ $key ] ) && is_string( $source[ $key ] ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $source[ $key ] ) ? $source[ $key ] : $fallback;
	};

	$f = $group( 'floating' );
	$r = $group( 'displayRules' );
	$h = $group( 'businessHours' );

	// Button sizes that were saved by name. Keep in sync with SIZES in src/social-icon/edit/utils.js.
	$sizes = array(
		'small'  => '44px',
		'medium' => '52px',
		'large'  => '60px',
	);
	$size  = cozy_addons_social_icon_text( $f, 'size' );

	$days = isset( $h['days'] ) && is_array( $h['days'] ) ? array_filter( $h['days'], 'is_numeric' ) : array( 1, 2, 3, 4, 5 );

	return array(
		'floating' => array(
			'layout'      => $pick( $f, 'layout', array( 'panel', 'buttons' ) ),
			'direction'   => $pick( $f, 'direction', array( 'vertical', 'horizontal' ) ),
			'closeButton' => $flag( $f, 'closeButton', true ),
			'showLabels'  => $flag( $f, 'showLabels', true ),
			'label'       => cozy_addons_social_icon_text( $f, 'label', __( 'Contact Us', 'cozy-addons' ) ),
			'title'       => cozy_addons_social_icon_text( $f, 'title', __( 'How can we help?', 'cozy-addons' ) ),
			'subtitle'    => cozy_addons_social_icon_text( $f, 'subtitle', __( 'Choose your preferred way to connect.', 'cozy-addons' ) ),
			'welcome'     => isset( $f['welcome'] ) && is_scalar( $f['welcome'] ) ? trim( sanitize_textarea_field( (string) $f['welcome'] ) ) : '',
			'credit'      => $flag( $f, 'credit', true ),
			'newTab'      => $flag( $f, 'newTab', true ),
			'delay'       => $int( $f, 'delay', 0, 0, 60 ),
			'icon'        => $pick( $f, 'icon', array( 'message', 'phone', 'headset', 'circle' ) ),
			'color'       => cozy_addons_social_icon_color( $f, 'color', '#5253F9' ),
			'size'        => isset( $sizes[ $size ] ) ? $sizes[ $size ] : cozy_addons_social_icon_length( $f, 'size', '52px' ),
			'radius'      => cozy_addons_social_icon_length( $f, 'radius', '16px', true ),
			'position'    => $pick( $f, 'position', array( 'right', 'left' ) ),
			'offsetX'     => cozy_addons_social_icon_length( $f, 'offsetX', '20px', true ),
			'offsetY'     => cozy_addons_social_icon_length( $f, 'offsetY', '20px', true ),
			'theme'       => $pick( $f, 'theme', array( 'light', 'dark', 'auto' ) ),
			'zIndex'      => $int( $f, 'zIndex', 99999, 1, 2147483647 ),
		),
		'rules'    => array(
			'desktop'      => $flag( $r, 'desktop', true ),
			'mobile'       => $flag( $r, 'mobile', true ),
			// Mobile screens get the sticky bar instead of the floating icons.
			'mobileBar'    => $flag( $r, 'mobileBar', false ),
			'breakpoint'   => $int( $r, 'breakpoint', 768, 320, 1200 ),
			'hideLoggedIn' => $flag( $r, 'hideLoggedIn', false ),
		),
		'hours'    => array(
			'enabled'     => $flag( $h, 'enabled', false ),
			'mode'        => $pick( $h, 'mode', array( 'badge', 'hide' ) ),
			'days'        => array_values( array_intersect( range( 0, 6 ), array_map( 'intval', $days ) ) ),
			'from'        => $time( $h, 'from', '09:00' ),
			'to'          => $time( $h, 'to', '17:00' ),
			'onlineText'  => cozy_addons_social_icon_text( $h, 'onlineText', __( 'We\'re online now', 'cozy-addons' ) ),
			'offlineText' => cozy_addons_social_icon_text( $h, 'offlineText', __( 'We\'re offline. Leave a message and we\'ll reply soon.', 'cozy-addons' ) ),
		),
	);
}

/**
 * Whether the floating icons show on the current request.
 *
 * @param array $rules      Display rules from cozy_addons_social_icon_settings().
 * @param array $attributes Social Icons block attributes, passed to the filter.
 * @return bool
 */
function cozy_addons_social_icon_should_display( array $rules, array $attributes ) {
	if ( is_admin() || is_feed() || is_embed() || is_customize_preview() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( ! $rules['desktop'] && ! $rules['mobile'] ) {
		return false;
	}
	if ( $rules['hideLoggedIn'] && is_user_logged_in() ) {
		return false;
	}

	/**
	 * Filters whether the Social Icons block shows its floating icons on the current page.
	 *
	 * @param bool  $show       Whether to show them. Default true.
	 * @param array $attributes Block attributes.
	 */
	return (bool) apply_filters( 'cozy_addons_social_icon_should_display', true, $attributes );
}

/**
 * An outline icon for the floating button. Keep in sync with UI_ICONS in src/social-icon/edit/utils.js.
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function cozy_addons_social_icon_ui_icon( $name ) {
	$icons = array(
		'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
		'phone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		'headset' => '<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>',
		'circle'  => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'close'   => '<path d="M18 6 6 18M6 6l12 12"/>',
	);

	return '<svg class="cozy-addons-social-float__ui-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Icons that can be shown: turned on, with a valid destination.
 *
 * @param mixed $blocks Parsed inner blocks.
 * @return array[]
 */
function cozy_addons_social_icon_items( $blocks ) {
	$items = array();

	foreach ( is_array( $blocks ) ? $blocks : array() as $block ) {
		if ( ! isset( $block['blockName'] ) || 'cozy-block/social-icon-picker' !== $block['blockName'] ) {
			continue;
		}

		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$href  = cozy_addons_social_icon_enabled( $attrs ) ? cozy_addons_social_icon_href( $attrs ) : '';
		// Escaped once, here: esc_url() returns an empty string for a link it does not accept.
		$link = '' !== $href ? esc_url( $href, cozy_addons_social_icon_protocols( cozy_addons_social_icon_text( $attrs, 'channel' ) ) ) : '';
		if ( '' === $link ) {
			continue;
		}

		$items[] = array(
			'link'   => $link,
			'web'    => (bool) preg_match( '#^https?://#i', $href ),
			'label'  => cozy_addons_social_icon_label( $attrs, $href ),
			// A colored box with the icon on it, like the Stacked view.
			'styles' => cozy_addons_social_icon_styles( $attrs ),
		) + cozy_addons_social_icon_shape( $attrs );
	}

	return $items;
}

/**
 * Renders the floating icons. The markup starts hidden; frontend/social-icon.js shows it.
 *
 * @param array $attributes   Social Icons block attributes.
 * @param mixed $inner_blocks Parsed Icon blocks.
 * @return array{html:string,css:string} Empty strings when there is nothing to show.
 */
function cozy_addons_social_icon_render_floating( array $attributes, $inner_blocks ) {
	$empty    = array(
		'html' => '',
		'css'  => '',
	);
	$settings = cozy_addons_social_icon_settings( $attributes );
	$f        = $settings['floating'];
	$rules    = $settings['rules'];
	$hours    = $settings['hours'];

	if ( ! cozy_addons_social_icon_should_display( $rules, $attributes ) ) {
		return $empty;
	}

	$items = cozy_addons_social_icon_items( $inner_blocks );
	if ( ! $items ) {
		return $empty;
	}

	$bar = $rules['mobile'] && $rules['mobileBar'] ? cozy_addons_social_icon_render_bar( $attributes, $settings, $items ) : $empty;
	if ( ! $rules['desktop'] && '' !== $bar['html'] ) {
		// The bar is all that shows.
		return $bar;
	}

	$is_panel = 'panel' === $f['layout'];
	// Individual buttons without the close button are always open.
	$pinned  = ! $is_panel && ! $f['closeButton'];
	$uid     = wp_unique_id( 'cozy-addons-social-float-' );
	$content = $uid . '-content';

	// Flex layouts run from the right in RTL, so the side classes that align them are swapped there.
	$side    = ( 'right' === $f['position'] ) !== is_rtl() ? 'right' : 'left';
	$classes = array( 'cozy-addons-social-float', 'is-' . $f['layout'], 'is-' . $side, 'is-theme-' . $f['theme'] );
	if ( isset( $attributes['className'] ) && is_string( $attributes['className'] ) ) {
		$classes = array_merge( $classes, preg_split( '/\s+/', $attributes['className'], -1, PREG_SPLIT_NO_EMPTY ) );
	}

	$config = array(
		'delay'  => $f['delay'],
		'pinned' => $pinned,
	);
	if ( $hours['enabled'] ) {
		$config['hours'] = cozy_addons_social_icon_hours_config( $hours );
	}

	// Names that are not visible in the link are still read by screen readers, and shown as a tooltip.
	$link_attrs = static function ( $item, $named ) use ( $f ) {
		return ' href="' . $item['link'] . '"' . ( $named ? '' : ' title="' . esc_attr( $item['label'] ) . '"' )
			. ( $f['newTab'] && $item['web'] ? ' target="_blank" rel="noopener noreferrer"' : '' );
	};
	$hidden = static function ( $text ) {
		return '<span class="cozy-addons-social-float__hidden">' . esc_html( $text ) . '</span>';
	};
	$spoken = static function ( $item ) use ( $f ) {
		return cozy_addons_social_icon_spoken_label( $item['label'], $f['newTab'] && $item['web'] );
	};
	$svg    = static function ( $item ) {
		return '<svg class="cozy-addons-social-float__icon" viewBox="' . esc_attr( $item['view_box'] ) . '" aria-hidden="true" focusable="false"' . cozy_addons_social_icon_style_attr( $item['styles']['icon'] ) . '><path d="' . esc_attr( $item['path'] ) . '"/></svg>';
	};

	$html = '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( cozy_addons_sanitize_html_class( $classes ) ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '" hidden>';

	if ( $is_panel ) {
		$html .= '<div id="' . esc_attr( $content ) . '" class="cozy-addons-social-float__panel cozy-addons-social-float__in" role="dialog" aria-label="' . esc_attr( '' !== $f['title'] ? $f['title'] : __( 'Contact options', 'cozy-addons' ) ) . '" tabindex="-1" data-content hidden>';
		$html .= '<div class="cozy-addons-social-float__header"><div class="cozy-addons-social-float__heading">';
		$html .= '' !== $f['title'] ? '<div class="cozy-addons-social-float__title">' . esc_html( $f['title'] ) . '</div>' : '';
		$html .= '' !== $f['subtitle'] ? '<div class="cozy-addons-social-float__subtitle">' . esc_html( $f['subtitle'] ) . '</div>' : '';
		$html .= '</div><button type="button" class="cozy-addons-social-float__close" aria-label="' . esc_attr__( 'Close contact panel', 'cozy-addons' ) . '" data-close>' . cozy_addons_social_icon_ui_icon( 'close' ) . '</button></div>';
		$html .= '<div class="cozy-addons-social-float__body">';
		$html .= '' !== $f['welcome'] ? '<p class="cozy-addons-social-float__welcome">' . nl2br( esc_html( $f['welcome'] ) ) . '</p>' : '';
		if ( $hours['enabled'] && 'badge' === $hours['mode'] ) {
			$html .= '<div class="cozy-addons-social-float__status" data-status><i aria-hidden="true"></i>';
			$html .= '<span class="cozy-addons-social-float__online">' . esc_html( $hours['onlineText'] ) . '</span>';
			$html .= '<span class="cozy-addons-social-float__offline">' . esc_html( $hours['offlineText'] ) . '</span></div>';
		}
		$html .= '<ul role="list" class="' . ( $f['showLabels'] ? 'cozy-addons-social-float__list' : 'cozy-addons-social-float__list is-icons' ) . '">';
		foreach ( $items as $i => $item ) {
			$html .= '<li class="cozy-addons-social-float__in" style="animation-delay:' . (int) $i * 50 . 'ms"><a class="cozy-addons-social-float__item"' . $link_attrs( $item, $f['showLabels'] ) . '>';
			$html .= '<span class="cozy-addons-social-float__tile"' . cozy_addons_social_icon_style_attr( $item['styles']['box'] ) . '>' . $svg( $item ) . '</span>';
			if ( ! $f['showLabels'] ) {
				$html .= $hidden( $spoken( $item ) );
			} else {
				$html .= '<span class="cozy-addons-social-float__name">' . esc_html( $item['label'] ) . '</span>';
				$html .= $f['newTab'] && $item['web'] ? $hidden( __( '(opens in a new tab)', 'cozy-addons' ) ) : '';
			}
			$html .= '</a></li>';
		}
		$html .= '</ul></div>';
		if ( $f['credit'] ) {
			$html .= '<div class="cozy-addons-social-float__credit">' . sprintf(
				/* translators: %s: Cozy Blocks */
				esc_html__( 'Powered by %s', 'cozy-addons' ),
				'<strong>Cozy Blocks</strong>'
			) . '</div>';
		}
		$html .= '</div>';
	} else {
		$show_tags = $f['showLabels'] && 'vertical' === $f['direction'];
		$last      = count( $items ) - 1;

		$html .= '<ul role="list" id="' . esc_attr( $content ) . '" class="cozy-addons-social-float__buttons is-' . esc_attr( $f['direction'] ) . '" data-content' . ( $pinned ? '' : ' hidden' ) . '>';
		foreach ( $items as $i => $item ) {
			// Buttons that open from the floating button appear from the bottom up.
			$html .= '<li class="cozy-addons-social-float__row cozy-addons-social-float__in" style="animation-delay:' . (int) ( $pinned ? $i : $last - $i ) * 50 . 'ms">';
			$html .= $show_tags ? '<span class="cozy-addons-social-float__tag" aria-hidden="true">' . esc_html( $item['label'] ) . '</span>' : '';
			$html .= '<a class="cozy-addons-social-float__button"' . cozy_addons_social_icon_style_attr( $item['styles']['box'] ) . $link_attrs( $item, false ) . '>' . $svg( $item ) . $hidden( $spoken( $item ) ) . '</a></li>';
		}
		$html .= '</ul>';
	}

	if ( ! $pinned ) {
		$label = '' !== $f['label'] ? $f['label'] : __( 'Contact Us', 'cozy-addons' );
		$html .= '<button type="button" class="cozy-addons-social-float__launcher" aria-expanded="false" aria-controls="' . esc_attr( $content ) . '"' . ( $is_panel ? ' aria-haspopup="dialog"' : ' aria-label="' . esc_attr( $label ) . '"' ) . ' data-toggle>';
		$html .= '<span class="cozy-addons-social-float__open-icon">' . cozy_addons_social_icon_ui_icon( $f['icon'] ) . '</span>';
		$html .= '<span class="cozy-addons-social-float__close-icon">' . cozy_addons_social_icon_ui_icon( 'close' ) . '</span>';
		$html .= $is_panel ? '<span class="cozy-addons-social-float__label">' . esc_html( $label ) . '</span>' : '';
		$html .= '</button>';
	}

	$html .= '</div>';

	$button_radius = "min({$f['radius']}, {$f['size']} / 2)";

	// Except for the position, keep in sync with renderFloatingStyles() in src/social-icon/edit/styles.js.
	$block_styles = "
#$uid {
	{$f['position']}: {$f['offsetX']};
	bottom: calc({$f['offsetY']} + env(safe-area-inset-bottom, 0px));
	z-index: {$f['zIndex']};
	max-width: calc(100% - {$f['offsetX']} * 2);
}
#$uid .cozy-addons-social-float__launcher {
	min-width: {$f['size']};
	height: {$f['size']};
	border-radius: $button_radius;
}
#$uid .cozy-addons-social-float__launcher, #$uid .cozy-addons-social-float__header {
	background: {$f['color']};
}
#$uid .cozy-addons-social-float__panel {
	border-radius: min({$f['radius']}, 24px);
}
#$uid .cozy-addons-social-float__button {
	width: {$f['size']};
	height: {$f['size']};
	border-radius: $button_radius;
}
#$uid .cozy-addons-social-float__launcher:focus-visible, #$uid .cozy-addons-social-float__close:focus-visible, #$uid .cozy-addons-social-float__button:focus-visible {
	box-shadow: 0 0 0 3px {$f['color']};
}
@media (max-width:{$rules['breakpoint']}px){#$uid" . ( $rules['mobile'] && ! $rules['mobileBar'] ? ' .cozy-addons-social-float__tag{display:none}' : '{display:none!important}' ) . '}
';
	if ( ! $rules['desktop'] ) {
		$block_styles .= '@media (min-width:' . ( $rules['breakpoint'] + 1 ) . "px){#$uid{display:none!important}}\n";
	}

	return array(
		'html' => $html . $bar['html'],
		'css'  => $block_styles . $bar['css'],
	);
}

/**
 * Business hours for frontend/social-icon.js.
 *
 * @param array $hours Business hours from cozy_addons_social_icon_settings().
 * @return array
 */
function cozy_addons_social_icon_hours_config( array $hours ) {
	return array(
		'mode'   => $hours['mode'],
		'days'   => $hours['days'],
		'from'   => $hours['from'],
		'to'     => $hours['to'],
		// Minutes from UTC in the site's timezone, including daylight saving time.
		'offset' => (int) round( wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) ) / MINUTE_IN_SECONDS ),
	);
}

/**
 * Renders the sticky bar: the icons in a row along the bottom of the screen, on screens up to the mobile breakpoint.
 * Like the floating icons, it starts hidden and frontend/social-icon.js shows it.
 *
 * @param array   $attributes Social Icons block attributes.
 * @param array   $settings   From cozy_addons_social_icon_settings().
 * @param array[] $items      From cozy_addons_social_icon_items().
 * @return array{html:string,css:string}
 */
function cozy_addons_social_icon_render_bar( array $attributes, array $settings, array $items ) {
	$f       = $settings['floating'];
	$rules   = $settings['rules'];
	$hours   = $settings['hours'];
	$uid     = wp_unique_id( 'cozy-addons-social-float-' );
	$classes = array( 'cozy-addons-social-float', 'is-bar', 'is-theme-' . $f['theme'] );
	if ( isset( $attributes['className'] ) && is_string( $attributes['className'] ) ) {
		$classes = array_merge( $classes, preg_split( '/\s+/', $attributes['className'], -1, PREG_SPLIT_NO_EMPTY ) );
	}

	$config = array(
		'delay'  => $f['delay'],
		'pinned' => true,
		// The page gets space below its content, so the bar does not cover the footer.
		'bar'    => true,
	);
	if ( $hours['enabled'] ) {
		$config['hours'] = cozy_addons_social_icon_hours_config( $hours );
	}

	$html  = '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( cozy_addons_sanitize_html_class( $classes ) ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '" hidden>';
	$html .= '<nav class="cozy-addons-social-float__bar" aria-label="' . esc_attr__( 'Contact options', 'cozy-addons' ) . '">';
	$html .= '<ul role="list" class="' . ( $f['showLabels'] ? 'cozy-addons-social-float__actions' : 'cozy-addons-social-float__actions is-icons' ) . '" data-content>';
	foreach ( $items as $item ) {
		$new_tab = $f['newTab'] && $item['web'];
		// Names that are not visible in the link are still read by screen readers, and shown as a tooltip.
		$html .= '<li><a class="cozy-addons-social-float__action" href="' . $item['link'] . '"' . ( $f['showLabels'] ? '' : ' title="' . esc_attr( $item['label'] ) . '"' ) . ( $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>';
		$html .= '<span class="cozy-addons-social-float__tile"' . cozy_addons_social_icon_style_attr( $item['styles']['box'] ) . '>';
		$html .= '<svg class="cozy-addons-social-float__icon" viewBox="' . esc_attr( $item['view_box'] ) . '" aria-hidden="true" focusable="false"' . cozy_addons_social_icon_style_attr( $item['styles']['icon'] ) . '><path d="' . esc_attr( $item['path'] ) . '"/></svg></span>';
		if ( $f['showLabels'] ) {
			$html .= '<span class="cozy-addons-social-float__action-name">' . esc_html( $item['label'] ) . '</span>';
			$html .= $new_tab ? '<span class="cozy-addons-social-float__hidden">' . esc_html__( '(opens in a new tab)', 'cozy-addons' ) . '</span>' : '';
		} else {
			$html .= '<span class="cozy-addons-social-float__hidden">' . esc_html( cozy_addons_social_icon_spoken_label( $item['label'], $new_tab ) ) . '</span>';
		}
		$html .= '</a></li>';
	}
	$html .= '</ul></nav></div>';

	// Its own padding keeps clear of the home indicator. Hidden above the mobile breakpoint.
	$css = "
#$uid {
	left: 0;
	right: 0;
	bottom: 0;
	z-index: {$f['zIndex']};
}
@media (min-width:" . ( $rules['breakpoint'] + 1 ) . "px){#$uid{display:none!important}}
";

	return array(
		'html' => $html,
		'css'  => $css,
	);
}
