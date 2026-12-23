<?php
/**
 * Notification Bell block.
 *
 * @package WP_ULike
 * @var array $context Attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
echo WP_Ulike_Notification_Bell::render(
	array(
		'label'      => isset( $context['attributes']['label'] ) ? $context['attributes']['label'] : '',
		'show_label' => ! empty( $context['attributes']['showLabel'] ),
		'attributes' => get_block_wrapper_attributes( array( 'class' => 'wp-ulike-bell' ) ),
	)
);
