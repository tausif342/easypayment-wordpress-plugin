/**
 * Easy Payment Gateway - Frontend JavaScript
 *
 * Handles payment form submission via AJAX, client-side validation,
 * and result display for the [easy_payment_form] shortcode.
 *
 * @since 1.0.0
 */

(function ($) {
	'use strict';

	/**
	 * EasyPaymentForm — encapsulates all form logic.
	 */
	var EasyPaymentForm = {

		/**
		 * Initialize the form handlers.
		 * Binds submit and "new payment" events to all current and future forms.
		 */
		init: function () {
			// Bind form submission.
			$(document).on('submit', '.easy-payment-form', this.handleSubmit);

			// Bind "Make Another Payment" button.
			$(document).on('click', '.easy-payment-new-payment', this.resetForm);

			// Clear field errors on input.
			$(document).on('input change', '.easy-payment-input, .easy-payment-select', function () {
				$(this).removeClass('error');
				$(this).siblings('.easy-payment-field-error').removeClass('visible');
			});
		},

		/**
		 * Handle form submission.
		 *
		 * Validates fields, sends AJAX request to create payment,
		 * and on success verifies the payment status.
		 *
		 * @param {Event} e Submit event.
		 */
		handleSubmit: function (e) {
			e.preventDefault();

			var $form = $(this);
			var $wrapper = $form.closest('.easy-payment-wrapper');
			var $button = $form.find('.easy-payment-button');
			var $buttonText = $form.find('.easy-payment-button-text');
			var $spinner = $form.find('.easy-payment-spinner');

			// Reset any previous errors.
			$form.find('.easy-payment-input, .easy-payment-select').removeClass('error');
			$form.find('.easy-payment-field-error').removeClass('visible');

			// Validate form fields.
			if (!EasyPaymentForm.validateForm($form)) {
				return;
			}

			// Disable button and show spinner.
			$button.prop('disabled', true);
			$buttonText.text(easyPaymentVars.i18n.processing);
			$spinner.show();

			// Collect form data.
			var formData = {
				action: 'easy_payment_create',
				nonce: easyPaymentVars.nonce,
				slug: $form.find('[name="slug"]').val(),
				amount: $form.find('[name="amount"]').val(),
				method: $form.find('[name="method"]').val(),
				customerName: $form.find('[name="customerName"]').val(),
				customerEmail: $form.find('[name="customerEmail"]').val(),
				customerPhone: $form.find('[name="customerPhone"]').val(),
			};

			// Send AJAX request to create payment.
			$.ajax({
				url: easyPaymentVars.ajaxUrl,
				type: 'POST',
				data: formData,
				dataType: 'json',
			})
				.done(function (response) {
					if (response.success) {
						// Payment created — now verify it.
						var trxId = response.data.trxId || response.data.transactionId || '';
						if (trxId) {
							EasyPaymentForm.verifyPayment(trxId, $wrapper, $form);
						} else {
							// No transaction ID — show success with available data.
							EasyPaymentForm.showResult($wrapper, 'success', response.data);
						}
					} else {
						EasyPaymentForm.showResult(
							$wrapper,
							'error',
							{ message: response.data && response.data.message ? response.data.message : easyPaymentVars.i18n.error }
						);
						EasyPaymentForm.resetButton($button, $buttonText, $spinner);
					}
				})
				.fail(function (jqXHR) {
					var message = easyPaymentVars.i18n.error;
					try {
						var resp = JSON.parse(jqXHR.responseText);
						if (resp.data && resp.data.message) {
							message = resp.data.message;
						}
					} catch (ex) {
						// Use default error message.
					}
					EasyPaymentForm.showResult($wrapper, 'error', { message: message });
					EasyPaymentForm.resetButton($button, $buttonText, $spinner);
				});
		},

		/**
		 * Verify a payment by transaction ID.
		 *
		 * @param {string} trxId    Transaction ID to verify.
		 * @param {jQuery} $wrapper Form wrapper element.
		 * @param {jQuery} $form    Form element.
		 */
		verifyPayment: function (trxId, $wrapper, $form) {
			$.ajax({
				url: easyPaymentVars.ajaxUrl,
				type: 'POST',
				data: {
					action: 'easy_payment_verify',
					nonce: easyPaymentVars.nonce,
					trxId: trxId,
				},
				dataType: 'json',
			})
				.done(function (response) {
					if (response.success) {
						EasyPaymentForm.showResult($wrapper, 'success', response.data);
					} else {
						EasyPaymentForm.showResult(
							$wrapper,
							'error',
							{ message: response.data && response.data.message ? response.data.message : easyPaymentVars.i18n.error }
						);
					}
				})
				.fail(function () {
					// Verification failed but payment was created — still show a generic success.
					EasyPaymentForm.showResult($wrapper, 'success', { trxId: trxId });
				});
		},

		/**
		 * Display the payment result (success or error).
		 *
		 * @param {jQuery} $wrapper Form wrapper element.
		 * @param {string} type     'success' or 'error'.
		 * @param {object} data     Response data from the API.
		 */
		showResult: function ($wrapper, type, data) {
			var $form = $wrapper.find('.easy-payment-form');
			var $result = $wrapper.find('.easy-payment-result');

			// Hide the form.
			$form.hide();

			// Build result content.
			var html = '';

			if (type === 'success') {
				$result.addClass('success').removeClass('error');
				html += '<div class="easy-payment-result-icon">';
				html += '  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">';
				html += '    <polyline points="20 6 9 17 4 12"/>';
				html += '  </svg>';
				html += '</div>';
				html += '<h3 class="easy-payment-result-title">' + easyPaymentVars.i18n.success + '</h3>';

				if (data.message) {
					html += '<p class="easy-payment-result-message">' + EasyPaymentForm.escapeHtml(data.message) + '</p>';
				}

				var trxId = data.trxId || data.transactionId || '';
				if (trxId) {
					html += '<p class="easy-payment-trx-id">Transaction ID: ' + EasyPaymentForm.escapeHtml(trxId) + '</p>';
				}

				var amount = data.amount || '';
				if (amount) {
					html += '<p class="easy-payment-result-message">Amount: $' + parseFloat(amount).toFixed(2) + '</p>';
				}
			} else {
				$result.addClass('error').removeClass('success');
				html += '<div class="easy-payment-result-icon">';
				html += '  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">';
				html += '    <circle cx="12" cy="12" r="10"/>';
				html += '    <line x1="15" y1="9" x2="9" y2="15"/>';
				html += '    <line x1="9" y1="9" x2="15" y2="15"/>';
				html += '  </svg>';
				html += '</div>';
				html += '<h3 class="easy-payment-result-title">' + easyPaymentVars.i18n.error + '</h3>';

				var errorMsg = data.message || easyPaymentVars.i18n.error;
				html += '<p class="easy-payment-result-message">' + EasyPaymentForm.escapeHtml(errorMsg) + '</p>';
			}

			$result.find('.easy-payment-result-content').html(html);
			$result.show();
		},

		/**
		 * Reset the form to allow a new payment.
		 *
		 * @param {Event} e Click event.
		 */
		resetForm: function (e) {
			e.preventDefault();

			var $wrapper = $(this).closest('.easy-payment-wrapper');
			var $form = $wrapper.find('.easy-payment-form');
			var $result = $wrapper.find('.easy-payment-result');
			var $button = $form.find('.easy-payment-button');
			var $buttonText = $form.find('.easy-payment-button-text');
			var $spinner = $form.find('.easy-payment-spinner');

			// Reset button state.
			$button.prop('disabled', false);
			$buttonText.text($button.data('default-text') || 'Pay Now');
			$spinner.hide();

			// Clear the form fields (except pre-filled ones).
			$form.find('input[type="text"], input[type="email"], input[type="tel"], input[type="number"]').not('[readonly]').val('');
			$form.find('select').prop('selectedIndex', 0);

			// Clear errors.
			$form.find('.easy-payment-input, .easy-payment-select').removeClass('error');
			$form.find('.easy-payment-field-error').removeClass('visible');

			// Toggle visibility.
			$result.hide().removeClass('success error');
			$form.show();
		},

		/**
		 * Reset the submit button to its default state.
		 *
		 * @param {jQuery} $button     Button element.
		 * @param {jQuery} $buttonText Button text span.
		 * @param {jQuery} $spinner    Spinner element.
		 */
		resetButton: function ($button, $buttonText, $spinner) {
			$button.prop('disabled', false);
			$buttonText.text($button.data('default-text') || 'Pay Now');
			$spinner.hide();
		},

		/**
		 * Validate the form fields before submission.
		 *
		 * @param {jQuery} $form The form element.
		 * @return {boolean} True if valid, false otherwise.
		 */
		validateForm: function ($form) {
			var isValid = true;

			// Required fields validation.
			$form.find('[required]').each(function () {
				var $field = $(this);
				var value = $field.val() ? $field.val().trim() : '';

				if (!value) {
					$field.addClass('error');
					isValid = false;
				}
			});

			// Email validation.
			var $email = $form.find('[name="customerEmail"]');
			var emailVal = $email.val() ? $email.val().trim() : '';
			if (emailVal && !EasyPaymentForm.isValidEmail(emailVal)) {
				$email.addClass('error');
				isValid = false;
			}

			// Amount validation.
			var $amount = $form.find('[name="amount"]');
			var amountVal = parseFloat($amount.val());
			if (isNaN(amountVal) || amountVal <= 0) {
				$amount.addClass('error');
				isValid = false;
			}

			return isValid;
		},

		/**
		 * Check if an email address is valid.
		 *
		 * @param {string} email Email string.
		 * @return {boolean}
		 */
		isValidEmail: function (email) {
			var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			return regex.test(email);
		},

		/**
		 * Escape HTML entities to prevent XSS.
		 *
		 * @param {string} str Raw string.
		 * @return {string}    Escaped string.
		 */
		escapeHtml: function (str) {
			if (!str) return '';
			var map = {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;',
			};
			return String(str).replace(/[&<>"']/g, function (m) {
				return map[m];
			});
		},
	};

	// Initialize on DOM ready.
	$(function () {
		EasyPaymentForm.init();

		// Store the default button text for later reset.
		$('.easy-payment-button').each(function () {
			var $btn = $(this);
			$btn.data('default-text', $btn.find('.easy-payment-button-text').text());
		});
	});

})(jQuery);
