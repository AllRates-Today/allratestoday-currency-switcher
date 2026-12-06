<?php
/**
 * Which currency the current shopper sees.
 *
 * Order: ?currency=XXX in the URL (remembered in a cookie) → the cookie →
 * the shopper's country (when geolocation is on) → the store currency.
 * A currency without a usable rate falls back to the store currency, so a
 * missing rate can never show or charge a wrong price.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True for back-office requests, where prices must stay in the store currency.
 *
 * @return bool
 */
function artcs_is_backoffice() {
	if ( wp_doing_cron() ) {
		return true;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return true;
	}
	return false;
}

/**
 * Whether $code is enabled and has a rate.
 *
 * @param string $code Currency code.
 * @return bool
 */
function artcs_is_usable( $code ) {
	return '' !== $code && isset( artcs_currencies()[ $code ] ) && artcs_rate( $code ) > 0;
}

/**
 * The currency the shopper has chosen or been assigned.
 *
 * @return string
 */
function artcs_current_currency() {
	static $current = null;
	if ( null !== $current ) {
		return $current;
	}
	$base = artcs_base_currency();
	if ( artcs_is_backoffice() || count( artcs_currencies() ) < 2 ) {
		return $base; // Not cached: is_admin() can change meaning early in the request.
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a display preference, not a state change.
	$from_url = isset( $_GET['currency'] ) ? artcs_code( wp_unslash( $_GET['currency'] ) ) : '';
	// phpcs:enable
	if ( artcs_is_usable( $from_url ) ) {
		$current = $from_url;
		artcs_remember_currency( $current );
		return $current;
	}

	$from_cookie = isset( $_COOKIE[ ARTCS_COOKIE ] ) ? artcs_code( wp_unslash( $_COOKIE[ ARTCS_COOKIE ] ) ) : '';
	if ( artcs_is_usable( $from_cookie ) ) {
		$current = $from_cookie;
		return $current;
	}

	if ( artcs_settings()['geolocation'] && class_exists( 'WC_Geolocation' ) ) {
		$geo     = WC_Geolocation::geolocate_ip( '', true, true );
		$country = isset( $geo['country'] ) ? strtoupper( (string) $geo['country'] ) : '';
		$code    = artcs_currency_for_country( $country );
		if ( artcs_is_usable( $code ) ) {
			$current = $code;
			return $current;
		}
	}

	$current = $base;
	return $current;
}

/**
 * Store the choice for 30 days.
 *
 * @param string $code Currency code.
 */
function artcs_remember_currency( $code ) {
	$_COOKIE[ ARTCS_COOKIE ] = $code;
	if ( headers_sent() ) {
		return;
	}
	setcookie(
		ARTCS_COOKIE,
		$code,
		array(
			'expires'  => time() + 30 * DAY_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		)
	);
}

/**
 * Resolve early, while headers can still be sent, and keep full-page caches
 * from serving one shopper's currency to another.
 */
function artcs_init_currency() {
	$code = artcs_current_currency();
	if ( $code !== artcs_base_currency() && ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
}
add_action( 'init', 'artcs_init_currency', 5 );

/**
 * Shown currency for WooCommerce: symbols, price formatting and the order currency.
 *
 * @param string $currency Store currency.
 * @return string
 */
function artcs_filter_woocommerce_currency( $currency ) {
	if ( artcs_is_backoffice() || ! did_action( 'init' ) ) {
		return $currency;
	}
	return artcs_current_currency();
}
add_filter( 'woocommerce_currency', 'artcs_filter_woocommerce_currency', 50 );

/**
 * Decimals for the shown currency (e.g. 0 for JPY).
 *
 * @param int $decimals Store decimals.
 * @return int
 */
function artcs_filter_price_decimals( $decimals ) {
	if ( artcs_is_backoffice() || ! did_action( 'init' ) ) {
		return $decimals;
	}
	$code = artcs_current_currency();
	if ( $code === artcs_base_currency() ) {
		return $decimals;
	}
	return (int) artcs_currencies()[ $code ]['decimals'];
}
add_filter( 'wc_get_price_decimals', 'artcs_filter_price_decimals', 50 );
