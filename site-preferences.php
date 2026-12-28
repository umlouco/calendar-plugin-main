<?php
/** Administrator-managed site preferences. */

defined( 'ABSPATH' ) || exit;

function licinio_event_calendar_preferences_fields(): array {
	return array(
		'start' => array( __( 'Additional start date fields', 'licinio-event-calendar' ), 'keys', '' ),
		'end' => array( __( 'Additional end date fields', 'licinio-event-calendar' ), 'keys', '' ),
	);
}

function licinio_event_calendar_preferences( string $key ): string {
	$values = get_option( 'licinio_event_calendar_preferences', array() );
	return (string) ( $values[ $key ] ?? licinio_event_calendar_preferences_fields()[ $key ][2] );
}

function licinio_event_calendar_preferences_clean( mixed $input ): array {
	$clean = array();
	foreach ( licinio_event_calendar_preferences_fields() as $key => list( , $kind, $default ) ) {
		$value = is_string( $input[ $key ] ?? null ) ? trim( $input[ $key ] ) : '';
		$clean[ $key ] = match ( $kind ) {
			'keys' => implode( ', ', array_filter( array_map( static fn( $item ) => sanitize_key( trim( $item ) ), explode( ',', $value ) ), static fn( $item ) => '' !== $item && ! str_starts_with( $item, '_' ) ) ),
			'key'  => sanitize_key( $value ) ?: $default,
			'checkbox' => '1' === $value ? '1' : '0',
			default => sanitize_textarea_field( $value ),
		};
	}
	return $clean;
}

add_action( 'admin_init', static function (): void {
	register_setting( 'licinio_event_calendar_preferences', 'licinio_event_calendar_preferences', array( 'type' => 'array', 'sanitize_callback' => 'licinio_event_calendar_preferences_clean', 'show_in_rest' => false ) );
} );

add_action( 'admin_menu', static function (): void {
	$title = __( 'Event Calendar dates', 'licinio-event-calendar' );
	add_options_page( $title, $title, 'manage_options', 'licinio-event-calendar-preferences', 'licinio_event_calendar_preferences_page' );
} );

function licinio_event_calendar_preferences_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'licinio_event_calendar_preferences' ); ?>
			<table class="form-table" role="presentation">
			<?php foreach ( licinio_event_calendar_preferences_fields() as $key => list( $label, $kind ) ) : ?>
				<tr>
					<th scope="row"><label for="licinio-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td>
					<?php if ( 'textarea' === $kind ) : ?>
						<textarea class="large-text" rows="5" id="licinio-<?php echo esc_attr( $key ); ?>" name="licinio_event_calendar_preferences[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( licinio_event_calendar_preferences( $key ) ); ?></textarea>
					<?php elseif ( 'checkbox' === $kind ) : ?>
						<input type="checkbox" id="licinio-<?php echo esc_attr( $key ); ?>" name="licinio_event_calendar_preferences[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( '1', licinio_event_calendar_preferences( $key ) ); ?> />
					<?php else : ?>
						<input type="text" class="regular-text" id="licinio-<?php echo esc_attr( $key ); ?>" name="licinio_event_calendar_preferences[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( licinio_event_calendar_preferences( $key ) ); ?>" />
						<?php if ( 'keys' === $kind ) : ?>
							<p class="description"><?php esc_html_e( 'Separate public field names with commas.', 'licinio-event-calendar' ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
