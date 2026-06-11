<?php
/**
 * Cart customization logic.
 *
 * @package WooCourseCartPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCP_Cart {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'body_class', array( $this, 'add_body_class' ) );
		add_action( 'woocommerce_before_cart', array( $this, 'render_custom_cart' ), 5 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_cart_item' ), 10, 6 );
		add_action( 'template_redirect', array( $this, 'handle_empty_cart_request' ) );
	}

	/**
	 * Enqueue frontend assets on the cart page.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}

		wp_enqueue_style(
			'wccp-frontend',
			WCCP_URL . 'assets/css/frontend.css',
			array(),
			WCCP_VERSION
		);

		$custom_css = WCCP_Plugin::scope_custom_css( WCCP_Plugin::get_setting( 'custom_css' ) );

		if ( '' !== $custom_css ) {
			wp_add_inline_style( 'wccp-frontend', $custom_css );
		}

		wp_enqueue_script(
			'wccp-frontend',
			WCCP_URL . 'assets/js/frontend.js',
			array(),
			WCCP_VERSION,
			true
		);
	}

	/**
	 * Add cart page body class for native cart hiding.
	 *
	 * @param array<int,string> $classes Body classes.
	 * @return array<int,string>
	 */
	public function add_body_class( $classes ) {
		if ( function_exists( 'is_cart' ) && is_cart() && WC()->cart && ! WC()->cart->is_empty() ) {
			$classes[] = 'wccp-cart-active';
		}

		return $classes;
	}

	/**
	 * Render the custom cart UI before the native cart form.
	 *
	 * @return void
	 */
	public function render_custom_cart() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		WC()->cart->calculate_totals();

		$summary         = WCCP_Plugin::get_cart_summary();
		$cart_items      = WC()->cart->get_cart();
		$fee_label       = WCCP_Plugin::get_fee_label();
		$discount_label  = WCCP_Plugin::get_bundle_discount_label();
		$show_product_image  = ! empty( WCCP_Plugin::get_setting( 'show_product_image' ) );
		$show_price_subtotal  = ! empty( WCCP_Plugin::get_setting( 'show_price_subtotal' ) );
		$show_bundle_target   = ! empty( WCCP_Plugin::get_setting( 'show_bundle_target' ) );
		$show_bundle_discount = ! empty( WCCP_Plugin::get_setting( 'show_bundle_discount' ) );
		$courses_heading = WCCP_Plugin::get_courses_heading();
		$shop_url        = WCCP_Plugin::get_add_courses_url();
		$checkout_url    = wc_get_checkout_url();
		$empty_cart_url  = wp_nonce_url( add_query_arg( 'wccp-empty-cart', '1', wc_get_cart_url() ), 'wccp_empty_cart' );
		?>
		<div class="wccp-cart-wrapper">
			<div class="wccp-cart-card">
				<div class="wccp-cart-heading">
					<h2><?php echo esc_html( $courses_heading ); ?></h2>
				</div>

				<div class="wccp-table-scroll">
					<table class="wccp-products-table">
						<thead>
							<tr>
								<?php if ( $show_product_image ) : ?>
									<th scope="col" class="wccp-image-column-heading">
										<span class="screen-reader-text"><?php echo esc_html__( 'Product image', 'woo-course-cart-pro' ); ?></span>
									</th>
								<?php endif; ?>
								<th scope="col"><?php echo esc_html__( 'Course Name', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Type', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Hours', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Price', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'State Fee', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Sub Total', 'woo-course-cart-pro' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Action', 'woo-course-cart-pro' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $summary['items'] as $item ) : ?>
								<?php $cart_item = isset( $cart_items[ $item['cart_item_key'] ] ) ? $cart_items[ $item['cart_item_key'] ] : array(); ?>
								<tr>
									<?php if ( $show_product_image ) : ?>
										<td data-label="" class="wccp-course-image-cell">
											<?php if ( ! empty( $item['product_url'] ) ) : ?>
												<a class="wccp-course-image-link" href="<?php echo esc_url( $item['product_url'] ); ?>">
													<?php echo wp_kses_post( $item['thumbnail_html'] ); ?>
												</a>
											<?php else : ?>
												<?php echo wp_kses_post( $item['thumbnail_html'] ); ?>
											<?php endif; ?>
										</td>
									<?php endif; ?>
									<td data-label="<?php echo esc_attr__( 'Course Name', 'woo-course-cart-pro' ); ?>">
										<?php if ( ! empty( $item['product_url'] ) ) : ?>
											<a class="wccp-course-link" href="<?php echo esc_url( $item['product_url'] ); ?>">
												<?php echo esc_html( $item['name'] ); ?>
											</a>
										<?php else : ?>
											<?php echo esc_html( $item['name'] ); ?>
										<?php endif; ?>
									</td>
									<td data-label="<?php echo esc_attr__( 'Type', 'woo-course-cart-pro' ); ?>"><?php echo esc_html( $item['type'] ? $item['type'] : __( 'N/A', 'woo-course-cart-pro' ) ); ?></td>
									<td data-label="<?php echo esc_attr__( 'Hours', 'woo-course-cart-pro' ); ?>"><?php echo esc_html( WCCP_Plugin::format_hours_display( $item['total_hours'], $item['hours_per_item'], $item['quantity'] ) ); ?></td>
									<td data-label="<?php echo esc_attr__( 'Price', 'woo-course-cart-pro' ); ?>"><?php echo wp_kses_post( WCCP_Plugin::format_price_display( $item['price_total'], $item['quantity'], $cart_item ) ); ?></td>
									<td data-label="<?php echo esc_attr__( 'State Fee', 'woo-course-cart-pro' ); ?>"><?php echo wp_kses_post( wc_price( $item['state_fee_total'] ) ); ?></td>
									<td data-label="<?php echo esc_attr__( 'Sub Total', 'woo-course-cart-pro' ); ?>"><?php echo wp_kses_post( wc_price( $item['line_total'] ) ); ?></td>
									<td data-label="<?php echo esc_attr__( 'Action', 'woo-course-cart-pro' ); ?>">
										<a
											class="wccp-remove-item"
											href="<?php echo esc_url( $item['remove_url'] ); ?>"
											aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s from cart', 'woo-course-cart-pro' ), $item['name'] ) ); ?>"
										>
											<span class="screen-reader-text"><?php echo esc_html__( 'Remove item', 'woo-course-cart-pro' ); ?></span>
											<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
												<path d="M9 3h6l1 2h4v2H4V5h4l1-2Zm1 6h2v8h-2V9Zm4 0h2v8h-2V9ZM7 9h2v8H7V9Zm-1 12a2 2 0 0 1-2-2V8h16v11a2 2 0 0 1-2 2H6Z"></path>
											</svg>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="wccp-cart-card wccp-cart-card-totals">
				<div class="wccp-cart-heading">
					<h2><?php echo esc_html__( 'Total', 'woo-course-cart-pro' ); ?></h2>
				</div>

				<table class="wccp-totals-table">
					<tbody>
						<?php if ( $show_price_subtotal ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html__( 'Price Sub Total', 'woo-course-cart-pro' ); ?></th>
								<td><?php echo wp_kses_post( wc_price( $summary['course_subtotal'] ) ); ?></td>
							</tr>
						<?php endif; ?>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Total Hours', 'woo-course-cart-pro' ); ?></th>
							<td><?php echo esc_html( absint( round( $summary['total_hours'] ) ) ); ?></td>
						</tr>
						<?php if ( $show_bundle_target && ! empty( $summary['bundle_hours_label'] ) && $summary['bundle_target_price'] > 0 ) : ?>
							<tr>
								<th scope="row">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: bundle hour range. */
											__( 'Sub Total (%s) hrs', 'woo-course-cart-pro' ),
											$summary['bundle_hours_label']
										)
									);
									?>
								</th>
								<td><?php echo wp_kses_post( wc_price( $summary['bundle_target_price'] ) ); ?></td>
							</tr>
						<?php endif; ?>
						<tr>
							<th scope="row"><?php echo esc_html( $fee_label ); ?></th>
							<td><?php echo wp_kses_post( wc_price( $summary['state_filing_fees'] ) ); ?></td>
						</tr>
						<?php if ( $show_bundle_discount && ! empty( $summary['bundle_discount'] ) ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $discount_label ); ?></th>
								<td>-<?php echo wp_kses_post( wc_price( $summary['bundle_discount'] ) ); ?></td>
							</tr>
						<?php endif; ?>
						<tr class="wccp-grand-total-row">
							<th scope="row"><?php echo esc_html__( 'Grand Total', 'woo-course-cart-pro' ); ?></th>
							<td><?php echo wp_kses_post( $summary['grand_total_html'] ); ?></td>
						</tr>
					</tbody>
				</table>

				<div class="wccp-cart-actions">
					<a class="wccp-cart-button wccp-cart-button-secondary" href="<?php echo esc_url( $shop_url ); ?>">
						<span class="wccp-button-icon" aria-hidden="true">+</span>
						<?php echo esc_html__( 'Add Courses', 'woo-course-cart-pro' ); ?>
					</a>
					<a
						class="wccp-empty-cart-link"
						href="<?php echo esc_url( $empty_cart_url ); ?>"
						aria-label="<?php echo esc_attr__( 'Empty cart', 'woo-course-cart-pro' ); ?>"
						title="<?php echo esc_attr__( 'Empty cart', 'woo-course-cart-pro' ); ?>"
					>
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<path d="M9 3h6l1 2h4v2H4V5h4l1-2Zm1 6h2v8h-2V9Zm4 0h2v8h-2V9ZM7 9h2v8H7V9Zm-1 12a2 2 0 0 1-2-2V8h16v11a2 2 0 0 1-2 2H6Z"></path>
						</svg>
						<span><?php echo esc_html__( 'Empty Cart', 'woo-course-cart-pro' ); ?></span>
					</a>
					<a class="wccp-cart-button wccp-cart-button-primary" href="<?php echo esc_url( $checkout_url ); ?>">
						<?php echo esc_html__( 'Proceed to Checkout', 'woo-course-cart-pro' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Empty the cart from the custom action button.
	 *
	 * @return void
	 */
	public function handle_empty_cart_request() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
			return;
		}

		if ( empty( $_GET['wccp-empty-cart'] ) ) {
			return;
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wccp_empty_cart' ) ) {
			return;
		}

		if ( WC()->cart ) {
			WC()->cart->empty_cart();
			wc_add_notice( __( 'Your cart has been emptied.', 'woo-course-cart-pro' ), 'success' );
		}

		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	/**
	 * Validate cart rules before adding a product.
	 *
	 * @param bool               $passed Whether validation passed.
	 * @param int                $product_id Product ID.
	 * @param int                $quantity Quantity.
	 * @param int                $variation_id Variation ID.
	 * @param array<string,mixed> $variations Variation attributes.
	 * @param array<string,mixed> $cart_item_data Cart item data.
	 * @return bool
	 */
	public function validate_cart_item( $passed, $product_id, $quantity, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		if ( ! $passed || ! WC()->cart ) {
			return $passed;
		}

		if ( ! empty( WCCP_Plugin::get_setting( 'enable_add_once' ) ) && $this->product_exists_in_cart( $product_id, $variation_id ) ) {
			wc_add_notice( __( 'This course is already in your cart.', 'woo-course-cart-pro' ), 'notice' );
			return false;
		}

		if ( ! empty( WCCP_Plugin::get_setting( 'enable_strict_state' ) ) && ! $this->passes_strict_state_validation( $product_id, $variation_id ) ) {
			wc_add_notice( __( 'You can only add courses from the same state.', 'woo-course-cart-pro' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Check whether the target product already exists in the cart.
	 *
	 * @param int $product_id Product ID.
	 * @param int $variation_id Variation ID.
	 * @return bool
	 */
	private function product_exists_in_cart( $product_id, $variation_id ) {
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$current_product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
			$current_variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

			if ( $variation_id > 0 && $current_variation_id === $variation_id ) {
				return true;
			}

			if ( $current_product_id === (int) $product_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Validate whether the new product matches the cart state.
	 *
	 * @param int $product_id Product ID.
	 * @param int $variation_id Variation ID.
	 * @return bool
	 */
	private function passes_strict_state_validation( $product_id, $variation_id ) {
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );

		if ( ! $product ) {
			return true;
		}

		$target_state = WCCP_Plugin::get_product_state( $product );

		if ( '' === $target_state ) {
			return true;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
				continue;
			}

			$existing_state = WCCP_Plugin::get_product_state( $cart_item['data'] );

			if ( '' !== $existing_state && $existing_state !== $target_state ) {
				return false;
			}
		}

		return true;
	}
}
