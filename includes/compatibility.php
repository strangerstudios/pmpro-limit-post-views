<?php
/**
 * Compatibility with other Add Ons that restrict access.
 *
 * LPV's access filter runs after other plugins' access filters so that it can grant free views.
 * Add Ons that restrict access on purpose (approvals, email confirmation, purchases, drip schedules)
 * opt users or posts out of free views here, so access is decided as it would be without LPV.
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
 * Don't use view limits from levels a member is pending approval for, or was denied for, in the Approvals Add On.
 *
 * @since TBD
 *
 * @param array $user_level_ids Level IDs whose view limits apply to the user.
 * @param int   $user_id        The ID of the user.
 * @return array
 */
function pmprolpv_approvals_user_level_ids( $user_level_ids, $user_id ) {
	if ( ! class_exists( 'PMPro_Approvals' ) || empty( $user_id ) ) {
		return $user_level_ids;
	}

	$approved_level_ids = array();
	foreach ( $user_level_ids as $level_id ) {
		if ( empty( $level_id ) || ! PMPro_Approvals::requiresApproval( $level_id ) || PMPro_Approvals::isApproved( $user_id, $level_id ) ) {
			$approved_level_ids[] = $level_id;
		}
	}

	return $approved_level_ids;
}
add_filter( 'pmprolpv_user_level_ids', 'pmprolpv_approvals_user_level_ids', 10, 2 );

/**
 * Don't use view limits from levels that require email confirmation for members who haven't confirmed
 * their email address in the Email Confirmation Add On.
 *
 * @since TBD
 *
 * @param array $user_level_ids Level IDs whose view limits apply to the user.
 * @param int   $user_id        The ID of the user.
 * @return array
 */
function pmprolpv_email_confirmation_user_level_ids( $user_level_ids, $user_id ) {
	if ( ! function_exists( 'pmproec_isEmailConfirmationLevel' ) || empty( $user_id ) ) {
		return $user_level_ids;
	}

	// Same check the Email Confirmation Add On uses: an empty key or 'validated' means confirmed.
	$validation_key = get_user_meta( $user_id, 'pmpro_email_confirmation_key', true );
	if ( empty( $validation_key ) || 'validated' === $validation_key ) {
		return $user_level_ids;
	}

	$confirmed_level_ids = array();
	foreach ( $user_level_ids as $level_id ) {
		if ( empty( $level_id ) || ! pmproec_isEmailConfirmationLevel( $level_id ) ) {
			$confirmed_level_ids[] = $level_id;
		}
	}

	return $confirmed_level_ids;
}
add_filter( 'pmprolpv_user_level_ids', 'pmprolpv_email_confirmation_user_level_ids', 10, 2 );

/**
 * Don't allow free views of posts sold individually with the Addon Packages Add On.
 *
 * This is a rule for the post, not the user: posts with a price never get free views. Members who bought
 * the post already have access, so LPV doesn't need to grant it.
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
 * Don't allow free views of posts in a series that the user can't view yet in the Series Add On,
 * e.g. they can't access the series or the post's delay hasn't passed.
 *
 * @since TBD
 *
 * @param bool     $allow_free_views True if LPV should allow free views for this post.
 * @param WP_Post  $post             The post being checked.
 * @param int|null $user_id          The ID of the user. Defaults to the current user.
 * @return bool
 */
function pmprolpv_series_allow_free_views( $allow_free_views, $post, $user_id = null ) {
	if ( ! $allow_free_views || ! function_exists( 'pmpros_hasAccess' ) ) {
		return $allow_free_views;
	}

	if ( null === $user_id ) {
		$user_id = get_current_user_id();
	}

	// Same check the Series Add On's access filter uses. Returns true for posts that aren't in a series.
	if ( ! pmpros_hasAccess( $user_id, $post->ID ) ) {
		return false;
	}

	return $allow_free_views;
}
add_filter( 'pmprolpv_has_membership_access', 'pmprolpv_series_allow_free_views', 10, 3 );
