<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

final readonly class EventQuery {
	public function __construct(private EventFields $fields = new EventFields()) {}

	/** @return \WP_Post[] */
	public function published(string $post_type, string $category): array {
		// REST, blocks and shortcodes must enforce the same visibility rules.
		$args = [
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => -1,
			'post_type'      => $this->fields->sanitize_event_post_types( $post_type ),
			'meta_query'     => $this->fields->get_event_date_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		];

		// Category / taxonomy filter.
		if ( ! empty( $category ) ) {
			$term_slugs = array_map( 'trim', explode( ',', $category ) );
			$term_slugs = array_unique( array_filter( $term_slugs ) );
			if ( count( $term_slugs ) > 50 ) {
				return [];
			}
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

		$query = new \WP_Query($args);
		return array_filter($query->posts, static fn($post) => is_post_publicly_viewable($post) && '' === $post->post_password);
	}

	public function get_event_posts($start, $end, $period, $post_type, $terms)
	{
		// Resolve date range timestamps.
		if (empty($start)) {
			$date = new \DateTime('Now', wp_timezone());
		} else {
			$date = new \DateTime($start, wp_timezone());
		}
		$timestamp = $date->getTimestamp();

		if (empty($end)) {
			switch ($period) {
				case 'day':
					$date->modify('+1 day');
					break;
				case 'week':
					$date->modify('+1 week');
					break;
				case 'month':
					$date->modify('+1 month');
					break;
				case 'year':
					$date->modify('+1 year');
					break;
				case '15-months':
					$date->modify('+15 month');
					break;
				default:
					$date->modify('+1 week');
			}
		} else {
			$date = new \DateTime($end, wp_timezone());
		}
		$timestamp_end = $date->getTimestamp();

		$posts  = array();

		// Start-date meta keys in priority order.
		$start_keys = $this->fields->get_event_start_meta_keys();
		$end_keys   = $this->fields->get_event_end_meta_keys();

		foreach ($this->published($post_type, $terms) as $post) {
			$start_date = $this->fields->get_event_date_value($post->ID, $start_keys);
			$end_date = $this->fields->get_event_date_value($post->ID, $end_keys);

			// Replicate the original date-overlap logic in PHP.
			$start_ts = $this->fields->event_date_to_timestamp($start_date);
			$end_ts   = $this->fields->event_date_to_timestamp($end_date);

			if (null === $start_ts) {
				continue;
			}

			$in_range = $start_ts < $timestamp_end
				&& (null !== $end_ts ? $end_ts >= $timestamp : $start_ts >= $timestamp);

			if ($in_range) {
				$posts[] = array(
					'ID'		 => $post->ID,
					'post_title' => $post->post_title,
					'start_date' => $start_date,
					'end_date'   => $end_date,
					'start_ts'   => $start_ts,
				);
			}
		}

		// Sort by resolved start timestamp: stored values may be Unix timestamps
		// or date strings, so the raw meta value cannot be compared directly.
		usort($posts, function ($a, $b) {
			return $a['start_ts'] <=> $b['start_ts'];
		});

		return $posts;
	}
}
