$(document).ready(function() {
    $('body').on('click', '#get-qrcode', function(e) {
    	console.log("");
        e.preventDefault();
        let url = $(this).data('url');
        $.ajax({
            url: url,
            method: "POST",
            dataType: "JSON",
            data: {
                order_num: $(this).data('order')
            },
            success: function(res) {
                window.location.replace(res.result.confirmation_url);
            },
            error: function(err) {
                console.error(err);
            }
        });
    });

    $('body').on('click', '.modal-trigger', (e) => {
        e.preventDefault();
        let target = new URL(e.currentTarget.href);
        let hash = target.hash;
        $(hash).addClass('open');
    });

    $('body').on('click', '.modal-close', (e) => {
        e.preventDefault();
        let target = new URL(e.currentTarget.href);
        let hash = target.hash;
        $(hash).removeClass('open');
    });

    $('body').on('click', '#start-vendista', function(e) {
        $('#go-to-payment').addClass('hidden');
        $('#wait-payment').removeClass('hidden');
        $('#error-payment').addClass('hidden');
        console.log('ok');
        e.preventDefault();
        let url = $(this).data('url');
        $.ajax({
            url: url,
            method: "POST",
            dataType: "JSON",
            data: {
                order_id: $(this).data('orderid'),
                vendista_id: $(this).data('vendista')
            },
            success: function(res) {
                if(res.success){
                    $('#wait-payment').addClass('hidden');
                    $('#payment-success').removeClass('hidden');
                }else{
                    $('#wait-payment').addClass('hidden');
                    $('#error-payment').removeClass('hidden');
                    $('#error_text').html();
                    $('#error_text').html(res.error_text);
                    $('#go-to-payment').removeClass('hidden');
                }
            },
            error: function(err) {
                console.error(err);
                $('#wait-payment').addClass('hidden');
                $('#error-payment').removeClass('hidden');
                $('#error_text').html();
                $('#error_text').html("Системная ошибка");
                $('#go-to-payment').removeClass('hidden');
            }
        });
    });
});

function indicate(e){
    let li = e.currentTarget;
    document.querySelectorAll('.item-product-choose li').forEach(el => {
        el.classList.remove('offer-active');
    })
    li.classList.add('offer-active');
}

$('body').on('click', '.item-product-choose li', indicate);
