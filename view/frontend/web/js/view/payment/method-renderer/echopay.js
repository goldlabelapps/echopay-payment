define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/renderer-list'
], function (Component, rendererList) {
    'use strict';

    rendererList.push(
        {
            type: 'echopay',
            component: 'Echopay_Payment/js/view/payment/method-renderer/echopay-method'
        }
    );

    return Component.extend({});
});

