<?php
/**
 * Render callback template for the Licinio Timeline / Booking View block.
 *
 * Queries events via get_event_posts() and outputs a horizontal scrollable
 * timeline of event cards.  Each card shows the date/time, available
 * and total slots, and a "Book Now" button linked to the associated
 * CF7 form.
 *
 * @package LicinioEventCalendar
 *
 * @var array $attributes Block attributes (category, period, post_type, max_events).
 */

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/** @var string Path to the main plugin file. */
$plugin_file = dirname(__FILE__, 3) . '/licinio-event-calendar.php';

// Enqueue the frontend stylesheet for this block.
wp_enqueue_style(
	'licinio-timeline',
	plugins_url('css/licinio-timeline.css', $plugin_file),
	[],
	LICINIO_EVENT_CALENDAR_VERSION
);

// Enqueue the view script.
wp_enqueue_script(
	'licinio-timeline-block-view',
	plugins_url('blocks/timeline/view.js', $plugin_file),
	[],
	LICINIO_EVENT_CALENDAR_VERSION,
	true
);

// -- Query parameters --
$category  = $attributes['category'] ?? '';
$period    = $attributes['period'] ?? 'year';
$post_type = $attributes['post_type'] ?? '';
$max       = (int) ($attributes['max_events'] ?? 20);

// Fetch posts from the shared helper.
$posts = \LicinioEventCalendar\get_event_posts('', '', $period, $post_type, $category);

// Apply max_events limit client-side is trickier; trim now.
if ($max > 0 && count($posts) > $max) {
	$posts = array_slice($posts, 0, $max);
}

// Unique id for this block instance.
$html_id = wp_unique_id('licinio-timeline-block-');
$wrapper_attributes = get_block_wrapper_attributes([
	'id'             => $html_id,
	'class'          => 'licinio-timeline',
	'role'           => 'region',
	'aria-label'     => __('Event Timeline', 'licinio-event-calendar'),
	'data-category'  => (string) $category,
	'data-period'    => (string) $period,
	'data-post-type' => (string) $post_type,
]);

// Pass rest URL and attributes to the view script.
wp_localize_script(
	'licinio-timeline-block-view',
	'licinioTimelineBlock',
	[
		'restUrl'  => esc_url_raw(rest_url('licinio-event-calendar/v1/events')),
			'nonce'    => wp_create_nonce('wp_rest'),
		'category' => esc_attr($category),
		'period'   => esc_attr($period),
		'postType' => esc_attr($post_type),
	]
);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> >
	<div class="licinio-timeline-track">
		<?php if ( ! empty( $posts ) ) : ?>
			<?php foreach ( $posts as $p ) :
				$d = new \DateTime('now', wp_timezone());
					$start_timestamp = event_date_to_timestamp( $p['start_date'] );
					if ( null === $start_timestamp ) continue;
					$d->setTimestamp( $start_timestamp );

				// Retrieve slot / booking meta.
				$max_attendees = (int) get_post_meta( $p['ID'], '_licinio_event_max_attendees', true );
				$cf7_form_id   = (int) get_post_meta( $p['ID'], '_licinio_event_cf7_form_id', true );

				// Real booking count from CF7 submissions.
				$total_slots     = $max_attendees > 0 ? $max_attendees : 0;
				$booked          = (int) get_post_meta( $p['ID'], '_licinio_event_booked_count', true );
				$available_slots = $total_slots > 0 ? max( 0, $total_slots - $booked ) : 0;

				$event_url  = get_permalink( $p['ID'] );
				$cf7_url    = $cf7_form_id > 0
					? add_query_arg( 'cf7_id', $cf7_form_id, $event_url )
					: $event_url;
			?>
				<?php $is_full = is_event_full( $p['ID'] ); ?>
				<article
					aria-label="<?php echo esc_attr( $p['post_title'] . ' - ' . $d->format( get_option( 'date_format', 'F j, Y' ) ) ); ?>"
					class="licinio-timeline-card<?php echo $is_full ? ' fully-booked' : ''; ?>"
					data-event-id="<?php echo esc_attr( $p['ID'] ); ?>"
					data-available-slots="<?php echo esc_attr( $available_slots ); ?>"
					data-total-slots="<?php echo esc_attr( $total_slots ); ?>"
					data-cf7-form-id="<?php echo esc_attr( $cf7_form_id ); ?>"
				>
					<time class="licinio-timeline-card-date" datetime="<?php echo esc_attr( $d->format( 'Y-m-d' ) ); ?>">
						<span class="licinio-timeline-card-day"><?php echo esc_html( $d->format( 'd' ) ); ?></span>
						<span class="licinio-timeline-card-month"><?php echo esc_html( wp_date( 'M', $d->getTimestamp(), $d->getTimezone() ) ); ?></span>
						<span class="licinio-timeline-card-weekday"><?php echo esc_html( wp_date( 'D', $d->getTimestamp(), $d->getTimezone() ) ); ?></span>
					</time>

					<div class="licinio-timeline-card-body">
						<h3 class="licinio-timeline-card-title">
							<a href="<?php echo esc_url( $event_url ); ?>">
								<?php echo esc_html( $p['post_title'] ); ?>
							</a>
						</h3>

						<div class="licinio-timeline-card-time">
							<time datetime="<?php echo esc_attr( $d->format( 'H:i' ) ); ?>">
								<?php echo esc_html( $d->format( get_option( 'time_format', 'H:i' ) ) ); ?>
							</time>
						</div>

						<div class="licinio-timeline-card-slots">
							<?php if ( $total_slots > 0 ) : ?>
								<span class="licinio-timeline-card-slots-available">
									<?php echo esc_html( $available_slots ); ?>
								</span>
								<span class="licinio-timeline-card-slots-sep">/</span>
								<span class="licinio-timeline-card-slots-total">
									<?php echo esc_html( $total_slots ); ?>
								</span>
								<span class="licinio-timeline-card-slots-label">
									<?php esc_html_e( 'available', 'licinio-event-calendar' ); ?>
								</span>
							<?php else : ?>
								<span class="licinio-timeline-card-slots-unlimited">
									<?php esc_html_e( 'No limit', 'licinio-event-calendar' ); ?>
								</span>
							<?php endif; ?>
						</div>

						<?php if ( $is_full ) : ?>
							<span class="licinio-timeline-card-badge fully-booked"><?php esc_html_e( 'Fully Booked', 'licinio-event-calendar' ); ?></span>
						<?php endif; ?>

						<?php if ( $cf7_form_id > 0 && ! $is_full ) : ?>
							<a
								href="<?php echo esc_url( $cf7_url ); ?>"
								class="licinio-timeline-card-book"
								data-event-id="<?php echo esc_attr( $p['ID'] ); ?>"
								data-cf7-id="<?php echo esc_attr( $cf7_form_id ); ?>"
							>
								<?php esc_html_e( 'Book Now', 'licinio-event-calendar' ); ?>
							</a>
						<?php elseif ( $is_full ) : ?>
							<span class="licinio-timeline-card-book licinio-timeline-card-book--disabled"><?php esc_html_e( 'Fully Booked', 'licinio-event-calendar' ); ?></span>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		<?php else : ?>
			<div class="licinio-timeline-empty">
				<p><?php esc_html_e( 'No upcoming events found.', 'licinio-event-calendar' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
