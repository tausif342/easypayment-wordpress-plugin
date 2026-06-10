<?php
/**
 * Easy Payment Shortcode Handler.
 *
 * Registers the [easy_payment_form] shortcode and renders the payment form.
 * Supports attributes for pre-filling amount, method, slug, and button text.
 *
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode handler class for the Easy Payment form.
 *
 * Renders a responsive payment form with customer details fields.
 * Handles the [easy_payment_form] shortcode.
 *
 * @since 1.0.0
 */
class Easy_Payment_Shortcode {

	/**
	 * Single instance of the class.
	 *
	 * @var Easy_Payment_Shortcode|null
	 */
	private static $instance = null;

	/**
	 * Get the single instance of the class.
	 *
	 * @return Easy_Payment_Shortcode
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — registers the shortcode.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		add_shortcode( 'easy_payment_form', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render the [easy_payment_form] shortcode.
	 *
	 * Supported attributes:
	 *   - amount      (float)  Pre-fill the payment amount. Default: empty.
	 *   - method      (string) Default payment method. Default: 'card'.
	 *   - slug        (string) Payment slug/identifier. Default: empty.
	 *   - button_text (string) Submit button label. Default: 'Pay Now'.
	 *
	 * @since 1.0.0
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string     HTML output for the payment form.
	 */
	public function render_shortcode( $atts ) {
		// Parse shortcode attributes with defaults.
		$atts = shortcode_atts(
			array(
				'amount'      => '',
				'method'      => 'card',
				'slug'        => '',
				'button_text' => __( 'Pay Now', 'easy-payment-wordpress' ),
			),
			$atts,
			'easy_payment_form'
		);

		/**
		 * Filter the shortcode attributes before rendering.
		 *
		 * @since 1.0.0
		 *
		 * @param array $atts Parsed shortcode attributes.
		 */
		$atts = apply_filters( 'easy_payment_shortcode_atts', $atts );

		// Check if API credentials are configured.
		$merchant_id = get_option( 'easy_payment_merchant_id', '' );
		$api_key     = get_option( 'easy_payment_api_key', '' );

		if ( empty( $merchant_id ) || empty( $api_key ) ) {
			return $this->render_error(
				__( 'Payment gateway is not configured. Please contact the site administrator.', 'easy-payment-wordpress' )
			);
		}

		// Generate a unique form ID.
		$form_id = 'easy-payment-form-' . uniqid();

		// Build the HTML form.
		ob_start();
		?>
		<div class="easy-payment-wrapper" id="<?php echo esc_attr( $form_id ); ?>">
			<!-- Payment Form -->
			<form class="easy-payment-form" method="post" autocomplete="off">
				<?php wp_nonce_field( 'easy_payment_nonce', 'easy_payment_nonce_field' ); ?>

				<!-- Header -->
				<div class="easy-payment-header">
					<h3 class="easy-payment-title"><?php esc_html_e( 'Make a Payment', 'easy-payment-wordpress' ); ?></h3>
					<p class="easy-payment-subtitle"><?php esc_html_e( 'Secure payment powered by Easy Payment', 'easy-payment-wordpress' ); ?></p>
				</div>

				<!-- Payment Amount -->
				<div class="easy-payment-field-group">
					<label for="ep-amount" class="easy-payment-label">
						<?php esc_html_e( 'Amount', 'easy-payment-wordpress' ); ?>
						<span class="easy-payment-required">*</span>
					</label>
					<div class="easy-payment-input-wrapper">
						<span class="easy-payment-currency-symbol">$</span>
						<input
							type="number"
							id="ep-amount"
							name="amount"
							class="easy-payment-input easy-payment-input-amount"
							value="<?php echo esc_attr( $atts['amount'] ); ?>"
							placeholder="0.00"
							min="0.01"
							step="0.01"
							required
						/>
					</div>
				</div>

				<!-- Payment Slug (hidden if provided, editable if not) -->
				<?php if ( ! empty( $atts['slug'] ) ) : ?>
					<input type="hidden" name="slug" value="<?php echo esc_attr( $atts['slug'] ); ?>" />
				<?php else : ?>
					<div class="easy-payment-field-group">
						<label for="ep-slug" class="easy-payment-label">
							<?php esc_html_e( 'Payment Reference', 'easy-payment-wordpress' ); ?>
							<span class="easy-payment-required">*</span>
						</label>
						<input
							type="text"
							id="ep-slug"
							name="slug"
							class="easy-payment-input"
							placeholder="<?php esc_attr_e( 'e.g., order-12345', 'easy-payment-wordpress' ); ?>"
							required
						/>
					</div>
				<?php endif; ?>

				<!-- Payment Method -->
				<div class="easy-payment-field-group">
					<label for="ep-method" class="easy-payment-label">
						<?php esc_html_e( 'Payment Method', 'easy-payment-wordpress' ); ?>
						<span class="easy-payment-required">*</span>
					</label>
					<select id="ep-method" name="method" class="easy-payment-select" required>
						<option value="card" <?php selected( $atts['method'], 'card' ); ?>>
							<?php esc_html_e( 'Credit / Debit Card', 'easy-payment-wordpress' ); ?>
						</option>
						<option value="bank_transfer" <?php selected( $atts['method'], 'bank_transfer' ); ?>>
							<?php esc_html_e( 'Bank Transfer', 'easy-payment-wordpress' ); ?>
						</option>
						<option value="mobile_wallet" <?php selected( $atts['method'], 'mobile_wallet' ); ?>>
							<?php esc_html_e( 'Mobile Wallet', 'easy-payment-wordpress' ); ?>
						</option>
					</select>
				</div>

				<!-- Divider -->
				<div class="easy-payment-divider">
					<span><?php esc_html_e( 'Customer Details', 'easy-payment-wordpress' ); ?></span>
				</div>

				<!-- Customer Name -->
				<div class="easy-payment-field-group">
					<label for="ep-customer-name" class="easy-payment-label">
						<?php esc_html_e( 'Full Name', 'easy-payment-wordpress' ); ?>
						<span class="easy-payment-required">*</span>
					</label>
					<input
						type="text"
						id="ep-customer-name"
						name="customerName"
						class="easy-payment-input"
						placeholder="<?php esc_attr_e( 'John Doe', 'easy-payment-wordpress' ); ?>"
						required
					/>
				</div>

				<!-- Customer Email -->
				<div class="easy-payment-field-group">
					<label for="ep-customer-email" class="easy-payment-label">
						<?php esc_html_e( 'Email Address', 'easy-payment-wordpress' ); ?>
						<span class="easy-payment-required">*</span>
					</label>
					<input
						type="email"
						id="ep-customer-email"
						name="customerEmail"
						class="easy-payment-input"
						placeholder="<?php esc_attr_e( 'john@example.com', 'easy-payment-wordpress' ); ?>"
						required
					/>
				</div>

				<!-- Customer Phone -->
				<div class="easy-payment-field-group">
					<label for="ep-customer-phone" class="easy-payment-label">
						<?php esc_html_e( 'Phone Number', 'easy-payment-wordpress' ); ?>
					</label>
					<input
						type="tel"
						id="ep-customer-phone"
						name="customerPhone"
						class="easy-payment-input"
						placeholder="<?php esc_attr_e( '+1 (555) 000-0000', 'easy-payment-wordpress' ); ?>"
					/>
				</div>

				<!-- Submit Button -->
				<div class="easy-payment-field-group">
					<button type="submit" class="easy-payment-button">
						<span class="easy-payment-button-text"><?php echo esc_html( $atts['button_text'] ); ?></span>
						<span class="easy-payment-spinner" style="display: none;">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
								<circle cx="12" cy="12" r="10" stroke-opacity="0.3"/>
								<path d="M12 2a10 10 0 0 1 10 10"/>
							</svg>
						</span>
					</button>
				</div>

				<!-- Security Badge -->
				<div class="easy-payment-security">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
						<path d="M7 11V7a5 5 0 0 1 10 0v4"/>
					</svg>
					<span><?php esc_html_e( 'Secured by Easy Payment', 'easy-payment-wordpress' ); ?></span>
				</div>
			</form>

			<!-- Result / Status Area -->
			<div class="easy-payment-result" style="display: none;">
				<div class="easy-payment-result-content"></div>
				<button type="button" class="easy-payment-new-payment"><?php esc_html_e( 'Make Another Payment', 'easy-payment-wordpress' ); ?></button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render an error message when the gateway is not configured.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message Error message to display.
	 * @return string         HTML error output.
	 */
	private function render_error( $message ) {
		ob_start();
		?>
		<div class="easy-payment-wrapper easy-payment-error-wrapper">
			<div class="easy-payment-error">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
					<circle cx="12" cy="12" r="10"/>
					<line x1="12" y1="8" x2="12" y2="12"/>
					<line x1="12" y1="16" x2="12.01" y2="16"/>
				</svg>
				<p><?php echo esc_html( $message ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
