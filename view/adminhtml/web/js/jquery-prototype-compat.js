/**
 * jQuery Prototype.js Compatibility Shim
 * Provides Prototype.js methods for jQuery objects to fix admin panel accordion issues
 * This allows legacy Magento scripts to work with modern jQuery
 */

(function ($) {
    'use strict';

    // Add Prototype.js-style methods to jQuery

    /**
     * removeClassName - Remove a CSS class from element
     */
    $.fn.removeClassName = function (className) {
        return this.removeClass(className);
    };

    /**
     * addClassName - Add a CSS class to element
     */
    $.fn.addClassName = function (className) {
        return this.addClass(className);
    };

    /**
     * up - Find first parent matching selector (Prototype.js .up() equivalent)
     */
    $.fn.up = function (selector) {
        var result = this.closest(selector);
        return result.length ? result : null;
    };

    /**
     * down - Find first descendant matching selector (Prototype.js .down() equivalent)
     */
    $.fn.down = function (selector) {
        var result;
        if (selector) {
            result = this.find(selector).first();
        } else {
            result = this.find('*').first();
        }
        return result.length ? result : null;
    };

    /**
     * hasClassName - Check if element has a class
     */
    $.fn.hasClassName = function (className) {
        return this.hasClass(className);
    };

})(jQuery);
