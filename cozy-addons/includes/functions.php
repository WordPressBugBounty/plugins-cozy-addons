<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets or updates the post view count for a specific post.
 *
 * This function is typically triggered when a post is viewed. It checks the current view count
 * stored as a custom field (post meta) and increments it by one. If the view count doesn't exist,
 * it initializes it to 1.
 *
 * @param int $post_id The ID of the post for which to update the view count.
 */
function cozy_addons_set_post_views( $post_id ) {
	$count_key = 'cozy_post_views_count';
	$count     = get_post_meta( $post_id, $count_key, true );

	$trending_key   = 'cozy_trending_post_views';
	$trending_count = get_post_meta( $post_id, $trending_key, true );

	if ( $count == '' ) {
		$count = 1;
		delete_post_meta( $post_id, $count_key );
		add_post_meta( $post_id, $count_key, '1' );
	} else {
		++$count;
		update_post_meta( $post_id, $count_key, $count );
	}

	if ( '' === $trending_count ) {
		$trending_count = '1';
		delete_post_meta( $post_id, $trending_count );
		add_post_meta( $post_id, $trending_key, '1' );
	} else {
		++$trending_count;
		update_post_meta( $post_id, $trending_key, $trending_count );
	}
}

/**
 * Tracks post views for the given post ID.
 *
 * This function is usually hooked into WordPress actions like `wp_head` or `template_redirect`
 * to track and increment the view count for single post pages. It ensures views are only counted
 * for individual posts and not for pages, archives, or other content types.
 *
 * @param int $post_id The ID of the post being viewed.
 */
function cozy_addons_track_post_views( $post_id ) {
	if ( ! is_single() ) {
		return;
	}

	if ( empty( $post_id ) ) {
		global $post;
		$post_id = $post->ID;
	}

	cozy_addons_set_post_views( $post_id );
}
add_action( 'wp_head', 'cozy_addons_track_post_views' );

/**
 * Resets the view counts for all posts used to determine trending content.
 *
 * This function is intended to clear or reset the custom post meta field
 * that stores the view count used for calculating trending posts. It can be
 * scheduled to run periodically via WP-Cron (e.g., weekly or monthly).
 *
 * @return void
 */
function cozy_addons_reset_trending_post_views_count() {
	// Get all posts
	$args = array(
		'post_type'      => 'post', // Change if your post type is different
		'posts_per_page' => -1,     // Get all posts
	);

	$posts = get_posts( $args );

	foreach ( $posts as $post ) {
		$post_id = $post->ID;
		delete_post_meta( $post_id, 'cozy_trending_post_views' );
		// You can recreate the meta key with an initial count of 0 if desired
		update_post_meta( $post_id, 'cozy_trending_post_views', '0' );
	}
}
// Schedule the reset function to run weekly
if ( ! wp_next_scheduled( 'reset_trending_post_views_count_event' ) ) {
	wp_schedule_event( time(), 'weekly', 'reset_trending_post_views_count_event' );
}
add_action( 'reset_trending_post_views_count_event', 'cozy_addons_reset_trending_post_views_count' );
remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10, 0 );

/**
 * Handles logic for determining or enforcing premium access restrictions.
 *
 * This function checks if the current user has access to premium content or features.
 * It may be used to conditionally display premium blocks, restrict content visibility,
 * or trigger redirects/notices for non-premium users.
 *
 * Common use cases include membership validation, license checking, or feature gating.
 *
 * @return bool
 */
function cozy_addons_premium_access() {
	$premium_status = false;
	if ( cc_fs()->is__premium_only() && cc_fs()->is_plan( 'pro', true ) && cc_fs()->can_use_premium_code() ) {
		$premium_status = true;
	}

	return $premium_status;
}

/**
 * Collects Google Fonts requested by blocks and loads each family once per page.
 *
 * Blocks used to echo their own `<link>` for every instance (dozens of duplicate stylesheet
 * requests in the middle of `<body>`). Pass the same css2 URL here instead:
 *
 * - Before `wp_head` (block themes render the template first), the families are merged into one
 *   `cozy-addons--google-fonts` stylesheet printed in `<head>`, with a preconnect hint, and an
 *   empty string is returned.
 * - After `wp_head` (classic themes, late renders), a `<link>` is returned for the families not
 *   loaded yet on this page, or an empty string when they all are.
 *
 * @param string $url A fonts.googleapis.com/css2 URL with one or more `family=` params.
 * @return string Markup the caller should output (may be empty).
 */
function cozy_addons_google_fonts_link( $url ) {
	static $families = array(); // family name => css2 family spec, e.g. "Inter:wght@400;700".
	static $printed  = array(); // family names already sent to the browser.
	static $hinted   = false;

	$query = wp_parse_url( html_entity_decode( (string) $url ), PHP_URL_QUERY );
	if ( empty( $query ) ) {
		return '';
	}

	$new = array();
	foreach ( explode( '&', $query ) as $pair ) {
		if ( 0 !== strpos( $pair, 'family=' ) ) {
			continue;
		}

		$spec = trim( urldecode( substr( $pair, 7 ) ) );
		$name = trim( strtok( $spec, ':' ) );

		if ( '' === $name || isset( $families[ $name ] ) ) {
			continue;
		}

		$families[ $name ] = $spec;
		$new[ $name ]      = $spec;
	}

	if ( empty( $new ) ) {
		return '';
	}

	$build_url = function ( $specs ) {
		$parts = array();
		foreach ( $specs as $spec ) {
			$parts[] = 'family=' . str_replace( array( '%20', '%3A', '%40', '%3B', '%2C' ), array( '+', ':', '@', ';', ',' ), rawurlencode( $spec ) );
		}

		return 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap';
	};

	if ( ! did_action( 'wp_head' ) ) {
		$handle = 'cozy-addons--google-fonts';
		$styles = wp_styles();

		if ( ! isset( $styles->registered[ $handle ] ) ) {
			wp_register_style( $handle, false, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google sets the version.
		}

		// The handle is printed in wp_head, so its src can keep growing until then.
		$styles->registered[ $handle ]->src = $build_url( $families );
		wp_enqueue_style( $handle );

		if ( ! $hinted ) {
			$hinted = true;
			add_filter(
				'wp_resource_hints',
				function ( $urls, $relation ) {
					if ( 'preconnect' === $relation ) {
						$urls[] = 'https://fonts.googleapis.com';
						$urls[] = array(
							'href'        => 'https://fonts.gstatic.com',
							'crossorigin' => 'anonymous',
						);
					}
					return $urls;
				},
				10,
				2
			);
		}

		$printed = array_merge( $printed, array_keys( $new ) );

		return '';
	}

	// Late: anything queued before wp_head is already in <head>; only emit the rest.
	$pending = array_diff_key( $families, array_flip( $printed ) );
	if ( empty( $pending ) ) {
		return '';
	}

	$printed = array_merge( $printed, array_keys( $pending ) );

	return '<link rel="stylesheet" href="' . esc_url( $build_url( $pending ) ) . '" />';
}

function cozy_addons_get_option_callback() {
	$option_name = '';

	$block_name = isset( $_POST['block_name'] ) ? sanitize_text_field( wp_unslash( $_POST['block_name'] ) ) : '';
	if ( ! empty( $block_name ) ) {
		$option_name  = 'cozy-block--' . $block_name;
		$block_option = get_option( $option_name );
		echo esc_html( $block_option );
	}
	wp_die();
}
add_action( 'wp_ajax_get_cozy_block_option', 'cozy_addons_get_option_callback' );

/**
 * Generates a trimmed excerpt from the given content.
 *
 * This function strips HTML tags and shortcodes from the provided content,
 * then trims it to the specified number of words, appending an ellipsis (`...`)
 * if the content exceeds the defined length.
 */
function cozy_create_excerpt( $content, $length = 20 ) {
	// Strip HTML tags and shortcodes.
	$content = wp_strip_all_tags( strip_shortcodes( $content ) );

	// Split the content into words.
	$words = explode( ' ', $content );

	// Truncate to the specified length.
	if ( count( $words ) > intval( $length ) ) {
		$words   = array_slice( $words, 0, intval( $length ) );
		$content = implode( ' ', $words ) . '...';
	} else {
		$content = implode( ' ', $words );
	}

	return esc_html( $content );
}

/* Portfolio gallery ajax loader */
function cozy_block_portfolio_gallery_load_content() {
	check_ajax_referer( 'cozy_block_portfolio_gallery_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : array();

	$offset = isset( $_POST['offset'] ) ? sanitize_text_field( wp_unslash( $_POST['offset'] ) ) : null;

	if ( empty( $attributes ) || is_null( $offset ) ) {
		return;
	}

	$content_load = isset( $attributes['ajaxButton']['contentLoad'] ) ? sanitize_text_field( wp_unslash( $attributes['ajaxButton']['contentLoad'] ) ) : 10;

	$new_offset = 0;
	if ( 0 == $offset ) {
		$new_offset = $attributes['perPage'];
	} else {
		$new_offset = $offset + $content_load;
	}

	$cpt_order = explode( '/', $attributes['orderBy'] );

	$args = array(
		'post_type'      => 'ca_portfolio_gallery',
		'posts_per_page' => $content_load,
		'post_status'    => 'publish',
		'offset'         => $new_offset,
		'orderby'        => $cpt_order[0],
		'order'          => $cpt_order[1],
		'has_password'   => false,
	);

	$query = new \WP_Query( $args );

	$portfolio_gallery = $query->get_posts();

	if ( empty( $portfolio_gallery ) ) {
		return;
	}

	$render = \CozyAddons\Helpers\BlockRender::get_instance()->portfolio_gallery_render( $attributes, $portfolio_gallery );

	$next_args     = array(
		'post_type'      => 'ca_portfolio_gallery',
		'posts_per_page' => $content_load,
		'post_status'    => 'publish',
		'offset'         => $new_offset + $content_load,
		'orderby'        => $cpt_order[0],
		'order'          => $cpt_order[1],
		'has_password'   => false,
	);
	$next_query    = new \WP_Query( $next_args );
	$remaining_cpt = $next_query->get_posts();

	wp_send_json_success(
		array(
			'render'       => $render,
			'offset'       => $new_offset,
			'hasNext'      => ! empty( $remaining_cpt ) ? true : false,
			'renderLength' => count( $portfolio_gallery ),
		)
	);
}
add_action( 'wp_ajax_cozy_block_portfolio_gallery_loader', 'cozy_block_portfolio_gallery_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_portfolio_gallery_loader', 'cozy_block_portfolio_gallery_load_content' );

/**
 * Loads and returns the content for the Magazine Grid block via AJAX or server-side rendering.
 *
 * This function is responsible for dynamically generating and returning post content
 * used in the Magazine Grid block, typically based on attributes like category, tags,
 * pagination, or other query parameters.
 *
 * @return void Outputs the generated HTML content directly (usually via `echo`).
 */
function cozy_block_magazine_grid_load_content() {
	check_ajax_referer( 'cozy_block_magazine_grid_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : '';

	if ( empty( $attributes ) ) {
		return;
	}

	/* Fetch Posts */
	if ( ! function_exists( 'get_cozy_block_magazine_grid_posts' ) ) {
		function get_cozy_block_magazine_grid_posts( $cozy_block_magazine_grid_args = array() ) {
			if ( ! empty( $cozy_block_magazine_grid_args ) ) {
				$latest_posts         = new \WP_Query( $cozy_block_magazine_grid_args );
				$additional_post_data = array();
				foreach ( $latest_posts->posts as $post ) {
					$post_id        = $post->ID;
					$post_image_url = get_the_post_thumbnail_url( $post_id );
					$post_link      = get_permalink( $post_id );

					$post_data                   = (array) $post; // Convert WP_Post object to an array.
					$post_data['post_image_url'] = $post_image_url;

					// Get categories and their links.
					$categories      = get_the_category( $post_id );
					$post_categories = array();
					foreach ( $categories as $category ) {
						$post_categories[] = array(
							'name'        => $category->name,
							'link'        => get_category_link( $category->term_id ),
							'count'       => $category->count,
							'description' => $category->description,
							'slug'        => $category->slug,
							'taxonomy'    => $category->taxonomy,
							'parent'      => $category->parent,
						);
					}
					$post_data['post_categories'] = $post_categories;

					$post_data['post_excerpt'] = get_the_excerpt( $post_id );

					$post_data['post_author_name']    = get_the_author_meta( 'display_name', $post->post_author ) ?? '';
					$post_data['post_author_url']     = get_author_posts_url( $post->post_author ) ?? '';
					$post_data['post_link']           = $post_link;
					$post_data['post_date_formatted'] = get_the_date( '', $post_id );
					$post_data['comment_link']        = get_comments_link( $post_id );
					$additional_post_data[]           = $post_data;
				}

				wp_reset_postdata();

				return $additional_post_data;
			}

			return array();
		}
	}
	/* Posts Render */
	if ( ! function_exists( 'render_cozy_block_magazine_grid_posts_load_more_data' ) ) {
		function render_cozy_block_magazine_grid_posts_load_more_data( $attributes, $post_data, &$output ) {
			$classes   = array();
			$classes[] = 'cozy-block-magazine-grid__post-item';
			$classes[] = filter_var( $attributes['postBoxStyles']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';
			$classes[] = filter_var( $attributes['postBoxStyles']['shadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ? 'has-box-shadow' : '';
			$classes[] = filter_var( $attributes['postBoxStyles']['shadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-box-shadow' : '';
			$classes[] = filter_var( $attributes['postOptions']['imageOverlay'], FILTER_VALIDATE_BOOLEAN ) ? 'has-image-overlay' : '';
			$output   .= '<li class="' . implode( ' ', $classes ) . '" data-post-id="' . esc_attr( $post_data['ID'] ) . '">';

			if ( filter_var( $attributes['enableOptions']['postImage'], FILTER_VALIDATE_BOOLEAN ) && ! empty( $post_data['post_image_url'] ) ) {
				$classes       = array();
				$classes[]     = 'post__image';
				$classes[]     = filter_var( $attributes['postOptions']['image']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';
				$has_post_link = isset( $attributes['enableOptions']['imgLinkPost'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
				$open_new_tab  = isset( $attributes['enableOptions']['imgLinkPost'], $attributes['enableOptions']['imgLinkNewTab'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['imgLinkNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';

				$output .= '<figure class="' . implode( ' ', $classes ) . '"><a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener"><img src="' . esc_url( $post_data['post_image_url'] ) . '" /></a></figure>';
			}

			$output .= '<div class="post__content-wrapper">';

			if ( filter_var( $attributes['enableOptions']['postCategories'], FILTER_VALIDATE_BOOLEAN ) && ! empty( $post_data['post_categories'] ) ) {
				$output   .= '<div class="post__categories">';
				$classes   = array();
				$classes[] = 'post__category-item';
				$classes[] = filter_var( $attributes['postCategories']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';

				$open_new_tab = isset( $attributes['enableOptions']['linkCat'], $attributes['enableOptions']['catNewTab'] ) && filter_var( $attributes['enableOptions']['linkCat'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['catNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				foreach ( $post_data['post_categories'] as $cat_data ) {
					$has_cat_link = isset( $attributes['enableOptions']['linkCat'] ) && filter_var( $attributes['enableOptions']['linkCat'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $cat_data['link'] ) . '"' : '';
					$output      .= '<a class="' . implode( ' ', $classes ) . '" ' . $has_cat_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $cat_data['name'] ) . '</a>';
				}
				$output .= '</div>';
			}

			$has_post_link      = isset( $attributes['enableOptions']['titleLinkPost'] ) && filter_var( $attributes['enableOptions']['titleLinkPost'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
			$open_new_tab       = isset( $attributes['enableOptions']['titleLinkPost'], $attributes['enableOptions']['titleLinkNewTab'] ) && filter_var( $attributes['enableOptions']['titleLinkPost'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['titleLinkNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
			$classes            = array();
			$classes[]          = 'post__title';
			$additional_classes = isset( $attributes['postOptions']['title']['className'] ) ? $attributes['postOptions']['title']['className'] : '';
			if ( ! empty( $additional_classes ) ) {
				$classes = array_merge( $classes, explode( ' ', $additional_classes ) );
			}
			$output .= '<h4 class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) . '"><a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $post_data['post_title'] ) . '</a></h4>';

			if ( filter_var( $attributes['enableOptions']['postAuthor'], FILTER_VALIDATE_BOOLEAN ) || filter_var( $attributes['enableOptions']['postComments'], FILTER_VALIDATE_BOOLEAN ) || filter_var( $attributes['enableOptions']['postDate'], FILTER_VALIDATE_BOOLEAN ) ) {
				$output .= '<div class="post__meta">';

				$has_meta_link = isset( $attributes['enableOptions']['linkPostMeta'] ) && filter_var( $attributes['enableOptions']['linkPostMeta'], FILTER_VALIDATE_BOOLEAN ) ? true : false;
				$open_new_tab  = isset( $attributes['enableOptions']['linkPostMeta'], $attributes['enableOptions']['postMetaNewTab'] ) && filter_var( $attributes['enableOptions']['linkPostMeta'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['postMetaNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				$show_icon     = isset( $attributes['enableOptions']['enableMetaIcon'] ) && $attributes['enableOptions']['enableMetaIcon'] ? true : false;
				if ( filter_var( $attributes['enableOptions']['postAuthor'], FILTER_VALIDATE_BOOLEAN ) ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['post_author_url'] ) . '"' : '';
					$output   .= '<a class="post__author display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								aria-hidden="true"
								viewBox="0 0 12 15"
							>
								<path d="M11.2972 14.6667H0.630493V13.3333C0.630493 12.4493 0.981683 11.6014 1.6068 10.9763C2.23193 10.3512 3.07977 10 3.96383 10H7.96383C8.84788 10 9.69573 10.3512 10.3208 10.9763C10.946 11.6014 11.2972 12.4493 11.2972 13.3333V14.6667ZM5.96383 8.66667C5.43854 8.66667 4.9184 8.5632 4.43309 8.36218C3.94779 8.16117 3.50683 7.86653 3.1354 7.49509C2.76396 7.12366 2.46933 6.6827 2.26831 6.1974C2.06729 5.7121 1.96383 5.19195 1.96383 4.66667C1.96383 4.14138 2.06729 3.62124 2.26831 3.13593C2.46933 2.65063 2.76396 2.20967 3.1354 1.83824C3.50683 1.4668 3.94779 1.17217 4.43309 0.971148C4.9184 0.770129 5.43854 0.666666 5.96383 0.666666C7.02469 0.666666 8.04211 1.08809 8.79225 1.83824C9.5424 2.58838 9.96383 3.6058 9.96383 4.66667C9.96383 5.72753 9.5424 6.74495 8.79225 7.49509C8.04211 8.24524 7.02469 8.66667 5.96383 8.66667Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['post_author_name'] ) . '</p>';
					$output .= '</a>';
				}

				if ( filter_var( $attributes['enableOptions']['postComments'], FILTER_VALIDATE_BOOLEAN ) && intval( $post_data['comment_count'] ) > 0 ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['comment_link'] ) . '"' : '';
					$output   .= '<a class="post__comments display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								aria-hidden="true"
								viewBox="0 0 25 20"
							>
								<path d="M18.0556 6.94444C18.0556 3.10764 14.0148 0 9.02778 0C4.0408 0 0 3.10764 0 6.94444C0 8.43316 0.611979 9.80469 1.64931 10.9375C1.06771 12.2483 0.108507 13.2899 0.0954861 13.3029C0 13.4028 -0.0260417 13.5503 0.0303819 13.6806C0.0868056 13.8108 0.208333 13.8889 0.347222 13.8889C1.93576 13.8889 3.25087 13.355 4.19705 12.8038C5.59462 13.4852 7.24826 13.8889 9.02778 13.8889C14.0148 13.8889 18.0556 10.7812 18.0556 6.94444ZM23.3507 16.4931C24.388 15.3646 25 13.9887 25 12.5C25 9.59635 22.678 7.10937 19.388 6.07205C19.4271 6.35851 19.4444 6.6493 19.4444 6.94444C19.4444 11.5408 14.77 15.2778 9.02778 15.2778C8.55903 15.2778 8.1033 15.2431 7.65191 15.1953C9.0191 17.691 12.2309 19.4444 15.9722 19.4444C17.7517 19.4444 19.4054 19.0451 20.8029 18.3594C21.7491 18.9106 23.0642 19.4444 24.6528 19.4444C24.7917 19.4444 24.9175 19.362 24.9696 19.2361C25.026 19.1102 25 18.9627 24.9045 18.8585C24.8915 18.8455 23.9323 17.8082 23.3507 16.4931Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['comment_count'] ) . '</p>';
					$output .= '</a>';
				}

				if ( filter_var( $attributes['enableOptions']['postDate'], FILTER_VALIDATE_BOOLEAN ) ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
					$output   .= '<a class="post__date display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								viewBox="0 0 16 18"
								aria-hidden="true"
							>
								<path d="M7.66699 10.6666C7.43088 10.6666 7.23296 10.5868 7.07324 10.427C6.91352 10.2673 6.83366 10.0694 6.83366 9.83329C6.83366 9.59718 6.91352 9.39927 7.07324 9.23954C7.23296 9.07982 7.43088 8.99996 7.66699 8.99996C7.9031 8.99996 8.10102 9.07982 8.26074 9.23954C8.42046 9.39927 8.50033 9.59718 8.50033 9.83329C8.50033 10.0694 8.42046 10.2673 8.26074 10.427C8.10102 10.5868 7.9031 10.6666 7.66699 10.6666ZM4.33366 10.6666C4.09755 10.6666 3.89963 10.5868 3.73991 10.427C3.58019 10.2673 3.50033 10.0694 3.50033 9.83329C3.50033 9.59718 3.58019 9.39927 3.73991 9.23954C3.89963 9.07982 4.09755 8.99996 4.33366 8.99996C4.56977 8.99996 4.76769 9.07982 4.92741 9.23954C5.08713 9.39927 5.16699 9.59718 5.16699 9.83329C5.16699 10.0694 5.08713 10.2673 4.92741 10.427C4.76769 10.5868 4.56977 10.6666 4.33366 10.6666ZM11.0003 10.6666C10.7642 10.6666 10.5663 10.5868 10.4066 10.427C10.2469 10.2673 10.167 10.0694 10.167 9.83329C10.167 9.59718 10.2469 9.39927 10.4066 9.23954C10.5663 9.07982 10.7642 8.99996 11.0003 8.99996C11.2364 8.99996 11.4344 9.07982 11.5941 9.23954C11.7538 9.39927 11.8337 9.59718 11.8337 9.83329C11.8337 10.0694 11.7538 10.2673 11.5941 10.427C11.4344 10.5868 11.2364 10.6666 11.0003 10.6666ZM7.66699 14C7.43088 14 7.23296 13.9201 7.07324 13.7604C6.91352 13.6007 6.83366 13.4027 6.83366 13.1666C6.83366 12.9305 6.91352 12.7326 7.07324 12.5729C7.23296 12.4132 7.43088 12.3333 7.66699 12.3333C7.9031 12.3333 8.10102 12.4132 8.26074 12.5729C8.42046 12.7326 8.50033 12.9305 8.50033 13.1666C8.50033 13.4027 8.42046 13.6007 8.26074 13.7604C8.10102 13.9201 7.9031 14 7.66699 14ZM4.33366 14C4.09755 14 3.89963 13.9201 3.73991 13.7604C3.58019 13.6007 3.50033 13.4027 3.50033 13.1666C3.50033 12.9305 3.58019 12.7326 3.73991 12.5729C3.89963 12.4132 4.09755 12.3333 4.33366 12.3333C4.56977 12.3333 4.76769 12.4132 4.92741 12.5729C5.08713 12.7326 5.16699 12.9305 5.16699 13.1666C5.16699 13.4027 5.08713 13.6007 4.92741 13.7604C4.76769 13.9201 4.56977 14 4.33366 14ZM11.0003 14C10.7642 14 10.5663 13.9201 10.4066 13.7604C10.2469 13.6007 10.167 13.4027 10.167 13.1666C10.167 12.9305 10.2469 12.7326 10.4066 12.5729C10.5663 12.4132 10.7642 12.3333 11.0003 12.3333C11.2364 12.3333 11.4344 12.4132 11.5941 12.5729C11.7538 12.7326 11.8337 12.9305 11.8337 13.1666C11.8337 13.4027 11.7538 13.6007 11.5941 13.7604C11.4344 13.9201 11.2364 14 11.0003 14ZM1.83366 17.3333C1.37533 17.3333 0.982964 17.1701 0.656576 16.8437C0.330187 16.5173 0.166992 16.125 0.166992 15.6666V3.99996C0.166992 3.54163 0.330187 3.14926 0.656576 2.82288C0.982964 2.49649 1.37533 2.33329 1.83366 2.33329H2.66699V0.666626H4.33366V2.33329H11.0003V0.666626H12.667V2.33329H13.5003C13.9587 2.33329 14.351 2.49649 14.6774 2.82288C15.0038 3.14926 15.167 3.54163 15.167 3.99996V15.6666C15.167 16.125 15.0038 16.5173 14.6774 16.8437C14.351 17.1701 13.9587 17.3333 13.5003 17.3333H1.83366ZM1.83366 15.6666H13.5003V7.33329H1.83366V15.6666Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['post_date_formatted'] ) . '</p>';
					$output .= '</a>';
				}

				$output .= '</div>';
			}
			if ( filter_var( $attributes['enableOptions']['postContent'], FILTER_VALIDATE_BOOLEAN ) ) {
				$output .= '<div class="post__content">';
				$output .= '<div>';

				if ( isset( $post_data['post_excerpt'] ) && ! empty( $post_data['post_excerpt'] ) ) {
					$output .= cozy_create_excerpt( $post_data['post_excerpt'], $attributes['enableOptions']['postExcerpt'] );
				} else {
					$output .= cozy_create_excerpt( $post_data['post_content'], $attributes['enableOptions']['postExcerpt'] );
				}

				$output .= '</div>';
				if ( filter_var( $attributes['enableOptions']['readMore'], FILTER_VALIDATE_BOOLEAN ) ) {
					$open_new_tab = isset( $attributes['enableOptions']['readMoreNewTab'] ) && filter_var( $attributes['enableOptions']['readMoreNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
					$output      .= '<span class="post__read-more"><a class="post__read-more-link" href="' . esc_url( $post_data['post_link'] ) . '" target="' . $open_new_tab . '" rel="noopener">' . esc_html__( 'Read More', 'cozy-addons' ) . '</a></span>';
				}
				$output .= '</div>';
			}

			$output .= '</div>';

			$output .= '</li>';
		}
	}

	$selected_category             = 'category' === $attributes['sortBy'] && isset( $attributes['selectedCategory'] ) ? array( $attributes['selectedCategory'] ) : array();
	$cozy_block_magazine_grid_args = array(
		'post_type'           => 'post',
		'orderby'             => 'date',
		'order'               => 'DESC',
		'posts_per_page'      => $attributes['perPage'],
		'ignore_sticky_posts' => $attributes['enableOptions']['ignoreSticky'],
		'category__in'        => $selected_category,
		'post__not_in'        => array(),
		'post_status'         => 'publish',
		'has_password'        => false,
	);

	if ( isset( $attributes['offset'] ) && ! empty( $attributes['offset'] ) ) {
		$offset_args = array(
			'post_type'      => 'post',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids', // Corrected this line
			'posts_per_page' => $attributes['offset'],
			'post_status'    => 'publish',
			'has_password'   => false,
		);

		$offset_query = new \WP_Query( $offset_args );

		if ( ! empty( $offset_query->posts ) ) {
			$cozy_block_magazine_grid_args['post__not_in'] = array_merge(
				$cozy_block_magazine_grid_args['post__not_in'],
				$offset_query->posts
			);
		}
	}

	$excluded_post_ids = isset( $attributes['exclude'] ) ? explode( ',', sanitize_text_field( $attributes['exclude'] ) ) : array();
	if ( is_array( $excluded_post_ids ) && ! empty( $excluded_post_ids ) ) {
		$cozy_block_magazine_grid_args['post__not_in'] = array_merge( $cozy_block_magazine_grid_args['post__not_in'], $excluded_post_ids );
	}

	$additional_post_data = get_cozy_block_magazine_grid_posts( $cozy_block_magazine_grid_args );

	$cozy_block_magazine_grid_args['posts_per_page'] = -1;
	$all_posts                                       = get_cozy_block_magazine_grid_posts( $cozy_block_magazine_grid_args );

	$remaining_posts = array_udiff(
		$all_posts,
		$additional_post_data,
		function ( $a, $b ) {
			return $a['ID'] - $b['ID'];
		}
	);

	// Assuming you have pagination or offset to get remaining posts in chunks.
	$offset                = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$posts_per_page        = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;
	$remaining_posts_chunk = array_slice( $remaining_posts, $offset, $posts_per_page );
	$next_chunk            = array_slice( $remaining_posts, $offset + $posts_per_page, $posts_per_page );

	if ( empty( $remaining_posts_chunk ) ) {
		wp_send_json_error( '' );
	}

	if ( ! empty( $remaining_posts_chunk ) ) {
		// Output the posts.
		$output = '';
		foreach ( $remaining_posts_chunk as $post_data ) {
			// Customize the HTML structure as per your requirement .
			render_cozy_block_magazine_grid_posts_load_more_data( $attributes, $post_data, $output );
		}
		$return_data = array(
			'render'           => $output,
			'next_chunk_count' => count( $next_chunk ),
		);
		wp_send_json_success( $return_data );
	}
}
add_action( 'wp_ajax_cozy_block_magazine_grid_loader', 'cozy_block_magazine_grid_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_magazine_grid_loader', 'cozy_block_magazine_grid_load_content' );

/**
 * Loads and outputs the content for the Magazine List block via AJAX or server-side rendering.
 *
 * This function dynamically generates the post list layout for the Magazine List block
 * based on incoming query parameters such as category, tags, pagination, or custom filters.
 */
function cozy_block_magazine_list_load_content() {
	check_ajax_referer( 'cozy_block_magazine_list_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : array();

	if ( empty( $attributes ) ) {
		return;
	}

	/* Fetch Posts */
	if ( ! function_exists( 'get_cozy_block_magazine_list_posts' ) ) {
		function get_cozy_block_magazine_list_posts( $cozy_block_magazine_grid_args = array() ) {
			if ( ! empty( $cozy_block_magazine_grid_args ) ) {
				$latest_posts         = new \WP_Query( $cozy_block_magazine_grid_args );
				$additional_post_data = array();
				foreach ( $latest_posts->posts as $post ) {
					$post_id        = $post->ID;
					$post_image_url = get_the_post_thumbnail_url( intval( $post_id ) );
					$post_link      = get_permalink( $post_id );

					$post_data                   = (array) $post; // Convert WP_Post object to an array.
					$post_data['post_image_url'] = $post_image_url;

					// Get categories and their links.
					$categories      = get_the_category( $post_id );
					$post_categories = array();
					foreach ( $categories as $category ) {
						$post_categories[] = array(
							'name'        => $category->name,
							'link'        => get_category_link( $category->term_id ),
							'count'       => $category->count,
							'description' => $category->description,
							'slug'        => $category->slug,
							'taxonomy'    => $category->taxonomy,
							'parent'      => $category->parent,
						);
					}
					$post_data['post_categories'] = $post_categories;

					$post_data['post_excerpt'] = get_the_excerpt( $post_id );

					$post_data['post_author_name']    = get_the_author_meta( 'display_name', $post->post_author ) ?? '';
					$post_data['post_author_url']     = get_author_posts_url( $post->post_author ) ?? '';
					$post_data['post_link']           = $post_link;
					$post_data['post_date_formatted'] = get_the_date( '', $post_id );
					$post_data['comment_link']        = get_comments_link( $post_id );
					$additional_post_data[]           = $post_data;
				}

				wp_reset_postdata();

				return $additional_post_data;
			}

			return array();
		}
	}
	/* Posts Render */
	if ( ! function_exists( 'render_cozy_block_magazine_list_posts_load_more_data' ) ) {
		function render_cozy_block_magazine_list_posts_load_more_data( $attributes, $post_data, &$output ) {
			$classes   = array();
			$classes[] = 'cozy-block-magazine-list__post-item';
			$classes[] = filter_var( $attributes['postBoxStyles']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';
			$classes[] = filter_var( $attributes['postBoxStyles']['shadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ? 'has-box-shadow' : '';
			$classes[] = filter_var( $attributes['postBoxStyles']['shadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-box-shadow' : '';
			$output   .= '<li class="' . implode( ' ', $classes ) . '" data-post-id="' . esc_attr( $post_data['ID'] ) . '">';

			if ( filter_var( $attributes['enableOptions']['postImage'], FILTER_VALIDATE_BOOLEAN ) && ! empty( $post_data['post_image_url'] ) && 'left' === $attributes['postOptions']['image']['position'] ) {
				$classes   = array();
				$classes[] = 'post__image';
				$classes[] = filter_var( $attributes['postOptions']['image']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';

				$has_post_link = isset( $attributes['enableOptions']['imgLinkPost'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
				$open_new_tab  = isset( $attributes['enableOptions']['imgLinkPost'], $attributes['enableOptions']['imgLinkNewTab'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['imgLinkNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				$output       .= '<figure class="' . implode( ' ', $classes ) . '"><a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener"><img src="' . esc_url( $post_data['post_image_url'] ) . '" /></a></figure>';
			}

			$output .= '<div class="post__content-wrapper">';

			if ( filter_var( $attributes['enableOptions']['postCategories'], FILTER_VALIDATE_BOOLEAN ) && ! empty( $post_data['post_categories'] ) ) {
				$output      .= '<div class="post__categories">';
				$classes      = array();
				$classes[]    = 'post__category-item';
				$classes[]    = filter_var( $attributes['postCategories']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';
				$open_new_tab = isset( $attributes['enableOptions']['linkCat'], $attributes['enableOptions']['catNewTab'] ) && filter_var( $attributes['enableOptions']['linkCat'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['catNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				foreach ( $post_data['post_categories'] as $cat_data ) {
					$has_cat_link = isset( $attributes['enableOptions']['linkCat'] ) && filter_var( $attributes['enableOptions']['linkCat'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $cat_data['link'] ) . '"' : '';
					$output      .= '<a class="' . implode( ' ', $classes ) . '" ' . $has_cat_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $cat_data['name'] ) . '</a>';
				}
				$output .= '</div>';
			}

			$has_post_link      = isset( $attributes['enableOptions']['titleLinkPost'] ) && $attributes['enableOptions']['titleLinkPost'] ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
			$open_new_tab       = isset( $attributes['enableOptions']['titleLinkPost'], $attributes['enableOptions']['titleLinkNewTab'] ) && $attributes['enableOptions']['titleLinkPost'] && $attributes['enableOptions']['titleLinkNewTab'] ? '_blank' : '';
			$classes            = array();
			$classes[]          = 'post__title';
			$additional_classes = isset( $attributes['postOptions']['title']['className'] ) ? $attributes['postOptions']['title']['className'] : '';
			if ( ! empty( $additional_classes ) ) {
				$classes = array_merge( $classes, explode( ' ', $additional_classes ) );
			}
			$output .= '<h4 class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) ) . '"><a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener">' . esc_html( $post_data['post_title'] ) . '</a></h4>';

			if ( filter_var( $attributes['enableOptions']['postAuthor'], FILTER_VALIDATE_BOOLEAN ) || filter_var( $attributes['enableOptions']['postComments'], FILTER_VALIDATE_BOOLEAN ) || filter_var( $attributes['enableOptions']['postDate'], FILTER_VALIDATE_BOOLEAN ) ) {
				$has_meta_link = isset( $attributes['enableOptions']['linkPostMeta'] ) && filter_var( $attributes['enableOptions']['linkPostMeta'], FILTER_VALIDATE_BOOLEAN ) ? true : false;
				$open_new_tab  = isset( $attributes['enableOptions']['linkPostMeta'], $attributes['enableOptions']['postMetaNewTab'] ) && filter_var( $attributes['enableOptions']['linkPostMeta'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['postMetaNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				$show_icon     = isset( $attributes['postMeta']['enableIcon'] ) && $attributes['postMeta']['enableIcon'] ? true : false;
				$output       .= '<div class="post__meta">';

				if ( filter_var( $attributes['enableOptions']['postAuthor'], FILTER_VALIDATE_BOOLEAN ) ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['post_author_url'] ) . '"' : '';
					$output   .= '<a class="post__author display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								aria-hidden="true"
								viewBox="0 0 12 15"
							>
								<path d="M11.2972 14.6667H0.630493V13.3333C0.630493 12.4493 0.981683 11.6014 1.6068 10.9763C2.23193 10.3512 3.07977 10 3.96383 10H7.96383C8.84788 10 9.69573 10.3512 10.3208 10.9763C10.946 11.6014 11.2972 12.4493 11.2972 13.3333V14.6667ZM5.96383 8.66667C5.43854 8.66667 4.9184 8.5632 4.43309 8.36218C3.94779 8.16117 3.50683 7.86653 3.1354 7.49509C2.76396 7.12366 2.46933 6.6827 2.26831 6.1974C2.06729 5.7121 1.96383 5.19195 1.96383 4.66667C1.96383 4.14138 2.06729 3.62124 2.26831 3.13593C2.46933 2.65063 2.76396 2.20967 3.1354 1.83824C3.50683 1.4668 3.94779 1.17217 4.43309 0.971148C4.9184 0.770129 5.43854 0.666666 5.96383 0.666666C7.02469 0.666666 8.04211 1.08809 8.79225 1.83824C9.5424 2.58838 9.96383 3.6058 9.96383 4.66667C9.96383 5.72753 9.5424 6.74495 8.79225 7.49509C8.04211 8.24524 7.02469 8.66667 5.96383 8.66667Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['post_author_name'] ) . '</p>';
					$output .= '</a>';
				}

				if ( filter_var( $attributes['enableOptions']['postComments'], FILTER_VALIDATE_BOOLEAN ) && intval( $post_data['comment_count'] ) > 0 ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['comment_link'] ) . '"' : '';
					$output   .= '<a class="post__comments display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								aria-hidden="true"
								viewBox="0 0 25 20"
							>
								<path d="M18.0556 6.94444C18.0556 3.10764 14.0148 0 9.02778 0C4.0408 0 0 3.10764 0 6.94444C0 8.43316 0.611979 9.80469 1.64931 10.9375C1.06771 12.2483 0.108507 13.2899 0.0954861 13.3029C0 13.4028 -0.0260417 13.5503 0.0303819 13.6806C0.0868056 13.8108 0.208333 13.8889 0.347222 13.8889C1.93576 13.8889 3.25087 13.355 4.19705 12.8038C5.59462 13.4852 7.24826 13.8889 9.02778 13.8889C14.0148 13.8889 18.0556 10.7812 18.0556 6.94444ZM23.3507 16.4931C24.388 15.3646 25 13.9887 25 12.5C25 9.59635 22.678 7.10937 19.388 6.07205C19.4271 6.35851 19.4444 6.6493 19.4444 6.94444C19.4444 11.5408 14.77 15.2778 9.02778 15.2778C8.55903 15.2778 8.1033 15.2431 7.65191 15.1953C9.0191 17.691 12.2309 19.4444 15.9722 19.4444C17.7517 19.4444 19.4054 19.0451 20.8029 18.3594C21.7491 18.9106 23.0642 19.4444 24.6528 19.4444C24.7917 19.4444 24.9175 19.362 24.9696 19.2361C25.026 19.1102 25 18.9627 24.9045 18.8585C24.8915 18.8455 23.9323 17.8082 23.3507 16.4931Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['comment_count'] ) . '</p>';
					$output .= '</a>';
				}

				if ( filter_var( $attributes['enableOptions']['postDate'], FILTER_VALIDATE_BOOLEAN ) ) {
					$meta_link = $has_meta_link ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
					$output   .= '<a class="post__date display-flex" ' . $meta_link . ' target="' . $open_new_tab . '" rel="noopener">';
					if ( $show_icon ) {
						$output .= '<svg
								width="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								height="' . esc_attr( $attributes['postMeta']['font']['size'] ) . '"
								xmlns="http://www.w3.org/2000/svg"
								viewBox="0 0 16 18"
								aria-hidden="true"
							>
								<path d="M7.66699 10.6666C7.43088 10.6666 7.23296 10.5868 7.07324 10.427C6.91352 10.2673 6.83366 10.0694 6.83366 9.83329C6.83366 9.59718 6.91352 9.39927 7.07324 9.23954C7.23296 9.07982 7.43088 8.99996 7.66699 8.99996C7.9031 8.99996 8.10102 9.07982 8.26074 9.23954C8.42046 9.39927 8.50033 9.59718 8.50033 9.83329C8.50033 10.0694 8.42046 10.2673 8.26074 10.427C8.10102 10.5868 7.9031 10.6666 7.66699 10.6666ZM4.33366 10.6666C4.09755 10.6666 3.89963 10.5868 3.73991 10.427C3.58019 10.2673 3.50033 10.0694 3.50033 9.83329C3.50033 9.59718 3.58019 9.39927 3.73991 9.23954C3.89963 9.07982 4.09755 8.99996 4.33366 8.99996C4.56977 8.99996 4.76769 9.07982 4.92741 9.23954C5.08713 9.39927 5.16699 9.59718 5.16699 9.83329C5.16699 10.0694 5.08713 10.2673 4.92741 10.427C4.76769 10.5868 4.56977 10.6666 4.33366 10.6666ZM11.0003 10.6666C10.7642 10.6666 10.5663 10.5868 10.4066 10.427C10.2469 10.2673 10.167 10.0694 10.167 9.83329C10.167 9.59718 10.2469 9.39927 10.4066 9.23954C10.5663 9.07982 10.7642 8.99996 11.0003 8.99996C11.2364 8.99996 11.4344 9.07982 11.5941 9.23954C11.7538 9.39927 11.8337 9.59718 11.8337 9.83329C11.8337 10.0694 11.7538 10.2673 11.5941 10.427C11.4344 10.5868 11.2364 10.6666 11.0003 10.6666ZM7.66699 14C7.43088 14 7.23296 13.9201 7.07324 13.7604C6.91352 13.6007 6.83366 13.4027 6.83366 13.1666C6.83366 12.9305 6.91352 12.7326 7.07324 12.5729C7.23296 12.4132 7.43088 12.3333 7.66699 12.3333C7.9031 12.3333 8.10102 12.4132 8.26074 12.5729C8.42046 12.7326 8.50033 12.9305 8.50033 13.1666C8.50033 13.4027 8.42046 13.6007 8.26074 13.7604C8.10102 13.9201 7.9031 14 7.66699 14ZM4.33366 14C4.09755 14 3.89963 13.9201 3.73991 13.7604C3.58019 13.6007 3.50033 13.4027 3.50033 13.1666C3.50033 12.9305 3.58019 12.7326 3.73991 12.5729C3.89963 12.4132 4.09755 12.3333 4.33366 12.3333C4.56977 12.3333 4.76769 12.4132 4.92741 12.5729C5.08713 12.7326 5.16699 12.9305 5.16699 13.1666C5.16699 13.4027 5.08713 13.6007 4.92741 13.7604C4.76769 13.9201 4.56977 14 4.33366 14ZM11.0003 14C10.7642 14 10.5663 13.9201 10.4066 13.7604C10.2469 13.6007 10.167 13.4027 10.167 13.1666C10.167 12.9305 10.2469 12.7326 10.4066 12.5729C10.5663 12.4132 10.7642 12.3333 11.0003 12.3333C11.2364 12.3333 11.4344 12.4132 11.5941 12.5729C11.7538 12.7326 11.8337 12.9305 11.8337 13.1666C11.8337 13.4027 11.7538 13.6007 11.5941 13.7604C11.4344 13.9201 11.2364 14 11.0003 14ZM1.83366 17.3333C1.37533 17.3333 0.982964 17.1701 0.656576 16.8437C0.330187 16.5173 0.166992 16.125 0.166992 15.6666V3.99996C0.166992 3.54163 0.330187 3.14926 0.656576 2.82288C0.982964 2.49649 1.37533 2.33329 1.83366 2.33329H2.66699V0.666626H4.33366V2.33329H11.0003V0.666626H12.667V2.33329H13.5003C13.9587 2.33329 14.351 2.49649 14.6774 2.82288C15.0038 3.14926 15.167 3.54163 15.167 3.99996V15.6666C15.167 16.125 15.0038 16.5173 14.6774 16.8437C14.351 17.1701 13.9587 17.3333 13.5003 17.3333H1.83366ZM1.83366 15.6666H13.5003V7.33329H1.83366V15.6666Z" />
							</svg>';
					}

					$output .= '<p>' . esc_html( $post_data['post_date_formatted'] ) . '</p>';
					$output .= '</a>';
				}

				$output .= '</div>';
			}
			if ( filter_var( $attributes['enableOptions']['postContent'], FILTER_VALIDATE_BOOLEAN ) ) {
				$output .= '<div class="post__content">';
				$output .= '<div>';

				if ( isset( $post_data['post_excerpt'] ) && ! empty( $post_data['post_excerpt'] ) ) {
					$output .= cozy_create_excerpt( $post_data['post_excerpt'], $attributes['enableOptions']['postExcerpt'] );
				} else {
					$output .= cozy_create_excerpt( $post_data['post_content'], $attributes['enableOptions']['postExcerpt'] );
				}

				$output .= '</div>';
				if ( filter_var( $attributes['enableOptions']['readMore'], FILTER_VALIDATE_BOOLEAN ) ) {
					$open_new_tab = isset( $attributes['enableOptions']['readMoreNewTab'] ) && filter_var( $attributes['enableOptions']['readMoreNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
					$output      .= '<span class="post__read-more"><a class="post__read-more-link" href="' . esc_url( $post_data['post_link'] ) . '" target="' . $open_new_tab . '" rel="noopener">' . esc_html__( 'Read More', 'cozy-addons' ) . '</a></span>';
				}
				$output .= '</div>';
			}

			$output .= '</div>';

			if ( filter_var( $attributes['enableOptions']['postImage'], FILTER_VALIDATE_BOOLEAN ) && ! empty( $post_data['post_image_url'] ) && 'right' === $attributes['postOptions']['image']['position'] ) {
				$classes   = array();
				$classes[] = 'post__image';
				$classes[] = filter_var( $attributes['postOptions']['image']['hoverEffect'], FILTER_VALIDATE_BOOLEAN ) ? 'has-hover-effect' : '';

				$has_post_link = isset( $attributes['enableOptions']['imgLinkPost'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) ? 'href="' . esc_url( $post_data['post_link'] ) . '"' : '';
				$open_new_tab  = isset( $attributes['enableOptions']['imgLinkPost'], $attributes['enableOptions']['imgLinkNewTab'] ) && filter_var( $attributes['enableOptions']['imgLinkPost'], FILTER_VALIDATE_BOOLEAN ) && filter_var( $attributes['enableOptions']['imgLinkNewTab'], FILTER_VALIDATE_BOOLEAN ) ? '_blank' : '';
				$output       .= '<figure class="' . implode( ' ', $classes ) . '"><a ' . $has_post_link . ' target="' . $open_new_tab . '" rel="noopener"><img src="' . esc_url( $post_data['post_image_url'] ) . '" /></a></figure>';
			}

			$output .= '</li>';
		}
	}

	$selected_category             = 'category' === $attributes['sortBy'] && isset( $attributes['selectedCategory'] ) ? array( $attributes['selectedCategory'] ) : array();
	$cozy_block_magazine_list_args = array(
		'post_type'           => 'post',
		'orderby'             => 'date',
		'order'               => 'DESC',
		'posts_per_page'      => $attributes['perPage'],
		'ignore_sticky_posts' => $attributes['enableOptions']['ignoreSticky'],
		'category__in'        => $selected_category,
		'post__not_in'        => array(),
		'post_status'         => 'publish',
		'has_password'        => false,
	);

	if ( isset( $attributes['offset'] ) && ! empty( $attributes['offset'] ) ) {
		$offset_args = array(
			'post_type'      => 'post',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids', // Corrected this line
			'posts_per_page' => $attributes['offset'],
			'post_status'    => 'publish',
			'has_password'   => false,
		);

		$offset_query = new \WP_Query( $offset_args );

		if ( ! empty( $offset_query->posts ) ) {
			$cozy_block_magazine_list_args['post__not_in'] = array_merge(
				$cozy_block_magazine_list_args['post__not_in'],
				$offset_query->posts
			);
		}
	}

	$excluded_post_ids = isset( $attributes['exclude'] ) ? explode( ',', sanitize_text_field( $attributes['exclude'] ) ) : array();
	if ( is_array( $excluded_post_ids ) && ! empty( $excluded_post_ids ) ) {
		$cozy_block_magazine_list_args['post__not_in'] = array_merge( $cozy_block_magazine_list_args['post__not_in'], $excluded_post_ids );
	}

	$additional_post_data = get_cozy_block_magazine_list_posts( $cozy_block_magazine_list_args );

	$cozy_block_magazine_list_args['posts_per_page'] = -1;
	$all_posts                                       = get_cozy_block_magazine_list_posts( $cozy_block_magazine_list_args );

	$remaining_posts = array_udiff(
		$all_posts,
		$additional_post_data,
		function ( $a, $b ) {
			return $a['ID'] - $b['ID'];
		}
	);

	// Assuming you have pagination or offset to get remaining posts in chunks.
	$offset                = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$posts_per_page        = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;
	$remaining_posts_chunk = array_slice( $remaining_posts, $offset, $posts_per_page );
	$next_chunk            = array_slice( $remaining_posts, $offset + $posts_per_page, $posts_per_page );

	if ( empty( $remaining_posts_chunk ) ) {
		wp_send_json_error( '' );
	}

	if ( ! empty( $remaining_posts_chunk ) ) {
		// Output the posts.
		$output = '';
		foreach ( $remaining_posts_chunk as $post_data ) {
			// Customize the HTML structure as per your requirement .
			render_cozy_block_magazine_list_posts_load_more_data( $attributes, $post_data, $output );
		}
		$return_data = array(
			'render'           => $output,
			'next_chunk_count' => count( $next_chunk ),
		);
		wp_send_json_success( $return_data );
	}
}
add_action( 'wp_ajax_cozy_block_magazine_list_loader', 'cozy_block_magazine_list_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_magazine_list_loader', 'cozy_block_magazine_list_load_content' );

/**
 * Loads and outputs the content for the Popular Posts block via AJAX or server-side rendering.
 *
 * This function retrieves and renders a list of popular posts, typically sorted by view count
 * or other popularity metrics. It supports dynamic loading based on query parameters like
 * time range, post type, category, or offset.
 */
function cozy_block_popular_posts_load_content() {
	check_ajax_referer( 'cozy_block_popular_posts_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : array();

	if ( empty( $attributes ) ) {
		return;
	}

	/* Fetch Posts */
	if ( ! function_exists( 'get_cozy_block_popular_posts' ) ) {
		function get_cozy_block_popular_posts( $args = array() ) {
			if ( ! empty( $args ) ) {
				$popular_posts        = new \WP_Query( $args );
				$additional_post_data = array();

				foreach ( $popular_posts->posts as $post_data ) {
					$post_image_url = get_the_post_thumbnail_url( $post_data->ID );
					$post_link      = get_permalink( $post_data->ID );

					// Get categories and their links.
					$categories                  = get_the_category( $post_data->ID );
					$post_categories             = array();
					$post_id                     = $post_data->ID;
					$post_data                   = (array) $post_data; // Convert WP_Post object to an array.
					$post_data['post_image_url'] = $post_image_url;

					foreach ( $categories as $category ) {
						$post_categories[] = array(
							'name'        => $category->name,
							'link'        => get_category_link( $category->term_id ),
							'count'       => $category->count,
							'description' => $category->description,
							'slug'        => $category->slug,
							'taxonomy'    => $category->taxonomy,
							'parent'      => $category->parent,
						);
					}
					$post_data['post_categories'] = $post_categories;

					$post_data['post_author_name']    = get_the_author_meta( 'display_name', $post_data['post_author'] ) ?? '';
					$post_data['post_author_url']     = get_author_posts_url( $post_data['post_author'] ) ?? '';
					$post_data['post_link']           = $post_link;
					$post_data['post_date_formatted'] = get_the_date( '', $post_id );
					$post_data['comment_link']        = get_comments_link( $post_id );
					$additional_post_data[]           = $post_data;
				}

				wp_reset_postdata();

				return $additional_post_data;
			}
			return array();
		}
	}

	$cozy_block_popular_posts_args = array(
		'post_type'           => 'post',
		'meta_key'            => 'cozy_post_views_count', // Replace with your popularity field.
		'orderby'             => 'meta_value_num',
		'order'               => 'DESC',
		'posts_per_page'      => $attributes['perPage'], // Number of popular posts to retrieve.
		'ignore_sticky_posts' => true,
		'post_status'         => 'publish',
		'has_password'        => false,
	);

	$additional_post_data = get_cozy_block_popular_posts( $cozy_block_popular_posts_args );

	$cozy_block_popular_posts_args['posts_per_page'] = -1;
	$all_posts                                       = get_cozy_block_popular_posts( $cozy_block_popular_posts_args );

	$remaining_posts = array_udiff(
		$all_posts,
		$additional_post_data,
		function ( $a, $b ) {
			return $a['ID'] - $b['ID'];
		}
	);

	// Assuming you have pagination or offset to get remaining posts in chunks.
	$offset                = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$posts_per_page        = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;
	$remaining_posts_chunk = array_slice( $remaining_posts, $offset, $posts_per_page );
	$next_chunk            = array_slice( $remaining_posts, $offset + $posts_per_page, $posts_per_page );

	if ( empty( $remaining_posts_chunk ) ) {
		wp_send_json_error( '' );
	}

	if ( ! empty( $remaining_posts_chunk ) ) {
		// Output the posts.
		$output = '';
		foreach ( $remaining_posts_chunk as $post_data ) {
			// Customize the HTML structure as per your requirement .
			\CozyAddons\Helpers\BlockRender::popular_posts_render( $attributes, $post_data, $output );
		}
		$return_data = array(
			'render'           => $output,
			'next_chunk_count' => count( $next_chunk ),
		);
		wp_send_json_success( $return_data );
	}
}
add_action( 'wp_ajax_cozy_block_popular_posts_loader', 'cozy_block_popular_posts_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_popular_posts_loader', 'cozy_block_popular_posts_load_content' );

/**
 * Loads and outputs the content for the Trending Posts block via AJAX or server-side rendering.
 *
 * This function retrieves and displays a list of trending posts, usually based on post view counts
 * or custom metrics tracked over a specific time range (e.g., daily, weekly).
 * It can support additional filters like categories, tags, or post types.
 */
function cozy_block_trending_posts_load_content() {
	check_ajax_referer( 'cozy_block_trending_posts_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : array();

	if ( empty( $attributes ) ) {
		return;
	}

	if ( ! function_exists( 'get_cozy_block_trending_posts' ) ) {
		function get_cozy_block_trending_posts( $args = array() ) {
			if ( ! empty( $args ) ) {
				$popular_posts        = new \WP_Query( $args );
				$additional_post_data = array();

				foreach ( $popular_posts->posts as $post_data ) {
					$post_image_url = get_the_post_thumbnail_url( $post_data->ID );
					$post_link      = get_permalink( $post_data->ID );

					$categories                  = get_the_category( $post_data->ID );
					$post_categories             = array();
					$post_id                     = $post_data->ID;
					$post_data                   = (array) $post_data;
					$post_data['post_image_url'] = $post_image_url;

					foreach ( $categories as $category ) {
						$post_categories[] = array(
							'name'        => $category->name,
							'link'        => get_category_link( $category->term_id ),
							'count'       => $category->count,
							'description' => $category->description,
							'slug'        => $category->slug,
							'taxonomy'    => $category->taxonomy,
							'parent'      => $category->parent,
						);
					}
					$post_data['post_categories'] = $post_categories;

					$post_data['post_author_name']    = get_the_author_meta( 'display_name', $post_data['post_author'] ) ?? '';
					$post_data['post_author_url']     = get_author_posts_url( $post_data['post_author'] ) ?? '';
					$post_data['post_link']           = $post_link;
					$post_data['post_date_formatted'] = get_the_date( '', $post_id );
					$post_data['comment_link']        = get_comments_link( $post_id );
					$additional_post_data[]           = $post_data;
				}

				wp_reset_postdata();

				return $additional_post_data;
			}
			return array();
		}
	}

	$offset         = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$posts_per_page = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;

	$cozy_block_trending_posts_args = array(
		'post_type'           => 'post',
		'meta_key'            => 'cozy_trending_post_views',
		'orderby'             => 'meta_value_num',
		'order'               => 'DESC',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'posts_per_page'      => $posts_per_page,
		'offset'              => $attributes['perPage'] + $offset,
		'has_password'        => false,
	);

	$remaining_posts_chunk             = get_cozy_block_trending_posts( $cozy_block_trending_posts_args );
	$next_chunk_args                   = $cozy_block_trending_posts_args;
	$next_chunk_args['offset']         = $attributes['perPage'] + $offset + $posts_per_page;
	$next_chunk_args['posts_per_page'] = 1;
	$next_chunk                        = get_cozy_block_trending_posts( $next_chunk_args );

	if ( empty( $remaining_posts_chunk ) ) {
		wp_send_json_error( '' );
	}

	$output = '';
	foreach ( $remaining_posts_chunk as $post_data ) {
		\CozyAddons\Helpers\BlockRender::trending_posts_render( $attributes, $post_data, $output );
	}

	$return_data = array(
		'render'           => $output,
		'next_chunk_count' => count( $next_chunk ),
	);
	wp_send_json_success( $return_data );
}
add_action( 'wp_ajax_cozy_block_trending_posts_loader', 'cozy_block_trending_posts_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_trending_posts_loader', 'cozy_block_trending_posts_load_content' );

/**
 * Loads and outputs the content for the Advanced Gallery block via AJAX or server-side rendering.
 *
 * This function dynamically generates a gallery layout based on the provided attributes,
 * such as image IDs, gallery style, columns, captions, or filters. It is used to support
 * advanced gallery features like lazy loading, pagination, category-based filtering, or lightbox support.
 */
function cozy_block_advanced_gallery_load_content() {
	check_ajax_referer( 'cozy_block_advanced_gallery_load_more', 'nonce', true );
	$attributes = isset( $_POST['attributes'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['attributes'] ) ), true ) : array();

	$offset   = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$tab_slug = isset( $_POST['tabSlug'] ) && '' !== $_POST['tabSlug'] ? sanitize_text_field( wp_unslash( $_POST['tabSlug'] ) ) : '';

	if ( empty( $attributes ) ) {
		return;
	}

	/* Gallery Render */
	if ( 'grid' === $attributes['display'] ) {
		if ( 'all' == $tab_slug ) {
			$limit                 = count( (array) $attributes['mediaCollection'] ) - 1;
			$remaining_posts       = array_slice( (array) $attributes['mediaCollection'], $attributes['perPage'], $limit );
			$posts_per_page        = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;
			$remaining_posts_chunk = array_slice( $remaining_posts, $offset, $posts_per_page );
			$next_chunk            = array_slice( $remaining_posts, $offset + $posts_per_page, $posts_per_page );
			if ( empty( $remaining_posts_chunk ) ) {
				wp_send_json_error( $remaining_posts_chunk );
			}

			if ( ! empty( $remaining_posts_chunk ) ) {
				// Output the posts.
				$output = '';
				foreach ( $remaining_posts_chunk as $media ) {
					// Customize the HTML structure as per your requirement .
					\CozyAddons\Helpers\BlockRender::advanced_gallery_render( $attributes, $media, $output );
				}
				$return_data = array(
					'render'           => $output,
					'next_chunk_count' => count( $next_chunk ),
					'tab_slug'         => $tab_slug,
				);
				wp_send_json_success( $return_data );
			}
		} else {
			$filtered_items = array_filter(
				(array) $attributes['mediaCollection'],
				function ( $item ) use ( $tab_slug ) {
					return isset( $item['categories'] ) && in_array( $tab_slug, $item['categories'], true );
				}
			);

			$tab_offset            = intval( $attributes['tabRemainingData'][ $tab_slug ]['offset'] );
			$limit                 = count( $filtered_items ) - 1;
			$remaining_posts       = array_slice( $filtered_items, $attributes['perPage'], $limit );
			$posts_per_page        = isset( $attributes['ajaxLoader']['content'] ) ? intval( $attributes['ajaxLoader']['content'] ) : 10;
			$remaining_posts_chunk = array_slice( $remaining_posts, $tab_offset, $posts_per_page );
			$next_chunk            = array_slice( $remaining_posts, $tab_offset + $posts_per_page, $posts_per_page );

			if ( empty( $remaining_posts_chunk ) ) {
				wp_send_json_error( $tab_slug );
			}

			if ( ! empty( $remaining_posts_chunk ) ) {
				// Output the posts.
				$output = '';
				foreach ( $remaining_posts_chunk as $media ) {
					// Customize the HTML structure as per your requirement .
					\CozyAddons\Helpers\BlockRender::advanced_gallery_render( $attributes, $media, $output );
				}
				$return_data = array(
					'render'           => $output,
					'next_chunk_count' => count( $next_chunk ),
					'tab_slug'         => $tab_slug,
				);
				wp_send_json_success( $return_data );
			}
		}
	}
}
add_action( 'wp_ajax_cozy_block_advanced_gallery_loader', 'cozy_block_advanced_gallery_load_content' );
add_action( 'wp_ajax_nopriv_cozy_block_advanced_gallery_loader', 'cozy_block_advanced_gallery_load_content' );

/**
 * Renders the wishlist data inside a sidebar layout.
 *
 * This function is responsible for generating and displaying the wishlist items
 * in a sidebar or off-canvas panel. It typically pulls wishlist data from user meta,
 * session, or a custom storage mechanism, and formats the output as HTML.
 */
function cozy_addons_wishlist_render_data_sidebar() {
	check_ajax_referer( 'cozy_block_wishlist_render_data_sidebar', 'sidebarNonce', true );
	$before_label = isset( $_POST['beforeLabel'] ) ? sanitize_text_field( wp_unslash( $_POST['beforeLabel'] ) ) : __( 'Wishlist (', 'cozy-addons' );
	$after_label  = isset( $_POST['afterLabel'] ) ? sanitize_text_field( wp_unslash( $_POST['afterLabel'] ) ) : __( ')', 'cozy-addons' );
	$alignment    = isset( $_POST['alignment'] ) ? sanitize_text_field( wp_unslash( $_POST['alignment'] ) ) : 'left';

	if ( isset( $_POST['wishlistData'] ) && is_array( $_POST['wishlistData'] ) ) {
		$wishlist_data = array_map( 'intval', $_POST['wishlistData'] );
	} elseif ( isset( $_POST['wishlistData'] ) ) {
		$wishlist_data = json_decode( sanitize_text_field( wp_unslash( $_POST['wishlistData'] ) ), true );
	} else {
		$wishlist_data = array();
	}

	$wishlist_data  = is_array( $wishlist_data ) ? $wishlist_data : array();
	$wishlist_count = count( $wishlist_data );
	$output         = '';

	if ( $before_label || $after_label ) {
		$output .= '<div class="cozy-block-wishlist__sidebar-header">';
		$output .= '<p class="sidebar-header-title title-align-' . esc_attr( $alignment ) . '">';
		$output .= esc_html( $before_label ) . ' ' . absint( $wishlist_count ) . ' ' . esc_html( $after_label );
		$output .= '</p>';
		$output .= '</div>';
	}

	$output .= '<ul class="cozy-block-wishlist__product-data-wrapper">';

	if ( empty( $wishlist_data ) ) {
		$output .= '<li class="cozy-block-wishlist__empty">';
		$output .= '<h2 class="cozy-block-wishlist__heading">' . esc_html__( 'Wishlist Empty!', 'cozy-addons' ) . '</h2>';
		$output .= '<p>' . esc_html__( 'Empty for now, but full of potential.', 'cozy-addons' ) . '</p>';
		$output .= '</li>';
	} else {
		krsort( $wishlist_data );

		foreach ( $wishlist_data as $product_id ) {
			$product = wc_get_product( $product_id );

			if ( $product && 'publish' === $product->get_status() && $product->is_visible() ) {
				$product_name        = $product->get_name();
				$product_link        = get_permalink( $product_id );
				$product_price       = wc_price( $product->get_price() );
				$product_description = $product->get_short_description() ? $product->get_short_description() : get_the_excerpt( $product_id );
				$product_image       = wp_get_attachment_url( $product->get_image_id() );
				$product_type        = $product->get_type();
				$cart_btn_text       = $product->add_to_cart_text();
				$is_in_stock         = $product->is_in_stock();
				$product_url         = 'external' !== $product_type ? get_permalink( $product_id ) : $product->get_product_url();

				$trash_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="25" viewBox="0 0 22 25" fill="currentColor">
                <path d="M1.5625 22.6563C1.5625 23.2779 1.80943 23.874 2.24897 24.3135C2.68851 24.7531 3.28465 25 3.90625 25H17.9688C18.5904 25 19.1865 24.7531 19.626 24.3135C20.0656 23.874 20.3125 23.2779 20.3125 22.6563V6.25001H1.5625V22.6563ZM14.8438 10.1563C14.8438 9.94906 14.9261 9.75034 15.0726 9.60383C15.2191 9.45732 15.4178 9.37501 15.625 9.37501C15.8322 9.37501 16.0309 9.45732 16.1774 9.60383C16.3239 9.75034 16.4062 9.94906 16.4062 10.1563V21.0938C16.4062 21.301 16.3239 21.4997 16.1774 21.6462C16.0309 21.7927 15.8322 21.875 15.625 21.875C15.4178 21.875 15.2191 21.7927 15.0726 21.6462C14.9261 21.4997 14.8438 21.301 14.8438 21.0938V10.1563ZM10.1562 10.1563C10.1562 9.94906 10.2386 9.75034 10.3851 9.60383C10.5316 9.45732 10.7303 9.37501 10.9375 9.37501C11.1447 9.37501 11.3434 9.45732 11.4899 9.60383C11.6364 9.75034 11.7188 9.94906 11.7188 10.1563V21.0938C11.7188 21.301 11.6364 21.4997 11.4899 21.6462C11.3434 21.7927 11.1447 21.875 10.9375 21.875C10.7303 21.875 10.5316 21.7927 10.3851 21.6462C10.2386 21.4997 10.1562 21.301 10.1562 21.0938V10.1563ZM5.46875 10.1563C5.46875 9.94906 5.55106 9.75034 5.69757 9.60383C5.84409 9.45732 6.0428 9.37501 6.25 9.37501C6.4572 9.37501 6.65591 9.45732 6.80243 9.60383C6.94894 9.75034 7.03125 9.94906 7.03125 10.1563V21.0938C7.03125 21.301 6.94894 21.4997 6.80243 21.6462C6.65591 21.7927 6.4572 21.875 6.25 21.875C6.0428 21.875 5.84409 21.7927 5.69757 21.6462C5.55106 21.4997 5.46875 21.301 5.46875 21.0938V10.1563ZM21.0938 1.56251H15.2344L14.7754 0.649423C14.6782 0.454215 14.5284 0.29001 14.3429 0.175281C14.1575 0.0605526 13.9437 -0.00014785 13.7256 8.5609e-06H8.14453C7.92694 -0.000827891 7.71352 0.0596463 7.52871 0.174503C7.34391 0.289359 7.19519 0.453951 7.09961 0.649423L6.64062 1.56251H0.78125C0.57405 1.56251 0.375336 1.64482 0.228823 1.79133C0.08231 1.93784 0 2.13656 0 2.34376L0 3.90626C0 4.11346 0.08231 4.31217 0.228823 4.45869C0.375336 4.6052 0.57405 4.68751 0.78125 4.68751H21.0938C21.301 4.68751 21.4997 4.6052 21.6462 4.45869C21.7927 4.31217 21.875 4.11346 21.875 3.90626V2.34376C21.875 2.13656 21.7927 1.93784 21.6462 1.79133C21.4997 1.64482 21.301 1.56251 21.0938 1.56251Z"/>
            </svg>';

				$is_linked = 'external' === $product_type || 'variable' === $product_type || 'grouped' === $product_type || ! $is_in_stock;

				$classes   = array( 'cozy-block-wishlist__sidebar-button' );
				$classes[] = $is_linked ? ( $is_in_stock ? '' : 'out-of-stock' ) : 'add__cart';
				$classes   = array_filter( $classes );

				$output .= '<li class="cozy-block-wishlist__product-data post-' . $product_id . '">';

					/* Image */
				if ( ! empty( $product_image ) ) {
					$output .= '<figure class="cozy-block-wishlist__product-image">';
					$output .= '<a href="' . esc_url( $product_link ) . '" rel="noopener" target="_blank">';
					$output .= '<img src="' . esc_url( $product_image ) . '" />';
					$output .= '</a>';
					$output .= '</figure>';
				}
				/* End Image */

				/* Content */
				$output .= '<div class="cozy-block-wishlist__product-content">';

				/* Title + Price */
				$output .= '<div class="cozy-block-wishlist__product-title-price">';
				$output .= '<p class="cozy-block-wishlist__product-title"><a href="' . esc_url( $product_link ) . '" rel="noopener" target="_blank">' . esc_html( $product_name ) . '</a></p>';
				$output .= '<p class="cozy-block-wishlist__product-price">' . $product_price . '</p>';
				$output .= '</div>';
				/* End Title + Price */

				/* Summary */
				$output .= '<p class="cozy-block-wishlist__product-summary">' . cozy_create_excerpt( $product_description ) . '</p>';
				/* End Summary */

				/* Buttons */
				$output .= '<div class="cozy-block-wishlist__btn-wrapper">';

				if ( $is_linked ) {
					$output .= '<a class="cozy-block-add-btn-has-link" href="' . esc_url( $product_url ) . '" rel="noopener" target="_blank">';
					$output .= '<div class="' . implode( ' ', $classes ) . '">' . $cart_btn_text . '</div>';
					$output .= '</a>';
				} else {
										$output .= '<div class="' . implode( ' ', $classes ) . ' " data-product-id="' . $product_id . '"><span class="wishlist__add-to-cart_text">' . $cart_btn_text . '</span></div>';

				}

				$output .= '<div class="cozy-block-wishlist-sidebar-remove-button-wrapper">';
				$output .= '<div class="cozy-block-wishlist__sidebar-button remove__wishlist" data-product-id="' . $product_id . '" data-product-name="' . esc_attr( $product_name ) . '">' . $trash_icon . '</div>';
				$output .= '</div>';

				$output .= '</div>';
				/* End Buttons */

				$output .= '</div>';
				/* End Content */

				$output .= '</li>';
			}
		}
	}

	$output .= '</ul>';
	/* End Product List */

	wp_send_json_success(
		array(
			'render'        => $output,
			'count'         => $wishlist_count,
			'wishlist_data' => $wishlist_data,
		)
	);
}
add_action( 'wp_ajax_cozy_block_wishlist_render_data_sidebar', 'cozy_addons_wishlist_render_data_sidebar' );
add_action( 'wp_ajax_nopriv_cozy_block_wishlist_render_data_sidebar', 'cozy_addons_wishlist_render_data_sidebar' );

/* Update Logged In user wishlist */
add_action( 'wp_ajax_cozy_block_wishlist_update_user_wishlist', 'cozy_block_wishlist_update_user_wishlist_callback' );
add_action( 'wp_ajax_nopriv_cozy_block_wishlist_update_user_wishlist', 'cozy_block_wishlist_update_user_wishlist_callback' );
if ( ! function_exists( 'cozy_block_wishlist_update_user_wishlist_callback' ) ) {
	function cozy_block_wishlist_update_user_wishlist_callback() {
		check_ajax_referer( 'cozy_block_wishlist_update_user_wishlist', 'wishlistNonce', true );

		$product_id = isset( $_POST['productId'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['productId'] ) ) ) : '';
		$user_id    = get_current_user_id();

		// Retrieve the current wishlist from user meta.
		$user_wishlist = get_user_meta( $user_id, 'cozy_block_wishlist_data', true ); // Add `true` to return a single value

		// Initialize the wishlist if it is not already an array.
		if ( ! is_array( $user_wishlist ) ) {
			$user_wishlist = array();
		}

		// Check if the product_id exists in the wishlist.
		$key = array_search( $product_id, $user_wishlist, true );

		if ( false !== $key ) {
			// Product exists in the wishlist, remove it.
			unset( $user_wishlist[ $key ] );
			// Reindex the array to prevent gaps.
			$user_wishlist = array_values( $user_wishlist );
		} else {
			// Product does not exist, add it to the wishlist.
			$user_wishlist[] = $product_id;

		}

		// Update the user meta with the modified wishlist.
		update_user_meta( $user_id, 'cozy_block_wishlist_data', $user_wishlist );

		wp_send_json_success(
			array(
				'user_wishlist' => get_user_meta( $user_id, 'cozy_block_wishlist_data', true ),
			)
		);
	}
}

/* Add product to cart */
add_action( 'wp_ajax_cozy_block_wishlist_add_to_cart', 'cozy_block_wishlist_add_to_cart_callback' );
add_action( 'wp_ajax_nopriv_cozy_block_wishlist_add_to_cart', 'cozy_block_wishlist_add_to_cart_callback' );

if ( ! function_exists( 'cozy_block_wishlist_add_to_cart_callback' ) ) {
	function cozy_block_wishlist_add_to_cart_callback() {
		check_ajax_referer( 'cozy_block_wishlist_add_to_cart', 'cartNonce', true );

		$product_id   = isset( $_POST['productId'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['productId'] ) ) ) : '';
		$product      = wc_get_product( $product_id );
		$product_type = $product ? $product->get_type() : '';
		$quantity     = isset( $_POST['productQuantity'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['productQuantity'] ) ) ) : 1;

		$added = WC()->cart->add_to_cart( $product_id, $quantity );

		ob_start();
		woocommerce_mini_cart();
		$mini_cart = ob_get_clean();

		if ( $added ) {
			wp_send_json_success(
				array(
					'message'       => 'Product Added To Cart',
					'product_name'  => get_the_title( $product_id ),
					'product_type'  => $product_type,
					'product_id'    => $product_id,
					'product_url'   => 'external' !== $product_type ? get_permalink( $product_id ) : $product->get_product_url(),
					'cart_btn_text' => $product->add_to_cart_text(),
					'cart_btn_url'  => $product->add_to_cart_url(),
					'cart_count'    => WC()->cart->get_cart_contents_count(),
					'cart_total'    => WC()->cart->get_cart_total(),
					'fragments'     => apply_filters(
						'woocommerce_add_to_cart_fragments',
						array(
							'div.widget_shopping_cart_content' =>
								'<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
						)
					),
					'cart_hash'     => WC()->cart->get_cart_hash(),
				)
			);
		} else {
			wp_send_json_error(
				array(
					'message'      => 'Failed To Add Cart',
					'product_type' => $product_type,
					'product_url'  => 'external' !== $product_type ? get_permalink( $product_id ) : $product->get_product_url(),
				)
			);
		}
	}
}

/* Quick View lightbox render */
add_action( 'wp_ajax_cozy_block_quick_view_lightbox_render', 'render_cozy_block_quick_view_lightbox_body' );
add_action( 'wp_ajax_nopriv_cozy_block_quick_view_lightbox_render', 'render_cozy_block_quick_view_lightbox_body' );
if ( ! function_exists( 'render_cozy_block_quick_view_lightbox_body' ) ) {
	function render_cozy_block_quick_view_lightbox_body() {
		check_ajax_referer( 'cozy_block_quick_view_render_data_lightbox', 'quickViewNonce', true );
		$product_id = isset( $_POST['productId'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['productId'] ) ) ) : '';

		$product = wc_get_product( $product_id );

		$output = '';

		if ( $product ) {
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

			// Get product details.
			$product_name         = get_the_title( $product_id );
			$product_link         = get_permalink( $product_id );
			$product_price        = $price;
			$product_description  = get_the_content( '', '', $product_id );
			$product_image        = get_the_post_thumbnail_url( $product_id );
			$product_type         = $product->get_type();
			$btn_text             = $product->add_to_cart_text();
			$product_rating_count = $product->get_review_count();
			$product_rating       = $product->get_average_rating();
			$product_categories   = get_the_terms( $product_id, 'product_cat' );
			$is_in_stock          = $product->is_in_stock();

			/* Close Button */
			$output .= '<div class="quick-view__lightbox-toolbar-button lightbox__close-button">';
			$output .= '<svg width="20px" height="20px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/" aria-hidden="true">';
			$output .= '<path d="M 4.7070312 3.2929688 L 3.2929688 4.7070312 L 10.585938 12 L 3.2929688 19.292969 L 4.7070312 20.707031 L 12 13.414062 L 19.292969 20.707031 L 20.707031 19.292969 L 13.414062 12 L 20.707031 4.7070312 L 19.292969 3.2929688 L 12 10.585938 L 4.7070312 3.2929688 z" />';
			$output .= '</svg>';
			$output .= '</div>';
			/* End Close Button */

			if ( ! empty( $product_image ) ) {
				$classes   = array();
				$classes[] = 'quick-view__product-image';
				$output   .= '<figure class="' . implode( ' ', $classes ) . '">';
				$output   .= '<a href="' . esc_url( $product_link ) . '" rel="noopener" target="_blank">';
				$output   .= '<img src="' . esc_url( $product_image ) . '" />';
				$output   .= '</a>';
				$output   .= '</figure>';
			}

			/* Product Details */
			$output .= '<div class="quick-view__product-detail">';
			$output .= '<h3 class="post__title"><a href="' . esc_url( $product_link ) . '" rel="noopener" target="_blank">' . esc_html( $product_name ) . '</a></h3>';
			$output .= '<div class="quick-view__product-taxonomies-wrapper">';
			if ( ! empty( $product_categories ) && ! is_wp_error( $product_categories ) ) {
				foreach ( $product_categories as $category ) {
					$category_link = get_term_link( $category );
					$output       .= '<a href="' . esc_url( $category_link ) . '" class="quick-view__product-category" rel="noopener" target="_blank">' . esc_html( $category->name ) . '</a>';
				}
			}
			$output .= '</div>';
			$output .= '<p class="post__content">' . cozy_create_excerpt( $product_description ) . '</p>';

			$output .= '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">';
			$output .= '<p class="post__price">' . $product_price . '</p>';

			if ( $product_rating_count > 0 ) {
				/* Product Rating */
				$rating_percent = floatval( $product_rating ) / 5 * 100 . '%';
				$output        .= '<div class="quick-view__product-review">';
				$output        .= '<div class="quick-view__product-rating" style="display:inline;background: linear-gradient(90deg, #fcb900 ' . $rating_percent . ', rgba(0,0,0,0.2) ' . $rating_percent . ');">★★★★★</div>';
				$output        .= '<span style="display:block;">(' . number_format( $product_rating, 1 ) . ' out of ' . $product_rating_count . _n( ' Review', ' Reviews', $product_rating_count, 'cozy-addons' ) . ')</span>';
				$output        .= '</div>';
				/* End Product Rating */
			}

			$output .= '</div>';

			/* Add to Cart */
			$output .= '<div class="quick-view__cart-wrapper">';

			// Only show quantity counter for simple in-stock products.
			if ( 'simple' === $product_type && $is_in_stock ) {
				$output .= '<div class="quick-view__quantity">';
				$output .= '<span class="quantity__increase"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M17.3051 12.1C17.3051 12.6 16.9051 13 16.4051 13H12.8051V16.4C12.8051 16.9 12.4051 17.3 11.9051 17.3C11.4051 17.3 11.0051 16.9 11.0051 16.4V13H7.60511C7.10511 13 6.70511 12.6 6.70511 12.1C6.70511 11.6 7.10511 11.2 7.60511 11.2H11.0051V7.6C11.0051 7.1 11.4051 6.7 11.9051 6.7C12.4051 6.7 12.8051 7.1 12.8051 7.6V11.2H16.4051C16.9051 11.2 17.3051 11.6 17.3051 12.1Z" />
				</svg></span>';
				$output .= '<input class="quick-view__quantity-input" type="text" value="1" disabled />';
				$output .= '<span class="quantity__decrease opacity-50"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
				<path d="M5 11.25h14v1.5H5z" />
				</svg></span>';
				$output .= '</div>';
			}
			$output .= '<div class="quick-view__cart-buttons">';

			if ( 'simple' === $product_type ) {
				// Simple product — AJAX add to cart with spinner.
				$output .= '<div class="quick-view__cart-button post__cart-button product_type_simple">';
				$output .= '<svg class="loader-icon display-none" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
					<path d="M7.99998 2.66666C9.72665 2.66666 11.2626 3.48666 12.238 4.762L10.6666 6.33333H14.6666V2.33333L13.1873 3.81266C12.5631 3.03781 11.773 2.41284 10.8753 1.98376C9.97754 1.55467 8.99499 1.33241 7.99998 1.33333C4.31798 1.33333 1.33331 4.318 1.33331 8H2.66665C2.66665 6.58551 3.22855 5.22896 4.22874 4.22876C5.22894 3.22857 6.58549 2.66666 7.99998 2.66666ZM13.3333 8C13.3333 9.11533 12.9837 10.2026 12.3336 11.1089C11.6835 12.0151 10.7656 12.6948 9.7091 13.0522C8.65259 13.4096 7.51062 13.4268 6.44382 13.1014C5.37703 12.776 4.4391 12.1243 3.76198 11.238L5.33331 9.66666H1.33331V13.6667L2.81265 12.1873C3.43687 12.9622 4.22694 13.5872 5.12468 14.0162C6.02242 14.4453 7.00497 14.6676 7.99998 14.6667C11.682 14.6667 14.6666 11.682 14.6666 8H13.3333Z" />
					</svg>';
				$output .= '<span class="cart-button__label">' . esc_html( $btn_text ) . '</span>';
				$output .= '</div>';
				$output .= '<a class="quick-view__cart-view" href="' . esc_url( wc_get_cart_url() ) . '" rel="noopener" target="_blank">' . esc_html__( 'View My Cart', 'cozy-addons' ) . '</a>';
			} elseif ( 'external' === $product_type ) {
				// External product — link to external URL.
				$output .= '<a class="quick-view__cart-button post__cart-button" href="' . esc_url( $product->get_product_url() ) . '" rel="noopener" target="_blank">';
				$output .= '<span class="cart-button__label">' . esc_html( $btn_text ) . '</span>';
				$output .= '</a>';
			} else {
				// Variable, grouped, etc — link to the product page.
				$output .= '<a class="quick-view__cart-button post__cart-button" href="' . esc_url( $product_link ) . '" rel="noopener" target="_blank">';
				$output .= '<span class="cart-button__label">' . esc_html( $btn_text ) . '</span>';
				$output .= '</a>';
			}

			$output .= '</div>'; // .quick-view__cart-buttons
			$output .= '</div>';
			/* End Add to Cart */

			if ( $product_rating_count > 0 ) {
				/* Product Rating Carousel */
				$output .= '<div class="quick-view__rating swiper__container">';
				$output .= '<div class="swiper-wrapper">';
				$args    = array(
					'post_type' => 'product',
					'post_id'   => $product_id,
					'status'    => 'approve',
					'orderby'   => 'date',
					'order'     => 'DESC',
				);

				$reviews = get_comments( $args );

				foreach ( $reviews as $review ) {
					$user_avatar    = get_avatar_url( $review->user_id );
					$timestamp      = strtotime( $review->comment_date );
					$comment_rating = get_comment_meta( $review->comment_ID, 'rating', true );
					$rating_percent = $comment_rating / 5 * 100 . '%';

					$output .= '<div class="quick-view__rating-item swiper-slide">';

					$output .= '<figure class="quick-view__user-avatar">'; /* User Avatar */
					$output .= '<img src="' . esc_url( $user_avatar ) . '" />';
					$output .= '</figure>'; /* End User Avatar */

					$output .= '<div style="display:inline-block;margin-left:10px;">'; /* Rating details */
					$output .= '<p class="review-author">' . esc_html( $review->comment_author ) . '</p>';
					$output .= '<p class="review-date">' . gmdate( 'd M, Y', $timestamp ) . '</p>';
					$output .= '<div class="quick-view__product-rating" style="display:inline;background: linear-gradient(90deg, #fcb900 ' . $rating_percent . ', rgba(0,0,0,0.2) ' . $rating_percent . ');">★★★★★</div>';

					$output .= '</div>'; /* End Rating Details */
					$output .= '<div class="review-content">' . cozy_create_excerpt( $review->comment_content, 30 ) . '</div>';

					$output .= '</div>'; /* End Swiper Slide */
				}
				$output .= '</div>';

				$output .= '<div class="swiper-pagination"></div>';

				$output .= '</div>';
				/* End Product Rating Carousel */
			}

			$output .= '</div>';
			/* End Product Details */

			wp_send_json_success(
				array(
					'render'     => $output,
					'attributes' => $attributes,
				)
			);
		}
	}
}

function cozy_remove_special_chars( $str, $args = array() ) {
	$special_chars = array( ';', '=', '(', ')', ' ' );
	if ( ! empty( $args ) && is_array( $args ) ) {
		$special_chars = array_diff( $special_chars, $args );
	}

	$str = wp_strip_all_tags( $str );

	return str_replace( $special_chars, '', $str );
}

/**
 * Filters HTML content to allow only a specific set of HTML tags and attributes.
 *
 * This function helps prevent XSS (Cross-Site Scripting) attacks by sanitizing
 * user-provided content and ensuring only safe HTML elements and attributes
 * are allowed. It uses the wp_kses() function internally to enforce the whitelist.
 *
 * @param string $content The HTML content to be sanitized.
 *
 * @return string The sanitized content with only the allowed HTML tags and attributes.
 */
function cozy_filter_html_tags( $tag ) {
	$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );

	// Convert the user input to lowercase to ensure case-insensitive comparison.
	$tag = strtolower( trim( $tag ) );

	// Check if the tag is in the whitelist; return it if valid, otherwise return 'p'.
	return in_array( $tag, $allowed_tags, true ) ? $tag : 'p';
}

/**
 * Retrieves the plugin versions of the Cozy Addons plugin from the WordPress API.
 *
 * This function sends a request to the WordPress Plugin API endpoint for Cozy Addons
 * and retrieves the available versions. It processes the response, checks if it is serialized
 * or JSON, and extracts version information into an array. The versions are then sorted
 * in descending order based on the version number.
 *
 * @return array An array of plugin versions, each containing 'version' and 'url' keys.
 *               - 'version' is the plugin version number.
 *               - 'url' is the download URL for the plugin version.
 *               If the response does not contain version data or is invalid,
 *               an empty array will be returned.
 */
function cozy_addons_get_plugin_versions() {
	$response = wp_remote_get( 'https://api.wordpress.org/plugins/info/1.0/cozy-addons/' );

	$response = wp_remote_retrieve_body( $response );

	if ( is_serialized( $response ) ) {
		$response = maybe_unserialize( $response );
	} else {
		$response = json_decode( $response );
	}

	if ( ! is_object( $response ) ) {
		return array();
	}
	if ( ! isset( $response->versions ) ) {
		return array();
	}

	$versions = array();
	foreach ( $response->versions as $key => $value ) {
		$versions[] = array(
			'version' => is_object( $value ) ? $value->version : $key,
			'url'     => is_object( $value ) ? $value->file : $value,
		);
	}

	usort(
		$versions,
		function ( $a, $b ) {
			return version_compare( $b['version'], $a['version'] );
		}
	);

	array_pop( $versions );

	return array_slice( $versions, 0, 25 );
}

/**
 * Adds data attributes for the responsive show/hide in the block.
 *
 * @param string $block_content The content serialized block content.
 * @param array  $block The parsed block.
 */
function append_cozy_responsive_data_attributes( &$block_content, &$block ) {
	$enabled_blocks = array(
		'core/buttons',
		'core/button',
		'core/columns',
		'core/column',
		'core/group',
		'core/heading',
		'core/paragraph',
		'core/image',
		'cozy-block/grid',
	);

	if ( ! isset( $block['attrs']['cozyResponsiveShow'] ) || ! in_array( $block['blockName'], $enabled_blocks, true ) ) {
		return $block_content;
	}

	$cozy_responsive_show = $block['attrs']['cozyResponsiveShow'];

	$desktop_class = $cozy_responsive_show['desktopShow'] ? 'cozy-responsive-desktop-show' : 'cozy-responsive-desktop-hide';
	$tablet_class  = $cozy_responsive_show['tabletShow'] ? 'cozy-responsive-tablet-show' : 'cozy-responsive-tablet-hide';
	$mobile_class  = $cozy_responsive_show['mobileShow'] ? 'cozy-responsive-mobile-show' : 'cozy-responsive-mobile-hide';

	$tablet_viewport = intval( $cozy_responsive_show['tabletViewport'] );
	$mobile_viewport = intval( $cozy_responsive_show['mobileViewport'] );

	$responsive_classes = ' ' . $desktop_class . ' ' . $tablet_class . ' ' . $mobile_class;

	// Generate and inject CSS.
	$css = '
		@media (max-width: ' . $tablet_viewport . 'px) {
			.cozy-responsive-tablet-hide { display: none !important; }
			.cozy-responsive-tablet-show { display: block !important; }
		}
		@media (min-width: ' . ( $tablet_viewport + 1 ) . 'px) {
			.cozy-responsive-desktop-hide { display: none !important; }
			.cozy-responsive-desktop-show { display: block !important; }
		}
		@media (max-width: ' . $mobile_viewport . 'px) {
			.cozy-responsive-mobile-hide { display: none !important; }
			.cozy-responsive-mobile-show { display: block !important; }
		}
	';

	add_action(
		'wp_head',
		function () use ( $css ) {
			echo '<style>' . esc_attr( $css ) . '</style>';
		}
	);

	if ( 'core/heading' === $block['blockName'] ) {
		$level = $block['attrs']['level'] ?? '2';

		preg_match( '/<h' . $level . ' class="([^"]+)"/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';
		$updated_class  = trim( $existing_class . $responsive_classes );

		$block_content = preg_replace(
			'/<h' . $level . ' class="' . preg_quote( $existing_class ) . '.*?"/',
			'<h' . $level . ' class="' . esc_attr( $updated_class ) . '"',
			$block_content
		);

	} elseif ( 'core/paragraph' === $block['blockName'] ) {
		preg_match( '/<p(?:\s+class="([^"]+)")?/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';
		$updated_class  = trim( $existing_class . $responsive_classes );

		if ( $existing_class ) {
			$block_content = preg_replace(
				'/<p(\s+class="' . preg_quote( $existing_class ) . '.*?)?"/',
				'<p class="' . esc_attr( $updated_class ) . '"',
				$block_content
			);
		} else {
			$block_content = preg_replace(
				'/<p/',
				'<p class="' . esc_attr( $updated_class ) . '"',
				$block_content,
				1
			);
		}
	} elseif ( 'core/image' === $block['blockName'] ) {
		preg_match( '/<figure(?:\s+class="([^"]+)")?/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';
		$updated_class  = trim( $existing_class . $responsive_classes );

		if ( $existing_class ) {
			$block_content = preg_replace(
				'/<figure(\s+class="' . preg_quote( $existing_class ) . '.*?)?"/',
				'<figure class="' . esc_attr( $updated_class ) . '"',
				$block_content
			);
		} else {
			$block_content = preg_replace(
				'/<figure/',
				'<figure class="' . esc_attr( $updated_class ) . '"',
				$block_content,
				1
			);
		}
	} else {
		preg_match( '/<div class="([^"]+)"/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';
		$updated_class  = trim( $existing_class . $responsive_classes );

		$block_content = preg_replace(
			'/<div class="' . preg_quote( $existing_class ) . '.*?"/',
			'<div class="' . esc_attr( $updated_class ) . '"',
			$block_content
		);
	}

	return $block_content;
}

/**
 * Adds data attributes for the hover effect in the block.
 *
 * @param string $block_content The content serialized block content.
 * @param array  $block The parsed block.
 */
function append_cozy_hover_effect_data_attributes( &$block_content, &$block ) {
	$enabled_blocks = array(
		'core/buttons',
		'core/button',
		'core/group',
		'core/columns',
		'core/column',
		'core/image',
	);

	if ( ! isset( $block['attrs']['cozyHoverEffect'] ) && ! in_array( $block['blockName'], $enabled_blocks, true ) ) {
		return $block_content;
	}

	if ( isset( $block['attrs']['cozyHoverEffect'] ) && in_array( $block['blockName'], $enabled_blocks, true ) ) {
		$cozy_hover_effect = $block['attrs']['cozyHoverEffect'];

		// Extract the existing class attribute
		preg_match( '/<div class="([^"]+)"/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';

		preg_match(
			'/<div[^>]*\bclass=".*?\b' . preg_quote( $existing_class, '/' ) . '\b.*?"[^>]*\sstyle="([^"]*)"/',
			$block_content,
			$matches
		);
		$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

		// Append the custom class and inline styles to the class attribute
		$updated_class = trim( $existing_class . ' cozy-hover-effect__initialized' );

		if ( filter_var( $cozy_hover_effect['boxShadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$updated_class .= ' cozy-hover-effect__has-default-box-shadow';
		}

		if ( filter_var( $cozy_hover_effect['boxShadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$updated_class .= ' cozy-hover-effect__has-hover-box-shadow';
		}

		$cozy_hover_string = '';

		// Hover Transform.
		if ( isset( $cozy_hover_effect['transformEnabled'] ) && filter_var( $cozy_hover_effect['transformEnabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$cozy_hover_string .= ';--cozyHoverTranslateX:' . esc_attr( $cozy_hover_effect['transform']['translateX'] ) . 'px;--cozyHoverTranslateY:' . esc_attr( $cozy_hover_effect['transform']['translateY'] ) . 'px;--cozyHoverRotate: ' . esc_attr( $cozy_hover_effect['transform']['rotate'] ) . 'deg;--cozyHoverScale: ' . esc_attr( $cozy_hover_effect['transform']['scale'] );
		}

		$shadow_color = array(
			'default' => isset( $cozy_hover_effect['boxShadow']['color'] ) ? esc_attr( sanitize_text_field( $cozy_hover_effect['boxShadow']['color'] ) ) : '',
			'hover'   => isset( $cozy_hover_effect['boxShadowHover']['color'] ) ? esc_attr( sanitize_text_field( $cozy_hover_effect['boxShadowHover']['color'] ) ) : '',
		);
		$shadow       = array(
			'horizontal' => isset( $cozy_hover_effect['boxShadow']['horizontal'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadow']['horizontal'] ) ) : '',
			'vertical'   => isset( $cozy_hover_effect['boxShadow']['vertical'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadow']['vertical'] ) ) : '',
			'blur'       => isset( $cozy_hover_effect['boxShadow']['blur'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadow']['blur'] ) ) : '',
			'spread'     => isset( $cozy_hover_effect['boxShadow']['spread'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadow']['spread'] ) ) : '',
			'position'   => isset( $cozy_hover_effect['boxShadow']['position'] ) ? esc_attr( sanitize_text_field( $cozy_hover_effect['boxShadow']['position'] ) ) : '',
		);
		$shadow_hover = array(
			'horizontal' => isset( $cozy_hover_effect['boxShadowHover']['horizontal'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadowHover']['horizontal'] ) ) : '',
			'vertical'   => isset( $cozy_hover_effect['boxShadowHover']['vertical'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadowHover']['vertical'] ) ) : '',
			'blur'       => isset( $cozy_hover_effect['boxShadowHover']['blur'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadowHover']['blur'] ) ) : '',
			'spread'     => isset( $cozy_hover_effect['boxShadowHover']['spread'] ) ? esc_attr( intval( $cozy_hover_effect['boxShadowHover']['spread'] ) ) : '',
			'position'   => isset( $cozy_hover_effect['boxShadowHover']['position'] ) ? esc_attr( sanitize_text_field( $cozy_hover_effect['boxShadowHover']['position'] ) ) : '',
		);
		// Default Box Shadow.
		if ( isset( $cozy_hover_effect['boxShadow']['enabled'] ) && filter_var( $cozy_hover_effect['boxShadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$cozy_hover_string .= ';--cozyDefaultBoxShadow:' . $shadow['horizontal'] . 'px ' . $shadow['vertical'] . 'px ' . $shadow['blur'] . 'px ' . $shadow['spread'] . 'px ' . $shadow_color['default'] . ' ' . $shadow['position'];
		}
		// Hover Box Shadow.
		if ( isset( $cozy_hover_effect['boxShadowHover']['enabled'] ) && filter_var( $cozy_hover_effect['boxShadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$cozy_hover_string .= ';--cozyHoverBoxShadow:' . $shadow_hover['horizontal'] . 'px ' . $shadow_hover['vertical'] . 'px ' . $shadow_hover['blur'] . 'px ' . $shadow_hover['spread'] . 'px ' . $shadow_color['hover'] . ' ' . $shadow_hover['position'];
		}

		// Z Index attribute.
		if ( isset( $cozy_hover_effect['hasZIndex'] ) && filter_var( $cozy_hover_effect['hasZIndex'], FILTER_VALIDATE_BOOLEAN ) ) {
			$cozy_hover_string .= ';z-index:' . esc_attr( intval( $cozy_hover_effect['zIndex'] ) );
		}

		// Transform Default.
		if ( isset( $cozy_hover_effect['transformDefaultEnabled'] ) && filter_var( $cozy_hover_effect['transformDefaultEnabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$translate_x = isset( $cozy_hover_effect['transformDefault']['translateX'] ) ? 'translateX(' . esc_attr( $cozy_hover_effect['transformDefault']['translateX'] ) . 'px) ' : '';
			$translate_y = isset( $cozy_hover_effect['transformDefault']['translateY'] ) ? 'translateY(' . esc_attr( $cozy_hover_effect['transformDefault']['translateY'] ) . 'px) ' : '';
			$rotate      = isset( $cozy_hover_effect['transformDefault']['rotate'] ) ? 'rotate(' . esc_attr( $cozy_hover_effect['transformDefault']['rotate'] ) . 'deg) ' : '';
			$scale       = isset( $cozy_hover_effect['transformDefault']['scale'] ) ? 'scale(' . esc_attr( $cozy_hover_effect['transformDefault']['scale'] ) . ')' : '';

			if ( ! empty( $translate_x ) || ! empty( $translate_y ) || ! empty( $rotate ) || ! empty( $scale ) ) {
				$cozy_hover_string .= ';transform: ' . $translate_x . $translate_y . $rotate . $scale;
			}
		}

		// Overflow.
		if ( isset( $cozy_hover_effect['hasOverflow'] ) && filter_var( $cozy_hover_effect['hasOverflow'], FILTER_VALIDATE_BOOLEAN ) ) {
			$updated_class .= ' cozy-hover-effect__overflow-' . $cozy_hover_effect['overflow'] . ' ';
		}

		if ( 'core/button' !== $block['blockName'] && 'core/image' !== $block['blockName'] ) {
			$cozy_hover_string  = esc_attr( $cozy_hover_string );
			$cozy_hover_string .= ';' . $existing_styles;
		}

		if ( 'core/image' === $block['blockName'] ) {
			preg_match( '/<figure class="([^"]+)"/', $block_content, $matches );
			$existing_class = isset( $matches[1] ) ? $matches[1] : '';

			preg_match(
				'/<figure class=".*?\b' . preg_quote( $existing_class, '/' ) . '\b.*?"(?: style="([^"]*)")?/',
				$block_content,
				$matches
			);
			$existing_styles = isset( $matches[1] ) ? ';' . $matches[1] : '';

			$updated_class = trim( $existing_class . ' cozy-hover-effect__initialized' );

			if ( filter_var( $cozy_hover_effect['boxShadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
				$updated_class .= ' cozy-hover-effect__has-default-box-shadow';
			}

			if ( filter_var( $cozy_hover_effect['boxShadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
				$updated_class .= ' cozy-hover-effect__has-hover-box-shadow';
			}

			if ( ! empty( $existing_styles ) ) {
				$cozy_hover_string .= $existing_styles;
			}

			$block_content = preg_replace(
				'/<figure class=".*?\b' . preg_quote( $existing_class, '/' ) . '\b.*?"/',
				'<figure class="' . esc_attr( $updated_class ) . '" style="' . esc_attr( trim( $cozy_hover_string, '; ' ) ) . '"',
				$block_content,
				1
			);

		} elseif ( 'core/button' === $block['blockName'] ) {
			$processor = new WP_HTML_Tag_Processor( $block_content );
			if ( $processor->next_tag( 'div' ) ) {
				$current_styles = $processor->get_attribute( 'style' );
				$current_styles = is_string( $current_styles ) ? rtrim( trim( $current_styles ), ';' ) : '';

				$cozy_hover_string .= ';' . $current_styles;

				$current_class = $processor->get_attribute( 'class' );
				$updated_class = $current_class . ' cozy-hover-effect__initialized';

				if ( filter_var( $cozy_hover_effect['boxShadow']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
					$updated_class .= ' cozy-hover-effect__has-default-box-shadow';
				}

				if ( filter_var( $cozy_hover_effect['boxShadowHover']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
					$updated_class .= ' cozy-hover-effect__has-hover-box-shadow';
				}

				$processor->set_attribute( 'style', $cozy_hover_string );
				$processor->set_attribute( 'class', $updated_class );

				$block_content = $processor->get_updated_html();

			}
		} else {
			$block_content = preg_replace(
				'/<div class=".*?\b' . preg_quote( $existing_class, '/' ) . '\b.*?"/',
				'<div class="' . esc_attr( $updated_class ) . '" style="' . esc_attr( trim( $cozy_hover_string, '; ' ) ) . '"',
				$block_content,
				1
			);
		}
	}

	return $block_content;
}

function append_cozy_custom_font_data_attributes( &$block_content, &$block ) {
	$enabled_blocks = array(
		'core/buttons',
		'core/button',
		'core/group',
		'core/columns',
		'core/column',
		'core/heading',
		'core/site-title',
		'core/paragraph',
		'core/post-title',
	);

	if ( ! isset( $block['attrs']['cozyCustomFont'] ) && ! in_array( $block['blockName'], $enabled_blocks, true ) ) {
		return $block_content;
	}

	if ( isset( $block['attrs']['cozyCustomFont'] ) && in_array( $block['blockName'], $enabled_blocks, true ) ) {

		$custom_font = ! empty( $block['attrs']['cozyCustomFont'] ) && preg_match( "/^[A-Za-z0-9 \-_']+$/", $block['attrs']['cozyCustomFont'] );

		if ( $custom_font ) {
			$custom_font = sanitize_text_field( $block['attrs']['cozyCustomFont'] );
			preg_match( '/<div(?:\s+class="([^"]+)")?/', $block_content, $matches );
			$existing_class = isset( $matches[1] ) ? $matches[1] : '';

			preg_match( '/<div\s[^>]*\bstyle="(.*?)"/', $block_content, $matches );
			$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

			// Append your styles to the existing styles
			$new_styles      = ';font-family:\'' . $custom_font . '\' !important';
			$appended_styles = $existing_styles ? $existing_styles . ';' . esc_attr( $new_styles ) : esc_attr( $new_styles );

			if ( 'core/heading' === $block['blockName'] ) {
				$level = isset( $block['attrs']['level'] ) ? $block['attrs']['level'] : '2';

				preg_match( '/<h' . $level . ' class="([^"]+)"/', $block_content, $matches );
				$existing_class = isset( $matches[1] ) ? $matches[1] : '';

				preg_match( '/<h' . $level . '\s[^>]*\bstyle="(.*?)"/', $block_content, $matches );
				$existing_styles = isset( $matches[1] ) ? $matches[1] : '';
				$appended_styles = $existing_styles ? $existing_styles . '; ' . esc_attr( $new_styles ) : esc_attr( $new_styles );

				$block_content = preg_replace( '/<h' . $level . ' class="' . preg_quote( $existing_class ) . '.*?"/', '<h' . $level . ' class="' . esc_attr( $existing_class ) . '" style="' . trim( $appended_styles, '; ' ) . '"', $block_content );

			} elseif ( 'core/button' === $block['blockName'] ) {
				$processor = new WP_HTML_Tag_Processor( $block_content );
				if ( $processor->next_tag( 'div' ) ) {
					$current_styles  = $processor->get_attribute( 'styles' );
					$current_styles .= $new_styles;
					$processor->set_attribute( 'style', trim( $current_styles, ';' ) );
					$block_content = $processor->get_updated_html();
				}
			} elseif ( 'core/site-title' === $block['blockName'] ) {
				$level = isset( $block['attrs']['level'] ) ? $block['attrs']['level'] : '1';

				if ( $level > '0' ) {
					preg_match(
						'/<h' . $level . '\b[^>]*\bclass="([^"]+)"/i',
						$block_content,
						$matches
					);
					$existing_class = isset( $matches[1] ) ? $matches[1] : '';

					preg_match(
						'/<h' . $level . '\b[^>]*\bstyle="([^"]+)"/i',
						$block_content,
						$matches
					);
					$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

					$appended_styles = $existing_styles ? $existing_styles . esc_attr( $new_styles ) : esc_attr( $new_styles );
					$block_content   = preg_replace( '/<h' . $level . '\b[^>]*\bclass="' . $existing_class . '"/i', '<h' . $level . ' style="' . trim( $appended_styles, '; ' ) . '" class="' . $existing_class . '"', $block_content );
				} elseif ( 0 == $level ) {
					preg_match(
						'/<p\b[^>]*\bclass="([^"]+)"/i',
						$block_content,
						$matches
					);
					$existing_class = isset( $matches[1] ) ? $matches[1] : '';

					preg_match(
						'/<p\b[^>]*\bstyle="([^"]+)"/i',
						$block_content,
						$matches
					);
					$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

					$appended_styles = $existing_styles ? $existing_styles . esc_attr( $new_styles ) : esc_attr( $new_styles );
					$block_content   = preg_replace( '/<p\b[^>]*\bclass="' . $existing_class . '"/i', '<p style="' . trim( $appended_styles, '; ' ) . '" class="' . $existing_class . '"', $block_content );
				} else {
					return $block_content;
				}
			} elseif ( 'core/post-title' === $block['blockName'] ) {
				preg_match( '/<(h\d)\b[^>]*\bclass="([^"]+)"/i', $block_content, $matches );

				$tag_name       = isset( $matches[1] ) ? $matches[1] : 'h2';
				$existing_class = isset( $matches[2] ) ? $matches[2] : '';
				preg_match( '/<h\d\b[^>]*\bstyle="([^"]+)"/i', $block_content, $matches );
				$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

				$appended_styles = $existing_styles ? $existing_styles . ';' . $new_styles : $new_styles;

				$block_content = preg_replace(
					'/<h\d\b[^>]*\bclass="' . preg_quote( $existing_class, '/' ) . '"/i',
					'<' . $tag_name . ' style="' . trim( $appended_styles, '; ' ) . '" class="' . esc_attr( $existing_class ) . '"',
					$block_content,
					1
				);
			} elseif ( 'core/paragraph' === $block['blockName'] ) {
				preg_match( '/<p(?:\s+class="([^"]+)")?/', $block_content, $matches );
				$existing_class = isset( $matches[1] ) ? $matches[1] : '';

				preg_match( '/<p\s[^>]*\bstyle="(.*?)"/', $block_content, $matches );
				$existing_styles = isset( $matches[1] ) ? $matches[1] : '';

				$appended_styles = $existing_styles ? $existing_styles . '; ' . esc_attr( $new_styles ) : esc_attr( $new_styles );

				if ( $existing_class ) {
					$block_content = preg_replace( '/<p class="' . preg_quote( $existing_class ) . '.*?"/', '<p class="' . esc_attr( $existing_class ) . '" style="' . trim( $appended_styles, '; ' ) . '"', $block_content );

				} else {
					$block_content = preg_replace( '/<p/', '<p style="' . trim( $appended_styles, '; ' ) . '"', $block_content, 1 );
				}
			} else {
				// Replace the existing style attribute with the appended styles.
				$block_content = preg_replace( '/<div class="' . preg_quote( $existing_class ) . '.*?"/', '<div class="' . esc_attr( $existing_class ) . '" style="' . trim( $appended_styles, '; ' ) . '"', $block_content );
			}

			$block_content = cozy_addons_google_fonts_link( 'https://fonts.googleapis.com/css2?family=' . rawurlencode( trim( $custom_font ) ) . ':wght@100;200;300;400;500;600;700;800;900' ) . $block_content;

		}
	}

	return $block_content;
}

/**
 * Adds data attributes for the animation in the block.
 *
 * @param string $block_content The content serialized block content.
 * @param array  $block The parsed block.
 */
function apply_cozy_block_animation_responsive_hover_filter( $block_content, $block ) {
	$enabled_blocks = array(
		'core/buttons',
		'core/button',
		'core/cover',
		'core/group',
		'core/heading',
		'core/post-title',
		'core/site-title',
		'core/columns',
		'core/column',
		'core/image',
		'core/paragraph',
		'cozy-block/slider',
		'cozy-block/post-slider',
		'cozy-block/product-slider',
		'cozy-block/grid',
	);

	if ( ! isset( $block['attrs']['cozyAnimation'] ) && ! in_array( $block['blockName'], $enabled_blocks, true ) ) {
		return $block_content;
	}

	if ( isset( $block['attrs']['cozyAnimation'] ) && in_array( $block['blockName'], $enabled_blocks, true ) ) {
		$animation_status = get_option( 'ca--utility--animation' );
		if ( 'none' === $block['attrs']['cozyAnimation'] || '0' === $animation_status ) {
			return $block_content;
		}

		// Extract the existing class attribute
		preg_match( '/<div class="([^"]+)"/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';
		$cozy_animation = ! empty( $block['attrs']['cozyAnimation'] );

		if ( $cozy_animation ) {
			$cozy_animation = $block['attrs']['cozyAnimation'];

			// Append the custom class and inline styles to the class attribute
			$updated_class = trim( $existing_class . ' cozy-animation__initialized' );

			// This block animates, so the page needs AOS (enqueued once, only on pages that use it).
			if ( 'none' !== ( $cozy_animation['type'] ?? 'none' ) && class_exists( '\CozyAddons\Assets' ) ) {
				\CozyAddons\Assets::enqueue_animation_assets();
			}

			$aos_string = '';
			if ( 'none' !== $cozy_animation['type'] ) {
				$aos_string = ' data-aos="' . esc_attr( $cozy_animation['type'] ) . '" data-aos-easing="' . esc_attr( $cozy_animation['easingFunction'] ) . '" data-aos-anchor-placement="' . esc_attr( $cozy_animation['anchorPlacement'] ?? '' ) . '" data-aos-duration="' . esc_attr( $cozy_animation['duration'] ?? '600' ) . '"';
			}

			if ( 'core/heading' === $block['blockName'] ) {

				$level = $block['attrs']['level'] ?? '2';

				preg_match( '/<h' . $level . ' class="([^"]+)"/', $block_content, $matches );
				$existing_class = isset( $matches[1] ) ? $matches[1] : '';

				$updated_class = trim( $existing_class . ' cozy-animation__initialized' );

				$block_content = preg_replace( '/<h' . $level . ' class="' . preg_quote( $existing_class ) . '.*?"/', '<h' . $level . ' class="' . esc_attr( $updated_class ) . '"' . $aos_string, $block_content );
			} elseif ( 'core/paragraph' === $block['blockName'] ) {
				preg_match( '/<p(?:\s+class="([^"]+)")?/', $block_content, $matches );
				$existing_class = isset( $matches[1] ) ? $matches[1] : '';

				$updated_class = trim( $existing_class . ' cozy-animation__initialized' );

				if ( $existing_class ) {
					$block_content = preg_replace( '/<p(\s+class="' . preg_quote( $existing_class ) . '.*?)?"/', '<p class="' . esc_attr( $updated_class ) . '"' . $aos_string, $block_content );
				} else {
					$block_content = preg_replace( '/<p/', '<p class="' . esc_attr( $updated_class ) . '"' . $aos_string, $block_content, 1 );
				}
			} elseif ( 'core/image' === $block['blockName'] ) {
				preg_match( '/<figure class="([^"]+)"/', $block_content, $matches );
				$existing_class = isset( $matches[1] ) ? $matches[1] : '';

				$updated_class = trim( $existing_class . ' cozy-animation__initialized' );

				$block_content = preg_replace( '/<figure class="' . preg_quote( $existing_class ) . '.*?"/', '<figure class="' . esc_attr( $updated_class ) . '"' . $aos_string, $block_content );

			} elseif ( 'core/button' === $block['blockName'] ) {
				$processor = new WP_HTML_Tag_Processor( $block_content );

				if ( $processor->next_tag( 'div' ) ) {
					$current_class  = $processor->get_attribute( 'class' );
					$current_class .= ' cozy-animation__initialized';
					$processor->set_attribute( 'class', $current_class );
					$processor->set_attribute( 'data-aos', esc_attr( $cozy_animation['type'] ?? '' ) );
					$processor->set_attribute( 'data-aos-easing', esc_attr( $cozy_animation['easingFunction'] ?? '' ) );
					$processor->set_attribute( 'data-aos-anchor-placement', esc_attr( $cozy_animation['anchorPlacement'] ?? '' ) );
					$processor->set_attribute( 'data-aos-duration', esc_attr( $cozy_animation['duration'] ?? '600' ) );
					$block_content = $processor->get_updated_html();
				}
			} else {
				$found         = false;
				$block_content = preg_replace_callback(
					'/<div class="' . preg_quote( $existing_class, '/' ) . '.*?"/',
					function ( $matches ) use ( $updated_class, $aos_string, &$found ) {
						if ( ! $found ) {
							$found = true;
							return '<div class="' . esc_attr( $updated_class ) . '"' . $aos_string;
						}
						return $matches[0]; // Return the original match for subsequent occurrences.
					},
					$block_content
				);
			}
		}
	}

	$styles_status = get_option( 'ca--utility--styles' );

	if ( '1' === $styles_status || '' == $styles_status ) {
		append_cozy_responsive_data_attributes( $block_content, $block );

		append_cozy_hover_effect_data_attributes( $block_content, $block );

		append_cozy_custom_font_data_attributes( $block_content, $block );
	}

	return $block_content;
}
add_filter( 'render_block', 'apply_cozy_block_animation_responsive_hover_filter', 10, 2 );

/**
 * Sets the style variables for the button hover styles.
 *
 * @param string $block_content The content serialized block content.
 * @param array  $block The parsed block.
 */
function cozy_addons_add_cozy_hover_color_styles( $block_content, $block ) {
	// Check if it's a core/button block
	if ( 'core/button' === $block['blockName'] ) {
		if ( ! isset( $block['attrs']['cozyHoverStyles'] ) && ! isset( $block['attrs']['cozyHoverColor'] ) && ! isset( $block['attrs']['icon'] ) ) {
			return $block_content;
		}
		// print_r( $block['attrs'] );

		// Extract the existing class attribute
		// preg_match( '/<div class="([^"]+)"/', $block_content, $matches );
		preg_match( '/<div\s[^>]*\bclass="(.*?)"/', $block_content, $matches );
		$existing_class = isset( $matches[1] ) ? $matches[1] : '';

		// Extract the custom styles from block attributes
		$custom_styles = array();

		if ( isset( $block['attrs']['cozyHoverStyles'] ) ) {
			$cozy_hover_styles = $block['attrs']['cozyHoverStyles'];

			$custom_styles = array(
				'--cozyButtonBgColorHover' => isset( $cozy_hover_styles['bgColor'] ) ? strtolower( $cozy_hover_styles['bgColor'] ) : '',
				'--cozyButtonColorHover'   => isset( $cozy_hover_styles['color'] ) ? strtolower( $cozy_hover_styles['color'] ) : '',
				'--cozyButtonBorderHover'  => isset( $cozy_hover_styles['borderColor'] ) ? strtolower( $cozy_hover_styles['borderColor'] ) : '',
			);
			if ( isset( $cozy_hover_styles['enableGradient'] ) && filter_var( $cozy_hover_styles['enableGradient'], FILTER_VALIDATE_BOOLEAN ) ) {
				$custom_styles['--cozyButtonGradientBgColorHover'] = isset( $cozy_hover_styles['gradientBgColor'] ) ? strtolower( $cozy_hover_styles['gradientBgColor'] ) : '';
				unset( $custom_styles['--cozyButtonBgColorHover'] );
			}
		}

		// Build the inline style string
		$inline_styles = '';
		if ( ! empty( $custom_styles ) ) {
			foreach ( $custom_styles as $style => $value ) {
				if ( ! empty( $value ) ) {
					$inline_styles .= ";$style:$value";
				}
			}
		}

		$updated_class = $existing_class;

		if ( array_filter( $custom_styles ) ) {
			// at least one value is set.
			// Append the custom class and inline styles to the class attribute.
			$updated_class .= ' cozy-button-hover-styles';
		}

		preg_match( '/<div\s[^>]*\bstyle="(.*?)"/', $block_content, $matches );
		$existing_styles = isset( $matches[1] ) ? $matches[1] : '';
		$appended_styles = $existing_styles . '; ' . esc_attr( trim( $inline_styles, '; ' ) );

		// Icon Styles
		if ( isset( $block['attrs']['icon']['enabled'] ) && filter_var( $block['attrs']['icon']['enabled'], FILTER_VALIDATE_BOOLEAN ) ) {
			$icon_attr = $block['attrs']['icon'];

			$updated_class .= ' cozy-button__has-icon icon-position__' . sanitize_text_field( $icon_attr['position'] );

			if ( isset( $icon_attr['animation'] ) && ! empty( $icon_attr['animation'] ) ) {
				$updated_class .= ' icon-animation__' . sanitize_text_field( $icon_attr['animation'] );
			}

			$size     = isset( $icon_attr['size'] ) ? sanitize_text_field( $icon_attr['size'] ) : '';
			$view_box = isset( $icon_attr['viewBox']['vx'], $icon_attr['viewBox']['vy'], $icon_attr['viewBox']['vw'], $icon_attr['viewBox']['vh'] ) ? intval( $icon_attr['viewBox']['vx'] ) . ' ' . intval( $icon_attr['viewBox']['vy'] ) . ' ' . intval( $icon_attr['viewBox']['vw'] ) . ' ' . intval( $icon_attr['viewBox']['vh'] ) : '';
			$path     = isset( $icon_attr['path'] ) ? $icon_attr['path'] : ''; // example path.

			$svg      = '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="' . esc_attr( $view_box ) . '"><path fill="currentColor" d="' . esc_attr( $path ) . '"/></svg>';
			$data_uri = "url('data:image/svg+xml;utf8," . rawurlencode( $svg ) . "')";

			$custom_styles = array(
				'--cozy--icon--box-width'      => isset( $icon_attr['boxWidth'] ) ? $icon_attr['boxWidth'] : '',
				'--cozy--icon--box-height'     => isset( $icon_attr['boxHeight'] ) ? $icon_attr['boxHeight'] : '',
				'--cozy--icon--size'           => isset( $icon_attr['size'] ) ? $icon_attr['size'] : '',
				'--cozy--icon--rotate'         => isset( $icon_attr['rotate'] ) ? $icon_attr['rotate'] . 'deg' : '',
				'--cozy--icon--margin--top'    => isset( $icon_attr['margin']['top'] ) ? $icon_attr['margin']['top'] : '',
				'--cozy--icon--margin--bottom' => isset( $icon_attr['margin']['bottom'] ) ? $icon_attr['margin']['bottom'] : '',
				'--cozy--icon--gap'            => isset( $icon_attr['gap'] ) ? $icon_attr['gap'] : '',
				'--cozy--icon--color'          => isset( $icon_attr['color']['text'] ) ? $icon_attr['color']['text'] : 'currentColor',
				'--cozy--icon--color-hover'    => isset( $icon_attr['color']['textHover'] ) ? $icon_attr['color']['textHover'] : 'currentColor',
				'--cozy--icon--svg'            => $data_uri,
			);

			// Build the inline style string.
			foreach ( $custom_styles as $style => $value ) {
				$inline_styles .= ";$style:$value";
			}

			$appended_styles = $existing_styles . ';' . esc_attr( trim( $inline_styles, '; ' ) );
		}

		// Apply the class and merged styles to the wrapper div, whatever the attribute order.
		$processor = new WP_HTML_Tag_Processor( $block_content );

		if ( $processor->next_tag( 'div' ) ) {
			$processor->set_attribute( 'class', trim( $updated_class, ' ' ) );

			// Re-read the style from the markup so values WordPress set (e.g. --wp--block-button--width) are kept.
			$current_styles = $processor->get_attribute( 'style' );
			$current_styles = is_string( $current_styles ) ? rtrim( trim( $current_styles ), ';' ) : '';

			$merged_styles = trim( cozy_addons_clean_empty_css( $current_styles . ';' . trim( $inline_styles, '; ' ) ), '; ' );

			if ( '' !== $merged_styles ) {
				// set_attribute() escapes the value itself, so no esc_attr() here.
				$processor->set_attribute( 'style', $merged_styles );
				$processor->set_attribute( 'class', $updated_class );
			}

			$block_content = $processor->get_updated_html();
		}
	}

	if ( 'core/navigation' === $block['blockName'] ) {
		// Extract the custom styles from block attributes.
		$custom_styles = array(
			'--cozyMenuPadding'      => 0,
			'--cozyHoverMenuText'    => '',
			'--cozyHoverMenuBg'      => '',
			'--cozyHoverSubmenuText' => '',
			'--cozyHoverSubmenuBg'   => '',
		);

		if ( isset( $block['attrs']['cozyMenuPadding'] ) || isset( $block['attrs']['cozyHoverColor'] ) ) {
			$padding          = $block['attrs']['cozyMenuPadding'] ?? array();
			$cozy_hover_color = $block['attrs']['cozyHoverColor'] ?? array();

			$custom_styles = array(
				'--cozyMenuPadding'      => ( $padding['top'] ?? 0 ) . 'px ' . ( $padding['right'] ?? 0 ) . 'px ' . ( $padding['bottom'] ?? 0 ) . 'px ' . ( $padding['left'] ?? 0 ) . 'px',
				'--cozyHoverMenuText'    => strtolower( $cozy_hover_color['menuText'] ?? '' ),
				'--cozyHoverMenuBg'      => strtolower( $cozy_hover_color['menuBg'] ?? '' ),
				'--cozyHoverSubmenuText' => strtolower( $cozy_hover_color['submenuText'] ?? '' ),
				'--cozyHoverSubmenuBg'   => strtolower( $cozy_hover_color['submenuBg'] ?? '' ),
			);
		}

		// Build the inline style string.
		$inline_styles = '';
		foreach ( $custom_styles as $style => $value ) {
			$inline_styles .= "$style: $value; ";
		}

		preg_match( '/<ul[^>]*?\s+class="([^"]+)"/', $block_content, $class_matches );
		$existing_class_attribute = $class_matches[1] ?? '';

		$updated_class = trim( $existing_class_attribute ) . ' cozy-nav-hover-color';

		preg_match( '/<ul[^>]*?\s+style="([^"]*)"/', $block_content, $style_matches );
		$existing_style_attribute = $style_matches[1] ?? '';

		$block_content = preg_replace(
			'/<ul[^>]*?\s+class="([^"]+)"/',
			'<ul class="' . esc_attr( $updated_class ) . '" style="' . $existing_style_attribute . ';' . esc_attr( trim( cozy_addons_clean_empty_css( $inline_styles ), '; ' ) ) . '"',
			$block_content,
			1
		);

	}

	return $block_content;
}
add_filter( 'render_block', 'cozy_addons_add_cozy_hover_color_styles', 99, 2 );

function cozy_render_TRBL( $type, $attributes ) {
	$sides = array( 'top', 'right', 'bottom', 'left' );

	if ( ! function_exists( 'cozy_addons_generate_property' ) ) {
		/**
		 * Helper function to generate CSS properties conditionally.
		 *
		 * @param string $prop       The CSS property to generate (e.g., 'padding', 'border').
		 * @param string $side       The side of the element to apply the property (e.g., 'top', 'right', 'bottom', 'left').
		 * @param array  $attributes An associative array of style attributes for the element.
		 *                           Contains the values for the corresponding CSS property for each side.
		 *
		 * @return string            The generated CSS rule for the specified property and side, or an empty string if the attribute is not set.
		 */
		function cozy_addons_generate_property( $prop, $side, $attributes ) {
			if ( ! isset( $attributes[ $side ] ) ) {
				return '';
			}

			$attr_side = esc_attr( $attributes[ $side ] );
			return ! empty( $attributes[ $side ] ) ? "{$prop}-{$side}: {$attr_side};" : '';
		}
	}

	switch ( $type ) {
		case 'border':
			// Check if any global border property exists.
			if ( isset( $attributes['width'] ) || isset( $attributes['style'] ) || isset( $attributes['color'] ) ) {
				$width = isset( $attributes['width'] ) ? esc_attr( $attributes['width'] ) : '';
				$style = isset( $attributes['style'] ) ? esc_attr( $attributes['style'] ) : '';
				$color = isset( $attributes['color'] ) ? esc_attr( $attributes['color'] ) : '';
				return "border-width:{$width};border-style: {$style};border-color: {$color};";
			}

			// Handle individual borders for each side.
			$css = '';
			foreach ( $sides as $side ) {
				$border_value =
				( ! empty( $attributes[ $side ]['width'] ) ? "{$attributes[$side]['width']} " : '' ) .
				( ! empty( $attributes[ $side ]['style'] ) ? "{$attributes[$side]['style']} " : '' ) .
				( ! empty( $attributes[ $side ]['color'] ) ? "{$attributes[$side]['color']}" : '' );

				if ( ! empty( $border_value ) ) {
					$css .= "border-{$side}: {$border_value};\n";
				}
			}
			return $css;

		case 'outline':
			// Check if any global border property exists.

			if ( isset( $attributes['width'] ) || isset( $attributes['style'] ) || isset( $attributes['color'] ) ) {
				$width = isset( $attributes['width'] ) ? esc_attr( $attributes['width'] ) : '';
				$style = isset( $attributes['style'] ) ? esc_attr( $attributes['style'] ) : '';
				$color = isset( $attributes['color'] ) ? esc_attr( $attributes['color'] ) : '';
				return "outline:{$width} {$style} {$color};";
			}

			break;

		case 'border-radius':
		case 'radius':
			// Handle individual border radius for each side.
			$top    = isset( $attributes['top'] ) ? esc_attr( $attributes['top'] ) : '';
			$right  = isset( $attributes['right'] ) ? esc_attr( $attributes['right'] ) : '';
			$bottom = isset( $attributes['bottom'] ) ? esc_attr( $attributes['bottom'] ) : '';
			$left   = isset( $attributes['left'] ) ? esc_attr( $attributes['left'] ) : '';

			return ( ! empty( $attributes['top'] ) ? "border-top-left-radius: {$top};" : '' ) .
			( ! empty( $attributes['right'] ) ? "border-top-right-radius: {$right};" : '' ) .
			( ! empty( $attributes['bottom'] ) ? "border-bottom-right-radius: {$bottom};" : '' ) .
			( ! empty( $attributes['left'] ) ? "border-bottom-left-radius: {$left};" : '' );

		case 'padding':
			// Handle padding for each side
			$css = '';
			foreach ( $sides as $side ) {
				$css .= cozy_addons_generate_property( 'padding', $side, $attributes ) . "\n";
			}
			return $css;

		case 'margin':
			// Handle padding for each side
			$css = '';
			foreach ( $sides as $side ) {
				$css .= cozy_addons_generate_property( 'margin', $side, $attributes ) . "\n";
			}
			return $css;

		default:
			return '';
	}
}

/**
 * Remove empty CSS properties from a string of CSS.
 *
 * This function scans the provided CSS string and removes any property
 * declarations that have empty values, including:
 *   - Completely empty values (e.g., `color: ;`)
 *   - Empty strings with single or double quotes (e.g., `font-family: '';`, `border: "";`)
 *
 * This is useful before adding inline styles via wp_add_inline_style
 * to ensure no invalid or empty CSS properties are output.
 *
 * @param string $styles The CSS string to clean.
 * @return string The cleaned CSS string with empty properties removed.
 */
function cozy_addons_clean_empty_css( $styles ) {
	return preg_replace( '/[a-zA-Z-]+\s*:\s*(["\']{0,1})\s*\1\s*;\s*/', '', $styles );
}

/**
 * Sanitize a CSS dimension value (e.g. margin, letter-spacing).
 *
 * Validates that the given value is a numeric string optionally
 * followed by a supported CSS unit (px, em, rem, %). Supports
 * negative and decimal values (e.g. -0.5em, 1.5rem). Returns an
 * empty string if the value is empty or does not match the
 * expected format, so invalid input is never output into inline
 * CSS.
 *
 * @since 1.0.0
 *
 * @param string $value Raw dimension value from block attributes,
 *                       e.g. '10px', '-0.5em', '100%'.
 *
 * @return string Sanitized dimension value, or an empty string
 *                if the input is empty or invalid.
 */
function cozy_addons_sanitize_dimension( $value ) {
	if ( empty( $value ) ) {
		return '';
	}
	// matches: 10px, 1.5em, 100%, -0.5rem, 2, etc.
	if ( preg_match( '/^-?\d+(\.\d+)?(px|em|rem|%|vw|vh)?$/', trim( $value ) ) ) {
		return esc_attr( trim( $value ) );
	}

	return ''; // invalid — drop it rather than output garbage.
}

/**
 * Sanitize an array of CSS class names into a single space-separated string.
 *
 * Each class in the array is passed through WordPress's sanitize_html_class()
 * before being joined together. Non-array or empty input returns an empty string.
 *
 * @param array $classes Array of class names to sanitize.
 * @return string Space-separated string of sanitized class names, or '' if invalid input.
 */
function cozy_addons_sanitize_html_class( $classes ) {
	if ( ! is_array( $classes ) || empty( $classes ) ) {
		return '';
	}

	return trim( implode( ' ', array_map( 'sanitize_html_class', array_values( $classes ) ) ) );
}

function cozy_addons_is_valid_cf7_shortcode_format( $value ) {
	// Matches: [contact-form-7 id="3f58abb" title="Contact form 1"].
	$pattern = '/^\[[a-zA-Z0-9_-]+(\s+[a-zA-Z0-9_-]+="[^"]*")*\s*\]$/';
	return preg_match( $pattern, trim( $value ) ) === 1;
}

/**
 * Extract FAQ schema data from rendered accordion block content.
 *
 * @param string $content Rendered inner blocks HTML (accordion items).
 * @return array Array of ['question' => string, 'answer' => string]
 */
function cozy_addons_extract_faq_items_from_content( $content ) {
	if ( empty( $content ) ) {
		return array();
	}

	$dom = new DOMDocument();

	// Suppress warnings from malformed/partial HTML fragments.
	libxml_use_internal_errors( true );

	// Wrap in a container + force UTF-8, since DOMDocument mangles encoding otherwise.
	$wrapped = '<?xml encoding="UTF-8"><div>' . $content . '</div>';
	$dom->loadHTML( $wrapped, LIBXML_NOERROR | LIBXML_NOWARNING );

	libxml_clear_errors();

	$xpath = new DOMXPath( $dom );
	$items = array();

	// Find each accordion item.
	$accordion_items = $xpath->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' cozy-block-accordion-item ')]" );

	foreach ( $accordion_items as $item_node ) {
		// Title: find .cozy-accordion-title within this item, get text content only
		// (this naturally skips the icon wrapper divs since we're pulling textContent).
		$title_node = $xpath->query( ".//*[contains(concat(' ', normalize-space(@class), ' '), ' cozy-accordion-title ')]", $item_node )->item( 0 );

		// Answer: find .cozy-accordion-content within this item.
		$content_node = $xpath->query( ".//*[contains(concat(' ', normalize-space(@class), ' '), ' cozy-accordion-content ')]", $item_node )->item( 0 );

		if ( ! $title_node || ! $content_node ) {
			continue;
		}

		$question = trim( preg_replace( '/\s+/', ' ', $title_node->textContent ) );

		// For the answer, strip tags but keep the text — schema.org Answer.text
		// accepts limited HTML, but plain text is safest for FAQ rich results.
		$answer_html = '';
		foreach ( $content_node->childNodes as $child ) {
			$answer_html .= $dom->saveHTML( $child );
		}
		$answer = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $answer_html ) ) );

		if ( $question && $answer ) {
			$items[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}
	}

	return $items;
}

if ( ! function_exists( 'cozy_addons_is_rendering_popup_builder' ) ) {
	/**
	 * Tracks whether blocks are currently being rendered from a Popup Builder post.
	 *
	 * The Popup Modal block opens on page load when it comes from the Popup Builder
	 * and on button click everywhere else. Popup Builder content is rendered while
	 * another page is being viewed, so the block cannot work this out from the
	 * current post and reads this flag instead.
	 *
	 * @param bool|null $state Pass a boolean to set the flag, omit to read it.
	 * @return bool Whether Popup Builder content is being rendered.
	 */
	function cozy_addons_is_rendering_popup_builder( $state = null ) {
		static $rendering = false;

		if ( null !== $state ) {
			$rendering = (bool) $state;
		}

		return $rendering;
	}
}

if ( ! function_exists( 'cozy_addons_rendering_popup_id' ) ) {
	/**
	 * Tracks which Popup Builder post is currently being rendered.
	 *
	 * The Popup Modal block uses it to tell the frontend script which popup to
	 * report analytics events for. See core/cpt/ca-popup-analytics.php.
	 *
	 * @param int|null $popup_id Pass a post ID to set it (0 to clear), omit to read it.
	 * @return int Post ID of the popup being rendered, or 0.
	 */
	function cozy_addons_rendering_popup_id( $popup_id = null ) {
		static $current_id = 0;

		if ( null !== $popup_id ) {
			$current_id = absint( $popup_id );
		}

		return $current_id;
	}
}

if ( ! function_exists( 'cozy_addons_render_popup_content' ) ) {
	/**
	 * Renders the content of a Popup Builder post.
	 *
	 * Popups are printed outside the loop, so their content never passes through
	 * the `the_content` filters. Rendering the blocks alone leaves shortcodes as
	 * literal text and embed URLs unconverted, because core handles both in that
	 * filter. This runs the same core steps, in the same order:
	 * embeds, then blocks, then shortcodes.
	 *
	 * `the_content` itself is not applied on purpose: other plugins hook it to
	 * append their own output (share buttons, related posts), which would then
	 * land inside every popup, and it would run against the page being viewed
	 * rather than the popup.
	 *
	 * @param int|\WP_Post $popup Popup post or its ID.
	 * @return string Rendered HTML, or an empty string if the post does not exist.
	 */
	function cozy_addons_render_popup_content( $popup ) {
		global $wp_embed;

		$popup = get_post( $popup );

		if ( ! $popup || '' === trim( (string) $popup->post_content ) ) {
			return '';
		}

		$content = $popup->post_content;

		// Embeds: [embed] shortcodes and URLs on their own line, such as the
		// one an Embed block saves. Results are cached on the popup itself, not
		// on whichever page happens to be showing it.
		if ( $wp_embed instanceof \WP_Embed ) {
			$previous_embed_post = $wp_embed->post_ID;
			$wp_embed->post_ID   = $popup->ID;

			$content = $wp_embed->run_shortcode( $content );
			$content = $wp_embed->autoembed( $content );

			$wp_embed->post_ID = $previous_embed_post;
		}

		// Blocks. The flags tell the Popup Modal block that it is being rendered
		// from the Popup Builder (load trigger) and for which popup (analytics).
		$was_rendering = cozy_addons_is_rendering_popup_builder();
		$previous_id   = cozy_addons_rendering_popup_id();

		cozy_addons_is_rendering_popup_builder( true );
		cozy_addons_rendering_popup_id( $popup->ID );

		$content = do_blocks( $content );

		cozy_addons_rendering_popup_id( $previous_id );
		cozy_addons_is_rendering_popup_builder( $was_rendering );

		// Shortcodes, after blocks, as core does.
		$content = shortcode_unautop( $content );
		$content = do_shortcode( $content );

		return $content;
	}
}

if ( ! function_exists( 'cozy_addons_get_popup_default_content' ) ) {
	/**
	 * Builds the block markup a Popup Builder post starts with.
	 *
	 * Used as the default content of a new popup and for the sample popup created
	 * by the dummy-data seeder.
	 *
	 * Wraps the first preset layout ("Centered image", pattern modal-block-1) in a
	 * Popup Modal block. The attributes mirror what the editor applies for that
	 * layout in updateBlockAttributes( 'popup-builder-1' ), found in
	 * src/modal/popup-builder/components/LayoutControls.js. Keep the two in sync.
	 *
	 * @return string Serialized block markup, or an empty string if the pattern is missing.
	 */
	function cozy_addons_get_popup_default_content() {
		$pattern_file = COZY_ADDONS_PLUGIN_DIR . 'core/library/patterns/modal-block-1.php';

		if ( ! file_exists( $pattern_file ) ) {
			return '';
		}

		ob_start();
		include $pattern_file;
		$pattern_content = trim( (string) ob_get_clean() );

		if ( '' === $pattern_content ) {
			return '';
		}

		$no_spacing = array(
			'top'    => '0px',
			'right'  => '0px',
			'bottom' => '0px',
			'left'   => '0px',
		);

		$attributes = array(
			'blockClientId'   => wp_generate_uuid4(),
			'placement'       => 'center center',
			'addOverlay'      => true,
			'allowScroll'     => false,
			// Not part of the layout preset, which leaves the popup transparent.
			// Without a background the text is unreadable over the overlay.
			'backgroundColor' => '#ffffff',
			'styles'          => array(
				'desktop' => array(
					'padding' => $no_spacing,
					'margin'  => array(
						'top'    => '26px',
						'right'  => '26px',
						'bottom' => '26px',
						'left'   => '26px',
					),
					'width'   => '645px',
					'height'  => '',
				),
				'tablet'  => array(
					'padding' => $no_spacing,
					'margin'  => $no_spacing,
					'width'   => '',
					'height'  => '',
				),
				'mobile'  => array(
					'padding' => $no_spacing,
					'margin'  => $no_spacing,
					'width'   => '100%',
					'height'  => '',
				),
				'border'  => array(
					'width' => '',
					'style' => '',
					'color' => '',
				),
				'radius'  => '',
			),
		);

		return get_comment_delimited_block_content( 'cozy-block/modal', $attributes, $pattern_content );
	}
}
