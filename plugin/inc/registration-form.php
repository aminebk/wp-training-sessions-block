<?php
/**
 * Online registration: form, REST route and emails.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

const REST_NAMESPACE         = 'training-sessions/v1';
const REGISTRATIONS_PER_HOUR = 10;
const MESSAGE_MAX_LENGTH     = 2000;

/**
 * Display the registration form, opened by the buttons of the list.
 */
function render_registration_form(): void {
	$id     = wp_unique_id( 'session-form-' );
	$fields = array(
		'first_name' => array( __( 'First name', 'training-sessions' ), 'text', 'given-name', true ),
		'last_name'  => array( __( 'Last name', 'training-sessions' ), 'text', 'family-name', true ),
		'email'      => array( __( 'Email', 'training-sessions' ), 'email', 'email', true ),
		'phone'      => array( __( 'Phone (optional)', 'training-sessions' ), 'tel', 'tel', false ),
	);
	?>
	<dialog class="session-form" aria-labelledby="<?php echo esc_attr( $id ); ?>-title" closedby="any">
		<div class="session-form__header">
			<div>
				<p class="session-form__label"><?php esc_html_e( 'Registration', 'training-sessions' ); ?></p>
				<h2 class="session-form__title" id="<?php echo esc_attr( $id ); ?>-title"></h2>
				<p class="session-form__dates"></p>
			</div>
			<button type="button" class="session-form__close" aria-label="<?php esc_attr_e( 'Close', 'training-sessions' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			</button>
		</div>

		<form
			class="session-form__fields"
			method="post"
			action="<?php echo esc_url( rest_url( REST_NAMESPACE . '/registrations' ) ); ?>"
			data-error="<?php esc_attr_e( 'The registration could not be sent. Please try again.', 'training-sessions' ); ?>"
		>
			<input type="hidden" name="session_id">

			<?php foreach ( $fields as $name => list( $label, $type, $autocomplete, $required ) ) : ?>
				<p class="session-form__field">
					<label for="<?php echo esc_attr( "$id-$name" ); ?>"><?php echo esc_html( $label ); ?></label>
					<input
						type="<?php echo esc_attr( $type ); ?>"
						id="<?php echo esc_attr( "$id-$name" ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
						autocomplete="<?php echo esc_attr( $autocomplete ); ?>"
						maxlength="100"
						<?php echo $required ? 'required' : ''; ?>
					>
				</p>
			<?php endforeach; ?>

			<p class="session-form__field is-wide">
				<label for="<?php echo esc_attr( $id ); ?>-message"><?php esc_html_e( 'Message (optional)', 'training-sessions' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-message" name="message" rows="3" maxlength="<?php echo esc_attr( (string) MESSAGE_MAX_LENGTH ); ?>"></textarea>
			</p>

			<?php // Hidden field that only robots fill in. ?>
			<p class="session-form__trap" aria-hidden="true">
				<label for="<?php echo esc_attr( $id ); ?>-website"><?php esc_html_e( 'Website', 'training-sessions' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $id ); ?>-website" name="website" tabindex="-1" autocomplete="off">
			</p>

			<p class="session-form__consent is-wide">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>-consent" name="consent" value="1" required>
				<label for="<?php echo esc_attr( $id ); ?>-consent">
					<?php esc_html_e( 'I agree that my details are used to manage my registration.', 'training-sessions' ); ?>
					<?php echo wp_kses_post( get_the_privacy_policy_link() ); ?>
				</label>
			</p>

			<p class="session-form__error is-wide" role="alert"></p>

			<button type="submit" class="session-button is-wide"><?php esc_html_e( 'Confirm my registration', 'training-sessions' ); ?></button>
		</form>

		<div class="session-form__success" role="status" tabindex="-1" hidden>
			<svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true"><path d="M5 13l4 4L19 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
			<p></p>
		</div>
	</dialog>
	<?php
}

/**
 * Register the route used by the form. It is public, like any registration form.
 */
function register_registration_route(): void {
	register_rest_route(
		REST_NAMESPACE,
		'/registrations',
		array(
			'methods'             => \WP_REST_Server::CREATABLE,
			'callback'            => __NAMESPACE__ . '\handle_registration',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_registration_route' );

/**
 * Check a registration, save it, then send the emails.
 *
 * @param \WP_REST_Request $request Submitted form.
 * @phpstan-param \WP_REST_Request<array<string, mixed>> $request
 * @return \WP_REST_Response|\WP_Error
 */
function handle_registration( \WP_REST_Request $request ) {
	global $wpdb;

	$values = array();
	$lock   = $wpdb->prefix . 'training_sessions';

	foreach ( array( 'session_id', 'first_name', 'last_name', 'email', 'phone', 'message', 'website', 'consent' ) as $field ) {
		$value            = $request->get_param( $field );
		$value            = is_scalar( $value ) ? (string) $value : '';
		$value            = 'message' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		$values[ $field ] = mb_substr( $value, 0, 'message' === $field ? MESSAGE_MAX_LENGTH : 100 );
	}

	$session_id = absint( $values['session_id'] );
	$success    = __( 'Thank you, your registration is confirmed. You will receive an email shortly.', 'training-sessions' );

	// Robots get the same answer as people, but nothing is saved.
	if ( '' !== $values['website'] ) {
		return new \WP_REST_Response( array( 'message' => $success ), 201 );
	}

	if ( '' === $values['first_name'] || '' === $values['last_name'] || ! is_email( $values['email'] ) || '1' !== $values['consent'] ) {
		return registration_error( __( 'Please fill in your name, a valid email address and the consent box.', 'training-sessions' ), 400 );
	}

	// One registration at a time, so that the last seat is never taken twice.
	$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 5 )', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$post_id = save_registration( $session_id, $values );
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	send_registration_emails( $post_id );

	return new \WP_REST_Response(
		array(
			'message' => $success,
			'seats'   => get_seats_label( get_session( $session_id ), count_registrations( array( $session_id ) )[ $session_id ] ),
		),
		201
	);
}

/**
 * Save a registration if the session is still open.
 *
 * @param int                   $session_id Session ID.
 * @param array<string, string> $values     Checked form values.
 * @return int|\WP_Error Registration ID.
 */
function save_registration( int $session_id, array $values ) {
	if ( is_rate_limited() ) {
		return registration_error( __( 'Too many registrations were sent. Please try again in an hour.', 'training-sessions' ), 429 );
	}

	$is_visible = POST_TYPE === get_post_type( $session_id ) && 'publish' === get_post_status( $session_id ) && ! post_password_required( $session_id );

	if ( ! $is_visible || 'open' !== get_session_status( get_session( $session_id ), count_registrations( array( $session_id ) )[ $session_id ] ) ) {
		return registration_error( __( 'Registration is closed for this session.', 'training-sessions' ), 409 );
	}

	if ( find_registrations( $values['email'], $session_id ) ) {
		return registration_error( __( 'This email address is already registered for this session.', 'training-sessions' ), 409 );
	}

	$post_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => REGISTRATION_POST_TYPE,
				'post_status' => 'publish',
				'post_parent' => $session_id,
				'post_title'  => $values['first_name'] . ' ' . $values['last_name'],
				'meta_input'  => array(
					'registration_email'   => $values['email'],
					'registration_phone'   => $values['phone'],
					'registration_message' => $values['message'],
				),
			)
		)
	);

	return $post_id ? $post_id : registration_error( __( 'The registration could not be sent. Please try again.', 'training-sessions' ), 500 );
}

/**
 * Build an error for the form.
 *
 * @param string $message Message displayed to the visitor.
 * @param int    $status  HTTP status.
 */
function registration_error( string $message, int $status ): \WP_Error {
	return new \WP_Error( 'registration_refused', $message, array( 'status' => $status ) );
}

/**
 * Limit the number of registrations sent from one address, because each one sends emails.
 */
function is_rate_limited(): bool {
	$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key     = 'training_sessions_' . wp_hash( $address );
	$count   = (int) get_transient( $key );

	if ( $count >= REGISTRATIONS_PER_HOUR ) {
		return true;
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	return false;
}

/**
 * Send the confirmation to the participant and the notification to the site.
 *
 * @param int $post_id Registration ID.
 */
function send_registration_emails( int $post_id ): void {
	$registration = get_registration( $post_id );
	$session      = get_session_label( $registration['session_id'] );
	$site         = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$details      = '';

	foreach ( get_registration_details( $post_id ) as $label => $value ) {
		/* translators: 1: field label, 2: field value. */
		$details .= '' === $value ? '' : sprintf( __( '%1$s: %2$s', 'training-sessions' ), $label, $value ) . "\n";
	}

	wp_mail(
		$registration['email'],
		/* translators: %s: session title and dates. */
		sprintf( __( 'Registration confirmed: %s', 'training-sessions' ), $session ),
		// Without the name: anyone could use that field to send a text to a stranger.
		/* translators: 1: session title and dates, 2: site name. */
		sprintf( __( "Hello,\n\nYour registration for this session is confirmed:\n%1\$s\n\nSee you soon,\n%2\$s", 'training-sessions' ), $session, $site )
	);

	wp_mail(
		(string) get_option( 'admin_email' ),
		/* translators: %s: session title and dates. */
		sprintf( __( 'New registration: %s', 'training-sessions' ), $session ),
		$details . "\n" . admin_url( 'post.php?action=edit&post=' . $post_id ),
		array( 'Reply-To: ' . $registration['email'] )
	);
}
