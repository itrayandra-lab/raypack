{{--
    Buat / ubah spesifikasi langsung dari halaman pengecekan QC (modal).
    - Spesifikasi belum ada: banner peringatan + tombol Buat Spesifikasi.
    - Spesifikasi sudah ada: tombol Ubah Spesifikasi (modal berisi spesifikasi saat ini); perubahan memperbarui
      spesifikasi (t_qc_specification_item) dan mengisi ulang kolom spesifikasi di lembar pemeriksaan.
    Variabel: $specCreate = [label, slug, exists, can, can_edit, url, key, id, subject, points, items, physical_form]
    Input spesifikasi di lembar pemeriksaan harus punya atribut data-point (sama dengan nama poin spesifikasi).
--}}
<div class="modal fade" id="specCreateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="spec-modal-title"></h4></div>
            <div class="modal-body">
                <p><strong>{{ $specCreate['subject'] }}</strong></p>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead><tr style="background:#bebebe;"><th class="text-center" style="width:50px;">No</th><th style="width:28%;">Tes</th><th>Spesifikasi</th><th style="width:24%;">Metode</th></tr></thead>
                        <tbody id="spec-create-body"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button><button type="button" id="btn-save-spec-create" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Spesifikasi</button></div>
        </div>
    </div>
</div>

<script>
$(function () {
    var SPEC = @json($specCreate);

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function sheetInputs(point) {
        return $('#form-qc input[data-point]').filter(function () { return $(this).data('point') === point; });
    }

    function renderBanner() {
        $('#spec-create-banner, #spec-edit-bar').remove();
        if (!SPEC.exists) {
            $('#form-qc').before($('<div class="alert alert-warning" id="spec-create-banner">' +
                '<i class="fa fa-exclamation-triangle"></i> <strong>' + esc(SPEC.label) + '</strong> untuk data ini belum dibuat. Spesifikasi masih bisa diisi manual di lembar pemeriksaan.' +
                (SPEC.can
                    ? ' <button type="button" class="btn btn-warning btn-sm" id="btn-open-spec-create" style="margin-left:8px;"><i class="fa fa-plus"></i> Buat Spesifikasi</button>'
                    : ' <strong>Anda tidak punya akses membuat spesifikasi; hubungi QC.</strong>') +
                '</div>'));
        } else if (SPEC.can_edit) {
            $('#form-qc .table-responsive').first().before($('<div id="spec-edit-bar" class="text-right" style="margin-bottom:8px;">' +
                '<button type="button" class="btn btn-default btn-sm" id="btn-open-spec-create"><i class="fa fa-edit"></i> Ubah Spesifikasi</button></div>'));
        }
    }
    renderBanner();

    $(document).on('click', '#btn-open-spec-create', function () {
        $('#spec-modal-title').text((SPEC.exists ? 'Ubah ' : 'Buat ') + SPEC.label);
        var rows = '';
        $.each(SPEC.points, function (i, p) {
            var cur = SPEC.exists ? (SPEC.items[p] || {}) : {};
            rows += '<tr><td class="text-center">' + (i + 1) + '</td>' +
                '<td>' + esc(p) + '<input type="hidden" class="sc-point" value="' + esc(p) + '"></td>' +
                '<td><input type="text" class="form-control input-sm sc-spec" value="' + esc(cur.specification) + '"></td>' +
                '<td><input type="text" class="form-control input-sm sc-method" value="' + esc(cur.method) + '"></td></tr>';
        });
        $('#spec-create-body').html(rows);
        if (!SPEC.exists) {
            // Spesifikasi baru: isian yang sudah diketik di lembar pemeriksaan jadi nilai awal.
            $('#spec-create-body tr').each(function () {
                var existing = sheetInputs($(this).find('.sc-point').val()).first().val();
                if (existing) { $(this).find('.sc-spec').val(existing); }
            });
        }
        $('#specCreateModal').modal('show');
    });

    $('#btn-save-spec-create').on('click', function () {
        var btn = this;
        var original = btn.innerHTML;
        var filled = $('#spec-create-body .sc-spec').filter(function () { return $.trim($(this).val()) !== ''; }).length;
        if (!filled) {
            Swal.fire('Data belum lengkap', 'Isi minimal satu spesifikasi.', 'warning');
            return;
        }

        var fd = new FormData();
        fd.append(SPEC.key, SPEC.id);
        if (SPEC.exists) {
            fd.append('_method', 'PUT');
            if (SPEC.physical_form) { fd.append('physical_form', SPEC.physical_form); }
        }
        $('#spec-create-body tr').each(function (i) {
            fd.append('items[' + i + '][specification_point]', $(this).find('.sc-point').val());
            fd.append('items[' + i + '][specification]', $(this).find('.sc-spec').val());
            fd.append('items[' + i + '][method]', $(this).find('.sc-method').val());
        });

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(SPEC.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok) {
                    var msg = data.message || 'HTTP ' + response.status;
                    if (data.errors) { msg = Object.values(data.errors)[0][0]; }
                    throw new Error(msg);
                }
                return data;
            });
        })
        .then(function (data) {
            var wasExisting = SPEC.exists;
            var items = {};
            $('#spec-create-body tr').each(function () {
                var point = $(this).find('.sc-point').val();
                var value = $.trim($(this).find('.sc-spec').val());
                items[point] = { specification: value, method: $.trim($(this).find('.sc-method').val()) };
                if (!value) return;
                // Spesifikasi diubah: kolom spesifikasi di lembar ikut diperbarui. Spesifikasi baru: hanya kolom yang kosong.
                sheetInputs(point).each(function () {
                    if (wasExisting || !$(this).val()) { $(this).val(value); }
                });
            });
            SPEC.items = items;
            SPEC.exists = true;
            // Simpan berikutnya memperbarui spesifikasi ini (PUT), bukan membuat baru.
            if (!wasExisting && data.id) { SPEC.url = SPEC.update_base.replace('__ID__', data.id); }
            $('#specCreateModal').modal('hide');
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: wasExisting ? 'Spesifikasi diperbarui' : 'Spesifikasi berhasil dibuat', showConfirmButton: false, timer: 2000 });
            renderBanner();
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    });
});
</script>
