/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @license MIT
 */
/**
 * "A product, or categories, not both" - checked in the form before it is sent.
 *
 * The server refuses the same combination (Model/ScopeValidator), so this only
 * saves the merchant a round trip: the message appears under Categories and
 * the form is not submitted.
 */
define([
    'uiRegistry',
    'mage/translate'
], function (registry, $t) {
    'use strict';

    var productField = 'megventure_faq_entry_form.megventure_faq_entry_form.general.product_id';

    return function (validator) {
        validator.addRule(
            'megventure-faq-scope',
            function (value) {
                var field = registry.get(productField),
                    productId;

                if (!field || !value || (Array.isArray(value) && value.length === 0)) {
                    return true;
                }

                productId = parseInt(field.value(), 10);

                return !(productId > 0);
            },
            $t('Choose either a product or categories, not both. Set Product ID to 0 to limit the entry to categories.')
        );

        return validator;
    };
});
