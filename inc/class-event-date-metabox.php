<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Add an 'Event Date' metabox to all public post types.
 *
 * Stores start and end dates in _licinio_event_start_date and _licinio_event_end_date
 * post meta, edited with the browser's native date picker.
 */
class EventDateMetabox {
	public function __construct(private EditorInput $input, private EventFields $fields) {}


	private const FIELDS = [
		'licinio_event_start_date' => '_licinio_event_start_date',
		'licinio_event_end_date'   => '_licinio_event_end_date',
	];

	/**
	 * Hook into WordPress.
	 */
	public function init(): void {
		add_action('add_meta_boxes', [$this, 'add_meta_box']);
		add_action('save_post', [$this, 'save_meta']);
	}

	/**
	 * Register the Event Date metabox for all public post types.
	 */
	public function add_meta_box(): void {
		$post_types = get_post_types(['public' => true]);

		foreach ($post_types as $post_type) {
			add_meta_box(
				'licinio_event_date_metabox',
				__('Event Date', 'licinio-event-calendar'),
				[$this, 'render_meta_box'],
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * A stored date (any format the calendar reads) as Y-m-d for the date input.
	 *
	 * @param mixed $value Stored meta value.
	 */
	private function input_value($value): string {
		$timestamp = $this->fields->event_date_to_timestamp($value);
		return null === $timestamp ? '' : wp_date('Y-m-d', $timestamp);
	}

	/**
	 * Render the metabox fields.
	 *
	 * @param \WP_Post $post
	 */
	public function render_meta_box(\WP_Post $post): void {
		wp_nonce_field('licinio_event_date_metabox', 'licinio_event_date_metabox_nonce');

		$labels = [
			'licinio_event_start_date' => __('Start Date', 'licinio-event-calendar'),
			'licinio_event_end_date'   => __('End Date', 'licinio-event-calendar'),
		];

		foreach (self::FIELDS as $field => $meta_key) {
			$value = $this->input_value(get_post_meta($post->ID, $meta_key, true));
			?>
			<p>
				<label for="<?php echo esc_attr($field); ?>"><?php echo esc_html($labels[$field]); ?></label><br>
				<input type="date" id="<?php echo esc_attr($field); ?>" name="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($value); ?>" />
				<input type="hidden" name="<?php echo esc_attr($field); ?>_shown" value="<?php echo esc_attr($value); ?>" />
			</p>
			<?php
		}
	}

	/**
	 * Save the metabox fields.
	 *
	 * A field left as shown keeps its stored value, so a time or format written by
	 * an import or the REST API is not reduced to a bare date.
	 *
	 * @param int $post_id
	 */
	public function save_meta(int $post_id): void {
		if (!$this->input->authorized($post_id, 'licinio_event_date_metabox')) {
			return;
		}

		foreach (self::FIELDS as $field => $meta_key) {
			$date = $this->input->value($field);
			$shown = $this->input->value($field . '_shown');
			if (null === $date || $date === $shown) {
				continue;
			}

			if ('' === $date) {
				delete_post_meta($post_id, $meta_key);
			} elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
				update_post_meta($post_id, $meta_key, $date);
			}
		}
	}
}
