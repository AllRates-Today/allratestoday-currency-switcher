<?php
/**
 * Settings storage and helpers.
 *
 * One option, `artcs_settings`:
 *   api_key       string
 *   interval      hourly|twicedaily|daily
 *   geolocation   bool   default shoppers to their country's currency
 *   floating      none|left|right
 *   currencies    list of rows: code, mode (auto|manual), rate, fee (%), decimals, rounding (none|up|nearest|pretty),
 *                 gateways (payment method ids allowed in this currency; empty = all)
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults for a fresh install.
 *
 * @return array
 */
function artcs_default_settings() {
	return array(
		'api_key'     => '',
		'interval'    => 'hourly',
		'geolocation' => false,
		'floating'    => 'none',
		'currencies'  => array(),
	);
}

/**
 * Current settings merged over the defaults.
 *
 * @return array
 */
function artcs_settings() {
	// get_option() is served from WordPress's option cache, so this stays cheap
	// and always reflects a save made earlier in the same request.
	$saved = get_option( 'artcs_settings', array() );
	return array_merge( artcs_default_settings(), is_array( $saved ) ? $saved : array() );
}

/**
 * Store currency as configured in WooCommerce, never the switched one.
 *
 * @return string
 */
function artcs_base_currency() {
	return strtoupper( (string) get_option( 'woocommerce_currency', 'USD' ) );
}

/**
 * Normalise an ISO 4217 code.
 *
 * @param mixed $value Raw value.
 * @return string Three uppercase letters, or ''.
 */
function artcs_code( $value ) {
	$code = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $value ) );
	return 3 === strlen( $code ) ? $code : '';
}

/**
 * Configured currency rows keyed by code, always including the base currency (rate 1).
 *
 * @return array<string,array>
 */
function artcs_currencies() {
	$base = artcs_base_currency();
	$out  = array(
		$base => array(
			'code'     => $base,
			'mode'     => 'manual',
			'rate'     => 1.0,
			'fee'      => 0.0,
			'decimals' => (int) get_option( 'woocommerce_price_num_decimals', 2 ),
			'rounding' => 'none',
			'gateways' => array(),
		),
	);
	foreach ( (array) artcs_settings()['currencies'] as $row ) {
		$code = artcs_code( $row['code'] ?? '' );
		if ( '' === $code || $code === $base ) {
			continue;
		}
		$out[ $code ] = array(
			'code'     => $code,
			'mode'     => 'manual' === ( $row['mode'] ?? 'auto' ) ? 'manual' : 'auto',
			'rate'     => max( 0, (float) ( $row['rate'] ?? 0 ) ),
			'fee'      => (float) ( $row['fee'] ?? 0 ),
			'decimals' => max( 0, min( 4, (int) ( $row['decimals'] ?? 2 ) ) ),
			'rounding' => in_array( $row['rounding'] ?? 'none', array( 'none', 'up', 'nearest', 'pretty' ), true ) ? $row['rounding'] : 'none',
			'gateways' => isset( $row['gateways'] ) && is_array( $row['gateways'] ) ? array_values( $row['gateways'] ) : array(),
		);
	}
	return $out;
}

/**
 * Sanitize the whole settings array posted from the admin page.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function artcs_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = artcs_default_settings();

	$out['api_key']     = substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $input['api_key'] ?? '' ) ), 0, 128 );
	$out['interval']    = in_array( $input['interval'] ?? '', array( 'hourly', 'twicedaily', 'daily' ), true ) ? $input['interval'] : 'hourly';
	$out['geolocation'] = ! empty( $input['geolocation'] );
	$out['floating']    = in_array( $input['floating'] ?? '', array( 'none', 'left', 'right' ), true ) ? $input['floating'] : 'none';

	$seen = array( artcs_base_currency() => true );
	$rows = isset( $input['currencies'] ) && is_array( $input['currencies'] ) ? $input['currencies'] : array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$code = artcs_code( $row['code'] ?? '' );
		if ( '' === $code || isset( $seen[ $code ] ) ) {
			continue;
		}
		$seen[ $code ]       = true;
		$out['currencies'][] = array(
			'code'     => $code,
			'mode'     => 'manual' === ( $row['mode'] ?? '' ) ? 'manual' : 'auto',
			'rate'     => max( 0, (float) str_replace( ',', '.', (string) ( $row['rate'] ?? '0' ) ) ),
			'fee'      => max( -50, min( 50, (float) str_replace( ',', '.', (string) ( $row['fee'] ?? '0' ) ) ) ),
			'decimals' => max( 0, min( 4, (int) ( $row['decimals'] ?? 2 ) ) ),
			'rounding' => in_array( $row['rounding'] ?? 'none', array( 'none', 'up', 'nearest', 'pretty' ), true ) ? $row['rounding'] : 'none',
			'gateways' => isset( $row['gateways'] ) && is_array( $row['gateways'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', $row['gateways'] ) ) ) ) : array(),
		);
	}
	return $out;
}
