<?php

namespace LicinioEventCalendar;

/**
 * Plugin Name:       Licinio Event Calendar
 * Plugin URI:        https://mario-flores.com/plugins/licinio-event-calendar/
 * Description:       Event calendar, event list, category view and timeline blocks, with optional Contact Form 7 booking.
 * Version:           2.5.0
 * Requires at least: 7.0
 * Requires PHP:      8.0
 * Author:            Mario Flores
 * Author URI:        https://mario-flores.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       licinio-event-calendar
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'LICINIO_VERSION', '2.5.0' );
define( 'LICINIO_FILE', __FILE__ );

// Load shared helper functions.
require_once __DIR__ . '/inc/helpers.php';

// Register both Gutenberg blocks and backwards-compatible shortcodes.
require_once __DIR__ . '/inc/class-shortcodes.php';
\LicinioEventCalendar\Shortcodes::init();

// Render dynamic block previews in the Gutenberg editor.
require_once __DIR__ . '/inc/class-editor-preview.php';

// Load custom post type registration.
require_once __DIR__ . '/inc/class-post-type.php';
PostType::init();
register_activation_hook(__FILE__, [PostType::class, 'activate']);
register_deactivation_hook(__FILE__, [PostType::class, 'deactivate']);

// Load Gutenberg block registration.
require_once __DIR__ . '/inc/class-blocks.php';
Blocks::init();

// Load REST API controller.
require_once __DIR__ . '/inc/class-rest-api.php';
RestApi::init();

// Load Event Date metabox for all public post types.
require_once __DIR__ . '/inc/class-event-date-metabox.php';
EventDateMetabox::init();

// Load Contact Form 7 integration.
require_once __DIR__ . '/inc/class-cf7-integration.php';
CF7Integration::init();

// Load admin settings page.
require_once __DIR__ . '/inc/class-admin-settings.php';
AdminSettings::init();

function get_event_posts($start, $end, $period, $post_type, $terms)
{
    // Resolve date range timestamps.
    if (empty($start)) {
        $date = new \DateTime('Now');
    } else {
        $date = new \DateTime($start);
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
        $date = new \DateTime($end);
    }
    $timestamp_end = $date->getTimestamp();

    // Build WP_Query arguments. Only public post types may be queried, since
    // the post type list can come from shortcode attributes.
    $args = array(
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'post_type'      => sanitize_event_post_types($post_type),
        'meta_query'     => get_event_date_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    );

    // Term filter – replicate the original behaviour of matching slugs
    // across any taxonomy (the original SQL did not restrict taxonomy).
    if (!empty($terms)) {
        $term_slugs = array_map('trim', explode(',', $terms));
        $term_slugs = array_filter($term_slugs);
        if (!empty($term_slugs)) {
            $tax_query_terms = array();
            foreach ($term_slugs as $slug) {
                // Try to find the term in any public taxonomy.
                $taxonomies = get_taxonomies(array('public' => true), 'names');
                foreach ($taxonomies as $tax) {
                    $term = get_term_by('slug', $slug, $tax);
                    if ($term) {
                        $tax_query_terms[] = array(
                            'taxonomy' => $tax,
                            'field'    => 'slug',
                            'terms'    => $slug,
                        );
                        break;
                    }
                }
            }
            if (!empty($tax_query_terms)) {
                $tax_query_terms['relation'] = 'OR';
                $args['tax_query'] = $tax_query_terms; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            }
        }
    }

    $query  = new \WP_Query($args);
    $posts  = array();

    // Start-date meta keys in priority order.
    $start_keys = get_event_start_meta_keys();
    $end_keys   = get_event_end_meta_keys();

    foreach ($query->posts as $post) {
        // Resolve start date.
        $start_date = '';
        foreach ($start_keys as $key) {
            $val = get_post_meta($post->ID, $key, true);
            if (!empty($val)) {
                $start_date = $val;
                break;
            }
        }
        if (empty($start_date)) {
            continue;
        }

        // Resolve end date.
        $end_date = '';
        foreach ($end_keys as $key) {
            $val = get_post_meta($post->ID, $key, true);
            if (!empty($val)) {
                $end_date = $val;
                break;
            }
        }

        // Replicate the original date-overlap logic in PHP.
        $start_ts = event_date_to_timestamp($start_date);
        $end_ts   = event_date_to_timestamp($end_date);

        if (null === $start_ts) {
            continue;
        }

        $in_range = false;

        if (null !== $end_ts) {
            // Event spans from before/at range start into range.
            if ($start_ts <= $timestamp && $end_ts >= $timestamp && $end_ts <= $timestamp_end) {
                $in_range = true;
            }
            // Event starts and ends within range.
            if ($start_ts >= $timestamp && $end_ts <= $timestamp_end && $end_ts >= $timestamp) {
                $in_range = true;
            }
            // Event starts within range and ends after range end.
            if ($start_ts >= $timestamp && $start_ts <= $timestamp_end && $end_ts >= $timestamp_end) {
                $in_range = true;
            }
        } else {
            // No end date – single-day event starting within range.
            if ($start_ts >= $timestamp && $start_ts < $timestamp_end) {
                $in_range = true;
            }
        }

        if ($in_range) {
            $posts[] = array(
                'ID'         => $post->ID,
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
