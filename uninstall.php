<?php
/**
 * Remove Licinio Event Calendar settings when the plugin is deleted.
 *
 * Events, event categories and their post meta are site content, so they are
 * deliberately kept: deleting the plugin must not delete a site's events.
 *
 * @package LicinioEventCalendar
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'licinio_calendar_settings' );

delete_option( 'licinio_event_calendar_preferences' );
