<?php
/**
 * Tests of the block and of the session fields.
 *
 * @package TrainingSessions
 */

use function AmineBK\TrainingSessions\format_dates;
use function AmineBK\TrainingSessions\save_session;
use const AmineBK\TrainingSessions\NONCE_ACTION;
use const AmineBK\TrainingSessions\NONCE_NAME;
use const AmineBK\TrainingSessions\POST_TYPE;

/**
 * Each test checks one rule that must stay true after a change.
 */
class SessionListTest extends WP_UnitTestCase {

	/**
	 * Clear the simulated form after each test.
	 */
	public function tear_down(): void {
		$_POST = array();
		parent::tear_down();
	}

	/**
	 * Create a session.
	 *
	 * @param string                $title Title.
	 * @param string                $start Start date, such as '+2 days'.
	 * @param string                $end   End date, such as '+3 days'.
	 * @param array<string, string> $meta  Other fields.
	 */
	private function create_session( string $title, string $start, string $end, array $meta = array() ): int {
		$dates = array(
			'session_start_date' => wp_date( 'Y-m-d', strtotime( $start ) ),
			'session_end_date'   => wp_date( 'Y-m-d', strtotime( $end ) ),
			'session_format'     => 'onsite',
		);

		return self::factory()->post->create(
			array(
				'post_type'  => POST_TYPE,
				'post_title' => $title,
				'meta_input' => array_merge( $dates, $meta ),
			)
		);
	}

	/**
	 * Get the HTML of the block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private function render( array $attributes = array() ): string {
		return render_block(
			array(
				'blockName'    => 'amine-bk/session-list',
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Finished sessions disappear, current ones stay.
	 */
	public function test_hides_past_sessions_and_keeps_current_ones(): void {
		$this->create_session( 'Past', '-5 days', '-2 days' );
		$this->create_session( 'Current', '-2 days', '+2 days' );

		$html = $this->render();

		$this->assertStringNotContainsString( 'Past', $html );
		$this->assertStringContainsString( 'Current', $html );
	}

	/**
	 * The closest session comes first and the limit is respected.
	 */
	public function test_sorts_by_date_and_respects_count(): void {
		$this->create_session( 'Third', '+30 days', '+30 days' );
		$this->create_session( 'First', '+10 days', '+10 days' );
		$this->create_session( 'Second', '+20 days', '+20 days' );

		$html = $this->render( array( 'count' => 2 ) );

		$this->assertLessThan( strpos( $html, 'Second' ), strpos( $html, 'First' ) );
		$this->assertStringNotContainsString( 'Third', $html );
	}

	/**
	 * The format setting filters the sessions.
	 */
	public function test_filters_by_format(): void {
		$this->create_session( 'Classroom', '+1 day', '+1 day' );
		$this->create_session( 'Webinar', '+1 day', '+1 day', array( 'session_format' => 'remote' ) );

		$html = $this->render( array( 'format' => 'remote' ) );

		$this->assertStringContainsString( 'Webinar', $html );
		$this->assertStringNotContainsString( 'Classroom', $html );
	}

	/**
	 * The message is shown when there is no session.
	 */
	public function test_shows_the_empty_message(): void {
		$html = $this->render( array( 'emptyMessage' => 'Back in <b>March</b>' ) );

		$this->assertStringContainsString( 'Back in &lt;b&gt;March&lt;/b&gt;', $html );
	}

	/**
	 * Dangerous content is neutralised, even if it is already in the database.
	 */
	public function test_escapes_the_output(): void {
		$this->create_session(
			'<img src=x onerror=alert(1)>',
			'+1 day',
			'+1 day',
			array(
				'session_duration' => '<script>alert(1)</script>',
				'session_url'      => 'javascript:alert(1)',
			)
		);

		$html = $this->render();

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
	}

	/**
	 * An administrator saves valid fields, and wrong dates are corrected.
	 */
	public function test_saves_and_corrects_the_fields(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$session_id = $this->create_session( 'Session', '+1 day', '+1 day' );

		$_POST = array(
			NONCE_NAME           => wp_create_nonce( NONCE_ACTION ),
			'post_ID'            => (string) $session_id,
			'session_start_date' => '2027-03-10',
			'session_end_date'   => '2027-02-31',
			'session_format'     => 'unknown',
		);
		save_session( $session_id );

		$this->assertSame( '2027-03-10', get_post_meta( $session_id, 'session_start_date', true ) );
		$this->assertSame( '2027-03-10', get_post_meta( $session_id, 'session_end_date', true ) );
		$this->assertSame( 'onsite', get_post_meta( $session_id, 'session_format', true ) );
	}

	/**
	 * A session without a start date is never displayed.
	 */
	public function test_ignores_a_session_without_a_start_date(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$session_id = $this->create_session( 'Undated', '+1 day', '+1 day' );

		$_POST = array(
			NONCE_NAME         => wp_create_nonce( NONCE_ACTION ),
			'post_ID'          => (string) $session_id,
			'session_end_date' => wp_date( 'Y-m-d', strtotime( '+2 days' ) ),
		);
		save_session( $session_id );

		$this->assertStringNotContainsString( 'Undated', $this->render() );
	}

	/**
	 * Drafts stay hidden, and a session is shown until the end of its last day.
	 */
	public function test_shows_only_published_sessions_until_their_last_day(): void {
		$this->create_session( 'Ends today', '-1 day', 'now' );
		$draft_id = $this->create_session( 'Not ready', '+1 day', '+1 day' );
		wp_update_post(
			array(
				'ID'          => $draft_id,
				'post_status' => 'draft',
			)
		);

		$html = $this->render();

		$this->assertStringContainsString( 'Ends today', $html );
		$this->assertStringNotContainsString( 'Not ready', $html );
	}

	/**
	 * A one-day session shows one date, a longer one shows a range.
	 */
	public function test_formats_one_date_or_a_range(): void {
		update_option( 'date_format', 'Y-m-d' );

		$this->assertSame( '2027-03-10', format_dates( '2027-03-10', '2027-03-10' ) );
		$this->assertSame( '2027-03-10 to 2027-03-12', format_dates( '2027-03-10', '2027-03-12' ) );
	}

	/**
	 * Nothing is saved without a valid nonce or without the right to edit.
	 */
	public function test_refuses_unauthorised_changes(): void {
		$session_id = $this->create_session( 'Session', '+1 day', '+1 day' );
		$before     = get_post_meta( $session_id, 'session_start_date', true );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST = array(
			'post_ID'            => (string) $session_id,
			'session_start_date' => '2030-01-01',
		);
		save_session( $session_id );
		$this->assertSame( $before, get_post_meta( $session_id, 'session_start_date', true ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$_POST[ NONCE_NAME ] = wp_create_nonce( NONCE_ACTION );
		save_session( $session_id );
		$this->assertSame( $before, get_post_meta( $session_id, 'session_start_date', true ) );
	}
}
