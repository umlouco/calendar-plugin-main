<?php

namespace MfCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Server-rendered previews used by the dynamic blocks in Gutenberg.
 *
 * The block editor calls the WordPress block-renderer endpoint. Returning the
 * same kind of markup used on the frontend keeps the editor WYSIWYG useful
 * without putting shortcodes or a decorative JavaScript-only mockup in the
 * post content.
 */
class EditorPreview {

	/**
	 * Whether the current request is a ServerSideRender preview request.
	 */
	public static function is_request(): bool {
		// Read-only flag added by the blocks' ServerSideRender request. The core
		// block-renderer endpoint already requires an authenticated editor.
		return defined('REST_REQUEST') && REST_REQUEST && !empty($_GET['mf_editor_preview']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Render one of the four block previews.
	 */
	public static function render(string $type, array $attributes): string {
		switch ($type) {
			case 'calendar':
				return self::calendar($attributes);
			case 'event-list':
				return self::event_list($attributes);
			case 'category-view':
				return self::category_view($attributes);
			case 'timeline':
				return self::timeline($attributes);
		}

		return '';
	}

	/**
	 * Resolve real events using the same query path as the frontend blocks.
	 */
	private static function events(array $attributes, string $period, int $limit): array {
		$posts = getPosts(
			'',
			'',
			$period,
			(string) ($attributes['post_type'] ?? ''),
			(string) ($attributes['category'] ?? '')
		);

		$events = [];
		foreach ($posts as $post) {
			$timestamp = event_date_to_timestamp($post['start_date'] ?? '');
			if (null === $timestamp) {
				continue;
			}
			$events[] = [
				'id'        => (int) $post['ID'],
				'title'     => (string) $post['post_title'],
				'url'       => get_permalink((int) $post['ID']),
				'timestamp' => $timestamp,
				'full'      => is_event_full((int) $post['ID']),
			];
		}

		usort($events, static function (array $a, array $b): int {
			return $a['timestamp'] <=> $b['timestamp'];
		});

		return $limit > 0 ? array_slice($events, 0, $limit) : $events;
	}

	/**
	 * Render a compact calendar grid with the real event titles.
	 */
	private static function calendar(array $attributes): string {
		$events = self::events($attributes, (string) ($attributes['period'] ?? 'month'), (int) ($attributes['max_events'] ?? 10));
		$timezone = wp_timezone();
		$month = new \DateTimeImmutable('first day of this month', $timezone);
		$grid_start = $month->modify('sunday this week');
		$labels = [__('Sun', 'mf-calendar'), __('Mon', 'mf-calendar'), __('Tue', 'mf-calendar'), __('Wed', 'mf-calendar'), __('Thu', 'mf-calendar'), __('Fri', 'mf-calendar'), __('Sat', 'mf-calendar')];
		$by_day = [];
		foreach ($events as $event) {
			$key = wp_date('Y-m-d', $event['timestamp'], $timezone);
			$by_day[$key][] = $event;
		}

		$html = '<div class="mf-editor-server-preview mf-editor-server-preview--calendar">';
		$html .= '<div class="mf-editor-server-preview__heading"><strong>' . esc_html__('MF Calendar', 'mf-calendar') . '</strong><span>' . esc_html__('Live event preview', 'mf-calendar') . '</span></div>';
		$html .= '<div class="mf-editor-server-preview__toolbar"><button type="button" disabled>&lsaquo;</button><button type="button" disabled>&rsaquo;</button><strong>' . esc_html(wp_date('F Y', $month->getTimestamp(), $timezone)) . '</strong><button type="button" disabled>' . esc_html__('Month', 'mf-calendar') . '</button><button type="button" disabled>' . esc_html__('Week', 'mf-calendar') . '</button><button type="button" disabled>' . esc_html__('List', 'mf-calendar') . '</button></div>';
		$html .= '<div class="mf-editor-server-preview__calendar-grid">';
		foreach ($labels as $label) {
			$html .= '<div class="mf-editor-server-preview__weekday">' . esc_html($label) . '</div>';
		}
		for ($day = 0; $day < 42; $day++) {
			$date = $grid_start->modify('+' . $day . ' days');
			$key = $date->format('Y-m-d');
			$muted = $date->format('m') !== $month->format('m') ? ' is-muted' : '';
			$html .= '<div class="mf-editor-server-preview__day' . esc_attr($muted) . '"><span>' . esc_html($date->format('j')) . '</span>';
			foreach ($by_day[$key] ?? [] as $event) {
				$html .= '<a class="mf-editor-server-preview__event" href="' . esc_url($event['url']) . '">' . esc_html($event['title']) . '</a>';
			}
			$html .= '</div>';
		}
		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Render the event-list block with real event data.
	 */
	private static function event_list(array $attributes): string {
		$events = self::events($attributes, (string) ($attributes['period'] ?? 'month'), (int) ($attributes['limit'] ?? 10));
		$html = '<div class="mf-editor-server-preview mf-editor-server-preview--list"><div class="mf-editor-server-preview__heading"><strong>' . esc_html__('MF Event List', 'mf-calendar') . '</strong><span>' . esc_html__('Live event preview', 'mf-calendar') . '</span></div>';
		if (!$events) {
			return $html . '<p>' . esc_html__('No upcoming events found.', 'mf-calendar') . '</p></div>';
		}
		foreach ($events as $event) {
			$label = wp_date(get_option('date_format', 'F j, Y'), $event['timestamp'], wp_timezone());
			$html .= '<article class="mf-editor-server-preview__event-card"><time>' . esc_html($label) . '</time><a href="' . esc_url($event['url']) . '">' . esc_html($event['title']) . '</a>' . ($event['full'] ? '<span class="mf-editor-server-preview__badge">' . esc_html__('Fully Booked', 'mf-calendar') . '</span>' : '') . '</article>';
		}
		return $html . '</div>';
	}

	/**
	 * Render the category selector and its calendar preview.
	 */
	private static function category_view(array $attributes): string {
		$category = (string) ($attributes['category'] ?? '');
		$select = '<select disabled><option>' . esc_html($category ?: __('All categories', 'mf-calendar')) . '</option></select>';
		return '<div class="mf-editor-server-preview mf-editor-server-preview--category"><div class="mf-editor-server-preview__controls">' . $select . '<button type="button" disabled>' . esc_html__('Calendar', 'mf-calendar') . '</button><button type="button" disabled>' . esc_html__('List', 'mf-calendar') . '</button></div>' . self::calendar($attributes) . '</div>';
	}

	/**
	 * Render timeline cards using the real event query.
	 */
	private static function timeline(array $attributes): string {
		$events = self::events($attributes, (string) ($attributes['period'] ?? 'year'), (int) ($attributes['max_events'] ?? 20));
		$html = '<div class="mf-editor-server-preview mf-editor-server-preview--timeline"><div class="mf-editor-server-preview__heading"><strong>' . esc_html__('MF Timeline', 'mf-calendar') . '</strong><span>' . esc_html__('Live event preview', 'mf-calendar') . '</span></div><div class="mf-editor-server-preview__timeline">';
		foreach ($events as $event) {
			$html .= '<article class="mf-editor-server-preview__timeline-card"><time>' . esc_html(wp_date('d M Y', $event['timestamp'], wp_timezone())) . '</time><a href="' . esc_url($event['url']) . '">' . esc_html($event['title']) . '</a>' . ($event['full'] ? '<span class="mf-editor-server-preview__badge">' . esc_html__('Fully Booked', 'mf-calendar') . '</span>' : '') . '</article>';
		}
		return $html . '</div></div>';
	}
}
