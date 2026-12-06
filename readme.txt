=== AllRatesToday Currency Switcher for WooCommerce ===
Contributors: allratestoday
Tags: currency switcher, multi currency, woocommerce, exchange rates, geolocation
Requires at least: 6.3
Tested up to: 6.9
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 10.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let shoppers browse and pay in their own currency. Unlimited currencies, automatic exchange rates, geolocation and rounding, free.

== Description ==

Shoppers pick a currency and see every price, the cart, shipping and the checkout total in it. The order is placed and paid in that currency.

* **Unlimited currencies.** Add as many as you sell in.
* **Automatic exchange rates** from AllRatesToday (live mid-market rates, 160+ currencies), updated every hour, twice a day or daily. One API request per update, however many currencies you add.
* **Manual rates** for any currency you want to fix yourself.
* **Fixed prices per currency** (optional) on any product or variation, for exact price points like €19 or ¥2,000. Everything else converts automatically.
* **Payment methods per currency**: offer only the gateways that can charge each currency.
* **Extra fee per currency** (e.g. +2% to cover card conversion costs).
* **Rounding**: to the currency's decimals, always up, to the nearest whole number, or "pretty" prices ending in .99.
* **Geolocation**: new shoppers start in their country's currency (uses WooCommerce geolocation or a Cloudflare country header).
* **Switcher anywhere**: shortcode `[allratestoday_currency_switcher]` (dropdown, or `style="links"`), a widget, or a floating button in a page corner. Works without JavaScript.
* **Full checkout support**: simple and variable products, sale prices, flat-rate and free shipping minimums, fixed-amount coupons and their spend limits, classic and block cart/checkout, HPOS.
* **Accounting friendly**: each order keeps the rate used, and the order screen shows the total in your store currency.
* **Safe by design**: stored prices are never changed. Deactivate the plugin and your catalogue is exactly as before. A currency without a rate falls back to the store currency, so nobody is ever charged a wrong price.

= Exchange rates =

Automatic rates need an AllRatesToday API key. Get a free API key at [allratestoday.com/register](https://allratestoday.com/register). The key stays on your server; shoppers' browsers never call the API. Paid plans are only needed for very frequent updates on many sites. Manual rates work without a key.

= Payment gateways =

The order is created in the shopper's currency, so the payment gateway must accept that currency. Stripe, PayPal and most card gateways accept many currencies. For a gateway that doesn't, limit each currency to the payment methods that can charge it.

== Installation ==

1. Install and activate the plugin (WooCommerce must be active).
2. Go to **WooCommerce → Currency Switcher**.
3. Paste your API key, add currencies, and save. Rates are fetched straight away.
4. Turn on the floating switcher, or place the shortcode or widget where you want it.

== Frequently Asked Questions ==

= Does it change my product prices? =

No. Prices are converted when shown and charged. The prices you entered are never modified.

= What happens if the rate update fails? =

The last good rates are kept and a warning is shown on the settings page. A currency that has never had a rate is hidden from the switcher.

= Does it work with page caching? =

Pages shown in a non-store currency are marked as not cacheable (DONOTCACHEPAGE), which caching plugins respect. If you use geolocation with a full-page cache or CDN, enable WooCommerce's "Geolocate (with page caching support)" option, or exclude WooCommerce pages from the cache.

= Which currency is the order report in? =

WooCommerce reports each order in its own currency. The order screen also shows the total converted back to your store currency at the rate used at checkout.

= Can I set different prices per currency? =

Yes. On the product (or each variation) you'll find "Fixed prices per currency" under the normal price. Fill in a regular and optional sale price for any currency; leave it empty to convert automatically. The sale price follows the product's sale schedule.

= My payment gateway can't charge every currency. =

In the settings, pick the payment methods allowed for each currency. Shoppers paying in that currency see only those methods. Leave it empty to allow all.

== Changelog ==

= 1.0.0 =
* First release.
