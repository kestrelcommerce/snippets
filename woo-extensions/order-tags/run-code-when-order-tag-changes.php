<?php // only copy if needed!

/**
 * Order Tags for WooCommerce: run your own code when a tag is added to or removed from an order.
 *
 * Order Tags stores tags as terms in the `wcot_order_tag` taxonomy, so WordPress's own term hooks
 * fire whenever an order's tags change: by hand on the order screen, from a bulk action, from the
 * bulk tagging page, from an automatic tagging rule, or from wcot_order_tags_set_order_tag() and
 * wcot_order_tags_remove_order_tag(). Works with High-Performance Order Storage on or off.
 *
 * Example: post to a Slack channel when an order is tagged "Fraud review". Change the tag's
 * Unique reference and the webhook URL, then put your own code in the two functions at the bottom.
 */

// Added tags: WordPress fires this once for each tag newly added to an order, never for a tag it already has.
add_action( 'added_term_relationship', function( $object_id, $tt_id, $taxonomy ) {

	if ( 'wcot_order_tag' !== $taxonomy ) {
		return;
	}

	$tag = get_term_by( 'term_taxonomy_id', (int) $tt_id, 'wcot_order_tag' );

	if ( $tag ) {
		kwp_order_tag_added( (int) $object_id, $tag );
	}
}, 10, 3 );

// Removed tags: WordPress fires these even when asked to remove a tag the order doesn't have, as the
// orders list's Remove order tag action and the bulk tagging page do, so note the order's tags first.
add_action( 'delete_term_relationships', function( $object_id, $tt_ids, $taxonomy ) {

	if ( 'wcot_order_tag' === $taxonomy ) {
		$had = wp_get_object_terms( $object_id, 'wcot_order_tag', [ 'fields' => 'tt_ids' ] );

		$GLOBALS['kwp_order_tags_before_removal'][ $object_id ] = is_array( $had ) ? array_map( 'intval', $had ) : [];
	}
}, 10, 3 );

add_action( 'deleted_term_relationships', function( $object_id, $tt_ids, $taxonomy ) {

	if ( 'wcot_order_tag' !== $taxonomy ) {
		return;
	}

	$had = isset( $GLOBALS['kwp_order_tags_before_removal'][ $object_id ] ) ? $GLOBALS['kwp_order_tags_before_removal'][ $object_id ] : [];

	foreach ( (array) $tt_ids as $tt_id ) {
		if ( ! in_array( (int) $tt_id, $had, true ) ) {
			continue;
		}

		$tag = get_term_by( 'term_taxonomy_id', (int) $tt_id, 'wcot_order_tag' );

		if ( $tag ) {
			kwp_order_tag_removed( (int) $object_id, $tag );
		}
	}
}, 10, 3 );

/**
 * Runs once for each tag added to an order.
 *
 * @param int     $order_id the order ID.
 * @param WP_Term $tag      the tag; $tag->slug is its Unique reference, $tag->name its name.
 *
 * Use $tag here rather than the order's _wcot_order_tags meta: Order Tags updates that meta just after this runs.
 */
function kwp_order_tag_added( $order_id, $tag ) {

	if ( 'fraud-review' !== $tag->slug ) {
		return;
	}

	$order = wc_get_order( $order_id );

	if ( ! $order ) {
		return;
	}

	wp_remote_post( 'https://hooks.slack.com/services/YOUR/WEBHOOK/URL', [
		'headers' => [ 'Content-Type' => 'application/json' ],
		'body'    => wp_json_encode( [
			'text' => sprintf( 'Order #%1$s was tagged %2$s: %3$s', $order->get_order_number(), $tag->name, $order->get_edit_order_url() ),
		] ),
		'timeout' => 5,
	] );
}

/**
 * Runs once for each tag removed from an order.
 *
 * @param int     $order_id the order ID.
 * @param WP_Term $tag      the tag that was removed.
 */
function kwp_order_tag_removed( $order_id, $tag ) {

	// Your code here, for example: if ( 'fraud-review' === $tag->slug ) { ... }
}
