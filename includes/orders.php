<?php
/**
 * Orders: WooCommerce already stores the order currency (the shopper's). This
 * adds the rate used, so totals can be reported in the store currency later.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save the base currency and rate on a new order.
 *
 * @param WC_Order $order Order.
 */
function artcs_record_order_rate( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$code = $order->get_currency();
	$base = artcs_base_currency();
	if ( $code === $base ) {
		return;
	}
	$row = artcs_currencies()[ $code ] ?? null;
	$order->update_meta_data( '_artcs_base_currency', $base );
	$order->update_meta_data( '_artcs_rate', (string) artcs_rate( $code ) );
	$order->update_meta_data( '_artcs_fee_percent', (string) ( $row ? $row['fee'] : 0 ) );
	$order->save_meta_data();
}
add_action( 'woocommerce_checkout_order_created', 'artcs_record_order_rate' );
add_action( 'woocommerce_store_api_checkout_order_processed', 'artcs_record_order_rate' );

/**
 * Show the conversion on the order screen.
 *
 * @param WC_Order $order Order.
 */
function artcs_order_admin_note( $order ) {
	$rate = $order->get_meta( '_artcs_rate' );
	$base = $order->get_meta( '_artcs_base_currency' );
	if ( '' === $rate || '' === $base || (float) $rate <= 0 ) {
		return;
	}
	$total_base = (float) $order->get_total() / (float) $rate / ( 1 + (float) $order->get_meta( '_artcs_fee_percent' ) / 100 );
	echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Currency conversion:', 'allratestoday-currency-switcher' ) . '</strong><br />';
	echo esc_html(
		sprintf(
			/* translators: 1: base currency, 2: rate, 3: order currency, 4: total in base currency */
			__( '1 %1$s = %2$s %3$s at checkout. Total ≈ %4$s', 'allratestoday-currency-switcher' ),
			$base,
			$rate,
			$order->get_currency(),
			wp_strip_all_tags( wc_price( $total_base, array( 'currency' => $base ) ) )
		)
	);
	echo '</p>';
}
add_action( 'woocommerce_admin_order_data_after_order_details', 'artcs_order_admin_note' );
