<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/** Backwards-compatible shortcode wrappers for every public layout. */
class Shortcodes {

	public static function init(): void {
		add_shortcode('licinio_calendar', [self::class, 'calendar']);
		add_shortcode('licinio_event_list', [self::class, 'event_list']);
		add_shortcode('licinio_category_view', [self::class, 'category_view']);
		add_shortcode('licinio_event_category_view', [self::class, 'category_view']);
		add_shortcode('licinio_timeline', [self::class, 'timeline']);
		add_shortcode('licinio_event_timeline', [self::class, 'timeline']);
	}

	private static function common_atts(array $atts, array $defaults): array {
		return shortcode_atts($defaults, $atts, 'licinio_calendar');
	}

	public static function calendar($atts = []): string {
		return render_block_calendar(self::common_atts((array) $atts, [
			'category' => '', 'period' => 'week', 'post_type' => '',
			'max_events' => 10, 'view_mode' => 'calendar',
		]));
	}

	public static function event_list($atts = []): string {
		$attributes = self::common_atts((array) $atts, [
			'category' => '', 'period' => 'month', 'post_type' => '',
			'max_events' => 10, 'limit' => 10,
			'show_thumbnails' => 'true', 'view_mode' => 'list',
		]);
		$attributes['show_thumbnails'] = ! in_array(strtolower((string) $attributes['show_thumbnails']), ['0', 'false', 'no'], true);
		$attributes['limit'] = max(1, (int) $attributes['limit']);
		return render_block_event_list($attributes);
	}

	public static function category_view($atts = []): string {
		return render_block_category_view(self::common_atts((array) $atts, [
			'category' => '', 'period' => 'month', 'post_type' => '',
			'max_events' => 10, 'view_mode' => 'category',
		]));
	}

	public static function timeline($atts = []): string {
		return render_block_timeline(self::common_atts((array) $atts, [
			'category' => '', 'period' => 'year', 'post_type' => '',
			'max_events' => 20, 'view_mode' => 'timeline',
		]));
	}
}
