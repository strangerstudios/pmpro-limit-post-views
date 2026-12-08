<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get LPV settings for a specified level.
 *
 * @param  int   $level_id The ID of the level to get limits for.
 * @return array $limit    Limit for this level. 2 values in the array 'views' and 'period'.
 */
function pmprolpv_get_level_limit( $level_id ) {
	$default_option = array(
		'views' => '',
		'period' => 'month',
	);
	return get_option( 'pmprolpv_limit_' . $level_id, $default_option );	
}

/**
 * Get the IDs of the levels whose view limits apply to a user.
 *
 * @since TBD
 *
 * @param int|null $user_id The ID of the user. Defaults to the current user.
 * @return array Level IDs. array( 0 ) if the user has no membership levels.
 */
function pmprolpv_get_user_level_ids( $user_id = null ) {
	if ( empty( $user_id ) ) {
		$user_id = get_current_user_id();
	}

	$user_levels    = empty( $user_id ) ? array() : pmpro_getMembershipLevelsForUser( $user_id );
	$user_level_ids = empty( $user_levels ) ? array( 0 ) : array_map( 'intval', wp_list_pluck( $user_levels, 'ID' ) );

	/**
	 * Filter the IDs of the levels whose view limits apply to a user.
	 * Return an empty array to give the user no free views.
	 *
	 * @since TBD
	 *
	 * @param array $user_level_ids Level IDs. array( 0 ) if the user has no membership levels.
	 * @param int   $user_id        The ID of the user.
	 */
	return apply_filters( 'pmprolpv_user_level_ids', $user_level_ids, $user_id );
}

/**
 * Check if we want to allow free views for a given post.
 *
 * @since TBD Added the $user_id parameter.
 *
 * @param WP_POST  $post    The post to check.
 * @param int|null $user_id The ID of the user. Defaults to the current user.
 * @return bool True if we want to allow free views for this post type, false otherwise.
 */
function pmprolpv_allow_free_views_for_post( $post, $user_id = null ) {
	// If $post is not a WP_Post object, return false.
	if ( ! is_a( $post, 'WP_Post' ) ) {
		return false;
	}

	/**
	 * Filter which post types should be tracked by LPV.
	 *
	 * @since 0.4
	 *
	 * @param array $allowed_post_types Array of post types to track.
	 */
	$allowed_post_types = apply_filters( 'pmprolpv_post_types', array( 'post' ) );
	if ( empty( $post->post_type ) || ! in_array( $post->post_type, $allowed_post_types, true ) ) {
		return false;
	}

	// If no levels' view limits apply to the user (e.g. all of their levels are pending approval), don't allow free views.
	if ( empty( pmprolpv_get_user_level_ids( $user_id ) ) ) {
		return false;
	}

	if ( empty( $user_id ) ) {
		$user_id = get_current_user_id();
	}

	/**
	 * Filter whether LPV should allow free views for a given post.
	 *
	 * @since TBD Added the $user_id parameter.
	 *
	 * @param bool    $allow_free_views True if we want to allow free views for this post type, false otherwise.
	 * @param WP_POST $post             The post to check.
	 * @param int     $user_id          The ID of the user. 0 for logged-out visitors.
	 */
	return apply_filters( 'pmprolpv_has_membership_access', true, $post, (int) $user_id );
}
