<?php
/**
 * Tests of the online registration.
 *
 * @package TrainingSessions
 */

use function AmineBK\TrainingSessions\count_registrations;
use function AmineBK\TrainingSessions\erase_registrations;
use function AmineBK\TrainingSessions\export_registrations;
use function AmineBK\TrainingSessions\get_registration;
use const AmineBK\TrainingSessions\POST_TYPE;
use const AmineBK\TrainingSessions\REGISTRATION_POST_TYPE;
use const AmineBK\TrainingSessions\REGISTRATIONS_PER_HOUR;

/**
 * Each test sends the form as a visitor would.
 */
class RegistrationTest extends WP_UnitTestCase {

	/**
	 * Start with an empty mailbox.
	 */
	public function set_up(): void {
		parent::set_up();
		reset_phpmailer_instance();
	}

	/**
	 * Create a session.
	 *
	 * @param array<string, mixed> $meta   Session fields.
	 * @param string               $status Post status.
	 */
	private function create_session( array $meta = array(), string $status = 'publish' ): int {
		$date = wp_date( 'Y-m-d', strtotime( '+5 days' ) );

		return self::factory()->post->create(
			array(
				'post_type'   => POST_TYPE,
				'post_title'  => 'Communication',
				'post_status' => $status,
				'meta_input'  => array_merge(
					array(
						'session_start_date' => $date,
						'session_end_date'   => $date,
						'session_format'     => 'onsite',
					),
					$meta
				),
			)
		);
	}

	/**
	 * Send the form.
	 *
	 * @param int                  $session_id Session ID.
	 * @param array<string, mixed> $values     Fields that differ from a valid form.
	 */
	private function register( int $session_id, array $values = array() ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/training-sessions/v1/registrations' );
		$request->set_body_params(
			array_merge(
				array(
					'session_id' => (string) $session_id,
					'first_name' => 'Salma',
					'last_name'  => "O'Neil",
					'email'      => 'salma@example.org',
					'phone'      => '0600000000',
					'message'    => "Line 1\nLine 2",
					'website'    => '',
					'consent'    => '1',
				),
				$values
			)
		);

		return rest_do_request( $request );
	}

	/**
	 * A valid form is saved, then two emails are sent.
	 */
	public function test_saves_the_registration_and_sends_the_emails(): void {
		$session_id = $this->create_session( array( 'session_capacity' => 5 ) );
		$response   = $this->register( $session_id );
		$posts      = get_posts( array( 'post_type' => REGISTRATION_POST_TYPE ) );

		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( '4 seats left', $response->get_data()['seats'] );
		$this->assertCount( 1, $posts );
		$this->assertSame(
			array(
				'name'       => "Salma O'Neil",
				'email'      => 'salma@example.org',
				'phone'      => '0600000000',
				'message'    => "Line 1\nLine 2",
				'session_id' => $session_id,
			),
			get_registration( $posts[0]->ID )
		);

		$mailer = tests_retrieve_phpmailer_instance();
		$this->assertSame( 'salma@example.org', $mailer->get_recipient( 'to', 0 )->address );
		$this->assertSame( get_option( 'admin_email' ), $mailer->get_recipient( 'to', 1 )->address );
	}

	/**
	 * Forms with a missing or wrong field are refused.
	 *
	 * @param array<string, mixed> $values Wrong fields.
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'data_invalid_fields' )]
	public function test_refuses_an_invalid_form( array $values ): void {
		$session_id = $this->create_session();

		$this->assertSame( 400, $this->register( $session_id, $values )->get_status() );
		$this->assertSame( 0, count_registrations( array( $session_id ) )[ $session_id ] );
	}

	/**
	 * Wrong fields.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function data_invalid_fields(): array {
		return array(
			'no first name' => array( array( 'first_name' => ' ' ) ),
			'no last name'  => array( array( 'last_name' => '<b></b>' ) ),
			'wrong email'   => array( array( 'email' => 'salma@' ) ),
			'two emails'    => array( array( 'email' => 'a@example.org,b@example.org' ) ),
			'no consent'    => array( array( 'consent' => '' ) ),
			'array instead' => array( array( 'email' => array( 'salma@example.org' ) ) ),
		);
	}

	/**
	 * Only future, published sessions without an external link are open.
	 */
	public function test_refuses_a_closed_session(): void {
		$protected_id = $this->create_session();
		wp_update_post(
			array(
				'ID'            => $protected_id,
				'post_password' => 'secret',
			)
		);

		$closed = array(
			$this->create_session( array(), 'draft' ),
			$protected_id,
			$this->create_session( array( 'session_start_date' => wp_date( 'Y-m-d', strtotime( '-1 day' ) ) ) ),
			$this->create_session( array( 'session_url' => 'https://example.org' ) ),
			self::factory()->post->create(),
			0,
		);

		foreach ( $closed as $session_id ) {
			$this->assertSame( 409, $this->register( $session_id )->get_status() );
		}
	}

	/**
	 * The last seat is taken once. The trash frees it, a restored registration takes it back.
	 */
	public function test_respects_the_number_of_seats(): void {
		$session_id = $this->create_session( array( 'session_capacity' => 1 ) );

		$this->assertSame( 201, $this->register( $session_id )->get_status() );
		$this->assertSame( 409, $this->register( $session_id, array( 'email' => 'other@example.org' ) )->get_status() );

		$post_id = get_posts( array( 'post_type' => REGISTRATION_POST_TYPE ) )[0]->ID;
		wp_trash_post( $post_id );
		$this->assertSame( 0, count_registrations( array( $session_id ) )[ $session_id ] );

		wp_untrash_post( $post_id );
		$this->assertSame( 409, $this->register( $session_id, array( 'email' => 'other@example.org' ) )->get_status() );
	}

	/**
	 * The same person registers once per session.
	 */
	public function test_refuses_a_duplicate(): void {
		$session_id = $this->create_session();

		$this->assertSame( 201, $this->register( $session_id )->get_status() );
		$this->assertSame( 409, $this->register( $session_id )->get_status() );
		$this->assertSame( 201, $this->register( $this->create_session() )->get_status() );
	}

	/**
	 * Robots and floods do not fill the site.
	 */
	public function test_blocks_robots_and_floods(): void {
		$session_id = $this->create_session();

		$this->assertSame( 201, $this->register( $session_id, array( 'website' => 'spam' ) )->get_status() );
		$this->assertSame( 0, count_registrations( array( $session_id ) )[ $session_id ] );

		for ( $i = 0; $i < REGISTRATIONS_PER_HOUR; $i++ ) {
			$this->register( $session_id, array( 'email' => "person$i@example.org" ) );
		}

		$this->assertSame( 429, $this->register( $session_id )->get_status() );
	}

	/**
	 * The block shows the right action for each session.
	 */
	public function test_shows_the_right_action(): void {
		$full_id = $this->create_session( array( 'session_capacity' => 1 ) );
		$this->register( $full_id );

		$html = do_blocks( '<!-- wp:amine-bk/session-list /-->' );
		$this->assertStringContainsString( 'Fully booked', $html );
		$this->assertStringNotContainsString( '<dialog', $html );

		$this->create_session( array( 'session_capacity' => 3 ) );
		$this->create_session( array( 'session_url' => 'https://example.org/register' ) );

		$html = do_blocks( '<!-- wp:amine-bk/session-list /-->' );
		$this->assertStringContainsString( '3 seats left', $html );
		$this->assertStringContainsString( 'href="https://example.org/register"', $html );
		$this->assertSame( 1, substr_count( $html, '<dialog' ) );

		$html = do_blocks( '<!-- wp:amine-bk/session-list {"showRegistration":false} /-->' );
		$this->assertStringNotContainsString( 'session-button', $html );
	}

	/**
	 * Only editors and administrators see the participants.
	 */
	public function test_protects_the_list_of_participants(): void {
		$capability = get_post_type_object( REGISTRATION_POST_TYPE )->cap->edit_posts;

		foreach ( array( 'administrator', 'editor' ) as $role ) {
			$this->assertTrue( self::factory()->user->create_and_get( array( 'role' => $role ) )->has_cap( $capability ) );
		}

		foreach ( array( 'author', 'contributor' ) as $role ) {
			$this->assertFalse( self::factory()->user->create_and_get( array( 'role' => $role ) )->has_cap( $capability ) );
		}
	}

	/**
	 * Emails are plain text, without HTML entities or the name typed by the visitor.
	 */
	public function test_sends_plain_text_emails(): void {
		$session_id = $this->create_session();
		wp_update_post(
			array(
				'ID'         => $session_id,
				'post_title' => 'R&D',
			)
		);
		$this->register( $session_id );

		$confirmation = tests_retrieve_phpmailer_instance()->get_sent( 0 );
		$this->assertStringContainsString( 'R&D', $confirmation->subject );
		$this->assertStringNotContainsString( 'Salma', $confirmation->body );
	}

	/**
	 * Personal data can be exported, then erased.
	 */
	public function test_exports_and_erases_personal_data(): void {
		$session_id = $this->create_session();
		$this->register( $session_id );

		$this->assertCount( 1, export_registrations( 'salma@example.org' )['data'] );
		$this->assertSame( 1, erase_registrations( 'salma@example.org' )['items_removed'] );
		$this->assertSame( 0, count_registrations( array( $session_id ) )[ $session_id ] );
	}
}
