<?php
/**
 * Shoptimizer Child Theme — Your Green Shop
 *
 * Includes West Alexandria district shipping (منطقة override).
 *
 * @package Shoptimizer_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue parent + child styles.
 */
add_action( 'wp_enqueue_scripts', 'shoptimizer_child_enqueue_styles', 99 );
function shoptimizer_child_enqueue_styles() {
	wp_enqueue_style( 'shoptimizer-style', get_template_directory_uri() . '/style.css' );
	wp_enqueue_style(
		'shoptimizer-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'shoptimizer-style' )
	);
}

/**
 * ---------------------------------------------------------------------------
 * GRN: West Alexandria district shipping
 * Governorate stays EGALX (الإسكندرية). Checkout field: منطقة / District.
 * When district matches an enabled CSF row under _prowpsite_options
 * [alex_district_shipping], replace Alexandria flat_rate cost with that price.
 * Seed: العامريه، العجمى، الورديان @ 120 EGP.
 * ---------------------------------------------------------------------------
 */
if ( ! function_exists( 'grn_west_alex_default_districts' ) ) {
	/**
	 * Hardcoded seed used when CSF group is empty/missing.
	 *
	 * @return array<int, array{district:string,price:string,enabled:string}>
	 */
	function grn_west_alex_default_districts() {
		return array(
			array(
				'district' => 'العامريه',
				'price'    => '120',
				'enabled'  => '1',
			),
			array(
				'district' => 'العجمى',
				'price'    => '120',
				'enabled'  => '1',
			),
			array(
				'district' => 'الورديان',
				'price'    => '120',
				'enabled'  => '1',
			),
		);
	}
}

if ( ! function_exists( 'grn_west_alex_normalize_district' ) ) {
	/**
	 * Normalize Arabic district strings for comparison.
	 *
	 * @param string $value Raw district.
	 * @return string
	 */
	function grn_west_alex_normalize_district( $value ) {
		$value = wp_strip_all_tags( (string) $value );
		$value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$value = preg_replace( '/\s+/u', '', $value );
		$value = str_replace(
			array( 'أ', 'إ', 'آ', 'ى', 'ة', 'ؤ', 'ئ' ),
			array( 'ا', 'ا', 'ا', 'ي', 'ه', 'و', 'ي' ),
			$value
		);
		return mb_strtolower( $value, 'UTF-8' );
	}
}

if ( ! function_exists( 'grn_west_alex_get_district_rows' ) ) {
	/**
	 * Read CSF group alex_district_shipping from _prowpsite_options.
	 *
	 * @return array<int, array{district:string,price:float,enabled:bool}>
	 */
	function grn_west_alex_get_district_rows() {
		$options = get_option( '_prowpsite_options', array() );
		$rows    = array();

		if ( is_array( $options ) && ! empty( $options['alex_district_shipping'] ) && is_array( $options['alex_district_shipping'] ) ) {
			$rows = $options['alex_district_shipping'];
		}

		if ( empty( $rows ) ) {
			$rows = grn_west_alex_default_districts();
		}

		$parsed = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$district = isset( $row['district'] ) ? trim( (string) $row['district'] ) : '';
			if ( '' === $district ) {
				continue;
			}
			$enabled = isset( $row['enabled'] ) ? $row['enabled'] : '0';
			$enabled = ( '1' === (string) $enabled || true === $enabled || 1 === $enabled || 'on' === $enabled );
			$price   = isset( $row['price'] ) ? floatval( $row['price'] ) : 0;
			$parsed[] = array(
				'district' => $district,
				'price'    => $price,
				'enabled'  => $enabled,
			);
		}

		return $parsed;
	}
}

if ( ! function_exists( 'grn_west_alex_match_override_price' ) ) {
	/**
	 * Find enabled CSF row price for a district name.
	 *
	 * @param string $district District text from checkout.
	 * @return float|null Override price or null.
	 */
	function grn_west_alex_match_override_price( $district ) {
		$needle = grn_west_alex_normalize_district( $district );
		if ( '' === $needle ) {
			return null;
		}
		foreach ( grn_west_alex_get_district_rows() as $row ) {
			if ( ! $row['enabled'] ) {
				continue;
			}
			if ( grn_west_alex_normalize_district( $row['district'] ) === $needle ) {
				return (float) $row['price'];
			}
		}
		return null;
	}
}

if ( ! function_exists( 'grn_west_alex_get_posted_district' ) ) {
	/**
	 * Resolve district from POST (checkout update) or WC session.
	 *
	 * @return string
	 */
	function grn_west_alex_get_posted_district() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC checkout update flow.
		if ( isset( $_POST['billing_district'] ) ) {
			return sanitize_text_field( wp_unslash( $_POST['billing_district'] ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['shipping_district'] ) ) {
			return sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) );
		}

		// Posted fields string from update_order_review.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) {
			parse_str( wp_unslash( $_POST['post_data'] ), $posted );
			if ( isset( $posted['billing_district'] ) ) {
				return sanitize_text_field( $posted['billing_district'] );
			}
			if ( isset( $posted['shipping_district'] ) ) {
				return sanitize_text_field( $posted['shipping_district'] );
			}
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			$from_session = WC()->session->get( 'grn_billing_district' );
			if ( is_string( $from_session ) && '' !== $from_session ) {
				return $from_session;
			}
		}

		return '';
	}
}

/**
 * Add منطقة / District checkout field (billing + shipping).
 *
 * @param array $fields Checkout fields.
 * @return array
 */
add_filter( 'woocommerce_checkout_fields', 'grn_west_alex_checkout_fields', 20 );
function grn_west_alex_checkout_fields( $fields ) {
	$district_field = array(
		'type'        => 'text',
		'label'       => 'منطقة',
		'placeholder' => 'مثال: العامريه',
		'required'    => false,
		'class'       => array( 'form-row-wide', 'grn-district-field' ),
		'priority'    => 65,
		'autocomplete'=> 'address-level3',
	);

	if ( isset( $fields['billing'] ) ) {
		$fields['billing']['billing_district'] = $district_field;
	}
	if ( isset( $fields['shipping'] ) ) {
		$fields['shipping']['shipping_district'] = $district_field;
	}

	return $fields;
}

/**
 * Persist district into WC session when checkout updates.
 */
add_action( 'woocommerce_checkout_update_order_review', 'grn_west_alex_store_district_session', 10 );
function grn_west_alex_store_district_session( $post_data ) {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	$posted = array();
	if ( is_string( $post_data ) ) {
		parse_str( $post_data, $posted );
	}
	$district = '';
	if ( isset( $posted['billing_district'] ) ) {
		$district = sanitize_text_field( $posted['billing_district'] );
	} elseif ( isset( $posted['shipping_district'] ) ) {
		$district = sanitize_text_field( $posted['shipping_district'] );
	}
	WC()->session->set( 'grn_billing_district', $district );
}

/**
 * Save district to order meta.
 *
 * @param int $order_id Order ID.
 */
add_action( 'woocommerce_checkout_update_order_meta', 'grn_west_alex_save_order_meta', 20 );
function grn_west_alex_save_order_meta( $order_id ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$district = isset( $_POST['billing_district'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_district'] ) ) : '';
	if ( '' === $district && isset( $_POST['shipping_district'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district = sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) );
	}
	if ( '' !== $district ) {
		update_post_meta( $order_id, '_billing_district', $district );
		update_post_meta( $order_id, '_shipping_district', $district );
	}
}

/**
 * Show district in admin order billing box.
 *
 * @param WC_Order $order Order.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'grn_west_alex_admin_order_district', 20 );
function grn_west_alex_admin_order_district( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$district = $order->get_meta( '_billing_district' );
	if ( '' === $district ) {
		$district = get_post_meta( $order->get_id(), '_billing_district', true );
	}
	if ( $district ) {
		echo '<p><strong>' . esc_html__( 'منطقة', 'woocommerce' ) . ':</strong> ' . esc_html( $district ) . '</p>';
	}
}

/**
 * Trigger update_checkout when district changes.
 */
add_action( 'wp_footer', 'grn_west_alex_checkout_script', 30 );
function grn_west_alex_checkout_script() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
		return;
	}
	?>
	<script type="text/javascript">
	(function ($) {
		$(document.body).on('change keyup', '#billing_district, #shipping_district', function () {
			$(document.body).trigger('update_checkout');
		});
	})(jQuery);
	</script>
	<?php
}

/**
 * Replace Alexandria flat rate when district matches CSF row.
 *
 * @param array $rates Package rates.
 * @param array $package Package.
 * @return array
 */
add_filter( 'woocommerce_package_rates', 'grn_west_alex_package_rates', 100, 2 );
function grn_west_alex_package_rates( $rates, $package ) {
	if ( empty( $rates ) || ! is_array( $rates ) ) {
		return $rates;
	}

	$state = '';
	if ( isset( $package['destination']['state'] ) ) {
		$state = (string) $package['destination']['state'];
	}
	if ( 'EGALX' !== $state ) {
		return $rates;
	}

	$district = grn_west_alex_get_posted_district();
	$override = grn_west_alex_match_override_price( $district );
	if ( null === $override ) {
		return $rates;
	}

	foreach ( $rates as $rate_id => $rate ) {
		if ( ! $rate instanceof WC_Shipping_Rate ) {
			continue;
		}
		// Target Alexandria flat_rate instance 2; also match any flat_rate in this Alex package.
		$method_id = $rate->get_method_id();
		$instance  = (string) $rate->get_instance_id();
		$is_alex_flat = ( 'flat_rate' === $method_id && ( '2' === $instance || false !== strpos( (string) $rate_id, 'flat_rate:2' ) ) );
		// If zone 76 somehow wins, still override its flat_rate for matching districts.
		if ( ! $is_alex_flat && 'flat_rate' === $method_id ) {
			$is_alex_flat = true;
		}
		if ( ! $is_alex_flat ) {
			continue;
		}

		$rate->set_cost( $override );
		// Clear per-line taxes so WC recalculates from new cost if needed.
		$rate->set_taxes( array() );
		$label = $rate->get_label();
		if ( is_string( $label ) && '' !== $label ) {
			$rate->set_label( $label );
		}
		$rates[ $rate_id ] = $rate;
	}

	return $rates;
}

/**
 * Verification: REST GET /wp-json/grn/v1/west-alex-shipping?district=العامريه
 * Also supports ?grn_west_alex_calc=1 for admins.
 */
add_action( 'rest_api_init', 'grn_west_alex_register_rest' );
function grn_west_alex_register_rest() {
	register_rest_route(
		'grn/v1',
		'/west-alex-shipping',
		array(
			'methods'             => 'GET',
			'permission_callback' => function () {
				return current_user_can( 'manage_woocommerce' );
			},
			'callback'            => 'grn_west_alex_calc_response',
			'args'                => array(
				'district' => array(
					'type'              => 'string',
					'default'           => 'العامريه',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}

add_action( 'init', 'grn_west_alex_calc_endpoint', 5 );
function grn_west_alex_calc_endpoint() {
	if ( empty( $_GET['grn_west_alex_calc'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		status_header( 403 );
		wp_die( 'Forbidden', 403 );
	}
	$district = isset( $_GET['district'] ) ? sanitize_text_field( wp_unslash( $_GET['district'] ) ) : 'العامريه'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	wp_send_json( grn_west_alex_calc_response_data( $district ) );
}

/**
 * REST callback.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function grn_west_alex_calc_response( $request ) {
	$district = $request->get_param( 'district' );
	if ( ! is_string( $district ) || '' === $district ) {
		$district = 'العامريه';
	}
	return rest_ensure_response( grn_west_alex_calc_response_data( $district ) );
}

/**
 * Shared calc payload.
 *
 * @param string $district District name.
 * @return array
 */
function grn_west_alex_calc_response_data( $district ) {
	if ( ! function_exists( 'WC' ) ) {
		return array( 'error' => 'WooCommerce missing' );
	}

	if ( null === WC()->session ) {
		WC()->initialize_session();
	}
	if ( null === WC()->cart ) {
		WC()->initialize_cart();
	}

	WC()->session->set( 'grn_billing_district', $district );
	WC()->customer->set_shipping_country( 'EG' );
	WC()->customer->set_shipping_state( 'EGALX' );
	WC()->customer->set_billing_country( 'EG' );
	WC()->customer->set_billing_state( 'EGALX' );

	// Ensure cart has a shippable product.
	if ( WC()->cart->is_empty() ) {
		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 5,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'ids',
			)
		);
		$added = false;
		foreach ( $products as $pid ) {
			$product = wc_get_product( $pid );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				continue;
			}
			if ( $product->needs_shipping() || $product->is_virtual() === false ) {
				WC()->cart->add_to_cart( $pid, 1 );
				$added = true;
				break;
			}
		}
		if ( ! $added ) {
			return array(
				'success' => false,
				'error'   => 'No shippable product found',
			);
		}
	}

	// Force package calculation with Alexandria destination.
	$packages = WC()->cart->get_shipping_packages();
	foreach ( $packages as $key => $package ) {
		$packages[ $key ]['destination']['country'] = 'EG';
		$packages[ $key ]['destination']['state']   = 'EGALX';
	}
	$calculated = WC()->shipping()->calculate_shipping( $packages );
	$out_rates  = array();
	foreach ( $calculated as $package_key => $package ) {
		if ( empty( $package['rates'] ) ) {
			continue;
		}
		foreach ( $package['rates'] as $rate_id => $rate ) {
			$out_rates[] = array(
				'rate_id'     => $rate_id,
				'method_id'   => $rate->get_method_id(),
				'instance_id' => $rate->get_instance_id(),
				'label'       => $rate->get_label(),
				'cost'        => (float) $rate->get_cost(),
			);
		}
	}

	$override = grn_west_alex_match_override_price( $district );

	return array(
		'success'          => true,
		'state'            => 'EGALX',
		'district'         => $district,
		'override_matched' => $override,
		'csf_rows'         => grn_west_alex_get_district_rows(),
		'rates'            => $out_rates,
	);
}

/**
 * Register CSF group on prowpsite panel (unique = _prowpsite_options).
 * Avoids editing Codestar plugin files when privileged file tools are off.
 */
add_action( 'csf_loaded', 'grn_west_alex_register_csf_section', 20 );
add_action( 'after_setup_theme', 'grn_west_alex_register_csf_section', 30 );
function grn_west_alex_register_csf_section() {
	if ( ! class_exists( 'CSF' ) ) {
		return;
	}
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	$unique = '_prowpsite_options';

	CSF::createSection(
		$unique,
		array(
			'title'  => 'شحن مناطق غرب الإسكندرية',
			'icon'   => 'fas fa-shipping-fast',
			'fields' => array(
				array(
					'type'    => 'subheading',
					'content' => 'عند اختيار المحافظة الإسكندرية، إذا طابقت المنطقة صفاً مفعّلاً أدناه يُستبدل سعر شحن الإسكندرية العادي بهذا السعر.',
				),
				array(
					'id'           => 'alex_district_shipping',
					'type'         => 'group',
					'title'        => 'مناطق الشحن الخاصة',
					'button_title' => 'إضافة منطقة',
					'fields'       => array(
						array(
							'id'    => 'district',
							'type'  => 'text',
							'title' => 'اسم المنطقة',
						),
						array(
							'id'    => 'price',
							'type'  => 'number',
							'title' => 'سعر الشحن (ج.م)',
							'unit'  => 'EGP',
							'default' => 120,
						),
						array(
							'id'      => 'enabled',
							'type'    => 'switcher',
							'title'   => 'مفعّل',
							'default' => true,
						),
					),
					'default'      => array(
						array(
							'district' => 'العامريه',
							'price'    => 120,
							'enabled'  => true,
						),
						array(
							'district' => 'العجمى',
							'price'    => 120,
							'enabled'  => true,
						),
						array(
							'district' => 'الورديان',
							'price'    => 120,
							'enabled'  => true,
						),
					),
				),
			),
		)
	);
}
