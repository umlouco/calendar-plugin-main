<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/** Shortcode adapters for every public layout. */
final readonly class Shortcodes {
	public function __construct(private BlockRenderer $renderer) {}

	public function register_hooks(): void {
		add_shortcode('licinio_calendar', [$this, 'calendar']);
		add_shortcode('licinio_event_list', [$this, 'event_list']);
		add_shortcode('licinio_category_view', [$this, 'category_view']);
		add_shortcode('licinio_timeline', [$this, 'timeline']);
	}

	private function common_atts(array $atts, array $defaults): array {
		return shortcode_atts($defaults, $atts, 'licinio_calendar');
	}

	public function calendar($atts = []): string {
		return $this->renderer->calendar($this->common_atts((array) $atts, [
			'category' => '', 'period' => 'week', 'post_type' => '',
			'max_events' => 10, 'view_mode' => 'calendar',
		]));
	}

	public function event_list($atts = []): string {
		$attributes = $this->common_atts((array) $atts, [
			'category' => '', 'period' => 'month', 'post_type' => '',
			'max_events' => 10, 'limit' => 10,
			'show_thumbnails' => 'true', 'view_mode' => 'list',
		]);
		$attributes['show_thumbnails'] = ! in_array(strtolower((string) $attributes['show_thumbnails']), ['0', 'false', 'no'], true);
		$attributes['limit'] = max(1, (int) $attributes['limit']);
		return $this->renderer->event_list($attributes);
	}

	public function category_view($atts = []): string {
		return $this->renderer->category_view($this->common_atts((array) $atts, [
			'category' => '', 'period' => 'month', 'post_type' => '',
			'max_events' => 10, 'view_mode' => 'category',
		]));
	}

	public function timeline($atts = []): string {
		return $this->renderer->timeline($this->common_atts((array) $atts, [
			'category' => '', 'period' => 'year', 'post_type' => '',
			'max_events' => 20, 'view_mode' => 'timeline',
		]));
	}
}
