(function () {
    'use strict';

    var config = window.OOMTAdminData || {};

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.oomt-reset-button');
        if (!button) {
            return;
        }

        if (!window.confirm(config.resetConfirm || 'Reset all plugin settings?')) {
            event.preventDefault();
        }
    });
})();
