<?php
/**
 * Admin: loads the screens. Each file in includes/admin/ holds one of them.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( 'helpers', 'fields', 'screens', 'pro', 'overview', 'editor', 'results', 'settings', 'export', 'list' ) as $pickpoll_file ) {
	require_once PICKPOLL_DIR . 'includes/admin/' . $pickpoll_file . '.php';
}
unset( $pickpoll_file );
