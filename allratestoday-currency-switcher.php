<?php
/**
 * Plugin Name:          AllRatesToday Currency Switcher for WooCommerce
 * Plugin URI:           https://allratestoday.com/docs/integrations/wordpress/
 * Description:          Let shoppers browse and pay in their own currency. Unlimited currencies, automatic exchange rates, geolocation, rounding and a switcher widget.
 * Version:              1.0.0
 * Requires at least:    6.3
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      10.4
 * Author:               AllRatesToday
 * Author URI:           https://allratestoday.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          allratestoday-currency-switcher
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ARTCS_VERSION', '1.0.0' );
define( 'ARTCS_FILE', __FILE__ );
define( 'ARTCS_DIR', __DIR__ );
define( 'ARTCS_API_BASE', 'https://allratestoday.com' );
define( 'ARTCS_COOKIE', 'artcs_currency' );

require_once ARTCS_DIR . '/includes/countries.php';
require_once ARTCS_DIR . '/includes/settings.php';
require_once ARTCS_DIR . '/includes/rates.php';
require_once ARTCS_DIR . '/includes/currency.php';
require_once ARTCS_DIR . '/includes/prices.php';
require_once ARTCS_DIR . '/includes/fixed-prices.php';
require_once ARTCS_DIR . '/includes/switcher.php';
require_once ARTCS_DIR . '/includes/orders.php';
if ( is_admin() ) {
	require_once ARTCS_DIR . '/includes/admin.php';
}

/**
 * Declare compatibility with WooCommerce order storage (HPOS) and the block cart/checkout.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ARTCS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ARTCS_FILE, true );
		}
	}
);

register_activation_hook( ARTCS_FILE, 'artcs_activate' );
register_deactivation_hook( ARTCS_FILE, 'artcs_deactivate' );

/**
 * Schedule the rate update on activation.
 */
function artcs_activate() {
	artcs_schedule_rate_updates();
}

/**
 * Remove the scheduled rate update.
 */
function artcs_deactivate() {
	wp_clear_scheduled_hook( 'artcs_update_rates' );
}
