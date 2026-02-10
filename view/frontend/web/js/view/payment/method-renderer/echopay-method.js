define([
    'jquery',
    'Magento_Checkout/js/view/payment/default',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/payment-service',
    'Magento_Checkout/js/model/payment/method-converter'
], function ($, Component, quote, paymentService, methodConverter) {
    'use strict';
    return Component.extend({
        defaults: {
            template: 'Echopay_Payment/payment/echopay'
        },
        getCode: function () {
            return 'echopay';
        },
        getTitle: function () {
            return 'EchoPay - Pay by Bank';
        },
        getLogoUrl: function () {
            return require.toUrl('Echopay_Payment/images/favicon.webp');
        },
        proceedToEchopay: function () {
            var self = this;
            var total = quote.totals();

            if (!total || !total.grand_total) {
                alert('Cannot proceed: No quote total available');
                return;
            }

            var amount = total.grand_total;
            var currency = total.quote_currency_code || 'GBP';

            console.log('[Echopay] Creating payment link for amount:', amount, currency);

            // Get the button and disable it
            var $button = $('[data-bind*="proceedToEchopay"]').closest('button');
            var originalText = $button.text();
            $button.prop('disabled', true).text('Processing...');

            // Call the backend to create a payment link
            $.ajax({
                url: '/echopay/payment/create',
                type: 'POST',
                dataType: 'json',
                beforeSend: function (xhr) {
                    // Add CSRF token if needed
                    var token = $('meta[name="csrf-token"]').attr('content');
                    if (token) {
                        xhr.setRequestHeader('X-CSRF-Token', token);
                    }
                },
                success: function (response) {
                    if (response.success && response.paymentLink && response.paymentLink.url) {
                        console.log('[Echopay] Payment link created:', response.paymentLink.id);
                        // Store the payment link ID in session/storage if needed
                        sessionStorage.setItem('echopay_link_id', response.paymentLink.id);

                        // Redirect to the payment link
                        window.location.href = response.paymentLink.url;
                    } else {
                        console.error('[Echopay] Failed to create payment link:', response.message);
                        alert('Error: ' + (response.message || 'Failed to create payment link'));
                        // Re-enable button on error
                        $button.prop('disabled', false).text(originalText);
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    console.error('[Echopay] AJAX Error:', textStatus, errorThrown);
                    try {
                        var response = JSON.parse(jqXHR.responseText);
                        alert('Error: ' + (response.message || 'Failed to create payment link'));
                    } catch (e) {
                        alert('Error: Failed to create payment link. Please try again.');
                    }
                    // Re-enable button on error
                    $button.prop('disabled', false).text(originalText);
                }
            });
        }
    });
});

