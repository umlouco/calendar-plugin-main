<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

// Existing public helpers used by integrations and templates.
function get_calendar_timezone(): string {
	return (new EventFields())->get_calendar_timezone();
}

function event_date_to_timestamp($value): ?int {
	return (new EventFields())->event_date_to_timestamp($value);
}

function is_event_full(int $post_id): bool {
	return (new EventFields())->is_event_full($post_id);
}

function get_event_posts($start, $end, $period, $post_type, $terms) {
	return (new EventQuery())->get_event_posts($start, $end, $period, $post_type, $terms);
}
