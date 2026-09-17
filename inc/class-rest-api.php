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

	/**
	 * Hook into WordPress.
	 */
	public static function init(): void {
		add_action('rest_api_init', [self::class, 'register_routes']);
	}

	/**
	 * Register REST routes.
	 *
	 * - GET /licinio-event-calendar/v1/events        – list of events (public)
	 * - GET /licinio-event-calendar/v1/events/{id}    – single event detail (public)
	 */
	public static function register_routes(): void {
		register_rest_route('licinio-event-calendar/v1', '/events', [
			'methods'             => 'GET',
			'callback'            => [self::class, 'get_events'],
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
			'callback'            => [self::class, 'get_event'],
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
	public static function get_events(\WP_REST_Request $request): \WP_REST_Response {
		$category    = $request->get_param('category') ?? '';
		$start_date  = $request->get_param('start_date') ?? $request->get_param('start') ?? '';
		$end_date    = $request->get_param('end_date') ?? $request->get_param('end') ?? '';
		$post_type   = $request->get_param('post_type') ?? '';
		$limit       = $request->get_param('limit') ? (int) $request->get_param('limit') : -1;
		$include_full = $request->get_param('include_full'); // null = include all, bool = filter
		$period      = $request->get_param('period') ?? '';

		// This endpoint is public, so only public post types may be queried.
		$args = [
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'post_type'      => sanitize_event_post_types( $post_type ),
			'meta_query'     => get_event_date_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		];

		// Category / taxonomy filter.
		if ( ! empty( $category ) ) {
			$term_slugs = array_map( 'trim', explode( ',', $category ) );
			$term_slugs = array_filter( $term_slugs );
			if ( ! empty( $term_slugs ) ) {
				$tax_query_terms = [];
				$taxonomies      = get_taxonomies( [ 'public' => true ], 'names' );
				foreach ( $term_slugs as $slug ) {
					foreach ( $taxonomies as $tax ) {
						$term = get_term_by( 'slug', $slug, $tax );
						if ( $term ) {
							$tax_query_terms[] = [
								'taxonomy' => $tax,
								'field'    => 'slug',
								'terms'    => $slug,
							];
							break;
						}
					}
				}
				if ( ! empty( $tax_query_terms ) ) {
					$tax_query_terms['relation'] = 'OR';
					$args['tax_query']           = $tax_query_terms;
				}
			}
		}

		$query  = new \WP_Query( $args );
		$events = [];

		// Start-date meta keys in priority order (matches get_event_posts).
		$start_keys = get_event_start_meta_keys();
		// End-date meta keys in priority order.
		$end_keys   = get_event_end_meta_keys();

		// Resolve date range for server-side filtering.
		$range_start = 0;
		$range_end   = 0;

		if ( ! empty( $start_date ) ) {
			try {
				$dt = new \DateTime( $start_date );
				$range_start = $dt->getTimestamp();
			} catch ( \Exception $e ) {
				$range_start = 0;
			}
		}

		if ( ! empty( $end_date ) ) {
			try {
				$dt = new \DateTime( $end_date );
				$range_end = $dt->getTimestamp();
			} catch ( \Exception $e ) {
				$range_end = 0;
			}
		} elseif ( ! empty( $period ) && empty( $end_date ) ) {
			// Fallback to period-based range when end_date is not given.
			try {
				$dt = new \DateTime( ! empty( $start_date ) ? $start_date : 'Now' );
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

		foreach ( $query->posts as $post ) {
			// Resolve start date.
			$start_val = '';
			foreach ( $start_keys as $key ) {
				$val = get_post_meta( $post->ID, $key, true );
				if ( ! empty( $val ) ) {
					$start_val = $val;
					break;
				}
			}
			if ( empty( $start_val ) ) {
				continue;
			}

			// Resolve end date.
			$end_val = '';
			foreach ( $end_keys as $key ) {
				$val = get_post_meta( $post->ID, $key, true );
				if ( ! empty( $val ) ) {
					$end_val = $val;
					break;
				}
			}

			$start_ts = event_date_to_timestamp($start_val);
			$end_ts   = event_date_to_timestamp($end_val);
			if (null === $start_ts) continue;

			// Apply date-range filtering when a range is set.
			if ( $range_start > 0 || $range_end > 0 ) {
				$in_range = false;

				if ( null !== $end_ts ) {
					// Event spans from before/at range start into range.
					if ( $start_ts <= $range_start && $end_ts >= $range_start && $end_ts <= $range_end ) {
						$in_range = true;
					}
					// Event starts and ends within range.
					if ( $start_ts >= $range_start && $end_ts <= $range_end && $end_ts >= $range_start ) {
						$in_range = true;
					}
					// Event starts within range and ends after range end.
					if ( $start_ts >= $range_start && $start_ts <= $range_end && $end_ts >= $range_end ) {
						$in_range = true;
					}
				} else {
					// Single-day event starting within range.
					if ( $start_ts >= $range_start && $start_ts < $range_end ) {
						$in_range = true;
					}
				}

				if ( ! $in_range ) {
					continue;
				}
			}

			$is_full = is_event_full( $post->ID );

			// Optionally exclude fully-booked events.
			if ( false === $include_full && $is_full ) {
				continue;
			}

			$date = new \DateTime();
			$date->setTimestamp( $start_ts );

			$event = [
				'id'      => (int) $post->ID,
				'title'   => $post->post_title,
				'start'   => $date->format( 'Y-m-d\TH:i:s\Z' ),
				'url'     => get_permalink( $post->ID ),
				'is_full' => $is_full,
			];

			if ( null !== $end_ts ) {
				$endDate = new \DateTime();
				$endDate->setTimestamp( $end_ts );
				$endDate->modify( '+1 day' );
				$event['end'] = $endDate->format( 'Y-m-d\TH:i:s\Z' );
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
	public static function get_event( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		// Public endpoint: never return content that is not publicly viewable.
		if ( ! $post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			return new \WP_REST_Response( [
				'code'    => 'not_found',
				'message' => __( 'Event not found.', 'licinio-event-calendar' ),
			], 404 );
		}

		// Resolve start date.
		$start_keys = get_event_start_meta_keys();
		$start_val  = '';
		foreach ( $start_keys as $key ) {
			$val = get_post_meta( $post->ID, $key, true );
			if ( ! empty( $val ) ) {
				$start_val = $val;
				break;
			}
		}

		// Resolve end date.
		$end_keys = get_event_end_meta_keys();
		$end_val  = '';
		foreach ( $end_keys as $key ) {
			$val = get_post_meta( $post->ID, $key, true );
			if ( ! empty( $val ) ) {
				$end_val = $val;
				break;
			}
		}

		$start_timestamp = event_date_to_timestamp($start_val);
		if (null === $start_timestamp) return new \WP_REST_Response( [ 'code' => 'invalid_event_date', 'message' => __( 'Event date is invalid.', 'licinio-event-calendar' ) ], 500 );
		$date = new \DateTime();
		$date->setTimestamp( $start_timestamp );

		$event = [
			'id'              => (int) $post->ID,
			'title'           => $post->post_title,
			'content'         => apply_filters( 'the_content', $post->post_content ),
			'excerpt'         => get_the_excerpt( $post ),
			'start'           => $date->format( 'Y-m-d\TH:i:s\Z' ),
			'url'             => get_permalink( $post->ID ),
			'is_full'         => is_event_full( $post->ID ),
			'poster_url'      => get_event_poster_url( $post->ID, 'full' ),
			'available_slots' => get_available_slots( $post->ID ),
			'max_attendees'   => (int) get_post_meta( $post->ID, '_licinio_event_max_attendees', true ),
			'location'        => get_post_meta( $post->ID, '_licinio_event_location', true ),
		];

		if ( ! empty( $end_val ) ) {
			$endDate = new \DateTime();
			$end_timestamp = event_date_to_timestamp($end_val);
			$endDate->setTimestamp( null === $end_timestamp ? $start_timestamp : $end_timestamp );
			$endDate->modify( '+1 day' );
			$event['end'] = $endDate->format( 'Y-m-d\TH:i:s\Z' );
		}

		return new \WP_REST_Response( $event, 200 );
	}
}
