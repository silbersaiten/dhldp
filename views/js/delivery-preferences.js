(function () {
    'use strict';

    var selector = '.dhldp-delivery-preferences';
    var drafts = {};
    var committed = {};
    var pending = {};
    var initialized = new WeakSet();
    var sources = new Map();

    function value(panel, name) {
        var field = panel.querySelector('[data-' + name + ']');
        return field ? field.value : '';
    }

    function selection(panel) {
        return {method: value(panel, 'method'), details: value(panel, 'details'), day: value(panel, 'day')};
    }

    function updateInstructions(panel) {
        var instructions = panel.querySelector('[data-instructions]');
        if (!instructions) { return; }
        var method = value(panel, 'method');
        instructions.hidden = !method;
        instructions.querySelector('[data-location]').hidden = method !== 'PreferredLocation';
        instructions.querySelector('[data-neighbour]').hidden = method !== 'PreferredNeighbour';
    }

    function refresh() {
        document.querySelectorAll(selector).forEach(function (panel) {
            if (!sources.has(panel)) {
                var marker = document.createComment('DHL delivery preferences');
                panel.parentNode.insertBefore(marker, panel);
                sources.set(panel, marker);
            }
        });
        sources.forEach(function (marker, panel) {
            // Checkout can replace the hook and the carrier form independently.
            if (!marker.isConnected) {
                panel.remove();
                sources.delete(panel);
                return;
            }
            var carrier = document.querySelector('input[name="delivery_option[' + panel.dataset.address + ']"]:checked');
            var list = carrier && carrier.closest('.delivery-options__list, .delivery-options, .delivery_options_address, .delivery_options');
            if (list) {
                if (panel.parentNode !== list.parentNode || !(list.compareDocumentPosition(panel) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                    list.insertAdjacentElement('afterend', panel);
                }
            } else if (panel.parentNode !== marker.parentNode) {
                marker.parentNode.insertBefore(panel, marker.nextSibling);
            }
            panel.hidden = !carrier || carrier.value.replace(/,$/, '') !== panel.dataset.carrier;
            if (!initialized.has(panel)) {
                initialized.add(panel);
                if (!committed[panel.dataset.offer]) {
                    committed[panel.dataset.offer] = selection(panel);
                }
                var draft = drafts[panel.dataset.offer];
                if (draft) {
                    Object.keys(draft).forEach(function (key) {
                        var field = panel.querySelector('[data-' + key + ']');
                        if (field) { field.value = draft[key]; }
                    });
                }
                if (pending[panel.dataset.offer]) {
                    panel.querySelectorAll('input, select, button').forEach(function (field) { field.disabled = true; });
                }
                updateInstructions(panel);
            }
        });
    }

    function edit(event) {
        var panel = event.target.closest(selector);
        if (!panel) { return; }
        if (event.type === 'change' && event.target.hasAttribute('data-method')) {
            panel.querySelector('[data-details]').value = '';
            updateInstructions(panel);
        }
        var key = panel.dataset.offer;
        var changed = selection(panel);
        if (JSON.stringify(changed) === JSON.stringify(committed[key])) { delete drafts[key]; }
        else { drafts[key] = changed; }
        panel.querySelector('[data-status]').textContent = '';
    }

    function save(panel, proceed) {
        var key = panel.dataset.offer;
        if (pending[key]) {
            if (proceed) { pending[key].proceed = proceed; }
            return;
        }
        var values = selection(panel);
        var details = panel.querySelector('[data-details]');
        if (values.method && !values.details.trim()) {
            details.required = true;
            details.value = '';
            details.reportValidity();
            details.required = false;
            details.focus();
            return;
        }
        var body = {offer: key, carrier: panel.dataset.carrier, method: values.method, details: values.details, day: values.day};
        var fields = panel.querySelectorAll('input, select, button');
        fields.forEach(function (field) { field.disabled = true; });
        pending[key] = {proceed: proceed};
        var xhr = new XMLHttpRequest();
        xhr.open('POST', panel.dataset.url);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded;charset=UTF-8');
        xhr.timeout = 10000;
        xhr.onloadend = function () {
            var success = false;
            try { success = xhr.status === 200 && JSON.parse(xhr.responseText).saved === true; } catch (e) {}
            var next = pending[key].proceed;
            delete pending[key];
            fields.forEach(function (field) { field.disabled = false; });
            var current = document.querySelector(selector + '[data-offer="' + key + '"]') || panel;
            current.querySelectorAll('input, select, button').forEach(function (field) { field.disabled = false; });
            current.querySelector('[data-status]').textContent = success ? current.dataset.saved : current.dataset.error;
            if (success) {
                committed[key] = values;
                delete drafts[key];
                current.dataset.stale = '0';
                if (next && !current.hidden) { next(); }
            }
        };
        xhr.send(Object.keys(body).map(function (key) {
            return encodeURIComponent(key) + '=' + encodeURIComponent(body[key]);
        }).join('&'));
    }

    function beforeContinue(event, proceed) {
        var panel = document.querySelector(selector + ':not([hidden])');
        if (panel && (drafts[panel.dataset.offer] || pending[panel.dataset.offer] || panel.dataset.stale === '1')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            save(panel, proceed);
        }
    }

    document.addEventListener('input', edit);
    document.addEventListener('change', function (event) {
        if (event.target.matches('input[name^="delivery_option["]')) { refresh(); }
        else { edit(event); }
    });
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-apply]');
        if (button && button.closest(selector)) {
            save(button.closest(selector));
            return;
        }
        var next = event.target.closest('[name="confirmDeliveryOption"], [name="processCarrier"], #opc_payment_methods a');
        if (next) { beforeContinue(event, function () { next.click(); }); }
    }, true);
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.querySelector('input[name^="delivery_option["]')) {
            var submitter = event.submitter || form.querySelector('[name="confirmDeliveryOption"], [name="processCarrier"]');
            beforeContinue(event, function () {
                if (submitter) { submitter.click(); }
                else if (form.requestSubmit) { form.requestSubmit(); }
                else { form.submit(); }
            });
        }
    }, true);

    function init() {
        refresh();
        // Both the classic checkout and one-page checkout can replace the carrier markup after an address change.
        new MutationObserver(function (changes) {
            if (changes.some(function (change) { return change.addedNodes.length || change.removedNodes.length; })) { refresh(); }
        }).observe(document.body, {subtree: true, childList: true});
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); }
    else { init(); }
}());

