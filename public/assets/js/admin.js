var ADMIN_URL = 'http://localhost/ecommerce-5th/public/admin/';

$(document).ready(function() {
    // Auto dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);

    // Force logout polling - check every 30 seconds
    setInterval(function() {
        $.ajax({
            url: ADMIN_URL + 'check_session.php',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                if (!data.active && data.redirect) {
                    window.location.href = data.redirect;
                }
            }
        });
    }, 30000);

    // Tab/window close → logout via beacon
    window.addEventListener('beforeunload', function() {
        navigator.sendBeacon(ADMIN_URL + 'end-session.php');
    });

    // Confirm dialogs for delete actions
    $(document).on('click', '[data-confirm]', function(e) {
        var message = $(this).data('confirm') || 'Are you sure?';
        if (!confirm(message)) {
            e.preventDefault();
        }
    });

    // Toggle sidebar on mobile
    $('#sidebarToggle').on('click', function() {
        $('.admin-sidebar').toggleClass('show');
    });
});

// Global confirm delete helper
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}
