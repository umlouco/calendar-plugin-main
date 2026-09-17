<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Add an 'Event Date' metabox to all public post types.
 *
 * Stores start and end dates in _licinio_event_start_date and _licinio_event_end_date
 * post meta, using WP's built-in datepicker.
 */
class EventDateMetabox {

	/**
	 * Hook into WordPress.
	 */
	public static function init(): void {
		add_action('add_meta_boxes', [self::class, 'add_meta_box']);
		add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
		add_action('save_post', [self::class, 'save_meta']);
	}

	/**
	 * Load the WordPress datepicker and attach it to the metabox fields.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 */
	public static function enqueue_assets(string $hook_suffix): void {
		if (!in_array($hook_suffix, ['post.php', 'post-new.php'], true)) {
			return;
		}

		$screen = get_current_screen();
		if (!$screen || !in_array($screen->post_type, get_post_types(['public' => true]), true)) {
			return;
		}

		wp_enqueue_script('jquery-ui-datepicker');
		wp_add_inline_script(
			'jquery-ui-datepicker',
			"jQuery(function ($) { $('.licinio-event-datepicker').datepicker({ dateFormat: 'yy-mm-dd' }); });"
		);
	}

	/**
	 * Register the Event Date metabox for all public post types.
	 */
	public static function add_meta_box(): void {
		$post_types = get_post_types(['public' => true]);

		foreach ($post_types as $post_type) {
			add_meta_box(
				'licinio_event_date_metabox',
				__('Event Date', 'licinio-event-calendar'),
				[self::class, 'render_meta_box'],
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the metabox fields.
	 *
	 * @param \WP_Post $post
	 */
	public static function render_meta_box(\WP_Post $post): void {
		wp_nonce_field('licinio_event_date_metabox', 'licinio_event_date_metabox_nonce');

		$start_date = get_post_meta($post->ID, '_licinio_event_start_date', true);
		$end_date   = get_post_meta($post->ID, '_licinio_event_end_date', true);
		?>
		<p>
			<label for="licinio_event_start_date"><?php esc_html_e('Start Date', 'licinio-event-calendar'); ?></label><br>
			<input type="text"
				id="licinio_event_start_date"
				name="licinio_event_start_date"
				class="licinio-event-datepicker"
				value="<?php echo esc_attr($start_date); ?>"
				autocomplete="off" />
		</p>
		<p>
			<label for="licinio_event_end_date"><?php esc_html_e('End Date', 'licinio-event-calendar'); ?></label><br>
			<input type="text"
				id="licinio_event_end_date"
				name="licinio_event_end_date"
				class="licinio-event-datepicker"
				value="<?php echo esc_attr($end_date); ?>"
				autocomplete="off" />
		</p>
		<?php
	}

	/**
	 * Save the metabox fields.
	 *
	 * @param int $post_id
	 */
	public static function save_meta(int $post_id): void {
		// Security check – nonce.
		if (!isset($_POST['licinio_event_date_metabox_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['licinio_event_date_metabox_nonce'])), 'licinio_event_date_metabox')) {
			return;
		}

		// Bail on autosave.
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		// Check user capability.
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		// Save start date.
		if (isset($_POST['licinio_event_start_date'])) {
			update_post_meta($post_id, '_licinio_event_start_date', sanitize_text_field(wp_unslash($_POST['licinio_event_start_date'])));
		}

		// Save end date.
		if (isset($_POST['licinio_event_end_date'])) {
			update_post_meta($post_id, '_licinio_event_end_date', sanitize_text_field(wp_unslash($_POST['licinio_event_end_date'])));
		}
	}
}
