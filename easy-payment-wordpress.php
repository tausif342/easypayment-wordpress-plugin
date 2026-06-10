<?php
/**
 * Plugin Name: Easy Payment Gateway
 * Plugin URI: https://github.com/easy-payment/wordpress-plugin
 * Description: Accept payments through the Easy Payment gateway on your WordPress site. Configure settings, use the [easy_payment_form] shortcode, and start accepting payments instantly.
 * Version: 1.0.0
 * Author: Easy Payment
 * Author URI: https://easy-payment.com
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: easy-payment-wordpress
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 *
 * Easy Payment Gateway - WordPress Plugin
 * Copyright (c) 2024 Easy Payment
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Easy Payment WordPress Plugin class.
 *
 * Bootstraps the plugin, loads dependencies, and initializes all components.
 *
 * @since 1.0.0
 */
final class Easy_Payment_WordPress {

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

	/**
	 * Single instance of the class.
	 *
	 * @var Easy_Payment_WordPress|null
	 */
	private static $instance = null;

	/**
	 * Plugin slug / identifier.
	 *
	 * @var string
	 */
	const PLUGIN_SLUG = 'easy-payment-wordpress';

	/**
	 * Plugin file path.
	 *
	 * @var string
	 */
	protected $plugin_file;

	/**
	 * Plugin directory path.
	 *
	 * @var string
	 */
	protected $plugin_dir;

	/**
	 * Plugin directory URL.
	 *
	 * @var string
	 */
	protected $plugin_url;

	/**
	 * Get the single instance of the class.
	 *
	 * @return Easy_Payment_WordPress
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — private for singleton pattern.
	 */
	private function __construct() {
		$this->plugin_file = __FILE__;
		$this->plugin_dir  = plugin_dir_path( __FILE__ );
		$this->plugin_url  = plugin_dir_url( __FILE__ );

		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required class files.
	 *
	 * @since 1.0.0
	 */
	private function load_dependencies() {
		// API client class.
		require_once $this->plugin_dir . 'includes/class-easy-payment-api.php';

		// Admin settings page class.
		require_once $this->plugin_dir . 'includes/class-easy-payment-admin.php';

		// Shortcode handler class.
		require_once $this->plugin_dir . 'includes/class-easy-payment-shortcode.php';
	}

	/**
	 * Initialize WordPress hooks and actions.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Enqueue frontend assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Initialize admin settings.
		Easy_Payment_Admin::instance();

		// Initialize shortcode handler.
		Easy_Payment_Shortcode::instance();

		// Handle AJAX payment creation request.
		add_action( 'wp_ajax_easy_payment_create', array( $this, 'handle_create_payment' ) );
		add_action( 'wp_ajax_nopriv_easy_payment_create', array( $this, 'handle_create_payment' ) );

		// Handle AJAX payment verification request.
		add_action( 'wp_ajax_easy_payment_verify', array( $this, 'handle_verify_payment' ) );
		add_action( 'wp_ajax_nopriv_easy_payment_verify', array( $this, 'handle_verify_payment' ) );

		// Plugin activation hook.
		register_activation_hook( $this->plugin_file, array( $this, 'activate' ) );

		// Plugin deactivation hook.
		register_deactivation_hook( $this->plugin_file, array( $this, 'deactivate' ) );
	}

	/**
	 * Enqueue frontend CSS and JS assets.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_assets() {
		// CSS for payment form.
		wp_enqueue_style(
			'easy-payment-css',
			$this->plugin_url . 'assets/css/easy-payment.css',
			array(),
			self::VERSION
		);

		// JS for payment form handling.
		wp_enqueue_script(
			'easy-payment-js',
			$this->plugin_url . 'assets/js/easy-payment.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);

		// Localize script with AJAX URL and nonce.
		wp_localize_script(
			'easy-payment-js',
			'easyPaymentVars',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'easy_payment_nonce' ),
				'i18n'    => array(
					'processing'   => __( 'Processing payment...', 'easy-payment-wordpress' ),
					'error'        => __( 'An error occurred. Please try again.', 'easy-payment-wordpress' ),
					'success'      => __( 'Payment completed successfully!', 'easy-payment-wordpress' ),
					'verifying'    => __( 'Verifying payment...', 'easy-payment-wordpress' ),
					'invalidEmail' => __( 'Please enter a valid email address.', 'easy-payment-wordpress' ),
					'invalidPhone' => __( 'Please enter a valid phone number.', 'easy-payment-wordpress' ),
					'required'     => __( 'This field is required.', 'easy-payment-wordpress' ),
				),
			)
		);
	}

	/**
	 * Handle AJAX request to create a payment.
	 *
	 * Validates the nonce, sanitizes input, calls the API client,
	 * and returns the JSON response.
	 *
	 * @since 1.0.0
	 */
	public function handle_create_payment() {
		// Verify nonce for security.
		check_ajax_referer( 'easy_payment_nonce', 'nonce' );

		// Sanitize and validate input fields.
		$slug          = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';
		$amount        = isset( $_POST['amount'] ) ? floatval( $_POST['amount'] ) : 0;
		$method        = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : '';
		$customer_name  = isset( $_POST['customerName'] ) ? sanitize_text_field( wp_unslash( $_POST['customerName'] ) ) : '';
		$customer_email = isset( $_POST['customerEmail'] ) ? sanitize_email( wp_unslash( $_POST['customerEmail'] ) ) : '';
		$customer_phone = isset( $_POST['customerPhone'] ) ? sanitize_text_field( wp_unslash( $_POST['customerPhone'] ) ) : '';

		// Basic validation.
		if ( empty( $slug ) || $amount <= 0 || empty( $method ) || empty( $customer_name ) || empty( $customer_email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Missing required fields.', 'easy-payment-wordpress' ) ),
				400
			);
		}

		if ( ! is_email( $customer_email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid email address.', 'easy-payment-wordpress' ) ),
				400
			);
		}

		/**
		 * Filter the payment data before sending to the API.
		 *
		 * @since 1.0.0
		 *
		 * @param array $payment_data {
		 *     Payment data to be sent to the Easy Payment API.
		 *
		 *     @type string $slug          Payment slug/identifier.
		 *     @type float  $amount        Payment amount.
		 *     @type string $method        Payment method.
		 *     @type string $customerName  Customer full name.
		 *     @type string $customerEmail Customer email.
		 *     @type string $customerPhone Customer phone.
		 * }
		 */
		$payment_data = apply_filters(
			'easy_payment_create_payment_data',
			array(
				'slug'          => $slug,
				'amount'        => $amount,
				'method'        => $method,
				'customerName'  => $customer_name,
				'customerEmail' => $customer_email,
				'customerPhone' => $customer_phone,
			)
		);

		// Call the API.
		$api   = Easy_Payment_API::instance();
		$result = $api->create_payment( $payment_data );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				$result->get_error_code() ? intval( $result->get_error_code() ) : 500
			);
		}

		/**
		 * Fires after a payment is successfully created.
		 *
		 * @since 1.0.0
		 *
		 * @param array $result       API response data.
		 * @param array $payment_data Original payment data sent to the API.
		 */
		do_action( 'easy_payment_payment_created', $result, $payment_data );

		wp_send_json_success( $result );
	}

	/**
	 * Handle AJAX request to verify a payment.
	 *
	 * @since 1.0.0
	 */
	public function handle_verify_payment() {
		// Verify nonce for security.
		check_ajax_referer( 'easy_payment_nonce', 'nonce' );

		$trx_id = isset( $_POST['trxId'] ) ? sanitize_text_field( wp_unslash( $_POST['trxId'] ) ) : '';

		if ( empty( $trx_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Transaction ID is required.', 'easy-payment-wordpress' ) ),
				400
			);
		}

		// Call the API.
		$api    = Easy_Payment_API::instance();
		$result = $api->verify_payment( $trx_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				$result->get_error_code() ? intval( $result->get_error_code() ) : 500
			);
		}

		/**
		 * Fires after a payment verification is performed.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $result API response data.
		 * @param string $trx_id Transaction ID that was verified.
		 */
		do_action( 'easy_payment_payment_verified', $result, $trx_id );

		wp_send_json_success( $result );
	}

	/**
	 * Plugin activation callback.
	 *
	 * Sets default options and flushes rewrite rules.
	 *
	 * @since 1.0.0
	 */
	public function activate() {
		// Set default option values if they don't exist.
		if ( false === get_option( 'easy_payment_merchant_id' ) ) {
			update_option( 'easy_payment_merchant_id', '' );
		}
		if ( false === get_option( 'easy_payment_api_key' ) ) {
			update_option( 'easy_payment_api_key', '' );
		}
		if ( false === get_option( 'easy_payment_api_base_url' ) ) {
			update_option( 'easy_payment_api_base_url', 'https://api.easypayment.com' );
		}
		if ( false === get_option( 'easy_payment_test_mode' ) ) {
			update_option( 'easy_payment_test_mode', 'yes' );
		}

		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation callback.
	 *
	 * @since 1.0.0
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Get plugin directory path.
	 *
	 * @return string
	 */
	public function get_plugin_dir() {
		return $this->plugin_dir;
	}

	/**
	 * Get plugin directory URL.
	 *
	 * @return string
	 */
	public function get_plugin_url() {
		return $this->plugin_url;
	}
}

/**
 * Returns the main instance of the plugin.
 *
 * @since 1.0.0
 * @return Easy_Payment_WordPress
 */
function easy_payment_wordpress() {
	return Easy_Payment_WordPress::instance();
}

// Initialize the plugin.
easy_payment_wordpress();
