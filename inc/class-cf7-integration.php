<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Integrate Contact Form 7 for event registration and booking.
 *
 * - Registers [licinio_event_title] and [licinio_event_date] as CF7 form tags
 *   and special mail-tags that resolve to the current event context.
 * - Adds a metabox on the licinio_event edit screen to select a CF7 booking
 *   form and set max attendees.
 * - Appends the selected CF7 form to the single-event frontend view.
 * - Decrements available slots (stored as _licinio_event_booked_count) when a
 *   booking form is submitted, respecting _licinio_event_max_attendees.
 */
class CF7Integration {

	/**
	 * Hook into WordPress and Contact Form 7.
	 */
	public static function init(): void {
		// --- Admin: metabox for CF7 form selection & max attendees ---
		add_action('add_meta_boxes', [self::class, 'add_meta_boxes']);
		add_action('save_post_licinio_event', [self::class, 'save_meta']);

		// --- Register CF7 form tags [licinio_event_title] & [licinio_event_date] ---
		add_action('wpcf7_init', [self::class, 'add_form_tags']);

		// --- Register CF7 special mail-tags ---
		add_filter('wpcf7_special_mail_tags', [self::class, 'special_mail_tags'], 10, 4);

		// --- Inject event ID as a hidden field when the form renders on event pages ---
		add_filter('wpcf7_form_hidden_fields', [self::class, 'add_event_id_hidden_field']);

		// --- Frontend: append CF7 booking form to single-event content ---
		add_filter('the_content', [self::class, 'append_booking_form']);

		// --- Decrement slots on successful CF7 submission ---
		add_action('wpcf7_mail_sent', [self::class, 'handle_submission']);
	}

	// -------------------------------------------------------------------------
	//  Admin metabox
	// -------------------------------------------------------------------------

	/**
	 * Add the Booking metabox to the licinio_event editor (side column).
	 */
	public static function add_meta_boxes(): void {
		add_meta_box(
			'licinio_event_booking_metabox',
			__('Event Booking', 'licinio-event-calendar'),
			[self::class, 'render_metabox'],
			'licinio_event',
			'side',
			'default'
		);
	}

	/**
	 * Render the metabox: CF7 form dropdown + max attendees field.
	 *
	 * @param \WP_Post $post
	 */
	public static function render_metabox(\WP_Post $post): void {
		wp_nonce_field('licinio_event_booking_metabox', 'licinio_event_booking_metabox_nonce');

		$cf7_form_id   = get_post_meta($post->ID, '_licinio_event_cf7_form_id', true);
		$max_attendees = get_post_meta($post->ID, '_licinio_event_max_attendees', true);
		$booked        = (int) get_post_meta($post->ID, '_licinio_event_booked_count', true);

		// Retrieve all CF7 forms.
		$cf7_forms = get_posts([
			'post_type'      => 'wpcf7_contact_form',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		$max_attendees = $max_attendees ? (int) $max_attendees : 0;
		?>
		<p>
			<label for="licinio_event_cf7_form_id"><?php esc_html_e('Booking Form (CF7)', 'licinio-event-calendar'); ?></label><br>
			<select id="licinio_event_cf7_form_id" name="licinio_event_cf7_form_id" style="width:100%;">
				<option value=""><?php esc_html_e('— None —', 'licinio-event-calendar'); ?></option>
				<?php foreach ($cf7_forms as $form) : ?>
					<option value="<?php echo esc_attr($form->ID); ?>" <?php selected((int) $cf7_form_id, $form->ID); ?>>
						<?php echo esc_html($form->post_title); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="licinio_event_max_attendees"><?php esc_html_e('Max Attendees', 'licinio-event-calendar'); ?></label><br>
			<input type="number"
				id="licinio_event_max_attendees"
				name="licinio_event_max_attendees"
				min="0"
				step="1"
				value="<?php echo esc_attr($max_attendees ?: ''); ?>"
				placeholder="<?php esc_attr_e('Unlimited', 'licinio-event-calendar'); ?>"
				style="width:100%;" />
		</p>
		<?php if ($max_attendees > 0) : ?>
			<p class="description">
				<?php
				printf(
					/* translators: 1: number of booked places, 2: maximum number of attendees */
					esc_html__('Booked: %1$d / %2$d', 'licinio-event-calendar'),
					absint($booked),
					absint($max_attendees)
				);
				?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save the metabox fields.
	 *
	 * @param int $post_id
	 */
	public static function save_meta(int $post_id): void {
		if (! isset($_POST['licinio_event_booking_metabox_nonce'])
			|| ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['licinio_event_booking_metabox_nonce'])), 'licinio_event_booking_metabox')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (! current_user_can('edit_post', $post_id)) {
			return;
		}

		if (isset($_POST['licinio_event_cf7_form_id'])) {
			$cf7_id = absint(wp_unslash($_POST['licinio_event_cf7_form_id']));
			update_post_meta($post_id, '_licinio_event_cf7_form_id', $cf7_id > 0 ? $cf7_id : '');
		}

		if (isset($_POST['licinio_event_max_attendees'])) {
			$max = absint(wp_unslash($_POST['licinio_event_max_attendees']));
			update_post_meta($post_id, '_licinio_event_max_attendees', $max > 0 ? $max : '');
		}
	}

	// -------------------------------------------------------------------------
	//  CF7 form tags  [licinio_event_title]  [licinio_event_date]
	// -------------------------------------------------------------------------

	/**
	 * Register [licinio_event_title] and [licinio_event_date] as CF7 form-tag types.
	 *
	 * These can be used as form fields (hidden or text) inside CF7 form
	 * templates and are automatically populated with the current event's data.
	 */
	public static function add_form_tags(): void {
		if (! function_exists('wpcf7_add_form_tag')) {
			return;
		}

		wpcf7_add_form_tag(['licinio_event_title', 'licinio_event_date'], [self::class, 'render_form_tag'], [
			'name-attr' => true,
		]);
	}

	/**
	 * Render callback for [licinio_event_title] and [licinio_event_date] form tags.
	 *
	 * Replaces the tag with a hidden input pre-populated from the event context.
	 *
	 * @param \WPCF7_FormTag $tag
	 * @return string
	 */
	public static function render_form_tag($tag): string {
		if (empty($tag->name)) {
			return '';
		}

		$event_id = self::get_event_id_from_context();
		if (! $event_id) {
			return '';
		}

		$value = '';
		if ('licinio_event_title' === $tag->name) {
			$value = get_the_title($event_id);
		} elseif ('licinio_event_date' === $tag->name) {
			$start = get_post_meta($event_id, '_licinio_event_start_date', true);
			if ($start) {
				$value = wp_date(get_option('date_format'), (int) $start);
			}
		}

		$html = sprintf(
			'<input type="hidden" name="%s" value="%s" />',
			esc_attr($tag->name),
			esc_attr($value)
		);

		return $html;
	}

	// -------------------------------------------------------------------------
	//  CF7 special mail-tags  [licinio_event_title]  [licinio_event_date]
	// -------------------------------------------------------------------------

	/**
	 * Resolve [licinio_event_title] and [licinio_event_date] in CF7 mail templates.
	 *
	 * @param string       $replacement Current replacement value.
	 * @param string       $tag         Tag name (e.g. 'licinio_event_title').
	 * @param bool         $html        Whether HTML output is expected.
	 * @param mixed        $mail_tag    The mail-tag object (CF7 5.9+).
	 * @return string
	 */
	public static function special_mail_tags($replacement, string $tag, bool $html, $mail_tag = null): string {
		if (! in_array($tag, ['licinio_event_title', 'licinio_event_date'], true)) {
			return $replacement;
		}

		$event_id = self::get_event_id_from_context();
		if (! $event_id) {
			return '';
		}

		if ('licinio_event_title' === $tag) {
			$replacement = get_the_title($event_id);
		} elseif ('licinio_event_date' === $tag) {
			$start = get_post_meta($event_id, '_licinio_event_start_date', true);
			if ($start) {
				$replacement = wp_date(get_option('date_format'), (int) $start);
			}
		}

		return $replacement;
	}

	// -------------------------------------------------------------------------
	//  Hidden field injection (so AJAX submissions carry the event ID)
	// -------------------------------------------------------------------------

	/**
	 * Add _licinio_event_id as a hidden field to the CF7 form when it is rendered
	 * on a single event page.
	 *
	 * This allows the submission handler and mail-tag resolver to identify
	 * the event context even during AJAX submissions.
	 *
	 * @param array $fields Associative array of hidden field name => value.
	 * @return array
	 */
	public static function add_event_id_hidden_field(array $fields): array {
		$post_id = get_the_ID();
		if ($post_id && 'licinio_event' === get_post_type($post_id)) {
			$fields['_licinio_event_id'] = (string) $post_id;
		}
		return $fields;
	}

	// -------------------------------------------------------------------------
	//  Frontend: embed the CF7 form on single-event pages
	// -------------------------------------------------------------------------

	/**
	 * Append the CF7 booking form to the content of single event pages.
	 *
	 * @param string $content The post content.
	 * @return string
	 */
	public static function append_booking_form(string $content): string {
		if (! is_singular('licinio_event') || ! in_the_loop() || ! is_main_query()) {
			return $content;
		}

		$post_id     = get_the_ID();
		$cf7_form_id = get_post_meta($post_id, '_licinio_event_cf7_form_id', true);

		if (empty($cf7_form_id) || (int) $cf7_form_id < 1) {
			return $content;
		}

		$max_attendees = (int) get_post_meta($post_id, '_licinio_event_max_attendees', true);
		$booked        = (int) get_post_meta($post_id, '_licinio_event_booked_count', true);

		ob_start();

		if ($max_attendees > 0) {
			$available = max(0, $max_attendees - $booked);

			if ($available < 1) {
				?>
				<div class="licinio-event-fully-booked">
					<p><?php esc_html_e('This event is fully booked.', 'licinio-event-calendar'); ?></p>
				</div>
				<?php
				return $content . ob_get_clean();
			}

			printf(
				'<p class="licinio-event-slots">%s</p>',
				esc_html(sprintf(
					/* translators: %s: number of available slots */
					_n('%s slot available', '%s slots available', $available, 'licinio-event-calendar'),
					number_format_i18n($available)
				))
			);
		}

		echo do_shortcode(
			'[contact-form-7 id="' . (int) $cf7_form_id . '" html_class="licinio-event-booking-form"]'
		);

		$content .= ob_get_clean();

		return $content;
	}

	// -------------------------------------------------------------------------
	//  Slot decrement on submission
	// -------------------------------------------------------------------------

	/**
	 * Increment the booked count for the specific event a CF7 form was
	 * submitted on.
	 *
	 * Resolved via get_event_id_from_context() (the same hidden-field /
	 * current-post lookup the mail-tags use) rather than by looking up every
	 * event that happens to reference this CF7 form ID: the same booking
	 * form is often reused across several events (e.g. a generic "RSVP"
	 * form, or the settings-page CF7 fallback ID), and crediting every one
	 * of them for a single submission would mark unrelated events as full.
	 *
	 * @param \WPCF7_ContactForm $contact_form
	 */
	public static function handle_submission($contact_form): void {
		$event_id = self::get_event_id_from_context();
		if (! $event_id) {
			return;
		}

		$form_id     = $contact_form->id();
		$event_form  = (int) get_post_meta($event_id, '_licinio_event_cf7_form_id', true);
		if ($event_form !== (int) $form_id) {
			// The submitted form isn't the one configured for this event
			// (e.g. another form embedded on the same page) — nothing to book.
			return;
		}

		$booked = (int) get_post_meta($event_id, '_licinio_event_booked_count', true);
		$max    = (int) get_post_meta($event_id, '_licinio_event_max_attendees', true);

		if ($max > 0 && $booked >= $max) {
			return; // Already full — do not overflow.
		}

		update_post_meta($event_id, '_licinio_event_booked_count', $booked + 1);
	}

	// -------------------------------------------------------------------------
	//  Helpers
	// -------------------------------------------------------------------------

	/**
	 * Retrieve the event post ID from the current context.
	 *
	 * Priority:
	 *  1. The _licinio_event_id hidden field submitted with the form (AJAX sync).
	 *  2. The current post in the loop (page render).
	 *
	 * @return int|null
	 */
	private static function get_event_id_from_context(): ?int {
		// 1. Check the hidden field injected by add_event_id_hidden_field().
		// Contact Form 7 validates its own submissions before its hooks fire;
		// this only reads which event the form sits on, and the ID must belong
		// to an licinio_event post to be used.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if (! empty($_POST['_licinio_event_id'])) {
			$id = absint(wp_unslash($_POST['_licinio_event_id']));
			if ('licinio_event' === get_post_type($id)) {
				return $id;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// 2. Check the current post (works during page render and sync submissions).
		$post_id = get_the_ID();
		if ($post_id && 'licinio_event' === get_post_type($post_id)) {
			return $post_id;
		}

		return null;
	}
}
