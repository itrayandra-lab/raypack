<script>
$(document).on('click', '.btn-create-trial', function () {
    var btn = this;
    var originalHtml = btn.innerHTML;
    var fromCrp = btn.dataset.isCrp === '1';
    // Halaman detail CRP (data-allow-rnd="1") boleh memilih RnD, yang memakai formulasi sebelumnya sebagai patokan.
    var allowRnd = btn.dataset.allowRnd === '1';
    var onlyCrp = fromCrp && ! allowRnd;
    var options = onlyCrp
        ? { CRP: 'Customer Request Price' }
        : { LCA: 'Formulasi R&D (LCA)', CRP: 'Customer Request Price (CRP)' };

    Swal.fire({
        title: 'Buat Trial Baru',
        input: 'select',
        inputOptions: options,
        inputValue: onlyCrp ? 'CRP' : 'LCA',
        inputPlaceholder: 'Pilih jenis formulasi',
        showCancelButton: true,
        confirmButtonText: 'Buat Trial',
        cancelButtonText: 'Batal',
        inputValidator: function (value) {
            return value ? null : 'Pilih jenis formulasi terlebih dahulu.';
        }
    }).then(function (result) {
        if (!result.isConfirmed) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        var body = new FormData();
        body.append('is_customer_request_price', result.value === 'CRP' ? '1' : '0');
        if (btn.dataset.feedbackItemId) {
            body.append('feedback_item_id', btn.dataset.feedbackItemId);
        }

        fetch(btn.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) throw new Error(data.message || 'Gagal membuat trial.');
                return data;
            });
        })
        .then(function (data) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, timer: 1200, showConfirmButton: false })
                .then(function () {
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }

                    if ($.fn.DataTable) {
                        $('table.dataTable').each(function () {
                            if ($.fn.DataTable.isDataTable(this)) {
                                $(this).DataTable().ajax.reload(null, false);
                            }
                        });
                    }
                });
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan saat membuat trial.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    });
});
</script>
