<?php
/**
 * Easy Payment Admin Settings.
 *
 * Registers and renders the admin settings page for the Easy Payment plugin.
 * Provides fields for Merchant ID, API Key, API Base URL, and Test Mode toggle.
 * Includes a "Test Connection" feature to verify API credentials.
 *
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Admin settings page class for Easy Payment Gateway.
 *
 * Creates a submenu page under "Settings" with form fields for all
 * API configuration options. Handles saving, sanitization, and
 * connection testing.
 *
 * @since 1.0.0
 */
class Easy_Payment_Admin {

        /**
         * Single instance of the class.
         *
         * @var Easy_Payment_Admin|null
         */
        private static $instance = null;

        /**
         * Settings page slug.
         *
         * @var string
         */
        const PAGE_SLUG = 'easy-payment-settings';

        /**
         * Settings option group.
         *
         * @var string
         */
        const OPTION_GROUP = 'easy_payment_settings_group';

        /**
         * Get the single instance of the class.
         *
         * @return Easy_Payment_Admin
         */
        public static function instance() {
                if ( is_null( self::$instance ) ) {
                        self::$instance = new self();
                }
                return self::$instance;
        }

        /**
         * Constructor — registers hooks.
         *
         * @since 1.0.0
         */
        private function __construct() {
                add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
                add_action( 'admin_init', array( $this, 'register_settings' ) );
                add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

                // AJAX handler for Test Connection.
                add_action( 'wp_ajax_easy_payment_test_connection', array( $this, 'handle_test_connection' ) );
        }

        /**
         * Add the settings page as a submenu under Settings.
         *
         * @since 1.0.0
         */
        public function add_settings_page() {
                add_options_page(
                        __( 'Easy Payment Settings', 'easy-payment-wordpress' ),
                        __( 'Easy Payment', 'easy-payment-wordpress' ),
                        'manage_options',
                        self::PAGE_SLUG,
                        array( $this, 'render_settings_page' )
                );
        }

        /**
         * Register all plugin settings with the Settings API.
         *
         * Each setting is registered individually with its own sanitize callback.
         *
         * @since 1.0.0
         */
        public function register_settings() {
                // Merchant ID.
                register_setting(
                        self::OPTION_GROUP,
                        'easy_payment_merchant_id',
                        array(
                                'type'              => 'string',
                                'sanitize_callback' => 'sanitize_text_field',
                                'default'           => '',
                        )
                );

                // API Key.
                register_setting(
                        self::OPTION_GROUP,
                        'easy_payment_api_key',
                        array(
                                'type'              => 'string',
                                'sanitize_callback' => 'sanitize_text_field',
                                'default'           => '',
                        )
                );

                // API Base URL.
                register_setting(
                        self::OPTION_GROUP,
                        'easy_payment_api_base_url',
                        array(
                                'type'              => 'string',
                                'sanitize_callback' => array( $this, 'sanitize_url' ),
                                'default'           => 'https://api.easypayment.com',
                        )
                );

                // Test Mode.
                register_setting(
                        self::OPTION_GROUP,
                        'easy_payment_test_mode',
                        array(
                                'type'              => 'string',
                                'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
                                'default'           => 'yes',
                        )
                );

                // --- Section: API Credentials ---
                add_settings_section(
                        'easy_payment_credentials',
                        __( 'API Credentials', 'easy-payment-wordpress' ),
                        array( $this, 'render_credentials_section' ),
                        self::PAGE_SLUG
                );

                // Merchant ID field.
                add_settings_field(
                        'easy_payment_merchant_id',
                        __( 'Merchant ID', 'easy-payment-wordpress' ),
                        array( $this, 'render_text_field' ),
                        self::PAGE_SLUG,
                        'easy_payment_credentials',
                        array(
                                'field'       => 'easy_payment_merchant_id',
                                'type'        => 'text',
                                'placeholder' => __( 'Enter your Merchant ID', 'easy-payment-wordpress' ),
                                'description' => __( 'Your unique Merchant ID from the Easy Payment dashboard.', 'easy-payment-wordpress' ),
                        )
                );

                // API Key field.
                add_settings_field(
                        'easy_payment_api_key',
                        __( 'API Key', 'easy-payment-wordpress' ),
                        array( $this, 'render_text_field' ),
                        self::PAGE_SLUG,
                        'easy_payment_credentials',
                        array(
                                'field'       => 'easy_payment_api_key',
                                'type'        => 'password',
                                'placeholder' => __( 'Enter your API Key', 'easy-payment-wordpress' ),
                                'description' => __( 'Your API Key from the Easy Payment dashboard. Keep this secret.', 'easy-payment-wordpress' ),
                        )
                );

                // --- Section: API Configuration ---
                add_settings_section(
                        'easy_payment_configuration',
                        __( 'API Configuration', 'easy-payment-wordpress' ),
                        array( $this, 'render_configuration_section' ),
                        self::PAGE_SLUG
                );

                // API Base URL field.
                add_settings_field(
                        'easy_payment_api_base_url',
                        __( 'API Base URL', 'easy-payment-wordpress' ),
                        array( $this, 'render_text_field' ),
                        self::PAGE_SLUG,
                        'easy_payment_configuration',
                        array(
                                'field'       => 'easy_payment_api_base_url',
                                'type'        => 'url',
                                'placeholder' => 'https://api.easypayment.com',
                                'description' => __( 'The base URL for the Easy Payment API. Change this for sandbox/testing environments.', 'easy-payment-wordpress' ),
                        )
                );

                // Test Mode field.
                add_settings_field(
                        'easy_payment_test_mode',
                        __( 'Test Mode', 'easy-payment-wordpress' ),
                        array( $this, 'render_checkbox_field' ),
                        self::PAGE_SLUG,
                        'easy_payment_configuration',
                        array(
                                'field'       => 'easy_payment_test_mode',
                                'description' => __( 'Enable test mode to use the sandbox environment. No real charges will be made.', 'easy-payment-wordpress' ),
                        )
                );
        }

        /**
         * Sanitize a URL field.
         *
         * @since 1.0.0
         *
         * @param string $value Raw input value.
         * @return string       Sanitized URL.
         */
        public function sanitize_url( $value ) {
                $value = esc_url_raw( trim( $value ) );
                if ( empty( $value ) ) {
                        return 'https://api.easypayment.com';
                }
                return $value;
        }

        /**
         * Sanitize a checkbox value — returns 'yes' or 'no'.
         *
         * @since 1.0.0
         *
         * @param string $value Raw input value.
         * @return string       'yes' or 'no'.
         */
        public function sanitize_checkbox( $value ) {
                return ( 'yes' === $value ) ? 'yes' : 'no';
        }

        /**
         * Render the credentials section description.
         *
         * @since 1.0.0
         */
        public function render_credentials_section() {
                echo '<p>' . esc_html__( 'Enter your Easy Payment gateway credentials. You can find these in your Easy Payment merchant dashboard under API Keys.', 'easy-payment-wordpress' ) . '</p>';
        }

        /**
         * Render the configuration section description.
         *
         * @since 1.0.0
         */
        public function render_configuration_section() {
                echo '<p>' . esc_html__( 'Configure the API connection settings. The default base URL points to the production API.', 'easy-payment-wordpress' ) . '</p>';
        }

        /**
         * Render a text/password/url input field.
         *
         * @since 1.0.0
         *
         * @param array $args Field arguments (field, type, placeholder, description).
         */
        public function render_text_field( $args ) {
                $field       = $args['field'];
                $type        = isset( $args['type'] ) ? $args['type'] : 'text';
                $placeholder = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
                $description = isset( $args['description'] ) ? $args['description'] : '';
                $value       = get_option( $field, '' );

                printf(
                        '<input type="%1$s" id="%2$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s" />',
                        esc_attr( $type ),
                        esc_attr( $field ),
                        esc_attr( $value ),
                        esc_attr( $placeholder )
                );

                if ( ! empty( $description ) ) {
                        printf( '<p class="description">%s</p>', esc_html( $description ) );
                }
        }

        /**
         * Render a checkbox field.
         *
         * @since 1.0.0
         *
         * @param array $args Field arguments (field, description).
         */
        public function render_checkbox_field( $args ) {
                $field       = $args['field'];
                $value       = get_option( $field, 'yes' );
                $description = isset( $args['description'] ) ? $args['description'] : '';
                $checked     = ( 'yes' === $value );

                printf(
                        '<label><input type="checkbox" id="%1$s" name="%1$s" value="yes" %2$s /> %3$s</label>',
                        esc_attr( $field ),
                        checked( $checked, true, false ),
                        esc_html__( 'Enable test mode', 'easy-payment-wordpress' )
                );

                if ( ! empty( $description ) ) {
                        printf( '<p class="description">%s</p>', esc_html( $description ) );
                }
        }

        /**
         * Handle AJAX request to test the API connection.
         *
         * Sends a GET request to the /api/integrations/ping endpoint
         * with the saved Merchant ID and API Key to verify the
         * credentials are valid and the connection is working.
         *
         * @since 1.0.0
         */
        public function handle_test_connection() {
                // Verify nonce.
                check_ajax_referer( 'easy_payment_test_connection_nonce', 'nonce' );

                // Check capabilities.
                if ( ! current_user_can( 'manage_options' ) ) {
                        wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
                }

                $merchant_id = get_option( 'easy_payment_merchant_id', '' );
                $api_key     = get_option( 'easy_payment_api_key', '' );
                $base_url    = get_option( 'easy_payment_api_base_url', 'https://api.easypayment.com' );

                // Validate credentials are set.
                if ( empty( $merchant_id ) || empty( $api_key ) ) {
                        wp_send_json_error( array(
                                'message' => __( 'Please enter your Merchant ID and API Key before testing the connection.', 'easy-payment-wordpress' ),
                        ) );
                }

                if ( empty( $base_url ) ) {
                        wp_send_json_error( array(
                                'message' => __( 'API Base URL is not set. Please configure it in the settings.', 'easy-payment-wordpress' ),
                        ) );
                }

                // Build the ping URL.
                $ping_url = rtrim( $base_url, '/' ) . '/api/integrations/ping';

                // Make the request.
                $response = wp_remote_get(
                        $ping_url,
                        array(
                                'headers' => array(
                                        'X-Merchant-ID' => $merchant_id,
                                        'X-API-Key'     => $api_key,
                                        'Content-Type'  => 'application/json',
                                ),
                                'timeout' => 15,
                        )
                );

                // Check for HTTP errors.
                if ( is_wp_error( $response ) ) {
                        wp_send_json_error( array(
                                'message' => sprintf(
                                        /* translators: %s: Error message */
                                        __( 'Connection failed: %s. Check your API Base URL and make sure your server can reach the Easy Payment platform.', 'easy-payment-wordpress' ),
                                        $response->get_error_message()
                                ),
                        ) );
                }

                $code = wp_remote_retrieve_response_code( $response );
                $body = json_decode( wp_remote_retrieve_body( $response ), true );

                if ( 200 === $code && ! empty( $body['success'] ) ) {
                        // Connection successful!
                        $data = isset( $body['data'] ) ? $body['data'] : array();

                        wp_send_json_success( array(
                                'message'      => sprintf(
                                        /* translators: %s: Business name */
                                        __( 'Connection successful! Connected to: %s', 'easy-payment-wordpress' ),
                                        isset( $data['businessName'] ) ? $data['businessName'] : 'Easy Payment'
                                ),
                                'businessName' => isset( $data['businessName'] ) ? $data['businessName'] : '',
                                'websiteName'  => isset( $data['websiteName'] ) ? $data['websiteName'] : '',
                                'websiteDomain' => isset( $data['websiteDomain'] ) ? $data['websiteDomain'] : '',
                        ) );
                }

                // Handle error responses.
                $error_message = '';
                if ( ! empty( $body['error'] ) ) {
                        $error_message = $body['error'];
                } elseif ( 401 === $code ) {
                        $error_message = __( 'Invalid API Key or Merchant ID. Please check your credentials.', 'easy-payment-wordpress' );
                } elseif ( 403 === $code ) {
                        $error_message = __( 'Your merchant account is not approved yet.', 'easy-payment-wordpress' );
                } else {
                        $error_message = sprintf(
                                /* translators: %d: HTTP status code */
                                __( 'Connection failed with status code %d. Please check your API Base URL.', 'easy-payment-wordpress' ),
                                $code
                        );
                }

                wp_send_json_error( array( 'message' => $error_message ) );
        }

        /**
         * Render the full settings page HTML.
         *
         * Includes a connection status indicator, test connection button,
         * and the settings form.
         *
         * @since 1.0.0
         */
        public function render_settings_page() {
                // Check user capabilities.
                if ( ! current_user_can( 'manage_options' ) ) {
                        return;
                }

                // Check if settings were updated.
                if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        add_settings_error(
                                self::PAGE_SLUG,
                                'settings_updated',
                                __( 'Settings saved successfully.', 'easy-payment-wordpress' ),
                                'updated'
                        );
                }

                $merchant_id  = get_option( 'easy_payment_merchant_id', '' );
                $api_key      = get_option( 'easy_payment_api_key', '' );
                $base_url     = get_option( 'easy_payment_api_base_url', 'https://api.easypayment.com' );
                $is_configured = ( ! empty( $merchant_id ) && ! empty( $api_key ) );
                ?>
                <div class="wrap easy-payment-admin-wrap">
                        <h1>
                                <span class="dashicons dashicons-payment" style="font-size: 28px; margin-right: 8px; vertical-align: middle;"></span>
                                <?php esc_html_e( 'Easy Payment Gateway Settings', 'easy-payment-wordpress' ); ?>
                        </h1>

                        <!-- Connection Status Banner -->
                        <div class="easy-payment-status-banner <?php echo $is_configured ? 'configured' : 'not-configured'; ?>">
                                <?php if ( $is_configured ) : ?>
                                        <span class="dashicons dashicons-yes-alt"></span>
                                        <?php esc_html_e( 'API credentials configured. Base URL:', 'easy-payment-wordpress' ); ?>
                                        <code><?php echo esc_html( $base_url ); ?></code>
                                <?php else : ?>
                                        <span class="dashicons dashicons-warning"></span>
                                        <?php esc_html_e( 'API credentials not configured. Please enter your Merchant ID and API Key below.', 'easy-payment-wordpress' ); ?>
                                <?php endif; ?>
                        </div>

                        <!-- Test Connection Section -->
                        <div class="easy-payment-test-connection-section">
                                <h2><?php esc_html_e( 'Test Connection', 'easy-payment-wordpress' ); ?></h2>
                                <p class="description" style="margin-bottom: 12px;">
                                        <?php esc_html_e( 'Click the button below to verify that your API credentials are correct and the connection to the Easy Payment platform is working.', 'easy-payment-wordpress' ); ?>
                                </p>
                                <button type="button" id="easy-payment-test-connection-btn" class="button button-secondary">
                                        <span class="dashicons dashicons-admin-site" style="vertical-align: middle; margin-right: 4px;"></span>
                                        <?php esc_html_e( 'Test Connection', 'easy-payment-wordpress' ); ?>
                                </button>
                                <div id="easy-payment-test-result" style="margin-top: 12px; display: none;"></div>
                        </div>

                        <form method="post" action="options.php">
                                <?php
                                settings_fields( self::OPTION_GROUP );
                                do_settings_sections( self::PAGE_SLUG );
                                submit_button( __( 'Save Settings', 'easy-payment-wordpress' ) );
                                ?>
                        </form>

                        <!-- Usage Information -->
                        <div class="easy-payment-usage-info">
                                <h2><?php esc_html_e( 'Usage', 'easy-payment-wordpress' ); ?></h2>
                                <p><?php esc_html_e( 'Use the following shortcode to display a payment form on any page or post:', 'easy-payment-wordpress' ); ?></p>
                                <code>[easy_payment_form]</code>
                                <p class="description" style="margin-top: 8px;">
                                        <?php
                                        echo wp_kses(
                                                __( 'You can also customize the form with attributes: <code>[easy_payment_form amount="100" method="card" slug="product-1"]</code>', 'easy-payment-wordpress' ),
                                                array( 'code' => array() )
                                        );
                                        ?>
                                </p>

                                <h3><?php esc_html_e( 'Shortcode Attributes', 'easy-payment-wordpress' ); ?></h3>
                                <table class="widefat striped" style="max-width: 600px;">
                                        <thead>
                                                <tr>
                                                        <th><?php esc_html_e( 'Attribute', 'easy-payment-wordpress' ); ?></th>
                                                        <th><?php esc_html_e( 'Default', 'easy-payment-wordpress' ); ?></th>
                                                        <th><?php esc_html_e( 'Description', 'easy-payment-wordpress' ); ?></th>
                                                </tr>
                                        </thead>
                                        <tbody>
                                                <tr>
                                                        <td><code>amount</code></td>
                                                        <td>—</td>
                                                        <td><?php esc_html_e( 'Pre-fill the payment amount', 'easy-payment-wordpress' ); ?></td>
                                                </tr>
                                                <tr>
                                                        <td><code>method</code></td>
                                                        <td>card</td>
                                                        <td><?php esc_html_e( 'Default payment method (card, bank_transfer)', 'easy-payment-wordpress' ); ?></td>
                                                </tr>
                                                <tr>
                                                        <td><code>slug</code></td>
                                                        <td>—</td>
                                                        <td><?php esc_html_e( 'Payment identifier/slug', 'easy-payment-wordpress' ); ?></td>
                                                </tr>
                                                <tr>
                                                        <td><code>button_text</code></td>
                                                        <td>Pay Now</td>
                                                        <td><?php esc_html_e( 'Text displayed on the submit button', 'easy-payment-wordpress' ); ?></td>
                                                </tr>
                                        </tbody>
                                </table>
                        </div>
                </div>

                <script type="text/javascript">
                jQuery(document).ready(function($) {
                        $('#easy-payment-test-connection-btn').on('click', function() {
                                var btn = $(this);
                                var resultDiv = $('#easy-payment-test-result');

                                btn.prop('disabled', true).html(
                                        '<span class="dashicons dashicons-update dashicons-spin" style="vertical-align: middle; margin-right: 4px;"></span> ' +
                                        '<?php echo esc_js( __( 'Testing...', 'easy-payment-wordpress' ) ); ?>'
                                );

                                resultDiv.hide();

                                $.ajax({
                                        url: ajaxurl,
                                        type: 'POST',
                                        data: {
                                                action: 'easy_payment_test_connection',
                                                nonce: '<?php echo esc_js( wp_create_nonce( 'easy_payment_test_connection_nonce' ) ); ?>'
                                        },
                                        success: function(response) {
                                                btn.prop('disabled', false).html(
                                                        '<span class="dashicons dashicons-admin-site" style="vertical-align: middle; margin-right: 4px;"></span> ' +
                                                        '<?php echo esc_js( __( 'Test Connection', 'easy-payment-wordpress' ) ); ?>'
                                                );

                                                if (response.success) {
                                                        var data = response.data || {};
                                                        var infoHtml = '';
                                                        if (data.businessName) {
                                                                infoHtml += '<br><strong><?php echo esc_js( __( 'Business:', 'easy-payment-wordpress' ) ); ?></strong> ' + $('<span>').text(data.businessName).html();
                                                        }
                                                        if (data.websiteName) {
                                                                infoHtml += '<br><strong><?php echo esc_js( __( 'Website:', 'easy-payment-wordpress' ) ); ?></strong> ' + $('<span>').text(data.websiteName).html();
                                                        }
                                                        if (data.websiteDomain) {
                                                                infoHtml += '<br><strong><?php echo esc_js( __( 'Domain:', 'easy-payment-wordpress' ) ); ?></strong> ' + $('<span>').text(data.websiteDomain).html();
                                                        }

                                                        resultDiv.html(
                                                                '<div class="notice notice-success inline" style="margin: 0; padding: 10px 12px;">' +
                                                                '<p style="margin: 0;"><span class="dashicons dashicons-yes-alt" style="color: #46b450; vertical-align: middle;"></span> ' +
                                                                $('<span>').text(data.message).html() + infoHtml +
                                                                '</p></div>'
                                                        ).show();
                                                } else {
                                                        var errorMsg = (response.data && response.data.message) ? response.data.message : '<?php echo esc_js( __( 'Unknown error occurred.', 'easy-payment-wordpress' ) ); ?>';
                                                        resultDiv.html(
                                                                '<div class="notice notice-error inline" style="margin: 0; padding: 10px 12px;">' +
                                                                '<p style="margin: 0;"><span class="dashicons dashicons-dismiss" style="color: #dc3232; vertical-align: middle;"></span> ' +
                                                                $('<span>').text(errorMsg).html() +
                                                                '</p></div>'
                                                        ).show();
                                                }
                                        },
                                        error: function() {
                                                btn.prop('disabled', false).html(
                                                        '<span class="dashicons dashicons-admin-site" style="vertical-align: middle; margin-right: 4px;"></span> ' +
                                                        '<?php echo esc_js( __( 'Test Connection', 'easy-payment-wordpress' ) ); ?>'
                                                );
                                                resultDiv.html(
                                                        '<div class="notice notice-error inline" style="margin: 0; padding: 10px 12px;">' +
                                                        '<p style="margin: 0;"><span class="dashicons dashicons-dismiss" style="color: #dc3232; vertical-align: middle;"></span> ' +
                                                        '<?php echo esc_js( __( 'Request failed. Please try again.', 'easy-payment-wordpress' ) ); ?>' +
                                                        '</p></div>'
                                                ).show();
                                        }
                                });
                        });
                });
                </script>
                <?php
        }

        /**
         * Enqueue admin-only styles for the settings page.
         *
         * @since 1.0.0
         *
         * @param string $hook The current admin page hook.
         */
        public function enqueue_admin_assets( $hook ) {
                // Only load on our settings page.
                if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
                        return;
                }

                wp_add_inline_style(
                        'wp-admin',
                        '
                        .easy-payment-admin-wrap { max-width: 800px; }
                        .easy-payment-status-banner {
                                padding: 12px 16px;
                                border-radius: 6px;
                                margin: 16px 0;
                                display: flex;
                                align-items: center;
                                gap: 8px;
                        }
                        .easy-payment-status-banner.configured {
                                background: #d4edda;
                                border: 1px solid #c3e6cb;
                                color: #155724;
                        }
                        .easy-payment-status-banner.not-configured {
                                background: #fff3cd;
                                border: 1px solid #ffc107;
                                color: #856404;
                        }
                        .easy-payment-test-connection-section {
                                margin: 20px 0;
                                padding: 20px;
                                background: #f9f9f9;
                                border: 1px solid #e0e0e0;
                                border-radius: 6px;
                        }
                        .easy-payment-test-connection-section h2 { margin-top: 0; }
                        #easy-payment-test-connection-btn .dashicons { font-size: 16px; }
                        .easy-payment-usage-info {
                                margin-top: 24px;
                                padding: 20px;
                                background: #f9f9f9;
                                border: 1px solid #e0e0e0;
                                border-radius: 6px;
                        }
                        .easy-payment-usage-info h2 { margin-top: 0; }
                        .easy-payment-usage-info code {
                                background: #e9ecef;
                                padding: 2px 8px;
                                border-radius: 3px;
                                font-size: 13px;
                        }
                        '
                );
        }
}
