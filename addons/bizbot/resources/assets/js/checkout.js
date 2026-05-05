jQuery(document).ready(function ($) {
    var timer = null;

    function saveCart() {
        var data = {
            first_name: $('input[name="shipping_address[name]"]').val() || $('input[name="name"]').val(), // Adjust selectors for Agami
            // Agami likely uses different input names than WC.
            // Assumption: Generic names. 
            // Better to inspect Agami or just use generic selectors.
            phone: $('input[name="phone"]').val() || $('input[name="shipping_address[phone]"]').val(),
            email: $('input[name="email"]').val(),
            address: $('textarea[name="shipping_address[address]"]').val() || $('input[name="address"]').val()
        };

        if (!data.phone) return;

        $.ajax({
            url: '/api/bizbot/save-cart',
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (res) {
                console.log('BizBot: Cart saved');
            }
        });
    }

    $('form.checkout-form input, form.checkout-form textarea').on('change keyup', function () {
        clearTimeout(timer);
        timer = setTimeout(saveCart, 2000);
    });
});
