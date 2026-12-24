<?php
/**
 * Read sessions from the database.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

/**
 * Get the data of one session.
 *
 * @param int $post_id Session ID.
 * @return array{id: int, title: string, start_date: string, end_date: string, format: string, duration: string, url: string, capacity: int}
 */
function get_session( int $post_id ): array {
	// Plain text, because the title is also used in emails. It is escaped on output.
	$title = wp_specialchars_decode( (string) get_post_field( 'post_title', $post_id ), ENT_QUOTES );

	return array(
		'id'         => $post_id,
		'title'      => '' !== $title ? $title : __( '(no title)', 'training-sessions' ),
		'start_date' => (string) get_post_meta( $post_id, 'session_start_date', true ),
		'end_date'   => (string) get_post_meta( $post_id, 'session_end_date', true ),
		'format'     => (string) get_post_meta( $post_id, 'session_format', true ),
		'duration'   => (string) get_post_meta( $post_id, 'session_duration', true ),
		'url'        => (string) get_post_meta( $post_id, 'session_url', true ),
		'capacity'   => absint( get_post_meta( $post_id, 'session_capacity', true ) ),
	);
}

/**
 * Get current and future sessions, the closest first.
 *
 * @param int    $count  Maximum number of sessions.
 * @param string $format 'onsite', 'remote' or 'all'.
 * @return array<int, array{id: int, title: string, start_date: string, end_date: string, format: string, duration: string, url: string, capacity: int}>
 */
function get_upcoming_sessions( int $count, string $format = 'all' ): array {
	$meta_query = array(
		'start' => array(
			'key'     => 'session_start_date',
			'compare' => 'EXISTS',
			'type'    => 'DATE',
		),
		'end'   => array(
			'key'     => 'session_end_date',
			'value'   => wp_date( 'Y-m-d' ),
			'compare' => '>=',
			'type'    => 'DATE',
		),
	);

	if ( array_key_exists( $format, get_formats() ) ) {
		$meta_query['format'] = array(
			'key'   => 'session_format',
			'value' => $format,
		);
	}

	$query = new \WP_Query(
		array(
			'post_type'              => POST_TYPE,
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => $count,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, limited query.
			'orderby'                => array(
				'start' => 'ASC',
				'ID'    => 'ASC',
			),
		)
	);

	return array_map( __NAMESPACE__ . '\get_session', wp_list_pluck( $query->posts, 'ID' ) );
}

/**
 * Format the dates of a session with the date format of the site.
 *
 * @param string $start_date Start date (Y-m-d).
 * @param string $end_date   End date (Y-m-d).
 */
function format_dates( string $start_date, string $end_date ): string {
	$start = mysql2date( get_option( 'date_format' ), $start_date );

	if ( $start_date === $end_date ) {
		return $start;
	}

	/* translators: 1: start date, 2: end date. */
	return sprintf( __( '%1$s to %2$s', 'training-sessions' ), $start, mysql2date( get_option( 'date_format' ), $end_date ) );
}

/**
 * Get the title and the dates of a session on one line.
 *
 * @param int $post_id Session ID.
 */
function get_session_label( int $post_id ): string {
	if ( POST_TYPE !== get_post_type( $post_id ) ) {
		return __( '(deleted session)', 'training-sessions' );
	}

	$session = get_session( $post_id );
	$dates   = $session['start_date'] ? ' (' . format_dates( $session['start_date'], $session['end_date'] ) . ')' : '';

	return $session['title'] . $dates;
}

/**
 * Tell how visitors can register for a session.
 *
 * @param array{id: int, title: string, start_date: string, end_date: string, format: string, duration: string, url: string, capacity: int} $session       Session.
 * @param int                                                                                                                               $registrations Number of registrations.
 * @return string 'open', 'external', 'full' or 'started'.
 */
function get_session_status( array $session, int $registrations ): string {
	if ( $session['start_date'] < wp_date( 'Y-m-d' ) ) {
		return 'started';
	}

	if ( $session['url'] ) {
		return 'external';
	}

	return $session['capacity'] && $registrations >= $session['capacity'] ? 'full' : 'open';
}

/**
 * Describe the seats left. Empty when the number of seats is not limited.
 *
 * @param array{id: int, title: string, start_date: string, end_date: string, format: string, duration: string, url: string, capacity: int} $session       Session.
 * @param int                                                                                                                               $registrations Number of registrations.
 */
function get_seats_label( array $session, int $registrations ): string {
	if ( ! $session['capacity'] ) {
		return '';
	}

	$left = max( 0, $session['capacity'] - $registrations );

	/* translators: %s: number of seats left. */
	return $left ? sprintf( _n( '%s seat left', '%s seats left', $left, 'training-sessions' ), number_format_i18n( $left ) ) : __( 'Fully booked', 'training-sessions' );
}
