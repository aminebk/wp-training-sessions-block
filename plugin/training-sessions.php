<?php
/**
 * Plugin Name:       Training Sessions
 * Description:       Manages training sessions and displays the upcoming ones, with online registration, in a Gutenberg block.
 * Version:           1.1.1
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Amine Boukdeir
 * Author URI:        https://aminebk.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       training-sessions
 * Domain Path:       /languages
 *
 * @package TrainingSessions
 */

namespace AmineBK\TrainingSessions;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/post-type.php';
require_once __DIR__ . '/inc/meta-box.php';
require_once __DIR__ . '/inc/sessions.php';
require_once __DIR__ . '/inc/registrations.php';
require_once __DIR__ . '/inc/registration-form.php';

/**
 * Load the bundled translations.
 */
function load_translations(): void {
	load_plugin_textdomain( 'training-sessions', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', __NAMESPACE__ . '\load_translations', 5 );

/**
 * Register the block and the translations of its editor script.
 */
function register_block(): void {
	$block = register_block_type( __DIR__ . '/build/session-list' );

	if ( ! $block ) {
		return;
	}

	foreach ( $block->editor_script_handles as $handle ) {
		wp_set_script_translations( $handle, 'training-sessions', __DIR__ . '/languages' );
	}
}
add_action( 'init', __NAMESPACE__ . '\register_block' );
