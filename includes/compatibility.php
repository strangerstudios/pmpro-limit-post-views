<?php
/**
 * Compatibility with other Add Ons that restrict access to individual posts.
 *
 * LPV's access filter runs after other plugins' access filters so that it can grant free views.
 * Add Ons that restrict specific posts for reasons other than membership level (purchases, drip schedules)
 * opt those posts out of free views here, so access to them is decided exactly as it would be without LPV.
 *
 * The function_exists() checks run when a post is checked, not when this file loads,
 * because LPV loads before these Add Ons.
 *
 * @since TBD
 * @package PMPro_Limit_Post_views
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Don't allow free views of posts sold individually with the Addon Packages Add On.
 *
 * @since TBD
 *
 * @param bool    $allow_free_views True if LPV should allow free views for this post.
 * @param WP_Post $post             The post being checked.
 * @return bool
 */
function pmprolpv_addon_packages_allow_free_views( $allow_free_views, $post ) {
	if ( ! $allow_free_views || ! function_exists( 'pmproap_isPostLocked' ) ) {
		return $allow_free_views;
	}

	if ( pmproap_isPostLocked( $post->ID ) ) {
		return false;
	}

	return $allow_free_views;
}
add_filter( 'pmprolpv_has_membership_access', 'pmprolpv_addon_packages_allow_free_views', 10, 2 );

/**
 * Don't allow free views of posts that are part of a series in the Series Add On.
 *
 * @since TBD
 *
 * @param bool    $allow_free_views True if LPV should allow free views for this post.
 * @param WP_Post $post             The post being checked.
 * @return bool
 */
function pmprolpv_series_allow_free_views( $allow_free_views, $post ) {
	if ( ! $allow_free_views || ! function_exists( 'pmpros_getPostSeries' ) ) {
		return $allow_free_views;
	}

	$post_series = pmpros_getPostSeries( $post->ID );
	if ( ! empty( $post_series ) ) {
		return false;
	}

	return $allow_free_views;
}
add_filter( 'pmprolpv_has_membership_access', 'pmprolpv_series_allow_free_views', 10, 2 );
