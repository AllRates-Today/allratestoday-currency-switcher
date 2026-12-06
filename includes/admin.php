<?php
/**
 * Settings screen: WooCommerce → Currency Switcher.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'artcs_settings_group',
			'artcs_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'artcs_sanitize_settings',
				'default'           => artcs_default_settings(),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'woocommerce',
			__( 'Currency Switcher', 'allratestoday-currency-switcher' ),
			__( 'Currency Switcher', 'allratestoday-currency-switcher' ),
			'manage_woocommerce',
			'artcs',
			'artcs_render_admin_page'
		);
	},
	60
);

/**
 * After a save: reschedule and fetch rates right away so the new currencies work at once.
 */
function artcs_after_settings_saved() {
	wp_clear_scheduled_hook( 'artcs_update_rates' );
	artcs_schedule_rate_updates();
	artcs_fetch_rates();
}
add_action( 'update_option_artcs_settings', 'artcs_after_settings_saved' );
add_action( 'add_option_artcs_settings', 'artcs_after_settings_saved' );

/**
 * "Update rates now" button.
 */
add_action(
	'admin_post_artcs_update_rates',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'allratestoday-currency-switcher' ) );
		}
		check_admin_referer( 'artcs_update_rates' );
		artcs_fetch_rates();
		wp_safe_redirect( admin_url( 'admin.php?page=artcs&artcs_updated=1' ) );
		exit;
	}
);

/**
 * Settings link on the Plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( ARTCS_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=artcs' ) ) . '">' . esc_html__( 'Settings', 'allratestoday-currency-switcher' ) . '</a>' );
		return $links;
	}
);

/**
 * Enabled payment gateways, id => title.
 *
 * @return array<string,string>
 */
function artcs_admin_gateways() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					$list[ $gateway->id ] = wp_strip_all_tags( $gateway->get_title() );
				}
			}
		}
	}
	return $list;
}

/**
 * One editable currency row.
 *
 * @param int|string $i   Row index (or "__i__" for the template).
 * @param array      $row Values.
 */
function artcs_admin_row( $i, $row ) {
	$name   = 'artcs_settings[currencies][' . $i . ']';
	$code   = $row['code'] ?? '';
	$mode   = $row['mode'] ?? 'auto';
	$live   = '' !== $code ? artcs_rate_record()['rates'][ $code ] ?? null : null;
	$status = 'auto' === $mode
		? ( null !== $live ? sprintf( '%s', rtrim( rtrim( number_format( (float) $live, 6, '.', '' ), '0' ), '.' ) ) : __( 'waiting for update', 'allratestoday-currency-switcher' ) )
		: '';
	?>
	<tr class="artcs-row">
		<td><input type="text" name="<?php echo esc_attr( $name ); ?>[code]" value="<?php echo esc_attr( $code ); ?>" size="4" maxlength="3" placeholder="EUR" style="text-transform:uppercase" /></td>
		<td>
			<select name="<?php echo esc_attr( $name ); ?>[mode]">
				<option value="auto" <?php selected( $mode, 'auto' ); ?>><?php esc_html_e( 'Automatic', 'allratestoday-currency-switcher' ); ?></option>
				<option value="manual" <?php selected( $mode, 'manual' ); ?>><?php esc_html_e( 'Manual', 'allratestoday-currency-switcher' ); ?></option>
			</select>
			<?php if ( '' !== $status ) : ?>
				<br /><small><?php echo esc_html( $status ); ?></small>
			<?php endif; ?>
		</td>
		<td><input type="text" name="<?php echo esc_attr( $name ); ?>[rate]" value="<?php echo esc_attr( isset( $row['rate'] ) && $row['rate'] > 0 ? (string) $row['rate'] : '' ); ?>" size="10" placeholder="<?php esc_attr_e( 'manual only', 'allratestoday-currency-switcher' ); ?>" /></td>
		<td><input type="number" step="0.1" min="-50" max="50" name="<?php echo esc_attr( $name ); ?>[fee]" value="<?php echo esc_attr( (string) ( $row['fee'] ?? 0 ) ); ?>" style="width:5em" /> %</td>
		<td><input type="number" min="0" max="4" name="<?php echo esc_attr( $name ); ?>[decimals]" value="<?php echo esc_attr( (string) ( $row['decimals'] ?? 2 ) ); ?>" style="width:4em" /></td>
		<td>
			<select name="<?php echo esc_attr( $name ); ?>[rounding]">
				<?php
				foreach ( array(
					'none'    => __( 'To decimals', 'allratestoday-currency-switcher' ),
					'up'      => __( 'Up', 'allratestoday-currency-switcher' ),
					'nearest' => __( 'Nearest whole', 'allratestoday-currency-switcher' ),
					'pretty'  => __( 'Pretty (x.99)', 'allratestoday-currency-switcher' ),
				) as $value => $text ) {
					echo '<option value="' . esc_attr( $value ) . '"' . selected( $row['rounding'] ?? 'none', $value, false ) . '>' . esc_html( $text ) . '</option>';
				}
				?>
			</select>
		</td>
		<td>
			<select multiple size="3" name="<?php echo esc_attr( $name ); ?>[gateways][]" title="<?php esc_attr_e( 'None selected = all payment methods', 'allratestoday-currency-switcher' ); ?>" style="min-width:9em">
				<?php
				foreach ( artcs_admin_gateways() as $gid => $gtitle ) {
					echo '<option value="' . esc_attr( $gid ) . '"' . ( in_array( $gid, (array) ( $row['gateways'] ?? array() ), true ) ? ' selected' : '' ) . '>' . esc_html( $gtitle ) . '</option>';
				}
				?>
			</select>
		</td>
		<td><button type="button" class="button-link artcs-remove" aria-label="<?php esc_attr_e( 'Remove currency', 'allratestoday-currency-switcher' ); ?>">&times;</button></td>
	</tr>
	<?php
}

/**
 * The settings page.
 */
function artcs_render_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$settings = artcs_settings();
	$record   = artcs_rate_record();
	$base     = artcs_base_currency();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Currency Switcher', 'allratestoday-currency-switcher' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: store currency code */
					__( 'Your store currency is %s. Prices are entered in it and converted for shoppers who pick another currency. Orders are placed and paid in the shopper\'s currency.', 'allratestoday-currency-switcher' ),
					$base
				)
			);
			?>
		</p>

		<?php if ( $record['updated'] ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: time since the last update */
						__( 'Automatic rates last updated %s ago.', 'allratestoday-currency-switcher' ),
						human_time_diff( (int) $record['updated'] )
					)
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( '' !== $record['error'] ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $record['error'] ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'artcs_settings_group' ); ?>

			<h2><?php esc_html_e( 'Currencies', 'allratestoday-currency-switcher' ); ?></h2>
			<table class="widefat striped" style="max-width:1000px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Code', 'allratestoday-currency-switcher' ); ?></th>
						<th><?php esc_html_e( 'Rate', 'allratestoday-currency-switcher' ); ?></th>
						<th>
							<?php
							/* translators: %s: store currency code */
							echo esc_html( sprintf( __( 'Manual rate (per 1 %s)', 'allratestoday-currency-switcher' ), $base ) );
							?>
						</th>
						<th><?php esc_html_e( 'Extra fee', 'allratestoday-currency-switcher' ); ?></th>
						<th><?php esc_html_e( 'Decimals', 'allratestoday-currency-switcher' ); ?></th>
						<th><?php esc_html_e( 'Rounding', 'allratestoday-currency-switcher' ); ?></th>
						<th><?php esc_html_e( 'Payment methods', 'allratestoday-currency-switcher' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody id="artcs-rows">
					<?php
					foreach ( array_values( (array) $settings['currencies'] ) as $i => $row ) {
						artcs_admin_row( $i, $row );
					}
					?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="artcs-add"><?php esc_html_e( 'Add currency', 'allratestoday-currency-switcher' ); ?></button></p>
			<template id="artcs-template"><?php artcs_admin_row( '__i__', array( 'decimals' => 2 ) ); ?></template>

			<h2><?php esc_html_e( 'Exchange rates', 'allratestoday-currency-switcher' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="artcs_api_key"><?php esc_html_e( 'AllRatesToday API key', 'allratestoday-currency-switcher' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="artcs_api_key" name="artcs_settings[api_key]" value="<?php echo esc_attr( $settings['api_key'] ); ?>" autocomplete="off" />
						<p class="description">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: registration link */
									__( 'Needed for automatic rates (live mid-market rates, 160+ currencies). Get a free API key at %s. The key stays on your server. Manual rates work without it.', 'allratestoday-currency-switcher' ),
									'<a href="https://allratestoday.com/register" target="_blank" rel="noopener">allratestoday.com/register</a>'
								),
								array(
									'a' => array(
										'href'   => array(),
										'target' => array(),
										'rel'    => array(),
									),
								)
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="artcs_interval"><?php esc_html_e( 'Update rates', 'allratestoday-currency-switcher' ); ?></label></th>
					<td>
						<select id="artcs_interval" name="artcs_settings[interval]">
							<option value="hourly" <?php selected( $settings['interval'], 'hourly' ); ?>><?php esc_html_e( 'Every hour', 'allratestoday-currency-switcher' ); ?></option>
							<option value="twicedaily" <?php selected( $settings['interval'], 'twicedaily' ); ?>><?php esc_html_e( 'Twice a day', 'allratestoday-currency-switcher' ); ?></option>
							<option value="daily" <?php selected( $settings['interval'], 'daily' ); ?>><?php esc_html_e( 'Once a day', 'allratestoday-currency-switcher' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'One API request per update, whatever the number of currencies.', 'allratestoday-currency-switcher' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Shoppers', 'allratestoday-currency-switcher' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Geolocation', 'allratestoday-currency-switcher' ); ?></th>
					<td>
						<label><input type="checkbox" name="artcs_settings[geolocation]" value="1" <?php checked( $settings['geolocation'] ); ?> /> <?php esc_html_e( 'Start new shoppers in their country\'s currency, when it is enabled above.', 'allratestoday-currency-switcher' ); ?></label>
						<p class="description"><?php esc_html_e( 'Uses WooCommerce geolocation (WooCommerce → Settings → General → Default customer location, or a Cloudflare country header).', 'allratestoday-currency-switcher' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="artcs_floating"><?php esc_html_e( 'Floating switcher', 'allratestoday-currency-switcher' ); ?></label></th>
					<td>
						<select id="artcs_floating" name="artcs_settings[floating]">
							<option value="none" <?php selected( $settings['floating'], 'none' ); ?>><?php esc_html_e( 'Off', 'allratestoday-currency-switcher' ); ?></option>
							<option value="left" <?php selected( $settings['floating'], 'left' ); ?>><?php esc_html_e( 'Bottom left', 'allratestoday-currency-switcher' ); ?></option>
							<option value="right" <?php selected( $settings['floating'], 'right' ); ?>><?php esc_html_e( 'Bottom right', 'allratestoday-currency-switcher' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Or place it yourself: the shortcode', 'allratestoday-currency-switcher' ); ?>
							<code>[allratestoday_currency_switcher]</code>
							<?php esc_html_e( '(add style="links" for a row of links), or the "Currency Switcher" widget.', 'allratestoday-currency-switcher' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="artcs_update_rates" />
			<?php wp_nonce_field( 'artcs_update_rates' ); ?>
			<?php submit_button( __( 'Update rates now', 'allratestoday-currency-switcher' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<script>
	(function () {
		var rows = document.getElementById('artcs-rows');
		var tpl = document.getElementById('artcs-template');
		var next = rows.children.length + 1000;
		document.getElementById('artcs-add').addEventListener('click', function () {
			rows.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, String(next++)));
		});
		rows.addEventListener('click', function (e) {
			if (e.target.classList.contains('artcs-remove')) {
				e.target.closest('tr').remove();
			}
		});
	})();
	</script>
	<?php
}
