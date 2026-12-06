<?php
/**
 * Optional fixed prices per currency on a product or variation, for merchants
 * who want exact price points (e.g. €19 instead of a converted €18.43).
 *
 * Meta `_artcs_prices` = { CODE: { regular: '19', sale: '15' } }.
 * When a fixed regular price exists for a currency it replaces conversion for
 * that product in that currency; the fixed sale price follows the product's
 * own sale schedule.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed price for $product in $code, or null to convert as usual.
 *
 * @param WC_Product $product Product or variation.
 * @param string     $code    Currency code.
 * @param string     $type    price|regular|sale.
 * @return float|string|null '' means "no sale price" in this currency.
 */
function artcs_fixed_price( $product, $code, $type ) {
	$all = $product->get_meta( '_artcs_prices', true );
	if ( ! is_array( $all ) || empty( $all[ $code ] ) ) {
		return null;
	}
	$regular = $all[ $code ]['regular'] ?? '';
	if ( '' === $regular || ! is_numeric( $regular ) ) {
		return null;
	}
	$sale = $all[ $code ]['sale'] ?? '';
	$sale = ( '' !== $sale && is_numeric( $sale ) && (float) $sale < (float) $regular && artcs_sale_window_open( $product ) ) ? (float) $sale : '';

	switch ( $type ) {
		case 'regular':
			return (float) $regular;
		case 'sale':
			return $sale;
		default:
			return '' !== $sale ? $sale : (float) $regular;
	}
}

/**
 * Whether the product's scheduled sale dates (if any) include now.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function artcs_sale_window_open( $product ) {
	$now  = time();
	$from = $product->get_date_on_sale_from( 'edit' );
	$to   = $product->get_date_on_sale_to( 'edit' );
	if ( $from && $from->getTimestamp() > $now ) {
		return false;
	}
	if ( $to && $to->getTimestamp() < $now ) {
		return false;
	}
	return true;
}

/**
 * Currencies a merchant can set fixed prices for (all enabled except the store's).
 *
 * @return string[]
 */
function artcs_fixed_price_currencies() {
	$base = artcs_base_currency();
	return array_values( array_filter( array_keys( artcs_currencies() ), fn( $c ) => $c !== $base ) );
}

/**
 * The price fields for one product or variation.
 *
 * @param array  $values  Saved meta.
 * @param string $name    Input name prefix.
 * @param string $wrapper CSS class of each field wrapper.
 */
function artcs_fixed_price_fields( $values, $name, $wrapper ) {
	$codes = artcs_fixed_price_currencies();
	if ( empty( $codes ) ) {
		return;
	}
	echo '<div class="artcs-fixed-prices" style="clear:both">';
	echo '<p class="form-field ' . esc_attr( $wrapper ) . '" style="margin-bottom:0"><strong>' . esc_html__( 'Fixed prices per currency', 'allratestoday-currency-switcher' ) . '</strong> ';
	echo '<span class="description">' . esc_html__( 'Optional. Leave empty to convert automatically.', 'allratestoday-currency-switcher' ) . '</span></p>';
	foreach ( $codes as $code ) {
		$regular = $values[ $code ]['regular'] ?? '';
		$sale    = $values[ $code ]['sale'] ?? '';
		printf(
			'<p class="form-field %1$s"><label>%2$s</label> <input type="text" class="short wc_input_price" name="%3$s[%4$s][regular]" value="%5$s" placeholder="%6$s" style="width:7em" /> <input type="text" class="short wc_input_price" name="%3$s[%4$s][sale]" value="%7$s" placeholder="%8$s" style="width:7em" /></p>',
			esc_attr( $wrapper ),
			esc_html( $code ),
			esc_attr( $name ),
			esc_attr( $code ),
			esc_attr( (string) $regular ),
			esc_attr__( 'Regular', 'allratestoday-currency-switcher' ),
			esc_attr( (string) $sale ),
			esc_attr__( 'Sale', 'allratestoday-currency-switcher' )
		);
	}
	echo '</div>';
}

/**
 * Clean posted fixed prices.
 *
 * @param mixed $raw Posted array.
 * @return array
 */
function artcs_sanitize_fixed_prices( $raw ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	$allowed = array_flip( artcs_fixed_price_currencies() );
	foreach ( $raw as $code => $row ) {
		$code = artcs_code( $code );
		if ( '' === $code || ! isset( $allowed[ $code ] ) || ! is_array( $row ) ) {
			continue;
		}
		$regular = wc_format_decimal( wp_unslash( (string) ( $row['regular'] ?? '' ) ) );
		$sale    = wc_format_decimal( wp_unslash( (string) ( $row['sale'] ?? '' ) ) );
		if ( '' === $regular ) {
			continue;
		}
		$out[ $code ] = array(
			'regular' => $regular,
			'sale'    => $sale,
		);
	}
	return $out;
}

// Simple products: General tab, under the store prices.
add_action(
	'woocommerce_product_options_pricing',
	function () {
		global $product_object;
		$values = $product_object instanceof WC_Product ? $product_object->get_meta( '_artcs_prices', true ) : array();
		artcs_fixed_price_fields( is_array( $values ) ? $values : array(), 'artcs_prices', '' );
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the product save nonce.
		if ( ! isset( $_POST['artcs_prices'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in artcs_sanitize_fixed_prices().
		$product->update_meta_data( '_artcs_prices', artcs_sanitize_fixed_prices( $_POST['artcs_prices'] ) );
	}
);

// Variations.
add_action(
	'woocommerce_variation_options_pricing',
	function ( $loop, $variation_data, $variation ) {
		$values = get_post_meta( $variation->ID, '_artcs_prices', true );
		artcs_fixed_price_fields( is_array( $values ) ? $values : array(), 'artcs_variation_prices[' . (int) $loop . ']', 'form-row form-row-full' );
	},
	10,
	3
);

add_action(
	'woocommerce_save_product_variation',
	function ( $variation_id, $loop ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the variation save nonce.
		if ( ! isset( $_POST['artcs_variation_prices'][ $loop ] ) ) {
			return;
		}
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in artcs_sanitize_fixed_prices().
		$variation->update_meta_data( '_artcs_prices', artcs_sanitize_fixed_prices( $_POST['artcs_variation_prices'][ $loop ] ) );
		$variation->save();
	},
	10,
	2
);
