<?php // only copy if needed!

/**
 * Store Credit for WooCommerce: move the codes an order bought to the Trash when that order is
 * cancelled or fully refunded. Partial refunds do nothing.
 *
 * Orders already cancelled or refunded before you add this aren't touched: trash their codes under Marketing > Coupons.
 * To give a code back, move the order to Processing or Completed, then restore the code from the coupon Trash.
 */
add_action( 'woocommerce_order_status_cancelled', 'kestrel_trash_bought_store_credit', 20 );
add_action( 'woocommerce_order_status_refunded', 'kestrel_trash_bought_store_credit', 20 );

function kestrel_trash_bought_store_credit( $order_id ) {
	$order = wc_get_order( $order_id );

	if ( ! $order ) {
		return;
	}

	foreach ( $order->get_items() as $item ) {
		$codes = $item->get_meta( '_store_credit_coupons' );

		if ( ! $codes ) {
			continue; // Not a store credit purchase, or no code was created.
		}

		if ( ! is_array( $codes ) ) {
			$codes = explode( ',', $codes );
		}

		foreach ( $codes as $code ) {
			$code      = trim( $code );
			$coupon_id = wc_get_coupon_id_by_code( $code );

			if ( ! $coupon_id ) {
				// A fully spent card may already be in the Trash. Mark it too.
				$trashed   = get_posts(
					array(
						'post_type'   => 'shop_coupon',
						'post_status' => 'trash',
						'title'       => $code,
						'fields'      => 'ids',
						'numberposts' => 1,
					)
				);
				$coupon_id = $trashed ? $trashed[0] : 0;
			}

			if ( ! $coupon_id ) {
				continue; // Permanently deleted.
			}

			// Remember which order bought it, so it stays refused if anything restores it.
			update_post_meta( $coupon_id, '_kestrel_bought_in_order', $order->get_id() );

			if ( 'trash' === get_post_status( $coupon_id ) ) {
				continue;
			}

			$coupon  = new WC_Coupon( $coupon_id );
			$balance = wc_price( $coupon->get_amount(), array( 'currency' => $order->get_currency() ) );

			if ( wp_trash_post( $coupon_id ) ) {
				$order->add_order_note(
					sprintf(
						'Store credit code %1$s moved to the Trash. Unused balance at that moment: %2$s.',
						$code,
						html_entity_decode( wp_strip_all_tags( $balance ) )
					)
				);
			}
		}
	}
}

/**
 * Cancelling or refunding an order that SPENT a card gives the credit back and takes
 * the card out of the Trash. Keep refusing it while the order that bought it is unpaid.
 */
add_filter( 'woocommerce_coupon_is_valid', 'kestrel_refuse_cancelled_store_credit', 20, 2 );

function kestrel_refuse_cancelled_store_credit( $valid, $coupon ) {
	$order_id = (int) $coupon->get_meta( '_kestrel_bought_in_order' );

	if ( ! $order_id ) {
		return $valid;
	}

	$order = wc_get_order( $order_id );

	return ( $order && $order->is_paid() ) ? $valid : false;
}
