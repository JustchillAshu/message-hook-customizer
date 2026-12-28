<?php
/**
 * Removes all settings when the plugin is deleted.
 *
 * @package Message_Hook_Customizer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

foreach ( array( 'mhc_messages', 'mhc_message_to_display', 'mhc_hook_name', 'mhc_additional_css' ) as $mhc_option ) {
    delete_option( $mhc_option );
}
