<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Date fields supported by the native event editor and legacy integrations.
 *
 * The "wpcf-*" keys are Toolset Types fields used by sites that stored event
 * dates before the native licinio_event fields existed.
 */
function get_event_start_meta_keys(): array {
	/**
	 * Filters the post meta keys read as an event's start date, in priority order.
	 *
	 * @param string[] $keys Meta keys.
	 */
	return (array) apply_filters('licinio_calendar_start_meta_keys', [
		'_licinio_event_start_date',
		'wpcf-data-inizio',
		'wpcf-siot-formazione-data',
		'wpcf-data-evento',
		'wpcf-data-da-visualizzare',
	]);
}

function get_event_end_meta_keys(): array {
	/**
	 * Filters the post meta keys read as an event's end date, in priority order.
	 *
	 * @param string[] $keys Meta keys.
	 */
	return (array) apply_filters('licinio_calendar_end_meta_keys', [
		'_licinio_event_end_date',
		'wpcf-siot-formazione-data-fine',
		'wpcf-data-fine',
	]);
}

/** WP_Query meta_query matching posts that carry any supported start date. */
function get_event_date_meta_query(): array {
	$meta_query = ['relation' => 'OR'];
	foreach (get_event_start_meta_keys() as $key) {
		$meta_query[] = ['key' => $key, 'compare' => 'EXISTS'];
	}
	return $meta_query;
}

/**
 * Turn a comma-separated post type list into public post types only.
 *
 * Block attributes, shortcode attributes and REST parameters all feed this,
 * so anything that is not a registered public post type is dropped. Falls
 * back to licinio_event when nothing valid remains.
 */
function sanitize_event_post_types($post_types): array {
	$allowed = get_post_types(['public' => true]);
	$types   = array_filter(
		array_map('sanitize_key', explode(',', (string) $post_types)),
		static fn(string $type): bool => isset($allowed[$type])
	);
	return $types ? array_values(array_unique($types)) : ['licinio_event'];
}

/** The site timezone as an identifier, or UTC when the site uses a raw offset. */
function get_site_timezone_identifier(): string {
	$timezone = wp_timezone_string();
	return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'UTC';
}

/** Timezone passed to FullCalendar: the plugin setting, else the site timezone. */
function get_calendar_timezone(): string {
	$settings = get_option('licinio_calendar_settings', []);
	$timezone = is_array($settings) ? (string) ($settings['default_timezone'] ?? '') : '';
	return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : get_site_timezone_identifier();
}

function get_event_date_value(int $post_id, array $keys): string {
	foreach ($keys as $key) {
		$value = get_post_meta($post_id, $key, true);
		if ('' !== (string) $value) {
			return (string) $value;
		}
	}

	return '';
}

/** Convert a stored timestamp or date string to a Unix timestamp. */
function event_date_to_timestamp($value): ?int {
	if ('' === (string) $value || null === $value) {
		return null;
	}

	if (is_numeric($value)) {
		return (int) $value;
	}

	try {
		return (new \DateTimeImmutable((string) $value, wp_timezone()))->getTimestamp();
	} catch (\Exception $exception) {
		return null;
	}
}

function get_event_start_timestamp(int $post_id): ?int {
	return event_date_to_timestamp(get_event_date_value($post_id, get_event_start_meta_keys()));
}

function get_event_end_timestamp(int $post_id): ?int {
	return event_date_to_timestamp(get_event_date_value($post_id, get_event_end_meta_keys()));
}

/**
 * Check whether an event is fully booked (i.e. booked count >= max attendees).
 *
 * @param  int $post_id The event post ID.
 * @return bool
 */
function is_event_full(int $post_id): bool {
	$max = (int) get_post_meta($post_id, '_licinio_event_max_attendees', true);
	if ($max <= 0) {
		return false; // Unlimited capacity.
	}
	$booked = (int) get_post_meta($post_id, '_licinio_event_booked_count', true);
	return $booked >= $max;
}

/**
 * Get the number of remaining available slots for an event.
 *
 * Returns 0 for unlimited events (capacity not set).
 *
 * @param  int $post_id The event post ID.
 * @return int
 */
function get_available_slots(int $post_id): int {
	$max = (int) get_post_meta($post_id, '_licinio_event_max_attendees', true);
	if ($max <= 0) {
		return 0; // Unlimited — no slot limit shown.
	}
	$booked = (int) get_post_meta($post_id, '_licinio_event_booked_count', true);
	return max(0, $max - $booked);
}

/**
 * Get the event poster image URL for a given post.
 *
 * Returns the URL of the dedicated poster image (_licinio_event_poster_id) if set.
 * Falls back to the WordPress featured image (post thumbnail) if available.
 * Falls back to an empty string if neither exists.
 *
 * @param  int    $post_id  The post ID.
 * @param  string $size     Image size (e.g. 'full', 'medium', 'large').
 *                          Default 'medium'.
 * @return string           The image URL, or an empty string.
 */
function get_event_poster_url(int $post_id, string $size = 'medium'): string {
	$poster_id = get_post_meta($post_id, '_licinio_event_poster_id', true);

	if (!empty($poster_id)) {
		$image = wp_get_attachment_image_src((int) $poster_id, $size);
		if ($image) {
			return $image[0];
		}
	}

	// Fall back to featured image.
	$thumb_id = get_post_thumbnail_id($post_id);
	if ($thumb_id) {
		$image = wp_get_attachment_image_src($thumb_id, $size);
		if ($image) {
			return $image[0];
		}
	}

	return '';
}
