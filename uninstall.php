<?php
/**
 * Remove MF Calendar settings when the plugin is deleted.
 *
 * Events, event categories and their post meta are site content, so they are
 * deliberately kept: deleting the plugin must not delete a site's events.
 *
 * @package MfCalendar
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mf_calendar_settings' );
