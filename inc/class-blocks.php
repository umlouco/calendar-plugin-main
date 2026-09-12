<?php

namespace MfCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Register Gutenberg blocks for MF Calendar.
 */
class Blocks {

	/**
	 * Plugin root directory path (trailing slash).
	 *
	 * @var string
	 */
	private static string $dir;

	/**
	 * Plugin root URL (trailing slash).
	 *
	 * @var string
	 */
	private static string $url;

	/**
	 * Hook into WordPress.
	 */
	public static function init(): void {
		self::$dir = plugin_dir_path(dirname(__DIR__) . '/mfcalendar.php');
		self::$url = plugin_dir_url(dirname(__DIR__) . '/mfcalendar.php');

		add_action('init', [self::class, 'register_blocks']);
		add_action('enqueue_block_editor_assets', [self::class, 'enqueue_editor_assets']);
		add_action('wp_enqueue_scripts', [self::class, 'enqueue_frontend_assets']);
	}

	/**
	 * Return the plugin root directory path.
	 */
	public static function get_dir(): string {
		return self::$dir;
	}

	/**
	 * Return the plugin root URL.
	 */
	public static function get_url(): string {
		return self::$url;
	}

	/**
	 * Register all dynamic blocks via block.json.
	 */
	public static function register_blocks(): void {
		$blocks = [
			'calendar'      => __NAMESPACE__ . '\\render_block_calendar',
			'event-list'    => __NAMESPACE__ . '\\render_block_event_list',
			'category-view' => __NAMESPACE__ . '\\render_block_category_view',
			'timeline'      => __NAMESPACE__ . '\\render_block_timeline',
		];

		foreach ($blocks as $slug => $callback) {
			$path = self::$dir . 'blocks/' . $slug;
			register_block_type($path, [
				'render_callback' => $callback,
			]);
		}
	}

	/**
	 * Enqueue block editor assets.
	 */
	public static function enqueue_editor_assets(): void {
		wp_enqueue_style(
			'mf-calendar-blocks-editor-style',
			self::$url . 'blocks/style.css',
			[],
			MF_CALENDAR_VERSION
		);
	}

	/**
	 * Enqueue frontend assets when a block or supported shortcode is present.
	 */
	public static function enqueue_frontend_assets(): void {
		$has_block = has_block('mf/calendar')
			|| has_block('mf/event-list')
			|| has_block('mf/event-category-view')
			|| has_block('mf/event-timeline');

		// Shortcodes render the same layouts but are not visible to has_block().
		// Load the shared styles for shortcode-only pages as well.
		$content = get_post_field('post_content', get_queried_object_id());
		$shortcodes = [
			'mf_calendar',
			'mf_event_list',
			'mf_category_view',
			'mf_event_category_view',
			'mf_timeline',
			'mf_event_timeline',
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
			'mf-calendar-blocks-frontend',
			self::$url . 'blocks/style.css',
			[],
			MF_CALENDAR_VERSION
		);

		wp_enqueue_style(
			'mf-event-list',
			self::$url . 'css/mf-event-list.css',
			[],
			MF_CALENDAR_VERSION
		);

		// Theme compatibility layer - normalises plugin styles across themes.
		wp_enqueue_style(
			'mf-theme-compat',
			self::$url . 'css/mf-theme-compat.css',
			[],
			MF_CALENDAR_VERSION
		);
	}
}

/**
 * Merge block attributes with global admin defaults.
 *
 * Admin settings (mf_calendar_settings) sit between hardcoded defaults
 * and explicit block attributes so that an editor can ship site-wide
 * fallbacks without touching each block instance.
 *
 * @param  array $attributes Block attributes from the editor.
 * @param  array $defaults   Hardcoded defaults for this block type.
 * @return array
 */
function merge_with_admin_defaults(array $attributes, array $defaults): array {
	$admin = get_option('mf_calendar_settings', []);
	// Map admin setting keys to block attribute names.
	$map   = [
		'default_view'        => 'period',
		'max_events_per_page' => 'max_events',
	];
	foreach ($map as $admin_key => $attr_key) {
		if (!empty($admin[$admin_key]) && isset($attributes[$attr_key]) && $attributes[$attr_key] === $defaults[$attr_key]) {
			$attributes[$attr_key] = $admin[$admin_key];
		}
	}
	return wp_parse_args($attributes, $defaults);
}

/**
 * Render callback: MF Calendar block.
 */
function render_block_calendar($attributes) {
	$attributes = merge_with_admin_defaults($attributes, [
		'category'   => '',
		'period'     => 'week',
		'post_type'  => '',
		'max_events' => 10,
		'view_mode'  => 'calendar',
	]);
	if (EditorPreview::is_request()) {
		return EditorPreview::render('calendar', $attributes);
	}

	$posts  = \MfCalendar\getPosts('', '', $attributes['period'], $attributes['post_type'], $attributes['category']);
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
	include \MfCalendar\Blocks::get_dir() . 'blocks/calendar/render.php';
	return ob_get_clean();
}

/**
 * Render callback: MF Event List block.
 */
function render_block_event_list($attributes) {
	$attributes = merge_with_admin_defaults($attributes, [
		'category'        => '',
		'period'          => 'month',
		'post_type'       => '',
		'max_events'      => 10,
		'limit'           => 10,
		'show_thumbnails'  => true,
		'view_mode'       => 'list',
	]);
	if (EditorPreview::is_request()) {
		return EditorPreview::render('event-list', $attributes);
	}

	ob_start();
	include \MfCalendar\Blocks::get_dir() . 'blocks/event-list/render.php';
	return ob_get_clean();
}

/**
 * Render callback: MF Category View block.
 */
function render_block_category_view($attributes) {
	$attributes = merge_with_admin_defaults($attributes, [
		'category'   => '',
		'period'     => 'month',
		'post_type'  => '',
		'max_events' => 10,
		'view_mode'  => 'category',
	]);
	if (EditorPreview::is_request()) {
		return EditorPreview::render('category-view', $attributes);
	}

	ob_start();
	include \MfCalendar\Blocks::get_dir() . 'blocks/category-view/render.php';
	return ob_get_clean();
}

/**
 * Render callback: MF Timeline block.
 */
function render_block_timeline($attributes) {
	$attributes = merge_with_admin_defaults($attributes, [
		'category'   => '',
		'period'     => 'year',
		'post_type'  => '',
		'max_events' => 20,
		'view_mode'  => 'timeline',
	]);
	if (EditorPreview::is_request()) {
		return EditorPreview::render('timeline', $attributes);
	}

	ob_start();
	include \MfCalendar\Blocks::get_dir() . 'blocks/timeline/render.php';
	return ob_get_clean();
}
