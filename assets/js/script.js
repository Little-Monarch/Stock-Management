// Gestion de Stock - Scripts personnalisés

document.addEventListener('DOMContentLoaded', function () {
    // Masquer automatiquement les alertes après 5 secondes
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Formatage des prix (espace comme séparateur des milliers)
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
