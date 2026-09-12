<?php
/**
 * Render callback template for the MF Category View block.
 *
 * Outputs a category selector dropdown, a calendar/list toggle, and
 * container divs for FullCalendar and a list view.  The frontend JS
 * handles toggling between views and re-fetching when the category
 * changes.
 *
 * @package MfCalendar
 *
 * @var array $attributes Block attributes (category, period, post_type).
 */

namespace MfCalendar;

defined( 'ABSPATH' ) || exit;

// Enqueue FullCalendar v6 bundle (JS + CSS injected at runtime).
wp_enqueue_script(
	'mf-fullcalendar',
	plugins_url('js/fullcalendar.min.js', MF_CALENDAR_FILE),
	[],
	'6.1.15',
	true
);

// Enqueue the block view script.
wp_enqueue_script(
	'mf-category-view-block-view',
	plugins_url('blocks/category-view/view.js', MF_CALENDAR_FILE),
	['mf-fullcalendar'],
	MF_CALENDAR_VERSION,
	true
);

// Get all terms from the mf_event_category taxonomy.
$mf_calendar_terms = get_terms([
	'taxonomy'   => 'mf_event_categoy',
	'hide_empty' => false,
]);
if (is_wp_error($mf_calendar_terms)) {
	$mf_calendar_terms = [];
}

// Pass shared settings and the REST URL to the view script.
wp_localize_script(
	'mf-category-view-block-view',
	'mfCategoryViewBlock',
	[
		'restUrl'     => esc_url_raw(rest_url('mf-calendar/v1/events')),
		'nonce'       => wp_create_nonce('wp_rest'),
		'category'    => esc_attr($attributes['category'] ?? ''),
		'period'      => esc_attr($attributes['period'] ?? 'month'),
		'postType'    => esc_attr($attributes['post_type'] ?? ''),
		'initialDate' => current_time('Y-m-d'),
		'locale'      => strtolower((string) strtok(get_locale(), '_')),
		'timeZone'    => get_calendar_timezone(),
		'buttonText'  => [
			'today' => __('Today', 'mf-calendar'),
			'month' => __('Month', 'mf-calendar'),
			'week'  => __('Week', 'mf-calendar'),
			'day'   => __('Day', 'mf-calendar'),
			'list'  => __('List', 'mf-calendar'),
		],
		'i18n'        => [
			'fullyBooked' => __('Fully Booked', 'mf-calendar'),
			'noEvents'    => __('No events found.', 'mf-calendar'),
		],
	]
);

$wrapper_attributes = get_block_wrapper_attributes([
	'id'              => wp_unique_id('mf-category-view-block-'),
	'class'           => 'mf-category-view-block',
	'role'            => 'region',
	'aria-label'      => __('Event Category View', 'mf-calendar'),
	'data-category'   => (string) ($attributes['category'] ?? ''),
	'data-period'     => (string) ($attributes['period'] ?? 'month'),
	'data-post-type'  => (string) ($attributes['post_type'] ?? ''),
	'data-max-events' => (string) ((int) ($attributes['max_events'] ?? 10)),
]);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> >
	<div class="mf-category-view-controls">
		<!-- Category selector dropdown -->
		<select class="mf-category-view-select" aria-label="<?php esc_attr_e('Select category', 'mf-calendar'); ?>">
			<option value=""><?php esc_html_e('All categories', 'mf-calendar'); ?></option>
			<?php foreach ($mf_calendar_terms as $mf_calendar_term) : ?>
				<option value="<?php echo esc_attr($mf_calendar_term->slug); ?>">
					<?php echo esc_html($mf_calendar_term->name); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<!-- Calendar / List toggle switch -->
		<div class="mf-category-view-toggle">
			<button type="button" class="mf-toggle-btn mf-toggle-btn--calendar active" data-view="calendar">
				<?php esc_html_e('Calendar', 'mf-calendar'); ?>
			</button>
			<button type="button" class="mf-toggle-btn mf-toggle-btn--list" data-view="list">
				<?php esc_html_e('List', 'mf-calendar'); ?>
			</button>
		</div>
	</div>

	<!-- FullCalendar container -->
	<div class="mf-category-view-calendar"></div>

	<!-- List view container (hidden by default) -->
	<div class="mf-category-view-list" style="display:none;"></div>
</div>
