<?php // Only copy this line if needed!

/**
 * CheckoutWC - Add a required checkbox to the checkout
 *
 * Adds a checkbox the customer must tick before placing the order, just after
 * the terms and conditions, and blocks the order with an error if it isn't
 * ticked. Records on the order that it was accepted. Change the label to your
 * own wording, for example agreement to a rental or age policy.
 *
 * If the Order Review Step is on, the terms and conditions (and so this
 * checkbox) are on the review step rather than the payment step.
 *
 * CheckoutWC 11.4.0 and later can add a required checkbox without code (Plus
 * plan or higher): open CheckoutWC > Checkout Editor > Slots, add a custom
 * field of type Checkbox and tick Required.
 *
 * Saves with the WooCommerce order object, so it works with high-performance
 * order storage (HPOS) as well as the legacy posts storage.
 *
 * Written against CheckoutWC 11.4.0. Requires PHP 7.4 or later.
 *
 * @see https://www.checkoutwc.com/documentation/how-to-add-a-custom-field/
 */

/**
 * Output the checkbox. WooCommerce's terms template runs this action, and
 * CheckoutWC loads that template.
 */
add_action( 'woocommerce_checkout_after_terms_and_conditions', function () {
	woocommerce_form_field(
		'kwp_required_checkbox',
		array(
			'type'     => 'checkbox',
			'label'    => __( 'I agree to the rental terms.', 'kwp-snippets' ),
			'required' => true,
			'columns'  => 12, // CheckoutWC field width, out of 12.
		),
		WC()->checkout()->get_value( 'kwp_required_checkbox' )
	);
} );

/**
 * Stop the order if the box isn't ticked.
 */
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( empty( $_POST['kwp_required_checkbox'] ) ) {
		$errors->add( 'kwp_required_checkbox', __( 'Please tick the box to agree to the rental terms.', 'kwp-snippets' ) );
	}
}, 10, 2 );

/**
 * Record the acceptance on the order. WooCommerce has already checked the
 * checkout nonce by the time this action runs.
 */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! empty( $_POST['kwp_required_checkbox'] ) ) {
		$order->update_meta_data( '_kwp_required_checkbox', 'yes' );
	}
} );

/**
 * Show it on the order screen, under the billing address.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	if ( 'yes' === $order->get_meta( '_kwp_required_checkbox' ) ) {
		echo '<p><strong>' . esc_html__( 'Rental terms accepted', 'kwp-snippets' ) . ':</strong> ' . esc_html__( 'Yes', 'kwp-snippets' ) . '</p>';
	}
} );
