<?php
/**
 * Session fields in the admin.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

const NONCE_ACTION = 'training_sessions_save';
const NONCE_NAME   = 'training_sessions_nonce';

/**
 * Add the fields to the session screen.
 */
function add_session_meta_box(): void {
	add_meta_box(
		'training-session-details',
		__( 'Session details', 'training-sessions' ),
		__NAMESPACE__ . '\render_meta_box',
		POST_TYPE,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_' . POST_TYPE, __NAMESPACE__ . '\add_session_meta_box' );

/**
 * Display the fields.
 *
 * @param \WP_Post $post Current session.
 */
function render_meta_box( \WP_Post $post ): void {
	$session  = get_session( $post->ID );
	$end_date = $session['end_date'] === $session['start_date'] ? '' : $session['end_date'];
	$inputs   = array(
		'session_start_date' => array( __( 'Start date', 'training-sessions' ), 'date', $session['start_date'] ),
		'session_end_date'   => array( __( 'End date', 'training-sessions' ), 'date', $end_date ),
		'session_duration'   => array( __( 'Duration', 'training-sessions' ), 'text', $session['duration'] ),
		'session_capacity'   => array( __( 'Number of seats', 'training-sessions' ), 'number', $session['capacity'] ? (string) $session['capacity'] : '' ),
		'session_url'        => array( __( 'External registration link', 'training-sessions' ), 'url', $session['url'] ),
	);
	$help     = array(
		'session_start_date' => __( 'A session without a start date is not displayed.', 'training-sessions' ),
		'session_end_date'   => __( 'Leave empty for a one-day session. A date before the start date is ignored.', 'training-sessions' ),
		'session_capacity'   => __( 'Leave empty for unlimited seats.', 'training-sessions' ),
		'session_url'        => __( 'Leave empty to use the form of the block.', 'training-sessions' ),
	);

	wp_nonce_field( NONCE_ACTION, NONCE_NAME );
	?>
	<table class="form-table" role="presentation">
		<?php foreach ( $inputs as $name => list( $label, $type, $value ) ) : ?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td>
					<input
						type="<?php echo esc_attr( $type ); ?>"
						id="<?php echo esc_attr( $name ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
						value="<?php echo esc_attr( $value ); ?>"
						class="regular-text"
						<?php echo 'number' === $type ? 'min="1"' : ''; ?>
						<?php echo isset( $help[ $name ] ) ? 'aria-describedby="' . esc_attr( $name ) . '_help"' : ''; ?>
					>
					<?php if ( isset( $help[ $name ] ) ) : ?>
						<p class="description" id="<?php echo esc_attr( $name ); ?>_help"><?php echo esc_html( $help[ $name ] ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><label for="session_format"><?php esc_html_e( 'Format', 'training-sessions' ); ?></label></th>
			<td>
				<select id="session_format" name="session_format">
					<?php foreach ( get_formats() as $format => $label ) : ?>
						<option value="<?php echo esc_attr( $format ); ?>" <?php selected( $session['format'], $format ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Check the request, then save the fields.
 *
 * @param int $post_id Session ID.
 */
function save_session( int $post_id ): void {
	$nonce = isset( $_POST[ NONCE_NAME ] ) ? sanitize_key( $_POST[ NONCE_NAME ] ) : '';

	if ( ! wp_verify_nonce( $nonce, NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Ignore other sessions created by a plugin during the same request.
	if ( absint( $_POST['post_ID'] ?? 0 ) !== $post_id ) {
		return;
	}

	$start_date = sanitize_date( sanitize_text_field( wp_unslash( $_POST['session_start_date'] ?? '' ) ) );
	$end_date   = sanitize_date( sanitize_text_field( wp_unslash( $_POST['session_end_date'] ?? '' ) ) );
	$format     = sanitize_key( $_POST['session_format'] ?? '' );

	// A one-day session ends on its start date, so the query only has to compare one field.
	if ( '' === $start_date || $end_date < $start_date ) {
		$end_date = $start_date;
	}

	update_post_meta( $post_id, 'session_start_date', $start_date );
	update_post_meta( $post_id, 'session_end_date', $end_date );
	update_post_meta( $post_id, 'session_format', array_key_exists( $format, get_formats() ) ? $format : 'onsite' );
	update_post_meta( $post_id, 'session_capacity', absint( $_POST['session_capacity'] ?? 0 ) );
	update_post_meta( $post_id, 'session_duration', wp_slash( sanitize_text_field( wp_unslash( $_POST['session_duration'] ?? '' ) ) ) );
	update_post_meta( $post_id, 'session_url', sanitize_url( sanitize_text_field( wp_unslash( $_POST['session_url'] ?? '' ) ) ) );
}
add_action( 'save_post_' . POST_TYPE, __NAMESPACE__ . '\save_session' );

/**
 * Keep only real dates in Y-m-d format.
 *
 * @param string $value Submitted value.
 */
function sanitize_date( string $value ): string {
	$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );

	return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
}
