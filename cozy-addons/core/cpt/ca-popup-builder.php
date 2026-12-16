<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$popup_builder_args = array(
	'popup-builder' => array(
		'post_type'      => 'ca_popup_builder',
		'singular_label' => 'Popup Builder',
		'plural_label'   => 'Popup Builder',
		'slug'           => 'ca-popup-builder',
		'taxonomy'       => array(
			'category' => array(
				'singular_label' => 'Category',
				'plural_label'   => 'Categories',
				'slug'           => 'ca-popup-builder-category',
			),
			'tags'     => array(
				'singular_label' => 'Tag',
				'plural_label'   => 'Tags',
				'slug'           => 'ca-popup-builder-tags',
			),
		),
		'premium'        => true,
	),
);

$cpt_config = cozy_addons_get_cpt_config_option();

if ( ! isset( $cpt_config['popup-builder'] ) ) {
	$cpt_config = array_merge( $cpt_config, $popup_builder_args );

	update_option( 'ca-cpt--config', $cpt_config );
}

/**
 * Registering custom post type 'ca_testimonial'.
 *
 * @return void
 */
function ca_cpt_popup_builder() {
	$popup_builder_config = cozy_addons_get_cpt_config_option( 'popup-builder' );

	$args = array(
		'labels'             => array(
			'name'              => _x( 'Popup Builder', 'Popup Builder', 'cozy-addons' ),
			'singular_name'     => _x( 'Popup Builder', 'Popup Builder', 'cozy-addons' ),
			'menu_name'         => _x( 'Popup Builder', 'Admin Menu Text', 'cozy-addons' ),
			'name_admin_bar'    => _x( 'Popup Builder', 'Add New on Toolbar', 'cozy-addons' ),
			'add_new'           => __( 'Add New', 'cozy-addons' ),
			'add_new_item'      => __( 'Add New', 'cozy-addons' ),
			'new_item'          => __( 'New', 'cozy-addons' ),
			'edit_item'         => __( 'Edit', 'cozy-addons' ),
			'view_item'         => __( 'View', 'cozy-addons' ),
			'all_items'         => __( 'All Popup Builder', 'cozy-addons' ),
			'search_items'      => __( 'Search Popups', 'cozy-addons' ),
			'parent_item_colon' => __( 'Parent Popups:', 'cozy-addons' ),
			'not_found'         => __( 'No Popups found.', 'cozy-addons' ),
		),
		'public'             => true,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => cozy_addons_get_cpt_menu_parent(),
		'query_var'          => true,
		'rewrite'            => array( 'slug' => $popup_builder_config['slug'] ),
		'capability_type'    => 'post',
		'has_archive'        => true,
		'hierarchical'       => true,
		'menu_position'      => 20,
		'supports'           => array( 'title', 'editor' ),
		'show_in_rest'       => true,
		'menu_icon'          => COZY_ADDONS_PLUGIN_URL . 'admin/assets/img/popup-builder.svg',
		'show_in_nav_menus'  => false,
		// Fallback for a new popup when the default content below is unavailable.
		'template'           => array(
			array( 'cozy-block/modal' ),
		),
	);
	register_post_type( 'ca_popup_builder', $args );
}

add_action( 'init', 'ca_cpt_popup_builder' );

/**
 * Starts a new popup with the Popup Modal block and its first layout applied.
 *
 * @param string   $content Default post content.
 * @param \WP_Post $post    Post being created.
 * @return string
 */
function ca_popup_builder_default_content( $content, $post ) {
	if ( 'ca_popup_builder' !== $post->post_type || '' !== trim( (string) $content ) ) {
		return $content;
	}

	return cozy_addons_get_popup_default_content();
}

add_filter( 'default_content', 'ca_popup_builder_default_content', 10, 2 );

// Impression, click and dismissal tracking, and the list screen columns.
require_once COZY_ADDONS_PLUGIN_DIR . 'core/cpt/ca-popup-analytics.php';

/**
 * Prints the published popups after <body> opens.
 *
 * The popup list used to be queried when this file was included, on every request (admin, REST,
 * AJAX and cron too). It is now queried only here, on frontend page views, and IDs only.
 *
 * @return void
 */
function cozy_addons_print_popups() {
	$popup_ids = get_posts(
		array(
			'post_type'              => 'ca_popup_builder',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 100,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $popup_ids as $popup_id ) {
		// Blocks, shortcodes and embeds, the way post content is rendered.
		echo cozy_addons_render_popup_content( $popup_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block content.
	}
}
add_action( 'wp_body_open', 'cozy_addons_print_popups' );
