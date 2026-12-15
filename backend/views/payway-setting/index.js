(function () {
    'use strict';

    var modal = document.getElementById('setting-modal');
    var form = document.getElementById('setting-form');
    var keyInput = document.getElementById('setting-key');
    var labelView = document.getElementById('setting-label-view');
    var valueInput = document.getElementById('setting-value');
    var valueLabel = document.getElementById('setting-value-label');
    var hint = document.getElementById('setting-hint');
    var titleEl = document.getElementById('setting-modal-title');
    var saveBtn = document.getElementById('setting-save');

    document.querySelectorAll('.update-setting').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-key');
            var isSecret = btn.getAttribute('data-secret') === '1';
            var current = btn.getAttribute('data-current') || '';

            keyInput.value = key;
            labelView.textContent = key;
            valueInput.value = isSecret ? '' : current;
            valueInput.type = isSecret ? 'password' : 'text';
            valueInput.autocomplete = 'new-password';
            valueInput.placeholder = isSecret ? (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.enterFullSecret || 'Enter full value (masked on save)') : '';
            valueLabel.textContent = isSecret ? (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.newValueFull || 'New value (full)') : (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.value || 'Value');
            hint.textContent = isSecret
                ? (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.secretHint || 'Secret fields are masked on display. Type the full value; it will be stored in full.')
                : (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.plainHint || 'Stored as-is.');
            titleEl.textContent = (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.updatePrefix || 'Update ') + key;
            saveBtn.textContent = isSecret ? (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.saveSecret || 'Save secret') : (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.save || 'Save');

            var bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        saveBtn.disabled = true;
        saveBtn.textContent = (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.saving || 'Saving...');

        var fd = new FormData(form);

        fetch(window.SATYA_PAYWAY_SETTING_UPDATE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: 'Setting%5Bsetting_key%5D=' + encodeURIComponent(fd.get('Setting[setting_key]'))
                + '&Setting%5Bsetting_value%5D=' + encodeURIComponent(fd.get('Setting[setting_value]')),
        }).then(function (res) { return res.json(); }).then(function (data) {
            saveBtn.disabled = false;
            saveBtn.textContent = (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.save || 'Save');

            var bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) bsModal.hide();

            if (data.ok) {
                location.reload();
            } else {
                alert(data.error || (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.updateFailed || 'Update failed.'));
            }
        }).catch(function () {
            saveBtn.disabled = false;
            saveBtn.textContent = (window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.save || 'Save');
            alert(window.KAMPU_PAYWAY_I18N && window.KAMPU_PAYWAY_I18N.requestFailed || 'Request failed.');
        });
    });
})();
