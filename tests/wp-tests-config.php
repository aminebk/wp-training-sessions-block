<?php
/**
 * WordPress configuration used by the tests. The database is emptied at each run.
 *
 * @package TrainingSessions
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride -- Required by the WordPress test suite.

define( 'ABSPATH', dirname( __DIR__ ) . '/vendor/johnpbloch/wordpress-core/' );

define( 'DB_NAME', getenv( 'DB_NAME' ) ? getenv( 'DB_NAME' ) : 'wordpress_test' );
define( 'DB_USER', getenv( 'DB_USER' ) ? getenv( 'DB_USER' ) : 'root' );
define( 'DB_PASSWORD', getenv( 'DB_PASSWORD' ) ? getenv( 'DB_PASSWORD' ) : '' );
define( 'DB_HOST', getenv( 'DB_HOST' ) ? getenv( 'DB_HOST' ) : '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_';

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Tests' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WP_DEBUG', true );
