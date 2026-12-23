<?php
/**
 * Class for our widget support
 * // @echo HEADER
 */

// no direct access allowed
if ( ! defined('ABSPATH') ) {
    die();
}

if ( ! class_exists( 'wp_ulike_widget' ) ) {

	class wp_ulike_widget extends WP_Widget {

		/**
		 * Constructor
		 */
		public function __construct() {
			parent::__construct(
				'wp_ulike',
				esc_html__('WP Ulike Widget', 'wp-ulike'),
				array( 'description' => esc_html__( 'An advanced widget that gives you all most liked records with different types', 'wp-ulike' ))
				);
		}

		/**
		 * Most Liked Posts Function
		 *
		 * @author       	Alimir
		 * @since           1.1
		 * @updated         2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function most_liked_posts( $args = array(), $result = '' ) {

			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 10,
				"profile_url" => '',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings = wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

			$posts = wp_ulike_get_most_liked_posts( $numberOf, '', 'post', $period );

			if( empty( $posts ) ){
				return $this->empty_message( $period );
			}

			foreach ($posts as $post) {
				// Check post title existence
				if( empty( $post->post_title ) ){
					continue;
				}

				$post_id = wp_ulike_get_the_id( $post->ID );

				$post_title = stripslashes($post->post_title);
				$permalink  = get_permalink( $post_id );
				$post_count = $this->get_counter_value($post_id, 'post', 'like', $period );

				$result .= sprintf(
					'%s %s<a href="%s">%s</a> %s %s',
					$before_item,
					$show_thumb ? $this->get_post_thumbnail( $post_id, $sizeOf ) : '',
					esc_url( $permalink ),
					esc_html( wp_trim_words( $post_title, $trim, '...' ) ),
					$show_count ? '<span class="wp_counter_span">' . wp_ulike_format_number( $post_count, 'like' ) . '</span>' : '',
					$after_item
				);
			}

			return $result;
		}

		/**
		 * Most Liked Comments Function
		 *
		 * @author       	Alimir
		 * @since           1.9
		 * @updated         2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function most_liked_comments( $args = array(), $result = '' ) {

			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 10,
				"profile_url" => '',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings 		= wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

			 $comments = wp_ulike_get_most_liked_comments( $numberOf, '', $period );

			if( empty( $comments ) ){
				return $this->empty_message( $period );
			}

			foreach ($comments as $comment) {
				if ( ! wp_ulike_is_public_comment( $comment ) ) {
					continue;
				}

				$comment_author      = stripslashes($comment->comment_author);
				$post_title          = get_the_title($comment->comment_post_ID);
				$comment_permalink   = get_comment_link($comment->comment_ID);
				$comment_likes_count = $this->get_counter_value($comment->comment_ID, 'comment', 'like', $period);

				$result .= sprintf(
					'%s %s <span class="comment-info"><span class="comment-author-link">%s</span> %s <a href="%s">%s</a></span> %s %s',
					$before_item,
					$show_thumb ? get_avatar( $comment->comment_author_email, $sizeOf ) : '',
					wp_ulike_encode_shortcode_brackets( esc_html( $comment_author ) ),
					esc_html__('on','wp-ulike'),
					esc_url( $comment_permalink ),
					esc_html( wp_trim_words( $post_title, $trim, '...' ) ),
					$show_count ? '<span class="wp_counter_span">' . wp_ulike_format_number( $comment_likes_count, 'like' ) . '</span>' : '',
					$after_item
				);
			}

			if ( '' === $result ) {
				return $this->empty_message( $period );
			}

			return $result;
		}

		/**
		 * Last Posts Liked By Current User
		 *
		 * @author       	Alimir
		 * @since           2.0
		 * @updated         2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function last_posts_liked_by_current_user( $args = array(), $result = '' ) {
			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 10,
				"profile_url" => '',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings = wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

			$currentUser = is_user_logged_in() ? get_current_user_id() : wp_ulike_generate_user_id( wp_ulike_get_user_ip() );
			$getPosts    = NULL;


			if( empty( $period ) || $period == 'all' ){
				$pinnedItems = wp_ulike_get_meta_data( $currentUser, 'user', 'post_status', true );
				// Exclude like status
				$pinnedItems = ! empty( $pinnedItems ) ? array_filter($pinnedItems, function($v, $k) {
					return $v == 'like';
				}, ARRAY_FILTER_USE_BOTH) : NULL;

				if( ! empty( $pinnedItems ) ){
					$getPosts = get_posts( array(
						'post_type'      => get_post_types_by_support( array(
							'title',
							'editor',
							'thumbnail'
						) ),
						'post_status'    => array( 'publish', 'inherit' ),
						'posts_per_page' => $numberOf,
						'post__in'       => array_reverse( array_keys( $pinnedItems ) ),
						'orderby'        => 'post__in'
					) );
				}

			} else {
				$getPosts = wp_ulike_get_most_liked_posts( $numberOf, '', 'post', $period, array( 'like' ), false, 1, $currentUser );
			}

			$result = '';

			if( ! empty( $getPosts ) ){
				ob_start();
				foreach ( $getPosts as $post ) :
					$post_id = wp_ulike_get_the_id( $post->ID );
					echo wp_kses_post( $before_item );
					?>
					<a href="<?php echo esc_url( get_the_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
				<?php
					echo $show_count ? '<span class="wp_counter_span">' . wp_kses_post( wp_ulike_format_number( $this->get_counter_value( $post_id, 'post', 'like', $period ), 'like' ) ) . '</span>' : '';
					echo wp_kses_post( $after_item );
				endforeach;
				$result = ob_get_clean();
			} else {
				$result = $before_item . wp_ulike_setting_repo::getUserNoLikesNotice() . $after_item;
			}

			return $result;
		}

		/**
		 * Most Liked Topics Function
		 *
		 * @author       	Alimir
		 * @since           2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function most_liked_topics( $args = array(), $result = '' ) {

			if( ! function_exists( 'is_bbpress' ) ) {
				return '<li>' . sprintf(
					/* translators: %s: Plugin name */
					esc_html__( '%s is Not Activated!', 'wp-ulike' ) ,
					esc_html__( 'bbPress', 'wp-ulike' )
				) .'</li>';
			}

			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 10,
				"profile_url" => '',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings 		= wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

			$posts = wp_ulike_get_most_liked_posts( $numberOf, array( 'topic', 'reply' ), 'topic', $period );

			if( empty( $posts ) ){
				return $this->empty_message( $period );
			}

			foreach ($posts as $post) {
				// Private, held and password-protected topics stay off the list
				if ( ! wp_ulike_is_item_viewable( $post->ID, 'topic', false ) ) {
					continue;
				}

				$post_title = function_exists('bbp_get_forum_title') ? bbp_get_forum_title( $post->ID ) : $post->post_title;
				$permalink  = 'topic' === get_post_type( $post->ID ) ? bbp_get_topic_permalink( $post->ID ) : bbp_get_reply_url( $post->ID );
				$post_count = $this->get_counter_value($post->ID, 'topic', 'like', $period);

				$result .= sprintf(
					'%s <a href="%s">%s</a> %s %s',
					$before_item,
					esc_url( $permalink ),
					esc_html( wp_trim_words( $post_title, $trim, '...' ) ),
					$show_count ? '<span class="wp_counter_span">' . wp_ulike_format_number( $post_count, 'like' ) . '</span>' : '',
					$after_item
				);
			}

			return $result;
		}

		/**
		 * Most Liked Activities Function
		 *
		 * @author       	Alimir
		 * @since           2.0
		 * @updated         2.4
		 * @updated         2.6 //added post counter value
		 * @return			String
		 */
		public function most_liked_activities( $args = array(), $result = '' ) {

			if( ! defined( 'BP_VERSION' ) ) {
				return '<li>' . sprintf(
					/* translators: %s: Plugin name */
					esc_html__( '%s is Not Activated!', 'wp-ulike' ) ,
					esc_html__( 'BuddyPress', 'wp-ulike' )
				) . '</li>';
			}

			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 18,
				"profile_url" => '',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings 		= wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

	        if ( is_multisite() ) {
	            $bp_prefix = 'base_prefix';
	        } else {
	            $bp_prefix = 'prefix';
			}

			$activities = wp_ulike_get_most_liked_activities( $numberOf, $period );

			if( empty( $activities ) ){
				return $this->empty_message( $period );
			}

			foreach ($activities as $activity) {
				// Activity from private groups and spam stay off the list
				if ( ! wp_ulike_is_item_viewable( $activity->id, 'activity', false ) ) {
					continue;
				}

				$activity_permalink = function_exists('bp_activity_get_permalink') ? bp_activity_get_permalink( $activity->id ) : '';
				$activity_action    = ! empty( $activity->content ) ? $activity->content : $activity->action;
				$post_count         = $this->get_counter_value( $activity->id, 'activity', 'like', $period );

				// Skip empty activities
				if( empty( $activity_action ) ){
					continue;
				}

				$result .= sprintf(
					'%s <a href="%s">%s</a> %s %s',
					$before_item,
					esc_url( $activity_permalink ),
					esc_html( wp_trim_words( $activity_action, $trim, '...' ) ),
					$show_count ? '<span class="wp_counter_span">'.wp_ulike_format_number( $post_count, 'like' ).'</span>' : '',
					$after_item
				);
			}

			return $result;
		}

		/**
		 * Most Liked Activities Function
		 *
		 * @author       	Alimir
		 * @since           1.2
		 * @updated         2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function most_liked_users( $args = array(), $result = '' ) {

			$defaults = array(
				"numberOf"    => 10,
				"period"      => 'all',
				"sizeOf"      => 32,
				"trim"        => 10,
				"profile_url" => 'bp',
				"show_count"  => true,
				"show_thumb"  => false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);
			// Parse args
			$settings 		= wp_parse_args( $args, $defaults );
			// Assign settings to variables explicitly
			$numberOf    = isset( $settings['numberOf'] ) ? $settings['numberOf'] : $defaults['numberOf'];
			$period      = isset( $settings['period'] ) ? $settings['period'] : $defaults['period'];
			$sizeOf      = isset( $settings['sizeOf'] ) ? $settings['sizeOf'] : $defaults['sizeOf'];
			$trim        = isset( $settings['trim'] ) ? $settings['trim'] : $defaults['trim'];
			$profile_url = isset( $settings['profile_url'] ) ? $settings['profile_url'] : $defaults['profile_url'];
			$show_count  = isset( $settings['show_count'] ) ? $settings['show_count'] : $defaults['show_count'];
			$show_thumb  = isset( $settings['show_thumb'] ) ? $settings['show_thumb'] : $defaults['show_thumb'];
			$before_item = isset( $settings['before_item'] ) ? $settings['before_item'] : $defaults['before_item'];
			$after_item  = isset( $settings['after_item'] ) ? $settings['after_item'] : $defaults['after_item'];

			$likers = wp_ulike_get_best_likers_info( $numberOf, $period );
			foreach ($likers as $liker) {
				$get_user_id        = stripslashes($liker->user_id);
				$get_user_info      = get_userdata($get_user_id);
				$get_likes_count    = $liker->SumUser;
				$return_profile_url = wp_ulike_get_user_profile_url( $liker->user_id, $profile_url );
				$return_profile_url = '' !== $return_profile_url ? $return_profile_url : '#';
				$echo_likes_count   = $show_count ? ' (' . absint( $get_likes_count ) . ' ' . esc_html( WP_Ulike_Texts::get( 'list_like', __( 'Like', 'wp-ulike' ) ) ) . ')' : '';

				if( ! empty( $get_user_info ) ){
					$result .= $before_item;
					$result .= '<a href="' . esc_url( $return_profile_url ) . '" class="user-tooltip" title="' . esc_attr( $get_user_info->display_name ) . esc_attr( $echo_likes_count ) . '">' . get_avatar( $get_user_info->user_email, $sizeOf, '' , 'avatar') . '</a>';
					$result .= $after_item;
				}
			}

			return $result;
		}

		/**
		 * Get The Post Thumbnail
		 *
		 * @author       	Alimir
		 * @since           2.3
		 * @return			String
		 */
		public function get_post_thumbnail( $id, $sizeOf ){
			$thumbnail = get_the_post_thumbnail( $id, array( $sizeOf, $sizeOf), array( 'class' => 'wp_ulike_thumbnail' ) );
			if($thumbnail != ''){
				return $thumbnail;
			} else {
				return '<img src="'.WP_ULIKE_ASSETS_URL.'/img/no-thumbnail.png" class="wp_ulike_thumbnail" alt="no-thumbnail" width="'.esc_attr($sizeOf).'"/>';
			}
		}

		/**
		 * Shown when a list has nothing in it, with the period in words.
		 *
		 * @param string|array $period Period of the list.
		 * @return string
		 */
		private function empty_message( $period ) {
			require_once WP_ULIKE_INC_DIR . '/blocks/top-content/class-top-content-renderer.php';

			$labels = wp_list_pluck( WP_Ulike_Top_Content_Renderer::get_period_presets(), 'label', 'value' );
			$label  = is_array( $period ) ? implode( ' - ', $period ) : ( isset( $labels[ $period ] ) ? $labels[ $period ] : $period );

			return '<li>' . wp_ulike_setting_repo::getNoResultsNotice( esc_html( $label ) ) . '</li>';
		}

		/**
		 * Get counter value
		 *
		 * @param integer $id
		 * @param string $slug
		 * @param string $status
		 * @param bool $is_distinct
		 * @return integer
		 */
		private function get_counter_value( $id, $slug, $status, $date_range = NULL ){
			$is_distinct = wp_ulike_setting_repo::isDistinct( $slug );
			return wp_ulike_get_counter_value( $id, $slug, $status, $is_distinct, $date_range );
		}

		/**
		 * Set Period
		 *
		 * @author       	Alimir
		 * @since           2.4
		 * @deprecated      4.8.3 Use wp_ulike_get_period_limit_sql() instead
		 * @return			String
		 */
	    public function period($period){
			// Deprecated: This method uses functions on columns which prevent index usage
			// Use wp_ulike_get_period_limit_sql() instead for optimized queries
			_deprecated_function( __METHOD__, '4.8.3', 'wp_ulike_get_period_limit_sql()' );
			
			// Return optimized version using the new function
			$period_limit = wp_ulike_get_period_limit_sql( $period );
			return $period_limit ? $period_limit : '';
	    }

		/**
		 * Display Widget
		 *
		 * @author       	Alimir
		 * @since           1.1
		 * @updated         2.3
		 * @updated         2.4
		 * @return			String
		 */
		public function widget( $args, $instance ) {
			// Set defaults and validate instance values
			$defaults = array(
				'title'       => '',
				'type'        => 'post',
				'style'       => 'simple',
				'count'       => 10,
				'period'      => 'all',
				'size'        => 32,
				'trim'        => 10,
				'profile_url' => 'bp',
				'show_count'  => false,
				'show_thumb'  => false
			);
			$instance = wp_parse_args( (array) $instance, $defaults );

			$title = apply_filters('widget_title', isset( $instance['title'] ) ? esc_html( $instance['title'] ) : '' );
			$type  = isset( $instance['type'] ) ? sanitize_text_field( $instance['type'] ) : 'post';
			$style = isset( $instance['style'] ) ? sanitize_text_field( $instance['style'] ) : 'simple';

			$settings = array(
				"numberOf"    => isset( $instance['count'] ) ? absint( $instance['count'] ) : 10,
				"period"      => isset( $instance['period'] ) ? sanitize_text_field( $instance['period'] ) : 'all',
				"sizeOf"      => isset( $instance['size'] ) ? absint( $instance['size'] ) : 32,
				"trim"        => isset( $instance['trim'] ) ? absint( $instance['trim'] ) : 10,
				"profile_url" => isset( $instance['profile_url'] ) ? sanitize_text_field( $instance['profile_url'] ) : 'bp',
				"show_count"  => isset( $instance['show_count'] ) ? (bool) $instance['show_count'] : false,
				"show_thumb"  => isset( $instance['show_thumb'] ) ? (bool) $instance['show_thumb'] : false,
				"before_item" => '<li>',
				"after_item"  => '</li>'
			);

			echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper markup from register_sidebar().

			if ( ! empty( $title ) ) {
				echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper markup from register_sidebar().
			}

			echo '<ul class="most_liked_' . esc_attr( $type ) . ' wp_ulike_style_' . esc_attr( $style ) . '">';
			if( $type == "post" ){
				$list_html = $this->most_liked_posts( $settings );
			} elseif( $type == "comment" ){
				$list_html = $this->most_liked_comments( $settings );
			} elseif( $type == "activity" ){
				$list_html = $this->most_liked_activities( $settings );
			} elseif( $type == "topic" ){
				$list_html = $this->most_liked_topics( $settings );
			} elseif( $type == "users" ){
				$list_html = $this->most_liked_users( $settings );
			} elseif( $type == "last_posts_liked" ){
				$list_html = $this->last_posts_liked_by_current_user( $settings );
			} else {
				$list_html = '';
			}

			// Legacy Widget blocks are rendered by do_blocks(), before do_shortcode().
			echo wp_ulike_encode_shortcode_brackets( $list_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- List markup built and escaped by the most_liked_*() methods.
			echo '</ul>';

			echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper markup from register_sidebar().
		}

		/**
		 * Widget Options
		 *
		 * @author       	Alimir
		 * @since           1.1
		 * @updated         2.3
		 * @updated         3.0
		 * @return			String
		 */
		public function form( $instance ) {
			//Set up some default widget settings.
			$defaults = array(
					'title'       => __('Most Liked', 'wp-ulike'),
					'count'       => 10,
					'size'        => 32,
					'trim'        => 10,
					'profile_url' => 'bp',
					'show_count'  => false,
					'show_thumb'  => false,
					'type'        => 'post',
					'style'       => 'simple',
					'period'      => 'all'
				);
			// Make instance array
			$instance = wp_parse_args( (array) $instance, $defaults );
			?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e('Title:', 'wp-ulike'); ?></label>
				<input id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $instance['title']); ?>" type="text">
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'type' ) ); ?>"><?php esc_html_e('Type:', 'wp-ulike'); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'type' ) ); ?>" style="width:100%;">
					<option value="post" <?php selected( $instance['type'], "post" ); ?>><?php esc_html_e('Most Liked Posts', 'wp-ulike'); ?></option>
					<option value="comment" <?php selected( $instance['type'], "comment" ); ?>><?php esc_html_e('Most Liked Comments', 'wp-ulike'); ?></option>
					<option value="activity" <?php selected( $instance['type'], "activity" ); ?>><?php esc_html_e('Most Liked Activities', 'wp-ulike'); ?></option>
					<option value="topic" <?php selected( $instance['type'], "topic" ); ?>><?php esc_html_e('Most Liked Topics', 'wp-ulike'); ?></option>
					<option value="users" <?php selected( $instance['type'], "users" ); ?>><?php esc_html_e('Most Liked Users', 'wp-ulike'); ?></option>
					<option value="last_posts_liked" <?php selected( $instance['type'], "last_posts_liked" ); ?>><?php esc_html_e('Last Posts Liked By User', 'wp-ulike'); ?></option>
				</select>
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e('Number of items to show:', 'wp-ulike'); ?></label>
				<input id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" class="tiny-text" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" value="<?php echo esc_attr( $instance['count'] ); ?>"  step="1" min="1" size="3" type="number">
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'period' ) ); ?>"><?php esc_html_e('Period:', 'wp-ulike'); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'period' ) ); ?>" style="width:100%;">
					<option value="all" <?php selected( $instance['period'], "all" ); ?>><?php esc_html_e( 'All time', 'wp-ulike' ); ?></option>
					<option value="year" <?php selected( $instance['period'], "year" ); ?>><?php esc_html_e( 'This year', 'wp-ulike' ); ?></option>
					<option value="month" <?php selected( $instance['period'], "month" ); ?>><?php esc_html_e( 'This month', 'wp-ulike' ); ?></option>
					<option value="week" <?php selected( $instance['period'], "week" ); ?>><?php esc_html_e( 'This week', 'wp-ulike' ); ?></option>
					<option value="yesterday" <?php selected( $instance['period'], "yesterday" ); ?>><?php esc_html_e('Yesterday', 'wp-ulike'); ?></option>
					<option value="today" <?php selected( $instance['period'], "today" ); ?>><?php esc_html_e('Today', 'wp-ulike'); ?></option>
				</select>
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e('Style', 'wp-ulike'); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>" style="width:100%;">
					<option value="simple" <?php selected( $instance['style'], "simple" ); ?>><?php esc_html_e('Simple', 'wp-ulike'); ?></option>
					<option value="love" <?php selected( $instance['style'], "love" ); ?>><?php esc_html_e('Heart', 'wp-ulike'); ?></option>
				</select>
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'trim' ) ); ?>"><?php esc_html_e('Title Trim (Length):', 'wp-ulike'); ?></label>
				<input id="<?php echo esc_attr( $this->get_field_id( 'trim' ) ); ?>" class="tiny-text" name="<?php echo esc_attr( $this->get_field_name( 'trim' ) ); ?>" value="<?php echo esc_attr( $instance['trim'] ); ?>"  step="1" min="1" size="3" type="number">
			</p>


			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'profile_url' ) ); ?>"><?php esc_html_e('Profile URL:', 'wp-ulike'); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'profile_url' ) ); ?>" style="width:100%;">
					<?php foreach ( wp_ulike_get_profile_choices() as $choice => $label ) : ?>
						<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $instance['profile_url'], $choice ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p>
				<input class="checkbox" type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_count' ) ); ?>" <?php if($instance['show_count'] == true) echo 'checked="checked"'; ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'show_count' ) ); ?>"><?php esc_html_e('Activate Like Counter', 'wp-ulike'); ?></label>
			</p>

			<p>
				<input class="checkbox" type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_thumb' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_thumb' ) ); ?>" <?php if($instance['show_thumb'] == true) echo 'checked="checked"'; ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'show_thumb' ) ); ?>"><?php esc_html_e('Activate Thumbnail/Avatar', 'wp-ulike'); ?></label>
			</p>

			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>"><?php esc_html_e('Thumbnail/Avatar size:', 'wp-ulike'); ?><small> (min. 8)</small></label>
				<input id="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>" class="tiny-text" name="<?php echo esc_attr( $this->get_field_name( 'size' ) ); ?>" value="<?php echo esc_attr( $instance['size'] ); ?>" step="1" min="8" size="3" type="number">
			</p>

			<?php
		}

		/**
		 * Widget Options Update
		 *
		 * @author       	Alimir
		 * @since           1.1
		 * @updated         2.3
		 * @updated         3.0
		 * @return			String
		 */
		public function update( $new_instance, $old_instance ) {
			$instance = $old_instance;

			// Sanitize text fields
			$instance['title']       = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
			$instance['type']        = isset( $new_instance['type'] ) ? sanitize_text_field( $new_instance['type'] ) : 'post';
			$instance['period']      = isset( $new_instance['period'] ) ? sanitize_text_field( $new_instance['period'] ) : 'all';
			$instance['style']       = isset( $new_instance['style'] ) ? sanitize_text_field( $new_instance['style'] ) : 'simple';
			$instance['profile_url'] = isset( $new_instance['profile_url'] ) ? sanitize_key( $new_instance['profile_url'] ) : 'author';

			// Sanitize numeric fields
			$instance['count'] = isset( $new_instance['count'] ) ? absint( $new_instance['count'] ) : 10;
			$instance['size'] = isset( $new_instance['size'] ) ? absint( $new_instance['size'] ) : 32;
			$instance['trim'] = isset( $new_instance['trim'] ) ? absint( $new_instance['trim'] ) : 10;

			// Ensure minimum values
			if ( $instance['count'] < 1 ) {
				$instance['count'] = 1;
			}
			if ( $instance['size'] < 8 ) {
				$instance['size'] = 8;
			}
			if ( $instance['trim'] < 1 ) {
				$instance['trim'] = 1;
			}

			// Sanitize boolean fields
			$instance['show_count']  = isset( $new_instance['show_count'] ) ? (bool) $new_instance['show_count'] : false;
			$instance['show_thumb']  = isset( $new_instance['show_thumb'] ) ? (bool) $new_instance['show_thumb'] : false;

			return $instance;
		}

	}
}