<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Register the licinio_event custom post type, its meta keys, and the
 * licinio_event_category taxonomy.
 */
class PostType {

	/** Register post types before flushing rewrite rules on activation. */
	public static function activate(): void {
		self::register_post_type();
		self::register_taxonomy();
		flush_rewrite_rules();
	}

	/** Remove cached custom-post-type routes when the plugin is deactivated. */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Hook into WordPress.
	 */
	public static function init(): void {
		add_action('init', [self::class, 'register_post_type']);
		add_action('init', [self::class, 'register_taxonomy']);
		add_action('init', [self::class, 'register_meta']);
		add_action('add_meta_boxes', [self::class, 'add_poster_metabox']);
		add_action('save_post_licinio_event', [self::class, 'save_poster_meta']);
		add_action('admin_enqueue_scripts', [self::class, 'enqueue_media']);
		add_filter('manage_licinio_event_posts_columns', [self::class, 'admin_columns']);
		add_action('manage_licinio_event_posts_custom_column', [self::class, 'admin_column_data'], 10, 2);
	}

	/**
	 * Register the licinio_event custom post type.
	 */
	public static function register_post_type(): void {
		register_post_type('licinio_event', [
			'labels'       => [
				'name'               => __('Events', 'licinio-event-calendar'),
				'singular_name'      => __('Event', 'licinio-event-calendar'),
				'add_new'            => __('Add New', 'licinio-event-calendar'),
				'add_new_item'       => __('Add New Event', 'licinio-event-calendar'),
				'edit_item'          => __('Edit Event', 'licinio-event-calendar'),
				'new_item'           => __('New Event', 'licinio-event-calendar'),
				'view_item'          => __('View Event', 'licinio-event-calendar'),
				'search_items'       => __('Search Events', 'licinio-event-calendar'),
				'not_found'          => __('No events found', 'licinio-event-calendar'),
				'not_found_in_trash' => __('No events found in Trash', 'licinio-event-calendar'),
				'all_items'          => __('All Events', 'licinio-event-calendar'),
				'menu_name'          => __('Events', 'licinio-event-calendar'),
			],
			'public'       => true,
			'supports'     => ['title', 'editor', 'thumbnail', 'excerpt'],
			'menu_icon'    => 'dashicons-calendar',
			'has_archive'  => true,
			'show_in_rest' => true,
		]);
	}

	/**
	 * Register the licinio_event_category taxonomy for licinio_event.
	 */
	public static function register_taxonomy(): void {
		register_taxonomy('licinio_event_category', 'licinio_event', [
			'labels'       => [
				'name'              => __('Event Categories', 'licinio-event-calendar'),
				'singular_name'     => __('Event Category', 'licinio-event-calendar'),
				'search_items'      => __('Search Event Categories', 'licinio-event-calendar'),
				'all_items'         => __('All Event Categories', 'licinio-event-calendar'),
				'edit_item'         => __('Edit Event Category', 'licinio-event-calendar'),
				'update_item'       => __('Update Event Category', 'licinio-event-calendar'),
				'add_new_item'      => __('Add New Event Category', 'licinio-event-calendar'),
				'new_item_name'     => __('New Event Category Name', 'licinio-event-calendar'),
				'menu_name'         => __('Event Categories', 'licinio-event-calendar'),
			],
			'hierarchical' => true,
			'public'       => true,
			'show_in_rest' => true,
			'rewrite'      => ['slug' => 'event-category'],
		]);
	}

	/**
	 * Register meta keys for the licinio_event post type.
	 */
	public static function register_meta(): void {
		$meta_keys = [
			'_licinio_event_start_date',
			'_licinio_event_end_date',
			'_licinio_event_location',
			'_licinio_event_booked_count',
			'_licinio_event_max_attendees',
			'_licinio_event_image_id',
			'_licinio_event_cf7_form_id',
			'_licinio_event_poster_id',
		];

		$args = [
			'type'         => 'string',
			'description'  => '',
			'single'       => true,
			'show_in_rest' => true,
		];

		foreach ($meta_keys as $key) {
			register_post_meta('licinio_event', $key, $args);
		}
	}

	/**
	 * Enqueue the media uploader and poster picker on the event edit screen.
	 */
	public static function enqueue_media(): void {
		$screen = get_current_screen();
		if (!$screen || 'licinio_event' !== $screen->post_type || 'post' !== $screen->base) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script(
			'licinio-event-calendar-admin-poster',
			plugins_url('js/admin-poster.js', LICINIO_FILE),
			['jquery'],
			LICINIO_VERSION,
			true
		);
		wp_localize_script('licinio-event-calendar-admin-poster', 'licinioCalendarPoster', [
			'title'  => __('Select Event Poster', 'licinio-event-calendar'),
			'button' => __('Use as Poster', 'licinio-event-calendar'),
			'change' => __('Change Poster', 'licinio-event-calendar'),
			'set'    => __('Set Poster', 'licinio-event-calendar'),
			'remove' => __('Remove', 'licinio-event-calendar'),
		]);
	}

	/**
	 * Add the Event Poster metabox in the side column.
	 */
	public static function add_poster_metabox(): void {
		add_meta_box(
			'licinio_event_poster_metabox',
			__('Event Poster', 'licinio-event-calendar'),
			[self::class, 'render_poster_metabox'],
			'licinio_event',
			'side',
			'low'
		);
	}

	/**
	 * Render the poster image uploader field.
	 *
	 * The picker behaviour lives in js/admin-poster.js.
	 *
	 * @param \WP_Post $post
	 */
	public static function render_poster_metabox(\WP_Post $post): void {
		wp_nonce_field('licinio_event_poster_metabox', 'licinio_event_poster_metabox_nonce');

		$poster_id = get_post_meta($post->ID, '_licinio_event_poster_id', true);
		$poster_url = $poster_id ? wp_get_attachment_url((int) $poster_id) : '';
		$btn_text = $poster_id ? __('Change Poster', 'licinio-event-calendar') : __('Set Poster', 'licinio-event-calendar');
		?>
		<div class="licinio-poster-wrapper">
			<div class="licinio-poster-preview" style="margin-bottom:8px;max-width:100%;">
				<?php if ($poster_url) : ?>
					<img src="<?php echo esc_url($poster_url); ?>" style="max-width:100%;height:auto;" alt="" />
				<?php endif; ?>
			</div>
			<p>
				<input type="hidden" name="licinio_event_poster_id" id="licinio_event_poster_id" value="<?php echo esc_attr($poster_id); ?>" />
				<button type="button" class="button licinio-poster-upload" id="licinio_poster_upload_btn"><?php echo esc_html($btn_text); ?></button>
				<?php if ($poster_id) : ?>
					<button type="button" class="button licinio-poster-remove" id="licinio_poster_remove_btn"><?php esc_html_e('Remove', 'licinio-event-calendar'); ?></button>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the poster image ID.
	 *
	 * @param int $post_id
	 */
	public static function save_poster_meta(int $post_id): void {
		if (!isset($_POST['licinio_event_poster_metabox_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['licinio_event_poster_metabox_nonce'])), 'licinio_event_poster_metabox')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		if (isset($_POST['licinio_event_poster_id'])) {
			$poster_id = absint(wp_unslash($_POST['licinio_event_poster_id']));
			if (0 === $poster_id) {
				delete_post_meta($post_id, '_licinio_event_poster_id');
			} else {
				update_post_meta($post_id, '_licinio_event_poster_id', $poster_id);
			}
		}
	}

	/**
	 * Add 'Booked / Capacity' column to the licinio_event post list.
	 *
	 * @param array $columns
	 * @return array
	 */
	public static function admin_columns(array $columns): array {
		$columns['licinio_event_booked'] = __('Booked / Capacity', 'licinio-event-calendar');
		return $columns;
	}

	/**
	 * Render the 'Booked / Capacity' column data.
	 *
	 * @param string $column
	 * @param int    $post_id
	 */
	public static function admin_column_data(string $column, int $post_id): void {
		if ('licinio_event_booked' !== $column) {
			return;
		}

		$booked = (int) get_post_meta($post_id, '_licinio_event_booked_count', true);
		$max    = (int) get_post_meta($post_id, '_licinio_event_max_attendees', true);

		if ($max > 0) {
			echo esc_html(sprintf('%d / %d', $booked, $max));
		} else {
			echo esc_html(sprintf('%d / ∞', $booked));
		}
	}
}
