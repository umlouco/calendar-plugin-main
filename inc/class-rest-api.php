<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * REST API controller for Licinio Event Calendar.
 *
 * Registers routes under licinio-event-calendar/v1 and returns JSON event data
 * via WP_Query with proper meta_query.
 *
 * @package LicinioEventCalendar
 */
class RestApi {
	public function __construct(private EventQuery $query, private EventFields $fields) {}


	/**
	 * Hook into WordPress.
	 */
	public function init(): void {
		add_action('rest_api_init', [$this, 'register_routes']);
	}

	/**
	 * Register REST routes.
	 *
	 * - GET /licinio-event-calendar/v1/events        – list of events (public)
	 * - GET /licinio-event-calendar/v1/events/{id}    – single event detail (public)
	 */
	public function register_routes(): void {
		register_rest_route('licinio-event-calendar/v1', '/events', [
			'methods'             => 'GET',
			'callback'            => [$this, 'get_events'],
			'permission_callback' => '__return_true',
			'args'                => [
				'category' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'start_date' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'start' => [ 'required' => false, 'sanitize_callback' => 'sanitize_text_field' ],
				'end_date' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'end' => [ 'required' => false, 'sanitize_callback' => 'sanitize_text_field' ],
				'post_type' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'limit' => [
					'required'          => false,
					'sanitize_callback' => 'absint',
				],
				'include_full' => [
					'required'          => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				],
				'period' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
			],
		]);

		register_rest_route('licinio-event-calendar/v1', '/events/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [$this, 'get_event'],
			'permission_callback' => '__return_true',
			'args'                => [
				'id' => [
					'required'          => true,
					'sanitize_callback' => 'absint',
					'validate_callback' => function ($param) {
						return is_numeric($param) && (int) $param > 0;
					},
				],
			],
		]);
	}

	/**
	 * GET /licinio-event-calendar/v1/events
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_events(\WP_REST_Request $request): \WP_REST_Response {
		$category    = $request->get_param('category') ?? '';
		$start_date  = $request->get_param('start_date') ?? $request->get_param('start') ?? '';
		$end_date    = $request->get_param('end_date') ?? $request->get_param('end') ?? '';
		$post_type   = $request->get_param('post_type') ?? '';
		$limit       = $request->get_param('limit') ? (int) $request->get_param('limit') : -1;
		$include_full = $request->get_param('include_full'); // null = include all, bool = filter
		$period      = $request->get_param('period') ?? '';

		if ( ! is_string( $category ) || strlen( $category ) > 2048 || substr_count( $category, ',' ) >= 50 || ! is_string( $post_type ) ) {
			return new \WP_REST_Response( [ 'code' => 'invalid_filter' ], 400 );
		}
		$events = [];

		// Start-date meta keys in priority order (matches get_event_posts).
		$start_keys = $this->fields->get_event_start_meta_keys();
		// End-date meta keys in priority order.
		$end_keys   = $this->fields->get_event_end_meta_keys();

		// Resolve date range for server-side filtering.
		$range_start = 0;
		$range_end   = 0;

		if ( ! empty( $start_date ) ) {
			try {
				$dt = new \DateTime( $start_date, wp_timezone() );
				$range_start = $dt->getTimestamp();
			} catch ( \Exception $e ) {
				$range_start = 0;
			}
		}

		if ( ! empty( $end_date ) ) {
			try {
				$dt = new \DateTime( $end_date, wp_timezone() );
				$range_end = $dt->getTimestamp();
			} catch ( \Exception $e ) {
				$range_end = 0;
			}
		} elseif ( ! empty( $period ) && empty( $end_date ) ) {
			// Fallback to period-based range when end_date is not given.
			try {
				$dt = new \DateTime( ! empty( $start_date ) ? $start_date : 'Now', wp_timezone() );
			} catch ( \Exception $e ) {
				$dt = new \DateTime( 'Now' );
			}
			if ( empty( $start_date ) ) {
				$range_start = $dt->getTimestamp();
			}
			switch ( $period ) {
				case 'day':
					$dt->modify( '+1 day' );
					break;
				case 'week':
					$dt->modify( '+1 week' );
					break;
				case 'month':
					$dt->modify( '+1 month' );
					break;
				case 'year':
					$dt->modify( '+1 year' );
					break;
				case '15-months':
					$dt->modify( '+15 month' );
					break;
				default:
					$dt->modify( '+1 week' );
			}
			$range_end = $dt->getTimestamp();
		}

		foreach ( $this->query->published( $post_type, $category ) as $post ) {
			$start_val = $this->fields->get_event_date_value( $post->ID, $start_keys );
			$end_val   = $this->fields->get_event_date_value( $post->ID, $end_keys );
			$start_ts = $this->fields->event_date_to_timestamp($start_val);
			$end_ts   = $this->fields->event_date_to_timestamp($end_val);
			if (null === $start_ts) continue;

			// Apply date-range filtering when a range is set.
			if ( $range_start > 0 || $range_end > 0 ) {
				$in_range = ( ! $range_end || $start_ts < $range_end )
					&& ( ! $range_start || ( null !== $end_ts ? $end_ts >= $range_start : $start_ts >= $range_start ) );

				if ( ! $in_range ) {
					continue;
				}
			}

			$is_full = $this->fields->is_event_full( $post->ID );

			// Optionally exclude fully-booked events.
			if ( false === $include_full && $is_full ) {
				continue;
			}

			$date = new \DateTime('now', new \DateTimeZone($this->fields->get_calendar_timezone()));
			$date->setTimestamp( $start_ts );

			$event = [
				'id'      => (int) $post->ID,
				'title'   => $post->post_title,
				'start'   => $date->format( 'Y-m-d\TH:i:sP' ),
				'url'     => get_permalink( $post->ID ),
				'is_full' => $is_full,
			];

			if ( null !== $end_ts ) {
				$endDate = new \DateTime('now', new \DateTimeZone($this->fields->get_calendar_timezone()));
				$endDate->setTimestamp( $end_ts );
				$endDate->modify( '+1 day' );
				$event['end'] = $endDate->format( 'Y-m-d\TH:i:sP' );
			}

			$events[] = $event;
		}

		// Sort by start date ascending.
		usort( $events, function ( $a, $b ) {
			return strcmp( $a['start'], $b['start'] );
		} );
		if ($limit > 0) $events = array_slice($events, 0, $limit);

		return new \WP_REST_Response( $events, 200 );
	}

	/**
	 * GET /licinio-event-calendar/v1/events/{id}
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_event( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		// Public endpoint: never return content that is not publicly viewable.
		if ( $post_id < 1 || ! $post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			return new \WP_REST_Response( [
				'code'    => 'not_found',
				'message' => __( 'Event not found.', 'licinio-event-calendar' ),
			], 404 );
		}

		$start_val = $this->fields->get_event_date_value( $post->ID, $this->fields->get_event_start_meta_keys() );
		$end_val   = $this->fields->get_event_date_value( $post->ID, $this->fields->get_event_end_meta_keys() );
		$start_timestamp = $this->fields->event_date_to_timestamp($start_val);
		if (null === $start_timestamp) {
			return new \WP_REST_Response( [ 'code' => 'not_found', 'message' => __( 'Event not found.', 'licinio-event-calendar' ) ], 404 );
		}
		$date = new \DateTime('now', new \DateTimeZone($this->fields->get_calendar_timezone()));
		$date->setTimestamp( $start_timestamp );

		$event = [
			'id'              => (int) $post->ID,
			'title'           => $post->post_title,
			'content'         => apply_filters( 'the_content', $post->post_content ),
			'excerpt'         => get_the_excerpt( $post ),
			'start'           => $date->format( 'Y-m-d\TH:i:sP' ),
			'url'             => get_permalink( $post->ID ),
			'is_full'         => $this->fields->is_event_full( $post->ID ),
			'poster_url'      => $this->fields->get_event_poster_url( $post->ID, 'full' ),
			'available_slots' => $this->fields->get_available_slots( $post->ID ),
			'max_attendees'   => (int) get_post_meta( $post->ID, '_licinio_event_max_attendees', true ),
			'location'        => get_post_meta( $post->ID, '_licinio_event_location', true ),
		];

		if ( ! empty( $end_val ) ) {
			$endDate = new \DateTime('now', new \DateTimeZone($this->fields->get_calendar_timezone()));
			$end_timestamp = $this->fields->event_date_to_timestamp($end_val);
			$endDate->setTimestamp( null === $end_timestamp ? $start_timestamp : $end_timestamp );
			$endDate->modify( '+1 day' );
			$event['end'] = $endDate->format( 'Y-m-d\TH:i:sP' );
		}

		return new \WP_REST_Response( $event, 200 );
	}
}
