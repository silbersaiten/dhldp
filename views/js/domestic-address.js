(function () {
    'use strict';

    function bindWarning(warning) {
        var panel = warning.closest('.dhl_order_panel, .ordercarrier-panel');
        var product = panel.querySelector('select[name="dhl_product_code"], select[name$="[dhl_product_code]"]');
        var street = panel.querySelector('input[name$="[street_name]"]');
        var addition = panel.querySelector('input[name$="[address_addition]"]');
        if (!product || !street || !addition) {
            return;
        }
        var products = warning.getAttribute('data-products').split(' ');
        var pattern = warning.getAttribute('data-house-number');
        var house = new RegExp('^' + pattern + '$', 'i');
        var streetWithHouse = new RegExp('\\S\\s+' + pattern + '$', 'i');
        var endsInNumber = new RegExp(pattern + '$', 'i');

        function refresh() {
            var regular = panel.querySelector('input[name$="[address_type]"][value="re"]');
            var first = street.value.replace(/\s+/g, ' ').trim();
            var second = addition.value.replace(/\s+/g, ' ').trim();
            var secondIsHouse = house.test(second);
            var valid = first !== '' && !house.test(first) && (streetWithHouse.test(first)
                ? !secondIsHouse : secondIsHouse && second.length <= 10 && !endsInNumber.test(first));
            var applies = regular && regular.checked && products.indexOf(product.value.split(':')[0]) !== -1;
            warning.style.display = applies && !valid ? '' : 'none';
        }
        street.addEventListener('input', refresh);
        addition.addEventListener('input', refresh);
        panel.addEventListener('change', refresh);
        refresh();
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('.dhldp-domestic-address-warning'), bindWarning);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
