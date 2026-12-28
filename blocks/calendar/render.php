<?php
/**
 * Render callback template for the Licinio Event Calendar block.
 *
 * Outputs a <div> container for FullCalendar v6 and enqueues the
 * necessary scripts / styles on the frontend.
 *
 * @package LicinioEventCalendar
 *
 * @var array $attributes Block attributes (category, period, post_type).
 */

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

// Enqueue FullCalendar v6 bundle (JS + CSS injected at runtime).
wp_enqueue_script(
	'licinio-fullcalendar',
	plugins_url('js/fullcalendar.min.js', LICINIO_EVENT_CALENDAR_FILE),
	[],
	'6.1.21',
	true
);

// Enqueue the block view script that bootstraps FullCalendar.
wp_enqueue_script(
	'licinio-event-calendar-block-view',
	plugins_url('blocks/calendar/view.js', LICINIO_EVENT_CALENDAR_FILE),
	['licinio-fullcalendar'],
	LICINIO_EVENT_CALENDAR_VERSION,
	true
);

// Pass shared settings and the REST URL to the view script. Per-instance
// attributes are read from the wrapper's data-* attributes.
wp_localize_script(
	'licinio-event-calendar-block-view',
	'licinioCalendarBlock',
	[
		'restUrl'     => esc_url_raw(rest_url('licinio-event-calendar/v1/events')),
		'nonce'       => wp_create_nonce('wp_rest'),
		'category'    => esc_attr($attributes['category'] ?? ''),
		'period'      => esc_attr($attributes['period'] ?? 'week'),
		'postType'    => esc_attr($attributes['post_type'] ?? ''),
		'maxEvents'   => (int) ($attributes['max_events'] ?? 10),
		'locale'      => strtolower((string) strtok(get_locale(), '_')),
		'timeZone'    => get_calendar_timezone(),
		'buttonText'  => [
			'today' => __('Today', 'licinio-event-calendar'),
			'month' => __('Month', 'licinio-event-calendar'),
			'week'  => __('Week', 'licinio-event-calendar'),
			'day'   => __('Day', 'licinio-event-calendar'),
			'list'  => __('List', 'licinio-event-calendar'),
		],
		'initialDate' => current_time('Y-m-d'),
	]
);

$wrapper_attributes = get_block_wrapper_attributes([
	'id'              => wp_unique_id('licinio-event-calendar-block-'),
	'class'           => 'licinio-event-calendar-block',
	'role'            => 'region',
	'aria-label'      => __('Event Calendar', 'licinio-event-calendar'),
	'data-category'   => (string) ($attributes['category'] ?? ''),
	'data-period'     => (string) ($attributes['period'] ?? 'week'),
	'data-post-type'  => (string) ($attributes['post_type'] ?? ''),
	'data-max-events' => (string) ((int) ($attributes['max_events'] ?? 10)),
]);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>></div>
