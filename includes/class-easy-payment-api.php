<?php
/**
 * Easy Payment API Client.
 *
 * Handles all communication with the Easy Payment Gateway REST API.
 * Supports configurable base URL, payment creation, verification, and refund.
 *
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API client class for Easy Payment Gateway.
 *
 * Provides methods for creating payments, verifying payment status,
 * and refunding payments via the Easy Payment REST API.
 *
 * @since 1.0.0
 */
class Easy_Payment_API {

	/**
	 * Single instance of the class.
	 *
	 * @var Easy_Payment_API|null
	 */
	private static $instance = null;

	/**
	 * API base URL (configurable from admin settings).
	 *
	 * @var string
	 */
	protected $base_url;

	/**
	 * Merchant ID for API authentication.
	 *
	 * @var string
	 */
	protected $merchant_id;

	/**
	 * API Key for API authentication.
	 *
	 * @var string
	 */
	protected $api_key;

	/**
	 * Whether test mode is enabled.
	 *
	 * @var bool
	 */
	protected $test_mode;

	/**
	 * Request timeout in seconds.
	 *
	 * @var int
	 */
	protected $timeout;

	/**
	 * Get the single instance of the class.
	 *
	 * @return Easy_Payment_API
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — loads settings from WordPress options.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->load_settings();
	}

	/**
	 * Load API configuration from WordPress options.
	 *
	 * Reads merchant ID, API key, base URL, and test mode from the
	 * plugin's stored options. Applies filters for runtime override.
	 *
	 * @since 1.0.0
	 */
	protected function load_settings() {
		$this->merchant_id = get_option( 'easy_payment_merchant_id', '' );
		$this->api_key     = get_option( 'easy_payment_api_key', '' );
		$this->base_url    = get_option( 'easy_payment_api_base_url', 'https://api.easypayment.com' );
		$this->test_mode   = 'yes' === get_option( 'easy_payment_test_mode', 'yes' );

		// Default timeout — filterable.
		$this->timeout = apply_filters( 'easy_payment_api_timeout', 30 );
	}

	/**
	 * Reload settings (useful after option changes).
	 *
	 * @since 1.0.0
	 */
	public function reload_settings() {
		$this->load_settings();
	}

	/**
	 * Get the current API base URL.
	 *
	 * @return string
	 */
	public function get_base_url() {
		return $this->base_url;
	}

	/**
	 * Build the authentication headers for API requests.
	 *
	 * Includes the Merchant ID and API Key in the headers,
	 * plus JSON content type. Filterable via `easy_payment_api_headers`.
	 *
	 * @since 1.0.0
	 * @return array Associative array of HTTP headers.
	 */
	protected function get_headers() {
		$headers = array(
			'Content-Type'  => 'application/json',
			'X-Merchant-ID' => $this->merchant_id,
			'X-API-Key'     => $this->api_key,
		);

		/**
		 * Filter the HTTP headers sent with each API request.
		 *
		 * @since 1.0.0
		 *
		 * @param array $headers Default headers.
		 */
		return apply_filters( 'easy_payment_api_headers', $headers );
	}

	/**
	 * Make a GET request to the API.
	 *
	 * @since 1.0.0
	 *
	 * @param string $endpoint API endpoint path (e.g., '/api/pay/verify/123').
	 * @return array|WP_Error  Response body as associative array, or WP_Error on failure.
	 */
	protected function get( $endpoint ) {
		$url = rtrim( $this->base_url, '/' ) . '/' . ltrim( $endpoint, '/' );

		$response = wp_remote_get(
			$url,
			array(
				'headers' => $this->get_headers(),
				'timeout' => $this->timeout,
			)
		);

		return $this->parse_response( $response );
	}

	/**
	 * Make a POST request to the API.
	 *
	 * @since 1.0.0
	 *
	 * @param string $endpoint API endpoint path.
	 * @param array  $body     Associative array of request body data.
	 * @return array|WP_Error  Response body as associative array, or WP_Error on failure.
	 */
	protected function post( $endpoint, $body = array() ) {
		$url = rtrim( $this->base_url, '/' ) . '/' . ltrim( $endpoint, '/' );

		/**
		 * Filter the request body before sending.
		 *
		 * @since 1.0.0
		 *
		 * @param array  $body     Request body data.
		 * @param string $endpoint API endpoint being called.
		 */
		$body = apply_filters( 'easy_payment_api_request_body', $body, $endpoint );

		$response = wp_remote_post(
			$url,
			array(
				'headers' => $this->get_headers(),
				'body'    => wp_json_encode( $body ),
				'timeout' => $this->timeout,
			)
		);

		return $this->parse_response( $response );
	}

	/**
	 * Parse the HTTP response from the API.
	 *
	 * Handles WP errors, non-200 status codes, and JSON decoding errors.
	 *
	 * @since 1.0.0
	 *
	 * @param array|WP_Error $response Raw response from wp_remote_get/post.
	 * @return array|WP_Error          Decoded response body or WP_Error.
	 */
	protected function parse_response( $response ) {
		// Check for WP HTTP API errors.
		if ( is_wp_error( $response ) ) {
			/* translators: %s: Error message from WP HTTP API */
			return new WP_Error( 'easy_payment_http_error', sprintf( __( 'HTTP request failed: %s', 'easy-payment-wordpress' ), $response->get_error_message() ) );
		}

		// Get the response code.
		$code = wp_remote_retrieve_response_code( $response );

		// Decode the JSON body.
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		// JSON decode failure.
		if ( null === $body && JSON_ERROR_NONE !== json_last_error() ) {
			return new WP_Error( 'easy_payment_json_error', __( 'Invalid response from payment gateway.', 'easy-payment-wordpress' ) );
		}

		// Handle non-2xx response codes.
		if ( $code < 200 || $code >= 300 ) {
			$error_message = isset( $body['message'] ) ? $body['message'] : '';
			/* translators: %d: HTTP status code, %s: Error message from API */
			return new WP_Error( 'easy_payment_api_error', sprintf( __( 'API error (%d): %s', 'easy-payment-wordpress' ), $code, $error_message ), $code );
		}

		return $body;
	}

	/**
	 * Create a new payment through the Easy Payment Gateway.
	 *
	 * Sends a POST request to /api/pay/create with the payment details.
	 *
	 * @since 1.0.0
	 *
	 * @param array $payment_data {
	 *     Payment data to submit.
	 *
	 *     @type string $slug          Payment slug/identifier.
	 *     @type float  $amount        Payment amount (must be > 0).
	 *     @type string $method        Payment method (e.g., 'card', 'bank_transfer').
	 *     @type string $customerName  Customer full name.
	 *     @type string $customerEmail Customer email address.
	 *     @type string $customerPhone Customer phone number (optional).
	 * }
	 * @return array|WP_Error API response with transaction details, or WP_Error on failure.
	 */
	public function create_payment( $payment_data ) {
		// Validate required fields.
		$required = array( 'slug', 'amount', 'method', 'customerName', 'customerEmail' );
		foreach ( $required as $field ) {
			if ( empty( $payment_data[ $field ] ) ) {
				/* translators: %s: Field name */
				return new WP_Error( 'easy_payment_missing_field', sprintf( __( 'Missing required field: %s', 'easy-payment-wordpress' ), $field ) );
			}
		}

		if ( $payment_data['amount'] <= 0 ) {
			return new WP_Error( 'easy_payment_invalid_amount', __( 'Amount must be greater than zero.', 'easy-payment-wordpress' ) );
		}

		// Build the request body — only send expected fields.
		$body = array(
			'slug'          => $payment_data['slug'],
			'amount'        => $payment_data['amount'],
			'method'        => $payment_data['method'],
			'customerName'  => $payment_data['customerName'],
			'customerEmail' => $payment_data['customerEmail'],
			'customerPhone' => isset( $payment_data['customerPhone'] ) ? $payment_data['customerPhone'] : '',
		);

		return $this->post( '/api/pay/create', $body );
	}

	/**
	 * Verify a payment's status by transaction ID.
	 *
	 * Sends a GET request to /api/pay/verify/{trxId}.
	 *
	 * @since 1.0.0
	 *
	 * @param string $trx_id The transaction ID to verify.
	 * @return array|WP_Error API response with payment status details, or WP_Error on failure.
	 */
	public function verify_payment( $trx_id ) {
		if ( empty( $trx_id ) ) {
			return new WP_Error( 'easy_payment_missing_trx_id', __( 'Transaction ID is required.', 'easy-payment-wordpress' ) );
		}

		// Sanitize the trx_id for use in URL path.
		$safe_trx_id = rawurlencode( sanitize_text_field( $trx_id ) );

		return $this->get( '/api/pay/verify/' . $safe_trx_id );
	}

	/**
	 * Refund a payment by transaction ID.
	 *
	 * Sends a POST request to /api/pay/refund with the transaction ID.
	 *
	 * @since 1.0.0
	 *
	 * @param string $trx_id The transaction ID to refund.
	 * @return array|WP_Error API response with refund details, or WP_Error on failure.
	 */
	public function refund_payment( $trx_id ) {
		if ( empty( $trx_id ) ) {
			return new WP_Error( 'easy_payment_missing_trx_id', __( 'Transaction ID is required for refund.', 'easy-payment-wordpress' ) );
		}

		$body = array(
			'trxId' => $trx_id,
		);

		return $this->post( '/api/pay/refund', $body );
	}
}
