<?php
/**
 * Remove the plugin's options and scheduled event on uninstall. Orders keep their meta.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'artcs_settings' );
delete_option( 'artcs_rates' );
wp_clear_scheduled_hook( 'artcs_update_rates' );
