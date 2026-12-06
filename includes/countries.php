<?php
/**
 * Country (ISO 3166-1 alpha-2) → currency (ISO 4217), used for geolocation.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Currency for a country code, or ''.
 *
 * @param string $country Two-letter country code.
 * @return string
 */
function artcs_currency_for_country( $country ) {
	static $map = null;
	if ( null === $map ) {
		$eur  = array( 'AD', 'AT', 'AX', 'BE', 'BL', 'BG', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GF', 'GP', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MC', 'ME', 'MF', 'MQ', 'MT', 'NL', 'PM', 'PT', 'RE', 'SI', 'SK', 'SM', 'TF', 'VA', 'XK', 'YT' );
		$usd  = array( 'AS', 'BQ', 'EC', 'FM', 'GU', 'IO', 'MH', 'MP', 'PR', 'PW', 'SV', 'TC', 'TL', 'UM', 'US', 'VG', 'VI', 'ZW' );
		$xof  = array( 'BF', 'BJ', 'CI', 'GW', 'ML', 'NE', 'SN', 'TG' );
		$xaf  = array( 'CF', 'CG', 'CM', 'GA', 'GQ', 'TD' );
		$xcd  = array( 'AG', 'AI', 'DM', 'GD', 'KN', 'LC', 'MS', 'VC' );
		$aud  = array( 'AU', 'CC', 'CX', 'HM', 'KI', 'NF', 'NR', 'TV' );
		$nzd  = array( 'CK', 'NU', 'NZ', 'PN', 'TK' );
		$xpf  = array( 'NC', 'PF', 'WF' );
		$map  = array_fill_keys( $eur, 'EUR' ) + array_fill_keys( $usd, 'USD' ) + array_fill_keys( $xof, 'XOF' ) + array_fill_keys( $xaf, 'XAF' )
			+ array_fill_keys( $xcd, 'XCD' ) + array_fill_keys( $aud, 'AUD' ) + array_fill_keys( $nzd, 'NZD' ) + array_fill_keys( $xpf, 'XPF' );
		$map += array(
			'AE' => 'AED', 'AF' => 'AFN', 'AL' => 'ALL', 'AM' => 'AMD', 'AO' => 'AOA', 'AR' => 'ARS', 'AW' => 'AWG', 'AZ' => 'AZN',
			'BA' => 'BAM', 'BB' => 'BBD', 'BD' => 'BDT', 'BH' => 'BHD', 'BI' => 'BIF', 'BM' => 'BMD', 'BN' => 'BND', 'BO' => 'BOB',
			'BR' => 'BRL', 'BS' => 'BSD', 'BT' => 'BTN', 'BW' => 'BWP', 'BY' => 'BYN', 'BZ' => 'BZD', 'CA' => 'CAD', 'CD' => 'CDF',
			'CH' => 'CHF', 'LI' => 'CHF', 'CL' => 'CLP', 'CN' => 'CNY', 'CO' => 'COP', 'CR' => 'CRC', 'CU' => 'CUP', 'CV' => 'CVE',
			'CW' => 'ANG', 'SX' => 'ANG', 'CZ' => 'CZK', 'DJ' => 'DJF', 'DK' => 'DKK', 'FO' => 'DKK', 'GL' => 'DKK', 'DO' => 'DOP',
			'DZ' => 'DZD', 'EG' => 'EGP', 'EH' => 'MAD', 'ER' => 'ERN', 'ET' => 'ETB', 'FJ' => 'FJD', 'FK' => 'FKP', 'GB' => 'GBP',
			'GG' => 'GBP', 'IM' => 'GBP', 'JE' => 'GBP', 'GS' => 'GBP', 'GE' => 'GEL', 'GH' => 'GHS', 'GI' => 'GIP', 'GM' => 'GMD',
			'GN' => 'GNF', 'GT' => 'GTQ', 'GY' => 'GYD', 'HK' => 'HKD', 'HN' => 'HNL', 'HT' => 'HTG', 'HU' => 'HUF', 'ID' => 'IDR',
			'IL' => 'ILS', 'PS' => 'ILS', 'IN' => 'INR', 'IQ' => 'IQD', 'IR' => 'IRR', 'IS' => 'ISK', 'JM' => 'JMD', 'JO' => 'JOD',
			'JP' => 'JPY', 'KE' => 'KES', 'KG' => 'KGS', 'KH' => 'KHR', 'KM' => 'KMF', 'KP' => 'KPW', 'KR' => 'KRW', 'KW' => 'KWD',
			'KY' => 'KYD', 'KZ' => 'KZT', 'LA' => 'LAK', 'LB' => 'LBP', 'LK' => 'LKR', 'LR' => 'LRD', 'LS' => 'LSL', 'LY' => 'LYD',
			'MA' => 'MAD', 'MD' => 'MDL', 'MG' => 'MGA', 'MK' => 'MKD', 'MM' => 'MMK', 'MN' => 'MNT', 'MO' => 'MOP', 'MR' => 'MRU',
			'MU' => 'MUR', 'MV' => 'MVR', 'MW' => 'MWK', 'MX' => 'MXN', 'MY' => 'MYR', 'MZ' => 'MZN', 'NA' => 'NAD', 'NG' => 'NGN',
			'NI' => 'NIO', 'NO' => 'NOK', 'SJ' => 'NOK', 'BV' => 'NOK', 'NP' => 'NPR', 'OM' => 'OMR', 'PA' => 'PAB', 'PE' => 'PEN',
			'PG' => 'PGK', 'PH' => 'PHP', 'PK' => 'PKR', 'PL' => 'PLN', 'PY' => 'PYG', 'QA' => 'QAR', 'RO' => 'RON', 'RS' => 'RSD',
			'RU' => 'RUB', 'RW' => 'RWF', 'SA' => 'SAR', 'SB' => 'SBD', 'SC' => 'SCR', 'SD' => 'SDG', 'SE' => 'SEK', 'SG' => 'SGD',
			'SH' => 'SHP', 'SL' => 'SLE', 'SO' => 'SOS', 'SR' => 'SRD', 'SS' => 'SSP', 'ST' => 'STN', 'SY' => 'SYP', 'SZ' => 'SZL',
			'TH' => 'THB', 'TJ' => 'TJS', 'TM' => 'TMT', 'TN' => 'TND', 'TO' => 'TOP', 'TR' => 'TRY', 'TT' => 'TTD', 'TW' => 'TWD',
			'TZ' => 'TZS', 'UA' => 'UAH', 'UG' => 'UGX', 'UY' => 'UYU', 'UZ' => 'UZS', 'VE' => 'VES', 'VN' => 'VND', 'VU' => 'VUV',
			'WS' => 'WST', 'YE' => 'YER', 'ZA' => 'ZAR', 'ZM' => 'ZMW',
		);
	}
	$country = strtoupper( (string) $country );
	return $map[ $country ] ?? '';
}
