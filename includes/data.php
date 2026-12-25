<?php
/**
 * Poll storage: post type, votes table, settings and results.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The designs a poll can use: key => name. Add-ons extend the list through the
 * pickpoll_styles filter and bring their own style sheet (see pickpoll_extra_stylesheets).
 */
function pickpoll_styles() {
	$styles = array(
		'classic' => __( 'Classic', 'pixvote' ),
		'dark'    => __( 'Dark', 'pixvote' ),
	);
	$extra  = apply_filters( 'pickpoll_styles', array() );
	foreach ( (array) $extra as $key => $label ) {
		$key = sanitize_key( $key );
		if ( '' !== $key && ! isset( $styles[ $key ] ) ) {
			$styles[ $key ] = (string) $label;
		}
	}
	return $styles;
}

/** Extra style sheets (handle => address) that add-ons load right after the plugin's own. */
function pickpoll_extra_stylesheets() {
	$sheets = apply_filters( 'pickpoll_stylesheets', array() );
	return is_array( $sheets ) ? array_filter( array_map( 'esc_url_raw', $sheets ) ) : array();
}

/**
 * Version string for a bundled asset. While debugging, the file's modification
 * time is appended so edited styles and scripts are never served from cache.
 */
function pickpoll_asset_version( $file ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( PICKPOLL_DIR . $file ) ) {
		return PICKPOLL_VERSION . '.' . filemtime( PICKPOLL_DIR . $file );
	}
	return PICKPOLL_VERSION;
}

function pickpoll_table() {
	global $wpdb;
	return $wpdb->prefix . 'pickpoll_votes';
}

function pickpoll_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = pickpoll_table();
	$charset = $wpdb->get_charset_collate();

	// Older tables allowed one row per voter; multiple choice needs one row per picked option.
	// dbDelta cannot change an existing index, so drop it and let dbDelta add the new one.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$columns = $wpdb->get_col( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $table, 'poll_token' ), 4 );
		if ( $columns && ! in_array( 'choice_id', $columns, true ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX poll_token', $table ) );
		}
	}

	dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  poll_id bigint(20) unsigned NOT NULL,
  poll_round int(10) unsigned NOT NULL DEFAULT 1,
  choice_id varchar(64) NOT NULL,
  token_hash char(64) NOT NULL,
  ip_hash char(64) NOT NULL DEFAULT '',
  user_agent varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY poll_token (poll_id,poll_round,token_hash,choice_id),
  KEY poll_id (poll_id),
  KEY poll_choice (poll_id,poll_round,choice_id),
  KEY poll_ip (poll_id,poll_round,ip_hash),
  KEY poll_time (poll_id,poll_round,created_at)
) {$charset};" );

	update_option( 'pickpoll_db_version', PICKPOLL_DB_VERSION );
}

function pickpoll_register_post_type() {
	register_post_type( 'pickpoll', array(
		'labels'              => array(
			'name'               => __( 'Polls', 'pixvote' ),
			'singular_name'      => __( 'Poll', 'pixvote' ),
			'menu_name'          => __( 'Pixvote', 'pixvote' ),
			'all_items'          => __( 'All Polls', 'pixvote' ),
			'add_new'            => __( 'Add New', 'pixvote' ),
			'add_new_item'       => __( 'Add New Poll', 'pixvote' ),
			'edit_item'          => __( 'Edit Poll', 'pixvote' ),
			'new_item'           => __( 'New Poll', 'pixvote' ),
			'search_items'       => __( 'Search Polls', 'pixvote' ),
			'not_found'          => __( 'No polls yet. Create your first one!', 'pixvote' ),
			'not_found_in_trash' => __( 'No polls found in Trash.', 'pixvote' ),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-chart-bar',
		'menu_position'       => 26,
		'supports'            => array( 'title' ),
		'rewrite'             => false,
		'query_var'           => false,
	) );
}

function pickpoll_defaults() {
	$defaults = array(
		'status'       => 'open',
		'end_date'     => '',
		'results_mode' => 'after_vote',
		'ip_limit'     => 0,
		'max_choices'  => 1,
		'share'        => 1,
		'results_order' => 'keep',
		'style'        => 'classic',
		'countdown'    => 1,
		'confetti'     => 1,
		'show_title'   => 1,
		'accent'       => '#1673c9',
		'columns'      => 2,
		'image_fit'    => 'cover',
		'image_shape'  => 'landscape',
		'thanks_style' => 'bold',
		'eyebrow'      => '',
		'intro'        => '',
		'video_url'    => '',
		'heading'      => '',
		'hint'         => '',
		'thanks'       => '',
		'button'       => '',
		'choices'      => array(),
	);
	/**
	 * Lets add-ons give a poll more settings. Only add keys; the ones above must stay.
	 *
	 * @param array $defaults key => default value.
	 */
	$extra = apply_filters( 'pickpoll_defaults', array() );
	return is_array( $extra ) ? $defaults + $extra : $defaults;
}

/** The settings a site can preset for new polls (Polls → Settings). */
function pickpoll_site_default_keys() {
	return array( 'style', 'accent', 'columns', 'image_shape', 'image_fit', 'thanks_style', 'results_mode', 'results_order', 'share', 'show_title', 'countdown', 'confetti' );
}

/**
 * Starting values for a new poll: the built-in defaults, overridden by the site's own choices.
 * Polls that were already saved keep their own settings.
 */
function pickpoll_site_defaults() {
	$saved = get_option( 'pickpoll_site_defaults' );
	$saved = is_array( $saved ) ? array_intersect_key( $saved, array_flip( pickpoll_site_default_keys() ) ) : array();
	return array_merge( pickpoll_defaults(), $saved );
}

/**
 * Returns a poll as an array, or null when the ID is not a poll.
 */
function pickpoll_get_poll( $poll_id ) {
	$post = get_post( (int) $poll_id );
	if ( ! $post || 'pickpoll' !== $post->post_type ) {
		return null;
	}
	$saved = get_post_meta( $post->ID, '_pickpoll', true );
	$poll  = array_merge( pickpoll_defaults(), is_array( $saved ) ? $saved : array() );

	$poll['id']          = (int) $post->ID;
	$poll['title']       = get_the_title( $post );
	$poll['post_status'] = $post->post_status;
	$poll['round']       = max( 1, (int) get_post_meta( $post->ID, '_pickpoll_round', true ) );

	return $poll;
}

/**
 * Resolves the display (card) and full (zoom) image URLs of a choice.
 */
function pickpoll_choice_images( $choice ) {
	$id = isset( $choice['image_id'] ) ? (int) $choice['image_id'] : 0;
	if ( $id ) {
		$card = wp_get_attachment_image_url( $id, 'large' );
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( $card ) {
			return array( $card, $full ? $full : $card );
		}
	}
	$url = isset( $choice['image'] ) ? (string) $choice['image'] : '';
	return array( $url, $url );
}

/**
 * Reads the pictures of these polls in one go. Without it every option costs two queries of its own.
 *
 * @param array $polls Polls (pickpoll_get_poll() answers).
 */
function pickpoll_prime_images( $polls ) {
	$ids = array();
	foreach ( (array) $polls as $poll ) {
		foreach ( (array) $poll['choices'] as $choice ) {
			$ids[] = isset( $choice['image_id'] ) ? (int) $choice['image_id'] : 0;
		}
	}
	$ids = array_values( array_unique( array_filter( $ids ) ) );
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
}

/** End of voting as a Unix timestamp, or null. Interpreted in the site timezone. */
function pickpoll_end_timestamp( $poll ) {
	if ( empty( $poll['end_date'] ) ) {
		return null;
	}
	$dt = date_create_immutable( $poll['end_date'], wp_timezone() );
	return $dt ? $dt->getTimestamp() : null;
}

/**
 * Whether voting is open. Returns array( bool $open, string|null $reason ),
 * where reason is 'closed' (closed by hand) or 'ended' (end date passed).
 */
function pickpoll_open_state( $poll ) {
	if ( 'publish' !== $poll['post_status'] || 'open' !== $poll['status'] ) {
		return array( false, 'closed' );
	}
	$end = pickpoll_end_timestamp( $poll );
	if ( $end && $end <= time() ) {
		return array( false, 'ended' );
	}
	return array( true, null );
}

function pickpoll_cookie_name( $poll ) {
	return 'pickpoll_' . $poll['id'] . '_' . $poll['round'];
}

function pickpoll_hash( $value, $scheme ) {
	return hash_hmac( 'sha256', (string) $value, wp_salt( $scheme ) );
}

/** The visitor's IP address is never stored; only this one-way hash is. */
function pickpoll_ip_hash() {
	$ip = pickpoll_client_ip();
	return '' !== $ip ? pickpoll_hash( $ip, 'nonce' ) : '';
}

/** The choices this browser voted for in the current round (array), or null when it has not voted. */
function pickpoll_current_vote( $poll ) {
	global $wpdb;
	$name = pickpoll_cookie_name( $poll );
	if ( empty( $_COOKIE[ $name ] ) ) {
		return null;
	}
	$token = preg_replace( '/[^a-f0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) ) );
	if ( 32 !== strlen( $token ) ) {
		return null;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$choices = $wpdb->get_col( $wpdb->prepare(
		'SELECT choice_id FROM %i WHERE poll_id = %d AND poll_round = %d AND token_hash = %s',
		pickpoll_table(),
		$poll['id'],
		$poll['round'],
		pickpoll_hash( $token, 'auth' )
	) );
	return $choices ? array_map( 'strval', $choices ) : null;
}

/** How many options a visitor may pick in this poll (1 = classic single choice). */
function pickpoll_max_choices( $poll ) {
	return max( 1, min( count( $poll['choices'] ), (int) $poll['max_choices'] ) );
}

/** Whether the limit of votes per network connection is used up for this visitor. */
function pickpoll_ip_limit_reached( $poll, $ip_hash ) {
	global $wpdb;
	$limit = (int) $poll['ip_limit'];
	if ( $limit < 1 || '' === $ip_hash ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $limit <= (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT COUNT(DISTINCT token_hash) FROM %i WHERE poll_id = %d AND poll_round = %d AND ip_hash = %s',
		pickpoll_table(),
		$poll['id'],
		$poll['round'],
		$ip_hash
	) );
}

/**
 * Stores a vote for one or more options. Returns true or a WP_Error.
 */
function pickpoll_record_vote( $poll, $choice_ids ) {
	global $wpdb;

	list( $open ) = pickpoll_open_state( $poll );
	if ( ! $open ) {
		return new WP_Error( 'closed', __( 'Voting is closed at the moment.', 'pixvote' ) );
	}

	$choice_ids = array_values( array_unique( array_filter( (array) $choice_ids, 'strlen' ) ) );
	$valid      = wp_list_pluck( $poll['choices'], 'id' );
	if ( ! $choice_ids || array_diff( $choice_ids, $valid ) ) {
		return new WP_Error( 'invalid', __( 'Please pick one of the options.', 'pixvote' ) );
	}

	$max = pickpoll_max_choices( $poll );
	if ( count( $choice_ids ) > $max ) {
		return new WP_Error(
			'toomany',
			/* translators: %d: maximum number of options a visitor may pick */
			sprintf( _n( 'You can pick only %d option.', 'You can pick up to %d options.', $max, 'pixvote' ), $max )
		);
	}

	if ( null !== pickpoll_current_vote( $poll ) ) {
		return new WP_Error( 'already', __( 'You have already voted in this poll.', 'pixvote' ) );
	}

	$ip_hash = pickpoll_ip_hash();
	$full    = new WP_Error( 'iplimit', __( 'The vote limit for this network connection has been reached.', 'pixvote' ) );
	if ( pickpoll_ip_limit_reached( $poll, $ip_hash ) ) {
		return $full;
	}

	/**
	 * Last check before a vote is stored. Add-ons return a WP_Error to refuse it
	 * (its message is shown to the visitor) or false to refuse it quietly.
	 *
	 * @param bool|WP_Error $allowed    True so far.
	 * @param array         $poll       The poll.
	 * @param array         $choice_ids The options picked.
	 */
	$allowed = apply_filters( 'pickpoll_can_vote', true, $poll, $choice_ids );
	if ( is_wp_error( $allowed ) ) {
		return $allowed;
	}
	if ( ! $allowed ) {
		return new WP_Error( 'closed', __( 'Voting is closed at the moment.', 'pixvote' ) );
	}

	$token = bin2hex( random_bytes( 16 ) );
	$ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$now   = current_time( 'mysql' );
	$saved = 0;

	// Votes from one connection that arrive at the same moment are taken one after the other, or they would all pass the limit.
	$lock = (int) $poll['ip_limit'] > 0 && '' !== $ip_hash ? 'pickpoll_' . substr( md5( $wpdb->prefix . $poll['id'] . $ip_hash ), 0, 24 ) : '';
	if ( '' !== $lock ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
	}
	$late = pickpoll_ip_limit_reached( $poll, $ip_hash );

	foreach ( $late ? array() : $choice_ids as $choice_id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$saved += (int) $wpdb->insert(
			pickpoll_table(),
			array(
				'poll_id'    => $poll['id'],
				'poll_round' => $poll['round'],
				'choice_id'  => $choice_id,
				'token_hash' => pickpoll_hash( $token, 'auth' ),
				'ip_hash'    => $ip_hash,
				'user_agent' => mb_substr( $ua, 0, 255 ),
				'created_at' => $now,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	if ( '' !== $lock ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}

	if ( ! $saved ) {
		/**
		 * Fires when an accepted vote was not stored after all, so add-ons can undo what they noted in pickpoll_can_vote.
		 *
		 * @param array $poll The poll.
		 */
		do_action( 'pickpoll_vote_failed', $poll );
		if ( $late ) {
			return $full;
		}
		return new WP_Error( 'db', __( 'Your vote could not be saved. Please try again.', 'pixvote' ) );
	}

	$name = pickpoll_cookie_name( $poll );
	$args = array(
		'expires'  => time() + 2 * YEAR_IN_SECONDS,
		'path'     => COOKIEPATH ? COOKIEPATH : '/',
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	);
	if ( COOKIE_DOMAIN ) {
		$args['domain'] = COOKIE_DOMAIN;
	}
	setcookie( $name, $token, $args );
	$_COOKIE[ $name ] = $token;

	pickpoll_forget_counts( $poll );

	/**
	 * Fires after a vote was stored.
	 *
	 * @param array  $poll       The poll.
	 * @param array  $choice_ids The options picked.
	 * @param string $voter      The hash that identifies this voter's rows in the votes table (token_hash).
	 */
	do_action( 'pickpoll_vote_recorded', $poll, $choice_ids, pickpoll_hash( $token, 'auth' ) );

	return true;
}

/**
 * Results of the current round. With $include_orphans, votes for options that
 * were removed from the poll are listed too. Without $with_images the pictures are not looked up.
 */
function pickpoll_results( $poll, $include_orphans = false, $with_images = true ) {
	if ( $with_images ) {
		pickpoll_prime_images( array( $poll ) );
	}
	$counts = pickpoll_choice_counts( $poll );
	// Percentages are shares of voters, so with multiple choice they can add up to more than 100.
	$total = pickpoll_vote_count( $poll );
	$items = array();

	foreach ( $poll['choices'] as $choice ) {
		$votes          = isset( $counts[ $choice['id'] ] ) ? $counts[ $choice['id'] ] : 0;
		list( $image )  = $with_images ? pickpoll_choice_images( $choice ) : array( '' );
		$items[]        = array(
			'id'      => $choice['id'],
			'label'   => $choice['label'],
			'image'   => $image,
			'votes'   => $votes,
			'percent' => $total ? round( $votes / $total * 100, 1 ) : 0,
		);
		unset( $counts[ $choice['id'] ] );
	}

	if ( $include_orphans ) {
		foreach ( $counts as $id => $votes ) {
			$items[] = array(
				'id'      => $id,
				/* translators: %s: internal ID of a removed poll option */
				'label'   => sprintf( __( '%s (removed option)', 'pixvote' ), $id ),
				'image'   => '',
				'votes'   => $votes,
				'percent' => $total ? round( $votes / $total * 100, 1 ) : 0,
			);
		}
	}

	/**
	 * Lets add-ons count differently, for example with points. 'votes' is what an option is ranked by
	 * and 'percent' its share; an add-on that counts points sets 'unit' => 'points' so the labels follow.
	 *
	 * @param array $results         total (voters), items (id, label, image, votes, percent) and optionally unit.
	 * @param array $poll            The poll.
	 * @param bool  $include_orphans Whether removed options are listed.
	 */
	return (array) apply_filters( 'pickpoll_results', array( 'total' => $total, 'items' => $items ), $poll, $include_orphans );
}

/**
 * "12 votes", or "12 points" when the results are counted in points.
 *
 * @param int    $n       The number.
 * @param array  $results A pickpoll_results() answer.
 * @param string $form    'plain' or 'behind' (the gap to the leader).
 */
function pickpoll_count_text( $n, $results, $form = 'plain' ) {
	$points = isset( $results['unit'] ) && 'points' === $results['unit'];
	if ( 'behind' === $form ) {
		/* translators: %s: number of points */
		$text = $points ? _n( '%s point behind the leader', '%s points behind the leader', $n, 'pixvote' )
			/* translators: %s: number of votes */
			: _n( '%s vote behind the leader', '%s votes behind the leader', $n, 'pixvote' );
	} else {
		/* translators: %s: number of points */
		$text = $points ? _n( '%s point', '%s points', $n, 'pixvote' )
			/* translators: %s: number of votes */
			: _n( '%s vote', '%s votes', $n, 'pixvote' );
	}
	return sprintf( $text, number_format_i18n( $n ) );
}

/** The option with the most votes in a pickpoll_results() answer; null while nobody has voted. */
function pickpoll_leader( $results ) {
	$leader = null;
	foreach ( $results['items'] as $item ) {
		if ( $item['votes'] > 0 && ( ! $leader || $item['votes'] > $leader['votes'] ) ) {
			$leader = $item;
		}
	}
	return $leader;
}

/**
 * The counts of a round are asked for several times while one page is built (card, column, results),
 * so they are kept for the rest of the request. pickpoll_forget_counts() empties this after a change.
 *
 * @param string     $key   'voters:ID:round' or 'choices:ID:round'; null empties the store.
 * @param mixed|null $value A value to keep; omit to read.
 * @return mixed|null The kept value, or null when there is none.
 */
function pickpoll_count_store( $key, $value = null ) {
	static $store = array();
	if ( null === $key ) {
		$store = array();
		return null;
	}
	if ( null !== $value ) {
		$store[ $key ] = $value;
	}
	return isset( $store[ $key ] ) ? $store[ $key ] : null;
}

/**
 * Call after votes were added or removed.
 *
 * @param array|null $poll The poll whose votes changed; its results for visitors are counted anew too.
 */
function pickpoll_forget_counts( $poll = null ) {
	pickpoll_count_store( null );
	if ( $poll ) {
		delete_transient( pickpoll_results_key( $poll ) );
	}
}

/** Where the visitors' results of a poll are kept for a few seconds. Any change to the poll gives a new name. */
function pickpoll_results_key( $poll ) {
	unset( $poll['title'], $poll['voters'] );
	return 'pickpoll_results_' . $poll['id'] . '_' . substr( md5( (string) wp_json_encode( $poll ) ), 0, 16 );
}

/** Counts the current rounds of many polls with two queries, for screens that list them. */
function pickpoll_prime_counts( $polls ) {
	global $wpdb;
	foreach ( array_chunk( (array) $polls, 50 ) as $chunk ) {
		$where   = array();
		$args    = array( pickpoll_table() );
		$voters  = array();
		$choices = array();
		foreach ( $chunk as $poll ) {
			$key             = (int) $poll['id'] . ':' . (int) $poll['round'];
			$voters[ $key ]  = 0;
			$choices[ $key ] = array();
			$where[]         = '(poll_id = %d AND poll_round = %d)';
			$args[]          = (int) $poll['id'];
			$args[]          = (int) $poll['round'];
		}
		$where = implode( ' OR ', $where );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where holds only fixed SQL with %d placeholders; values are bound by $wpdb->prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT poll_id, poll_round, COUNT(DISTINCT token_hash) AS voters FROM %i WHERE $where GROUP BY poll_id, poll_round", $args ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$voters[ $row['poll_id'] . ':' . $row['poll_round'] ] = (int) $row['voters'];
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT poll_id, poll_round, choice_id, COUNT(*) AS votes FROM %i WHERE $where GROUP BY poll_id, poll_round, choice_id", $args ), ARRAY_A );
		// phpcs:enable
		foreach ( (array) $rows as $row ) {
			$choices[ $row['poll_id'] . ':' . $row['poll_round'] ][ $row['choice_id'] ] = (int) $row['votes'];
		}
		foreach ( $voters as $key => $count ) {
			pickpoll_count_store( 'voters:' . $key, $count );
			pickpoll_count_store( 'choices:' . $key, $choices[ $key ] );
		}
	}
}

/** Votes per option in the current round: array( choice_id => votes ). */
function pickpoll_choice_counts( $poll ) {
	global $wpdb;
	$key    = 'choices:' . (int) $poll['id'] . ':' . (int) $poll['round'];
	$counts = pickpoll_count_store( $key );
	if ( null === $counts ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT choice_id, COUNT(*) AS votes FROM %i WHERE poll_id = %d AND poll_round = %d GROUP BY choice_id',
			pickpoll_table(),
			$poll['id'],
			$poll['round']
		), ARRAY_A );
		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ $row['choice_id'] ] = (int) $row['votes'];
		}
		pickpoll_count_store( $key, $counts );
	}
	return $counts;
}

/** Number of people who voted in the current round of a poll. */
function pickpoll_vote_count( $poll ) {
	global $wpdb;
	$key    = 'voters:' . (int) $poll['id'] . ':' . (int) $poll['round'];
	$voters = pickpoll_count_store( $key );
	if ( null === $voters ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$voters = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT token_hash) FROM %i WHERE poll_id = %d AND poll_round = %d',
			pickpoll_table(),
			$poll['id'],
			$poll['round']
		) );
		pickpoll_count_store( $key, $voters );
	}
	return $voters;
}

/**
 * Voters per poll and round: array( poll_id => array( round => voters ) ).
 */
function pickpoll_all_vote_counts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( $wpdb->prepare(
		'SELECT poll_id, poll_round, COUNT(DISTINCT token_hash) AS voters FROM %i GROUP BY poll_id, poll_round',
		pickpoll_table()
	), ARRAY_A );

	$counts = array();
	foreach ( (array) $rows as $row ) {
		$counts[ (int) $row['poll_id'] ][ (int) $row['poll_round'] ] = (int) $row['voters'];
	}
	return $counts;
}

/**
 * Voters per day of the given rounds: array( 'Y-m-d' => voters ), only days with votes.
 * Each round is read through the (poll, round, time) index, so other polls and older
 * votes are never looked at.
 *
 * @param array  $rounds poll_id => round.
 * @param string $since  'Y-m-d H:i:s' to start from; empty for everything.
 */
function pickpoll_votes_by_day( $rounds, $since = '' ) {
	global $wpdb;
	$days = array();
	foreach ( array_chunk( (array) $rounds, 40, true ) as $chunk ) {
		$where = array();
		$args  = array( pickpoll_table() );
		foreach ( $chunk as $id => $round ) {
			$where[] = '' === $since ? '(poll_id = %d AND poll_round = %d)' : '(poll_id = %d AND poll_round = %d AND created_at >= %s)';
			$args[]  = (int) $id;
			$args[]  = (int) $round;
			if ( '' !== $since ) {
				$args[] = $since;
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where holds only fixed SQL with %d/%s placeholders; values are bound by $wpdb->prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT DATE(created_at) AS day, COUNT(DISTINCT token_hash) AS voters FROM %i WHERE ' . implode( ' OR ', $where ) . ' GROUP BY poll_id, poll_round, DATE(created_at)', $args ), ARRAY_A );
		foreach ( (array) $rows as $row ) {
			$days[ $row['day'] ] = ( isset( $days[ $row['day'] ] ) ? $days[ $row['day'] ] : 0 ) + (int) $row['voters'];
		}
	}
	return $days;
}

/**
 * Voters per day for the last $days days, oldest first: array( 'Y-m-d' => count ).
 * With a poll, its current round is counted. Without one, pass $rounds
 * ( poll_id => current round ) to count the current round of each of those polls.
 */
function pickpoll_daily_votes( $poll = null, $days = 14, $rounds = array() ) {
	$days  = max( 1, (int) $days );
	$today = new DateTimeImmutable( current_time( 'Y-m-d' ) );
	$since = $today->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d 00:00:00' );

	if ( $poll ) {
		$rounds = array( $poll['id'] => $poll['round'] );
	}

	$series = array();
	for ( $i = $days - 1; $i >= 0; $i-- ) {
		$series[ $today->modify( '-' . $i . ' days' )->format( 'Y-m-d' ) ] = 0;
	}
	foreach ( pickpoll_votes_by_day( $rounds, $since ) as $day => $voters ) {
		if ( isset( $series[ $day ] ) ) {
			$series[ $day ] = $voters;
		}
	}
	return $series;
}

// Remove a poll's votes together with the poll.
add_action( 'before_delete_post', function ( $post_id ) {
	global $wpdb;
	if ( 'pickpoll' === get_post_type( $post_id ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( pickpoll_table(), array( 'poll_id' => (int) $post_id ), array( '%d' ) );
	}
} );
