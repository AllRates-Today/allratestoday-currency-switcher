# AllRatesToday Currency Switcher for WooCommerce

Let shoppers browse **and pay** in their own currency. Free and open source (GPLv2).

- Unlimited currencies, automatic rates from [AllRatesToday](https://allratestoday.com) (160+ currencies, live mid-market), or manual rates
- Optional fixed prices per currency on products and variations
- Payment methods per currency
- Per-currency extra fee, decimals and rounding (up, nearest, `.99`)
- Geolocation, shortcode `[allratestoday_currency_switcher]`, widget, floating switcher
- Cart, shipping, fixed coupons, free-shipping minimums, classic and block checkout, HPOS
- Orders keep the rate used; stored prices are never changed

## Setup

1. Copy `allratestoday-currency-switcher/` into `wp-content/plugins/` and activate it.
2. **WooCommerce → Currency Switcher**: paste an API key ([get a free API key](https://allratestoday.com/register)), add currencies, save.

Rates are fetched server-side in one request per update (`GET /api/v1/rates?source=<store>&target=EUR,GBP,...`) and stored in the `artcs_rates` option, so page views never wait on the API.

## How it works

| Piece | File |
|---|---|
| Which currency the shopper sees (URL → cookie → country → store) | `includes/currency.php` |
| Price, shipping and coupon conversion | `includes/prices.php` |
| Fixed prices per currency (product editor) | `includes/fixed-prices.php` |
| Rate updates (WP-Cron) | `includes/rates.php` |
| Switcher shortcode, widget, floating button | `includes/switcher.php` |
| Rate stored on each order | `includes/orders.php` |
| Settings screen | `includes/admin.php` |

Order meta: `_artcs_base_currency`, `_artcs_rate`, `_artcs_fee_percent`. Product meta: `_artcs_prices`.
