<?php
/**
 * Include admin files
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

// Register admin pages
new wp_ulike_admin_pages();

// Include assets
new wp_ulike_admin_assets();

// Trust, onboarding, health checks (autoload + file-level init hooks).
WP_Ulike_Overview::init();
WP_Ulike_Health::init();
WP_Ulike_Deactivation_Feedback::init();
WP_Ulike_Help_Beacon::init();
WP_Ulike_Setup_Wizard::init();
WP_Ulike_Activation_Pointer::init();
WP_Ulike_Feature_Pointer::init();

// include about menu functions
require_once( WP_ULIKE_ADMIN_DIR . '/admin-functions.php');
// include logs menu functions
require_once( WP_ULIKE_ADMIN_DIR . '/admin-hooks.php');