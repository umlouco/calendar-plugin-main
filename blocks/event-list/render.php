<?php
/**
 * Render callback template for the Licinio Event List block.
 *
 * Queries events via WP_Query with meta_query for event dates and
 * outputs a grouped-by-date HTML list. Each event card includes
 * title, date, time, location, and optional thumbnail.
 *
 * @package LicinioEventCalendar
 *
 * @var array $attributes Block attributes (category, limit, post_type, show_thumbnails).
 */

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

// --- Defaults ---
$category       = $attributes['category'] ?? '';
$limit          = (int) ($attributes['limit'] ?? 10);
$post_type      = $attributes['post_type'] ?? '';
$show_thumbnails = ! empty($attributes['show_thumbnails']);
$period         = $attributes['period'] ?? 'month';

$range_start = time();
$range_date  = ( new \DateTimeImmutable( '@' . $range_start ) )->setTimezone( wp_timezone() );
switch ( $period ) {
	case 'day':
		$range_end = $range_date->modify( '+1 day' )->getTimestamp();
		break;
	case 'week':
		$range_end = $range_date->modify( '+1 week' )->getTimestamp();
		break;
	case 'year':
		$range_end = $range_date->modify( '+1 year' )->getTimestamp();
		break;
	case '15-months':
		$range_end = $range_date->modify( '+15 months' )->getTimestamp();
		break;
	default:
		$range_end = $range_date->modify( '+1 month' )->getTimestamp();
}

$events = [];
$start_keys = $this->fields->get_event_start_meta_keys();
$end_keys = $this->fields->get_event_end_meta_keys();
foreach ( $this->query->published( $post_type, $category ) as $post ) {
	$start_date = $this->fields->get_event_date_value( $post->ID, $start_keys );
	$end_date = $this->fields->get_event_date_value( $post->ID, $end_keys );

	// Resolve location.
	$location = get_post_meta( $post->ID, '_licinio_event_location', true );

	$start_ts    = $this->fields->event_date_to_timestamp( $start_date );
	if ( null === $start_ts ) continue;
	$end_ts      = $this->fields->event_date_to_timestamp( $end_date );
	if ( $start_ts >= $range_end || ( ( null !== $end_ts ? $end_ts : $start_ts ) < $range_start ) ) continue;
	$date_obj    = new \DateTime('now', wp_timezone());
	$date_obj->setTimestamp( $start_ts );
	$date_key    = $date_obj->format( 'Y-m-d' );
	$time_string = $date_obj->format( get_option( 'time_format', 'H:i' ) );

	$events[ $date_key ][] = [
		'ID'          => $post->ID,
		'title'       => $post->post_title,
		'url'         => get_permalink( $post->ID ),
		'start_date'  => $start_date,
		'end_date'    => $end_date,
		'location'    => $location,
		'time'        => $time_string,
		'poster_url'  => $this->fields->get_event_poster_url( $post->ID, 'medium' ),
		'thumbnail'   => get_the_post_thumbnail( $post->ID, 'medium' ),
		'excerpt'     => get_the_excerpt( $post->ID ),
		'is_full'     => $this->fields->is_event_full( $post->ID ),
		'available'   => $this->fields->get_available_slots( $post->ID ),
		'max_slots'   => (int) get_post_meta( $post->ID, '_licinio_event_max_attendees', true ),
	];
}

// Sort by date key ascending.
ksort( $events );

if ( $limit > 0 ) {
	$remaining = $limit;
	foreach ( array_keys( $events ) as $date_key ) {
		$events[ $date_key ] = array_slice( $events[ $date_key ], 0, $remaining );
		$remaining -= count( $events[ $date_key ] );
		if ( $remaining <= 0 ) {
			foreach ( array_keys( $events ) as $future_date ) if ( $future_date > $date_key ) unset( $events[ $future_date ] );
			break;
		}
	}
}

$wrapper_attributes = get_block_wrapper_attributes([
	'class'      => 'licinio-event-list',
	'role'       => 'region',
	'aria-label' => __( 'Event List', 'licinio-event-calendar' ),
]);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<?php if ( ! empty( $events ) ) : ?>
<div class="licinio-events-list">
	<?php foreach ( $events as $date_key => $day_events ) : ?>
		<?php
		$date_label = new \DateTimeImmutable( $date_key );
		?>
		<div class="licinio-events-list-date-group">
			<h3 class="licinio-events-list-date-heading">
				<span class="licinio-events-list-date-day"><?php echo esc_html( $date_label->format( 'j' ) ); ?></span>
				<span class="licinio-events-list-date-month"><?php echo esc_html( wp_date( 'M', $date_label->getTimestamp(), $date_label->getTimezone() ) ); ?></span>
				<span class="licinio-events-list-date-year"><?php echo esc_html( $date_label->format( 'Y' ) ); ?></span>
				<span class="licinio-events-list-date-weekday"><?php echo esc_html( wp_date( 'l', $date_label->getTimestamp(), $date_label->getTimezone() ) ); ?></span>
			</h3>
			<div class="licinio-events-list-items">
				<?php foreach ( $day_events as $event ) : ?>
					<article aria-label="<?php echo esc_attr( $event['title'] . ' - ' . $date_label->format( get_option( 'date_format', 'F j, Y' ) ) ); ?>" class="licinio-events-list-item<?php echo ! empty( $event['is_full'] ) ? ' fully-booked' : ''; ?>">
						<?php if ( $show_thumbnails && ! empty( $event['thumbnail'] ) ) : ?>
							<div class="licinio-events-list-item-thumb">
								<a href="<?php echo esc_url( $event['url'] ); ?>">
									<?php echo $event['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</a>
							</div>
						<?php endif; ?>
						<div class="licinio-events-list-item-body">
							<h4 class="licinio-events-list-item-title">
								<a href="<?php echo esc_url( $event['url'] ); ?>">
									<?php echo esc_html( $event['title'] ); ?>
								</a>
							</h4>
							<div class="licinio-events-list-item-meta">
								<time class="licinio-events-list-item-date" datetime="<?php echo esc_attr( $date_label->format( 'Y-m-d' ) ); ?>">
									<?php echo esc_html( $date_label->format( get_option( 'date_format', 'F j, Y' ) ) ); ?>
								</time>
								<?php if ( ! empty( $event['time'] ) ) : ?>
									<time class="licinio-events-list-item-time" datetime="<?php echo esc_attr( $event['time'] ); ?>">
										<?php echo esc_html( $event['time'] ); ?>
									</time>
								<?php endif; ?>
								<?php if ( ! empty( $event['location'] ) ) : ?>
									<address class="licinio-events-list-item-location">
										<?php echo esc_html( $event['location'] ); ?>
									</address>
								<?php endif; ?>
							</div>
							<?php if ( ! empty( $event['is_full'] ) ) : ?>
								<span class="licinio-events-list-item-badge fully-booked"><?php esc_html_e( 'Fully Booked', 'licinio-event-calendar' ); ?></span>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
<?php else : ?>
	<div class="licinio-events-list licinio-events-list--empty">
		<p><?php esc_html_e( 'No upcoming events found.', 'licinio-event-calendar' ); ?></p>
	</div>
<?php endif; ?>
</div>
