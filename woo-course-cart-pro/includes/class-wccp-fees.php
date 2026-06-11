<?php
/**
 * Fee and order meta integration.
 *
 * @package WooCourseCartPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCP_Fees {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_cart_adjustments' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_meta' ), 20, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'render_order_meta' ) );
	}

	/**
	 * Apply state filing fees and bundle discount to the WooCommerce cart totals.
	 *
	 * @param WC_Cart $cart Cart object.
	 * @return void
	 */
	public function apply_cart_adjustments( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! $cart instanceof WC_Cart ) {
			return;
		}

		$summary         = WCCP_Plugin::get_cart_summary( $cart, false );
		$state_fee_total = isset( $summary['state_filing_fees'] ) ? (float) $summary['state_filing_fees'] : 0.0;
		$bundle_discount = isset( $summary['bundle_discount'] ) ? (float) $summary['bundle_discount'] : 0.0;

		if ( $state_fee_total > 0 ) {
			$cart->add_fee( WCCP_Plugin::get_fee_label(), $state_fee_total, false );
		}

		if ( $bundle_discount > 0 ) {
			$bundle_discount = min( $bundle_discount, (float) $cart->get_cart_contents_total() );
			$cart->add_fee( WCCP_Plugin::get_bundle_discount_label(), $bundle_discount * -1, false );
		}
	}

	/**
	 * Persist state filing fees in order meta.
	 *
	 * @param WC_Order $order Order object.
	 * @param array<string,mixed> $data Posted checkout data.
	 * @return void
	 */
	public function save_order_meta( $order, $data ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$total_fee = 0.0;

		foreach ( $order->get_items( 'fee' ) as $fee_item ) {
			if ( WCCP_Plugin::get_fee_label() === $fee_item->get_name() ) {
				$total_fee += (float) $fee_item->get_total();
			}
		}

		$order->update_meta_data( '_wccp_state_filing_fees', $total_fee );
	}

	/**
	 * Show saved state filing fees in admin order details.
	 *
	 * @param WC_Order $order Order object.
	 * @return void
	 */
	public function render_order_meta( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$stored_fee = $order->get_meta( '_wccp_state_filing_fees', true );

		if ( '' === $stored_fee || null === $stored_fee ) {
			return;
		}
		?>
		<div class="order_data_column">
			<h4><?php echo esc_html__( 'Woo Course Cart Pro', 'woo-course-cart-pro' ); ?></h4>
			<p>
				<strong><?php echo esc_html( WCCP_Plugin::get_fee_label() ); ?>:</strong>
				<?php echo wp_kses_post( wc_price( (float) $stored_fee, array( 'currency' => $order->get_currency() ) ) ); ?>
			</p>
		</div>
		<?php
	}
}
