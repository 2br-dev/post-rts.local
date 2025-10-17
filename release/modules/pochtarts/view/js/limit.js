$(document).ready(function(){
    var wrapper = $("#eridanUserAdress");
    $("input[type='radio']").on('change', function(){
        $.ajax({
            type: 'POST',
            data: {
                address: $(this).data('address'),
                warehouse : $(this).val()
            },
            url: $(this).data('url')
        });
    });
});
