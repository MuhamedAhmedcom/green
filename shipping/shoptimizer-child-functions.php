<?php
/**
 * Shoptimizer Child Theme — Your Green Shop
 *
 * West Alexandria shipping UX: governorate options
 * - EGALX = الإسكندرية (normal Alex flat rate, 60 EGP)
 * - EGALX_WEST = الإسكندرية - غرب (CSF west price, typically 120 EGP)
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

/** Custom state code for West Alexandria. */
define( 'GRN_WEST_ALEX_STATE', 'EGALX_WEST' );

/**
 * ---------------------------------------------------------------------------
 * GRN: West Alexandria via governorate dropdown
 * ---------------------------------------------------------------------------
 */
if ( ! function_exists( 'grn_west_alex_default_districts' ) ) {
	/**
	 * CSF seed / fallback rows (price source for west rate).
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
			$enabled  = isset( $row['enabled'] ) ? $row['enabled'] : '0';
			$enabled  = ( '1' === (string) $enabled || true === $enabled || 1 === $enabled || 'on' === $enabled );
			$price    = isset( $row['price'] ) ? floatval( $row['price'] ) : 0;
			$parsed[] = array(
				'district' => $district,
				'price'    => $price,
				'enabled'  => $enabled,
			);
		}

		return $parsed;
	}
}

if ( ! function_exists( 'grn_west_alex_get_west_price' ) ) {
	/**
	 * Flat west-Alexandria price from first enabled CSF row (fallback 120).
	 *
	 * @return float
	 */
	function grn_west_alex_get_west_price() {
		foreach ( grn_west_alex_get_district_rows() as $row ) {
			if ( ! empty( $row['enabled'] ) && $row['price'] > 0 ) {
				return (float) $row['price'];
			}
		}
		return 120.0;
	}
}

/**
 * Add «الإسكندرية - غرب» to Egypt states, directly after الإسكندرية.
 *
 * @param array $states Country => state map.
 * @return array
 */
add_filter( 'woocommerce_states', 'grn_west_alex_add_state', 20 );
function grn_west_alex_add_state( $states ) {
	if ( empty( $states['EG'] ) || ! is_array( $states['EG'] ) ) {
		return $states;
	}

	$label = 'الإسكندرية - غرب';
	$code  = GRN_WEST_ALEX_STATE;

	if ( isset( $states['EG'][ $code ] ) ) {
		$states['EG'][ $code ] = $label;
		return $states;
	}

	$new = array();
	foreach ( $states['EG'] as $key => $name ) {
		$new[ $key ] = $name;
		if ( 'EGALX' === $key ) {
			$new[ $code ] = $label;
		}
	}
	if ( ! isset( $new[ $code ] ) ) {
		$new[ $code ] = $label;
	}
	$states['EG'] = $new;

	return $states;
}

/**
 * Remove leftover optional منطقة text fields from earlier UX.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
add_filter( 'woocommerce_checkout_fields', 'grn_west_alex_remove_district_fields', 100 );
function grn_west_alex_remove_district_fields( $fields ) {
	if ( isset( $fields['billing']['billing_district'] ) ) {
		unset( $fields['billing']['billing_district'] );
	}
	if ( isset( $fields['shipping']['shipping_district'] ) ) {
		unset( $fields['shipping']['shipping_district'] );
	}
	return $fields;
}

/**
 * Hide any lingering .grn-district-field markup from cache/theme.
 */
add_action( 'wp_head', 'grn_west_alex_hide_district_css', 50 );
function grn_west_alex_hide_district_css() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	echo '<style id="grn-west-alex-hide-district">.grn-district-field,#billing_district_field,#shipping_district_field{display:none!important;}</style>';
}

/**
 * Remap EGALX_WEST → EGALX for zone matching; keep a package flag for price override.
 * Order still stores EGALX_WEST on the customer/order address.
 *
 * @param array $packages Cart packages.
 * @return array
 */
add_filter( 'woocommerce_cart_shipping_packages', 'grn_west_alex_remap_packages', 20 );
function grn_west_alex_remap_packages( $packages ) {
	foreach ( $packages as $key => $package ) {
		$state = isset( $package['destination']['state'] ) ? (string) $package['destination']['state'] : '';
		if ( GRN_WEST_ALEX_STATE === $state ) {
			$packages[ $key ]['destination']['state'] = 'EGALX';
			$packages[ $key ]['grn_west_alex']          = true;
		}
	}
	return $packages;
}

/**
 * When EGALX_WEST is selected, replace Alexandria flat_rate with CSF west price.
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

	$is_west = ! empty( $package['grn_west_alex'] );
	$state   = isset( $package['destination']['state'] ) ? (string) $package['destination']['state'] : '';
	if ( ! $is_west && GRN_WEST_ALEX_STATE !== $state ) {
		return $rates;
	}

	$override = grn_west_alex_get_west_price();

	foreach ( $rates as $rate_id => $rate ) {
		if ( ! $rate instanceof WC_Shipping_Rate ) {
			continue;
		}
		if ( 'flat_rate' !== $rate->get_method_id() ) {
			continue;
		}
		$rate->set_cost( $override );
		$rate->set_taxes( array() );
		$rates[ $rate_id ] = $rate;
	}

	return $rates;
}

/**
 * Admin note on orders shipped to West Alex state.
 *
 * @param WC_Order $order Order.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'grn_west_alex_admin_order_note', 20 );
function grn_west_alex_admin_order_note( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$state = $order->get_billing_state();
	if ( GRN_WEST_ALEX_STATE !== $state ) {
		$state = $order->get_shipping_state();
	}
	if ( GRN_WEST_ALEX_STATE === $state ) {
		echo '<p><strong>شحن غرب الإسكندرية:</strong> ' . esc_html( (string) grn_west_alex_get_west_price() ) . ' EGP</p>';
	}
}

/**
 * Verification REST: GET /wp-json/grn/v1/west-alex-shipping?state=EGALX_WEST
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
				'state' => array(
					'type'              => 'string',
					'default'           => GRN_WEST_ALEX_STATE,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}

/**
 * REST callback.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function grn_west_alex_calc_response( $request ) {
	$state = $request->get_param( 'state' );
	if ( ! is_string( $state ) || '' === $state ) {
		$state = GRN_WEST_ALEX_STATE;
	}
	return rest_ensure_response( grn_west_alex_calc_response_data( $state ) );
}

/**
 * Shared calc payload for a given EG state code.
 *
 * @param string $state State code (EGALX or EGALX_WEST).
 * @return array
 */
function grn_west_alex_calc_response_data( $state ) {
	if ( ! function_exists( 'WC' ) ) {
		return array( 'error' => 'WooCommerce missing' );
	}

	if ( null === WC()->session ) {
		WC()->initialize_session();
	}
	if ( null === WC()->cart ) {
		WC()->initialize_cart();
	}

	WC()->customer->set_shipping_country( 'EG' );
	WC()->customer->set_shipping_state( $state );
	WC()->customer->set_billing_country( 'EG' );
	WC()->customer->set_billing_state( $state );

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
			if ( $product->needs_shipping() || false === $product->is_virtual() ) {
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

	// get_shipping_packages() already remaps EGALX_WEST → EGALX + grn_west_alex flag.
	$packages = WC()->cart->get_shipping_packages();
	foreach ( $packages as $key => $package ) {
		$packages[ $key ]['destination']['country'] = 'EG';
		if ( GRN_WEST_ALEX_STATE === $state ) {
			$packages[ $key ]['destination']['state'] = 'EGALX';
			$packages[ $key ]['grn_west_alex']          = true;
		} else {
			$packages[ $key ]['destination']['state'] = $state;
			unset( $packages[ $key ]['grn_west_alex'] );
		}
	}
	$calculated = WC()->shipping()->calculate_shipping( $packages );
	$out_rates  = array();
	foreach ( $calculated as $package ) {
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

	return array(
		'success'      => true,
		'state'        => $state,
		'west_price'   => grn_west_alex_get_west_price(),
		'csf_rows'     => grn_west_alex_get_district_rows(),
		'rates'        => $out_rates,
	);
}

/**
 * Register CSF group (price source for EGALX_WEST). Kept for admin config.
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

	CSF::createSection(
		'_prowpsite_options',
		array(
			'title'  => 'شحن مناطق غرب الإسكندرية',
			'icon'   => 'fas fa-shipping-fast',
			'fields' => array(
				array(
					'type'    => 'subheading',
					'content' => 'عند اختيار المحافظة «الإسكندرية - غرب» في الدفع، يُطبَّق سعر الشحن من أول صف مفعّل أدناه (عادة 120 ج.م). «الإسكندرية» العادية تبقى على سعر المنطقة 60.',
				),
				array(
					'id'           => 'alex_district_shipping',
					'type'         => 'group',
					'title'        => 'سعر شحن غرب الإسكندرية (CSF)',
					'button_title' => 'إضافة صف',
					'fields'       => array(
						array(
							'id'    => 'district',
							'type'  => 'text',
							'title' => 'ملاحظة / اسم منطقة (مرجع إداري)',
						),
						array(
							'id'      => 'price',
							'type'    => 'number',
							'title'   => 'سعر الشحن (ج.م)',
							'unit'    => 'EGP',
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
