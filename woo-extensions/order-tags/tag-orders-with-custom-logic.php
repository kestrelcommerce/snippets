<?php // only copy if needed!

/**
 * Order Tags for WooCommerce: tag orders with your own logic, for rules the tag settings can't express.
 *
 * Runs when an order moves to Processing, On hold or Completed, whichever checkout, admin screen or API created it.
 * Adding a tag the order already has does nothing, so it's safe to run more than once.
 *
 * Create each tag under WooCommerce > Order Tags first, then use its Unique reference below.
 * A tag's Set tag exclusions still apply: when they match the order, the tag isn't added.
 */
add_action( 'woocommerce_order_status_changed', function( $order_id, $from, $to, $order ) {

	if ( ! in_array( $to, [ 'processing', 'on-hold', 'completed' ], true ) || ! function_exists( 'wcot_order_tags_set_order_tag' ) ) {
		return;
	}

	// Example 1: tag orders from any of these customers, guests included. Write the addresses in lowercase.
	$emails = [ 'buyer@example.com', 'orders@example.org' ];

	if ( in_array( strtolower( $order->get_billing_email() ), $emails, true ) ) {
		kwp_tag_order( $order_id, 'priority-customer' );
	}

	// Example 2: tag orders going to any of these countries with a total over 200.
	$country = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();

	if ( in_array( $country, [ 'AU', 'NZ', 'JP' ], true ) && (float) $order->get_total() > 200 ) {
		kwp_tag_order( $order_id, 'customs-check' );
	}
}, 10, 4 );

/**
 * Adds the tag with this Unique reference to an order.
 *
 * @param int    $order_id the order ID.
 * @param string $slug     the tag's Unique reference.
 */
function kwp_tag_order( $order_id, $slug ) {

	$tag = get_term_by( 'slug', $slug, 'wcot_order_tag' );

	if ( $tag ) {
		wcot_order_tags_set_order_tag( $order_id, $tag->term_id );
	}
}
