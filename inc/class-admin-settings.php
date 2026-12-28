<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

/**
 * Register and render the Licinio Event Calendar admin settings page.
 *
 * Adds a "Licinio Event Calendar" sub-page under "Settings" in the WordPress admin
 * menu.  Uses the Settings API (register_setting, add_settings_section,
 * add_settings_field) to store a global defaults array under the
 * 'licinio_calendar_settings' option.
 */
class AdminSettings {
	public function __construct(private EventFields $fields) {}


	/**
	 * Option name used by register_setting / get_option.
	 */
	private const OPTION_NAME = 'licinio_calendar_settings';

	/**
	 * Hook into WordPress.
	 */
	public function init(): void {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Add the settings page under Settings > Licinio Event Calendar.
	 */
	public function add_settings_page(): void {
		add_options_page(
			__( 'Licinio Event Calendar Settings', 'licinio-event-calendar' ),
			__( 'Licinio Event Calendar', 'licinio-event-calendar' ),
			'manage_options',
			'licinio-event-calendar-settings',
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Register settings, sections and fields.
	 */
	public function register_settings(): void {
		register_setting( 'licinio_calendar_settings_group', self::OPTION_NAME, [
			'sanitize_callback' => [ $this, 'sanitize_settings' ],
			'default'           => $this->fields->defaults(),
		] );

		add_settings_section(
			'licinio_calendar_main_section',
			__( 'Global Defaults', 'licinio-event-calendar' ),
			[ $this, 'render_section_intro' ],
			'licinio-event-calendar-settings'
		);

		add_settings_field(
			'default_view',
			__( 'Default Calendar View', 'licinio-event-calendar' ),
			[ $this, 'field_default_view' ],
			'licinio-event-calendar-settings',
			'licinio_calendar_main_section'
		);

		add_settings_field(
			'default_timezone',
			__( 'Default Timezone', 'licinio-event-calendar' ),
			[ $this, 'field_default_timezone' ],
			'licinio-event-calendar-settings',
			'licinio_calendar_main_section'
		);

		add_settings_field(
			'cf7_fallback_id',
			__( 'CF7 Form Fallback ID', 'licinio-event-calendar' ),
			[ $this, 'field_cf7_fallback_id' ],
			'licinio-event-calendar-settings',
			'licinio_calendar_main_section'
		);

		add_settings_field(
			'max_events_per_page',
			__( 'Max Events Per Page', 'licinio-event-calendar' ),
			[ $this, 'field_max_events_per_page' ],
			'licinio-event-calendar-settings',
			'licinio_calendar_main_section'
		);

		add_settings_field(
			'color_scheme',
			__( 'Color Scheme', 'licinio-event-calendar' ),
			[ $this, 'field_color_scheme' ],
			'licinio-event-calendar-settings',
			'licinio_calendar_main_section'
		);
	}

	/**
	 * Sanitize the submitted settings array.
	 *
	 * @param  mixed $input Raw POST data.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ): array {
		$output = $this->fields->defaults();

		if ( is_array( $input ) ) {
			// Default view.
			if ( isset( $input['default_view'] ) && in_array( $input['default_view'], [ 'month', 'week', 'list' ], true ) ) {
				$output['default_view'] = $input['default_view'];
			}

			// Timezone.
			if ( isset( $input['default_timezone'] ) ) {
				$tz = sanitize_text_field( $input['default_timezone'] );
				if ( in_array( $tz, timezone_identifiers_list(), true ) ) {
					$output['default_timezone'] = $tz;
				}
			}

			// CF7 fallback ID.
			$output['cf7_fallback_id'] = isset( $input['cf7_fallback_id'] )
				? max( 0, (int) $input['cf7_fallback_id'] )
				: 0;

			// Max events per page.
			$output['max_events_per_page'] = isset( $input['max_events_per_page'] )
				? max( 1, (int) $input['max_events_per_page'] )
				: 10;

			// Color scheme.
			if ( isset( $input['color_scheme'] ) && in_array( $input['color_scheme'], [ 'light', 'dark', 'blue' ], true ) ) {
				$output['color_scheme'] = $input['color_scheme'];
			}
		}

		return $output;
	}

	/**
	 * Render the settings page wrapper.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Licinio Event Calendar Settings', 'licinio-event-calendar' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'licinio_calendar_settings_group' );
				do_settings_sections( 'licinio-event-calendar-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Intro text for the main settings section.
	 */
	public function render_section_intro(): void {
		echo '<p>' . esc_html__( 'These values are used as fallbacks when a block does not specify the corresponding attribute.', 'licinio-event-calendar' ) . '</p>';
	}

	/**
	 * Field: Default Calendar View (month / week / list).
	 */
	public function field_default_view(): void {
		$options = get_option( self::OPTION_NAME, $this->fields->defaults() );
		$current = $options['default_view'] ?? 'month';
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_view]">
			<option value="month" <?php selected( $current, 'month' ); ?>><?php esc_html_e( 'Month', 'licinio-event-calendar' ); ?></option>
			<option value="week"  <?php selected( $current, 'week' ); ?>><?php esc_html_e( 'Week', 'licinio-event-calendar' ); ?></option>
			<option value="list"  <?php selected( $current, 'list' ); ?>><?php esc_html_e( 'List', 'licinio-event-calendar' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Field: Default Timezone selector.
	 */
	public function field_default_timezone(): void {
		$options = get_option( self::OPTION_NAME, $this->fields->defaults() );
		$current = $options['default_timezone'] ?? $this->fields->get_site_timezone_identifier();
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_timezone]">
			<?php foreach ( timezone_identifiers_list() as $tz ) : ?>
				<option value="<?php echo esc_attr( $tz ); ?>" <?php selected( $current, $tz ); ?>>
					<?php echo esc_html( $tz ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Field: CF7 Form Fallback ID.
	 */
	public function field_cf7_fallback_id(): void {
		$options = get_option( self::OPTION_NAME, $this->fields->defaults() );
		$value   = $options['cf7_fallback_id'] ?? 0;
		?>
		<input
			type="number"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[cf7_fallback_id]"
			value="<?php echo esc_attr( $value ); ?>"
			min="0"
			step="1"
		/>
		<p class="description">
			<?php esc_html_e( 'Fallback Contact Form 7 form ID used when a specific event does not have one assigned.', 'licinio-event-calendar' ); ?>
		</p>
		<?php
	}

	/**
	 * Field: Max Events Per Page.
	 */
	public function field_max_events_per_page(): void {
		$options = get_option( self::OPTION_NAME, $this->fields->defaults() );
		$value   = $options['max_events_per_page'] ?? 10;
		?>
		<input
			type="number"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_events_per_page]"
			value="<?php echo esc_attr( $value ); ?>"
			min="1"
			step="1"
		/>
		<?php
	}

	/**
	 * Field: Color Scheme (light / dark / blue).
	 */
	public function field_color_scheme(): void {
		$options = get_option( self::OPTION_NAME, $this->fields->defaults() );
		$current = $options['color_scheme'] ?? 'light';
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[color_scheme]">
			<option value="light" <?php selected( $current, 'light' ); ?>><?php esc_html_e( 'Light', 'licinio-event-calendar' ); ?></option>
			<option value="dark"  <?php selected( $current, 'dark' ); ?>><?php esc_html_e( 'Dark', 'licinio-event-calendar' ); ?></option>
			<option value="blue"  <?php selected( $current, 'blue' ); ?>><?php esc_html_e( 'Blue', 'licinio-event-calendar' ); ?></option>
		</select>
		<?php
	}
}
