# Easy Payment Gateway - WordPress Plugin

[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](https://opensource.org/licenses/MIT)

Accept payments through the **Easy Payment Gateway** on your WordPress site. Configure your credentials, embed the payment form with a shortcode, and start accepting payments in minutes.

---

## Features

- ✅ **Simple Setup** — Configure Merchant ID and API Key in minutes
- ✅ **Shortcode Support** — Embed payment forms anywhere with `[easy_payment_form]`
- ✅ **Configurable API Base URL** — Point to production or sandbox environments
- ✅ **Test Mode** — Safely test payments without real charges
- ✅ **Payment Creation & Verification** — Full payment lifecycle support
- ✅ **AJAX-Powered** — Seamless, no-page-reload payment processing
- ✅ **Responsive Design** — Looks great on all devices
- ✅ **Secure** — Nonce verification, input sanitization, and XSS protection
- ✅ **Extensible** — Hooks and filters for custom integrations

---

## Requirements

| Requirement | Version |
|-------------|---------|
| WordPress   | 5.0+    |
| PHP         | 7.4+    |
| cURL        | Enabled |

---

## Installation

### Method 1: Upload via WordPress Admin

1. Download the plugin ZIP file.
2. Go to **Plugins → Add New → Upload Plugin**.
3. Choose the ZIP file and click **Install Now**.
4. Click **Activate**.

### Method 2: Manual Installation

1. Upload the `easy-payment-wordpress` folder to `/wp-content/plugins/`.
2. Go to **Plugins** and activate **Easy Payment Gateway**.
3. Navigate to **Settings → Easy Payment** to configure.

### Method 3: Composer (if applicable)

```bash
composer require easy-payment/wordpress-plugin
```

---

## Configuration

After activating the plugin, navigate to **Settings → Easy Payment** in your WordPress admin panel.

### Settings Fields

| Field | Description | Default |
|-------|-------------|---------|
| **Merchant ID** | Your unique Merchant ID from the Easy Payment dashboard | — |
| **API Key** | Your secret API key from the Easy Payment dashboard | — |
| **API Base URL** | The base URL for the Easy Payment API | `https://api.easypayment.com` |
| **Test Mode** | Enable to use the sandbox environment (no real charges) | Enabled |

> ⚠️ **Security**: Never share your API Key. It is stored in the WordPress database and only used server-side.

---

## Usage

### Basic Shortcode

Display a payment form on any page or post:

```
[easy_payment_form]
```

### Shortcode with Attributes

Customize the form with pre-filled values:

```
[easy_payment_form amount="50.00" method="card" slug="product-abc" button_text="Pay $50"]
```

### Shortcode Attributes

| Attribute | Default | Description |
|-----------|---------|-------------|
| `amount` | — | Pre-fill the payment amount |
| `method` | `card` | Default payment method (`card`, `bank_transfer`, `mobile_wallet`) |
| `slug` | — | Payment reference/identifier (hidden if provided) |
| `button_text` | `Pay Now` | Text displayed on the submit button |

### Examples

**Fixed-price product payment:**
```
[easy_payment_form amount="29.99" slug="premium-ebook" button_text="Buy eBook - $29.99"]
```

**Donation form with custom amount:**
```
[easy_payment_form slug="donation-2024" button_text="Donate Now"]
```

**Bank transfer payment:**
```
[easy_payment_form amount="150" method="bank_transfer" slug="invoice-0042" button_text="Pay Invoice"]
```

---

## API Reference

The plugin includes an API client class (`Easy_Payment_API`) that handles all communication with the Easy Payment Gateway.

### Methods

#### `create_payment( $payment_data )`

Create a new payment.

```php
$api = Easy_Payment_API::instance();

$result = $api->create_payment( array(
    'slug'          => 'order-123',
    'amount'        => 99.99,
    'method'        => 'card',
    'customerName'  => 'John Doe',
    'customerEmail' => 'john@example.com',
    'customerPhone' => '+1555000000',
) );

if ( is_wp_error( $result ) ) {
    // Handle error.
    $error_message = $result->get_error_message();
} else {
    // Payment created successfully.
    $trx_id = $result['trxId'];
}
```

#### `verify_payment( $trx_id )`

Verify a payment's status.

```php
$api = Easy_Payment_API::instance();

$result = $api->verify_payment( 'TRX-123456' );

if ( ! is_wp_error( $result ) ) {
    $status = $result['status']; // e.g., 'completed', 'pending', 'failed'
}
```

#### `refund_payment( $trx_id )`

Refund a payment.

```php
$api = Easy_Payment_API::instance();

$result = $api->refund_payment( 'TRX-123456' );

if ( ! is_wp_error( $result ) ) {
    // Refund processed.
}
```

---

## Hooks & Filters

### Actions

#### `easy_payment_payment_created`

Fires after a payment is successfully created.

```php
add_action( 'easy_payment_payment_created', function( $result, $payment_data ) {
    // Log the payment or send a notification.
    error_log( 'Payment created: ' . $result['trxId'] );
}, 10, 2 );
```

#### `easy_payment_payment_verified`

Fires after a payment verification is performed.

```php
add_action( 'easy_payment_payment_verified', function( $result, $trx_id ) {
    // Update order status based on payment status.
    if ( 'completed' === $result['status'] ) {
        // Mark order as paid.
    }
}, 10, 2 );
```

### Filters

#### `easy_payment_create_payment_data`

Filter the payment data before it's sent to the API.

```php
add_filter( 'easy_payment_create_payment_data', function( $payment_data ) {
    // Add a custom field or modify data.
    $payment_data['customField'] = 'custom-value';
    return $payment_data;
} );
```

#### `easy_payment_shortcode_atts`

Filter shortcode attributes before rendering the form.

```php
add_filter( 'easy_payment_shortcode_atts', function( $atts ) {
    // Override default amount for specific scenarios.
    if ( is_page( 'special-offer' ) ) {
        $atts['amount'] = '19.99';
    }
    return $atts;
} );
```

#### `easy_payment_api_headers`

Filter the HTTP headers sent with each API request.

```php
add_filter( 'easy_payment_api_headers', function( $headers ) {
    // Add a custom header.
    $headers['X-Custom-Header'] = 'custom-value';
    return $headers;
} );
```

#### `easy_payment_api_timeout`

Filter the API request timeout (in seconds).

```php
add_filter( 'easy_payment_api_timeout', function( $timeout ) {
    // Increase timeout for slow connections.
    return 60;
} );
```

#### `easy_payment_api_request_body`

Filter the request body before sending to the API.

```php
add_filter( 'easy_payment_api_request_body', function( $body, $endpoint ) {
    // Add metadata to payment creation requests.
    if ( '/api/pay/create' === $endpoint ) {
        $body['metadata'] = array(
            'source' => 'wordpress',
            'version' => '1.0.0',
        );
    }
    return $body;
}, 10, 2 );
```

---

## Webhook / IPN Handling

The Easy Payment Gateway can send webhook notifications to your server when payment statuses change. To handle webhooks:

1. Create a custom endpoint in your theme or plugin.
2. Verify the webhook signature (if provided by Easy Payment).
3. Process the payment status update.

```php
/**
 * Example webhook handler.
 * Add to your theme's functions.php or a custom plugin.
 */
add_action( 'init', function() {
    add_rewrite_rule( '^easy-payment-webhook/?$', 'index.php?easy_payment_webhook=1', 'top' );
} );

add_filter( 'query_vars', function( $query_vars ) {
    $query_vars[] = 'easy_payment_webhook';
    return $query_vars;
} );

add_action( 'template_redirect', function() {
    if ( ! get_query_var( 'easy_payment_webhook' ) ) {
        return;
    }

    // Read the raw POST body.
    $payload = file_get_contents( 'php://input' );
    $data    = json_decode( $payload, true );

    if ( ! $data ) {
        status_header( 400 );
        exit( 'Invalid payload' );
    }

    // Verify the transaction.
    $api    = Easy_Payment_API::instance();
    $result = $api->verify_payment( $data['trxId'] );

    if ( ! is_wp_error( $result ) && 'completed' === $result['status'] ) {
        // Payment confirmed — update your records.
        do_action( 'easy_payment_webhook_completed', $result );
    }

    status_header( 200 );
    exit( 'OK' );
} );
```

---

## Styling Customization

### Override Default Styles

The plugin loads `assets/css/easy-payment.css`. You can override styles in your theme:

```css
/* Change the primary button color */
.easy-payment-button {
    background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
}

/* Change the form border radius */
.easy-payment-form {
    border-radius: 16px;
}
```

### Disable Plugin Styles

```php
add_action( 'wp_enqueue_scripts', function() {
    wp_dequeue_style( 'easy-payment-css' );
}, 20 );
```

---

## FAQ

### How do I get my Merchant ID and API Key?

Log in to your [Easy Payment Dashboard](https://dashboard.easypayment.com) and navigate to **Settings → API Credentials**.

### Is the payment form secure?

Yes. All API requests are made server-side using WordPress HTTP API. Form submissions use nonce verification to prevent CSRF attacks. Customer data is sanitized and validated before processing.

### Can I use multiple payment forms on the same page?

Yes. Each form instance gets a unique ID and operates independently.

### Does this plugin store payment data?

The plugin does **not** store any payment data in the WordPress database by default. All data is sent directly to the Easy Payment API. You can use the `easy_payment_payment_created` action hook to save transaction data if needed.

### How do I test payments without being charged?

Enable **Test Mode** in the plugin settings. Use the sandbox API Base URL provided by Easy Payment for testing.

### Can I customize the payment form fields?

You can use the `easy_payment_shortcode_atts` filter to modify form defaults. For more extensive customization (adding/removing fields), create a custom template override in your theme.

### What happens if the API is unreachable?

The plugin returns a `WP_Error` object with a descriptive message. The AJAX handler sends an error response to the frontend, which displays a user-friendly error message.

### How do I handle refunds programmatically?

```php
$api = Easy_Payment_API::instance();
$result = $api->refund_payment( 'TRX-123456' );

if ( is_wp_error( $result ) ) {
    // Handle error.
} else {
    // Refund processed.
}
```

---

## Changelog

### 1.0.0 (2024-01-01)

- Initial release.
- Payment creation via shortcode and AJAX.
- Payment verification support.
- Refund API support.
- Admin settings page.
- Configurable API Base URL.
- Test mode toggle.
- Responsive payment form.
- Comprehensive hooks and filters.

---

## Support

- 📖 [Documentation](https://docs.easypayment.com)
- 🐛 [Report a Bug](https://github.com/easy-payment/wordpress-plugin/issues)
- 💬 [Contact Support](https://easypayment.com/support)

---

## License

This project is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.
