<?php
/**
 * Admin Hooks
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

/**
 * Add WP ULike CopyRight in footer
 *
 * @author       	Alimir
 * @param           string $text
 * @since           2.0
 * @return			string
 */
function wp_ulike_copyright( $text ) {
	if ( ! wp_ulike_is_plugin_screen() ) {
		return $text;
	}

	$url = add_query_arg(
		array(
			'utm_source'   => 'footer-link',
			'utm_campaign' => 'wp-ulike',
			'utm_medium'   => 'wp-dash',
		),
		WP_ULIKE_PLUGIN_URI
	);

	$link = sprintf(
		'<a href="%1$s" title="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>',
		esc_url( $url ),
		esc_attr( WP_ULIKE_NAME ),
		esc_html( WP_ULIKE_NAME )
	);

	return sprintf(
		'<span id="footer-thankyou">%1$s %2$s</span>',
		esc_html__( 'Proudly Powered By', 'wp-ulike' ),
		$link
	);
}
add_filter( 'admin_footer_text', 'wp_ulike_copyright' );


 /**
  * The Filter is used at the very end of the get_avatar() function
  *
  * @param string $avatar Image tag for the user's avatar.
  * @return string $avatar
  */
function wp_ulike_remove_photo_class($avatar) {
	return str_replace(' photo', ' gravatar', $avatar);
}
add_filter('get_avatar', 'wp_ulike_remove_photo_class');

/**
 *  Undocumented function
 *
 * @since 3.6.0
 * @param integer $count
 * @return integer $count
 */
function wp_ulike_update_menu_badge_count( $count ) {
	if( 0 !== ( $count_new_likes = wp_ulike_get_number_of_new_likes() ) ){
		$count += $count_new_likes;
	}
	return $count;
}
add_filter( 'wp_ulike_menu_badge_count', 'wp_ulike_update_menu_badge_count' );

/**
 * Hide the new-likes badge while Statistics is hidden.
 *
 * Opening Statistics is what resets the counter, so without the page the badge
 * would keep growing with no way to clear it.
 *
 * @param bool $display
 * @return bool
 */
function wp_ulike_maybe_hide_new_likes_badge( $display ) {
	return wp_ulike_is_feature_enabled( 'statistics' ) ? $display : false;
}
add_filter( 'wp_ulike_display_admin_new_likes', 'wp_ulike_maybe_hide_new_likes_badge' );

/**
 * Refresh the cached Overview report after settings are saved.
 *
 * It stores admin URLs that depend on menu visibility options.
 *
 * @return void
 */
function wp_ulike_flush_overview_health_cache() {
	if ( class_exists( 'WP_Ulike_Overview' ) ) {
		WP_Ulike_Overview::flush_health_cache();
	}
}
add_action( 'wp_ulike_settings_saved', 'wp_ulike_flush_overview_health_cache' );


/**
 * Update the admin sub menu title
 *
 * @since 3.6.0
 * @param string $title
 * @param string $menu_slug
 * @return string $title
 */
function wp_ulike_update_admin_sub_menu_title( $title, $menu_slug ) {
	if( ( 0 !== ( $count_new_likes = wp_ulike_get_number_of_new_likes() ) ) && $menu_slug === 'wp-ulike-statistics' ){
		$title .=  wp_ulike_badge_count_format( $count_new_likes );
	}
	return $title;
}
add_filter( 'wp_ulike_admin_sub_menu_title', 'wp_ulike_update_admin_sub_menu_title', 10, 2 );

/**
 * Admin notice controller
 *
 * @return void
 */
function wp_ulike_notice_manager(){

	// Display notices only for admin users
	if( !current_user_can( 'manage_options' ) ){
		return;
	}

	$notice_list = [];

	// Show review notice once the site has meaningful engagement (likes only).
	// With the ULike Hub on, the request is a Hub tip instead of a dashboard banner.
	if ( ! WP_Ulike_Hub::is_enabled() && ! wp_ulike_is_notice_dismissed( 'wp_ulike_leave_a_review' ) ) {
		$count_logs = wp_ulike_count_all_logs();

		if ( $count_logs >= 25 ) {
			$notice_list['wp_ulike_leave_a_review'] = new wp_ulike_notices(
				array(
					'id'            => 'wp_ulike_leave_a_review',
					'title'         => esc_html__( 'Congrats!', 'wp-ulike' ),
					'description'   => sprintf(
						/* translators: %s: total like count */
						esc_html__( 'You\'ve logged %s likes with WP ULike so far. Nice work! If the plugin\'s been good to you, we\'d love a 5-star review on WordPress.org. It helps us keep improving and helps others discover WP ULike too.', 'wp-ulike' ),
						'<strong>' . number_format_i18n( $count_logs ) . '</strong>'
					),
					'skin'          => 'default',
					'has_close'     => true,
					'screen_filter' => array( 'dashboard' ),
					'buttons'       => array(
						array(
							'label'      => esc_html__( 'Happy to help', 'wp-ulike' ),
							'link'       => 'https://wordpress.org/support/plugin/wp-ulike/reviews/#new-post',
							'color_name' => 'default',
							'dismiss'    => true,
							'expiration' => YEAR_IN_SECONDS * 10,
						),
						array(
							'label'      => esc_html__( 'Maybe later', 'wp-ulike' ),
							'type'       => 'skip',
							'color_name' => 'default',
							'expiration' => WEEK_IN_SECONDS * 2,
						),
						array(
							'label'      => esc_html__( 'Don\'t ask again', 'wp-ulike' ),
							'type'       => 'skip',
							'color_name' => 'default',
							'expiration' => YEAR_IN_SECONDS * 10,
						),
					),
				)
			);
		}
	}

	// Show discount notice for Pro users with invalid/expired/disabled licenses
	// Only show if user has entered a license key (don't show for users who haven't activated yet)
	if( defined( 'WP_ULIKE_PRO_VERSION' ) && class_exists( 'WP_Ulike_Pro_Validator' ) && class_exists( 'WP_Ulike_Pro_API' ) ){
		// Check if user has entered a license key
		$license_key = get_option( 'wp_ulike_pro_license_key', '' );

		// Only show notice if license key exists (user has tried to activate)
		if( ! empty( $license_key ) ){
			// Get license status using the validator class
			$license_status = WP_Ulike_Pro_Validator::get_license_status();

			// Show notice for users with invalid, expired, disabled, deactivated, or missing licenses.
			// Use validator constants — older Pro builds may omit STATUS_MISSING / STATUS_HTTP_ERROR.
			$invalid_license_statuses = [
				WP_Ulike_Pro_Validator::STATUS_INVALID,
				WP_Ulike_Pro_Validator::STATUS_EXPIRED,
				WP_Ulike_Pro_Validator::STATUS_DISABLED,
				WP_Ulike_Pro_Validator::STATUS_DEACTIVATED,
				WP_Ulike_Pro_Validator::STATUS_SITE_INACTIVE,
				WP_Ulike_Pro_Validator::STATUS_MISSING,
				WP_Ulike_Pro_Validator::STATUS_HTTP_ERROR,
			];

			// Show notice if license status is invalid, expired, or nulled
			if( $license_status !== false && $license_status !== null && in_array( $license_status, $invalid_license_statuses, true ) ){
				$status_message = esc_html__( 'Your license needs attention', 'wp-ulike' );

				if( $license_status === WP_Ulike_Pro_Validator::STATUS_EXPIRED ){
					$status_message = esc_html__( 'Your license has expired', 'wp-ulike' );
				} elseif( $license_status === WP_Ulike_Pro_Validator::STATUS_DISABLED ){
					$status_message = esc_html__( 'Your license has been disabled', 'wp-ulike' );
				} elseif( $license_status === WP_Ulike_Pro_Validator::STATUS_INVALID || $license_status === WP_Ulike_Pro_Validator::STATUS_MISSING ){
					$status_message = esc_html__( 'Your license needs attention', 'wp-ulike' );
				} elseif( $license_status === WP_Ulike_Pro_Validator::STATUS_HTTP_ERROR ){
					$status_message = esc_html__( 'Unable to verify your license', 'wp-ulike' );
				}

				$notice_list['wp_ulike_pro_license_discount'] = new wp_ulike_notices(
					array(
						'id'          => 'wp_ulike_pro_license_discount',
						'title'       => sprintf(
							/* translators: %s: discount percentage, for example 30%. */
							esc_html__( 'Special offer: save %s on WP ULike Pro', 'wp-ulike' ),
							'30%'
						),
						'description' => '<strong>' . $status_message . '</strong> ' . sprintf(
							/* translators: 1: coupon code, 2: discount percentage. */
							esc_html__( 'We noticed your license needs a quick update. Renew with code %1$s to save %2$s on premium features, updates, and support.', 'wp-ulike' ),
							'<code style="background: #fff3cd; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 13px; letter-spacing: 0.5px;">GET30OFF</code>',
							'30%'
						),
						'has_close'   => false,
						'skin'        => 'default',
						'buttons'     => array(
							array(
								'label'      => sprintf(
									/* translators: %s: discount percentage, for example 30%. */
									esc_html__( 'Claim %s discount', 'wp-ulike' ),
									'30%'
								),
								'link'       => add_query_arg(
									array(
										'utm_source'   => 'license-discount-notice',
										'utm_campaign' => '30off',
										'utm_medium'   => 'wp-dash',
										'discount'     => '30OFF',
									),
									WP_ULIKE_PLUGIN_URI . 'pricing/'
								),
								'color_name' => 'default',
							),
							array(
								'label'      => esc_html__( 'Maybe later', 'wp-ulike' ),
								'type'       => 'skip',
								'color_name' => 'info',
								'expiration' => WEEK_IN_SECONDS,
							),
						),
					)
				);
			}
		}
	}

    $notice_list = apply_filters( 'wp_ulike_admin_notices_instances', $notice_list );

    foreach ( $notice_list as $notice ) {
        if( $notice instanceof wp_ulike_notices ){
            $notice->render();
        }
    }
}
add_action( 'admin_notices', 'wp_ulike_notice_manager' );

/**
 * Tell the admin when guest votes arrive through a proxy that is not trusted.
 *
 * @return void
 */
function wp_ulike_untrusted_proxy_notice() {
	$screen = get_current_screen();
	if ( ! $screen || false === strpos( $screen->id, 'wp-ulike' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$invalid = WP_Ulike_Ip_Detector::get_invalid_trusted_proxies();
	if ( ! empty( $invalid ) ) {
		?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'WP ULike: some trusted proxy entries are ignored', 'wp-ulike' ); ?></strong>
			</p>
			<p>
				<?php
				/* translators: %s: comma-separated list of the ignored entries. */
				echo esc_html( sprintf( __( 'These entries in WP_ULIKE_TRUSTED_PROXIES are not an IP address or a valid range, so WP ULike skips them: %s. Use an address like 10.0.0.5 or a range like 10.0.0.0/8 (up to /32 for IPv4 and /128 for IPv6).', 'wp-ulike' ), implode( ', ', $invalid ) ) );
				?>
			</p>
		</div>
		<?php
	}

	$proxy = get_transient( 'wp_ulike_untrusted_proxy' );
	if ( ! $proxy || ! WP_Ulike_Ip_Detector::validate_ip( $proxy ) || WP_Ulike_Ip_Detector::is_trusted_proxy( $proxy ) ) {
		if ( get_transient( 'wp_ulike_untrusted_public_proxy' ) && ! WP_Ulike_Ip_Detector::get_trusted_proxies() ) {
			?>
			<div class="notice notice-warning">
				<p>
					<strong><?php esc_html_e( 'WP ULike: guest votes may come through a proxy or CDN', 'wp-ulike' ); ?></strong>
				</p>
				<p>
					<?php esc_html_e( 'Guest votes arrive with forwarded visitor addresses from a server WP ULike does not trust, so guests may share one vote. If your site uses a CDN, firewall, or proxy other than Cloudflare (such as Sucuri, Fastly, CloudFront, or Varnish), ask your host for its IP ranges and add them to wp-config.php, for example:', 'wp-ulike' ); ?>
				</p>
				<p><code>define( 'WP_ULIKE_TRUSTED_PROXIES', '203.0.113.0/24' );</code></p>
			</div>
			<?php
		}
		return;
	}

	$code = sprintf( "define( 'WP_ULIKE_TRUSTED_PROXIES', '%s' );", $proxy );
	?>
	<div class="notice notice-warning">
		<p>
			<strong><?php esc_html_e( 'WP ULike: guest votes come through a proxy', 'wp-ulike' ); ?></strong>
		</p>
		<p>
			<?php
			/* translators: %s: proxy IP address. */
			echo esc_html( sprintf( __( 'Guest votes reach your site through %s, so WP ULike cannot see each visitor\'s address and guests may share one vote. If this is your own server or load balancer, add this line to wp-config.php:', 'wp-ulike' ), $proxy ) );
			?>
		</p>
		<p><code><?php echo esc_html( $code ); ?></code></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'wp_ulike_untrusted_proxy_notice' );

/**
 * Register Go Pro submenu (free installs only).
 *
 * @return void
 */
function wp_ulike_register_go_pro_submenu() {
	if ( defined( 'WP_ULIKE_PRO_VERSION' ) ) {
		return;
	}

	add_submenu_page(
		'wp-ulike-settings',
		esc_html__( 'Go Pro', 'wp-ulike' ),
		esc_html__( 'Go Pro', 'wp-ulike' ),
		'manage_options',
		'wp-ulike-go-pro',
		'__return_null'
	);
}
add_action( 'admin_menu', 'wp_ulike_register_go_pro_submenu', 100 );

/**
 * Redirect Go Pro admin page to pricing (Elementor uses wp_redirect, not wp_safe_redirect).
 *
 * @return void
 */
function wp_ulike_go_pro_menu_redirect() {
	if ( defined( 'WP_ULIKE_PRO_VERSION' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( empty( $_GET['page'] ) || 'wp-ulike-go-pro' !== $_GET['page'] ) {
		return;
	}

	wp_redirect( add_query_arg(
		array(
			'utm_source'   => 'wp-menu',
			'utm_campaign' => 'gopro',
			'utm_medium'   => 'wp-dash',
		),
		WP_ULIKE_PLUGIN_URI . 'upgrade/'
	) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
	exit;
}
add_action( 'admin_init', 'wp_ulike_go_pro_menu_redirect' );

/**
 * Go Pro menu: open upgrade page in a new tab (same pattern as Elementor admin.js).
 *
 * @return void
 */
function wp_ulike_go_pro_submenu_scripts() {
	if ( defined( 'WP_ULIKE_PRO_VERSION' ) ) {
		return;
	}

	$upgrade_url = add_query_arg(
		array(
			'utm_source'   => 'wp-menu',
			'utm_campaign' => 'gopro',
			'utm_medium'   => 'wp-dash',
		),
		WP_ULIKE_PLUGIN_URI . 'upgrade/'
	);
	?>
	<script>
	(function () {
		var upgradeUrl = <?php echo wp_json_encode( $upgrade_url ); ?>;
		var links = document.querySelectorAll('#adminmenu a[href*="page=wp-ulike-go-pro"]');

		links.forEach(function (link) {
			link.setAttribute('target', '_blank');
			link.setAttribute('rel', 'noopener noreferrer');
			link.addEventListener('click', function (event) {
				event.preventDefault();
				window.open(upgradeUrl, '_blank', 'noopener,noreferrer');
			});
		});
	})();
	</script>
	<?php
}
add_action( 'admin_print_footer_scripts', 'wp_ulike_go_pro_submenu_scripts' );

/**
 * Disable admin notices
 * @param array $notice_list
 * @return array|null
 */
function wp_ulike_hide_admin_notifications( $notice_list ){
	$hide_admin_notice = wp_ulike_get_option( 'disable_admin_notice', false );
	return wp_ulike_is_true( $hide_admin_notice ) ? array() : $notice_list;
}
add_filter( 'wp_ulike_admin_notices_instances', 'wp_ulike_hide_admin_notifications', 20, 1 );

/**
 * Map legacy switcher 0/1 values to everyone/logged_in for the settings UI.
 *
 * @param array $values Stored settings.
 * @return array
 */
function wp_ulike_normalize_who_can_vote_setting( $values ) {
	if ( ! is_array( $values ) ) {
		return $values;
	}

	$groups = array( 'posts_group', 'comments_group', 'buddypress_group', 'bbpress_group' );

	foreach ( $groups as $group ) {
		if ( empty( $values[ $group ] ) || ! is_array( $values[ $group ] ) ) {
			continue;
		}

		if ( array_key_exists( 'enable_only_logged_in_users', $values[ $group ] ) ) {
			$raw = $values[ $group ]['enable_only_logged_in_users'];
			if ( 'everyone' !== $raw && 'logged_in' !== $raw ) {
				$values[ $group ]['enable_only_logged_in_users'] = wp_ulike_setting_repo::isLoginRequiredValue( $raw )
					? 'logged_in'
					: 'everyone';
			}
		}

		$requires_login = wp_ulike_setting_repo::isLoginRequiredValue(
			$values[ $group ]['enable_only_logged_in_users'] ?? false
		);

		// Historical default was a button + toast. Keep that on save if unset.
		if ( $requires_login && ! array_key_exists( 'logged_out_display_type', $values[ $group ] ) ) {
			$values[ $group ]['logged_out_display_type'] = 'button';
		}
	}

	return $values;
}
add_filter( 'wp_ulike_optiwich_values', 'wp_ulike_normalize_who_can_vote_setting' );


/**
 * Display custom column content
 *
 * @param   array  		$column
 * @param   integer  	$post_id
 *
 * @return  void
 */
function wp_ulike_manage_posts_custom_column( $column, $post_id ) {
    if ( $column === 'wp-ulike-thumbs-up' ){
		$is_distinct = wp_ulike_setting_repo::isDistinct('post');
		$post_id     = wp_ulike_get_the_id( $post_id );
        printf( '<span class="wp-ulike-counter-box">%d</span>', absint( wp_ulike_get_counter_value( $post_id, 'post', 'like', $is_distinct ) ) );
    }
}
add_action( 'manage_posts_custom_column' , 'wp_ulike_manage_posts_custom_column', 10, 2 );
add_action( 'manage_pages_custom_column' , 'wp_ulike_manage_posts_custom_column', 10, 2 );

/**
 * Add custom column to post list
 *
 * @param   array  $columns
 *
 * @return  array
 */
function wp_ulike_manage_posts_columns( $columns ) {
	// Get settings list
	$post_types = wp_ulike_get_option( 'enable_admin_posts_columns', array() );
	// Get current post type
	$current_post_type = isset( $_GET['post_type'] ) && sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) === 'page' ? 'page' : get_post_type( wp_ulike_get_the_id() );

	if( ! empty( $post_types ) && false !== $current_post_type ){
		if( in_array( $current_post_type, $post_types ) ){
			$columns = apply_filters( 'wp_ulike_manage_posts_columns', array_merge( $columns,
			array( 'wp-ulike-thumbs-up' => '<i class="dashicons dashicons-thumbs-up"></i> ' . esc_html__('Like','wp-ulike') ) ), $current_post_type );
			// add sortable columns
			add_filter( 'manage_edit-' . $current_post_type . '_sortable_columns', function( $columns ){
				$columns['wp-ulike-thumbs-up'] = 'likes';
				return $columns;
			} );
		}
    }

    return $columns;
}
add_filter( 'manage_posts_columns' , 'wp_ulike_manage_posts_columns', 10 );
add_filter( 'manage_pages_columns' , 'wp_ulike_manage_posts_columns', 10 );


/**
 * Manage the query of sortable columns
 *
 * @param object $query
 * @return void
 */
function wp_ulike_manage_sortable_columns_order( $query ) {
	if ( ! is_admin() ){
		return;
	}

	if ( ! empty( $query->query['orderby'] ) && 'likes' == $query->query['orderby'] ) {
		$post__in = wp_ulike_get_popular_items_ids(array(
			'rel_type' => $query->get('post_type'),
			'status'   => 'like',
			"order"    => $query->get('order'),
			"offset"   => $query->get('paged'),
			"limit"    => $query->get('posts_per_page')
		));

		$query->set( 'offset', 0 );
		$query->set( 'post__in', $post__in );
		$query->set( 'orderby', 'post__in' );
	}

	do_action( 'wp_ulike_manage_sortable_columns_order', $query );
}
add_action( 'pre_get_posts', 'wp_ulike_manage_sortable_columns_order', 10, 1 );

/**
 * Count founded posts on manage columns
 *
 * @param integer $found_posts
 * @param object $query
 * @return integer
 */
function wp_ulike_manage_columns_found_posts( $found_posts, $query ){
	if ( ! is_admin() ){
		return $found_posts;
	}

	if ( ! empty( $query->query['orderby'] ) && 'likes' == $query->query['orderby'] ) {
		$found_posts = wp_ulike_get_popular_items_total_number(array(
			"rel_type" => $query->get('post_type'),
			"status"   => 'like'
		));
	}

	return $found_posts;
}
add_filter( 'found_posts', 'wp_ulike_manage_columns_found_posts', 10, 2 );

/**
 * Add comment columns
 *
 * @param array $columns
 * @return array
 */
function wp_ulike_comment_columns( $columns ) {
	if( wp_ulike_get_option( 'comments_group|enable_admin_columns', false ) ){
		$columns['wp-ulike-thumbs-up'] = '<i class="dashicons dashicons-thumbs-up"></i> ' . esc_html__('Like','wp-ulike');
	}

	return $columns;
}
add_filter( 'manage_edit-comments_columns', 'wp_ulike_comment_columns' );

/**
 * Set sortable columns for comments
 *
 * @param array $columns
 * @return array
 */
function wp_ulike_comments_sortable_columns( $columns ) {
	if( wp_ulike_get_option( 'comments_group|enable_admin_columns', false ) ){
    	$columns['wp-ulike-thumbs-up'] = 'likes';
	}

    return $columns;
}
add_filter( 'manage_edit-comments_sortable_columns', 'wp_ulike_comments_sortable_columns' );

/**
 * Display column content for comment
 *
 * @param string $column
 * @param integer $comment_ID
 * @return void
 */
function wp_ulike_comment_column_content( $column, $comment_ID ) {
    if ( $column === 'wp-ulike-thumbs-up' ){
		$is_distinct = wp_ulike_setting_repo::isDistinct('comment');
        printf( '<span class="wp-ulike-counter-box">%d</span>', absint( wp_ulike_get_counter_value( $comment_ID, 'comment', 'like', $is_distinct ) ) );
    }
}
add_filter( 'manage_comments_custom_column', 'wp_ulike_comment_column_content', 10, 2 );

/**
 * Manage the query of sortable columns for comments
 *
 * @param object $query
 * @return void
 */
function wp_ulike_manage_comment_sortable_columns_order( $query ) {
	if ( ! is_admin() ){
		return;
	}

	if ( ! empty( $query->query_vars['orderby'] ) && 'likes' == $query->query_vars['orderby'] ) {
		$comment__in = wp_ulike_get_popular_items_ids(array(
			'type'     => 'comment',
			'status'   => 'like',
			"order"    => $query->query_vars['order'],
			"offset"   => $query->query_vars['paged'],
			"limit"    => $query->query_vars['number']
		));

		$query->query_vars['comment__in'] = $comment__in;
		$query->query_vars['orderby']     = 'comment__in';
	}

	do_action( 'wp_ulike_manage_comment_sortable_columns_order', $query );
}
add_action( 'pre_get_comments', 'wp_ulike_manage_comment_sortable_columns_order', 10, 1 );


/**
 * Ignore developer keys in a settings save once the new option holds them.
 *
 * The old copy in wp_ulike_settings is left as it was, so a rollback still
 * finds the values the site had at update time. Until the new option has a
 * key, the incoming value is kept.
 *
 * @param array $values Settings payload.
 * @return array
 */
function wp_ulike_strip_developer_from_settings( $values ) {
	if ( ! is_array( $values ) || ! class_exists( 'wp_ulike_developer_options' ) ) {
		return $values;
	}

	$stored = get_option( wp_ulike_developer_options::OPTION, array() );

	if ( ! is_array( $stored ) ) {
		return $values;
	}

	$legacy = get_option( 'wp_ulike_settings', array() );
	$legacy = is_array( $legacy ) ? $legacy : array();

	foreach ( wp_ulike_developer_options::keys() as $key ) {
		if ( ! array_key_exists( $key, $stored ) ) {
			continue;
		}
		if ( array_key_exists( $key, $legacy ) ) {
			$values[ $key ] = $legacy[ $key ];
		} else {
			unset( $values[ $key ] );
		}
	}

	return $values;
}
add_filter( 'wp_ulike_optiwich_save_values', 'wp_ulike_strip_developer_from_settings', 30 );

/**
 * Show developer options inside the customizer form without writing them
 * into the visual customizer option.
 *
 * @param array $values Customizer values.
 * @return array
 */
function wp_ulike_merge_developer_customizer_values( $values ) {
	if ( ! is_array( $values ) ) {
		$values = array();
	}

	if ( ! class_exists( 'wp_ulike_developer_options' ) ) {
		return $values;
	}

	return array_merge( $values, wp_ulike_developer_options::form_values() );
}
add_filter( 'wp_ulike_optiwich_customizer_values', 'wp_ulike_merge_developer_customizer_values' );

/**
 * Stores css content in custom css file when settings or customizer are saved
 * Always tries to generate the file regardless of user preference (for debugging/inspection)
 * User preference only controls the delivery method (file vs inline)
 *
 * @param array $values The saved values (not used but available)
 * @return boolean Returns true if the file is created and updated successfully, false on failure
 */
function wp_ulike_save_custom_css( $values = null ){
    $css_string = wp_ulike_get_custom_style();
    $css_string = wp_ulike_minify_css( $css_string );

    // An empty string is written too, so CSS the user removed cannot linger in the file.
    if ( wp_ulike_put_contents_dir( $css_string, 'custom.css' ) ) {
        // File created successfully - directory is writable
        update_option( 'wp_ulike_use_inline_custom_css' , 0 );
        return true;
    } else {
        // File creation failed - directory not writable, must use inline fallback
        update_option( 'wp_ulike_use_inline_custom_css' , 1 );
        return false;
    }
}
// Hook to save CSS file when settings are saved
add_action( 'wp_ulike_settings_saved', 'wp_ulike_save_custom_css', 15, 1 );

/**
 * Rebuild the generated stylesheet when the Customize switch changes.
 *
 * Sites that serve custom.css as a file keep serving the last generated copy
 * until something regenerates it. Without this, switching Customize off left
 * its styling on the front end until the next settings save -- and switching it
 * back on left the site un-styled for just as long.
 *
 * @param array $changed Feature keys whose state changed.
 * @return void
 */
function wp_ulike_rebuild_custom_css_on_feature_change( $changed ) {
    if ( is_array( $changed ) && in_array( 'customize', $changed, true ) ) {
        wp_ulike_save_custom_css();
    }
}
add_action( 'wp_ulike_features_saved', 'wp_ulike_rebuild_custom_css_on_feature_change', 15, 1 );
// Hook to save CSS file when customizer is saved
add_action( 'wp_ulike_customizer_saved', 'wp_ulike_save_custom_css', 15, 1 );
add_action( 'wp_ulike_backup_imported', 'wp_ulike_save_custom_css', 15 );

/**
 * Clear CSS generator cache when customizer is saved
 * This ensures cache is cleared AFTER new values are saved
 *
 * @param array $new_values Optional. New customizer values
 * @return void
 */
function wp_ulike_clear_css_generator_cache( $new_values = null ) {
	if ( class_exists( 'wp_ulike_css_generator' ) ) {
		$css_generator = new wp_ulike_css_generator();
		if ( method_exists( $css_generator, 'clear_cache' ) ) {
			$css_generator->clear_cache( $new_values );
		}
	}
}
// Hook to clear CSS cache when customizer is saved
add_action( 'wp_ulike_customizer_saved', 'wp_ulike_clear_css_generator_cache', 10, 1 );

/**
 * Auto-display option model (final):
 *
 * - Users see "Show Buttons On" (checked = button appears there).
 * - DB keeps posts_group|auto_display_filter as a hide-list for is_wp_ulike().
 * - No migration: if the key exists, invert it for the form; if missing, Singular only.
 * - Save writes a hide-list again (lossless for existing saved values).
 *
 * @param array $values Optiwich values.
 * @return array
 */
function wp_ulike_hydrate_auto_display_filter_for_ui( $values ) {
	if ( ! is_array( $values ) || ! class_exists( 'wp_ulike_setting_repo' ) ) {
		return $values;
	}

	if ( empty( $values['posts_group'] ) || ! is_array( $values['posts_group'] ) ) {
		$values['posts_group'] = array();
	}

	if ( isset( $values['posts_group']['auto_display_filter'] ) ) {
		// Existing site: stored hide-list → show-list for the form.
		$values['posts_group']['auto_display_filter'] = wp_ulike_setting_repo::convertHideFiltersToShowOn(
			(array) $values['posts_group']['auto_display_filter']
		);
	} else {
		// Never saved: product default (Singular).
		$values['posts_group']['auto_display_filter'] = wp_ulike_setting_repo::getAutoDisplayShowOnDefault();
	}

	// The switch must show the value the front end uses. A missing key is on
	// (older versions always hooked the_excerpt). Casting here also turns a
	// stored "false" into an off switch instead of a checked one.
	if ( ! array_key_exists( 'auto_display_on_excerpts', $values['posts_group'] ) ) {
		$values['posts_group']['auto_display_on_excerpts'] = true;
	} else {
		$values['posts_group']['auto_display_on_excerpts'] = wp_ulike_is_true( $values['posts_group']['auto_display_on_excerpts'] );
	}

	return $values;
}
add_filter( 'wp_ulike_optiwich_values', 'wp_ulike_hydrate_auto_display_filter_for_ui' );

/**
 * Show-list from the form → hide-list for DB.
 *
 * @param array $values Values about to be saved.
 * @return array
 */
function wp_ulike_sync_auto_display_filter_on_save( $values ) {
	if ( ! is_array( $values ) || empty( $values['posts_group'] ) || ! is_array( $values['posts_group'] ) ) {
		return $values;
	}

	if ( ! class_exists( 'wp_ulike_setting_repo' ) || ! isset( $values['posts_group']['auto_display_filter'] ) ) {
		return $values;
	}

	$values['posts_group']['auto_display_filter'] = wp_ulike_setting_repo::convertShowOnToHideFilters(
		(array) $values['posts_group']['auto_display_filter']
	);

	return $values;
}
add_filter( 'wp_ulike_optiwich_save_values', 'wp_ulike_sync_auto_display_filter_on_save' );
add_filter( 'wp_ulike_optiwich_save_values', 'wp_ulike_preserve_unsubmitted_settings', 20 );