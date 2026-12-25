<?php
/**
 * The votes of a poll as a CSV file.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many rows are read and written at a time. */
define( 'PICKPOLL_CSV_ROWS', 2000 );

/** One line of a CSV file. Cells a spreadsheet would run as a formula are neutralised. */
function pickpoll_csv_line( $cells ) {
	$out = array();
	foreach ( $cells as $cell ) {
		$cell = (string) $cell;
		if ( preg_match( '/^[=+\-@\t\r]/', $cell ) ) {
			$cell = "'" . $cell;
		}
		$out[] = '"' . str_replace( '"', '""', $cell ) . '"';
	}
	return implode( ';', $out ) . "\r\n";
}

/** Starts a CSV download: semicolon-separated with a BOM, so spreadsheet apps open it with the right characters. */
function pickpoll_csv_start( $filename, $header ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- a long download; hosts may forbid it.
	}
	// Buffers would collect the whole file in memory.
	while ( ob_get_level() > 0 && ob_end_clean() ) {
		continue;
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, cells are quoted in the helper.
	echo "\xEF\xBB\xBF" . pickpoll_csv_line( $header );
}

/* ---------- CSV export ---------- */

add_action( 'admin_post_pickpoll_export', function () {
	global $wpdb;
	// The nonce is tied to the poll id, so the id is read first and verified on the next line.
	$poll_id = isset( $_GET['poll'] ) ? absint( $_GET['poll'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	check_admin_referer( 'pickpoll_export_' . $poll_id );
	$poll = pickpoll_get_poll( $poll_id );
	if ( ! $poll || ! current_user_can( 'edit_post', $poll_id ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pixvote' ) );
	}

	$labels = wp_list_pluck( $poll['choices'], 'label', 'id' );

	/**
	 * Lets add-ons limit the export to a period of whole days, in the site's time zone.
	 *
	 * @param array $period { from, to } as YYYY-MM-DD; an empty value means no limit on that side.
	 * @param array $poll   The poll being exported.
	 */
	$period = (array) apply_filters( 'pickpoll_export_period', array( 'from' => '', 'to' => '' ), $poll );
	$from   = isset( $period['from'] ) ? (string) $period['from'] : '';
	$to     = isset( $period['to'] ) ? (string) $period['to'] : '';
	$from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ? $from : '';
	$to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ? $to : '';
	if ( '' !== $from && '' !== $to && $from > $to ) {
		list( $from, $to ) = array( $to, $from );
	}

	$header = array(
		__( 'Round', 'pixvote' ),
		__( 'Date', 'pixvote' ),
		__( 'Option', 'pixvote' ),
		__( 'Option ID', 'pixvote' ),
		__( 'Voter no.', 'pixvote' ),
		__( 'Connection no.', 'pixvote' ),
		__( 'Browser', 'pixvote' ),
	);
	/**
	 * Lets add-ons change the column titles of the votes export. The last title is the browser.
	 *
	 * @param array $header The column titles.
	 * @param array $poll   The poll being exported.
	 */
	$header = array_values( (array) apply_filters( 'pickpoll_export_header', $header, $poll ) );

	$period = '' !== $from || '' !== $to ? ( '' !== $from ? $from : 'start' ) . '_' . ( '' !== $to ? $to : current_time( 'Y-m-d' ) ) : current_time( 'Y-m-d' );
	pickpoll_csv_start( 'pickpoll-' . $poll_id . '-' . $period . '.csv', $header );

	// Voters and connections are stored as long codes; the file shows them as plain numbers instead.
	// Rows with the same voter number come from one person (multiple choice), and voters with the
	// same connection number voted from the same network.
	$voters      = array();
	$connections = array();
	$last_id     = 0;

	// A poll can have hundreds of thousands of votes: they are read and sent in portions.
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = (array) $wpdb->get_results( $wpdb->prepare(
			'SELECT id, poll_round, choice_id, token_hash, ip_hash, user_agent, created_at FROM %i WHERE poll_id = %d AND id > %d AND created_at >= %s AND created_at <= %s ORDER BY id ASC LIMIT %d',
			pickpoll_table(),
			$poll_id,
			$last_id,
			'' !== $from ? $from . ' 00:00:00' : '0000-00-00 00:00:00',
			'' !== $to ? $to . ' 23:59:59' : '9999-12-31 23:59:59',
			PICKPOLL_CSV_ROWS
		), ARRAY_A );
		if ( ! $rows ) {
			break;
		}
		/**
		 * Fires before a portion of the votes is written, so add-ons can read what they need for these rows at once.
		 *
		 * @param array $rows The stored votes of this portion (see pickpoll_export_line).
		 * @param array $poll The poll being exported.
		 */
		do_action( 'pickpoll_export_rows', $rows, $poll );

		foreach ( $rows as $row ) {
			$last_id = (int) $row['id'];
			$voter   = md5( $row['poll_round'] . ':' . $row['token_hash'], true );
			if ( ! isset( $voters[ $voter ] ) ) {
				$voters[ $voter ] = count( $voters ) + 1;
			}
			$connection = '';
			if ( '' !== $row['ip_hash'] ) {
				$code = md5( $row['ip_hash'], true );
				if ( ! isset( $connections[ $code ] ) ) {
					$connections[ $code ] = count( $connections ) + 1;
				}
				$connection = $connections[ $code ];
			}
			$line = array(
				$row['poll_round'],
				$row['created_at'],
				isset( $labels[ $row['choice_id'] ] ) ? $labels[ $row['choice_id'] ] : __( '(removed)', 'pixvote' ),
				$row['choice_id'],
				$voters[ $voter ],
				$connection,
				$row['user_agent'],
			);
			/**
			 * Lets add-ons change one row of the votes export, in step with pickpoll_export_header.
			 *
			 * @param array $line The cells of the row.
			 * @param array $row  The stored vote: id, poll_round, choice_id, token_hash, ip_hash, user_agent, created_at.
			 * @param array $poll The poll being exported.
			 */
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, cells are quoted in the helper.
			echo pickpoll_csv_line( (array) apply_filters( 'pickpoll_export_line', $line, $row, $poll ) );
		}
		flush();
	} while ( count( $rows ) === PICKPOLL_CSV_ROWS );
	exit;
} );
