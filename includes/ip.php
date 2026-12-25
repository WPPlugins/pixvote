<?php
/**
 * The visitor's network address, also when the site sits behind a proxy.
 *
 * @package Pixvote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Cloudflare's own address ranges (https://www.cloudflare.com/ips/). */
function pickpoll_cloudflare_ranges() {
	return array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);
}

/** Whether an address lies in one of the given ranges ("10.0.0.0/8") or equals a single address. */
function pickpoll_ip_in( $ip, $ranges ) {
	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
	if ( false === $ip ) {
		return false;
	}
	foreach ( (array) $ranges as $range ) {
		$parts = explode( '/', trim( (string) $range ), 2 );
		$net   = filter_var( $parts[0], FILTER_VALIDATE_IP ) ? inet_pton( $parts[0] ) : false;
		if ( false === $net || strlen( $net ) !== strlen( $ip ) || ( isset( $parts[1] ) && ! ctype_digit( $parts[1] ) ) ) {
			continue;
		}
		$bits  = isset( $parts[1] ) ? min( (int) $parts[1], strlen( $net ) * 8 ) : strlen( $net ) * 8;
		$whole = $bits >> 3;
		$rest  = $bits & 7;
		if ( substr( $ip, 0, $whole ) !== substr( $net, 0, $whole ) ) {
			continue;
		}
		if ( ! $rest || ( ord( $ip[ $whole ] ) >> ( 8 - $rest ) ) === ( ord( $net[ $whole ] ) >> ( 8 - $rest ) ) ) {
			return true;
		}
	}
	return false;
}

/** The value when it is a valid IP address, otherwise an empty string. */
function pickpoll_valid_ip( $value ) {
	$ip = is_string( $value ) ? filter_var( trim( $value ), FILTER_VALIDATE_IP ) : false;
	return false === $ip ? '' : $ip;
}

/** The proxies named in wp-config.php. */
function pickpoll_trusted_proxies() {
	$own = defined( 'PICKPOLL_TRUSTED_PROXIES' ) ? PICKPOLL_TRUSTED_PROXIES : array();
	return is_array( $own ) ? $own : array_filter( array_map( 'trim', explode( ',', (string) $own ) ), 'strlen' );
}

/** Whether this request reached the site through Cloudflare or a proxy named in wp-config.php, so its headers can be believed. */
function pickpoll_from_proxy() {
	$from = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return pickpoll_ip_in( $from, array_merge( pickpoll_cloudflare_ranges(), pickpoll_trusted_proxies() ) );
}

/**
 * The visitor's IP address, or an empty string.
 *
 * Anyone can send a header that claims another address, so headers only count when the request
 * really comes from a proxy: Cloudflare is recognised by itself, others are named in wp-config.php:
 * define( 'PICKPOLL_TRUSTED_PROXIES', '10.0.0.0/8, 192.0.2.7' );
 */
function pickpoll_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? pickpoll_valid_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '';

	$own = pickpoll_trusted_proxies();

	if ( pickpoll_ip_in( $ip, pickpoll_cloudflare_ranges() ) ) {
		$sent = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? pickpoll_valid_ip( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) ) : '';
		if ( '' !== $sent ) {
			$ip = $sent;
		}
	} elseif ( $own && pickpoll_ip_in( $ip, $own ) ) {
		// Each proxy adds the address it heard from at the end: the last one that is not a known proxy is the visitor.
		$forwarded = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) : '';
		$hops      = array_map( 'pickpoll_valid_ip', explode( ',', $forwarded ) );
		$known     = array_merge( $own, pickpoll_cloudflare_ranges() );
		foreach ( array_reverse( $hops ) as $hop ) {
			if ( '' === $hop ) {
				break;
			}
			$ip = $hop;
			if ( ! pickpoll_ip_in( $hop, $known ) ) {
				break;
			}
		}
	}

	/**
	 * The visitor's IP address, for sites behind a proxy Pixvote cannot recognise.
	 *
	 * @param string $ip The address found: a valid IP address, or an empty string.
	 */
	return pickpoll_valid_ip( apply_filters( 'pickpoll_client_ip', $ip ) );
}
