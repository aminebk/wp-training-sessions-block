<?php
/**
 * HTML of the block, for the site and the editor preview.
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

/**
 * Block attributes, provided by WordPress.
 *
 * @var array{layout: string, format: string, count: int, headingLevel: int, showDuration: bool, showRegistration: bool, emptyMessage: string} $attributes
 */
$sessions = get_upcoming_sessions( min( 12, max( 1, $attributes['count'] ) ), $attributes['format'] );
$formats  = get_formats();
$layout   = 'cards' === $attributes['layout'] ? 'cards' : 'list';
$heading  = in_array( $attributes['headingLevel'], array( 2, 3, 4 ), true ) ? 'h' . $attributes['headingLevel'] : 'h3';
$message  = trim( $attributes['emptyMessage'] );
$wrapper  = get_block_wrapper_attributes( array( 'class' => 'is-layout-' . $layout ) );

if ( ! $sessions ) {
	printf(
		'<div %1$s><p class="session-list__empty">%2$s</p></div>',
		$wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
		esc_html( '' !== $message ? $message : __( 'No session is planned at the moment.', 'training-sessions' ) )
	);
	return;
}

$registrations = $attributes['showRegistration'] ? count_registrations( array_column( $sessions, 'id' ) ) : array();
$has_form      = false;
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress. ?>>
	<ul class="session-list" role="list">
		<?php
		foreach ( $sessions as $session ) :
			$dates    = format_dates( $session['start_date'], $session['end_date'] );
			$title_id = wp_unique_id( 'session-title-' );
			?>
			<li class="session-list__item">
				<div class="session-list__date" aria-hidden="true">
					<span class="session-list__day"><?php echo esc_html( mysql2date( 'j', $session['start_date'] ) ); ?></span>
					<span class="session-list__month"><?php echo esc_html( mysql2date( 'M', $session['start_date'] ) ); ?></span>
				</div>

				<div class="session-list__content">
					<<?php echo tag_escape( $heading ); ?> class="session-list__title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $session['title'] ); ?></<?php echo tag_escape( $heading ); ?>>
					<p class="session-list__dates"><?php echo esc_html( $dates ); ?></p>
					<p class="session-list__details">
						<?php if ( isset( $formats[ $session['format'] ] ) ) : ?>
							<span class="session-list__tag"><?php echo esc_html( $formats[ $session['format'] ] ); ?></span>
						<?php endif; ?>
						<?php if ( $attributes['showDuration'] && $session['duration'] ) : ?>
							<span class="session-list__tag"><?php echo esc_html( $session['duration'] ); ?></span>
						<?php endif; ?>
					</p>
				</div>

				<?php
				if ( $attributes['showRegistration'] ) :
					$count    = $registrations[ $session['id'] ];
					$state    = get_session_status( $session, $count );
					$has_form = $has_form || 'open' === $state;
					?>
					<div class="session-list__registration">
						<?php if ( $session['capacity'] && 'open' === $state ) : ?>
							<div class="session-list__seats">
								<span class="session-list__seats-label"><?php echo esc_html( get_seats_label( $session, $count ) ); ?></span>
								<progress max="<?php echo esc_attr( (string) $session['capacity'] ); ?>" value="<?php echo esc_attr( (string) $count ); ?>" aria-hidden="true"></progress>
							</div>
						<?php endif; ?>

						<?php if ( 'open' === $state ) : ?>
							<button
								type="button"
								class="session-button"
								aria-haspopup="dialog"
								aria-describedby="<?php echo esc_attr( $title_id ); ?>"
								data-session-id="<?php echo esc_attr( (string) $session['id'] ); ?>"
								data-session-title="<?php echo esc_attr( $session['title'] ); ?>"
								data-session-dates="<?php echo esc_attr( $dates ); ?>"
							><?php esc_html_e( 'Register', 'training-sessions' ); ?></button>
						<?php elseif ( 'external' === $state ) : ?>
							<a class="session-button" href="<?php echo esc_url( $session['url'] ); ?>" aria-describedby="<?php echo esc_attr( $title_id ); ?>"><?php esc_html_e( 'Register', 'training-sessions' ); ?></a>
						<?php else : ?>
							<span class="session-list__closed"><?php echo esc_html( 'full' === $state ? __( 'Fully booked', 'training-sessions' ) : __( 'In progress', 'training-sessions' ) ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php
	if ( $has_form ) {
		render_registration_form();
	}
	?>
</div>
