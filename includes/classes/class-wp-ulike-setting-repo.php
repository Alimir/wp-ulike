<?php

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class wp_ulike_setting_repo {

	// The original Bootstrap classes stay so selectors sites already wrote still match.
	const LOGIN_TEMPLATE_MARKUP = '<p class="wp_ulike_login_prompt alert alert-info fade in" role="alert">%s<a href="%s">%s</a></p>';

	protected static function getOption( $key, $default = NULL ){
		$option = wp_ulike_get_option( $key );
		// Use !== null to properly handle 0, false, and empty string values
		// Only return default if option is actually null (not set)
		return $option !== null ? $option : $default;
	}

	protected static function getSettingKey( $type ){
		$settings = wp_ulike_setting_type::get_instance( $type );
		return $settings->getSettingKey();
	}

	/**
	 * Get require login message
	 *
	 * @return string
	 */
	public static function getLoginNotice(){
		return wp_ulike_kses( self::getOption( 'login_required_notice', __( 'You Should Login To Submit Your Like', 'wp-ulike' ) ) );
	}

	/**
	 * Get validation message
	 *
	 * @return string
	 */
	public static function getValidationNotice(){
		return wp_ulike_kses( self::getOption( 'validate_notice', __( 'Your vote cannot be submitted at this time.', 'wp-ulike' ) ) );
	}

	/**
	 * Get permission message
	 *
	 * @return string
	 */
	public static function getPermissionNotice(){
		return wp_ulike_kses( self::getOption( 'already_registered_notice', __( 'You have already registered a vote.', 'wp-ulike' ) ) );
	}

	/**
	 * Get like notice message
	 *
	 * @return string
	 */
	public static function getLikeNotice(){
		return wp_ulike_kses( self::getOption( 'like_notice', __( 'Thanks! You Liked This.', 'wp-ulike' ) ) );
	}

	/**
	 * Get unlike notice message
	 *
	 * @return string
	 */
	public static function getUnLikeNotice(){
		return wp_ulike_kses( self::getOption( 'unlike_notice', __( 'Sorry! You unliked this.', 'wp-ulike' ) ) );
	}

	/**
	 * Get AJAX failure notice message
	 *
	 * @return string
	 */
	public static function getAjaxErrorNotice(){
		return wp_ulike_kses( self::getOption( 'ajax_error_notice', __( 'Could not save your vote. Please refresh the page and try again.', 'wp-ulike' ) ) );
	}

	/**
	 * Get empty results notice
	 *
	 * @param string $period Period label.
	 * @return string
	 */
	public static function getNoResultsNotice( $period = '' ){
		/* translators: %s: period name, for example This week. */
		$default = __( 'No results were found in "%s" period', 'wp-ulike' );
		return wp_ulike_kses( WP_Ulike_Texts::fill( self::getOption( 'no_results_notice', $default ), $default, $period ) );
	}

	/**
	 * Get current-user empty likes notice
	 *
	 * @return string
	 */
	public static function getUserNoLikesNotice(){
		return wp_ulike_kses( self::getOption( 'user_no_likes_notice', __( 'you haven\'t liked any post yet!', 'wp-ulike' ) ) );
	}

	/**
	 * Get Ultimate Member empty likes notice
	 *
	 * @return string
	 */
	public static function getUmNoLikesNotice(){
		return wp_ulike_kses( self::getOption( 'um_no_likes_notice', __( 'This user has not made any likes.', 'wp-ulike' ) ) );
	}

	/**
	 * Get BuddyPress multiple likes notification format
	 *
	 * @return string
	 */
	public static function getBpMultipleLikesNotice(){
		return self::getOption( 'bp_multiple_likes_notice', /* translators: 1: number of likes, 2: content type, for example Posts. */ __( 'You have %1$d new %2$s likes', 'wp-ulike' ) );
	}

	/**
	 * Get BuddyPress single like notification format
	 *
	 * @return string
	 */
	public static function getBpSingleLikeNotice(){
		return self::getOption( 'bp_single_like_notice', /* translators: 1: user name, 2: content type. */ __( '%1$s liked one of your %2$s', 'wp-ulike' ) );
	}

	/**
	 * Get aria label for like buttons
	 *
	 * @return string
	 */
	public static function getLikeAriaLabel(){
		return esc_attr__( 'Like Button', 'wp-ulike' );
	}

	/**
	 * Whether a stored “who can vote” value requires a logged-in user.
	 *
	 * Accepts the current everyone/logged_in keys and older switcher 0/1/true/false values.
	 *
	 * @param mixed $value Raw setting value.
	 * @return boolean
	 */
	public static function isLoginRequiredValue( $value ){
		if ( 'everyone' === $value ) {
			return false;
		}
		if ( 'logged_in' === $value ) {
			return true;
		}
		return wp_ulike_is_true( $value );
	}

	/**
	 * Require Login?
	 *
	 * @return boolean
	 */
	public static function requireLogin( $typeName ){
		return self::isLoginRequiredValue( self::getOption( self::getSettingKey( $typeName ) . '|enable_only_logged_in_users', false ) );
	}

	/**
	 * Get button text
	 *
	 * @return string
	 */
	public static function getButtonText( $typeName, $status ){
		$text_group = self::getOption( self::getSettingKey( $typeName ) . '|text_group' );
		// Ensure text_group is always an array to prevent array access errors
		if ( ! is_array( $text_group ) ) {
			$text_group = array();
		}
		$text_value = ! empty( $text_group[$status] ) ? $text_group[$status] : ucfirst( $status );
		return apply_filters( 'wp_ulike_button_text', wp_ulike_kses( $text_value ), $status, self::getSettingKey( $typeName ) );
	}

	/**
	 * Get logging method value
	 *
	 * @return string
	 */
	public static function getMethod( $typeName ){
		$method = self::getOption( self::getSettingKey( $typeName ) . '|logging_method', 'by_username' );
		// Older settings screens could save the select cleared.
		return ( is_string( $method ) && '' !== $method ) ? $method : 'by_username';
	}

	/**
	 * Get unlike rule for methods that support reversing a vote.
	 *
	 * Cookie / No Limit already block unlike, so this only applies to
	 * Username/IP and Username/IP + Cookie.
	 *
	 * @param string $typeName Item type.
	 * @return string allow|once|lock|empty when the logging method cannot unlike
	 */
	public static function getUnlikeRule( $typeName ){
		$method = self::getMethod( $typeName );
		if ( in_array( $method, array( 'do_not_log', 'by_cookie' ), true ) ) {
			return '';
		}

		$rule = self::getOption( self::getSettingKey( $typeName ) . '|unlike_rule', 'allow' );

		return in_array( $rule, array( 'allow', 'once', 'lock' ), true ) ? $rule : 'allow';
	}

	/**
	 * Get anonymous user display type
	 *
	 * @return string
	 */
	public static function anonymousDisplay( $typeName ){
		return self::getOption( self::getSettingKey( $typeName ) . '|logged_out_display_type', 'button' );
	}

	/**
	 * Get cookie expire time
	 *
	 * @return integer
	 */
	public static function getCookieExpiration( $typeName ){
		$expires = self::getOption( self::getSettingKey( $typeName ) . '|cookie_expires', 31536000 );
		return current_time( 'timestamp' ) + $expires;
	}

	/**
	 * Get the number of votes that can be submitted to one-per-person
	 *
	 * @return integer
	 */
	public static function getVoteLimitNumber( $typeName ){
		return self::getOption( self::getSettingKey( $typeName ) . '|vote_limit_number', 50 );
	}

	/**
	 * Get anonymous user display type
	 *
	 * @return string
	 */
	public static function restrictLikersBox( $typeName ){
		$hide_anonymous_users = self::getOption( self::getSettingKey( $typeName ) . '|hide_likers_for_anonymous_users', false );
		return wp_ulike_is_true( $hide_anonymous_users ) && ! is_user_logged_in();
	}

	/**
	 * Whether the likers box is on for a content type.
	 *
	 * @param string $typeName Content type.
	 * @return boolean
	 */
	public static function isLikersBoxEnabled( $typeName ){
		return wp_ulike_is_true( self::getOption( self::getSettingKey( $typeName ) . '|enable_likers_box', false ) );
	}

	/**
	 * Check counter value visibility
	 *
	 * @return boolean
	 */
	public static function isCounterBoxVisible( $typeName ){
		$display_condition = self::getOption( self::getSettingKey( $typeName ) . '|counter_display_condition', 'visible' );
		switch ( $display_condition ) {
			case 'hidden':
				return false;

			case 'logged_in_users':
				return is_user_logged_in();

			default:
				return true;
		}
	}

	/**
	 * Check toast display condition
	 *
	 * @return boolean
	 */
	public static function hasToast( $typeName ){
		$enable_toast = self::getOption( 'enable_toast_notice', true );
		$filter_toast = self::getOption( 'filter_toast_types', array() );
		// Ensure filter_toast is always an array to prevent in_array() errors
		if ( ! is_array( $filter_toast ) ) {
			$filter_toast = array();
		}
		return $enable_toast && ! in_array( $typeName, $filter_toast );
	}

	/**
	 * Check toast display condition
	 *
	 * @return boolean
	 */
	public static function hasNotification( $typeName ){
		// The WP ULike bell tells members about everything except activities. Never notify twice.
		if ( 'activity' !== $typeName && WP_Ulike_Notifications::is_enabled() ) {
			return false;
		}
		$enable_notice = self::getOption( 'buddypress_group|enable_add_notification', false ) || WP_Ulike_Notifications::uses_buddypress();
		$filter_notice = self::getOption( 'buddypress_group|filter_user_notification_types', array() );
		// Ensure filter_notice is always an array to prevent in_array() errors
		if ( ! is_array( $filter_notice ) ) {
			$filter_notice = array();
		}
		return $enable_notice && ! in_array( $typeName, $filter_notice );
	}

	/**
	 * Get require login template
	 *
	 * @return boolean
	 */
	public static function getRequireLoginTemplate( $typeName ){
		global $wp;
		// Keep the query, so plain permalinks (?p=123) come back to the same page.
		$query       = ! wp_doing_ajax() && ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw() below.
		$current_url = esc_url_raw( home_url( $wp->request . $query ) );
		// Setting template
		$template = self::getOption( self::getSettingKey( $typeName ) . '|login_template', self::getDefaultLoginTemplate() );

		// The old default was saved with the login URL frozen at save time and
		// no styling hook. Untouched copies, in any language, get the current one.
		if ( preg_match( '#^\s*<p class="alert alert-info fade in" role="alert">([^<]*)<a href="([^"]*)">([^<]*)</a></p>\s*$#', $template, $legacy ) ) {
			// Only the bare login link it saved; a link with its own query was chosen on purpose.
			$is_login_url = preg_match( '#/wp-login\.php$#', $legacy[2] ) || untrailingslashit( $legacy[2] ) === untrailingslashit( wp_login_url() );
			$template     = sprintf( self::LOGIN_TEMPLATE_MARKUP, $legacy[1], $is_login_url ? '%LOGIN_URL%' : $legacy[2], $legacy[3] );
		}

		$template = str_replace(
			array( '%CURRENT_PAGE_URL%', '%LOGIN_URL%' ),
			array( $current_url, wp_login_url( $current_url ) ),
			$template
		);

		return wp_ulike_kses( $template );
	}

	/**
	 * Default guest login prompt, with placeholders left in.
	 *
	 * @return string
	 */
	public static function getDefaultLoginTemplate(){
		return sprintf( self::LOGIN_TEMPLATE_MARKUP,
			esc_html__( 'You need to login in order to like this post: ', 'wp-ulike' ),
			'%LOGIN_URL%',
			esc_html__( 'click here', 'wp-ulike' )
		);
	}

	/**
	 * Deprecated function
	 *
	 * @return boolean
	 */
	public static function isCounterZeroVisible( $typeName ){
		return self::isCounterZeroHidden( $typeName );
	}

	/**
	 * Check counter zero visibility
	 *
	 * @return boolean
	 */
	public static function isCounterZeroHidden( $typeName ){
		return self::getOption( self::getSettingKey( $typeName ) . '|hide_zero_counter', false );
	}

	/**
	 * Check auto display
	 *
	 * @return boolean
	 */
	public static function isAutoDisplayOn( $typeName ){
		$auto_display = self::getOption( self::getSettingKey( $typeName ) . '|enable_auto_display', true );
		return apply_filters( 'wp_ulike_enable_auto_display', $auto_display, $typeName );
	}

	/**
	 * Check activity comment display
	 *
	 * @return boolean
	 */
	public static function isActivityCommentAutoDisplayOn(){
		$auto_display = self::getOption( 'buddypress_group|enable_comments', false );
		return apply_filters( 'wp_ulike_enable_auto_display', $auto_display, 'activity_comment' );
	}

	/**
	 * Check WPML Synchronization
	 *
	 * @return boolean
	 */
	public static function isWpmlSynchronizationOn(){
		return self::getOption( 'posts_group|enable_wpml_synchronization', false );
	}

	/**
	 * Check counter zero visibility
	 *
	 * @return boolean
	 */
	public static function maybeHasUnitFormat( $number, $precision = 1 ){
		// Check for option enable
		if( self::getOption( 'enable_kilobyte_format', false ) && ( ! empty( $number ) || is_numeric( $number ) ) ){
			// Setup default $divisors if not provided
			$divisors = array(
				pow(1000, 0) => '', // 1000^0 == 1
				pow(1000, 1) => 'K', // Thousand
				pow(1000, 2) => 'M', // Million
				pow(1000, 3) => 'B'
			);

			// Loop through each $divisor and find the
			// lowest amount that matches
			foreach ($divisors as $divisor => $shorthand) {
				if (abs($number) < ($divisor * 1000)) {
					// We found a match!
					break;
				}
			}

			// We found our match, or there were no matches.
			// Either way, use the last defined value for $divisor.
			$number = round( $number / $divisor, $precision ) . $shorthand;
		}

		return $number;
	}


	/**
	 * Check distinct status by logging method
	 *
	 * @return boolean
	 */
	public static function maybeFilterCounterValue( $number, $status ){
		// retund if empty or not number
		if( empty( $number ) || ! is_numeric( $number ) ){
			return $number;
		}

		// Create filter args
		$filter_args = self::getOption( 'filter_counter_value', array(
			'like_prefix'       => '+',
			'unlike_prefix'     => '+',
			'dislike_prefix'    => '-',
			'undislike_prefix'  => '-',
			'like_postfix'      => '',
			'unlike_postfix'    => '',
			'dislike_postfix'   => '',
			'undislike_postfix' => ''
		) );

		// Maybe convert to unit format
		$number = self::maybeHasUnitFormat( $number );

		// If has no unit, format integer number
		if( is_numeric( $number ) ){
			$number = number_format_i18n( $number );
		}

		// Add prefix
		if( ! empty( $filter_args[ $status . '_prefix' ] ) ){
			$number = $filter_args[ $status . '_prefix' ] . $number;
		}
		// Add postfix
		if( ! empty( $filter_args[ $status . '_postfix' ] ) ){
			$number = $number . $filter_args[ $status . '_postfix' ];
		}

		return wp_ulike_kses( $number );
	}

	/**
	 * Check distinct status by logging method
	 *
	 * @return boolean
	 */
	public static function isDistinct( $typeName ){
		switch ( self::getMethod( $typeName ) ) {
			case 'by_cookie':
			case 'do_not_log':
				return false;

			default:
				return true;
		}
	}

	/**
	 * get sanitized php code
	 *
	 * @return boolean
	 */
	public static function getPhpSnippets(){
		$code = self::getOption( 'php_snippets', '' );

		if( empty( $code ) ){
			return;
		}

		/* Remove <?php and <? from beginning of snippet */
		$code = preg_replace( '|^[\s]*<\?(php)?|', '', $code );

		/* Remove ?> from end of snippet */
		$code = preg_replace( '|\?>[\s]*$|', '', $code );

		return strval( $code );
	}

	/**
	 * get sanitized php code
	 *
	 * @return boolean
	 */
	public static function getJsSnippets(){
		$code = self::getOption( 'js_snippets', '' );

		if( empty( $code ) ){
			return;
		}

		/* Remove script from beginning of snippet */
		$code = preg_replace( '|^[\s]*<?(script)?>|', '', $code );

		/* Remove ?> from end of snippet */
		$code = preg_replace( '|\</script>[\s]*$|', '', $code );

		if ( ! is_string( $code ) ) {
			return '';
		}

		// A closing script tag in the middle would break out of the footer tag.
		$code = preg_replace( '#</script#i', '<\\/script', $code );

		return is_string( $code ) ? $code : '';
	}

	/**
	 * check code snippets availability status
	 *
	 * @return boolean
	 */
	public static function isCodeSnippetsDisabled(){
		return is_multisite() || ( defined('WP_ULIKE_DISABLE_CODE_SNIPPETS') && WP_ULIKE_DISABLE_CODE_SNIPPETS === true );
	}

	/**
	 * Owner opt-in from wp-config.php to edit PHP snippets on a site that
	 * disallows file edits.
	 *
	 * @return boolean
	 */
	public static function isPhpSnippetsAllowed(){
		return defined( 'WP_ULIKE_ALLOW_PHP_SNIPPETS' ) && true === WP_ULIKE_ALLOW_PHP_SNIPPETS;
	}

	/**
	 * Check Anonymise Ip option enabled
	 *
	 * @return string
	 */
	public static function isAnonymiseIpOn(){
		return self::getOption( 'enable_anonymise_ip', false );
	}

	/**
	 * Check Anonymise Ip option enabled
	 *
	 * @return string
	 */
	public static function isIpLoggingOff(){
		return self::getOption( 'disable_ip_logging', false );
	}

	/**
	 * Marker inside the stored Show Buttons On list: product grids in WooCommerce.
	 */
	const WC_GRID_KEY = 'wc_grid';

	/**
	 * Whether shop, category and tag product grids get a button.
	 *
	 * @return bool
	 */
	public static function isAutoDisplayOnWooGrids(){
		return in_array( self::WC_GRID_KEY, (array) self::getPostAutoDisplayFilters(), true );
	}

	/**
	 * Context keys used by is_wp_ulike() / auto_display_filter.
	 *
	 * @return string[]
	 */
	public static function getAutoDisplayContextKeys(){
		return array( 'home', 'single', 'archive', 'category', 'search', 'tag', 'author' );
	}

	/**
	 * Product default for the Settings "Show Buttons On" control.
	 *
	 * @return string[]
	 */
	public static function getAutoDisplayShowOnDefault(){
		return array( 'single' );
	}

	/**
	 * Hide-list equivalent of getAutoDisplayShowOnDefault() (what is_wp_ulike() stores).
	 *
	 * @return string[]
	 */
	public static function getAutoDisplayFilterDefault(){
		return self::convertShowOnToHideFilters( self::getAutoDisplayShowOnDefault() );
	}

	/**
	 * Contexts where auto-display should be hidden (for is_wp_ulike).
	 *
	 * DB key stays posts_group|auto_display_filter and always stores a hide-list.
	 * - Key present  → use saved value (existing sites unchanged).
	 * - Key missing  → Singular-only product default.
	 *
	 * Settings UI speaks "show on"; admin-hooks convert at the boundary only.
	 *
	 * @return array
	 */
	public static function getPostAutoDisplayFilters(){
		return self::getOption(
			'posts_group|auto_display_filter',
			self::getAutoDisplayFilterDefault()
		);
	}

	/**
	 * Whether to attach like buttons to the_excerpt (list / archive snippets).
	 *
	 * Unset = keep historical on (older versions always hooked the_excerpt).
	 * After the user saves Content Types, the switcher value wins.
	 *
	 * @return bool
	 */
	public static function isAutoDisplayOnExcerpts(){
		$stored = self::getOption( 'posts_group|auto_display_on_excerpts', null );

		// Unset keeps the historical on state. A saved switch uses the real
		// boolean, including the string "false" / "0" a form might submit.
		if ( null === $stored ) {
			$enabled = true;
		} else {
			$enabled = function_exists( 'wp_ulike_is_true' ) ? wp_ulike_is_true( $stored ) : (bool) $stored;
		}

		return (bool) apply_filters( 'wp_ulike_auto_display_on_excerpts', $enabled );
	}

	/**
	 * Archive sub-contexts (also true when is_archive() is true in WordPress).
	 *
	 * @return string[]
	 */
	public static function getAutoDisplayArchiveChildKeys(){
		return array( 'category', 'search', 'tag', 'author' );
	}

	/**
	 * Show Buttons On → hide-list for DB / is_wp_ulike(). Lossless inverse.
	 *
	 * @param array $show_on Selected contexts to show on.
	 * @return array
	 */
	public static function convertShowOnToHideFilters( $show_on ){
		$show_on = array_map( 'strval', (array) $show_on );
		$hide    = array_values( array_diff( self::getAutoDisplayContextKeys(), $show_on ) );

		// WooCommerce grids are opt-in, so they are stored as a positive marker.
		// Absent (every site saved before this existed) means off, and
		// is_wp_ulike() ignores the marker because it is not a page context.
		if ( in_array( self::WC_GRID_KEY, $show_on, true ) ) {
			$hide[] = self::WC_GRID_KEY;
		}

		return $hide;
	}

	/**
	 * Stored hide-list → Show Buttons On for Settings UI. Lossless inverse.
	 *
	 * @param array $hide Stored auto_display_filter values.
	 * @return array
	 */
	public static function convertHideFiltersToShowOn( $hide ){
		$hide    = array_map( 'strval', (array) $hide );
		$show_on = array_values( array_diff( self::getAutoDisplayContextKeys(), $hide ) );

		if ( in_array( self::WC_GRID_KEY, $hide, true ) ) {
			$show_on[] = self::WC_GRID_KEY;
		}

		return $show_on;
	}

	/**
	 * Check get post
	 *
	 * @return array
	 */
	public static function getPostTypesFilterList(){
		return self::getOption( 'posts_group|auto_display_filter_post_types', array( 'post' ) );
	}

}