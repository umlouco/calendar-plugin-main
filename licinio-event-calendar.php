<?php

namespace LicinioEventCalendar;

/**
 * Plugin Name:       Licinio Event Calendar
 * Plugin URI:        https://mario-flores.com/plugins/licinio-event-calendar/
 * Description:       Event calendar, event list, category view and timeline blocks, with optional Contact Form 7 booking.
 * Version:           2.5.2
 * Requires at least: 7.2
 * Requires PHP:      8.3
 * Tested up to:      7.2
 * Author:            Mario Flores
 * Author URI:        https://mario-flores.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       licinio-event-calendar
 * Domain Path:       /languages
 */

require_once __DIR__ . '/site-preferences.php';

defined( 'ABSPATH' ) || exit;

define( 'LICINIO_EVENT_CALENDAR_VERSION', '2.5.2' );
define( 'LICINIO_EVENT_CALENDAR_FILE', __FILE__ );

require_once __DIR__ . '/inc/class-event-fields.php';
require_once __DIR__ . '/inc/class-event-query.php';
require_once __DIR__ . '/inc/class-editor-input.php';
require_once __DIR__ . '/inc/helpers.php';

// Shortcodes and blocks share a renderer.
require_once __DIR__ . '/inc/class-shortcodes.php';

// Render dynamic block previews in the Gutenberg editor.
require_once __DIR__ . '/inc/class-editor-preview.php';

// Load custom post type registration.
require_once __DIR__ . '/inc/class-post-type.php';
register_activation_hook(__FILE__, [PostType::class, 'activate']);
register_deactivation_hook(__FILE__, [PostType::class, 'deactivate']);

// Load Gutenberg block registration.
require_once __DIR__ . '/inc/class-blocks.php';
require_once __DIR__ . '/inc/class-block-renderer.php';

// Load REST API controller.
require_once __DIR__ . '/inc/class-rest-api.php';

// Load Event Date metabox for all public post types.
require_once __DIR__ . '/inc/class-event-date-metabox.php';

// Load Contact Form 7 integration.
require_once __DIR__ . '/inc/class-cf7-integration.php';

// Load admin settings page.
require_once __DIR__ . '/inc/class-admin-settings.php';

final readonly class CalendarPlugin {
	public function __construct(
		private PostType $posts,
		private EventDateMetabox $dates,
		private CF7Integration $forms,
		private RestApi $api,
		private AdminSettings $settings,
		private Blocks $blocks,
		private Shortcodes $shortcodes,
	) {}

	public static function boot(): void {
		$input = new EditorInput();
		$fields = new EventFields();
		$query = new EventQuery($fields);
		$renderer = new BlockRenderer(new EditorPreview($query, $fields), $query, $fields);
		$plugin = new self(
			new PostType($input),
			new EventDateMetabox($input, $fields),
			new CF7Integration($input, $fields),
			new RestApi($query, $fields),
			new AdminSettings($fields),
			new Blocks($renderer),
			new Shortcodes($renderer),
		);
		$plugin->register_hooks();
	}

	public function register_hooks(): void {
		$this->posts->init();
		$this->dates->init();
		$this->forms->init();
		$this->api->init();
		$this->settings->init();
		$this->blocks->register_hooks();
		$this->shortcodes->register_hooks();
	}
}

add_action('plugins_loaded', [CalendarPlugin::class, 'boot']);
