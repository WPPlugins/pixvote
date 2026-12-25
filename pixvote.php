<?php
/**
 * Plugin Name:       Pixvote – Image Polls & Visual Voting
 * Description:       Beautiful image polls. Let visitors vote by picking a picture: logo contests, photo contests, design choices and more.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Engin Demir
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pixvote
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PICKPOLL_VERSION', '1.0.0' );
define( 'PICKPOLL_DB_VERSION', '4' );
define( 'PICKPOLL_FILE', __FILE__ );
define( 'PICKPOLL_DIR', plugin_dir_path( __FILE__ ) );
define( 'PICKPOLL_URL', plugin_dir_url( __FILE__ ) );

require_once PICKPOLL_DIR . 'includes/ip.php';
require_once PICKPOLL_DIR . 'includes/data.php';
require_once PICKPOLL_DIR . 'includes/front.php';

if ( is_admin() ) {
	require_once PICKPOLL_DIR . 'includes/admin.php';
}

register_activation_hook( __FILE__, 'pickpoll_install' );

add_action( 'init', function () {
	pickpoll_register_post_type();
}, 5 );

// The activation hook does not run on updates; keep the table current anyway.
add_action( 'plugins_loaded', function () {
	if ( get_option( 'pickpoll_db_version' ) !== PICKPOLL_DB_VERSION ) {
		pickpoll_install();
	}
} );
