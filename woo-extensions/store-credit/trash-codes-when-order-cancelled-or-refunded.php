<?php // only copy if needed!

/**
 * Store Credit for WooCommerce: move the codes an order bought to the Trash when that order is
 * cancelled or fully refunded, and keep them there. Partial refunds do nothing.
 *
 * Cancelling or refunding an order that SPENT one of those codes still returns the credit to the
 * code's balance, but the code goes back to the Trash.
 *
 * Orders already cancelled or refunded before you add this aren't touched: trash their codes under Marketing > Coupons.
 * To give a code back, move the order that bought it to Processing or Completed, then restore the code from the coupon Trash.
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
 * When an order that SPENT a code changes status, Store Credit can return the credit and take the
 * code out of the Trash. This runs right after that and puts a cancelled code back in the Trash.
 */
add_action( 'woocommerce_order_status_changed', 'kestrel_retrash_cancelled_store_credit', 20, 4 );

function kestrel_retrash_cancelled_store_credit( $order_id, $from, $to, $order ) {
	foreach ( $order->get_coupon_codes() as $code ) {
		$coupon_id = wc_get_coupon_id_by_code( $code );

		if ( ! $coupon_id ) {
			continue; // Still in the Trash, or deleted.
		}

		$bought_in = (int) get_post_meta( $coupon_id, '_kestrel_bought_in_order', true );

		if ( ! $bought_in ) {
			continue; // Not a code from a cancelled or refunded purchase.
		}

		$purchase = wc_get_order( $bought_in );

		if ( $purchase && $purchase->is_paid() ) {
			continue; // The purchase was reinstated.
		}

		$coupon  = new WC_Coupon( $coupon_id );
		$balance = wc_price( $coupon->get_amount(), array( 'currency' => $order->get_currency() ) );

		if ( wp_trash_post( $coupon_id ) ) {
			$order->add_order_note(
				sprintf(
					'Store credit code %1$s put back in the Trash because order #%2$d, which bought it, is not paid. Balance kept on the code: %3$s.',
					$code,
					$bought_in,
					html_entity_decode( wp_strip_all_tags( $balance ) )
				)
			);
		}
	}
}

/**
 * Backstop: refuse the code at checkout while the order that bought it is not paid, however it
 * got out of the Trash (for example, restored by hand).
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
