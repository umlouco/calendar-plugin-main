<?php
/**
 * Render callback template for the Licinio Category View block.
 *
 * Outputs a category selector dropdown, a calendar/list toggle, and
 * container divs for FullCalendar and a list view.  The frontend JS
 * handles toggling between views and re-fetching when the category
 * changes.
 *
 * @package LicinioEventCalendar
 *
 * @var array $attributes Block attributes (category, period, post_type).
 */

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

// Enqueue FullCalendar v6 bundle (JS + CSS injected at runtime).
wp_enqueue_script(
	'licinio-fullcalendar',
	plugins_url('js/fullcalendar.min.js', LICINIO_EVENT_CALENDAR_FILE),
	[],
	'6.1.21',
	true
);

// Enqueue the block view script.
wp_enqueue_script(
	'licinio-category-view-block-view',
	plugins_url('blocks/category-view/view.js', LICINIO_EVENT_CALENDAR_FILE),
	['licinio-fullcalendar'],
	LICINIO_EVENT_CALENDAR_VERSION,
	true
);

// Get all terms from the licinio_event_category taxonomy.
$licinio_calendar_terms = get_terms([
	'taxonomy'   => 'licinio_event_category',
	'hide_empty' => false,
]);
if (is_wp_error($licinio_calendar_terms)) {
	$licinio_calendar_terms = [];
}

// Pass shared settings and the REST URL to the view script.
wp_localize_script(
	'licinio-category-view-block-view',
	'licinioCategoryViewBlock',
	[
		'restUrl'     => esc_url_raw(rest_url('licinio-event-calendar/v1/events')),
		'nonce'       => wp_create_nonce('wp_rest'),
		'category'    => esc_attr($attributes['category'] ?? ''),
		'period'      => esc_attr($attributes['period'] ?? 'month'),
		'postType'    => esc_attr($attributes['post_type'] ?? ''),
		'initialDate' => current_time('Y-m-d'),
		'locale'      => strtolower((string) strtok(get_locale(), '_')),
		'timeZone'    => get_calendar_timezone(),
		'buttonText'  => [
			'today' => __('Today', 'licinio-event-calendar'),
			'month' => __('Month', 'licinio-event-calendar'),
			'week'  => __('Week', 'licinio-event-calendar'),
			'day'   => __('Day', 'licinio-event-calendar'),
			'list'  => __('List', 'licinio-event-calendar'),
		],
		'i18n'        => [
			'fullyBooked' => __('Fully Booked', 'licinio-event-calendar'),
			'noEvents'    => __('No events found.', 'licinio-event-calendar'),
		],
	]
);

$wrapper_attributes = get_block_wrapper_attributes([
	'id'              => wp_unique_id('licinio-category-view-block-'),
	'class'           => 'licinio-category-view-block',
	'role'            => 'region',
	'aria-label'      => __('Event Category View', 'licinio-event-calendar'),
	'data-category'   => (string) ($attributes['category'] ?? ''),
	'data-period'     => (string) ($attributes['period'] ?? 'month'),
	'data-post-type'  => (string) ($attributes['post_type'] ?? ''),
	'data-max-events' => (string) ((int) ($attributes['max_events'] ?? 10)),
]);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> >
	<div class="licinio-category-view-controls">
		<!-- Category selector dropdown -->
		<select class="licinio-category-view-select" aria-label="<?php esc_attr_e('Select category', 'licinio-event-calendar'); ?>">
			<option value=""><?php esc_html_e('All categories', 'licinio-event-calendar'); ?></option>
			<?php foreach ($licinio_calendar_terms as $licinio_calendar_term) : ?>
				<option value="<?php echo esc_attr($licinio_calendar_term->slug); ?>">
					<?php echo esc_html($licinio_calendar_term->name); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<!-- Calendar / List toggle switch -->
		<div class="licinio-category-view-toggle">
			<button type="button" class="licinio-toggle-btn licinio-toggle-btn--calendar active" data-view="calendar">
				<?php esc_html_e('Calendar', 'licinio-event-calendar'); ?>
			</button>
			<button type="button" class="licinio-toggle-btn licinio-toggle-btn--list" data-view="list">
				<?php esc_html_e('List', 'licinio-event-calendar'); ?>
			</button>
		</div>
	</div>

	<!-- FullCalendar container -->
	<div class="licinio-category-view-calendar"></div>

	<!-- List view container (hidden by default) -->
	<div class="licinio-category-view-list" style="display:none;"></div>
</div>
