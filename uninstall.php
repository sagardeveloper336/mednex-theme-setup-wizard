<?php
/**
 * Runs when the plugin is deleted via the Plugins screen. Removes every
 * option and transient the wizard created; never touches imported content.
 *
 * @package Mednex\ThemeSetupWizard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$options = array(
	'mednex_tsw_activated_at',
	'mednex_tsw_complete',
	'mednex_tsw_do_activation_redirect',
	'mednex_tsw_notice_dismissed',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Clean up any per-user, per-demo id-map transients left over from an
// interrupted import (`mednex_tsw_idmap_{user_id}_{demo_id}`).
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_mednex\_tsw\_idmap\_%' OR option_name LIKE '\_transient\_timeout\_mednex\_tsw\_idmap\_%'"
);
