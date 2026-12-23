<?php
/**
 * Include Files
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

// Pulse Ledger storage engine.
require_once __DIR__ . '/pulse-ledger/bootstrap.php';

// Functions
include_once( 'functions/utilities.php' );
include_once( 'functions/general.php' );
include_once( 'functions/meta.php' );
include_once( 'functions/templates.php' );
include_once( 'functions/counter.php' );
include_once( 'functions/content-types.php' );
include_once( 'functions/queries.php' );

// Hooks
include_once( 'hooks/general.php' );
include_once( 'hooks/privacy.php' );
include_once( 'hooks/shortcodes.php' );
include_once( 'hooks/third-party.php' );

// Blocks
include_once( 'blocks/index.php' );
// ULike Hub: new likes and hints in the admin bar (users who can see Statistics only).
WP_Ulike_Hub::init();

// WordPress Abilities: read-only stats for AI assistants and connected tools.
require_once __DIR__ . '/classes/class-wp-ulike-abilities.php';
WP_Ulike_Abilities::init();

// Optional weekly email summary (off until an administrator turns it on).
require_once __DIR__ . '/classes/class-wp-ulike-weekly-summary.php';
require_once __DIR__ . '/classes/class-wp-ulike-assistant.php';
require_once __DIR__ . '/classes/class-wp-ulike-quick-settings.php';
WP_Ulike_Weekly_Summary::init();
WP_Ulike_Assistant::init();
WP_Ulike_Quick_Settings::init();

// Member notifications (off until an administrator switches the feature on).
require_once __DIR__ . '/notifications/class-wp-ulike-notifications.php';
WP_Ulike_Notifications::init();

// Texts reworded in Settings > Translations > Strings.
WP_Ulike_Texts::init();
if ( is_admin() ) {
	WP_Ulike_Texts_Transfer::init();
}
