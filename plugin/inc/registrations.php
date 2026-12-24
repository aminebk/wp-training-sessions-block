<?php
/**
 * Registrations: storage, admin screens and personal data tools.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

const REGISTRATION_POST_TYPE = 'session_registration';

/**
 * Register the post type. The parent of a registration is its session.
 */
function register_registration_post_type(): void {
	register_post_type(
		REGISTRATION_POST_TYPE,
		array(
			'labels'       => array(
				'name'               => __( 'Registrations', 'training-sessions' ),
				'singular_name'      => __( 'Registration', 'training-sessions' ),
				'edit_item'          => __( 'Registration', 'training-sessions' ),
				'search_items'       => __( 'Search registrations', 'training-sessions' ),
				'not_found'          => __( 'No registration found.', 'training-sessions' ),
				'not_found_in_trash' => __( 'No registration found in Trash.', 'training-sessions' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'edit.php?post_type=' . POST_TYPE,
			'supports'     => array( 'title' ),
			// Personal data: contributors and authors have no access.
			'capabilities' => array(
				'create_posts' => 'do_not_allow',
				'edit_posts'   => 'edit_others_posts',
			),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_registration_post_type' );

/**
 * Restore a registration as it was, so that it takes its seat again.
 *
 * @param string $status          New status.
 * @param int    $post_id         Post ID.
 * @param string $previous_status Status before the trash.
 */
function restore_registration_status( string $status, int $post_id, string $previous_status ): string {
	return REGISTRATION_POST_TYPE === get_post_type( $post_id ) ? $previous_status : $status;
}
add_filter( 'wp_untrash_post_status', __NAMESPACE__ . '\restore_registration_status', 10, 3 );

/**
 * Get the data of one registration.
 *
 * @param int $post_id Registration ID.
 * @return array{name: string, email: string, phone: string, message: string, session_id: int}
 */
function get_registration( int $post_id ): array {
	return array(
		'name'       => wp_specialchars_decode( (string) get_post_field( 'post_title', $post_id ), ENT_QUOTES ),
		'email'      => (string) get_post_meta( $post_id, 'registration_email', true ),
		'phone'      => (string) get_post_meta( $post_id, 'registration_phone', true ),
		'message'    => (string) get_post_meta( $post_id, 'registration_message', true ),
		'session_id' => (int) wp_get_post_parent_id( $post_id ),
	);
}

/**
 * Find the registrations of an email address.
 *
 * @param string $email      Email address.
 * @param int    $session_id Limit the search to one session.
 * @return int[] Registration IDs.
 */
function find_registrations( string $email, int $session_id = 0 ): array {
	$args = array(
		'post_type'   => REGISTRATION_POST_TYPE,
		'post_status' => $session_id ? 'publish' : array( 'publish', 'draft', 'pending', 'private', 'trash' ),
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => 'registration_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs on demand only.
		'meta_value'  => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Runs on demand only.
	);

	if ( $session_id ) {
		$args['post_parent'] = $session_id;
	}

	return get_posts( $args );
}

/**
 * Count the registrations of several sessions with one query.
 *
 * @param int[] $session_ids Session IDs.
 * @return array<int, int> Number of registrations keyed by session ID.
 */
function count_registrations( array $session_ids ): array {
	global $wpdb;

	$counts = array_fill_keys( $session_ids, 0 );

	if ( ! $counts ) {
		return $counts;
	}

	$placeholders = implode( ',', array_fill( 0, count( $counts ), '%d' ) );

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- Only placeholders are interpolated, and the count must be current.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_parent, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_parent IN ( $placeholders ) GROUP BY post_parent",
			REGISTRATION_POST_TYPE,
			...array_keys( $counts )
		)
	);
	// phpcs:enable

	foreach ( $rows as $row ) {
		$counts[ (int) $row->post_parent ] = (int) $row->total;
	}

	return $counts;
}

/**
 * Columns of the list of registrations.
 *
 * @param array<string, string> $columns Column labels.
 * @return array<string, string>
 */
function set_registration_columns( array $columns ): array {
	return array(
		'cb'      => $columns['cb'] ?? '',
		'title'   => __( 'Participant', 'training-sessions' ),
		'session' => __( 'Session', 'training-sessions' ),
		'email'   => __( 'Email', 'training-sessions' ),
		'phone'   => __( 'Phone', 'training-sessions' ),
		'date'    => __( 'Date', 'training-sessions' ),
	);
}
add_filter( 'manage_' . REGISTRATION_POST_TYPE . '_posts_columns', __NAMESPACE__ . '\set_registration_columns' );

/**
 * Display the columns of the list of registrations.
 *
 * @param string $column  Column name.
 * @param int    $post_id Registration ID.
 */
function render_registration_column( string $column, int $post_id ): void {
	$registration = get_registration( $post_id );

	if ( 'session' === $column ) {
		echo esc_html( get_session_label( $registration['session_id'] ) );
	} elseif ( 'email' === $column ) {
		printf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $registration['email'] ) );
	} elseif ( 'phone' === $column ) {
		echo esc_html( $registration['phone'] );
	}
}
add_action( 'manage_' . REGISTRATION_POST_TYPE . '_posts_custom_column', __NAMESPACE__ . '\render_registration_column', 10, 2 );

/**
 * Show the registrations of one session when the list is opened from it.
 *
 * @param \WP_Query $query Current query.
 */
function filter_registrations_by_session( \WP_Query $query ): void {
	$session_id = absint( $_GET['session_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.

	if ( is_admin() && $session_id && $query->is_main_query() && REGISTRATION_POST_TYPE === $query->get( 'post_type' ) ) {
		$query->set( 'post_parent', $session_id );
	}
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\filter_registrations_by_session' );

/**
 * Add the details to the registration screen.
 */
function add_registration_meta_box(): void {
	add_meta_box(
		'session-registration-details',
		__( 'Registration details', 'training-sessions' ),
		__NAMESPACE__ . '\render_registration_meta_box',
		REGISTRATION_POST_TYPE,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_' . REGISTRATION_POST_TYPE, __NAMESPACE__ . '\add_registration_meta_box' );

/**
 * Display the details sent by the participant.
 *
 * @param \WP_Post $post Current registration.
 */
function render_registration_meta_box( \WP_Post $post ): void {
	echo '<table class="form-table" role="presentation">';

	foreach ( get_registration_details( $post->ID ) as $label => $value ) {
		printf( '<tr><th scope="row">%1$s</th><td>%2$s</td></tr>', esc_html( $label ), nl2br( esc_html( '' !== $value ? $value : '–' ) ) );
	}

	echo '</table>';
}

/**
 * Get the details of a registration, ready to display.
 *
 * @param int $post_id Registration ID.
 * @return array<string, string> Values keyed by label.
 */
function get_registration_details( int $post_id ): array {
	$registration = get_registration( $post_id );

	return array(
		__( 'Session', 'training-sessions' ) => get_session_label( $registration['session_id'] ),
		__( 'Name', 'training-sessions' )    => $registration['name'],
		__( 'Email', 'training-sessions' )   => $registration['email'],
		__( 'Phone', 'training-sessions' )   => $registration['phone'],
		__( 'Message', 'training-sessions' ) => $registration['message'],
	);
}

/**
 * Connect the registrations to the personal data tools of WordPress.
 *
 * @param array<string, mixed> $tools Registered exporters or erasers.
 * @return array<string, mixed>
 */
function register_privacy_tools( array $tools ): array {
	$type = doing_filter( 'wp_privacy_personal_data_exporters' ) ? 'exporter' : 'eraser';

	$tools['training-sessions'] = array(
		$type . '_friendly_name' => __( 'Session registrations', 'training-sessions' ),
		'callback'               => __NAMESPACE__ . ( 'exporter' === $type ? '\export_registrations' : '\erase_registrations' ),
	);

	return $tools;
}
add_filter( 'wp_privacy_personal_data_exporters', __NAMESPACE__ . '\register_privacy_tools' );
add_filter( 'wp_privacy_personal_data_erasers', __NAMESPACE__ . '\register_privacy_tools' );

/**
 * Export the registrations of a person.
 *
 * @param string $email Email address.
 * @return array{data: array<int, array<string, mixed>>, done: bool}
 */
function export_registrations( string $email ): array {
	$data = array();

	foreach ( find_registrations( $email ) as $post_id ) {
		$fields = array();

		foreach ( get_registration_details( $post_id ) as $name => $value ) {
			$fields[] = compact( 'name', 'value' );
		}

		$data[] = array(
			'group_id'    => 'training-sessions',
			'group_label' => __( 'Session registrations', 'training-sessions' ),
			'item_id'     => 'registration-' . $post_id,
			'data'        => $fields,
		);
	}

	return array(
		'data' => $data,
		'done' => true,
	);
}

/**
 * Delete the registrations of a person.
 *
 * @param string $email Email address.
 * @return array{items_removed: int, items_retained: bool, messages: string[], done: bool}
 */
function erase_registrations( string $email ): array {
	$deleted = array_filter( array_map( static fn( int $post_id ) => wp_delete_post( $post_id, true ), find_registrations( $email ) ) );

	return array(
		'items_removed'  => count( $deleted ),
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);
}
