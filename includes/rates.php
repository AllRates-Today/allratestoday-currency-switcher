<?php
/**
 * Exchange rates: fetched from the AllRatesToday API on a WP-Cron schedule and
 * stored in one option, so page views never wait on a remote call.
 *
 * Option `artcs_rates`: { base, rates: {CODE: units per 1 base}, updated (unix), error }.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * (Re)schedule the update at the configured interval.
 */
function artcs_schedule_rate_updates() {
	$interval = artcs_settings()['interval'];
	$next     = wp_next_scheduled( 'artcs_update_rates' );
	$current  = $next ? wp_get_schedule( 'artcs_update_rates' ) : false;
	if ( $next && $current === $interval ) {
		return;
	}
	wp_clear_scheduled_hook( 'artcs_update_rates' );
	wp_schedule_event( time() + 60, $interval, 'artcs_update_rates' );
}
add_action( 'init', 'artcs_schedule_rate_updates' );
add_action( 'artcs_update_rates', 'artcs_fetch_rates' );

/**
 * Fetch rates for every auto-mode currency in one call and store them.
 * Keeps the previous rates when the call fails.
 *
 * @return array The stored rate record.
 */
function artcs_fetch_rates() {
	$settings = artcs_settings();
	$base     = artcs_base_currency();
	$stored   = artcs_rate_record();
	$targets  = array();
	foreach ( artcs_currencies() as $code => $row ) {
		if ( $code !== $base && 'auto' === $row['mode'] ) {
			$targets[] = $code;
		}
	}
	if ( empty( $targets ) ) {
		return $stored;
	}
	if ( '' === $settings['api_key'] ) {
		$stored['error'] = __( 'Add an API key to update rates automatically.', 'allratestoday-currency-switcher' );
		update_option( 'artcs_rates', $stored, false );
		return $stored;
	}

	$url      = add_query_arg(
		array(
			'source' => $base,
			'target' => implode( ',', $targets ),
		),
		ARTCS_API_BASE . '/api/v1/rates'
	);
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Bearer ' . $settings['api_key'],
				'Accept'        => 'application/json',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		$stored['error'] = $response->get_error_message();
		update_option( 'artcs_rates', $stored, false );
		return $stored;
	}
	$status = (int) wp_remote_retrieve_response_code( $response );
	$body   = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $status || ! is_array( $body ) ) {
		$message         = is_array( $body ) && isset( $body['error'] ) ? (string) $body['error'] : '';
		$stored['error'] = sprintf(
			/* translators: 1: HTTP status, 2: API message */
			__( 'Rate update failed (HTTP %1$d) %2$s', 'allratestoday-currency-switcher' ),
			$status,
			$message
		);
		update_option( 'artcs_rates', $stored, false );
		return $stored;
	}

	$rates = ( $stored['base'] === $base ) ? $stored['rates'] : array();
	foreach ( $body as $row ) {
		if ( isset( $row['target'], $row['rate'] ) && is_numeric( $row['rate'] ) && (float) $row['rate'] > 0 ) {
			$rates[ strtoupper( (string) $row['target'] ) ] = (float) $row['rate'];
		}
	}
	$record = array(
		'base'    => $base,
		'rates'   => $rates,
		'updated' => time(),
		'error'   => '',
	);
	update_option( 'artcs_rates', $record, false );
	return $record;
}

/**
 * The stored rate record.
 *
 * @return array
 */
function artcs_rate_record() {
	$record = get_option( 'artcs_rates', array() );
	return array_merge(
		array(
			'base'    => '',
			'rates'   => array(),
			'updated' => 0,
			'error'   => '',
		),
		is_array( $record ) ? $record : array()
	);
}

/**
 * Rate from the base currency to $code (units of $code per 1 base), fee not included.
 *
 * @param string $code Currency code.
 * @return float 0 when unknown.
 */
function artcs_rate( $code ) {
	$currencies = artcs_currencies();
	if ( ! isset( $currencies[ $code ] ) ) {
		return 0.0;
	}
	$row = $currencies[ $code ];
	if ( $code === artcs_base_currency() ) {
		return 1.0;
	}
	if ( 'manual' === $row['mode'] ) {
		return (float) $row['rate'];
	}
	$record = artcs_rate_record();
	if ( $record['base'] !== artcs_base_currency() ) {
		return 0.0;
	}
	return isset( $record['rates'][ $code ] ) ? (float) $record['rates'][ $code ] : 0.0;
}
