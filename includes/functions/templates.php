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
			),
			'wpulike-crown' => array(
				'name'            => esc_html__('Crown', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_crown_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/crown.svg?v=5',
				'is_text_support' => false
			),
			'wpulike-confetti' => array(
				'name'            => esc_html__('Confetti', 'wp-ulike'),
				'callback'        => 'wp_ulike_set_confetti_template',
				'symbol'          => WP_ULIKE_ASSETS_URL . '/img/templates/confetti.svg?v=9',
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

if ( ! function_exists( 'wp_ulike_mark_icon_selectors' ) ) {
	/**
	 * Customizer fill targets for the Crown and Confetti icons.
	 *
	 * @param string $context Extra selector between the template and the icon.
	 * @return string
	 */
	function wp_ulike_mark_icon_selectors( $context = '' ) {
		$selectors = array();

		foreach ( array( '.wpulike-crown', '.wpulike-confetti' ) as $template ) {
			$scope = trim( $template . ' ' . $context );
			foreach ( array( '.wpulike-svg-mark', '.wpulike-svg-mark path', '.wpulike-svg-mark circle' ) as $node ) {
				$selectors[] = $scope . ' ' . $node;
			}
		}

		return implode( ', ', $selectors );
	}
}

if ( ! function_exists( 'wp_ulike_get_template_scope_config' ) ) {
	/**
	 * How the customizer limits a style to one template.
	 *
	 * The admin app is plugin-agnostic: it receives these values with the
	 * schema and never hardcodes a class name. The PHP CSS generator reads the
	 * same values, so the live preview and the saved CSS always agree.
	 *
	 * @return array {
	 *     @type string   $values_key   Where per-template values are stored.
	 *     @type string   $class_prefix Prefix of the class every template wrapper carries.
	 *     @type string   $token        Part of a global selector that means "every template".
	 *     @type string   $root         Wrapper selector that scopes a bare selector.
	 *     @type string[] $strip        Fragments dropped once a selector is scoped.
	 * }
	 */
	function wp_ulike_get_template_scope_config() {
		$strip = array();
		foreach ( wp_ulike_get_fixed_layout_templates() as $template ) {
			$strip[] = ':not(.' . $template . ')';
		}

		return apply_filters( 'wp_ulike_template_scope_config', array(
			'values_key'   => 'template_styles',
			'class_prefix' => 'wpulike-style-',
			'token'        => ':not(.wpulike-engagement-template)',
			'root'         => '.wpulike',
			'strip'        => $strip,
		) );
	}
}

if ( ! function_exists( 'wp_ulike_get_fixed_layout_templates' ) ) {
	/**
	 * Templates drawn on a fixed layout. Global size, padding and margin rules
	 * skip them, so a saved global value cannot deform their artwork. They can
	 * still be given their own values.
	 *
	 * @return string[] Wrapper class names.
	 */
	function wp_ulike_get_fixed_layout_templates() {
		return (array) apply_filters( 'wp_ulike_fixed_layout_templates', array( 'wpulike-crown', 'wpulike-confetti' ) );
	}
}

if ( ! function_exists( 'wp_ulike_get_layout_scope_selector' ) ) {
	/**
	 * Selector prefix for global layout rules (all templates but the fixed-layout ones).
	 *
	 * @return string
	 */
	function wp_ulike_get_layout_scope_selector() {
		$config = wp_ulike_get_template_scope_config();
		return $config['root'] . $config['token'] . implode( '', $config['strip'] );
	}
}

if ( ! function_exists( 'wp_ulike_get_template_style_class' ) ) {
	/**
	 * The class every wrapper of a template carries, e.g. wpulike-style-wpulike-crown.
	 *
	 * @param string $style Template key.
	 * @return string
	 */
	function wp_ulike_get_template_style_class( $style ) {
		$config = wp_ulike_get_template_scope_config();
		return $config['class_prefix'] . sanitize_html_class( (string) $style );
	}
}

if ( ! function_exists( 'wp_ulike_get_template_class_names' ) ) {
	/**
	 * Wrapper class names a template goes by in selectors: its key, and the
	 * shorter name Pro templates print (wp-ulike-fave-star prints
	 * wpulike-fave-star), unless that name is the key of another template.
	 * Only registered templates get the shorter names.
	 *
	 * @param string $style Template key.
	 * @return string[] Class names without the dot.
	 */
	function wp_ulike_get_template_class_names( $style ) {
		$names = array( $style );
		$taken = function_exists( 'wp_ulike_generate_templates_list' ) ? array_keys( (array) wp_ulike_generate_templates_list() ) : array();

		if ( in_array( $style, $taken, true ) ) {
			$rest  = preg_replace( '/^(?:wp-ulike|wpulike)-(?:pro-)?/', '', $style );
			foreach ( array( 'wpulike-' . $rest, 'wpulike-' . str_replace( '-', '', $rest ) ) as $name ) {
				if ( ! in_array( $name, $taken, true ) ) {
					$names[] = $name;
				}
			}
		}

		return array_values( array_unique( apply_filters( 'wp_ulike_customizer_template_class_names', $names, $style ) ) );
	}
}

if ( ! function_exists( 'wp_ulike_get_mark_level' ) ) {
	/**
	 * How loved an item is, as a tier from 0 to 3, for the celebration templates.
	 *
	 * The tier is printed as data-wpulike-level and drawn by CSS: Crown adds
	 * pearls to its ring and Confetti leaves paper on the floor. It is read
	 * when the page renders, so it moves on the next load, not on each click.
	 *
	 * @param int|string $total Total likes.
	 * @return int 0 to 3
	 */
	function wp_ulike_get_mark_level( $total ) {
		$total = (int) $total;
		$steps = apply_filters( 'wp_ulike_mark_level_steps', array( 10, 100, 1000 ) );
		$level = 0;

		foreach ( array_values( (array) $steps ) as $index => $minimum ) {
			if ( $total >= (int) $minimum ) {
				$level = $index + 1;
			}
		}

		return min( 3, $level );
	}
}

if ( ! function_exists( 'wp_ulike_set_crown_template' ) ) {
	/**
	 * Crown. A coronation: the ring closes, the crown drops, three jewels glint.
	 * A well-liked item carries pearls on its ring (see wp_ulike_get_mark_level()).
	 * Icon paths are Phosphor Icons (MIT).
	 *
	 * @param array $wp_ulike_template Template args.
	 * @return string
	 */
	function wp_ulike_set_crown_template( array $wp_ulike_template ) {
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		extract( $wp_ulike_template ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		$off = 'M248,80a28,28,0,1,0-51.12,15.77l-26.79,33L146,73.4a28,28,0,1,0-36.06,0L85.91,128.74l-26.79-33a28,28,0,1,0-26.6,12L47,194.63A16,16,0,0,0,62.78,208H193.22A16,16,0,0,0,209,194.63l14.47-86.85A28,28,0,0,0,248,80ZM128,40a12,12,0,1,1-12,12A12,12,0,0,1,128,40ZM24,80A12,12,0,1,1,36,92,12,12,0,0,1,24,80ZM193.22,192H62.78L48.86,108.52,81.79,149A8,8,0,0,0,88,152a7.83,7.83,0,0,0,1.08-.07,8,8,0,0,0,6.26-4.74l29.3-67.4a27,27,0,0,0,6.72,0l29.3,67.4a8,8,0,0,0,6.26,4.74A7.83,7.83,0,0,0,168,152a8,8,0,0,0,6.21-3l32.93-40.52ZM220,92a12,12,0,1,1,12-12A12,12,0,0,1,220,92Z';
		$on  = 'M248,80a28,28,0,1,0-51.12,15.77l-26.79,33L146,73.4a28,28,0,1,0-36.06,0L85.91,128.74l-26.79-33a28,28,0,1,0-26.6,12L47,194.63A16,16,0,0,0,62.78,208H193.22A16,16,0,0,0,209,194.63l14.47-86.85A28,28,0,0,0,248,80ZM128,40a12,12,0,1,1-12,12A12,12,0,0,1,128,40ZM24,80A12,12,0,1,1,36,92,12,12,0,0,1,24,80ZM220,92a12,12,0,1,1,12-12A12,12,0,0,1,220,92Z';
		?>
		<div class="wpulike wpulike-crown <?php echo esc_attr( $wrapper_class ); ?>" data-wpulike-level="<?php echo esc_attr( ! empty( $display_counters ) ? wp_ulike_get_mark_level( $total_likes ) : 0 ); ?>" <?php echo esc_attr( $attributes ); ?>>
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
					<span class="wpulike-stage" aria-hidden="true">
						<svg class="wpulike-crown-ring" viewBox="0 0 44 44" focusable="false">
							<circle class="wpulike-crown-track" cx="22" cy="22" r="20"></circle>
							<circle class="wpulike-crown-draw" cx="22" cy="22" r="20"></circle>
						</svg>
						<span class="wpulike-mark">
							<svg class="wpulike-svg-mark wpulike-svg-mark-off" viewBox="0 0 256 256" focusable="false"><path fill="currentColor" d="<?php echo esc_attr( $off ); ?>"/></svg>
							<svg class="wpulike-svg-mark wpulike-svg-mark-on" viewBox="0 0 256 256" focusable="false"><path fill="currentColor" d="<?php echo esc_attr( $on ); ?>"/></svg>
						</span>
						<span class="wpulike-crown-gems"><i></i><i></i><i></i></span>
						<span class="wpulike-crown-pearls"><i></i><i></i><i></i><i></i><i></i></span>
					</span>
					<?php
						if ( ! empty( $display_counters ) ) {
							printf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) );
						}
					?>
				</button>
				<?php do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template ); ?>
			</div>
		<?php do_action( 'wp_ulike_inside_template', $wp_ulike_template ); ?>
		</div>
		<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean();
	}
}

if ( ! function_exists( 'wp_ulike_set_confetti_template' ) ) {
	/**
	 * Confetti. Paper with gravity: the popper fires, the paper falls and
	 * lands under the count, where it stays. A well-liked item has dust on the
	 * floor before anyone clicks (see wp_ulike_get_mark_level()).
	 * Icon paths are Phosphor Icons (MIT).
	 *
	 * @param array $wp_ulike_template Template args.
	 * @return string
	 */
	function wp_ulike_set_confetti_template( array $wp_ulike_template ) {
		ob_start();
		do_action( 'wp_ulike_before_template', $wp_ulike_template );
		extract( $wp_ulike_template ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		$off = 'M111.49,52.63a15.8,15.8,0,0,0-26,5.77L33,202.78A15.83,15.83,0,0,0,47.76,224a16,16,0,0,0,5.46-1l144.37-52.5a15.8,15.8,0,0,0,5.78-26Zm-8.33,135.21-35-35,13.16-36.21,58.05,58.05Zm-55,20,14-38.41,24.45,24.45ZM156,168.64,87.36,100l13-35.87,91.43,91.43ZM160,72a37.8,37.8,0,0,1,3.84-15.58C169.14,45.83,179.14,40,192,40c6.7,0,11-2.29,13.65-7.21A22,22,0,0,0,208,23.94,8,8,0,0,1,224,24c0,12.86-8.52,32-32,32-6.7,0-11,2.29-13.65,7.21A22,22,0,0,0,176,72.06,8,8,0,0,1,160,72ZM136,40V16a8,8,0,0,1,16,0V40a8,8,0,0,1-16,0Zm101.66,82.34a8,8,0,1,1-11.32,11.31l-16-16a8,8,0,0,1,11.32-11.32Zm4.87-42.75-24,8a8,8,0,0,1-5.06-15.18l24-8a8,8,0,0,1,5.06,15.18Z';
		$on  = 'M111.49,52.63a15.8,15.8,0,0,0-26,5.77L33,202.78A15.83,15.83,0,0,0,47.76,224a16,16,0,0,0,5.46-1l144.37-52.5a15.8,15.8,0,0,0,5.78-26ZM65.14,161.13l19.2-52.79,63.32,63.32-52.8,19.2ZM160,72a37.8,37.8,0,0,1,3.84-15.58C169.14,45.83,179.14,40,192,40c6.7,0,11-2.29,13.65-7.21A22,22,0,0,0,208,23.94,8,8,0,0,1,224,24c0,12.86-8.52,32-32,32-6.7,0-11,2.29-13.65,7.21A22,22,0,0,0,176,72.06,8,8,0,0,1,160,72ZM136,40V16a8,8,0,0,1,16,0V40a8,8,0,0,1-16,0Zm101.66,82.34a8,8,0,1,1-11.32,11.31l-16-16a8,8,0,0,1,11.32-11.32Zm4.87-42.75-24,8a8,8,0,0,1-5.06-15.18l24-8a8,8,0,0,1,5.06,15.18Z';
		?>
		<div class="wpulike wpulike-confetti <?php echo esc_attr( $wrapper_class ); ?>" data-wpulike-level="<?php echo esc_attr( ! empty( $display_counters ) ? wp_ulike_get_mark_level( $total_likes ) : 0 ); ?>" <?php echo esc_attr( $attributes ); ?>>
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
					<span class="wpulike-stage" aria-hidden="true">
						<span class="wpulike-mark">
							<svg class="wpulike-svg-mark wpulike-svg-mark-off" viewBox="0 0 256 256" focusable="false"><path fill="currentColor" d="<?php echo esc_attr( $off ); ?>"/></svg>
							<svg class="wpulike-svg-mark wpulike-svg-mark-on" viewBox="0 0 256 256" focusable="false"><path fill="currentColor" d="<?php echo esc_attr( $on ); ?>"/></svg>
						</span>
						<span class="wpulike-confetti-burst"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
					</span>
					<?php
						if ( ! empty( $display_counters ) ) {
							printf( '<span class="count-box wp_ulike_counter_up" data-ulike-counter-value="%s"></span>', esc_attr( $formatted_total_likes ) );
						}
					?>
				</button>
				<?php do_action( 'wp_ulike_after_up_vote_button', $wp_ulike_template ); ?>
			</div>
		<?php do_action( 'wp_ulike_inside_template', $wp_ulike_template ); ?>
		</div>
		<?php
		do_action( 'wp_ulike_after_template', $wp_ulike_template );
		return ob_get_clean();
	}
}