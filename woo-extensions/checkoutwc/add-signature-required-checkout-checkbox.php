<?php // Only copy this line if needed!

/**
 * CheckoutWC - Add a "signature required" checkbox to the checkout
 *
 * Adds an optional "Signature required on delivery" checkbox after the order
 * notes area on the CheckoutWC payment step, saves the answer on the order,
 * and shows it on the order screen.
 *
 * The checkbox appears whether or not the order notes field itself is turned
 * on: CheckoutWC runs the woocommerce_after_order_notes action either way.
 *
 * CheckoutWC 11.4.0 and later can add a checkbox like this without code (Plus
 * plan or higher): open CheckoutWC > Checkout Editor > Slots, choose a slot,
 * and add a custom field of type Checkbox.
 *
 * Saves with the WooCommerce order object, so it works with high-performance
 * order storage (HPOS) as well as the legacy posts storage.
 *
 * Written against CheckoutWC 11.4.0. Requires PHP 7.4 or later.
 *
 * @see https://www.checkoutwc.com/documentation/how-to-add-a-custom-field/
 */

/**
 * Output the checkbox.
 */
add_action( 'woocommerce_after_order_notes', function ( $checkout ) {
	woocommerce_form_field(
		'kwp_signature_required',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Signature required on delivery', 'kwp-snippets' ),
			'columns' => 12, // CheckoutWC field width, out of 12.
		),
		$checkout->get_value( 'kwp_signature_required' )
	);
} );

/**
 * Save the answer on the order. WooCommerce has already checked the checkout
 * nonce by the time this action runs.
 */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$checked = ! empty( $_POST['kwp_signature_required'] );

	$order->update_meta_data( '_kwp_signature_required', $checked ? 'yes' : 'no' );
} );

/**
 * Show the answer on the order screen, under the billing address.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	$value = $order->get_meta( '_kwp_signature_required' );

	if ( '' === $value ) {
		return; // Order placed before the snippet was added.
	}

	echo '<p><strong>' . esc_html__( 'Signature required', 'kwp-snippets' ) . ':</strong> '
		. ( 'yes' === $value ? esc_html__( 'Yes', 'kwp-snippets' ) : esc_html__( 'No', 'kwp-snippets' ) )
		. '</p>';
} );
