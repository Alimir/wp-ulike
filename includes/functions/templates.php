<?php
/**
 * Custom Templates
 * // @echo HEADER
 */

 // If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

if( ! function_exists( 'wp_ulike_generate_templates_list' ) ){
	/**
	 * Generate templates list
	 * Performance optimization: Cache result to avoid regenerating for each button
	 *
	 * @author       	Alimir
	 * @since           2.8
	 * @return			Array
	 */
	function wp_ulike_generate_templates_list(){
		// Performance optimization: Cache template list - it never changes during a request
		static $cached_templates = null;
		if ( $cached_templates !== null ) {
			return $cached_templates;
		}
		$default = array(
			'wpulike-default' => array(
				'name'            => esc_html__('Simple', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_default_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/simple.svg?v=2',
				'is_text_support' => true
			),
			'wpulike-heart' => array(
				'name'            => esc_html__('Heart', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_simple_heart_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/heart.svg?v=2',
				'is_text_support' => true
			),
			'wpulike-robeen' => array(
				'name'            => esc_html__('Twitter Heart', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_robeen_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/twitter.svg?v=2',
				'is_text_support' => false
			),
			'wpulike-animated-heart' => array(
				'name'            => esc_html__('Animated Heart', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_animated_heart_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/animated-heart.svg?v=2',
				'is_text_support' => false
			)
		);

		// Add Pro templates as locked (only if Pro is not active)
		$pro_templates = wp_ulike_get_pro_templates_list();
		$default = array_merge( $default, $pro_templates );

		// Apply filter to allow Pro version to override/add templates
		$cached_templates = apply_filters( 'wp_ulike_add_templates_list', $default );
		return $cached_templates;
	}
}

if( ! function_exists( 'wp_ulike_get_pro_templates_list' ) ){
	/**
	 * Get Pro templates list (locked templates for free version)
	 * Returns empty array if Pro is active (Pro will handle templates)
	 *
	 * @author       	Alimir
	 * @since           4.8.3
	 * @return			Array
	 */
	function wp_ulike_get_pro_templates_list(){
		// If Pro is active, return empty array - let Pro handle templates
		if ( defined( 'WP_ULIKE_PRO_VERSION' ) && class_exists( 'WP_Ulike_Pro' ) ) {
			return array();
		}

		// Return locked templates for free version
		return array(
			'wp-ulike-pro-default' => array(
				'name'      => esc_html__('Simple Up/Down Vote', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/simplePro.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-book-heart' => array(
				'name'      => esc_html__('Book Heart', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/bookHeart.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-checkmark' => array(
				'name'      => esc_html__('Check Mark', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/checkMark.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-voters' => array(
				'name'      => esc_html__('Voter Thumb', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/voters.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-check-like' => array(
				'name'      => esc_html__('Check Vote', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/checkVote.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-broken-heart' => array(
				'name'      => esc_html__('Broken Heart', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/brokenHeart.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-positive-negative' => array(
				'name'      => esc_html__('Positive/Negative Circles', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/posNeg.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-feedback' => array(
				'name'      => esc_html__('FeedBack', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/feedback.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-rating-face' => array(
				'name'      => esc_html__('Rating Face', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/ratingFace.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-rating-boy' => array(
				'name'      => esc_html__('Rating Boy', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/ratingBoy.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-rating-girl' => array(
				'name'      => esc_html__('Rating Girl', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/ratingGirl.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-stack-votings' => array(
				'name'      => esc_html__('Up/Down Votes', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/stackVotings.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-star-thumb' => array(
				'name'      => esc_html__('Star Thumb', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/starThumb.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-arrow-votings' => array(
				'name'      => esc_html__('Arrow Votings', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/arrowVotings.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-minimal-votings' => array(
				'name'      => esc_html__('Minimal Votings', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/minimalVotings.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-badge-thumb' => array(
				'name'      => esc_html__('Badge Thumb', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/badgeThumb.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-fave-star' => array(
				'name'      => esc_html__('Fave Star', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/faveStar.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pin' => array(
				'name'      => esc_html__('Pin Button', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/pin.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-clapping' => array(
				'name'      => esc_html__('Clapping Button', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/clapping.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-smiley-switch' => array(
				'name'      => esc_html__('Smiley Switch button', 'wp-ulike'),
				'callback'  => 'wp_ulike_set_default_template',
				'symbol'    => WP_ULIKE_ASSETS_URL . '/img/templates/smileySwitch.svg?v=2',
				'is_locked' => true
			),
			'wp-ulike-pro-emoji-reactions' => array(
				'name'                   => esc_html__('Emoji Reactions', 'wp-ulike'),
				'callback'               => 'wp_ulike_set_default_template',
				'symbol'                 => WP_ULIKE_ASSETS_URL . '/img/templates/emojiReactions.svg?v=2',
				'is_locked'              => true,
				'is_engagement_template' => true,
				'engagement_kind'        => 'emoji'
			),
			'wp-ulike-pro-star-rating' => array(
				'name'                   => esc_html__('Star Rating', 'wp-ulike'),
				'callback'               => 'wp_ulike_set_default_template',
				'symbol'                 => WP_ULIKE_ASSETS_URL . '/img/templates/starRating.svg?v=2',
				'is_locked'              => true,
				'is_engagement_template' => true,
				'engagement_kind'        => 'star'
			)
		);
	}
}

if( ! function_exists( 'wp_ulike_set_default_template' ) ){
	/**
	 * Create simple default template
	 *
	 * @author       	Alimir
	 * @since           2.8
	 * @return			Void
	 */
	function wp_ulike_set_default_template( array $wp_ulike_template ){
		//This function will turn output buffering on
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		// Extract input array
		extract( $wp_ulike_template );
	?>
		<div class="wpulike wpulike-default <?php echo esc_attr( $wrapper_class ); ?>" <?php echo esc_attr( $attributes ); ?>>
			<div class="<?php echo esc_attr( $general_class ); ?>">
				<button type="button"
					aria-label="<?php echo esc_attr( wp_ulike_setting_repo::getLikeAriaLabel() ); ?>"
					data-ulike-id="<?php echo esc_attr( $ID ); ?>"
					data-ulike-nonce="<?php echo esc_attr( wp_ulike_get_item_token( $type, $ID ) ); ?>"
					data-ulike-type="<?php echo esc_attr( $type ); ?>"
					data-ulike-template="<?php echo esc_attr( $style ); ?>"
					data-ulike-display-likers="<?php echo esc_attr( $display_likers ); ?>"
					data-ulike-likers-style="<?php echo esc_attr( $likers_style ); ?>"
					class="<?php echo esc_attr( $button_class ); ?>">
					<?php
						echo $up_vote_inner_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in WP_Ulike_Cta_Template.
						do_action( 'wp_ulike_inside_like_button', $wp_ulike_template );
						if($button_type == 'text'){
							echo '<span>' . $button_text . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in getButtonText().
						}
					?>
				</button>
				<?php
					echo $display_counters ? sprintf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) ) : '';
					do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template );
				?>
			</div>
		<?php
			do_action( 'wp_ulike_inside_template', $wp_ulike_template );
		?>
		</div>
	<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean(); // data is now in here
	}
}

if( ! function_exists( 'wp_ulike_set_simple_heart_template' ) ){
	/**
	 * Create simple heart template
	 *
	 * @author       	Alimir
	 * @since           2.8
	 * @return			Void
	 */
	function wp_ulike_set_simple_heart_template( array $wp_ulike_template ){
		//This function will turn output buffering on
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		// Extract input array
		extract( $wp_ulike_template );
	?>
		<div class="wpulike wpulike-heart <?php echo esc_attr( $wrapper_class ); ?>" <?php echo esc_attr( $attributes ); ?>>
			<div class="<?php echo esc_attr( $general_class ); ?>">
				<button type="button"
					aria-label="<?php echo esc_attr( wp_ulike_setting_repo::getLikeAriaLabel() ); ?>"
					data-ulike-id="<?php echo esc_attr( $ID ); ?>"
					data-ulike-nonce="<?php echo esc_attr( wp_ulike_get_item_token( $type, $ID ) ); ?>"
					data-ulike-type="<?php echo esc_attr( $type ); ?>"
					data-ulike-template="<?php echo esc_attr( $style ); ?>"
					data-ulike-display-likers="<?php echo esc_attr( $display_likers ); ?>"
					data-ulike-likers-style="<?php echo esc_attr( $likers_style ); ?>"
					class="<?php echo esc_attr( $button_class ); ?>">
					<?php
						echo $up_vote_inner_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in WP_Ulike_Cta_Template.
						do_action( 'wp_ulike_inside_like_button', $wp_ulike_template );
						if( $button_type == 'text' ){
							echo '<span>' . $button_text . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in getButtonText().
						}
					?>
				</button>
				<?php
					echo $display_counters ? sprintf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) ) : '';
					do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template );
				?>
			</div>
		<?php
			do_action( 'wp_ulike_inside_template', $wp_ulike_template );
		?>
		</div>
	<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean(); // data is now in here
	}
}

if( ! function_exists( 'wp_ulike_set_robeen_template' ) ){
	/**
	 * Create Robeen (Animated Heart) template
	 *
	 * @author       	Alimir
	 * @since           2.8
	 * @return			Void
	 */
	function wp_ulike_set_robeen_template( array $wp_ulike_template ){
		//This function will turn output buffering on
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		// Extract input array
		extract( $wp_ulike_template );
	?>
		<div class="wpulike wpulike-robeen <?php echo esc_attr( $wrapper_class ); ?>" <?php echo esc_attr( $attributes ); ?>>
			<div class="<?php echo esc_attr( $general_class ); ?>">
				<button type="button"
					aria-label="<?php echo esc_attr( wp_ulike_setting_repo::getLikeAriaLabel() ); ?>"
					data-ulike-id="<?php echo esc_attr( $ID ); ?>"
					data-ulike-nonce="<?php echo esc_attr( wp_ulike_get_item_token( $type, $ID ) ); ?>"
					data-ulike-type="<?php echo esc_attr( $type ); ?>"
					data-ulike-template="<?php echo esc_attr( $style ); ?>"
					data-ulike-display-likers="<?php echo esc_attr( $display_likers ); ?>"
					data-ulike-likers-style="<?php echo esc_attr( $likers_style ); ?>"
					class="<?php echo esc_attr( $button_class ); ?>">
					<?php
						echo $up_vote_inner_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in WP_Ulike_Cta_Template.
						do_action( 'wp_ulike_inside_like_button', $wp_ulike_template );
					?>
				</button>
				<?php
					echo $display_counters ? sprintf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) ) : '';
					do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template );
				?>
			</div>
		<?php
			do_action( 'wp_ulike_inside_template', $wp_ulike_template );
		?>
		</div>
	<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean(); // data is now in here
	}
}


if( ! function_exists( 'wp_ulike_set_animated_heart_template' ) ){
	/**
	 * Create Animated Heart template
	 *
	 * @author       	Alimir
	 * @since           3.6.2
	 * @return			Void
	 */
	function wp_ulike_set_animated_heart_template( array $wp_ulike_template ){
		//This function will turn output buffering on
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		// Extract input array
		extract( $wp_ulike_template );
	?>
		<div class="wpulike wpulike-animated-heart <?php echo esc_attr( $wrapper_class ); ?>" <?php echo esc_attr( $attributes ); ?>>
			<div class="<?php echo esc_attr( $general_class ); ?>">
				<button type="button"
					aria-label="<?php echo esc_attr( wp_ulike_setting_repo::getLikeAriaLabel() ); ?>"
					data-ulike-id="<?php echo esc_attr( $ID ); ?>"
					data-ulike-nonce="<?php echo esc_attr( wp_ulike_get_item_token( $type, $ID ) ); ?>"
					data-ulike-type="<?php echo esc_attr( $type ); ?>"
					data-ulike-template="<?php echo esc_attr( $style ); ?>"
					data-ulike-display-likers="<?php echo esc_attr( $display_likers ); ?>"
					data-ulike-likers-style="<?php echo esc_attr( $likers_style ); ?>"
					data-ulike-append="<?php echo esc_attr( '<svg class="wpulike-svg-heart wpulike-svg-heart-pop one" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop two" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop three" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop four" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop five" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop six" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop seven" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop eight" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg><svg class="wpulike-svg-heart wpulike-svg-heart-pop nine" viewBox="0 0 32 29.6"><path d="M23.6,0c-3.4,0-6.3,2.7-7.6,5.6C14.7,2.7,11.8,0,8.4,0C3.8,0,0,3.8,0,8.4c0,9.4,9.5,11.9,16,21.2c6.1-9.3,16-12.1,16-21.2C32,3.8,28.2,0,23.6,0z"/></svg>' ); ?>"
					class="<?php echo esc_attr( $button_class ); ?>">
					<?php
						echo $up_vote_inner_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_ulike_kses() in WP_Ulike_Cta_Template.
						do_action( 'wp_ulike_inside_like_button', $wp_ulike_template );
					?>
					<svg class="wpulike-svg-heart wpulike-svg-heart-icon" viewBox="0 -28 512.00002 512" xmlns="http://www.w3.org/2000/svg">
					<path
						d="m471.382812 44.578125c-26.503906-28.746094-62.871093-44.578125-102.410156-44.578125-29.554687 0-56.621094 9.34375-80.449218 27.769531-12.023438 9.300781-22.917969 20.679688-32.523438 33.960938-9.601562-13.277344-20.5-24.660157-32.527344-33.960938-23.824218-18.425781-50.890625-27.769531-80.445312-27.769531-39.539063 0-75.910156 15.832031-102.414063 44.578125-26.1875 28.410156-40.613281 67.222656-40.613281 109.292969 0 43.300781 16.136719 82.9375 50.78125 124.742187 30.992188 37.394531 75.535156 75.355469 127.117188 119.3125 17.613281 15.011719 37.578124 32.027344 58.308593 50.152344 5.476563 4.796875 12.503907 7.4375 19.792969 7.4375 7.285156 0 14.316406-2.640625 19.785156-7.429687 20.730469-18.128907 40.707032-35.152344 58.328125-50.171876 51.574219-43.949218 96.117188-81.90625 127.109375-119.304687 34.644532-41.800781 50.777344-81.4375 50.777344-124.742187 0-42.066407-14.425781-80.878907-40.617188-109.289063zm0 0" />
					</svg>
				</button>
				<?php
					echo $display_counters ? sprintf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) ) : '';
					do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template );
				?>
			</div>
		<?php
			do_action( 'wp_ulike_inside_template', $wp_ulike_template );
		?>
		</div>
	<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean(); // data is now in here
	}
}