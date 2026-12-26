// Stock Management - Custom scripts

document.addEventListener('DOMContentLoaded', function () {
    // Automatically hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Price formatting (dot as decimal separator)
    const priceInputs = document.querySelectorAll('input[data-mask="price"]');
    priceInputs.forEach(function (input) {
        input.addEventListener('blur', function () {
            let val = this.value.replace(/[^0-9.,]/g, '').replace(',', '.');
            if (val !== '') {
                this.value = parseFloat(val).toFixed(2);
            }
        });
    });
});
