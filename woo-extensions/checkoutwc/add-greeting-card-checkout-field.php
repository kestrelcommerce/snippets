<?php // Only copy this line if needed!

/**
 * CheckoutWC - Add a greeting card message field to the checkout
 *
 * Adds an optional "Greeting card message" text area just above the terms and
 * conditions on the CheckoutWC checkout, saves what the customer types on the
 * order, and shows it on the order screen and in order emails.
 *
 * CheckoutWC 11.4.0 and later can add a field like this without code (Plus
 * plan or higher for a text area): open CheckoutWC > Checkout Editor > Slots,
 * choose a slot, and add a custom field of type Text area. Use this snippet
 * when you'd rather manage the field in code.
 *
 * Saves with the WooCommerce order object, so it works with high-performance
 * order storage (HPOS) as well as the legacy posts storage.
 *
 * Written against CheckoutWC 11.4.0. Requires PHP 7.4 or later.
 *
 * @see https://www.checkoutwc.com/documentation/how-to-add-a-custom-field/
 */

/**
 * Output the field. cfw_checkout_before_payment_method_terms_checkbox runs just
 * above the terms and conditions on the CheckoutWC checkout.
 */
add_action( 'cfw_checkout_before_payment_method_terms_checkbox', function () {
	woocommerce_form_field(
		'kwp_greeting_card',
		array(
			'type'        => 'textarea',
			'label'       => __( 'Greeting card message', 'kwp-snippets' ),
			'placeholder' => __( 'Greeting card message', 'kwp-snippets' ),
			'required'    => false,
			'columns'     => 12, // CheckoutWC field width, out of 12.
		),
		WC()->checkout()->get_value( 'kwp_greeting_card' )
	);
} );

/**
 * Save the message on the order. WooCommerce has already checked the checkout
 * nonce by the time this action runs.
 */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! empty( $_POST['kwp_greeting_card'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order->update_meta_data( '_kwp_greeting_card', sanitize_textarea_field( wp_unslash( $_POST['kwp_greeting_card'] ) ) );
	}
} );

/**
 * Show the message on the order screen, under the billing address.
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', function ( $order ) {
	$message = $order->get_meta( '_kwp_greeting_card' );

	if ( '' !== $message ) {
		echo '<p><strong>' . esc_html__( 'Greeting card message', 'kwp-snippets' ) . ':</strong><br>' . nl2br( esc_html( $message ) ) . '</p>';
	}
} );

/**
 * Add the message to order emails.
 */
add_filter( 'woocommerce_email_order_meta_fields', function ( $fields, $sent_to_admin, $order ) {
	$message = $order->get_meta( '_kwp_greeting_card' );

	if ( '' !== $message ) {
		$fields['kwp_greeting_card'] = array(
			'label' => __( 'Greeting card message', 'kwp-snippets' ),
			'value' => $message,
		);
	}

	return $fields;
}, 10, 3 );
