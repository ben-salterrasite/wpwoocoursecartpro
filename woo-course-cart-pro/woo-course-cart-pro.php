<?php
/**
 * Plugin Name: Woo Course Cart Pro
 * Plugin URI:  https://salterra.com/
 * Description: Replaces the WooCommerce cart UI with a custom course cart while keeping the native cart flow active in the background.
 * Version:     1.0.7
 * Author:      Salterra - Ben
 * Text Domain: woo-course-cart-pro
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package WooCourseCartPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCCP_VERSION', '1.0.7' );
define( 'WCCP_FILE', __FILE__ );
define( 'WCCP_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCCP_URL', plugin_dir_url( __FILE__ ) );

final class WCCP_Plugin {
	const OPTION_KEY = 'wccp_settings';

	/**
	 * Single plugin instance.
	 *
	 * @var WCCP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return WCCP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();

		add_action( 'plugins_loaded', array( $this, 'init' ) );
		register_activation_hook( WCCP_FILE, array( __CLASS__, 'activate' ) );
	}

	/**
	 * Include plugin classes.
	 *
	 * @return void
	 */
	private function includes() {
		require_once WCCP_PATH . 'includes/class-wccp-settings.php';
		require_once WCCP_PATH . 'includes/class-wccp-cart.php';
		require_once WCCP_PATH . 'includes/class-wccp-fees.php';
	}

	/**
	 * Initialize plugin classes.
	 *
	 * @return void
	 */
	public function init() {
		new WCCP_Settings();

		if ( self::is_woocommerce_active() ) {
			new WCCP_Cart();
			new WCCP_Fees();
		} elseif ( is_admin() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
		}
	}

	/**
	 * Plugin activation routine.
	 *
	 * @return void
	 */
	public static function activate() {
		$settings = wp_parse_args( get_option( self::OPTION_KEY, array() ), self::get_default_settings() );
		update_option( self::OPTION_KEY, $settings );
	}

	/**
	 * Render WooCommerce missing notice.
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="notice notice-warning">
			<p><?php echo esc_html__( 'Woo Course Cart Pro requires WooCommerce to be installed and active.', 'woo-course-cart-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Check whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'courses_heading'        => 'Courses',
			'add_courses_url'        => '',
			'show_product_image'     => 1,
			'state_fee_default'      => 1.5,
			'enable_add_once'        => 1,
			'enable_bundle_discount' => 1,
			'show_price_subtotal'    => 1,
			'show_bundle_discount'   => 1,
			'show_bundle_target'     => 1,
			'enable_strict_state'    => 0,
			'custom_css'             => '',
		);
	}

	/**
	 * Get plugin settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		return wp_parse_args( get_option( self::OPTION_KEY, array() ), self::get_default_settings() );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get_setting( $key ) {
		$settings = self::get_settings();

		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Get the fee label used across cart and order data.
	 *
	 * @return string
	 */
	public static function get_fee_label() {
		return __( 'State Filing Fees', 'woo-course-cart-pro' );
	}

	/**
	 * Get the bundle discount label.
	 *
	 * @return string
	 */
	public static function get_bundle_discount_label() {
		return __( 'Bundle Discount', 'woo-course-cart-pro' );
	}

	/**
	 * Get the bundle hours range label.
	 *
	 * @param float $total_hours Total hours in the cart.
	 * @return string
	 */
	public static function get_bundle_hours_label( $total_hours ) {
		$total_hours = (float) $total_hours;

		if ( $total_hours >= 25 && $total_hours <= 50 ) {
			return '25-50';
		}

		if ( $total_hours >= 18 && $total_hours <= 24 ) {
			return '18-24';
		}

		if ( $total_hours >= 6 && $total_hours <= 17 ) {
			return '6-17';
		}

		return '';
	}

	/**
	 * Get the customizable courses section heading.
	 *
	 * @return string
	 */
	public static function get_courses_heading() {
		$heading = sanitize_text_field( (string) self::get_setting( 'courses_heading' ) );

		if ( '' === $heading ) {
			$heading = 'Courses';
		}

		return $heading;
	}

	/**
	 * Get the configured Add Courses button URL.
	 *
	 * @return string
	 */
	public static function get_add_courses_url() {
		$url = esc_url_raw( (string) self::get_setting( 'add_courses_url' ) );

		if ( ! empty( $url ) ) {
			return $url;
		}

		$url = wc_get_page_permalink( 'shop' );

		if ( ! $url ) {
			$url = get_post_type_archive_link( 'product' );
		}

		if ( ! $url ) {
			$url = home_url( '/' );
		}

		return $url;
	}

	/**
	 * Normalize numeric input.
	 *
	 * @param mixed     $value Input value.
	 * @param float|int $default Default value.
	 * @return float
	 */
	public static function sanitize_numeric_value( $value, $default = 0 ) {
		if ( is_numeric( $value ) ) {
			return (float) $value;
		}

		return (float) $default;
	}

	/**
	 * Get a product meta value with variation fallback.
	 *
	 * @param WC_Product $product Product object.
	 * @param string     $meta_key Meta key.
	 * @return string
	 */
	public static function get_product_meta_value( $product, $meta_key ) {
		$product_ids = array_filter(
			array(
				$product instanceof WC_Product ? $product->get_id() : 0,
				$product instanceof WC_Product ? $product->get_parent_id() : 0,
			)
		);

		foreach ( $product_ids as $product_id ) {
			$value = get_post_meta( $product_id, $meta_key, true );

			if ( '' !== $value && null !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Get product course hours.
	 *
	 * @param WC_Product $product Product object.
	 * @return int
	 */
	public static function get_course_hours( $product ) {
		$hours = self::sanitize_numeric_value( self::get_product_meta_value( $product, 'course_hours' ), 0 );

		return max( 0, (int) round( $hours ) );
	}

	/**
	 * Get product course type.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function get_course_type( $product ) {
		return sanitize_text_field( self::get_product_meta_value( $product, 'course_type' ) );
	}

	/**
	 * Get the state fee rate per hour for a product.
	 *
	 * @param WC_Product $product Product object.
	 * @return float
	 */
	public static function get_state_fee_rate( $product ) {
		$default_rate = self::sanitize_numeric_value( self::get_setting( 'state_fee_default' ), 1.5 );
		$default_rate = $default_rate > 0 ? $default_rate : 1.5;

		$meta_value = self::get_product_meta_value( $product, 'state_fee' );
		$rate       = self::sanitize_numeric_value( $meta_value, $default_rate );

		if ( $rate <= 0 ) {
			return $default_rate;
		}

		return $rate;
	}

	/**
	 * Normalize a state value for comparison.
	 *
	 * @param string $state State value.
	 * @return string
	 */
	public static function normalize_state_value( $state ) {
		$parts = preg_split( '/[,|]/', wp_strip_all_tags( (string) $state ) );
		$value = isset( $parts[0] ) ? trim( $parts[0] ) : '';

		return sanitize_title( $value );
	}

	/**
	 * Get the product state from supported attributes.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function get_product_state( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$product_ids = array_filter(
			array(
				$product->get_id(),
				$product->get_parent_id(),
			)
		);

		foreach ( $product_ids as $product_id ) {
			$current_product = wc_get_product( $product_id );

			if ( ! $current_product ) {
				continue;
			}

			foreach ( array( 'pa_state', 'state' ) as $attribute_name ) {
				$attribute_value = $current_product->get_attribute( $attribute_name );

				if ( ! empty( $attribute_value ) ) {
					return self::normalize_state_value( $attribute_value );
				}

				if ( taxonomy_exists( $attribute_name ) ) {
					$terms = wc_get_product_terms(
						$product_id,
						$attribute_name,
						array(
							'fields' => 'names',
						)
					);

					if ( ! empty( $terms[0] ) ) {
						return self::normalize_state_value( $terms[0] );
					}
				}
			}
		}

		return '';
	}

	/**
	 * Get the line product total before fees.
	 *
	 * @param array<string,mixed> $cart_item Cart item data.
	 * @return float
	 */
	public static function get_line_product_total( $cart_item ) {
		if ( isset( $cart_item['line_subtotal'] ) ) {
			return (float) $cart_item['line_subtotal'];
		}

		if ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) {
			$quantity = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
			$price    = (float) $cart_item['data']->get_price();

			return $price * $quantity;
		}

		return 0.0;
	}

	/**
	 * Get the target bundled course price for the given cart hours.
	 *
	 * @param float $total_hours Total hours in the cart.
	 * @return float
	 */
	public static function get_bundle_target_price( $total_hours ) {
		if ( empty( self::get_setting( 'enable_bundle_discount' ) ) ) {
			return 0.0;
		}

		$total_hours = (float) $total_hours;

		if ( $total_hours >= 25 && $total_hours <= 50 ) {
			return 54.95;
		}

		if ( $total_hours >= 18 && $total_hours <= 24 ) {
			return 44.95;
		}

		if ( $total_hours >= 6 && $total_hours <= 17 ) {
			return 29.95;
		}

		return 0.0;
	}

	/**
	 * Calculate the bundle discount from the course subtotal and cart hours.
	 *
	 * @param float $course_subtotal Course price subtotal before fees.
	 * @param float $total_hours Total hours in the cart.
	 * @return float
	 */
	public static function calculate_bundle_discount_amount( $course_subtotal, $total_hours ) {
		$target_price = self::get_bundle_target_price( $total_hours );

		if ( $target_price <= 0 ) {
			return 0.0;
		}

		$course_subtotal = max( 0, (float) $course_subtotal );

		if ( $course_subtotal <= $target_price ) {
			return 0.0;
		}

		return round( $course_subtotal - $target_price, wc_get_price_decimals() );
	}

	/**
	 * Get a safe product permalink for cart display.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function get_product_permalink( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
			return '';
		}

		return $product->get_permalink();
	}

	/**
	 * Get the product thumbnail HTML for cart display.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function get_product_thumbnail_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$thumbnail = $product->get_image(
			'woocommerce_thumbnail',
			array(
				'class'   => 'wccp-course-image',
				'loading' => 'lazy',
			)
		);

		if ( ! $thumbnail ) {
			$placeholder = wc_placeholder_img_src( 'woocommerce_thumbnail' );

			if ( ! $placeholder ) {
				return '';
			}

			$thumbnail = sprintf(
				'<img src="%1$s" alt="%2$s" class="wccp-course-image" loading="lazy" />',
				esc_url( $placeholder ),
				esc_attr( $product->get_name() )
			);
		}

		return $thumbnail;
	}

	/**
	 * Build cart summary data for the custom UI and fee calculation.
	 *
	 * @param WC_Cart|null $cart Cart object.
	 * @param bool         $include_grand_total Whether to include WooCommerce grand total markup.
	 * @return array<string,mixed>
	 */
	public static function get_cart_summary( $cart = null, $include_grand_total = true ) {
		$cart = $cart instanceof WC_Cart ? $cart : WC()->cart;

		$summary = array(
			'items'               => array(),
			'course_subtotal'     => 0.0,
			'total_hours'         => 0.0,
			'state_filing_fees'   => 0.0,
			'bundle_discount'     => 0.0,
			'bundle_target_price' => 0.0,
			'bundle_hours_label'  => '',
			'grand_total_html'    => '',
		);

		if ( ! $cart ) {
			return $summary;
		}

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
				continue;
			}

			$product            = $cart_item['data'];
			$quantity           = max( 1, isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1 );
			$hours_per_item     = self::get_course_hours( $product );
			$total_hours        = $hours_per_item * $quantity;
			$course_type        = self::get_course_type( $product );
			$state_fee_rate     = self::get_state_fee_rate( $product );
			$state_fee_total    = $total_hours * $state_fee_rate;
			$product_total      = self::get_line_product_total( $cart_item );
			$line_total         = $product_total + $state_fee_total;

			$summary['items'][] = array(
				'cart_item_key'   => $cart_item_key,
				'name'            => $product->get_name(),
				'product_url'     => self::get_product_permalink( $product ),
				'thumbnail_html'  => self::get_product_thumbnail_html( $product ),
				'type'            => $course_type,
				'quantity'        => $quantity,
				'hours_per_item'  => $hours_per_item,
				'total_hours'     => $total_hours,
				'price_total'     => $product_total,
				'state_fee_total' => $state_fee_total,
				'line_total'      => $line_total,
				'remove_url'      => wc_get_cart_remove_url( $cart_item_key ),
			);

			$summary['total_hours']       += $total_hours;
			$summary['course_subtotal']   += $product_total;
			$summary['state_filing_fees'] += $state_fee_total;
		}

		$summary['bundle_target_price'] = self::get_bundle_target_price( $summary['total_hours'] );
		$summary['bundle_hours_label']  = self::get_bundle_hours_label( $summary['total_hours'] );
		$summary['bundle_discount']     = self::calculate_bundle_discount_amount( $summary['course_subtotal'], $summary['total_hours'] );

		if ( $include_grand_total && method_exists( $cart, 'get_total' ) ) {
			$summary['grand_total_html'] = $cart->get_total();
		}

		return $summary;
	}

	/**
	 * Format hours for display.
	 *
	 * @param float $total_hours Total line hours.
	 * @param float $hours_per_item Hours per single course.
	 * @param int   $quantity Quantity.
	 * @return string
	 */
	public static function format_hours_display( $total_hours, $hours_per_item, $quantity ) {
		$total_hours_text = (string) absint( round( $total_hours ) );
		$single_hours     = (string) absint( round( $hours_per_item ) );

		if ( $quantity > 1 ) {
			return sprintf(
				/* translators: 1: total hours, 2: single course hours, 3: quantity. */
				__( '%1$s (%2$s × %3$d)', 'woo-course-cart-pro' ),
				$total_hours_text,
				$single_hours,
				$quantity
			);
		}

		return $total_hours_text;
	}

	/**
	 * Format a line price display.
	 *
	 * @param float $price_total Line product price total.
	 * @param int   $quantity Quantity.
	 * @param array<string,mixed> $cart_item Cart item data.
	 * @return string
	 */
	public static function format_price_display( $price_total, $quantity, $cart_item ) {
		if ( $quantity > 1 && isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) {
			$single_price = (float) $cart_item['data']->get_price();

			return sprintf(
				/* translators: 1: line total, 2: quantity, 3: single price. */
				__( '%1$s (%2$d × %3$s)', 'woo-course-cart-pro' ),
				wc_price( $price_total ),
				$quantity,
				wc_price( $single_price )
			);
		}

		return wc_price( $price_total );
	}

	/**
	 * Sanitize custom CSS input before saving or output.
	 *
	 * @param string $css Raw CSS.
	 * @return string
	 */
	public static function sanitize_custom_css( $css ) {
		return trim( wp_kses( (string) $css, array() ) );
	}

	/**
	 * Scope custom CSS to the cart wrapper.
	 *
	 * @param string $css Raw CSS.
	 * @return string
	 */
	public static function scope_custom_css( $css ) {
		$css = self::sanitize_custom_css( $css );

		if ( '' === $css ) {
			return '';
		}

		if ( false === strpos( $css, '{' ) ) {
			return '.wccp-cart-wrapper {' . $css . '}';
		}

		$scoped_blocks = array();
		$blocks        = array_filter( array_map( 'trim', explode( '}', $css ) ) );

		foreach ( $blocks as $block ) {
			if ( false === strpos( $block, '{' ) ) {
				continue;
			}

			list( $selectors, $rules ) = array_map( 'trim', explode( '{', $block, 2 ) );

			if ( '' === $selectors || '' === $rules ) {
				continue;
			}

			if ( 0 === strpos( $selectors, '@' ) ) {
				$scoped_blocks[] = $selectors . '{' . $rules . '}';
				continue;
			}

			$selector_list = array_filter( array_map( 'trim', explode( ',', $selectors ) ) );
			$prefixed      = array();

			foreach ( $selector_list as $selector ) {
				if ( false !== strpos( $selector, '.wccp-cart-wrapper' ) ) {
					$prefixed[] = $selector;
				} else {
					$prefixed[] = '.wccp-cart-wrapper ' . $selector;
				}
			}

			$scoped_blocks[] = implode( ', ', $prefixed ) . '{' . $rules . '}';
		}

		return implode( "\n", $scoped_blocks );
	}
}

WCCP_Plugin::instance();
