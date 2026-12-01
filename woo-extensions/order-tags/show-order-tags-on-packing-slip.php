<?php // only copy if needed!

/**
 * Order Tags for WooCommerce: show an order's tags on its packing slip from PDF Invoices & Packing Slips for WooCommerce.
 *
 * Adds a "Tags" row at the end of the order details in the Simple template. Orders with no tags get no row.
 * To show them on the invoice too, remove the packing-slip check.
 */
add_action( 'wpo_wcpdf_after_order_data', function( $document_type, $order ) {

	if ( 'packing-slip' !== $document_type || ! function_exists( 'wcot_order_tags_get_order_tags' ) ) {
		return;
	}

	$tags = wcot_order_tags_get_order_tags( $order->get_id() );

	if ( empty( $tags ) || is_wp_error( $tags ) ) {
		return;
	}

	?>
	<tr class="order-tags">
		<th>Tags:</th>
		<td><?php echo esc_html( implode( ', ', wp_list_pluck( $tags, 'name' ) ) ); ?></td>
	</tr>
	<?php
}, 10, 2 );
