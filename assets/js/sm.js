/* Stock Manager - front-end behaviour */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var select = document.querySelector('[data-sm-stock-select]');
        var info = document.querySelector('[data-sm-stock-info]');
        var qty = document.querySelector('[data-sm-qty]');

        if (!select || !info || !qty) {
            return;
        }

        function refresh() {
            var option = select.options[select.selectedIndex];
            var stock = option ? parseInt(option.getAttribute('data-stock') || '0', 10) : 0;
            if (stock > 0) {
                info.textContent = 'Available stock: ' + stock + ' units';
                qty.max = stock;
            } else {
                info.textContent = '';
                qty.removeAttribute('max');
            }
        }

        select.addEventListener('change', refresh);
        refresh();
    });
})();
