<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

final readonly class BlockRenderer {
	public function __construct(private EditorPreview $preview, private EventQuery $query = new EventQuery(), private EventFields $fields = new EventFields()) {}

	/**
	 * Merge block attributes with global admin defaults.
	 *
	 * Admin settings (licinio_calendar_settings) sit between hardcoded defaults
	 * and explicit block attributes so that an editor can ship site-wide
	 * fallbacks without touching each block instance.
	 *
	 * @param  array $attributes Block attributes from the editor.
	 * @param  array $defaults   Hardcoded defaults for this block type.
	 * @return array
	 */
	private function merge_with_admin_defaults(array $attributes, array $defaults): array {
		$admin = get_option('licinio_calendar_settings', []);
		// Map admin setting keys to block attribute names.
		$map   = [
			'default_view'        => 'period',
			'max_events_per_page' => 'max_events',
		];
		foreach ($map as $admin_key => $attr_key) {
			if (!empty($admin[$admin_key]) && isset($attributes[$attr_key], $defaults[$attr_key]) && $attributes[$attr_key] === $defaults[$attr_key]) {
				$attributes[$attr_key] = $admin[$admin_key];
			}
		}
		return wp_parse_args($attributes, $defaults);
	}

	/**
	 * Render callback: Licinio Event Calendar block.
	 */
	public function calendar(array $attributes): string {
		$attributes = $this->merge_with_admin_defaults($attributes, [
			'category'   => '',
			'period'     => 'week',
			'post_type'  => '',
			'max_events' => 10,
			'view_mode'  => 'calendar',
		]);
		if ($this->preview->is_request()) {
			return $this->preview->render('calendar', $attributes);
		}

		$posts  = $this->query->get_event_posts('', '', $attributes['period'], $attributes['post_type'], $attributes['category']);
		$events = [];
		foreach ($posts as $p) {
			$date = new \DateTime();
			$date->setTimestamp((int) $p['start_date']);
			$p['url'] = get_permalink($p['ID']);
			$events[$date->format('Y-m-d')][] = $p;
		}

		$atts = [
			'start'    => '',
			'end'      => '',
			'period'   => $attributes['period'],
			'terms'    => $attributes['category'],
			'posttype' => $attributes['post_type'],
		];

		ob_start();
		include dirname(__DIR__) . '/blocks/calendar/render.php';
		return ob_get_clean();
	}

	/**
	 * Render callback: Licinio Event List block.
	 */
	public function event_list(array $attributes): string {
		$attributes = $this->merge_with_admin_defaults($attributes, [
			'category'        => '',
			'period'          => 'month',
			'post_type'       => '',
			'max_events'      => 10,
			'limit'           => 10,
			'show_thumbnails'  => true,
			'view_mode'       => 'list',
		]);
		if ($this->preview->is_request()) {
			return $this->preview->render('event-list', $attributes);
		}

		ob_start();
		include dirname(__DIR__) . '/blocks/event-list/render.php';
		return ob_get_clean();
	}

	/**
	 * Render callback: Licinio Category View block.
	 */
	public function category_view(array $attributes): string {
		$attributes = $this->merge_with_admin_defaults($attributes, [
			'category'   => '',
			'period'     => 'month',
			'post_type'  => '',
			'max_events' => 10,
			'view_mode'  => 'category',
		]);
		if ($this->preview->is_request()) {
			return $this->preview->render('category-view', $attributes);
		}

		ob_start();
		include dirname(__DIR__) . '/blocks/category-view/render.php';
		return ob_get_clean();
	}

	/**
	 * Render callback: Licinio Timeline block.
	 */
	public function timeline(array $attributes): string {
		$attributes = $this->merge_with_admin_defaults($attributes, [
			'category'   => '',
			'period'     => 'year',
			'post_type'  => '',
			'max_events' => 20,
			'view_mode'  => 'timeline',
		]);
		if ($this->preview->is_request()) {
			return $this->preview->render('timeline', $attributes);
		}

		ob_start();
		include dirname(__DIR__) . '/blocks/timeline/render.php';
		return ob_get_clean();
	}
}
