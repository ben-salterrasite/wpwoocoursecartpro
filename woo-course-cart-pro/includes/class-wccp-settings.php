<?php
/**
 * Admin settings page.
 *
 * @package WooCourseCartPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCP_Settings {
	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCCP_FILE ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Register settings page.
	 *
	 * @return void
	 */
	public function register_settings_page() {
		$parent_slug = WCCP_Plugin::is_woocommerce_active() ? 'woocommerce' : 'options-general.php';

		$this->page_hook = add_submenu_page(
			$parent_slug,
			__( 'Woo Course Cart Pro', 'woo-course-cart-pro' ),
			__( 'Woo Course Cart Pro', 'woo-course-cart-pro' ),
			'manage_options',
			'wccp-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wccp_settings_group',
			WCCP_Plugin::OPTION_KEY,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => WCCP_Plugin::get_default_settings(),
			)
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$current  = WCCP_Plugin::get_settings();
		$defaults = WCCP_Plugin::get_default_settings();

		$settings = array(
			'courses_heading'        => isset( $input['courses_heading'] ) ? sanitize_text_field( wp_unslash( $input['courses_heading'] ) ) : $current['courses_heading'],
			'add_courses_url'        => isset( $input['add_courses_url'] ) ? esc_url_raw( wp_unslash( $input['add_courses_url'] ) ) : $current['add_courses_url'],
			'show_product_image'     => ! empty( $input['show_product_image'] ) ? 1 : 0,
			'state_fee_default'      => isset( $input['state_fee_default'] ) ? (float) $input['state_fee_default'] : $current['state_fee_default'],
			'enable_add_once'        => ! empty( $input['enable_add_once'] ) ? 1 : 0,
			'enable_bundle_discount' => ! empty( $input['enable_bundle_discount'] ) ? 1 : 0,
			'show_price_subtotal'    => ! empty( $input['show_price_subtotal'] ) ? 1 : 0,
			'show_bundle_discount'   => ! empty( $input['show_bundle_discount'] ) ? 1 : 0,
			'show_bundle_target'     => ! empty( $input['show_bundle_target'] ) ? 1 : 0,
			'enable_strict_state'    => ! empty( $input['enable_strict_state'] ) ? 1 : 0,
			'custom_css'             => isset( $input['custom_css'] ) ? WCCP_Plugin::sanitize_custom_css( wp_unslash( $input['custom_css'] ) ) : $current['custom_css'],
		);

		if ( '' === $settings['courses_heading'] ) {
			$settings['courses_heading'] = $defaults['courses_heading'];
		}

		if ( $settings['state_fee_default'] <= 0 ) {
			$settings['state_fee_default'] = (float) $defaults['state_fee_default'];
		}

		return $settings;
	}

	/**
	 * Enqueue admin stylesheet.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $this->page_hook !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'wccp-admin',
			WCCP_URL . 'assets/css/admin.css',
			array(),
			WCCP_VERSION
		);
	}

	/**
	 * Add settings link on the plugins page.
	 *
	 * @param array<int,string> $links Existing action links.
	 * @return array<int,string>
	 */
	public function add_plugin_action_links( $links ) {
		$settings_url = admin_url(
			WCCP_Plugin::is_woocommerce_active()
				? 'admin.php?page=wccp-settings'
				: 'options-general.php?page=wccp-settings'
		);

		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $settings_url ),
				esc_html__( 'Settings', 'woo-course-cart-pro' )
			)
		);

		return $links;
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		$settings = WCCP_Plugin::get_settings();
		$fee_default = function_exists( 'wc_format_decimal' )
			? wc_format_decimal( $settings['state_fee_default'], 2 )
			: number_format( (float) $settings['state_fee_default'], 2, '.', '' );
		?>
		<div class="wrap wccp-settings-page">
			<div class="wccp-settings-header">
				<div>
					<h1><?php echo esc_html__( 'Woo Course Cart Pro', 'woo-course-cart-pro' ); ?></h1>
					<p><?php echo esc_html__( 'Customize the course cart experience while WooCommerce keeps handling the native cart and checkout flow behind the scenes.', 'woo-course-cart-pro' ); ?></p>
				</div>
				<div class="wccp-settings-version">
					<span><?php echo esc_html__( 'Version', 'woo-course-cart-pro' ); ?></span>
					<strong><?php echo esc_html( WCCP_VERSION ); ?></strong>
				</div>
			</div>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="wccp-settings-form">
				<?php settings_fields( 'wccp_settings_group' ); ?>

				<div class="wccp-settings-grid">
					<section class="wccp-settings-card">
						<h2><?php echo esc_html__( 'Cart Labels', 'woo-course-cart-pro' ); ?></h2>
						<p><?php echo esc_html__( 'Control the wording used in the custom cart interface.', 'woo-course-cart-pro' ); ?></p>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-courses-heading"><?php echo esc_html__( 'Courses Section Title', 'woo-course-cart-pro' ); ?></label>
							<input
								type="text"
								class="regular-text"
								id="wccp-courses-heading"
								name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[courses_heading]"
								value="<?php echo esc_attr( $settings['courses_heading'] ); ?>"
								maxlength="80"
							/>
							<p class="description"><?php echo esc_html__( 'Displayed above the products table on the cart page. Default: Courses', 'woo-course-cart-pro' ); ?></p>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-add-courses-url"><?php echo esc_html__( 'Add Courses Button URL', 'woo-course-cart-pro' ); ?></label>
							<input
								type="url"
								class="regular-text"
								id="wccp-add-courses-url"
								name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[add_courses_url]"
								value="<?php echo esc_attr( $settings['add_courses_url'] ); ?>"
								placeholder="<?php echo esc_attr__( 'https://example.com/courses', 'woo-course-cart-pro' ); ?>"
							/>
							<p class="description"><?php echo esc_html__( 'Optional custom destination for the Add Courses button. Leave blank to use the WooCommerce shop page.', 'woo-course-cart-pro' ); ?></p>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-show-product-image"><?php echo esc_html__( 'Show Product Image', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-show-product-image">
								<input type="checkbox" id="wccp-show-product-image" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[show_product_image]" value="1" <?php checked( ! empty( $settings['show_product_image'] ) ); ?> />
								<span><?php echo esc_html__( 'Display the product image column in the cart table.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>
					</section>

					<section class="wccp-settings-card">
						<h2><?php echo esc_html__( 'Cart Rules', 'woo-course-cart-pro' ); ?></h2>
						<p><?php echo esc_html__( 'Control duplicate products and same-state restrictions before items are added to the cart.', 'woo-course-cart-pro' ); ?></p>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-enable-add-once"><?php echo esc_html__( 'Enable Product Add Once', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-enable-add-once">
								<input type="checkbox" id="wccp-enable-add-once" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[enable_add_once]" value="1" <?php checked( ! empty( $settings['enable_add_once'] ) ); ?> />
								<span><?php echo esc_html__( 'Prevent the same course from being added twice.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-enable-strict-state"><?php echo esc_html__( 'Enable Strict State', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-enable-strict-state">
								<input type="checkbox" id="wccp-enable-strict-state" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[enable_strict_state]" value="1" <?php checked( ! empty( $settings['enable_strict_state'] ) ); ?> />
								<span><?php echo esc_html__( 'Allow only courses from the same state attribute in the cart.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-enable-bundle-discount"><?php echo esc_html__( 'Enable Bundle Discount', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-enable-bundle-discount">
								<input type="checkbox" id="wccp-enable-bundle-discount" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[enable_bundle_discount]" value="1" <?php checked( ! empty( $settings['enable_bundle_discount'] ) ); ?> />
								<span><?php echo esc_html__( 'Apply automatic bundle pricing based on total cart hours: 6-17 = $29.95, 18-24 = $44.95, 25-50 = $54.95.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>
					</section>

					<section class="wccp-settings-card">
						<h2><?php echo esc_html__( 'Fee Defaults', 'woo-course-cart-pro' ); ?></h2>
						<p><?php echo esc_html__( 'Choose the fallback state fee used whenever a product does not provide a valid ACF value.', 'woo-course-cart-pro' ); ?></p>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-state-fee-default"><?php echo esc_html__( 'State Fee Default', 'woo-course-cart-pro' ); ?></label>
							<input
								type="number"
								class="regular-text"
								id="wccp-state-fee-default"
								name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[state_fee_default]"
								value="<?php echo esc_attr( $fee_default ); ?>"
								min="0.01"
								step="0.01"
							/>
							<p class="description"><?php echo esc_html__( 'Default per-hour fee used when state_fee is empty, missing, or invalid. Default: 1.5', 'woo-course-cart-pro' ); ?></p>
						</div>
					</section>

					<section class="wccp-settings-card">
						<h2><?php echo esc_html__( 'Total Table Rows', 'woo-course-cart-pro' ); ?></h2>
						<p><?php echo esc_html__( 'Show or hide optional rows in the custom totals table without changing the underlying calculations.', 'woo-course-cart-pro' ); ?></p>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-show-price-subtotal"><?php echo esc_html__( 'Show Price Sub Total', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-show-price-subtotal">
								<input type="checkbox" id="wccp-show-price-subtotal" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[show_price_subtotal]" value="1" <?php checked( ! empty( $settings['show_price_subtotal'] ) ); ?> />
								<span><?php echo esc_html__( 'Display the course price subtotal row in the totals table.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-show-bundle-target"><?php echo esc_html__( 'Show Bundle Target Sub Total', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-show-bundle-target">
								<input type="checkbox" id="wccp-show-bundle-target" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[show_bundle_target]" value="1" <?php checked( ! empty( $settings['show_bundle_target'] ) ); ?> />
								<span><?php echo esc_html__( 'Display the bundle pricing target row, such as Sub Total (6-17) hrs = $29.95.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-show-bundle-discount"><?php echo esc_html__( 'Show Bundle Discount', 'woo-course-cart-pro' ); ?></label>
							<label class="wccp-toggle" for="wccp-show-bundle-discount">
								<input type="checkbox" id="wccp-show-bundle-discount" name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[show_bundle_discount]" value="1" <?php checked( ! empty( $settings['show_bundle_discount'] ) ); ?> />
								<span><?php echo esc_html__( 'Display the computed bundle discount row in the totals table.', 'woo-course-cart-pro' ); ?></span>
							</label>
						</div>
					</section>

					<section class="wccp-settings-card wccp-settings-card-full">
						<h2><?php echo esc_html__( 'Custom Cart CSS', 'woo-course-cart-pro' ); ?></h2>
						<p><?php echo esc_html__( 'Add optional CSS for the custom cart UI. Standard selectors are scoped to .wccp-cart-wrapper automatically.', 'woo-course-cart-pro' ); ?></p>

						<div class="wccp-field">
							<label class="wccp-field-label" for="wccp-custom-css"><?php echo esc_html__( 'Custom CSS', 'woo-course-cart-pro' ); ?></label>
							<textarea
								id="wccp-custom-css"
								name="<?php echo esc_attr( WCCP_Plugin::OPTION_KEY ); ?>[custom_css]"
								rows="12"
								class="large-text code"
							><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
						</div>
					</section>
				</div>

				<p class="submit">
					<button type="submit" class="button button-primary button-hero"><?php echo esc_html__( 'Save Settings', 'woo-course-cart-pro' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}
}
