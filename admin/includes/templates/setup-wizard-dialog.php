<?php
/**
 * Fresh-install setup wizard markup.
 *
 * Every step shares one pattern: a soft "stage" that shows the choice, pill
 * answers under it, and a one-line hint for the answer in focus.
 *
 * @package WP_ULike
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$detected_note  = class_exists( 'WP_Ulike_Setup_Wizard' ) ? WP_Ulike_Setup_Wizard::detected_note() : '';
$has_buddypress = function_exists( 'is_buddypress' );
$has_bbpress    = function_exists( 'is_bbpress' );
$has_woo        = class_exists( 'WooCommerce' );
$has_pro        = defined( 'WP_ULIKE_PRO_VERSION' );
$likers_default = $has_buddypress || $has_bbpress;
$guest_hint     = $has_pro
	? __( 'Guests see a login popup, not a working like.', 'wp-ulike' )
	: __( 'Guests still see the button, and clicking it asks them to log in.', 'wp-ulike' );

// The wizard only offers the free styles. Pro styles live in Settings.
$all_templates = function_exists( 'wp_ulike_generate_templates_list' ) ? wp_ulike_generate_templates_list() : array();
$style_options = array();
if ( class_exists( 'WP_Ulike_Setup_Wizard' ) ) {
	foreach ( WP_Ulike_Setup_Wizard::selectable_templates() as $template_id ) {
		if ( isset( $all_templates[ $template_id ] ) ) {
			$style_options[ $template_id ] = $all_templates[ $template_id ];
		}
	}
}
$saved_settings = get_option( 'wp_ulike_settings', array() );
$current_style  = ( is_array( $saved_settings ) && ! empty( $saved_settings['posts_group']['template'] ) ) ? (string) $saved_settings['posts_group']['template'] : 'wpulike-default';
if ( ! isset( $style_options[ $current_style ] ) ) {
	// A saved style the wizard does not offer (a Pro style) is kept: nothing is pre-selected,
	// and finishing without picking one leaves it as it is.
	$current_style = ! empty( $saved_settings['posts_group']['template'] ) ? '' : 'wpulike-default';
}
$current_symbol = isset( $style_options[ $current_style ]['symbol'] ) ? $style_options[ $current_style ]['symbol'] : '';
?>
<div id="wp-ulike-setup-wizard-root" hidden>
	<div class="wp-ulike-setup" role="dialog" aria-modal="true" aria-labelledby="wp-ulike-setup-title" data-who="everyone" data-likers="no">
		<div class="wp-ulike-setup__backdrop"></div>
		<div class="wp-ulike-setup__card">
			<button type="button" class="wp-ulike-setup__close" data-setup-dismiss aria-label="<?php esc_attr_e( 'Close', 'wp-ulike' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>

			<p class="wp-ulike-setup__kicker"><?php esc_html_e( '30 seconds', 'wp-ulike' ); ?></p>
			<h2 id="wp-ulike-setup-title" class="wp-ulike-setup__title"><?php esc_html_e( 'Get likes working on your site', 'wp-ulike' ); ?></h2>
			<p class="wp-ulike-setup__lead"><?php esc_html_e( 'Four quick questions. We set up the rest for you.', 'wp-ulike' ); ?></p>
			<?php if ( ! empty( $detected_note ) ) : ?>
				<p class="wp-ulike-setup__detected"><?php echo esc_html( $detected_note ); ?></p>
			<?php endif; ?>

			<ol class="wp-ulike-setup__steps" aria-label="<?php esc_attr_e( 'Setup progress', 'wp-ulike' ); ?>">
				<li class="is-current" data-setup-step-label="1"><span class="wp-ulike-setup__step-dot">1</span><?php esc_html_e( 'Where', 'wp-ulike' ); ?></li>
				<li data-setup-step-label="2"><span class="wp-ulike-setup__step-dot">2</span><?php esc_html_e( 'How', 'wp-ulike' ); ?></li>
				<li data-setup-step-label="3"><span class="wp-ulike-setup__step-dot">3</span><?php esc_html_e( 'Who', 'wp-ulike' ); ?></li>
				<li data-setup-step-label="4"><span class="wp-ulike-setup__step-dot">4</span><?php esc_html_e( 'After', 'wp-ulike' ); ?></li>
			</ol>

			<form class="wp-ulike-setup__form" id="wp-ulike-setup-form">
				<section class="wp-ulike-setup__panel is-active" data-setup-panel="1" aria-labelledby="wp-ulike-setup-step-1-title">
					<h3 id="wp-ulike-setup-step-1-title" class="wp-ulike-setup__panel-title"><?php esc_html_e( 'What should people like?', 'wp-ulike' ); ?></h3>
					<p class="wp-ulike-setup__panel-desc"><?php esc_html_e( 'Unchecked places stay off. You will not hunt for this later.', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__stage wp-ulike-setup__stage--places" aria-hidden="true" data-setup-places></div>
					<div class="wp-ulike-setup__pills" role="group" aria-labelledby="wp-ulike-setup-step-1-title">
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="post" data-hint="<?php echo esc_attr( __( 'Each blog post.', 'wp-ulike' ) ); ?>" checked>
							<span><?php esc_html_e( 'Posts', 'wp-ulike' ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="comment" data-hint="<?php echo esc_attr( __( 'Readers like a reply they agree with.', 'wp-ulike' ) ); ?>" checked>
							<span><?php esc_html_e( 'Comments', 'wp-ulike' ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="home" data-hint="<?php echo esc_attr( __( 'Latest-posts front page. Can look busy.', 'wp-ulike' ) ); ?>">
							<span><?php esc_html_e( 'Homepage', 'wp-ulike' ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="archive" data-hint="<?php echo esc_attr( __( 'Category, tag, and author lists.', 'wp-ulike' ) ); ?>">
							<span><?php esc_html_e( 'Archives and categories', 'wp-ulike' ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="page" data-hint="<?php echo esc_attr( __( 'About, Contact, and other pages.', 'wp-ulike' ) ); ?>">
							<span><?php esc_html_e( 'Pages', 'wp-ulike' ); ?></span>
						</label>
						<?php if ( $has_woo ) : ?>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="product" data-hint="<?php echo esc_attr( __( 'WooCommerce product pages.', 'wp-ulike' ) ); ?>" checked>
							<span><?php esc_html_e( 'Products', 'wp-ulike' ); ?></span>
						</label>
						<?php endif; ?>
						<?php if ( $has_buddypress ) : ?>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="buddypress" data-hint="<?php echo esc_attr( __( 'BuddyPress stream and activity comments.', 'wp-ulike' ) ); ?>" checked>
							<span><?php esc_html_e( 'Activity', 'wp-ulike' ); ?></span>
						</label>
						<?php endif; ?>
						<?php if ( $has_bbpress ) : ?>
						<label class="wp-ulike-setup__pill">
							<input type="checkbox" name="surfaces[]" value="bbpress" data-hint="<?php echo esc_attr( __( 'bbPress topics and replies.', 'wp-ulike' ) ); ?>" checked>
							<span><?php esc_html_e( 'Forums', 'wp-ulike' ); ?></span>
						</label>
						<?php endif; ?>
					</div>
					<p class="wp-ulike-setup__hint" data-setup-hint="surfaces[]" aria-live="polite"></p>
					<p class="wp-ulike-setup__error" data-setup-error hidden></p>
				</section>

				<section class="wp-ulike-setup__panel" data-setup-panel="2" hidden aria-labelledby="wp-ulike-setup-step-2-title">
					<h3 id="wp-ulike-setup-step-2-title" class="wp-ulike-setup__panel-title"><?php esc_html_e( 'How should it look?', 'wp-ulike' ); ?></h3>
					<p class="wp-ulike-setup__panel-desc"><?php esc_html_e( 'You can change it any time in Settings.', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__stage" aria-hidden="true">
						<span class="wp-ulike-setup__line wp-ulike-setup__line--title"></span>
						<span class="wp-ulike-setup__line"></span>
						<span class="wp-ulike-setup__line wp-ulike-setup__line--short"></span>
						<img class="wp-ulike-setup__stage-img" data-setup-stage-img src="<?php echo esc_url( $current_symbol ); ?>" alt="">
					</div>
					<div class="wp-ulike-setup__pills" role="radiogroup" aria-labelledby="wp-ulike-setup-step-2-title">
						<?php foreach ( $style_options as $template_id => $template_args ) : ?>
							<label class="wp-ulike-setup__pill">
								<input type="radio" name="template" value="<?php echo esc_attr( $template_id ); ?>" data-symbol="<?php echo esc_url( isset( $template_args['symbol'] ) ? $template_args['symbol'] : '' ); ?>"<?php checked( $current_style, $template_id ); ?>>
								<span><?php echo esc_html( isset( $template_args['name'] ) ? $template_args['name'] : $template_id ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<p class="wp-ulike-setup__hint">
						<?php
						echo $has_pro
							? esc_html__( 'Your Pro styles are in Settings.', 'wp-ulike' )
							: esc_html__( 'More styles are available in Pro.', 'wp-ulike' );
						?>
					</p>
					<input type="hidden" name="template_comment" value="">
				</section>

				<section class="wp-ulike-setup__panel" data-setup-panel="3" hidden aria-labelledby="wp-ulike-setup-step-3-title">
					<h3 id="wp-ulike-setup-step-3-title" class="wp-ulike-setup__panel-title"><?php esc_html_e( 'Who can like?', 'wp-ulike' ); ?></h3>
					<p class="wp-ulike-setup__panel-desc"><?php esc_html_e( 'Pick members-only only if this is a private or membership site.', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__stage wp-ulike-setup__stage--rows" aria-hidden="true">
						<div class="wp-ulike-setup__row wp-ulike-setup__row--guest">
							<span class="wp-ulike-setup__avatar" aria-hidden="true"></span>
							<span class="wp-ulike-setup__arrow">&rarr;</span>
							<img class="wp-ulike-setup__stage-img wp-ulike-setup__stage-img--inline" data-setup-stage-img src="<?php echo esc_url( $current_symbol ); ?>" alt="">
							<span class="wp-ulike-setup__chip wp-ulike-setup__chip--locked"><svg class="wp-ulike-setup__chip-icon" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg> <?php esc_html_e( 'Log in to like', 'wp-ulike' ); ?></span>
						</div>
						<div class="wp-ulike-setup__row wp-ulike-setup__row--member">
							<span class="wp-ulike-setup__avatar wp-ulike-setup__avatar--member" aria-hidden="true"></span>
							<span class="wp-ulike-setup__arrow">&rarr;</span>
							<img class="wp-ulike-setup__stage-img wp-ulike-setup__stage-img--inline" data-setup-stage-img src="<?php echo esc_url( $current_symbol ); ?>" alt="">
						</div>
					</div>
					<div class="wp-ulike-setup__pills" role="radiogroup" aria-labelledby="wp-ulike-setup-step-3-title">
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="who_can_vote" value="everyone" checked data-hint="<?php echo esc_attr( __( 'Blogs, shops, and public sites. One click.', 'wp-ulike' ) ); ?>">
							<span><?php echo esc_html( __( 'Anyone visiting', 'wp-ulike' ) ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="who_can_vote" value="logged_in" data-hint="<?php echo esc_attr( $guest_hint ); ?>">
							<span><?php echo esc_html( __( 'Members only', 'wp-ulike' ) ); ?></span>
						</label>
					</div>
					<p class="wp-ulike-setup__hint" data-setup-hint="who_can_vote" aria-live="polite"></p>
				</section>

				<section class="wp-ulike-setup__panel" data-setup-panel="4" hidden aria-labelledby="wp-ulike-setup-step-4-title">
					<h3 id="wp-ulike-setup-step-4-title" class="wp-ulike-setup__panel-title"><?php esc_html_e( 'After they like', 'wp-ulike' ); ?></h3>
					<p class="wp-ulike-setup__panel-desc"><?php esc_html_e( 'Undo a mis-click, then keep the vote. Names are optional social proof.', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__stage wp-ulike-setup__stage--rows" aria-hidden="true">
						<div class="wp-ulike-setup__row">
							<img class="wp-ulike-setup__stage-img wp-ulike-setup__stage-img--inline" data-setup-stage-img src="<?php echo esc_url( $current_symbol ); ?>" alt="">
							<span class="wp-ulike-setup__undo">
								<span class="wp-ulike-setup__undo-swap">&#8644;</span>
								<span class="wp-ulike-setup__undo-lock"><svg class="wp-ulike-setup__chip-icon" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg></span>
							</span>
							<span class="wp-ulike-setup__faces"><i></i><i></i><i></i></span>
						</div>
					</div>
					<p class="wp-ulike-setup__block-title"><?php esc_html_e( 'Can they take a like back?', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__pills" role="radiogroup" aria-label="<?php esc_attr_e( 'Can they take a like back?', 'wp-ulike' ); ?>">
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="unlike_rule" value="allow" checked data-hint="<?php echo esc_attr( __( 'Click again whenever to remove the like.', 'wp-ulike' ) ); ?>">
							<span><?php echo esc_html( __( 'Unlike anytime', 'wp-ulike' ) ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="unlike_rule" value="once" data-hint="<?php echo esc_attr( __( 'Undo a mis-click. Then the vote stays.', 'wp-ulike' ) ); ?>">
							<span><?php echo esc_html( __( 'Unlike once, then lock', 'wp-ulike' ) ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="unlike_rule" value="lock" data-hint="<?php echo esc_attr( __( 'No undo. Best for contests.', 'wp-ulike' ) ); ?>">
							<span><?php echo esc_html( __( 'Lock the first like', 'wp-ulike' ) ); ?></span>
						</label>
					</div>
					<p class="wp-ulike-setup__hint" data-setup-hint="unlike_rule" aria-live="polite"></p>
					<p class="wp-ulike-setup__block-title"><?php esc_html_e( 'Show who liked?', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__pills" role="radiogroup" aria-label="<?php esc_attr_e( 'Show who liked?', 'wp-ulike' ); ?>">
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="show_likers" value="yes" data-hint="<?php echo esc_attr( __( 'Social proof. Best for communities and forums.', 'wp-ulike' ) ); ?>"<?php checked( $likers_default ); ?>>
							<span><?php echo esc_html( __( 'Yes, show names', 'wp-ulike' ) ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="show_likers" value="no" data-hint="<?php echo esc_attr( __( 'Just the button and count. Best for blogs and shops.', 'wp-ulike' ) ); ?>"<?php checked( ! $likers_default ); ?>>
							<span><?php echo esc_html( __( 'No, keep it clean', 'wp-ulike' ) ); ?></span>
						</label>
					</div>
					<p class="wp-ulike-setup__hint" data-setup-hint="show_likers" aria-live="polite"></p>
					<p class="wp-ulike-setup__block-title"><?php esc_html_e( 'Notify members when they get likes?', 'wp-ulike' ); ?></p>
					<div class="wp-ulike-setup__pills" role="radiogroup" aria-label="<?php esc_attr_e( 'Notify members when they get likes?', 'wp-ulike' ); ?>">
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="bell" value="yes" data-hint="<?php echo esc_attr( __( 'A notification bell for logged-in members. You choose where it goes next.', 'wp-ulike' ) ); ?>">
							<span><?php esc_html_e( 'Yes, with a bell', 'wp-ulike' ); ?></span>
						</label>
						<label class="wp-ulike-setup__pill">
							<input type="radio" name="bell" value="no" checked data-hint="<?php echo esc_attr( __( 'You can turn it on later in Overview.', 'wp-ulike' ) ); ?>">
							<span><?php esc_html_e( 'Not now', 'wp-ulike' ); ?></span>
						</label>
					</div>
					<p class="wp-ulike-setup__hint" data-setup-hint="bell" aria-live="polite"></p>
				</section>
			</form>

			<p class="wp-ulike-setup__recap" data-setup-recap aria-live="polite" hidden></p>

			<section class="wp-ulike-setup__success" data-setup-success hidden>
				<span class="wp-ulike-setup__tick" aria-hidden="true">&#10003;</span>
				<h3 class="wp-ulike-setup__panel-title"><?php esc_html_e( 'You are set', 'wp-ulike' ); ?></h3>
				<p class="wp-ulike-setup__panel-desc" data-setup-success-text></p>
				<?php if ( WP_Ulike_Weekly_Summary::is_enabled() ) : ?>
					<p class="wp-ulike-setup__hint"><?php esc_html_e( 'Every Monday you get one short email with your likes. You can turn it off on the Overview.', 'wp-ulike' ); ?></p>
				<?php endif; ?>
				<div class="wp-ulike-setup__success-actions" data-setup-success-actions hidden>
					<a class="button button-primary" href="#" data-setup-open-settings><?php esc_html_e( 'Open settings', 'wp-ulike' ); ?></a>
					<a class="button" href="#" target="_blank" rel="noopener" data-setup-view-site><?php esc_html_e( 'See it on your site', 'wp-ulike' ); ?></a>
				</div>
			</section>

			<div class="wp-ulike-setup__footer">
				<button type="button" class="button-link wp-ulike-setup__skip" data-setup-save><?php esc_html_e( 'Use these choices', 'wp-ulike' ); ?></button>
				<div class="wp-ulike-setup__nav">
					<button type="button" class="button" data-setup-back hidden><?php esc_html_e( 'Back', 'wp-ulike' ); ?></button>
					<button type="button" class="button button-primary" data-setup-next><?php esc_html_e( 'Continue', 'wp-ulike' ); ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
