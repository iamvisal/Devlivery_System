(function () {
    'use strict';

    var form = document.getElementById('collection-form');
    var saveBtn = document.getElementById('collection-save');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        saveBtn.disabled = true;
        saveBtn.textContent = 'Recording…';

        var fd = new FormData(form);

        fetch(window.SATYA_CASH_COLLECTION_CREATE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: 'driver_id=' + encodeURIComponent(fd.get('driver_id'))
                + '&amount=' + encodeURIComponent(fd.get('amount'))
                + '&currency=' + encodeURIComponent(fd.get('currency'))
                + '&receipt_no=' + encodeURIComponent(fd.get('receipt_no'))
                + '&note=' + encodeURIComponent(fd.get('note')),
        }).then(function (res) { return res.json(); }).then(function (data) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Record';

            var bsModal = bootstrap.Modal.getInstance(document.getElementById('collection-modal'));
            if (bsModal) bsModal.hide();

            if (data.ok) {
                form.reset();
                location.reload();
            } else {
                alert(data.error || 'Could not record collection.');
            }
        }).catch(function () {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Record';
            alert('Request failed.');
        });
    });
})();
