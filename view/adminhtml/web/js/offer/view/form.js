define([
    "jquery",
    "offerMainScript"
], function (jQuery) {
    'use strict';

    let $el = jQuery('#edit_form'),
        config,
        baseUrl,
        offer;

    if (!$el.length || !$el.data('offer-config')) {
        return;
    }

    config = $el.data('offer-config');
    baseUrl = $el.data('load-base-url');
    offer = new AdminOffer(config);
    offer.setLoadBaseUrl(baseUrl);
    window.offer = offer;
});
