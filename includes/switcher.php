<?php
/**
 * The currency picker: shortcode, classic widget and an optional floating button.
 * Works without JavaScript (a GET form); the script only submits on change.
 *
 * @package AllRatesToday_Currency_Switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picker markup.
 *
 * @param array $atts style (dropdown|links), label.
 * @return string
 */
function artcs_render_switcher( $atts = array() ) {
	$atts       = shortcode_atts(
		array(
			'style' => 'dropdown',
			'label' => '',
		),
		(array) $atts,
		'allratestoday_currency_switcher'
	);
	$currencies = array_filter(
		array_keys( artcs_currencies() ),
		'artcs_is_usable'
	);
	if ( count( $currencies ) < 2 ) {
		return '';
	}
	$current = artcs_current_currency();
	wp_enqueue_style( 'artcs-switcher' );
	wp_enqueue_script( 'artcs-switcher' );

	$label = function ( $code ) {
		$symbol = html_entity_decode( get_woocommerce_currency_symbol( $code ), ENT_QUOTES, 'UTF-8' );
		return $symbol && $symbol !== $code ? $code . ' (' . $symbol . ')' : $code;
	};

	if ( 'links' === $atts['style'] ) {
		$items = array();
		foreach ( $currencies as $code ) {
			$items[] = $code === $current
				? '<span class="artcs-current" aria-current="true">' . esc_html( $code ) . '</span>'
				: '<a href="' . esc_url( add_query_arg( 'currency', $code ) ) . '" rel="nofollow">' . esc_html( $code ) . '</a>';
		}
		return '<nav class="artcs-switcher artcs-links" aria-label="' . esc_attr__( 'Currency', 'allratestoday-currency-switcher' ) . '">' . implode( ' ', $items ) . '</nav>';
	}

	// Keep the page's other query parameters when the form submits.
	$hidden = '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- echoing the visitor's own query back into a GET form.
	foreach ( (array) wp_unslash( $_GET ) as $key => $value ) {
		if ( 'currency' === $key || ! is_scalar( $value ) ) {
			continue;
		}
		$hidden .= '<input type="hidden" name="' . esc_attr( sanitize_key( $key ) ) . '" value="' . esc_attr( (string) $value ) . '" />';
	}
	$options = '';
	foreach ( $currencies as $code ) {
		$options .= '<option value="' . esc_attr( $code ) . '"' . selected( $code, $current, false ) . '>' . esc_html( $label( $code ) ) . '</option>';
	}
	$text = '' !== $atts['label'] ? $atts['label'] : __( 'Currency', 'allratestoday-currency-switcher' );
	return '<form class="artcs-switcher" method="get" action="">'
		. '<label><span class="artcs-label">' . esc_html( $text ) . '</span> '
		. '<select name="currency" class="artcs-select">' . $options . '</select></label>'
		. $hidden
		. '<noscript><button type="submit">' . esc_html__( 'Change', 'allratestoday-currency-switcher' ) . '</button></noscript>'
		. '</form>';
}
add_shortcode( 'allratestoday_currency_switcher', 'artcs_render_switcher' );

/**
 * Assets: a few lines of CSS and a submit-on-change script.
 */
function artcs_register_assets() {
	wp_register_style( 'artcs-switcher', plugins_url( 'assets/switcher.css', ARTCS_FILE ), array(), ARTCS_VERSION );
	wp_register_script( 'artcs-switcher', plugins_url( 'assets/switcher.js', ARTCS_FILE ), array(), ARTCS_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'artcs_register_assets' );

/**
 * Floating picker in a page corner, when enabled.
 */
function artcs_floating_switcher() {
	$side = artcs_settings()['floating'];
	if ( 'none' === $side || is_admin() ) {
		return;
	}
	$html = artcs_render_switcher();
	if ( '' !== $html ) {
		echo '<div class="artcs-floating artcs-floating-' . esc_attr( $side ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	}
}
add_action( 'wp_footer', 'artcs_floating_switcher' );

/**
 * Classic widget for sidebars and footers.
 */
class ARTCS_Switcher_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'artcs_switcher',
			__( 'Currency Switcher', 'allratestoday-currency-switcher' ),
			array( 'description' => __( 'Lets shoppers choose the currency for prices and checkout.', 'allratestoday-currency-switcher' ) )
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Widget area arguments.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		$html = artcs_render_switcher( array( 'style' => $instance['style'] ?? 'dropdown' ) );
		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in artcs_render_switcher().
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/**
	 * Widget settings form.
	 *
	 * @param array $instance Saved settings.
	 */
	public function form( $instance ) {
		$title = $instance['title'] ?? '';
		$style = $instance['style'] ?? 'dropdown';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'allratestoday-currency-switcher' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e( 'Style:', 'allratestoday-currency-switcher' ); ?></label>
			<select id="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>">
				<option value="dropdown" <?php selected( $style, 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'allratestoday-currency-switcher' ); ?></option>
				<option value="links" <?php selected( $style, 'links' ); ?>><?php esc_html_e( 'Links', 'allratestoday-currency-switcher' ); ?></option>
			</select>
		</p>
		<?php
	}

	/**
	 * Save widget settings.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Old values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title' => sanitize_text_field( $new_instance['title'] ?? '' ),
			'style' => 'links' === ( $new_instance['style'] ?? '' ) ? 'links' : 'dropdown',
		);
	}
}
add_action(
	'widgets_init',
	function () {
		register_widget( 'ARTCS_Switcher_Widget' );
	}
);
