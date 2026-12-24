<?php
/**
 * Session post type.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

const POST_TYPE = 'training_session';

/**
 * Register the post type. It has no public page: sessions are shown by the block.
 */
function register_session_post_type(): void {
	register_post_type(
		POST_TYPE,
		array(
			'labels'       => array(
				'name'               => __( 'Sessions', 'training-sessions' ),
				'singular_name'      => __( 'Session', 'training-sessions' ),
				'add_new'            => __( 'Add a session', 'training-sessions' ),
				'add_new_item'       => __( 'Add a session', 'training-sessions' ),
				'new_item'           => __( 'New session', 'training-sessions' ),
				'edit_item'          => __( 'Edit the session', 'training-sessions' ),
				'search_items'       => __( 'Search sessions', 'training-sessions' ),
				'not_found'          => __( 'No session found.', 'training-sessions' ),
				'not_found_in_trash' => __( 'No session found in Trash.', 'training-sessions' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-calendar-alt',
			'supports'     => array( 'title' ),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_session_post_type' );

/**
 * Add the dates and the registrations to the list of sessions.
 *
 * @param array<string, string> $columns Column labels.
 * @return array<string, string>
 */
function add_session_columns( array $columns ): array {
	$publication = array_intersect_key( $columns, array( 'date' => '' ) );
	unset( $columns['date'] );

	return $columns + array(
		'session_dates'         => __( 'Session dates', 'training-sessions' ),
		'session_registrations' => __( 'Registrations', 'training-sessions' ),
	) + $publication;
}
add_filter( 'manage_' . POST_TYPE . '_posts_columns', __NAMESPACE__ . '\add_session_columns' );

/**
 * Display the dates and the registrations in the list of sessions.
 *
 * @param string $column  Column name.
 * @param int    $post_id Session ID.
 */
function render_session_column( string $column, int $post_id ): void {
	$session = get_session( $post_id );

	if ( 'session_dates' === $column ) {
		echo esc_html( $session['start_date'] ? format_dates( $session['start_date'], $session['end_date'] ) : __( 'No date', 'training-sessions' ) );
	}

	if ( 'session_registrations' === $column ) {
		$count = count_registrations( array( $post_id ) )[ $post_id ];

		printf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'edit.php?post_type=' . REGISTRATION_POST_TYPE . '&session_id=' . $post_id ) ),
			esc_html( $session['capacity'] ? $count . ' / ' . $session['capacity'] : (string) $count )
		);
	}
}
add_action( 'manage_' . POST_TYPE . '_posts_custom_column', __NAMESPACE__ . '\render_session_column', 10, 2 );

/**
 * Formats offered for a session.
 *
 * @return array<string, string> Labels keyed by format.
 */
function get_formats(): array {
	return array(
		'onsite' => __( 'On site', 'training-sessions' ),
		'remote' => __( 'Remote', 'training-sessions' ),
	);
}
