<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Register Gutenberg blocks for Licinio Event Calendar.
 */
final readonly class Blocks {
	private string $url;

	public function __construct(private BlockRenderer $renderer) {
		$this->url = plugin_dir_url(LICINIO_EVENT_CALENDAR_FILE);
	}

	public function register_hooks(): void {
		add_action('init', [$this, 'register_blocks']);
		add_action('enqueue_block_editor_assets', [$this, 'enqueue_editor_assets']);
		add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
	}

	public function register_blocks(): void {
		$blocks = [
			'calendar'      => [$this->renderer, 'calendar'],
			'event-list'    => [$this->renderer, 'event_list'],
			'category-view' => [$this->renderer, 'category_view'],
			'timeline'      => [$this->renderer, 'timeline'],
		];

		foreach ($blocks as $slug => $callback) {
			$path = plugin_dir_path(LICINIO_EVENT_CALENDAR_FILE) . 'blocks/' . $slug;
			register_block_type($path, [
				'render_callback' => $callback,
			]);
		}
	}

	/**
	 * Enqueue block editor assets.
	 */
	public function enqueue_editor_assets(): void {
		wp_enqueue_style(
			'licinio-event-calendar-blocks-editor-style',
			$this->url . 'blocks/style.css',
			[],
			LICINIO_EVENT_CALENDAR_VERSION
		);
	}

	/**
	 * Enqueue frontend assets when a block or supported shortcode is present.
	 */
	public function enqueue_frontend_assets(): void {
		$has_block = has_block('licinio/calendar')
			|| has_block('licinio/event-list')
			|| has_block('licinio/event-category-view')
			|| has_block('licinio/event-timeline');

		// Shortcodes render the same layouts but are not visible to has_block().
		// Load the shared styles for shortcode-only pages as well.
		$content = get_post_field('post_content', get_queried_object_id());
		$shortcodes = [
			'licinio_calendar',
			'licinio_event_list',
			'licinio_category_view',
			'licinio_timeline',
		];
		$has_shortcode = false;
		foreach ($shortcodes as $shortcode) {
			if (has_shortcode($content, $shortcode)) {
				$has_shortcode = true;
				break;
			}
		}

		if (!$has_block && !$has_shortcode) {
			return;
		}

		wp_enqueue_style(
			'licinio-event-calendar-blocks-frontend',
			$this->url . 'blocks/style.css',
			[],
			LICINIO_EVENT_CALENDAR_VERSION
		);

		wp_enqueue_style(
			'licinio-event-list',
			$this->url . 'css/licinio-event-list.css',
			[],
			LICINIO_EVENT_CALENDAR_VERSION
		);

		// Theme compatibility layer - normalises plugin styles across themes.
		wp_enqueue_style(
			'licinio-theme-compat',
			$this->url . 'css/licinio-theme-compat.css',
			[],
			LICINIO_EVENT_CALENDAR_VERSION
		);
	}
}
