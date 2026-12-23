/**
 * DHL Deutschepost
 *
 * @author    silbersaiten <info@silbersaiten.de>
 * @copyright 2020 silbersaiten
 * @license   See joined file licence.txt
 * @category  Module
 * @support   silbersaiten <support@silbersaiten.de>
 * @version   1.0.0
 * @link      http://www.silbersaiten.de
 */

var dhldp_private = {


    initAction: function() {
        var carrier = $('.delivery_option_radio:checked').first();
        if (!carrier.length) {
            carrier = $('input[name^="delivery_option"]:checked').first();
        }
        var consent = $('.dhldp_permission_private');
        var list = carrier.closest('.delivery-options__list, .delivery-options, .delivery_options_address');
        if (list.length && !consent.parent().is(list.parent())) {
            consent.insertAfter(list);
        }
        var id = carrier.length ? parseInt(carrier.val().split(',')[0], 10) : 0;
        consent.toggle(Array.isArray(dhldp_carriers) && $.inArray(id, dhldp_carriers) !== -1);
    },
    init: function() {
        var self = this;
        self.initAction();
        $(document).on('change', '.delivery_option_radio, input[name^="delivery_option"]', function() {
            self.initAction();
        });

        self.getPermission();

        $('.dhldp_permission_private').on('click', 'input[name="dhldp_permission_private"]', function(e) {
            if ($(this).is(':checked')) {
                self.assignPermission(1);
            } else {
                self.assignPermission(0);
            }
        });
    },
    assignPermission: function(value) {
        $.ajax({
            type: "POST",
            url: dhldp_ajax,
            headers: { "cache-control": "no-cache" },
            cache: false,
            async: true,
            data: "action=setprivate&permission=" + value,
            success: function(data){
            }
        });
    },
    getPermission: function() {
        $.ajax({
            dataType: 'json',
            type: "POST",
            url: dhldp_ajax,
            headers: { "cache-control": "no-cache" },
            cache: false,
            async: true,
            data: "action=getprivate",
            success: function(data) {
                if (data && typeof data.permission !== 'undefined') {
                    if (data.permission == 1) {
                        $('input[name="dhldp_permission_private"]').prop('checked', true);
                    } else {
                        $('input[name="dhldp_permission_private"]').prop('checked', false);
                    }
                } else {
                    $('input[name="dhldp_permission_private"]').prop('checked', false);
                }
            }
        });
    },
}

$(document).ready(function(){
    if (typeof dhldp_ajax != 'undefined' && typeof dhldp_carriers != 'undefined') {
        dhldp_private.init();
    }
});
