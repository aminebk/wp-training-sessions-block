<?php
/**
 * Load WordPress and the plugin before the tests.
 *
 * @package TrainingSessions
 */

$training_sessions_root = dirname( __DIR__ );

require_once $training_sessions_root . '/vendor/autoload.php';

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Read by wp-phpunit.

$training_sessions_wp_phpunit = $training_sessions_root . '/vendor/wp-phpunit/wp-phpunit';

require_once $training_sessions_wp_phpunit . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require dirname( __DIR__ ) . '/plugin/training-sessions.php';
	}
);

require $training_sessions_wp_phpunit . '/includes/bootstrap.php';
