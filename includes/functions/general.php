<?php
/**
 * Global Functions
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

if( ! function_exists( 'wp_ulike_get_setting' ) ){
	/**
	 * Get Settings Value
	 *
	 * @author       	Alimir
	 * @since           1.0
	 * @return			Void
	 */
	function wp_ulike_get_setting( $setting, $option = false, $default = false ) {
		$setting = get_option( $setting );
		if ( is_array( $setting ) ) {
			if ( $option ) {
				return isset( $setting[$option] ) ? wp_ulike_settings::parse_multi( $setting[$option] ) : $default;
			}
			foreach ( $setting as $k => $v ) {
				$setting[$k] = wp_ulike_settings::parse_multi( $v );
			}

			return $setting;
		}
		return $option ? $default : $setting;
	}
}

if ( ! function_exists( 'wp_ulike_get_option' ) ) {
	/**
	 * Get options list values
	 * WordPress automatically caches get_option() per request
	 * Additional static caching for parsed nested options to avoid repeated parsing
	 *
	 * @param string $option
	 * @param array|string $default
	 * @return array|string|null
	 */
	function wp_ulike_get_option( $option = '', $default = null ) {
		// WordPress automatically caches get_option() per request
		// Static cache for parsed nested options to avoid repeated parsing
		static $parsed_options_cache = array();

		// Custom CSS and snippets live in their own option. Read them there
		// even when an older copy is still sitting in wp_ulike_settings.
		if ( is_string( $option ) && '' !== $option && class_exists( 'wp_ulike_developer_options' ) && wp_ulike_developer_options::owns( $option ) ) {
			return wp_ulike_developer_options::get( $option, $default );
		}

		// Return all settings if no option specified
		if ( empty( $option ) ) {
			$settings = get_option( 'wp_ulike_settings' );
			return ( $settings !== false && ! empty( $settings ) ) ? $settings : [];
		}

		// Check cache first for nested options (most common case)
		if ( strpos( $option, '|' ) !== false ) {
			if ( isset( $parsed_options_cache[ $option ] ) ) {
				return $parsed_options_cache[ $option ];
			}
		}

		$settings = get_option( 'wp_ulike_settings' );

		// If settings don't exist (false) or are empty, return default
		if ( $settings === false || empty( $settings ) ) {
			return $default;
		}

		// Handle nested options with pipe separator (e.g., "posts_group|template")
		if ( strpos( $option, '|' ) && is_array( $settings ) ) {
			$option_path = explode( "|", $option );
			$value = $settings;

			foreach ( $option_path as $key ) {
				if ( isset( $value[ $key ] ) ) {
					$value = $value[ $key ];
				} else {
					$parsed_options_cache[ $option ] = $default;
					return $default;
				}
			}

			// Cache the parsed result
			$parsed_options_cache[ $option ] = $value;
			return $value;
		}

		// Simple option lookup
		$result = isset( $settings[ $option ] ) ? $settings[ $option ] : $default;

		// Cache simple options too (though less benefit)
		if ( ! isset( $parsed_options_cache[ $option ] ) ) {
			$parsed_options_cache[ $option ] = $result;
		}

		return $result;
	}
}

if( ! function_exists( 'wp_ulike_get_table_info' ) ){
	/**
	 * Get table info
	 *
	 * @param string $type
	 * @return void
	 */
	function wp_ulike_get_table_info( $type = 'post' ){
		return WP_Ulike_Pulse_Registry::table_info( $type );
	}
}

if( ! function_exists( 'wp_ulike_get_type_by_table' ) ){
	/**
	 * Get type by table name
	 *
	 * @param string $table
	 * @return void
	 */
	function wp_ulike_get_type_by_table( $table ){
		$by_suffix = WP_Ulike_Pulse_Registry::type_by_table_suffix( $table );
		if ( $by_suffix ) {
			return $by_suffix;
		}

		$item_type = WP_Ulike_Pulse_Registry::normalize_item_type( $table );
		return WP_Ulike_Pulse_Registry::legacy_source_for_type( $item_type )
			? $item_type
			: null;
	}
}

if ( ! function_exists( 'wp_ulike_get_likers_template_for_type' ) ) {
	/**
	 * Render likers markup for a canonical content type.
	 *
	 * @param string $content_type post, comment, activity, topic, or setting slug.
	 * @param int    $item_ID      Item ID.
	 * @param array  $args         Template args.
	 * @return string
	 */
	function wp_ulike_get_likers_template_for_type( $content_type, $item_ID, $args = array() ) {
		$config = WP_Ulike_Pulse_Registry::likers_list_config( $content_type );
		if ( ! $config ) {
			return '';
		}

		list( $table, $column ) = $config;
		$profile = WP_Ulike_Pulse_Registry::setting_profile( $content_type );

		return wp_ulike_get_likers_template(
			$table,
			$column,
			$item_ID,
			$profile['setting'],
			$args
		);
	}
}

if ( ! function_exists( 'wp_ulike_is_item_viewable' ) ) {
	/**
	 * Whether the current visitor may see an item, and so the voters on it.
	 *
	 * Drafts, private posts, password-protected posts, unapproved comments,
	 * and hidden activity must not resolve. An id with no post, comment, or
	 * activity is not hidden content: template demos store votes on those ids.
	 *
	 * @param int    $item_ID     Item ID.
	 * @param string $item_type   post, comment, activity, topic, or setting slug.
	 * @param bool   $honor_shown Whether a button/likers box the site already rendered
	 *                            for this id in this request should satisfy the check.
	 *                            Read-only listings (Top Lists, engaged-users avatars)
	 *                            must pass false: the registry only reflects that *some*
	 *                            id was rendered deliberately, not that *this* listing's
	 *                            id is one the site chose to expose.
	 * @return bool
	 */
	function wp_ulike_is_item_viewable( $item_ID, $item_type, $honor_shown = true ) {
		$item_ID   = absint( $item_ID );
		$item_type = WP_Ulike_Pulse_Registry::normalize_item_type( $item_type );

		if ( $honor_shown && wp_ulike_item_shown( $item_ID, $item_type ) ) {
			return (bool) apply_filters( 'wp_ulike_is_item_viewable', true, $item_ID, $item_type );
		}

		switch ( $item_type ) {
			case WP_Ulike_Pulse_Registry::ITEM_COMMENT:
				$comment = $item_ID ? get_comment( $item_ID ) : null;
				// No comment: nothing private to hide.
				$is_visible = ! $comment
					|| (
						( '1' === (string) $comment->comment_approved || current_user_can( 'edit_comment', $comment->comment_ID ) )
						&& wp_ulike_is_post_viewable( $comment->comment_post_ID )
					);
				break;

			case WP_Ulike_Pulse_Registry::ITEM_ACTIVITY:
				$is_visible = true;
				if ( $item_ID && class_exists( 'BP_Activity_Activity' ) ) {
					$activity = new BP_Activity_Activity( $item_ID );
					if ( ! empty( $activity->id ) ) {
						$is_visible = empty( $activity->is_spam ) && (
							function_exists( 'bp_activity_user_can_read' )
								? bp_activity_user_can_read( $activity, get_current_user_id() )
								: empty( $activity->hide_sitewide )
						);
					}
				}
				break;

			case WP_Ulike_Pulse_Registry::ITEM_TOPIC:
				$is_visible = wp_ulike_is_post_viewable( $item_ID );
				if ( $is_visible && function_exists( 'bbp_user_can_view_forum' ) ) {
					$forum_ID   = function_exists( 'bbp_is_reply' ) && bbp_is_reply( $item_ID )
						? bbp_get_reply_forum_id( $item_ID )
						: bbp_get_topic_forum_id( $item_ID );
					$is_visible = empty( $forum_ID ) || bbp_user_can_view_forum( array( 'forum_id' => $forum_ID ) );
				}
				break;

			default:
				$is_visible = wp_ulike_is_post_viewable( $item_ID );
		}

		return (bool) apply_filters( 'wp_ulike_is_item_viewable', $is_visible, $item_ID, $item_type );
	}
}

if ( ! function_exists( 'wp_ulike_item_exists' ) ) {
	/**
	 * Whether the post, comment, activity, or topic behind an id exists.
	 *
	 * @param int    $item_ID   Item ID.
	 * @param string $item_type Item or button type.
	 * @return bool
	 */
	function wp_ulike_item_exists( $item_ID, $item_type ) {
		$item_ID   = absint( $item_ID );
		$item_type = WP_Ulike_Pulse_Registry::normalize_item_type( $item_type );

		if ( ! $item_ID ) {
			return false;
		}

		switch ( $item_type ) {
			case WP_Ulike_Pulse_Registry::ITEM_COMMENT:
				return (bool) get_comment( $item_ID );

			case WP_Ulike_Pulse_Registry::ITEM_ACTIVITY:
				if ( ! class_exists( 'BP_Activity_Activity' ) ) {
					return false;
				}
				$activity = new BP_Activity_Activity( $item_ID );
				return ! empty( $activity->id );

			default:
				return (bool) get_post( $item_ID );
		}
	}
}

if ( ! function_exists( 'wp_ulike_item_shown' ) ) {
	/**
	 * Whether this request renders a button for an item, or a visitor sent its token.
	 *
	 * Custom ids can match unpublished content. When the site itself placed
	 * the button, its votes and likers stay open for the rest of the request.
	 *
	 * @param int    $item_ID   Item ID.
	 * @param string $item_type Item or button type.
	 * @param bool   $mark      Mark the item as shown.
	 * @return bool
	 */
	function wp_ulike_item_shown( $item_ID, $item_type, $mark = false ) {
		static $shown = array();

		$key = WP_Ulike_Pulse_Registry::normalize_item_type( $item_type ) . ':' . absint( $item_ID );
		if ( $mark ) {
			$shown[ $key ] = true;
		}

		return isset( $shown[ $key ] );
	}
}

if ( ! function_exists( 'wp_ulike_get_item_token' ) ) {
	/**
	 * Token a button carries for its item.
	 *
	 * Unlike a nonce it never expires, so cached pages keep working, and it
	 * cannot be made without the site's salt.
	 *
	 * @param string $type    Button type, as sent back in requests.
	 * @param int    $item_ID Item ID.
	 * @return string
	 */
	function wp_ulike_get_item_token( $type, $item_ID ) {
		return substr( wp_hash( 'wp_ulike_item|' . $type . '|' . absint( $item_ID ), 'nonce' ), -12, 10 );
	}
}

if ( ! function_exists( 'wp_ulike_is_item_token_valid' ) ) {
	/**
	 * Whether a request carries the token of a button the site rendered.
	 *
	 * Older and third-party templates send a nonce, accepted while it is valid.
	 *
	 * @param string $token   Token or nonce from the request.
	 * @param string $type    Button type from the request.
	 * @param int    $item_ID Item ID.
	 * @return bool
	 */
	function wp_ulike_is_item_token_valid( $token, $type, $item_ID ) {
		$token = (string) $token;
		if ( '' === $token || ! $item_ID ) {
			return false;
		}

		if ( ! hash_equals( wp_ulike_get_item_token( $type, $item_ID ), $token ) && ! wp_verify_nonce( $token, $type . $item_ID ) ) {
			return false;
		}

		return wp_ulike_item_shown( $item_ID, $type, true );
	}
}

if ( ! function_exists( 'wp_ulike_get_likers_token' ) ) {
	/**
	 * Proof that the site showed an item's likers, never expiring like the item token.
	 *
	 * @param string $type    Content type.
	 * @param int    $item_ID Item ID.
	 * @return string
	 */
	function wp_ulike_get_likers_token( $type, $item_ID ) {
		return wp_ulike_get_item_token( 'likers|' . $type, $item_ID );
	}
}

if ( ! function_exists( 'wp_ulike_can_show_likers' ) ) {
	/**
	 * Whether a request may read an item's likers.
	 *
	 * Allowed while the content type's likers box is on. When it is off, only for a
	 * button the site itself printed with likers (shortcode, block or template).
	 *
	 * @param string $type    Content type.
	 * @param int    $item_ID Item ID.
	 * @param string $token   Token from the request.
	 * @return bool
	 */
	function wp_ulike_can_show_likers( $type, $item_ID, $token ) {
		return wp_ulike_setting_repo::isLikersBoxEnabled( $type )
			|| hash_equals( wp_ulike_get_likers_token( $type, $item_ID ), (string) $token );
	}
}

if ( ! function_exists( 'wp_ulike_is_public_comment' ) ) {
	/**
	 * Whether a comment may appear on a public list.
	 *
	 * Held, spam, and trashed comments stay out for every viewer, including
	 * administrators. The parent post must be publicly viewable and must not
	 * be password-protected. The check ignores the current user's password
	 * cookie so a cached Top List cannot leak a protected comment.
	 *
	 * @param int|WP_Comment $comment Comment ID or object.
	 * @return bool
	 */
	function wp_ulike_is_public_comment( $comment ) {
		$comment = get_comment( $comment );
		if ( ! $comment ) {
			return false;
		}

		if ( '1' !== (string) $comment->comment_approved ) {
			return false;
		}

		$post = get_post( $comment->comment_post_ID );
		if ( ! $post || '' !== (string) $post->post_password ) {
			return false;
		}

		return is_post_publicly_viewable( $post );
	}
}

if ( ! function_exists( 'wp_ulike_is_post_viewable' ) ) {
	/**
	 * Whether the current visitor may read a post's content.
	 *
	 * No post is not a hidden post. Votes are sometimes stored on ids that
	 * are not posts, including the public template demos. Internal records
	 * (revisions, menu items, auto-drafts, orders) share the same id range,
	 * so a custom id that matches one stays usable. Unpublished content of
	 * any post type stays hidden.
	 *
	 * @param int $post_ID Post ID.
	 * @return bool
	 */
	function wp_ulike_is_post_viewable( $post_ID ) {
		$post = $post_ID ? get_post( $post_ID ) : null;

		if ( ! $post || 'auto-draft' === $post->post_status ) {
			return true;
		}

		if ( post_password_required( $post ) ) {
			return false;
		}

		// Status only, not post type: buttons often sit on published posts of
		// types without single pages (testimonials, team members, listings).
		$status = get_post_status( $post );

		if ( ( $status && is_post_status_viewable( $status ) ) || current_user_can( 'read_post', $post->ID ) ) {
			return true;
		}

		if ( is_post_type_viewable( $post->post_type ) ) {
			return false;
		}

		// Internal records have no edit screen; unpublished content managed in wp-admin does.
		$type = get_post_type_object( $post->post_type );

		return ! ( ( ! $type || $type->show_ui ) && in_array( $status, array( 'draft', 'pending', 'future', 'private', 'trash' ), true ) );
	}
}

if( ! function_exists( 'is_wp_ulike' ) ){
	/**
	 * Check wp ulike callback
	 *
	 * @author       	Alimir
	 * @param           Array 	$options
	 * @param           Array   $args
	 * @since           1.9
	 * @return			boolean
	 */
	function is_wp_ulike( $options, $args = array(), $force_type = false ){

		$defaults = apply_filters( 'wp_ulike_auto_diplay_filter_list' , array(
				'is_home'        => is_front_page() || is_home(),
				'is_single'      => is_singular(),
				'is_archive'     => is_archive(),
				'is_category'    => is_category(),
				'is_search'      => is_search(),
				'is_tag'         => is_tag(),
				'is_author'      => is_author(),
				'is_buddypress'  => function_exists('is_buddypress') && is_buddypress(),
				'is_bbpress'     => function_exists('is_bbpress') && is_bbpress(),
				'is_woocommerce' => function_exists('is_woocommerce') && is_woocommerce(),
			)
		);
		$parsed_args = wp_parse_args( $args, $defaults );

		// Empty hide-list = allowed in all contexts; still apply post-type allowlist below.
		if( ! empty( $options ) ){
			foreach ( $options as $key => $value ) {
				if( isset( $parsed_args[ 'is_' . $value ] ) && ! empty( $parsed_args[ 'is_' . $value ] ) ) {
					// A static front page is singular too. When Home is shown, posts
					// listed on it get buttons despite a hidden Singular. The page's
					// own content still follows Singular, as it did before.
					// Asset loading ($force_type) keeps its plain context rules.
					if ( ! $force_type && 'single' === $value && ! empty( $parsed_args['is_home'] ) && ! in_array( 'home', $options, true ) && is_front_page() && ! is_home() && (int) get_the_ID() !== (int) get_queried_object_id() ) {
						continue;
					}

					// Singular is hidden, but listed post types are exceptions (legacy "Always Show On").
					if( $value === 'single' && ! $force_type ){
						$post_types = wp_ulike_setting_repo::getPostTypesFilterList();
						if( ! empty( $post_types ) ){
							foreach ($post_types as $p_key => $p_value) {
								if( get_post_type() === $p_value ){
									return true;
								}
							}
						}
					}

					// Category/tag/author/search are also is_archive(). If "archive" is hidden
					// but a more specific context is allowed, do not block that view.
					if ( 'archive' === $value && class_exists( 'wp_ulike_setting_repo' ) ) {
						$skip_archive_hide = false;
						foreach ( wp_ulike_setting_repo::getAutoDisplayArchiveChildKeys() as $child ) {
							if ( ! empty( $parsed_args[ 'is_' . $child ] ) && ! in_array( $child, $options, true ) ) {
								$skip_archive_hide = true;
								break;
							}
						}
						if ( $skip_archive_hide ) {
							continue;
						}
					}

					return false;
				}
			}
		}

		// Singular is allowed: limit to selected post types when the list is non-empty.
		// Fresh default is Singular + post types [post] → posts only, not pages.
		if ( ! $force_type && ! empty( $parsed_args['is_single'] ) && class_exists( 'wp_ulike_setting_repo' ) ) {
			$post_types = wp_ulike_setting_repo::getPostTypesFilterList();
			if ( ! empty( $post_types ) && ! in_array( get_post_type(), array_map( 'strval', $post_types ), true ) ) {
				return false;
			}
		}

		return true;
	}
}

if( ! function_exists( 'wp_ulike_get_auhtor_id' ) ){
	/**
	 * Get auther ID by the ulike types
	 *
	 * @author       	Alimir
	 * @param           Integer $cp_ID (Post/Comment/... ID)
	 * @param           String 	$type (Get ulike Type)
	 * @since           2.5
	 * @return          String
	 */
	function wp_ulike_get_auhtor_id($cp_ID,$type) {
		if ( $type == '_liked' || $type == '_topicliked' ) {
			$post_tmp = get_post( $cp_ID );
			return ( $post_tmp && isset( $post_tmp->post_author ) ) ? $post_tmp->post_author : 0;
		} elseif ( $type == '_commentliked' ) {
			$comment = get_comment( $cp_ID );
			return ( $comment && isset( $comment->user_id ) ) ? $comment->user_id : 0;
		} elseif ( $type == '_activityliked' && function_exists( 'bp_activity_get_specific' ) ) {
			$activity = bp_activity_get_specific( array( 'activity_ids' => $cp_ID, 'display_comments' => true ) );
			return ( ! empty( $activity['activities'][0]->user_id ) ) ? $activity['activities'][0]->user_id : 0;
		}

		return 0;
	}
}

if( ! function_exists( 'wp_ulike_get_post_settings_by_type' ) ){
	/**
	 * Get post settings by its type
	 *
	 * @param string $post_type
	 * @param integer $post_ID (*deprecated)
	 * @return void
	 */
	function wp_ulike_get_post_settings_by_type( $post_type, $post_ID = NULL ){
		$item_type = WP_Ulike_Pulse_Registry::normalize_item_type( $post_type );
		$source    = WP_Ulike_Pulse_Registry::legacy_source_for_type( $item_type );

		if ( ! $source ) {
			$settings = array();
		} else {
			$settings = WP_Ulike_Pulse_Registry::setting_profile( $post_type );
		}

		return apply_filters( 'wp_ulike_get_post_settings_by_type', $settings, $post_ID );
	}
}

if( ! function_exists( 'wp_ulike_get_user_access_capability' ) ){
	/**
	 * Check current user capabilities to access admin pages
	 *
	 * @param array $type
	 * @return void
	 */
	function wp_ulike_get_user_access_capability( $type ){
		$current_user  = wp_get_current_user();
		$allowed_roles = apply_filters( 'wp_ulike_display_capabilities', array('administrator'), $type );
		return ! empty( $allowed_roles ) && array_intersect( $allowed_roles, $current_user->roles ) ? key($current_user->allcaps) : 'manage_options';
	}
}

if( ! function_exists( 'wp_ulike_get_scheduled_hooks' ) ){
	/**
	 * Every WP-Cron hook this plugin schedules.
	 *
	 * One list so deactivation and uninstall cannot drift apart and leave an
	 * orphaned event behind in a site's cron array.
	 *
	 * @return string[]
	 */
	function wp_ulike_get_scheduled_hooks(){
		return array(
			'wp_ulike_pulse_sync_batch',
			'wp_ulike_pulse_purge_meta',
			'wp_ulike_purge_guest_cache',
			'wp_ulike_refresh_cloudflare_ips',
			'wp_ulike_hub_refresh_facts',
			'wp_ulike_hub_refresh_news',
			'wp_ulike_weekly_summary',
			'wp_ulike_notifications_cleanup',
		);
	}
}

if( ! function_exists( 'wp_ulike_get_features_option_name' ) ){
	/**
	 * Option holding the keys of features the site has switched off.
	 *
	 * Deliberately separate from `wp_ulike_settings`: the settings panel saves
	 * that array as a whole, so flags stored inside it could be lost on a save.
	 *
	 * @return string
	 */
	function wp_ulike_get_features_option_name(){
		return 'wp_ulike_disabled_features';
	}
}

if( ! function_exists( 'wp_ulike_get_features' ) ){
	/**
	 * Registry of switchable features.
	 *
	 * Free registers only its own pages. Add-ons register their modules on the
	 * `wp_ulike_features` filter from inside their own plugin, so no add-on
	 * labels or checks live here.
	 *
	 * Recognised keys per feature:
	 *  - label, description, icon : how the switch presents itself.
	 *  - badge                    : optional edition badge, e.g. "Pro".
	 *  - url                      : where the feature is configured, if anywhere.
	 *  - warning                  : confirmation shown before switching OFF, for
	 *                               modules where off means data stops being
	 *                               recorded or URLs stop resolving.
	 *
	 * A switch records whether the site uses a feature at all, and every feature
	 * starts on unless it is listed by wp_ulike_get_opt_in_features(). It must not be wired to a setting that records whether the
	 * feature is *configured* — that would read as off on a site that has simply
	 * not set the feature up yet, and then hide the settings needed to set it up.
	 *
	 * Settings is never registered — hiding it would leave no way back.
	 *
	 * @return array<string,array<string,mixed>> Keyed by feature slug.
	 */
	function wp_ulike_get_features(){
		static $cache = null;

		if( is_array( $cache ) ){
			return $cache;
		}

		$features = array(
			'statistics' => array(
				'label'       => __( 'Statistics', 'wp-ulike' ),
				'description' => __( 'Charts, top content, and engagement reports.', 'wp-ulike' ),
				'icon'        => 'chart-bar',
				'url'         => admin_url( 'admin.php?page=wp-ulike-statistics' ),
				'warning'     => __( 'Turning Statistics off hides the dashboard. Votes keep working and existing reports stay. Turn it off?', 'wp-ulike' ),
			),
			'customize'  => array(
				'label'       => __( 'Customize', 'wp-ulike' ),
				'description' => __( 'Visual designer for button styles, colors, and templates, plus custom CSS and snippets. While off, designer styling is not applied. Custom CSS and snippets still work and stay editable there.', 'wp-ulike' ),
				'icon'        => 'admin-appearance',
				'url'         => admin_url( 'admin.php?page=wp-ulike-customize' ),
				// Nothing is deleted, but the site's buttons visibly change back
				// to their default look, so this should not be a surprise.
				'warning'     => __( 'Turning Customize off also stops its styling being applied, so buttons go back to their default look on the front end. Your saved design is kept and returns when you switch it back on. Turn it off?', 'wp-ulike' ),
			),
		);

		$features['notifications'] = array(
			'label'       => __( 'Notification Bell', 'wp-ulike' ),
			'description' => __( 'Shows members who liked their posts and comments.', 'wp-ulike' ),
			'icon'        => 'bell',
			'url'         => admin_url( 'admin.php?page=wp-ulike-settings&settings-page=notification-bell' ),
		);

		$features = apply_filters( 'wp_ulike_features', $features );
		$features = is_array( $features ) ? $features : array();

		// Memoize only once every add-on has had a chance to register.
		if( did_action( 'init' ) ){
			$cache = $features;
		}

		return $features;
	}
}

if( ! function_exists( 'wp_ulike_get_disabled_features' ) ){
	/**
	 * Feature keys the site has switched off.
	 *
	 * @return string[]
	 */
	function wp_ulike_get_disabled_features(){
		$disabled = get_option( wp_ulike_get_features_option_name(), array() );

		return is_array( $disabled ) ? array_values( array_filter( array_map( 'strval', $disabled ) ) ) : array();
	}
}

if( ! function_exists( 'wp_ulike_update_disabled_features' ) ){
	/**
	 * Persist the switched-off feature keys.
	 *
	 * @param string[] $keys Feature keys to disable.
	 * @return void
	 */
	function wp_ulike_update_disabled_features( $keys ){
		$keys = is_array( $keys ) ? array_values( array_unique( array_map( 'sanitize_key', $keys ) ) ) : array();

		update_option( wp_ulike_get_features_option_name(), $keys, true );
	}
}

if( ! function_exists( 'wp_ulike_get_opt_in_features' ) ){
	/**
	 * Features that stay off until an administrator switches them on, so an
	 * update never changes what a site's visitors see.
	 *
	 * @return string[]
	 */
	function wp_ulike_get_opt_in_features(){
		return (array) apply_filters( 'wp_ulike_opt_in_features', array( 'notifications' ) );
	}
}

if( ! function_exists( 'wp_ulike_is_feature_enabled' ) ){
	/**
	 * Whether a feature is switched on.
	 *
	 * Unknown keys read as enabled so a feature that has not been registered
	 * yet — or ships without a switch — keeps working untouched.
	 *
	 * @param string $key Feature slug.
	 * @return boolean
	 */
	function wp_ulike_is_feature_enabled( $key ){
		if( in_array( $key, wp_ulike_get_opt_in_features(), true ) ){
			$enabled = in_array( $key, (array) get_option( 'wp_ulike_opted_in_features', array() ), true );
		} else {
			$enabled = ! in_array( $key, wp_ulike_get_disabled_features(), true );
		}

		return (bool) apply_filters( 'wp_ulike_is_feature_enabled', $enabled, $key );
	}
}

if( ! function_exists( 'wp_ulike_should_record_analytics_meta' ) ){
	/**
	 * Whether views, device, OS, browser, and country may be stored.
	 *
	 * Follows the Statistics switch. Pro already checks this before writing;
	 * the Pulse writer also refuses those columns when this is false so an
	 * older add-on cannot keep filling them after the site turned reports off.
	 *
	 * @return bool
	 */
	function wp_ulike_should_record_analytics_meta(){
		$record = ! function_exists( 'wp_ulike_is_feature_enabled' ) || wp_ulike_is_feature_enabled( 'statistics' );

		return (bool) apply_filters( 'wp_ulike_should_record_analytics_meta', $record );
	}
}

if( ! function_exists( 'wp_ulike_save_feature_states' ) ){
	/**
	 * Persist the on/off state of every registered feature.
	 *
	 * Keys already in the disabled list that no longer belong to a registered
	 * feature are kept, so a temporarily inactive add-on does not come back
	 * switched on.
	 *
	 * @param string[] $enabled_keys Feature keys that should be switched on.
	 * @return string[] Keys whose state actually changed.
	 */
	function wp_ulike_save_feature_states( $enabled_keys ){
		$enabled_keys = is_array( $enabled_keys ) ? $enabled_keys : array();
		$disabled     = wp_ulike_get_disabled_features();
		$changed      = array();
		$opt_in       = wp_ulike_get_opt_in_features();
		$opted_in     = (array) get_option( 'wp_ulike_opted_in_features', array() );

		foreach( wp_ulike_get_features() as $key => $feature ){
			$was     = wp_ulike_is_feature_enabled( $key );
			$enabled = in_array( $key, $enabled_keys, true );

			if( $was !== $enabled ){
				$changed[] = $key;
			}

			$disabled = array_diff( $disabled, array( $key ) );

			if( in_array( $key, $opt_in, true ) ){
				$opted_in = array_diff( $opted_in, array( $key ) );
				if( $enabled ){
					$opted_in[] = $key;
				}
			} elseif( ! $enabled ){
				$disabled[] = $key;
			}
		}

		wp_ulike_update_disabled_features( $disabled );
		update_option( 'wp_ulike_opted_in_features', array_values( $opted_in ), true );

		/**
		 * Fires after feature switches are saved.
		 *
		 * Lets a module react to being switched on or off — flushing rewrite
		 * rules, for instance — without the switch UI knowing why.
		 *
		 * @param string[] $changed Feature keys whose state changed.
		 */
		do_action( 'wp_ulike_features_saved', $changed );

		return $changed;
	}
}

if( ! function_exists( 'wp_ulike_preserve_unsubmitted_settings' ) ){
	/**
	 * Keep stored settings that a save payload does not mention.
	 *
	 * The settings screen writes the whole option in one go. A feature that is
	 * switched off has its tab unregistered, so its fields can be missing from
	 * the next save — and "missing" has to mean "leave alone", not "delete", or
	 * switching the feature back on would not restore what the user had.
	 *
	 * Only the settings screen runs through this. Importing a settings file
	 * writes the option directly and still replaces everything, as it should.
	 *
	 * An empty payload is Reset to Defaults, which clears the option so every
	 * field falls back to its declared default. Merging there would silently
	 * turn Reset into a no-op.
	 *
	 * @param array $values Incoming settings payload.
	 * @return array
	 */
	function wp_ulike_preserve_unsubmitted_settings( $values ){
		if( ! is_array( $values ) || empty( $values ) ){
			return $values;
		}

		$stored = get_option( 'wp_ulike_settings', array() );

		if( ! is_array( $stored ) || empty( $stored ) ){
			return $values;
		}

		return array_merge( $stored, $values );
	}
}

if ( ! function_exists( 'wp_ulike_get_profile_providers' ) ) {
	/**
	 * Profile plugins a user can link to, in the order %PROFILE_URL% tries them.
	 *
	 * `url` receives a user ID and returns a URL. It is null when the plugin is not active.
	 *
	 * @return array<string, array{label: string, token: string, url: callable|null}>
	 */
	function wp_ulike_get_profile_providers() {
		$providers = array(
			'bp'          => array(
				'label' => 'BuddyPress / BuddyBoss',
				'token' => '%BP_PROFILE_URL%',
				'url'   => function_exists( 'bp_members_get_user_url' ) ? 'bp_members_get_user_url' : ( function_exists( 'bp_core_get_user_domain' ) ? 'bp_core_get_user_domain' : null ),
			),
			'peepso'      => array(
				'label' => 'PeepSo',
				'token' => '%PEEPSO_PROFILE_URL%',
				'url'   => is_callable( array( 'PeepSoUser', 'get_instance' ) ) ? static function ( $user_id ) {
					$user = PeepSoUser::get_instance( $user_id );
					return is_object( $user ) ? $user->get_profileurl() : '';
				} : null,
			),
			'um'          => array(
				'label' => 'Ultimate Member',
				'token' => '%UM_PROFILE_URL%',
				'url'   => function_exists( 'um_user_profile_url' ) ? 'um_user_profile_url' : null,
			),
			'uwp'         => array(
				'label' => 'UsersWP',
				'token' => '%UWP_PROFILE_URL%',
				'url'   => function_exists( 'uwp_build_profile_tab_url' ) ? 'uwp_build_profile_tab_url' : null,
			),
			'wpum'        => array(
				'label' => 'WP User Manager',
				'token' => '%WPUM_PROFILE_URL%',
				'url'   => function_exists( 'wpum_get_profile_url' ) ? static function ( $user_id ) {
					$user = get_userdata( $user_id );
					return $user ? wpum_get_profile_url( $user ) : '';
				} : null,
			),
			'profilegrid' => array(
				'label' => 'ProfileGrid',
				'token' => '%PROFILEGRID_PROFILE_URL%',
				'url'   => class_exists( 'PM_request' ) ? static function ( $user_id ) {
					$request = new PM_request();
					return $request->pm_get_user_profile_url( $user_id );
				} : null,
			),
			'wpforo'      => array(
				'label' => 'wpForo',
				'token' => '%WPFORO_PROFILE_URL%',
				'url'   => function_exists( 'wpforo_member' ) ? static function ( $user_id ) {
					return wpforo_member( $user_id, 'profile_url' );
				} : null,
			),
			'bbp'         => array(
				'label' => 'bbPress',
				'token' => '%BBP_PROFILE_URL%',
				'url'   => function_exists( 'bbp_get_user_profile_url' ) ? 'bbp_get_user_profile_url' : null,
			),
		);

		$providers = (array) apply_filters( 'wp_ulike_profile_providers', $providers );
		foreach ( $providers as $key => $provider ) {
			$providers[ $key ] = wp_parse_args( (array) $provider, array( 'label' => $key, 'token' => '', 'url' => null ) );
		}

		return $providers;
	}
}

if ( ! function_exists( 'wp_ulike_get_author_page_url' ) ) {
	/**
	 * Author archive URL, or an empty string when the user has no published posts.
	 *
	 * @param int   $user_id   User ID.
	 * @param int[] $prime_ids User IDs to count in the same query once a count is needed.
	 * @return string
	 */
	function wp_ulike_get_author_page_url( $user_id, $prime_ids = array() ) {
		static $post_counts = array(), $pending = array();

		$pending = array_merge( $pending, array_map( 'absint', (array) $prime_ids ) );
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return '';
		}

		if ( ! isset( $post_counts[ $user_id ] ) ) {
			$ids          = array_diff( array_unique( array_merge( $pending, array( $user_id ) ) ), array_keys( $post_counts ), array( 0 ) );
			$post_counts += count_many_users_posts( array_values( $ids ), 'post', true );
			$pending      = array();
		}

		return empty( $post_counts[ $user_id ] ) ? '' : get_author_posts_url( $user_id );
	}
}

if ( ! function_exists( 'wp_ulike_get_user_profile_url' ) ) {
	/**
	 * Profile URL for a user.
	 *
	 * `auto` uses the first active profile plugin. A provider that is not active, and
	 * `author` or `wp`, use the author page. Empty when there is nothing to link to.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $provider Provider key, `auto`, or `author`.
	 * @return string
	 */
	function wp_ulike_get_user_profile_url( $user_id, $provider = 'auto' ) {
		$user_id   = absint( $user_id );
		$providers = wp_ulike_get_profile_providers();
		$callbacks = 'auto' === $provider ? wp_list_pluck( $providers, 'url' ) : array( isset( $providers[ $provider ]['url'] ) ? $providers[ $provider ]['url'] : null );
		$url       = '';

		foreach ( $callbacks as $callback ) {
			if ( $user_id && is_callable( $callback ) ) {
				$url = call_user_func( $callback, $user_id );
				$url = is_string( $url ) ? $url : '';
				if ( '' !== $url ) {
					break;
				}
			}
		}

		if ( '' === $url ) {
			$url = wp_ulike_get_author_page_url( $user_id );
		}

		$url = apply_filters( 'wp_ulike_user_profile_url', $url, $user_id, $provider );
		return is_string( $url ) ? $url : '';
	}
}

if ( ! function_exists( 'wp_ulike_get_profile_choices' ) ) {
	/**
	 * Author page plus each active profile plugin, for profile link selects.
	 *
	 * @return array<string, string>
	 */
	function wp_ulike_get_profile_choices() {
		$choices = array( 'author' => __( 'Author page', 'wp-ulike' ) );
		foreach ( wp_ulike_get_profile_providers() as $key => $provider ) {
			if ( is_callable( $provider['url'] ) ) {
				$choices[ $key ] = $provider['label'];
			}
		}

		return $choices;
	}
}

if ( ! function_exists( 'wp_ulike_replace_profile_tokens' ) ) {
	/**
	 * Fill the profile URL variables in one likers template row.
	 *
	 * @param string $template Row template.
	 * @param int    $user_id  User ID.
	 * @return string
	 */
	function wp_ulike_replace_profile_tokens( $template, $user_id ) {
		$tokens = array(
			'%PROFILE_URL%' => 'auto',
			'%AUTHOR_URL%'  => 'author',
		) + array_flip(
			array_filter(
				wp_list_pluck( wp_ulike_get_profile_providers(), 'token' ),
				static function ( $token ) {
					return is_string( $token ) && '' !== $token;
				}
			)
		);

		foreach ( $tokens as $token => $provider ) {
			if ( false !== strpos( $template, $token ) ) {
				$url      = wp_ulike_get_user_profile_url( $user_id, $provider );
				$template = str_replace( $token, '' !== $url ? esc_url( $url ) : '#', $template );
			}
		}

		return $template;
	}
}

if ( ! function_exists( 'wp_ulike_get_likers_template_help' ) ) {
	/**
	 * Allowed variables for the likers Custom HTML Template, listing only active profile plugins.
	 *
	 * @return string
	 */
	function wp_ulike_get_likers_template_help() {
		$tokens = array( '%USER_AVATAR%', '%USER_NAME%', '%PROFILE_URL%', '%AUTHOR_URL%' );
		foreach ( wp_ulike_get_profile_providers() as $provider ) {
			if ( is_callable( $provider['url'] ) && is_string( $provider['token'] ) && '' !== $provider['token'] ) {
				$tokens[] = $provider['token'];
			}
		}
		$tokens[] = '%START_WHILE%';
		$tokens[] = '%END_WHILE%';

		return sprintf(
			/* translators: 1: list of template variables, 2: automatic profile variable, 3: author page variable. */
			esc_html__( 'Allowed Variables: %1$s. %2$s links to the profile from your profile plugin, or to the WordPress author page when you have none. %3$s always links to the author page. People with no published posts get no author page link.', 'wp-ulike' ),
			'<code>' . implode( '</code> , <code>', array_map( 'esc_html', $tokens ) ) . '</code>',
			'<code>%PROFILE_URL%</code>',
			'<code>%AUTHOR_URL%</code>'
		);
	}
}

if( ! function_exists( 'wp_ulike_get_likers_template' ) ){
	/**
	 * Get likers box template info.
	 *
	 * @param string $table_name
	 * @param string $column_name
	 * @param integer $item_ID
	 * @param string $setting_key
	 * @param array $args
	 * @return string
	 */
	function wp_ulike_get_likers_template( $table_name, $column_name, $item_ID, $setting_key, $args = array() ){

		$options  = wp_ulike_get_option( $setting_key );

		if( empty( $options ) || empty( $item_ID ) ){
			return;
		}

		if( ! wp_ulike_is_item_viewable( $item_ID, wp_ulike_get_type_by_table( $table_name ) ) ){
			return '';
		}

		//Main data
		$defaults = array(
			"counter"     => ! empty( $options['likers_count'] ) ? absint( $options['likers_count'] ) : 10,
			"template"    => ! empty( $options['likers_template'] ) ? wp_kses_post( $options['likers_template'] ) : null,
			"style"       => ! empty( $options['likers_style'] ) ? esc_attr( $options['likers_style'] ) : 'popover',
			"avatar_size" => ! empty( $options['likers_gravatar_size'] ) ? absint( $options['likers_gravatar_size'] ) : 64
		);
		$parsed_args = wp_parse_args( $args, $defaults );

		// Get likers list
		$get_users  = wp_ulike_get_likers_list_per_post( $table_name, $column_name, $item_ID, NULL );
		// Bulk user list
		$users_list = '';

		// Create custom template
		$custom_template = apply_filters( 'wp_ulike_get_likers_template', false, $get_users, $item_ID, $parsed_args, $table_name, $column_name, $options );
		if( $custom_template !== false ){
			return wp_kses_post( $custom_template );
		}

		if( ! empty( $get_users ) ) {
			// Limit array content
			$get_users  = array_slice( $get_users, 0, $parsed_args['counter'] );

			// Get likers html template
 			$get_template   = ! empty( $parsed_args['template'] ) ?  $parsed_args['template'] : '<div class="wp-ulike-likers-list">%START_WHILE%<span class="wp-ulike-liker"><a href="%PROFILE_URL%" title="%USER_NAME%">%USER_AVATAR%</a></span>%END_WHILE%</div>' ;
 			$inner_template = wp_ulike_get_template_between( $get_template, "%START_WHILE%", "%END_WHILE%" );

			// CRITICAL OPTIMIZATION: Batch load all users at once to avoid N+1 queries
			// Use get_users() to batch load instead of get_user_by() in a loop
			$user_ids = array_map( 'absint', $get_users );
			$user_ids = array_unique( $user_ids );

			// Batch load all users in a single query
			$users_data = get_users( array(
				'include' => $user_ids,
				'fields' => array( 'ID', 'user_email', 'display_name', 'user_login' )
			) );

			// Create lookup array for O(1) access
			$users_cache = array();
			foreach ( $users_data as $user_obj ) {
				$users_cache[ $user_obj->ID ] = $user_obj;
			}
			wp_ulike_get_author_page_url( 0, $user_ids );
			update_meta_cache( 'user', $user_ids );

			foreach ( $get_users as $user ) {
				$user_id = absint( $user );
				$user_info = isset( $users_cache[ $user_id ] ) ? $users_cache[ $user_id ] : null;
				// Check user existence
				if( ! $user_info ){
					continue;
				}
				$out_template 	= $inner_template;
				if ( $user_info ):
					if( strpos( $out_template, '%USER_AVATAR%' ) !== false ) {
						$avatar_size 	= $parsed_args['avatar_size'];
						$USER_AVATAR 	= wp_ulike_get_liker_avatar( $user_info, $avatar_size, array( 'class' => 'avatar' ) );
						$out_template 	= str_replace( "%USER_AVATAR%", $USER_AVATAR, $out_template );
					}
					if( strpos( $out_template, '%USER_NAME%' ) !== false) {
						$USER_NAME 		= wp_ulike_encode_shortcode_brackets( esc_attr( $user_info->display_name ) );
						$out_template 	= str_replace( "%USER_NAME%", $USER_NAME, $out_template );
					}
					$out_template = wp_ulike_replace_profile_tokens( $out_template, $user_info->ID );
					$users_list .= $out_template;
				endif;
			}

			if( ! empty( $users_list ) ) {
				// The template is sanitized before tokens such as %USER_NAME% are filled in,
				// so a value like "javascript:..." could land inside an href/src. Run the
				// final markup through kses again so URL schemes are checked on real values.
				return wp_kses_post( wp_ulike_put_template_between( $get_template, $users_list, "%START_WHILE%", "%END_WHILE%" ) );
			}
		}

		return '';
	}
}

if( ! function_exists( 'wp_ulike_display_button' ) ){
	/**
	 * Convert numbers of Likes with string (kilobyte) format
	 *
	 * @author       	Alimir
	 * @param           Array  		$parsed_args
	 * @param           Integer 	$deprecated_value
	 * @since           3.4
	 * @return          String
	 */
	function wp_ulike_display_button( array $args, $deprecated_value = null ){
		/**
		 * Filter button args before the CTA template renders (e.g. Pro scopes
		 * engagement templates to display-automation contexts).
		 *
		 * @param array $args Button arguments.
		 */
		$args     = apply_filters( 'wp_ulike_display_button_args', $args );
		$template = new wp_ulike_cta_template( $args );

		if( ! wp_ulike_setting_repo::isLoginRequiredValue( $args['only_logged_in_users'] ) || is_user_logged_in() ) {
			// Return ulike template
			return $template->display();
		} else {
			if( $args['logged_out_action'] === 'alert' ){
				return apply_filters( 'wp_ulike_login_alert_template', wp_ulike_setting_repo::getRequireLoginTemplate( $args['options_group'] ) );
			} else {
				return $template->get_template( 0 );
			}
		}
	}
}

if( ! function_exists( 'wp_ulike_get_customizer_css' ) ){
	/**
	 * Get CSS from the customizer CSS generator
	 *
	 * @return string Generated CSS from customizer
	 */
	function wp_ulike_get_customizer_css() {
		// A site that has switched Customize off is not using the visual
		// designer, so its output must not keep styling the front end -- the
		// switch would otherwise hide the screen while its CSS stayed on every
		// page. Returning early also skips generating and caching that CSS.
		if ( function_exists( 'wp_ulike_is_feature_enabled' ) && ! wp_ulike_is_feature_enabled( 'customize' ) ) {
			return '';
		}

		if ( ! class_exists( 'wp_ulike_css_generator' ) ) {
			return '';
		}

		$css_generator = new wp_ulike_css_generator();
		return $css_generator->generate_css();
	}
}

if( ! function_exists( 'wp_ulike_get_custom_style' ) ){
	/**
	 * Get custom css styles including customizer-generated CSS
	 *
	 * @return string Combined CSS styles
	 */
	function wp_ulike_get_custom_style(){
		// Memoised per request, but keyed on the Customize switch: the request
		// that toggles the switch regenerates the stylesheet, and that must not
		// reuse a value computed earlier in the same request under the old state.
		$feature_key = ( function_exists( 'wp_ulike_is_feature_enabled' ) && ! wp_ulike_is_feature_enabled( 'customize' ) ) ? 'off' : 'on';

		static $cached_style = null;
		static $cached_key   = null;
		if ( null !== $cached_style && $cached_key === $feature_key ) {
			return $cached_style;
		}

		$return_style = '';

		// Add customizer-generated CSS first (highest priority)
		$customizer_css = wp_ulike_get_customizer_css();
		if( ! empty( $customizer_css ) ) {
			$return_style .= $customizer_css;
		}

		// Display deprecated styles (for backward compatibility). These come from
		// the old customize screen, so they follow the same switch. Custom CSS and
		// the spinner are stored separately and keep loading either way.
		$customize_on = ! function_exists( 'wp_ulike_is_feature_enabled' ) || wp_ulike_is_feature_enabled( 'customize' );
		if( $customize_on && wp_ulike_get_setting( 'wp_ulike_customize', 'custom_style' ) && wp_ulike_get_option( 'enable_deprecated_options' ) ) {
			//get custom options
			$customstyle   = get_option( 'wp_ulike_customize' );
			$btn_style     = '';
			$counter_style = '';
			$before_style  = '';

			// Button Style
			if( isset( $customstyle['btn_bg'] ) && ! empty( $customstyle['btn_bg'] ) ) {
				$btn_style .= "background-color:".$customstyle['btn_bg'].";";
			}
			if( isset( $customstyle['btn_border'] ) && ! empty( $customstyle['btn_border'] ) ) {
				$btn_style .= "box-shadow: 0 0 0 1px ".$customstyle['btn_border']." inset; ";
			}
			if( isset( $customstyle['btn_color'] ) && ! empty( $customstyle['btn_color'] ) ) {
				$btn_style .= "color:".$customstyle['btn_color'].";";
			}

			if( $btn_style != '' ){
				$return_style .= '.wpulike-default button.wp_ulike_btn, .wpulike-default button.wp_ulike_btn:hover, #bbpress-forums .wpulike-default button.wp_ulike_btn, #bbpress-forums .wpulike-default button.wp_ulike_btn:hover{'.$btn_style.'}.wpulike-heart .wp_ulike_general_class{'.$btn_style.'}';
			}

			// Counter Style
			if( isset( $customstyle['counter_bg'] ) && ! empty( $customstyle['counter_bg'] ) ) {
				$counter_style .= "background-color:".$customstyle['counter_bg'].";";
			}
			if( isset( $customstyle['counter_border'] ) && ! empty( $customstyle['counter_border'] ) ) {
				$counter_style .= "box-shadow: 0 0 0 1px ".$customstyle['counter_border']." inset; ";
				$before_style  = "background-color:".$customstyle['counter_bg']."; border-color:transparent; border-bottom-color:".$customstyle['counter_border']."; border-left-color:".$customstyle['counter_border'].";";
			}
			if( isset( $customstyle['counter_color'] ) && ! empty( $customstyle['counter_color'] ) ) {
				$counter_style .= "color:".$customstyle['counter_color'].";";
			}

			if( $counter_style != '' ){
				$return_style .= '.wpulike-default .count-box,.wpulike-default .count-box{'.$counter_style.'}.wpulike-default .count-box:before{'.$before_style.'}';
				if ( ! empty( $customstyle['counter_border'] ) ) {
					$border = $customstyle['counter_border'];
					$return_style .= '.rtl .wpulike-default .count-box:before{border-color:'.$border.' transparent transparent '.$border.';}';
				}
			}
		}

		// Custom spinner and custom CSS (lowest priority). Own option, not settings.
		if ( class_exists( 'wp_ulike_developer_options' ) ) {
			$return_style .= wp_ulike_developer_options::additional_css();
		}

		$cached_style = apply_filters( 'wp_ulike_custom_css', wp_strip_all_tags( $return_style ) );
		$cached_key   = $feature_key;
		return $cached_style;
	}

}

if( ! function_exists( 'wp_ulike_format_number' ) ){
	/**
	 * Counter value formatter
	 *
	 * @param integer $num
	 * @param string $status
	 * @return void
	 */
	function wp_ulike_format_number( $number, $status = 'like' ){
		// Maybe filter value
		$value = wp_ulike_setting_repo::maybeFilterCounterValue( $number, $status );
		return apply_filters( 'wp_ulike_format_number', $value, $number, $status );
	}
}

if( ! function_exists('wp_ulike_get_button_text') ){
	/**
	 * Get button text by option name
	 *
	 * @param string $option_name
	 * @return string
	 */
	function wp_ulike_get_button_text( $option_name, $setting_key = 'posts_group' ){
		$value = wp_ulike_get_option( $setting_key . '|text_group|' . $option_name );
		return apply_filters( 'wp_ulike_button_text', $value, $option_name, $setting_key );
	}
}

if( ! function_exists('wp_ulike_maybe_convert_status') ){
	/**
	 * Get template status
	 *
	 * @param string $status
	 * @param string $type
	 * @return string
	 */
	function wp_ulike_maybe_convert_status( $status, $type ){
		if( $type === 'up' ){
			return in_array( $status, array( 'like', 'unlike' ) ) ? $status : 'like';
		} else {
			return in_array( $status, array( 'dislike', 'undislike' ) ) ? $status : 'dislike';
		}
	}
}

if( ! function_exists('wp_ulike_html_entity_decode') ){
	/**
	 * Convert HTML entities to characters:
	 *
	 * @param string $value
	 * @return string
	 */
	function wp_ulike_html_entity_decode( $value ){
		return html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}

if( ! function_exists('wp_ulike_is_wpml_active') ){
	/**
	 * Check if WPML is active
	 *
	 * @return bool|mixed
	 */
	function wp_ulike_is_wpml_active() {
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			global $sitepress;

			return $sitepress->get_setting( 'setup_complete' );
		}

		return false;
	}
}

if( ! function_exists('wp_ulike_get_the_id') ){
	/**
	 * get post id
	 *
	 * @return bool|mixed
	 */
	function wp_ulike_get_the_id( $post_id = '' ) {
		$post_id = empty( $post_id ) ? get_the_ID() : $post_id;

		// Check if WPML synchronization is active
		if ( wp_ulike_is_wpml_active() && wp_ulike_setting_repo::isWpmlSynchronizationOn() ) {
			$current_language = apply_filters( 'wpml_current_language', null );
			$post_type        = get_post_type( $post_id );
			$post_id          = apply_filters( 'wpml_object_id', $post_id, $post_type, false, $current_language );
		}

		// Return the filtered post ID
		return apply_filters( 'wp_ulike_get_the_id', $post_id );
	}
}

if( ! function_exists('wp_ulike_acquire_lock') ){
	/**
	 * Take turns when several people vote on one item at the same moment.
	 *
	 * @param string $item_type
	 * @param integer $item_id
	 * @return resource|false False when the item stays busy.
	 */
    function wp_ulike_acquire_lock( $item_type, $item_id ) {
        $lock_file = wp_ulike_lock_file( $item_type, $item_id );
        $give_up   = microtime( true ) + 3;

        do {
            // flock() needs a native handle; WP_Filesystem has no locking API.
            $fp = fopen( $lock_file, 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
            if ( ! $fp ) {
                return false;
            }

            if ( flock( $fp, LOCK_EX | LOCK_NB ) ) {
                // The previous vote deletes its file, so make sure this one is still there.
                clearstatcache( true, $lock_file );
                $held    = fstat( $fp );
                $current = @stat( $lock_file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- It can go away at any moment.
                if ( $held && $current && $held['ino'] === $current['ino'] ) {
                    return $fp;
                }
            }

            fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            usleep( wp_rand( 10000, 30000 ) );
        } while ( microtime( true ) < $give_up );

        return false;
    }
}

if( ! function_exists('wp_ulike_release_lock') ){
	/**
	 * release mutex
	 *
	 * @param resource $fp
	 * @param string $item_type
	 * @param integer $item_id
	 * @return boolean
	 */
    function wp_ulike_release_lock( $fp, $item_type, $item_id ) {
        if ( is_resource( $fp ) ) {
            // Delete before unlocking, so nobody locks a file that is about to go.
            wp_delete_file( wp_ulike_lock_file( $item_type, $item_id ) );
            flock( $fp, LOCK_UN );
            fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

            return true;
        }

        return false;
    }
}

if( ! function_exists('wp_ulike_lock_file') ){
	/**
	 * get lock file
	 *
	 * @param string $item_type
	 * @param integer $item_id
	 * @return string
	 */
	function wp_ulike_lock_file( $item_type, $item_id ) {
		// The type can come from a request: keep it to [a-z0-9_-] so it can never add
		// directory separators or dot segments to the path.
		// The site is part of the name, as servers and networks share one temp folder.
		global $wpdb;
		$site      = substr( md5( DB_HOST . DB_NAME . $wpdb->prefix ), 0, 12 );
		$file_name = 'wp-ulike-' . $site . '-' . sanitize_key( (string) $item_type ) . '-' . absint( $item_id ) . '.lock';

		return apply_filters( 'wp_ulike_lock_file', get_temp_dir() . $file_name, $item_type, $item_id );
	}
}


if( ! function_exists('wp_ulike_kses') ){
	/**
	 * Filters text content and strips out disallowed HTML.
	 * Extends WordPress's safe CSS properties to support modern CSS like display: flex
	 *
	 * @param string $value
	 * @return string
	 */
	function wp_ulike_kses( $value ) {
		// Base allowed tags - essential for basic content
		$allowedtags = array(
			'a' => array(
				'href'   => true,
				'rel'    => true,
				'rev'    => true,
				'name'   => true,
				'target' => true
			),
			'img'        => array(
				'alt'      => true,
				'align'    => true,
				'border'   => true,
				'height'   => true,
				'hspace'   => true,
				'loading'  => true,
				'longdesc' => true,
				'vspace'   => true,
				'src'      => true,
				'usemap'   => true,
				'width'    => true,
			),
			'span'       => array(
				'align' => true,
			),
			'div'  => array(
				'align' => true,
			),
			'u'      => array(),
			'p'      => array(),
			'b'      => array(),
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			// Additional tags for rich content (email templates, HTML templates)
			'h1'     => array(),
			'h2'     => array(),
			'h3'     => array(),
			'h4'     => array(),
			'h5'     => array(),
			'h6'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'br'     => array(),
			'hr'     => array(),
			'table'  => array(),
			'thead'  => array(),
			'tbody'  => array(),
			'tfoot'  => array(),
			'tr'     => array(),
			'td'     => array(),
			'th'     => array(),
			'blockquote' => array(),
			'code'   => array(),
			'pre'    => array(),
			'small'  => array(),
			'sub'    => array(),
			'sup'    => array(),
			'del'    => array(),
			'ins'    => array(),
			'strike' => array(),
		);

		$allowedtags = array_map( 'wp_ulike_global_attributes', $allowedtags );

		// Decode HTML entities (in case the input is encoded)
		$value = html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' );

		// Temporarily extend safe_style_css filter to allow modern CSS properties
		add_filter( 'safe_style_css', 'wp_ulike_extend_safe_css_properties', 10, 1 );

		$sanitized = wp_kses( $value, $allowedtags );

		// Remove filter to avoid affecting other parts of WordPress
		remove_filter( 'safe_style_css', 'wp_ulike_extend_safe_css_properties', 10 );

		return $sanitized;
	}
}

if( ! function_exists('wp_ulike_extend_safe_css_properties') ){
	/**
	 * Extend WordPress's safe CSS properties to include only missing essential properties
	 * WordPress already includes most CSS properties (flexbox, grid, box model, etc.)
	 * This adds only the critical missing ones, primarily 'display' for display: flex
	 *
	 * Performance: This is very safe and fast:
	 * - Filter add/remove is O(1) operation
	 * - Array merge is fast (tiny array)
	 * - Only runs during wp_kses() calls (already happening)
	 * - Filter is scoped to only this function call
	 *
	 * @param array $styles WordPress's default safe CSS properties
	 * @return array Extended list of safe CSS properties
	 */
	function wp_ulike_extend_safe_css_properties( $styles ) {
		// Only add properties that WordPress doesn't already include by default
		// The main one is 'display' which is critical for display: flex, display: grid, etc.
		$additional_styles = array(
			'display',           // Critical: needed for display: flex, display: grid, display: none, etc.
			'overflow-x',         // Useful: directional overflow (WordPress has 'overflow' but not directional)
			'overflow-y',         // Useful: directional overflow
			'text-shadow',       // Useful: text shadow effects
			'box-sizing',        // Useful: box-sizing: border-box
			'visibility',        // Useful: visibility: hidden/visible
		);

		return array_merge( $styles, $additional_styles );
	}
}


if( ! function_exists('wp_ulike_global_attributes') ){
	/**
	 * Helper function to add global attributes to a tag in the allowed HTML list.
	 *
	 * @param array $value An array of attributes.
	 * @return array The array of attributes with global attributes added.
	 */
	function wp_ulike_global_attributes( $value ) {
		$global_attributes = array(
			'aria-controls'    => true,
			'aria-current'     => true,
			'aria-describedby' => true,
			'aria-details'     => true,
			'aria-expanded'    => true,
			'aria-hidden'      => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-live'        => true,
			'class'            => true,
			'data-*'           => true,
			'dir'              => true,
			'hidden'           => true,
			'id'               => true,
			'lang'             => true,
			'style'            => true,
			'title'            => true,
			'role'             => true,
			'xml:lang'         => true,
		);

		if ( true === $value ) {
			$value = array();
		}

		if ( is_array( $value ) ) {
			return array_merge( $value, $global_attributes );
		}

		return $value;
	}
}

if( ! function_exists('wp_ulike_put_contents') ){
	/**
	 * Creates and stores content in a file (#admin)
	 *
	 * @param  string $content    The content for writing in the file
	 * @param  string $file_location  The address that we plan to create the file in.
	 *
	 * @return boolean            Returns true if the file is created and updated successfully, false on failure
	 */
	function wp_ulike_put_contents( $content, $file_location = '', $chmode = 0644 ){

		if( empty( $file_location ) ){
			return false;
		}

		$file_dir = dirname( $file_location );

		// The destination is often inside uploads while WP_CONTENT_DIR itself is
		// not writable. Test the destination directory so WordPress can choose
		// the direct method instead of falling back to FTP for the whole site.
		if ( ! wp_mkdir_p( $file_dir ) ) {
			return false;
		}

		/**
		 * Initialize the WP_Filesystem.
		 *
		 * WP_Filesystem() returns false when it cannot connect, but still leaves
		 * an unconnected object in $wp_filesystem. Do not call put_contents() on
		 * that object: FTP methods would receive an invalid connection.
		 */
		global $wp_filesystem;

		$filesystem_ready = $wp_filesystem instanceof WP_Filesystem_Base
			&& method_exists( $wp_filesystem, 'put_contents' )
			&& ! ( is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() );

		if ( ! $filesystem_ready ) {
			require_once ( ABSPATH.'/wp-admin/includes/file.php' );
			if ( ! WP_Filesystem( false, $file_dir, true ) ) {
				return false;
			}
		}

		if ( ! $wp_filesystem instanceof WP_Filesystem_Base || ! method_exists( $wp_filesystem, 'put_contents' ) ) {
			return false;
		}

		// Write the content, if possible. An empty string truncates an existing
		// file, so removed custom CSS cannot linger in custom.css.
		return (bool) $wp_filesystem->put_contents( $file_location, $content, $chmode );

	}
}

if( ! function_exists('wp_ulike_put_contents_dir') ){
	/**
	 * Creates and stores content in a file (#admin)
	 *
	 * @param  string $content    The content for writing in the file
	 * @param  string $file_name  The name of the file that we plan to store the content in. Default value is 'customfile'
	 * @param  string $file_dir   The directory that we plan to store the file in. Default dir is wp-contents/uploads/{THEME_ID}
	 *
	 * @return boolean            Returns true if the file is created and updated successfully, false on failure
	 */
	function wp_ulike_put_contents_dir( $content, $file_name = '', $file_dir = null, $chmode = 0644 ){

		// Check if the fucntion for writing the files is enabled
		if( ! function_exists('wp_ulike_put_contents') ){
			return false;
		}

		if( is_null( $file_dir ) ){
			$file_dir  = WP_ULIKE_CUSTOM_DIR;
		}
		$file_dir = trailingslashit( $file_dir );


		if( empty( $file_name ) ){
			$file_name = 'customfile';
		}

		$file_location = $file_dir . $file_name;

		return wp_ulike_put_contents( $content, $file_location, $chmode );
	}
}

if ( ! function_exists( 'wp_ulike_get_logging_method_labels' ) ) {
	/**
	 * Translated labels for vote logging method options.
	 *
	 * @return array<string, string>
	 */
	function wp_ulike_get_logging_method_labels() {
		return array(
			'do_not_log'        => esc_html__( 'Unlimited votes', 'wp-ulike' ),
			'by_cookie'         => esc_html__( 'One vote per browser (cookie)', 'wp-ulike' ),
			'by_username'       => esc_html__( 'One vote per person (user/IP)', 'wp-ulike' ),
			'by_user_ip_cookie' => esc_html__( 'Strict (user/IP + cookie)', 'wp-ulike' ),
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_unlike_rule_labels' ) ) {
	/**
	 * Translated labels for unlike-rule options.
	 *
	 * @return array<string, string>
	 */
	function wp_ulike_get_unlike_rule_labels() {
		return array(
			'allow' => esc_html__( 'Allow unlike', 'wp-ulike' ),
			'once'  => esc_html__( 'Unlike once, then lock', 'wp-ulike' ),
			'lock'  => esc_html__( 'Lock the vote', 'wp-ulike' ),
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_logging_method_label' ) ) {
	/**
	 * Single logging method label.
	 *
	 * @param string $method Logging method key.
	 * @return string
	 */
	function wp_ulike_get_logging_method_label( $method ) {
		$labels = wp_ulike_get_logging_method_labels();

		return isset( $labels[ $method ] ) ? $labels[ $method ] : $labels['by_username'];
	}
}

if ( ! function_exists( 'wp_ulike_get_post_auto_display_position_labels' ) ) {
	/**
	 * Translated labels for post auto-display button position options.
	 *
	 * @return array<string, string>
	 */
	function wp_ulike_get_post_auto_display_position_labels() {
		return array(
			'top'        => esc_html__( 'Top of Content', 'wp-ulike' ),
			'bottom'     => esc_html__( 'Bottom of Content', 'wp-ulike' ),
			'top_bottom' => esc_html__( 'Top and Bottom', 'wp-ulike' ),
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_post_auto_display_position_label' ) ) {
	/**
	 * Single post auto-display position label.
	 *
	 * @param string $position Position key.
	 * @return string
	 */
	function wp_ulike_get_post_auto_display_position_label( $position ) {
		$labels = wp_ulike_get_post_auto_display_position_labels();

		return isset( $labels[ $position ] ) ? $labels[ $position ] : $labels['bottom'];
	}
}