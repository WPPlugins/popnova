jQuery(function ($) {
    var $modal = $('#bapopup-deactivate-modal');
    $('.bapopup-deactivate-link').on('click', function (e) {
        e.preventDefault();
        $modal.css('display', 'flex');
    });
    $('#bapopup-deactivate-cancel').on('click', function () {
        $modal.hide();
    });
    $('#bapopup-deactivate-submit').on('click', function () {
        $(this).prop('disabled', true);
        $.post(bapopupDeactivate.ajax, {
            action: 'bapopup_deactivate',
            type: $('input[name="bapopup_uninstall_type"]:checked').val(),
            nonce: bapopupDeactivate.nonce
        }).always(function () {
            window.location.reload();
        });
    });
});
