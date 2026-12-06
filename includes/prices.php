<?php
/**
 * Price conversion: products, variations, shipping and fixed-amount coupons.
 *
 * Only the 'view' values WooCommerce shows and charges are filtered; stored
 * prices ('edit' context) are never touched, so turning the plugin off leaves
 * the catalogue exactly as it was.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether prices should be converted on this request.
 *
 * @return bool
 */
function artcs_should_convert() {
	if ( artcs_is_backoffice() || ! did_action( 'init' ) ) {
		return false;
	}
	return artcs_current_currency() !== artcs_base_currency();
}

/**
 * Convert an amount from the store currency into $code: rate, extra fee, then rounding.
 *
 * @param float  $amount Amount in the store currency.
 * @param string $code   Target currency; defaults to the shopper's currency.
 * @param bool   $round_pretty Apply the currency's rounding rule (product prices) or only round to decimals (shipping, coupons).
 * @return float
 */
function artcs_convert( $amount, $code = '', $round_pretty = true ) {
	$code = '' === $code ? artcs_current_currency() : $code;
	$rate = artcs_rate( $code );
	if ( $rate <= 0 || $code === artcs_base_currency() ) {
		return (float) $amount;
	}
	$row      = artcs_currencies()[ $code ];
	$value    = (float) $amount * $rate * ( 1 + $row['fee'] / 100 );
	$decimals = (int) $row['decimals'];
	$factor   = pow( 10, $decimals );

	if ( ! $round_pretty ) {
		return round( $value, $decimals );
	}
	switch ( $row['rounding'] ) {
		case 'up':
			// Small epsilon so 12.300000001 does not become 12.31.
			return ceil( $value * $factor - 1e-9 ) / $factor;
		case 'nearest':
			return (float) round( $value );
		case 'pretty':
			// 12.34 → 12.99 and 12.00 → 12.99; currencies without decimals round up to a whole unit.
			if ( 0 === $decimals ) {
				return (float) ceil( $value - 1e-9 );
			}
			return floor( $value ) + 0.99;
		default:
			return round( $value, $decimals );
	}
}

/**
 * Price of $type ('price'|'regular'|'sale') for the shopper's currency.
 * A fixed price set on the product for that currency wins; otherwise the store
 * price is converted.
 *
 * @param mixed           $price   Price in the store currency ('' when not set).
 * @param WC_Product|null $product Product or variation.
 * @param string          $type    Which price.
 * @return mixed
 */
function artcs_product_price( $price, $product, $type ) {
	if ( ! artcs_should_convert() ) {
		return $price;
	}
	if ( $product instanceof WC_Product ) {
		$fixed = artcs_fixed_price( $product, artcs_current_currency(), $type );
		if ( null !== $fixed ) {
			return $fixed;
		}
	}
	if ( '' === $price || null === $price || ! is_numeric( $price ) ) {
		return $price;
	}
	return artcs_convert( (float) $price );
}

/**
 * Filter: active price.
 *
 * @param mixed      $price   Price.
 * @param WC_Product $product Product.
 * @return mixed
 */
function artcs_filter_price( $price, $product = null ) {
	return artcs_product_price( $price, $product, 'price' );
}

/**
 * Filter: regular price.
 *
 * @param mixed      $price   Price.
 * @param WC_Product $product Product.
 * @return mixed
 */
function artcs_filter_regular_price( $price, $product = null ) {
	return artcs_product_price( $price, $product, 'regular' );
}

/**
 * Filter: sale price.
 *
 * @param mixed      $price   Price.
 * @param WC_Product $product Product.
 * @return mixed
 */
function artcs_filter_sale_price( $price, $product = null ) {
	return artcs_product_price( $price, $product, 'sale' );
}

foreach ( array(
	'price'   => 'artcs_filter_price',
	'regular' => 'artcs_filter_regular_price',
	'sale'    => 'artcs_filter_sale_price',
) as $artcs_type => $artcs_cb ) {
	$artcs_suffix = 'price' === $artcs_type ? 'price' : $artcs_type . '_price';
	add_filter( 'woocommerce_product_get_' . $artcs_suffix, $artcs_cb, 50, 2 );
	add_filter( 'woocommerce_product_variation_get_' . $artcs_suffix, $artcs_cb, 50, 2 );
	// Variation price ranges pass ($price, $variation, $parent).
	add_filter( 'woocommerce_variation_prices_' . $artcs_suffix, $artcs_cb, 50, 2 );
}
unset( $artcs_type, $artcs_cb, $artcs_suffix );

/**
 * WooCommerce caches variation price ranges; keep one cache per currency and rate.
 *
 * @param array $hash Hash parts.
 * @return array
 */
function artcs_variation_prices_hash( $hash ) {
	if ( artcs_should_convert() ) {
		$code   = artcs_current_currency();
		$row    = artcs_currencies()[ $code ];
		$hash[] = $code . ':' . artcs_rate( $code ) . ':' . $row['fee'] . ':' . $row['rounding'] . ':' . $row['decimals'];
	}
	return $hash;
}
add_filter( 'woocommerce_get_variation_prices_hash', 'artcs_variation_prices_hash', 50 );

/**
 * Shipping rates are cached per package; adding the currency to the package
 * makes WooCommerce recalculate after a switch.
 *
 * @param array $packages Shipping packages.
 * @return array
 */
function artcs_shipping_packages( $packages ) {
	$code = artcs_should_convert() ? artcs_current_currency() : artcs_base_currency();
	foreach ( $packages as $i => $package ) {
		$packages[ $i ]['artcs_currency'] = $code;
	}
	return $packages;
}
add_filter( 'woocommerce_cart_shipping_packages', 'artcs_shipping_packages', 50 );

/**
 * Convert shipping costs and their taxes.
 *
 * @param WC_Shipping_Rate[] $rates   Rates for a package.
 * @param array              $package The package.
 * @return WC_Shipping_Rate[]
 */
function artcs_package_rates( $rates, $package ) {
	$code = isset( $package['artcs_currency'] ) ? $package['artcs_currency'] : '';
	if ( '' === $code || $code === artcs_base_currency() || ! artcs_is_usable( $code ) ) {
		return $rates;
	}
	foreach ( $rates as $rate ) {
		$rate->set_cost( (string) artcs_convert( (float) $rate->get_cost(), $code, false ) );
		$taxes = array();
		foreach ( (array) $rate->get_taxes() as $id => $tax ) {
			$taxes[ $id ] = artcs_convert( (float) $tax, $code, false );
		}
		$rate->set_taxes( $taxes );
	}
	return $rates;
}
add_filter( 'woocommerce_package_rates', 'artcs_package_rates', 50, 2 );

/**
 * Fixed-amount coupons and coupon spend limits follow the shopper's currency.
 *
 * @param mixed     $amount Amount in the store currency.
 * @param WC_Coupon $coupon Coupon.
 * @return mixed
 */
function artcs_coupon_amount( $amount, $coupon ) {
	if ( ! artcs_should_convert() || ! is_numeric( $amount ) || ! $coupon instanceof WC_Coupon ) {
		return $amount;
	}
	if ( ! $coupon->is_type( array( 'fixed_cart', 'fixed_product' ) ) ) {
		return $amount;
	}
	return artcs_convert( (float) $amount, '', false );
}
add_filter( 'woocommerce_coupon_get_amount', 'artcs_coupon_amount', 50, 2 );

/**
 * Coupon minimum and maximum spend.
 *
 * @param mixed $amount Amount in the store currency.
 * @return mixed
 */
function artcs_coupon_limit( $amount ) {
	if ( ! artcs_should_convert() || '' === $amount || ! is_numeric( $amount ) ) {
		return $amount;
	}
	return artcs_convert( (float) $amount, '', false );
}
add_filter( 'woocommerce_coupon_get_minimum_amount', 'artcs_coupon_limit', 50 );
add_filter( 'woocommerce_coupon_get_maximum_amount', 'artcs_coupon_limit', 50 );

/**
 * Free-shipping "minimum order amount" follows the shopper's currency.
 *
 * @param mixed $value Option value.
 * @return mixed
 */
function artcs_free_shipping_min( $value ) {
	if ( ! artcs_should_convert() || '' === $value || ! is_numeric( $value ) ) {
		return $value;
	}
	return artcs_convert( (float) $value, '', false );
}
add_filter( 'woocommerce_shipping_free_shipping_instance_option', 'artcs_free_shipping_instance_option', 50, 3 );

/**
 * Only the min_amount option of free shipping is a money value.
 *
 * @param mixed  $value  Option value.
 * @param string $key    Option key.
 * @param object $method Shipping method.
 * @return mixed
 */
function artcs_free_shipping_instance_option( $value, $key, $method = null ) {
	return 'min_amount' === $key ? artcs_free_shipping_min( $value ) : $value;
}

/**
 * The mini-cart caches its HTML in the browser by cart hash; include the currency
 * so a switch refreshes it.
 *
 * @param string $hash Cart hash.
 * @return string
 */
function artcs_cart_hash( $hash ) {
	return artcs_should_convert() ? md5( $hash . artcs_current_currency() ) : $hash;
}
add_filter( 'woocommerce_cart_hash', 'artcs_cart_hash', 50 );

/**
 * Offer only the payment methods the merchant allowed for the shopper's currency
 * (for gateways that cannot charge every currency).
 *
 * @param array $gateways Available gateways keyed by id.
 * @return array
 */
function artcs_filter_gateways( $gateways ) {
	if ( artcs_is_backoffice() || ! is_array( $gateways ) ) {
		return $gateways;
	}
	$code    = artcs_current_currency();
	$allowed = artcs_currencies()[ $code ]['gateways'] ?? array();
	if ( empty( $allowed ) ) {
		return $gateways;
	}
	return array_intersect_key( $gateways, array_flip( $allowed ) );
}
add_filter( 'woocommerce_available_payment_gateways', 'artcs_filter_gateways', 50 );
