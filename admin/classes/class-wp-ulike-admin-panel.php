<?php
/**
 * Wp ULike Admin Panel
 * // @echo HEADER
*/

// no direct access allowed
if ( ! defined('ABSPATH') ) {
    die();
}

if ( ! class_exists( 'wp_ulike_admin_panel' ) ) {
    class wp_ulike_admin_panel{

        protected $option_domain = 'wp_ulike_settings';
        protected $sections_cache = null;

		/**
		 * __construct
		 */
		function __construct() {
            // No framework dependencies - just initialize
        }

        /**
         * Register setting sections
         * Returns array structure for API consumption
         *
         * @return array Sections structure
         */
        public function register_sections(){
            // Return cached sections if available
            if ( $this->sections_cache !== null ) {
                return $this->sections_cache;
            }

            do_action( 'wp_ulike_panel_sections_started' );

            $sections = array();

            /**
             * Configuration Section
             */
            $sections[] = array(
                'id'    => 'configuration',
                'title' => esc_html__( 'Configuration','wp-ulike'),
                'icon'  => 'cog-6-tooth',
            );

            // General
            $sections[] = array(
                'id'     => 'general',
                'parent' => 'configuration',
                'title'  => esc_html__( 'General','wp-ulike'),
                'icon'   => 'adjustments-horizontal',
                'fields' => apply_filters( 'wp_ulike_panel_general', array_merge( array(
                    array(
                        'id'      => 'enable_toast_notice',
                        'type'    => 'switcher',
                        'title'   => esc_html__('In-app Notifications', 'wp-ulike'),
                        'default' => true,
                        'desc'    => esc_html__('Show a brief confirmation message after users like/unlike.', 'wp-ulike')
                    ),
                    array(
                        'id'          => 'filter_toast_types',
                        'type'        => 'select',
                        'title'       => esc_html__( 'Disable Notifications On','wp-ulike' ),
                        'desc'        => esc_html__('Choose where notifications are disabled.', 'wp-ulike'),
                        'chosen'      => true,
                        'multiple'    => true,
                        'options'     => array(
                            'post'     => esc_html__('Posts', 'wp-ulike'),
                            'comment'  => esc_html__('Comments', 'wp-ulike'),
                            'activity' => esc_html__('Activities', 'wp-ulike'),
                            'topic'    => esc_html__('Topics', 'wp-ulike')
                        ),
                        'dependency'=> array( 'enable_toast_notice', '==', 'true' ),
                    ),
                    array(
                        'id'      => 'enable_kilobyte_format',
                        'type'    => 'switcher',
                        'title'   => esc_html__('Compact Counter (1k, 1.2k)', 'wp-ulike'),
                        'default' => false,
                        'desc'    => esc_html__('Show large like counts in a short format. Example: 1250 → 1.2k (applies at 1,000+).', 'wp-ulike')
                    ),
                    array(
                        'id'            => 'filter_counter_value',
                        'type'          => 'tabbed',
                        'desc'          => esc_html__( 'Add text before or after the counter value.', 'wp-ulike'),
                        'title'         => esc_html__( 'Counter Prefix & Suffix', 'wp-ulike'),
                        'tabs'          => array(
                            array(
                                'title'     => esc_html__('Prefix','wp-ulike'),
                                'fields'    => apply_filters( 'wp_ulike_filter_counter_options', array(
                                    array(
                                        'id'      => 'like_prefix',
                                        'type'    => 'text',
                                        'title'   => esc_html__('Like Prefix','wp-ulike'),
                                        'desc'    => esc_html__('Text shown before the count (e.g., "+" displays as "+125").', 'wp-ulike'),
                                        'default' => '+'
                                    ),
                                    array(
                                        'id'      => 'unlike_prefix',
                                        'type'    => 'text',
                                        'title'   => esc_html__('Unlike Prefix','wp-ulike'),
                                        'desc'    => esc_html__('Text shown before the count (e.g., "+" displays as "+125").', 'wp-ulike'),
                                        'default' => '+'
                                    ),
                                ), 'prefix' )
                            ),
                            array(
                                'title'     => esc_html__('Suffix','wp-ulike'),
                                'fields'    => apply_filters( 'wp_ulike_filter_counter_options', array(
                                    array(
                                        'id'      => 'like_postfix',
                                        'type'    => 'text',
                                        'title'   => esc_html__('Like Suffix','wp-ulike'),
                                        'desc'    => esc_html__('Text shown after the count (e.g., " likes" displays as "125 likes").', 'wp-ulike')
                                    ),
                                    array(
                                        'id'      => 'unlike_postfix',
                                        'type'    => 'text',
                                        'title'   => esc_html__('Unlike Suffix','wp-ulike'),
                                        'desc'    => esc_html__('Text shown after the count (e.g., " likes" displays as "125 likes").', 'wp-ulike')
                                    ),
                                ), 'postfix' )
                            ),
                        )
                    ),
                    array(
                        'id'    => 'enable_anonymise_ip',
                        'type'  => 'switcher',
                        'title' => esc_html__('Anonymize IP Addresses', 'wp-ulike'),
                        'desc'  => esc_html__('Mask part of each IP address so votes cannot be traced to individual users (last octet in IPv4, last 80 bits in IPv6).', 'wp-ulike')
                    ),
                    array(
                        'id'         => 'disable_ip_logging',
                        'type'       => 'switcher',
                        'title'      => esc_html__('Do Not Store IPs', 'wp-ulike'),
                        'desc'       => esc_html__('Stop saving user IP addresses in your database.', 'wp-ulike'),
                        'dependency' => array( 'enable_anonymise_ip', '==', 'true' ),
                    ),
                    array(
                        'id'    => 'cache_exist',
                        'type'  => 'switcher',
                        'title' => esc_html__('Site Uses Caching', 'wp-ulike'),
                        'desc'  => esc_html__('Turn this on if your site uses a caching plugin or service.', 'wp-ulike')
                    ),
                    array(
                        'id'          => 'disable_plugin_files',
                        'type'        => 'select',
                        'title'       => esc_html__( 'Disable Assets On','wp-ulike' ),
                        'desc'        => esc_html__('Prevent loading WP ULike CSS/JS on selected page types.', 'wp-ulike'),
                        'chosen'      => true,
                        'multiple'    => true,
                        'options'     => array(
                            'home'        => esc_html__('Home', 'wp-ulike'),
                            'single'      => esc_html__('Singular', 'wp-ulike'),
                            'archive'     => esc_html__('Archives', 'wp-ulike'),
                            'category'    => esc_html__('Categories', 'wp-ulike'),
                            'search'      => esc_html__('Search Results', 'wp-ulike'),
                            'tag'         => esc_html__('Tags', 'wp-ulike'),
                            'author'      => esc_html__('Author Page', 'wp-ulike'),
                            'buddypress'  => esc_html__('BuddyPress Pages', 'wp-ulike'),
                            'bbpress'     => esc_html__('bbPress Pages', 'wp-ulike'),
                            'woocommerce' => esc_html__('WooCommerce Pages', 'wp-ulike')
                        )
                    ),
                    array(
                        'id'    => 'disable_admin_notice',
                        'type'  => 'switcher',
                        'title' => esc_html__('Hide Plugin Admin Notices', 'wp-ulike'),
                        'desc'  => esc_html__('Hide WP ULike admin notices everywhere, including WP ULike screens.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'enable_hub',
                        'type'    => 'switcher',
                        'title'   => esc_html__('ULike Hub', 'wp-ulike'),
                        'desc'    => esc_html__('Adds the WP ULike icon to the admin bar, with a count of new votes, the latest activity, and a helpful tip. Only people who can see Statistics see it.', 'wp-ulike'),
                        'default' => true,
                    ),
                    array(
                        'id'         => 'enable_hub_news',
                        'type'       => 'switcher',
                        'title'      => esc_html__('WP ULike News in the Hub', 'wp-ulike'),
                        'desc'       => esc_html__('Shows short messages from the WP ULike team in the Hub, such as new features and offers. Twice a day your site downloads them from wpulike.com; nothing about your site is sent. Turn off to stop the download.', 'wp-ulike'),
                        'default'    => true,
                        'dependency' => array( 'enable_hub', '==', 'true' ),
                    ),
                    array(
                        'id'      => 'weekly_summary',
                        'type'    => 'switcher',
                        'title'   => esc_html__( 'Weekly Email Summary', 'wp-ulike' ),
                        'desc'    => esc_html__( 'Get one short email every Monday with last week\'s likes and your most liked posts. Nothing is sent until you turn this on.', 'wp-ulike' ),
                        'default' => false,
                    ),
                    array(
                        'id'          => 'weekly_summary_to',
                        'type'        => 'text',
                        'title'       => esc_html__( 'Send Summary To', 'wp-ulike' ),
                        'desc'        => sprintf(
                            /* translators: %s: link text */
                            '%1$s <a href="%2$s">%3$s</a>',
                            esc_html__( 'Separate addresses with commas. Leave empty to use the site admin email.', 'wp-ulike' ),
                            esc_url( WP_Ulike_Weekly_Summary::test_url() ),
                            esc_html__( 'Send a test now', 'wp-ulike' )
                        ),
                        'dependency'  => array( 'weekly_summary', '==', 'true' ),
                    ),
                    array(
                        'id'         => 'weekly_summary_ai',
                        'type'       => 'switcher',
                        'title'      => esc_html__( 'Write It With AI', 'wp-ulike' ),
                        'desc'       => esc_html__( 'Lets the AI provider you connected in WordPress write the opening sentence. Only last week\'s totals and the titles of your public posts are sent to it, never visitor details. Off by default.', 'wp-ulike' ),
                        'default'    => false,
                        'dependency' => array( 'weekly_summary', '==', 'true' ),
                    ),
                    array(
                        'id'          => 'ai_model',
                        'type'        => 'text',
                        'title'       => esc_html__( 'Preferred AI Model', 'wp-ulike' ),
                        'desc'        => esc_html__( 'Optional. Leave empty to let WordPress choose. Enter a model name if your provider\'s default model is not available, for example gemini-flash-lite-latest.', 'wp-ulike' ),
                        'placeholder' => esc_html__( 'Model name', 'wp-ulike' ),
                    ),
                    array(
                        'id'          => 'enable_admin_posts_columns',
                        'type'        => 'select',
                        'title'       => esc_html__( 'Show Admin Columns','wp-ulike' ),
                        'desc'        => esc_html__('Add a likes counter column to the admin list.', 'wp-ulike'),
                        'chosen'      => true,
                        'multiple'    => true,
                        'options'     => 'post_types'
                    ),
                    array(
                        'id'          => 'blacklist_integration',
                        'type'        => 'select',
                        'title'       => esc_html__( 'Blacklist','wp-ulike'),
                        'options'     => array(
                            'default'  => esc_html__('Use the WP Ulike Blacklist', 'wp-ulike'),
                            'comments' => esc_html__('Use the WordPress Disallowed Comment Keys', 'wp-ulike')
                        ),
                        'default'     => 'default',
                        'desc'        => sprintf(
                            /* translators: %s: Link to options-discussion.php */
                            esc_html__('Choose which blacklist to use for voting. The %s setting is available on the WordPress Discussion Settings page.', 'wp-ulike'),
                            '<a href="'.admin_url('options-discussion.php').'">'.esc_html__('Disallowed Comment Keys', 'wp-ulike').'</a>'
                        )
                    ),
                    array(
                        'id'         => 'blacklist_entries',
                        'type'       => 'textarea',
                        'title'      => esc_html__( 'Blacklist Entries', 'wp-ulike'),
                        'desc'       => esc_html__('Enter one IP address per line. Votes from matching IPs will be rejected.', 'wp-ulike'),
                        'dependency' => array( 'blacklist_integration', 'any', 'default' )
                    )
                ), $this->get_legacy_integration_fields() ) )
            );

            // Get all content options
            $get_content_options = apply_filters( 'wp_ulike_panel_content_options', $this->get_content_options() );
            $get_content_fields  = array();

            // Generate posts fields
            $get_content_fields['posts']    = $get_content_options;

            if( wp_ulike_is_wpml_active() ){
                $get_content_fields['posts']['enable_wpml_synchronization'] = array(
                    'id'    => 'enable_wpml_synchronization',
                    'type'  => 'switcher',
                    'title' => esc_html__('Enable WPML Synchronization', 'wp-ulike'),
                    'desc'  => esc_html__('Sync likes for translated post types when using the WPML plugin.', 'wp-ulike')
                );
            }


            // Generate comment fields
            $get_content_fields['comments'] = $get_content_options;
            unset( $get_content_fields['comments']['auto_display_on_excerpts'] );
            unset( $get_content_fields['comments']['auto_display_filter'] );
            unset( $get_content_fields['comments']['auto_display_filter_post_types'] );
            $get_content_fields['comments'] = wp_ulike_array_insert_after(
                $get_content_fields['comments'],
                'auto_display_position',
                array(
                    'enable_admin_columns' => array(
                        'id'         => 'enable_admin_columns',
                        'type'       => 'switcher',
                        'title'      => esc_html__('Show Admin Columns', 'wp-ulike'),
                        'desc'       => esc_html__('Add a likes counter column to the admin list.', 'wp-ulike')
                    ),
                )
            );

            // Generate buddypress fields (only if plugin is active)
            $buddypress_options = array();
            if ( function_exists('is_buddypress') ) {
                $get_content_fields['buddypress'] = $get_content_options;
                unset( $get_content_fields['buddypress']['auto_display_on_excerpts'] );
                unset( $get_content_fields['buddypress']['auto_display_filter'] );
                unset( $get_content_fields['buddypress']['auto_display_filter_post_types'] );
                $get_content_fields['buddypress']['auto_display_position']['options'] = array(
                    'content' => esc_html__('Activity Content', 'wp-ulike'),
                    'meta'    => esc_html__('Activity Meta', 'wp-ulike')
                );
                $get_content_fields['buddypress']['auto_display_position']['default'] = 'content';
                $get_content_fields['buddypress']['enable_comments'] = array(
                    'id'         => 'enable_comments',
                    'type'       => 'switcher',
                    'title'      => esc_html__('Enable Activity Comment Likes', 'wp-ulike'),
                    'desc'       => esc_html__('Allow liking BuddyPress comments in the activity stream.', 'wp-ulike')
                );
                $get_content_fields['buddypress']['heading_community'] = array(
                    'id'      => 'heading_community',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Community', 'wp-ulike' ),
                );
                $get_content_fields['buddypress']['enable_add_bp_activity'] = array(
                    'id'         => 'enable_add_bp_activity',
                    'type'       => 'switcher',
                    'title'      => esc_html__('Add Activity Entries for Likes', 'wp-ulike'),
                    'desc'       => esc_html__('Create a BuddyPress activity item when someone likes content.', 'wp-ulike'),
                );
                $get_content_fields['buddypress']['posts_notification_template'] = array(
                    'id'       => 'posts_notification_template',
                    'type'     => 'code_editor',
                    'settings' => array(
                        'theme' => 'shadowfox',
                        'mode'  => 'htmlmixed',
                    ),
                    'default'  => '<strong>%POST_LIKER%</strong> liked <a href="%POST_PERMALINK%" title="%POST_TITLE%">%POST_TITLE%</a>. (So far, This post has <span class="badge">%POST_COUNT%</span> likes)',
                    'title'    => esc_html__('Post Activity Text', 'wp-ulike'),
                    'desc'     => esc_html__('Allowed Variables:', 'wp-ulike') . ' <code>%POST_LIKER%</code> , <code>%POST_PERMALINK%</code> , <code>%POST_COUNT%</code> , <code>%POST_TITLE%</code>',
                    'dependency'=> array( 'enable_add_bp_activity', '==', 'true' ),
                );
                $get_content_fields['buddypress']['comments_notification_template'] = array(
                    'id'       => 'comments_notification_template',
                    'type'     => 'code_editor',
                    'settings' => array(
                        'theme' => 'shadowfox',
                        'mode'  => 'htmlmixed',
                    ),
                    'default'  => '<strong>%COMMENT_LIKER%</strong> liked <strong>%COMMENT_AUTHOR%</strong> comment. (So far, %COMMENT_AUTHOR% has <span class="badge">%COMMENT_COUNT%</span> likes for this comment)',
                    'title'    => esc_html__('Comment Activity Text', 'wp-ulike'),
                    'desc'     => esc_html__('Allowed Variables:', 'wp-ulike') . ' <code>%COMMENT_LIKER%</code> , <code>%COMMENT_AUTHOR%</code> , <code>%COMMENT_COUNT%</code>, <code>%COMMENT_PERMALINK%</code>',
                    'dependency'=> array( 'enable_add_bp_activity', '==', 'true' ),
                );
                $get_content_fields['buddypress']['enable_add_notification'] = array(
                    'id'         => 'enable_add_notification',
                    'type'       => 'switcher',
                    'title'      => esc_html__('Enable User Notifications', 'wp-ulike'),
                    'desc'       => esc_html__('Send a notification when your content receives a like.', 'wp-ulike'),
                );
                $get_content_fields['buddypress']['filter_user_notification_types'] = array(
                    'id'          => 'filter_user_notification_types',
                    'type'        => 'select',
                    'title'       => esc_html__( 'Disable Notifications On','wp-ulike' ),
                    'desc'        => esc_html__('Choose where notifications are disabled.', 'wp-ulike'),
                    'chosen'      => true,
                    'multiple'    => true,
                    'options'     => array(
                        'post'     => esc_html__('Posts', 'wp-ulike'),
                        'comment'  => esc_html__('Comments', 'wp-ulike'),
                        'activity' => esc_html__('Activities', 'wp-ulike'),
                        'topic'    => esc_html__('Topics', 'wp-ulike')
                    ),
                    'dependency'=> array( 'enable_add_notification', '==', 'true' ),
                );
                $buddypress_options = array_values(
                    $this->sort_content_type_fields(
                        apply_filters( 'wp_ulike_panel_buddypress_type_options', $get_content_fields['buddypress'] )
                    )
                );
            }

            // Generate bbPress fields (only if plugin is active)
            $bbPress_options = array();
            if ( function_exists('is_bbpress') ) {
                $get_content_fields['bbpress'] = $get_content_options;
                unset( $get_content_fields['bbpress']['auto_display_on_excerpts'] );
                unset( $get_content_fields['bbpress']['auto_display_filter'] );
                unset( $get_content_fields['bbpress']['auto_display_filter_post_types'] );
                $bbPress_options = array_values(
                    $this->sort_content_type_fields(
                        apply_filters( 'wp_ulike_panel_bbpress_type_options', $get_content_fields['bbpress'] )
                    )
                );
            }

            // Content Groups
            $content_types_fields = array(
                // Posts
                array(
                    'id'         => 'posts_group',
                    'type'       => 'fieldset',
                    'title'      => esc_html__( 'Posts', 'wp-ulike' ),
                    'fields'     => array_values(
                        $this->sort_content_type_fields(
                            apply_filters( 'wp_ulike_panel_post_type_options', $get_content_fields['posts'] )
                        )
                    ),
                    'sanitize'   => 'wp_ulike_sanitize_multiple_select',
                    'display_as' => 'section' // Mark as section menu
                ),
                // Comments
                array(
                    'id'         => 'comments_group',
                    'type'       => 'fieldset',
                    'title'      => esc_html__( 'Comments', 'wp-ulike' ),
                    'fields'     => array_values(
                        $this->sort_content_type_fields(
                            apply_filters( 'wp_ulike_panel_comment_type_options', $get_content_fields['comments'] )
                        )
                    ),
                    'display_as' => 'section' // Mark as section menu
                ),
            );

            // Only add BuddyPress if plugin is active
            if ( function_exists('is_buddypress') ) {
                $content_types_fields[] = array(
                    'id'         => 'buddypress_group',
                    'type'       => 'fieldset',
                    'title'      => esc_html__( 'BuddyPress', 'wp-ulike' ),
                    'fields'     => $buddypress_options,
                    'display_as' => 'section' // Mark as section menu
                );
            }

            // Only add bbPress if plugin is active
            if ( function_exists('is_bbpress') ) {
                $content_types_fields[] = array(
                    'id'         => 'bbpress_group',
                    'type'       => 'fieldset',
                    'title'      => esc_html__( 'bbPress', 'wp-ulike' ),
                    'fields'     => $bbPress_options,
                    'display_as' => 'section' // Mark as section menu
                );
            }

            $sections[] = array(
                'id'     => 'content-types',
                'parent' => 'configuration',
                'title'  => esc_html__( 'Content Types','wp-ulike'),
                'icon'   => 'squares-2x2',
                'fields' => $content_types_fields
            );

            // Pro: keep real settings tabs. Free: one teaser page after enough likes.
            $is_pro_active     = defined( 'WP_ULIKE_PRO_VERSION' );
            $show_pro_sections = $is_pro_active || wp_ulike_should_show_pro_upsells();

            if ( $is_pro_active ) {
                if ( wp_ulike_is_feature_enabled( 'profiles' ) ) {
                    $sections[] = array(
                        'id'     => 'profiles',
                        'parent' => 'configuration',
                        'title'  => esc_html__( 'Profiles','wp-ulike'),
                        'icon'   => 'user',
                        'is_pro' => true,
                        'fields' => apply_filters( 'wp_ulike_panel_profiles', $this->get_pro_lock_field( 'profiles' ) )
                    );
                }

                if ( wp_ulike_is_feature_enabled( 'login_signup' ) ) {
                    $sections[] = array(
                        'id'     => 'login-signup',
                        'parent' => 'configuration',
                        'title'  => esc_html__( 'Login & Signup','wp-ulike'),
                        'icon'   => 'key',
                        'is_pro' => true,
                        'fields' => apply_filters( 'wp_ulike_panel_forms', $this->get_pro_lock_field( 'forms' ) )
                    );
                }

                if ( wp_ulike_is_feature_enabled( 'social_logins' ) ) {
                    $sections[] = array(
                        'id'     => 'social-logins',
                        'parent' => 'configuration',
                        'title'  => esc_html__( 'Social Logins','wp-ulike'),
                        'icon'   => 'user-group',
                        'is_pro' => true,
                        'fields' => apply_filters( 'wp_ulike_panel_social_logins', $this->get_pro_lock_field( 'social_logins' ) )
                    );
                }

                if ( wp_ulike_is_feature_enabled( 'share_buttons' ) ) {
                    $sections[] = array(
                        'id'     => 'share-buttons',
                        'parent' => 'configuration',
                        'title'  => esc_html__( 'Share Buttons','wp-ulike'),
                        'icon'   => 'share',
                        'is_pro' => true,
                        'fields' => apply_filters( 'wp_ulike_panel_share_buttons', $this->get_pro_lock_field( 'share_buttons' ) )
                    );
                }
            } elseif ( $show_pro_sections ) {
                $sections[] = array(
                    'id'     => 'pro-features',
                    'parent' => 'configuration',
                    'title'  => esc_html__( 'Pro Features','wp-ulike'),
                    'icon'   => 'star',
                    'is_pro' => true,
                    'fields' => array_merge(
                        $this->get_pro_lock_field( 'profiles' ),
                        $this->get_pro_lock_field( 'forms' ),
                        $this->get_pro_lock_field( 'social_logins' ),
                        $this->get_pro_lock_field( 'share_buttons' ),
                        $this->get_pro_lock_field( 'emails' )
                    ),
                );
            }

            /**
             * Translations Section
             */
            $sections[] = array(
                'id'    => 'translations',
                'title' => esc_html__( 'Translations','wp-ulike'),
                'icon'  => 'language',
            );

            $sections[] = array(
                'id'            => 'strings',
                'title'         => esc_html__( 'Strings','wp-ulike'),
                'parent'        => 'translations',
                'icon'          => 'document-text',
                'field_browser' => true,
                'fields'        => apply_filters( 'wp_ulike_panel_translations', array(
                    array(
                        'id'      => 'heading_vote_notices',
                        'type'    => 'heading',
                        'content' => esc_html__( 'Vote Notices', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'validate_notice',
                        'type'    => 'text',
                        'default' => __( 'Your vote cannot be submitted at this time.','wp-ulike'),
                        'title'   => esc_html__( 'Validation Notice Message', 'wp-ulike'),
                        'desc'    => esc_html__( 'Message shown when a vote cannot be processed due to validation errors.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'already_registered_notice',
                        'type'    => 'text',
                        'default' => __( 'You have already registered a vote.','wp-ulike'),
                        'title'   => esc_html__( 'Already Voted Message', 'wp-ulike'),
                        'desc'    => esc_html__( 'Message shown when a user tries to vote again after already voting.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'login_required_notice',
                        'type'    => 'text',
                        'default' => __( 'You Should Login To Submit Your Like','wp-ulike'),
                        'title'   => esc_html__( 'Login Required Message', 'wp-ulike'),
                        'desc'    => esc_html__( 'Message shown to visitors who need to log in before they can vote.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'like_notice',
                        'type'    => 'text',
                        'default' => __('Thanks! You Liked This.','wp-ulike'),
                        'title'   => esc_html__( 'Liked Notice Message', 'wp-ulike'),
                        'desc'    => esc_html__( 'Confirmation message shown after a user successfully likes content.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'unlike_notice',
                        'type'    => 'text',
                        'default' => __('Sorry! You unliked this.','wp-ulike'),
                        'title'   => esc_html__( 'Unliked Notice Message', 'wp-ulike'),
                        'desc'    => esc_html__( 'Confirmation message shown after a user removes their like.', 'wp-ulike')
                    ),
                    array(
                        'id'      => 'ajax_error_notice',
                        'type'    => 'text',
                        'default' => __( 'Could not save your vote. Please refresh the page and try again.', 'wp-ulike' ),
                        'title'   => esc_html__( 'Connection Error Message', 'wp-ulike' ),
                        'desc'    => esc_html__( 'Message shown when a vote cannot be saved due to a network or server error.', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'heading_widgets_lists',
                        'type'    => 'heading',
                        'content' => esc_html__( 'Widgets & Lists', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'no_results_notice',
                        'type'    => 'text',
                        'default' => /* translators: %s: period name, for example This week. */ __( 'No results were found in "%s" period', 'wp-ulike' ),
                        'title'   => esc_html__( 'No Results Message', 'wp-ulike' ),
                        'desc'    => /* translators: %s: the literal placeholder %s, shown as-is. */ esc_html__( 'Empty state for Top List and widgets. Use %s for the selected period.', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'user_no_likes_notice',
                        'type'    => 'text',
                        'default' => __( 'you haven\'t liked any post yet!', 'wp-ulike' ),
                        'title'   => esc_html__( 'User Has No Likes Message', 'wp-ulike' ),
                        'desc'    => esc_html__( 'Message shown in the widget when the current user has not liked any posts yet.', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'heading_buddypress',
                        'type'    => 'heading',
                        'content' => esc_html__( 'BuddyPress', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'bp_multiple_likes_notice',
                        'type'    => 'text',
                        'default' => /* translators: 1: number of likes, 2: content type, for example Posts. */ __( 'You have %1$d new %2$s likes', 'wp-ulike' ),
                        'title'   => esc_html__( 'BuddyPress Multiple Likes Notification', 'wp-ulike' ),
                        'desc'    => /* translators: 1 and 2: literal placeholders, shown as-is. */ esc_html__( 'Use %1$d for the count and %2$s for the content type (e.g. Posts).', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'bp_single_like_notice',
                        'type'    => 'text',
                        'default' => /* translators: 1: user name, 2: content type. */ __( '%1$s liked one of your %2$s', 'wp-ulike' ),
                        'title'   => esc_html__( 'BuddyPress Single Like Notification', 'wp-ulike' ),
                        'desc'    => /* translators: 1 and 2: literal placeholders, shown as-is. */ esc_html__( 'Use %1$s for the user name and %2$s for the content type.', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'heading_ultimate_member',
                        'type'    => 'heading',
                        'content' => esc_html__( 'Ultimate Member', 'wp-ulike' ),
                    ),
                    array(
                        'id'      => 'um_no_likes_notice',
                        'type'    => 'text',
                        'default' => __( 'This user has not made any likes.', 'wp-ulike' ),
                        'title'   => esc_html__( 'Ultimate Member No Likes Message', 'wp-ulike' ),
                        'desc'    => esc_html__( 'Empty state shown on Ultimate Member profile like tabs.', 'wp-ulike' ),
                    ),
                ) ),
            );

            // Emails (Pro) — free teasers live on the single Pro Features page.
            if ( $is_pro_active && wp_ulike_is_feature_enabled( 'login_signup' ) ) {
                $sections[] = array(
                    'id'     => 'emails',
                    'parent' => 'translations',
                    'title'  => esc_html__( 'Emails','wp-ulike'),
                    'icon'   => 'envelope',
                    'is_pro' => true,
                    'fields' => apply_filters( 'wp_ulike_panel_emails', $this->get_pro_lock_field( 'emails' ) )
                );
            }

            do_action( 'wp_ulike_panel_sections_ended' );

            $sections = $this->sort_configuration_child_sections( $sections );

            // Cache sections
            $this->sections_cache = $sections;

            return $sections;
        }

        /**
         * Generate general content options
         *
         * @return void
         */
        public function get_content_options(){
            return array(
                'heading_who_can_vote' => array(
                    'id'      => 'heading_who_can_vote',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Who can vote', 'wp-ulike' ),
                ),
                'enable_only_logged_in_users' => array(
                    'id'      => 'enable_only_logged_in_users',
                    'type'    => 'button_set',
                    'default' => 'everyone',
                    'title'   => esc_html__( 'Who Can Vote', 'wp-ulike' ),
                    'desc'    => defined( 'WP_ULIKE_PRO_VERSION' )
                        ? esc_html__( 'Everyone (default): visitors vote with one click, no account needed. Logged-in only: guests see a login popup. Set this separately for each content type.', 'wp-ulike' )
                        : esc_html__( 'Everyone (default): visitors vote with one click, no account needed. Logged-in only: guests see a login prompt. Set this separately for each content type.', 'wp-ulike' ),
                    'options' => array(
                        'everyone'  => esc_html__( 'Everyone', 'wp-ulike' ),
                        'logged_in' => esc_html__( 'Logged-in users only', 'wp-ulike' ),
                    ),
                ),
                'logged_out_display_type' => array(
                    'id'         => 'logged_out_display_type',
                    'type'       => 'button_set',
                    'title'      => esc_html__( 'What Guests See', 'wp-ulike' ),
                    'desc'       => esc_html__( 'Login prompt (recommended): show a message with a login link. Button: show the like button; clicking it asks them to log in.', 'wp-ulike' ),
                    'options'    => array(
                        'alert'  => esc_html__( 'Login prompt', 'wp-ulike' ),
                        'button' => esc_html__( 'Button (asks on click)', 'wp-ulike' ),
                    ),
                    'default'    => 'alert',
                    'dependency' => array( 'enable_only_logged_in_users', '==', 'logged_in' ),
                ),
                'login_template' => array(
                    'id'       => 'login_template',
                    'type'     => 'code_editor',
                    'desc'     => esc_html__( 'Allowed Variables:', 'wp-ulike' ) . ' <code>%CURRENT_PAGE_URL%</code>',
                    'settings' => array(
                        'theme' => 'shadowfox',
                        'mode'  => 'htmlmixed',
                    ),
                    'default'  => sprintf(
                        '<p class="alert alert-info fade in" role="alert">%s<a href="%s">%s</a></p>',
                        esc_html__( 'You need to login in order to like this post: ', 'wp-ulike' ),
                        wp_login_url(),
                        esc_html__( 'click here', 'wp-ulike' )
                    ),
                    'title'      => esc_html__( 'Custom HTML Template', 'wp-ulike' ),
                    'dependency' => array( 'logged_out_display_type|enable_only_logged_in_users', '==|==', 'alert|logged_in' ),
                ),
                'heading_vote_rules' => array(
                    'id'      => 'heading_vote_rules',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Vote rules', 'wp-ulike' ),
                ),
                'logging_method' => array(
                    'id'          => 'logging_method',
                    'type'        => 'select',
                    'desc'        => esc_html__( 'How each person is recognized so you can stop duplicate votes. This also affects whether unlike is available — use “After a like” below to lock or limit unlike.', 'wp-ulike' ),
                    'title'       => esc_html__( 'How Votes Are Tracked', 'wp-ulike' ),
                    'options'     => wp_ulike_get_logging_method_labels(),
                    'default'     => 'by_username',
                    'help'        => sprintf(
                        '<p>%s</p><p>%s</p><p>%s</p><p>%s</p>',
                        esc_html__( 'Unlimited votes: anyone can like again after a refresh. Unlike is not available.', 'wp-ulike' ),
                        esc_html__( 'One vote per browser: a cookie remembers the vote. Re-clicks show “already voted.” Unlike is not available.', 'wp-ulike' ),
                        esc_html__( 'One vote per person: logged-in users are tracked by account, guests by IP. Unlike is available unless you lock it below.', 'wp-ulike' ),
                        esc_html__( 'Strict: same as one vote per person, plus a cookie so a changed IP or account cannot vote again.', 'wp-ulike' )
                    ),
                ),
                'unlike_rule' => array(
                    'id'         => 'unlike_rule',
                    'type'       => 'button_set',
                    'title'      => esc_html__( 'After a Like', 'wp-ulike' ),
                    'desc'       => esc_html__( 'Allow unlike: click again to remove the like, as often as they want. Unlike once: they can undo, then the vote stays. Lock: the first like cannot be removed.', 'wp-ulike' ),
                    'default'    => 'allow',
                    'options'    => wp_ulike_get_unlike_rule_labels(),
                    'dependency' => array( 'logging_method', 'any', 'by_username,by_user_ip_cookie' ),
                ),
                'cookie_expires' => array(
                    'id'         => 'cookie_expires',
                    'type'       => 'number',
                    'title'      => esc_html__( 'Cookie Expiration', 'wp-ulike' ),
                    'desc'       => esc_html__( 'Specify how long, in seconds, the cookie expires. Default: 31536000 (1 year).', 'wp-ulike' ),
                    'default'    => 31536000,
                    'dependency' => array( 'logging_method', 'any', 'by_cookie,by_user_ip_cookie' ),
                ),
                'vote_limit_number' => array(
                    'id'         => 'vote_limit_number',
                    'type'       => 'spinner',
                    'title'      => esc_html__( 'Maximum Votes Allowed', 'wp-ulike' ),
                    'desc'       => esc_html__( 'Sets a maximum number of votes each user can submit on an item.', 'wp-ulike' ),
                    'default'    => 50, // Must match wp_ulike_setting_repo::getVoteLimitNumber().
                    'min'        => 1,
                    'max'        => 1000,
                    'dependency' => array( 'logging_method', '==', 'do_not_log' ),
                ),
                'heading_display' => array(
                    'id'      => 'heading_display',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Where it shows', 'wp-ulike' ),
                ),
                'enable_auto_display' => array(
                    'id'      => 'enable_auto_display',
                    'type'    => 'switcher',
                    'default' => true,
                    'title'   => esc_html__('Automatic Display', 'wp-ulike'),
                    'desc'    => esc_html__('Automatically show the like button on your content without manually adding shortcodes.', 'wp-ulike'),
                ),
                'auto_display_position' => array(
                    'id'      => 'auto_display_position',
                    'type'    => 'radio',
                    'title'   => esc_html__( 'Button Position','wp-ulike' ),
                    'desc'    => esc_html__('Choose where the like button appears relative to your content.', 'wp-ulike'),
                    'default' => 'bottom',
                    'options' => wp_ulike_get_post_auto_display_position_labels(),
                    'dependency' => array( 'enable_auto_display', '==', 'true' ),
                ),
                // UI: "Show Buttons On". DB: hide-list (same key). Converted in admin-hooks.
                'auto_display_filter' => array(
                    'id'          => 'auto_display_filter',
                    'type'        => 'select',
                    'title'       => esc_html__( 'Show Buttons On', 'wp-ulike' ),
                    'desc'        => esc_html__( 'Checked places show the like button. Default is Singular posts only — Home and Pages stay off until you check them here and add Pages under Post Types.', 'wp-ulike' ),
                    'chosen'      => true,
                    'multiple'    => true,
                    'default'     => array( 'single' ),
                    'options'     => array(
                        'single'   => esc_html__( 'Singular', 'wp-ulike' ),
                        'home'     => esc_html__( 'Home', 'wp-ulike' ),
                        'archive'  => esc_html__( 'Archives', 'wp-ulike' ),
                        'category' => esc_html__( 'Categories', 'wp-ulike' ),
                        'search'   => esc_html__( 'Search Results', 'wp-ulike' ),
                        'tag'      => esc_html__( 'Tags', 'wp-ulike' ),
                        'author'   => esc_html__( 'Author Page', 'wp-ulike' ),
                        'wc_grid'  => esc_html__( 'WooCommerce Shop Grids', 'wp-ulike' ),
                    ),
                    'dependency' => array( 'enable_auto_display', '==', 'true' ),
                ),
                'auto_display_on_excerpts' => array(
                    'id'         => 'auto_display_on_excerpts',
                    'type'       => 'switcher',
                    'default'    => false,
                    'title'      => esc_html__( 'Also Show on Excerpts / List Views', 'wp-ulike' ),
                    'desc'       => esc_html__( 'Off by default so archive lists do not repeat like buttons. Turn on only if you want buttons in excerpts.', 'wp-ulike' ),
                    'dependency' => array( 'enable_auto_display', '==', 'true' ),
                ),
                'auto_display_filter_post_types' => array(
                    'id'          => 'auto_display_filter_post_types',
                    'type'        => 'select',
                    'title'       => esc_html__( 'Post Types', 'wp-ulike' ),
                    'placeholder' => esc_html__( 'Select post types', 'wp-ulike' ),
                    'desc'        => esc_html__( 'On Singular views, only these post types get the button. Default is Posts. Add Pages (or other types) if you need them. If Singular is unchecked, these types still show as exceptions.', 'wp-ulike' ),
                    'chosen'      => true,
                    'multiple'    => true,
                    'default'     => array( 'post' ),
                    'options'     => 'post_types',
                    'dependency'  => array( 'enable_auto_display', '==', 'true' ),
                ),
                'heading_button' => array(
                    'id'      => 'heading_button',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Button look', 'wp-ulike' ),
                ),
                'template' => array(
                    'id'      => 'template',
                    'type'    => 'image_select',
                    'title'   => esc_html__( 'Select a Template','wp-ulike'),
                    'desc'    => sprintf(
                        '%s <a target="_blank" href="%s" title="Click">%s</a>. %s',
                        esc_html__( 'Pick a style for your like button.', 'wp-ulike' ),
                        esc_url( add_query_arg(
                            array(
                                'utm_source'   => 'settings-page',
                                'utm_campaign' => 'plugin-uri',
                                'utm_medium'   => 'wp-dash',
                            ),
                            WP_ULIKE_PLUGIN_URI . 'templates/'
                        ) ),
                        esc_html__( 'Preview online', 'wp-ulike' ),
                        esc_html__( 'More button styles are available in Pro.', 'wp-ulike' )
                    ),
                    'options' => $this->get_templates_option_array(),
                    'default' => 'wpulike-default',
                ),
                'button_type' => array(
                    'id'         => 'button_type',
                    'type'       => 'button_set',
                    'title'      => esc_html__( 'Button Type', 'wp-ulike'),
                    'desc'       => esc_html__('Choose whether to display an image icon or text label on the button.', 'wp-ulike'),
                    'default'    => 'image',
                    'options'    => array(
                        'image' => esc_html__('Image', 'wp-ulike'),
                        'text'  => esc_html__('Text', 'wp-ulike')
                    ),
                    'dependency' => array( 'template', 'any', 'wpulike-default,wp-ulike-pro-default,wpulike-heart' ),
                ),
                'text_group' => array(
                    'id'            => 'text_group',
                    'type'          => 'tabbed',
                    'desc'          => esc_html__( 'Set custom button text. HTML is allowed.', 'wp-ulike'),
                    'title'         => esc_html__( 'Button Text', 'wp-ulike'),
                    'tabs'          => array(
                        array(
                            'title'     => esc_html__('Like','wp-ulike'),
                            'fields'    => array(
                                array(
                                    'id'      => 'like',
                                    'type'    => 'text',
                                    'title'   => esc_html__('Button Label','wp-ulike'),
                                    'desc'    => esc_html__('Text displayed on the like button (e.g., "Like", "👍", "Love").', 'wp-ulike'),
                                    'default' => __('Like', 'wp-ulike')
                                ),
                            )
                        ),
                        array(
                            'title'     => esc_html__('Unlike','wp-ulike'),
                            'fields'    => array(
                                array(
                                    'id'      => 'unlike',
                                    'type'    => 'text',
                                    'title'   => esc_html__('Button Label','wp-ulike'),
                                    'desc'    => esc_html__('Text displayed on the button after liking (e.g., "Liked", "❤️", "Unlike").', 'wp-ulike'),
                                    'default' => __('Liked', 'wp-ulike')
                                ),
                            )
                        ),
                    ),
                    'dependency' => array( 'button_type|template', 'any|any', 'text|wpulike-default,wp-ulike-pro-default,wpulike-heart' ),
                ),
                'image_group' => array(
                    'id'            => 'image_group',
                    'type'          => 'tabbed',
                    'title'         => esc_html__( 'Button Image', 'wp-ulike'),
                    'desc'          => esc_html__( 'Upload custom images for the like and unlike button states.', 'wp-ulike'),
                    'tabs'          => array(
                        array(
                            'title'     => esc_html__('Like','wp-ulike'),
                            'fields'    => array(
                                array(
                                    'id'           => 'like',
                                    'type'         => 'upload',
                                    'title'        => esc_html__('Button Image','wp-ulike'),
                                    'desc'         => esc_html__('Upload an image icon for the button state.', 'wp-ulike'),
                                    'library'      => 'image',
                                    'placeholder'  => 'http://'
                                ),
                            )
                        ),
                        array(
                            'title'     => esc_html__('Unlike','wp-ulike'),
                            'fields'    => array(
                                array(
                                    'id'           => 'unlike',
                                    'type'         => 'upload',
                                    'title'        => esc_html__('Button Image','wp-ulike'),
                                    'desc'         => esc_html__('Upload an image icon for the button state.', 'wp-ulike'),
                                    'library'      => 'image',
                                    'placeholder'  => 'http://'
                                ),
                            )
                        ),
                    ),
                    'dependency' => array( 'button_type|template', 'any|any', 'image|wpulike-default,wp-ulike-pro-default,wpulike-heart' ),
                ),
                'heading_counter' => array(
                    'id'      => 'heading_counter',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Counter', 'wp-ulike' ),
                ),
                'counter_display_condition' => array(
                    'id'         => 'counter_display_condition',
                    'type'       => 'button_set',
                    'desc'       => esc_html__( 'Control when the vote counter is shown next to the button.','wp-ulike' ),
                    'title'      => esc_html__( 'Counter Display', 'wp-ulike'),
                    'default'    => 'visible',
                    'options'    => array(
                        'visible'         => esc_html__('Always Visible', 'wp-ulike'),
                        'hidden'          => esc_html__('Hidden', 'wp-ulike'),
                        'logged_in_users' => esc_html__('Logged-in users only', 'wp-ulike')
                    )
                ),
                'hide_zero_counter' => array(
                    'id'         => 'hide_zero_counter',
                    'type'       => 'switcher',
                    'title'      => esc_html__('Hide Zero Counter', 'wp-ulike'),
                    'desc'       => esc_html__( 'Hide the vote counter when no votes have been submitted.','wp-ulike' ),
                    'dependency' => array( 'counter_display_condition', '!=', 'hidden' )
                ),
                'heading_likers' => array(
                    'id'      => 'heading_likers',
                    'type'    => 'heading',
                    'content' => esc_html__( 'Likers box', 'wp-ulike' ),
                ),
                'enable_likers_box' => array(
                    'id'    => 'enable_likers_box',
                    'type'  => 'switcher',
                    'desc'  => esc_html__( 'Display a list of users who have voted, allowing you to see who engaged with each item.','wp-ulike' ),
                    'title' => esc_html__('Display Likers Box', 'wp-ulike'),
                ),
                'likers_order' => array(
                    'id'         => 'likers_order',
                    'type'       => 'button_set',
                    'title'      => esc_html__( 'Likers List Order', 'wp-ulike'),
                    'desc'       => esc_html__('Sort users in the likers box by newest first (descending) or oldest first (ascending).', 'wp-ulike'),
                    'default'    => 'desc',
                    'options'    => array(
                        'asc'  => esc_html__('Ascending', 'wp-ulike'),
                        'desc' => esc_html__('Descending', 'wp-ulike')
                    ),
                    'dependency' => array( 'enable_likers_box', '==', 'true' ),
                ),
                'hide_likers_for_anonymous_users' => array(
                    'id'    => 'hide_likers_for_anonymous_users',
                    'type'  => 'switcher',
                    'default' => false,
                    'title' => esc_html__('Hide For Anonymous Users', 'wp-ulike'),
                    'desc'  => esc_html__('Hide the likers box from visitors who are not logged in.', 'wp-ulike'),
                    'dependency' => array( 'enable_likers_box', '==', 'true' ),
                ),
                'likers_style' => array(
                    'id'         => 'likers_style',
                    'type'       => 'button_set',
                    'title'      => esc_html__( 'Likers Box Layout', 'wp-ulike'),
                    'desc'       => esc_html__('Inline: Show avatars directly below the button. Popover: Show avatars in a popup when hovering over the counter.', 'wp-ulike'),
                    'default'    => 'popover',
                    'options'    => array(
                        'default' => esc_html__('Inline', 'wp-ulike'),
                        'popover' => esc_html__('Popover', 'wp-ulike')
                    ),
                    'dependency' => array( 'enable_likers_box', '==', 'true' ),
                ),
                'likers_template' => array(
                    'id'       => 'likers_template',
                    'type'     => 'code_editor',
                    'settings' => array(
                        'theme' => 'shadowfox',
                        'mode'  => 'htmlmixed',
                    ),
                    'default'  => '<div class="wp-ulike-likers-list">%START_WHILE%<span class="wp-ulike-liker"><a href="%PROFILE_URL%" title="%USER_NAME%">%USER_AVATAR%</a></span>%END_WHILE%</div>',
                    'title'    => esc_html__('Custom HTML Template', 'wp-ulike'),
                    'desc'     => wp_ulike_get_likers_template_help(),
                    'dependency'=> array( 'enable_likers_box|likers_style', '==|any', 'true|default,popover'  ),
                ),
                // 'disable_likers_pophover' => array(
                //     'id'         => 'disable_likers_pophover',
                //     'type'       => 'switcher',
                //     'title'      => esc_html__('Disable Pophover', 'wp-ulike'),
                //     'dependency' => array( 'enable_likers_box', '==', 'true' ),
                //     'desc'       => esc_html__('Active this option to show liked users avatars in the bottom of button like.', 'wp-ulike')
                // ),
                'likers_gravatar_size' => array(
                    'id'         => 'likers_gravatar_size',
                    'type'       => 'number',
                    'title'      => esc_html__( 'Avatar Size', 'wp-ulike'),
                    'desc'       => esc_html__('Set the size of user avatars displayed in the likers box.', 'wp-ulike'),
                    'default'    => 64, // Must match the avatar_size fallback in wp_ulike_get_likers_template().
                    'unit'       => 'px',
                    'dependency' => array( 'enable_likers_box', '==', 'true' ),
                ),
                'likers_count' => array(
                    'id'         => 'likers_count',
                    'type'       => 'number',
                    'title'      => esc_html__( 'Likers to Show', 'wp-ulike'),
                    'desc'       => esc_html__('Number of users displayed in the likers box', 'wp-ulike'),
                    'default'    => 10,
                    'unit'       => 'users',
                    'dependency' => array( 'enable_likers_box', '==', 'true' ),
                )
            );
        }

        /**
         * Get templates option array
         * Returns structured data with symbol and is_locked flag for React app
         *
         * @return array
         */
        public function get_templates_option_array(){
            $options = wp_ulike_generate_templates_list();
            $output  = array();

            if( !empty( $options ) ){
                foreach ($options as $key => $args) {
                    $output[$key] = array(
                        'symbol'    => isset( $args['symbol'] ) ? $args['symbol'] : '',
                        'is_locked' => ! empty( $args['is_locked'] ),
                    );
                }
            }

            return $output;
        }

        /**
         * Canonical Content Types field order after Pro filters run.
         *
         * Known Pro IDs are slotted into the same groups as free fields.
         * Unknown keys keep their incoming relative order at the end.
         *
         * @return string[]
         */
        protected function get_content_type_field_order() {
            return apply_filters(
                'wp_ulike_content_type_field_order',
                array(
                    // 1. Will I see a button? (top complaint: "it didn't work")
                    'heading_display',
                    'enable_auto_display',
                    'auto_display_position',
                    'auto_display_filter',
                    'auto_display_on_excerpts',
                    'auto_display_filter_post_types',
                    'enable_wpml_synchronization',
                    'enable_attachments',
                    'filter_attachment_class',
                    'filter_attachment_size',
                    'enable_admin_columns',
                    'enable_comments',
                    'display_automation_notice',
                    // 2. How does it look? (what people open settings to pick)
                    'heading_button',
                    'template',
                    'engagement_reactions',
                    'engagement_picker_style',
                    'button_type',
                    'text_group',
                    'image_group',
                    // 3. Who can use it? (guest-vote confusion)
                    'heading_who_can_vote',
                    'enable_only_logged_in_users',
                    'logged_out_display_type',
                    'login_template',
                    'modal_template',
                    // 4. What happens on click? (endless unlike)
                    'heading_vote_rules',
                    'logging_method',
                    'unlike_rule',
                    'cookie_expires',
                    'vote_limit_number',
                    // 5. Polish
                    'heading_counter',
                    'counter_display_condition',
                    'hide_zero_counter',
                    'enable_percentage_values',
                    'heading_likers',
                    'enable_likers_box',
                    'likers_order',
                    'hide_likers_for_anonymous_users',
                    'likers_style',
                    'likers_modal_title',
                    'likers_modal_template',
                    'likers_template',
                    'likers_gravatar_size',
                    'likers_count',
                    // Community side-effects, then developer storage
                    'heading_community',
                    'enable_add_bp_activity',
                    'posts_notification_template',
                    'comments_notification_template',
                    'enable_add_notification',
                    'filter_user_notification_types',
                    'heading_data',
                    'enable_metadata',
                )
            );
        }

        /**
         * Re-group Content Types fields after Pro inserts its options.
         *
         * @param array $fields
         * @return array
         */
        protected function sort_content_type_fields( $fields ) {
            if ( ! is_array( $fields ) ) {
                return $fields;
            }

            // The WooCommerce choice only exists for shops.
            if ( ! class_exists( 'WooCommerce' ) && isset( $fields['auto_display_filter']['options']['wc_grid'] ) ) {
                unset( $fields['auto_display_filter']['options']['wc_grid'] );
            }

            $indexed = array();
            foreach ( $fields as $key => $field ) {
                $id = ( is_array( $field ) && ! empty( $field['id'] ) ) ? $field['id'] : $key;
                $indexed[ $id ] = $field;
            }

            $sorted = array();
            foreach ( $this->get_content_type_field_order() as $id ) {
                if ( isset( $indexed[ $id ] ) ) {
                    $sorted[ $id ] = $indexed[ $id ];
                    unset( $indexed[ $id ] );
                }
            }

            foreach ( $indexed as $id => $field ) {
                $sorted[ $id ] = $field;
            }

            return $sorted;
        }

        /**
         * Put Configuration sub-sections in onboarding-friendly order.
         *
         * When Pro is active the real tabs keep their old IDs and this same
         * order (profiles → login-signup → social-logins → share-buttons).
         * Free teasers use a single pro-features page and never replace those IDs.
         *
         * @param array $sections
         * @return array
         */
        protected function sort_configuration_child_sections( $sections ) {
            $child_order = array(
                'content-types',
                'general',
                'pro-features',
                'profiles',
                'login-signup',
                'social-logins',
                'share-buttons',
            );

            $configuration_children = array();
            $other_sections         = array();

            foreach ( $sections as $section ) {
                if ( isset( $section['parent'], $section['id'] ) && 'configuration' === $section['parent'] ) {
                    $configuration_children[ $section['id'] ] = $section;
                    continue;
                }

                $other_sections[] = $section;
            }

            $sorted_children = array();
            foreach ( $child_order as $child_id ) {
                if ( isset( $configuration_children[ $child_id ] ) ) {
                    $sorted_children[] = $configuration_children[ $child_id ];
                    unset( $configuration_children[ $child_id ] );
                }
            }

            foreach ( $configuration_children as $child_section ) {
                $sorted_children[] = $child_section;
            }

            $result = array();
            foreach ( $other_sections as $section ) {
                $result[] = $section;

                if ( isset( $section['id'] ) && 'configuration' === $section['id'] && ! isset( $section['parent'] ) ) {
                    $result = array_merge( $result, $sorted_children );
                }
            }

            return $result;
        }

        /**
         * Legacy integration options — shown only when already enabled so existing sites keep control.
         *
         * @return array
         */
        protected function get_legacy_integration_fields() {
            $fields = array();

            $legacy_options = array(
                'enable_meta_values' => array(
                    'id'    => 'enable_meta_values',
                    'type'  => 'switcher',
                    'title' => esc_html__('Enable Old Meta Values', 'wp-ulike'),
                    'desc'  => sprintf( '%s<br><strong>* %s</strong>', esc_html__('By activating this option, users who have upgraded to version +4 and deleted their old logs can add the number of old likes to the new figures.', 'wp-ulike'), esc_html__('Attention: If you have been using WP ULike +v4 from the beginning Or you haven\'t deleted any logs yet, do not enable this option.', 'wp-ulike') )
                ),
                'enable_deprecated_options' => array(
                    'id'    => 'enable_deprecated_options',
                    'type'  => 'switcher',
                    'title' => esc_html__('Enable Deprecated Options', 'wp-ulike'),
                    'desc'  => sprintf( '%s<br><strong>* %s</strong>', esc_html__('By activating this option, users who have upgraded to version +4.1 and lost their old options can restore and enable previous settings.', 'wp-ulike'), esc_html__('Attention: If you have been using WP ULike +v4.1 from the beginning, do not enable this option.', 'wp-ulike') )
                ),
            );

            foreach ( $legacy_options as $option_key => $field ) {
                if ( wp_ulike_is_true( wp_ulike_get_option( $option_key, false ) ) ) {
                    $fields[] = $field;
                }
            }

            if ( ! empty( $fields ) ) {
                array_unshift( $fields, array(
                    'type'    => 'heading',
                    'content' => esc_html__( 'Integrations', 'wp-ulike' ),
                ) );
            }

            /**
             * Filter legacy integration fields appended to General.
             * Previously used for the standalone Integrations section.
             *
             * @param array $fields
             */
            return apply_filters( 'wp_ulike_panel_integrations', $fields );
        }

        /**
         * Get pro_lock field with minimal schema and field patterns
         *
         * @param string $section Section name (profiles, forms, social_logins, share_buttons, rest_api)
         * @return array Pro lock field array
         */
        public function get_pro_lock_field( $section = 'profiles' ) {
            $configs = array(
                'profiles' => array(
                    'id'          => 'wp_ulike_pro_profiles_lock',
                    'title'       => esc_html__( 'User Profiles', 'wp-ulike' ),
                    'description' => esc_html__( 'Show like history and engagement on Instagram-style profile pages.', 'wp-ulike' ),
                    'features'    => array(
                        esc_html__( 'Like history and engagement stats', 'wp-ulike' ),
                        esc_html__( 'Custom profile layouts', 'wp-ulike' ),
                        esc_html__( 'Badges and activity feeds', 'wp-ulike' ),
                    ),
                    'field_pattern' => array(
                        array(
                            'type'  => 'switcher',
                            'title' => sprintf( /* translators: %s: feature name. */ esc_html__('Enable %s', 'wp-ulike'), esc_html__('User Profiles', 'wp-ulike') ),
                            'desc'  => esc_html__( 'Create custom user profile pages where users can view and manage their information, activity, and preferences.', 'wp-ulike' ),
                        ),
                        array(
                            'type'  => 'select',
                            'title' => sprintf( /* translators: %s: page name, for example Login. */ esc_html__('Select %s Page', 'wp-ulike'), esc_html__('Profile', 'wp-ulike') ),
                        ),
                    ), // First 2 fields from profiles section
                    'read_more_url' => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => 'profiles-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'blog/best-wordpress-profile-builder-plugin/'
                    ),
                ),
                'forms' => array(
                    'id'          => 'wp_ulike_pro_forms_lock',
                    'title'       => esc_html__( 'Ajax Login & Register', 'wp-ulike' ),
                    'description' => esc_html__( 'AJAX login and registration without full page reloads.', 'wp-ulike' ),
                    'features'    => array(
                        esc_html__( 'Login and register without reload', 'wp-ulike' ),
                        esc_html__( 'Custom branded pages', 'wp-ulike' ),
                        esc_html__( 'Email verification & 2FA', 'wp-ulike' ),
                    ),
                    'field_pattern' => array(
                        array(
                            'type'  => 'select',
                            'title' => sprintf( /* translators: %s: page name, for example Login. */ esc_html__('Select %s Page', 'wp-ulike'), esc_html__('Login', 'wp-ulike') ),
                            'desc'  => esc_html__( 'Choose the page that contains your login form shortcode. This page will be used for user authentication.', 'wp-ulike' ),
                        ),
                        array(
                            'type'  => 'text',
                            'title' => esc_html__( 'Login Redirect URL', 'wp-ulike'),
                        ),
                    ), // First 2 fields from forms section
                    'read_more_url' => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => 'forms-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'blog/wordpress-ajax-login-registration-plugin/'
                    ),
                ),
                'social_logins' => array(
                    'id'          => 'wp_ulike_pro_social_logins_lock',
                    'title'       => esc_html__( 'Social Login', 'wp-ulike' ),
                    'description' => esc_html__( 'One-click sign-in with Google, Facebook, GitHub, and more.', 'wp-ulike' ),
                    'features'    => array(
                        esc_html__( '14+ social networks', 'wp-ulike' ),
                        esc_html__( 'Works with login forms', 'wp-ulike' ),
                        esc_html__( 'Customizable buttons', 'wp-ulike' ),
                    ),
                    'field_pattern' => array(
                        array(
                            'type'  => 'switcher',
                            'title' => esc_html__('Enable Social Logins', 'wp-ulike'),
                            'desc'  => esc_html__( 'Allow users to log in or register using their social media accounts instead of creating a new account.', 'wp-ulike' ),
                        ),
                        array(
                            'type'  => 'group',
                            'title' => esc_html__('Social networks', 'wp-ulike'),
                        ),
                    ), // First 2 fields from social_logins section (matches Pro exactly)
                    'read_more_url' => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => 'social-logins-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'blog/social-login/'
                    ),
                ),
                'share_buttons' => array(
                    'id'          => 'wp_ulike_pro_share_buttons_lock',
                    'title'       => esc_html__( 'Social Share Buttons', 'wp-ulike' ),
                    'description' => esc_html__( 'Share buttons for 23+ networks next to your like buttons.', 'wp-ulike' ),
                    'features'    => array(
                        esc_html__( '23+ social networks', 'wp-ulike' ),
                        esc_html__( 'Auto-display with likes', 'wp-ulike' ),
                        esc_html__( 'Shortcode placement', 'wp-ulike' ),
                    ),
                    'field_pattern' => array(
                        array(
                            'type'  => 'group',
                            'title' => esc_html__( 'Add Share Items', 'wp-ulike' ),
                        ),
                    ), // Share buttons uses group repeater style (matches Pro exactly - shows actual repeater)
                    'read_more_url' => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => 'share-buttons-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'blog/wordpress-ultimate-social-share-buttons/'
                    ),
                ),
                'emails' => array(
                    'id'          => 'wp_ulike_pro_emails_lock',
                    'title'       => esc_html__( 'Email Templates', 'wp-ulike' ),
                    'description' => esc_html__( 'Customize welcome, password reset, and notification emails.', 'wp-ulike' ),
                    'features'    => array(
                        esc_html__( 'Custom email templates', 'wp-ulike' ),
                        esc_html__( 'HTML formatting & variables', 'wp-ulike' ),
                        esc_html__( 'Custom sender details', 'wp-ulike' ),
                    ),
                    'field_pattern' => array(
                        array(
                            'type'  => 'text',
                            'title' => esc_html__( 'Subject Line', 'wp-ulike'),
                        ),
                        array(
                            'type'  => 'text',
                            'title' => esc_html__( 'Admin E-mail Address', 'wp-ulike'),
                        ),
                    ), // First 2 fields from emails section
                    'read_more_url' => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => 'emails-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'blog/'
                    ),
                )
            );

            $config = isset( $configs[$section] ) ? $configs[$section] : $configs['profiles'];

            return array(
                array(
                    'id'          => $config['id'],
                    'type'        => 'pro_lock',
                    'title'       => $config['title'],
                    'desc'        => $config['description'],
                    'preview'     => array(
                        'title'       => $config['title'],
                        'description' => $config['description'],
                        'features'    => $config['features'],
                    ),
                    'fieldPattern' => $config['field_pattern'],
                    'upgradeUrl'  => add_query_arg(
                        array(
                            'utm_source'   => 'settings-page',
                            'utm_campaign' => 'gopro',
                            'utm_medium'   => 'wp-dash',
                            'utm_content'  => sanitize_key( $section ) . '-section',
                        ),
                        WP_ULIKE_PLUGIN_URI . 'upgrade/'
                    ),
                    'readMoreUrl' => $config['read_more_url'],
                    'upgradeText' => esc_html__( 'Upgrade to Pro', 'wp-ulike' ),
                    'readMoreText' => esc_html__( 'Read More', 'wp-ulike' ),
                    'variant'     => 'default',
                )
            );
        }


    }
}