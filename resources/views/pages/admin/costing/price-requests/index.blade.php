@extends('layouts.admin.app')

@section('title', 'Permintaan Harga')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Permintaan Harga</h3>
            </div>
            <div class="panel-body">
                @can('create price requests')
                    <div style="margin-bottom:12px;">
                        <button type="button" class="btn btn-success" id="btn-open-price-request"><i class="fa fa-plus"></i> Ajukan Permintaan Harga</button>
                    </div>
                @endcan
                <table id="price-requests-table" class="table table-bordered table-striped" style="width:100%;">
                    <thead><tr><th>No</th><th>No Request</th><th>Customer</th><th>Jumlah Item</th><th>Penawaran Harga</th>@can('view all column price requests')<th>Diajukan Oleh</th><th>Tanggal</th>@endcan<th>Aksi</th></tr></thead>
                </table>
            </div>
        </div>
    </div>
</div>

@can('create price requests')
<div class="modal fade" id="modal-price-request" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="price-request-form" data-url="{{ route('costing.price-requests.store') }}">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title">Ajukan Permintaan Harga</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="customer_id">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-control" required></select>
                    </div>

                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                        <strong>Item Permintaan Harga</strong>
                        <button type="button" class="btn btn-default btn-sm" id="btn-add-price-request-item"><i class="fa fa-plus"></i> Tambah Item</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered" style="margin-bottom:0; table-layout:fixed; width:100%;">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width:50px;">No</th>
                                    <th style="width:35%;">No Formulasi <small class="text-muted">(opsional)</small></th>
                                    <th>Deskripsi Brief <span class="text-danger">*</span></th>
                                    <th class="text-center" style="width:70px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="price-request-items"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-price-request"><i class="fa fa-paper-plane"></i> Ajukan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="price-request-item-template">
    <tr class="price-request-item">
        <td class="text-center item-no"></td>
        <td>
            <select name="items[__INDEX__][formula_id]" class="form-control select-formula"></select>
        </td>
        <td>
            <textarea name="items[__INDEX__][description]" class="form-control" rows="2" maxlength="2000" required placeholder="Target harga, kemasan, volume, dan kebutuhan lain"></textarea>
        </td>
        <td class="text-center" style="vertical-align:middle;">
            <button type="button" class="btn btn-danger btn-xs btn-remove-price-request-item" title="Hapus item"><i class="fa fa-trash"></i></button>
        </td>
    </tr>
</template>
@endcan

@canany(['view quotations', 'create quotations', 'edit quotations', 'approve quotations'])
<div class="modal fade" id="modal-price-request-quotation" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="price-request-quotation-form">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title">Penawaran Harga</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="quotation_id">No Penawaran Harga <span class="text-danger">*</span></label>
                        <select name="quotation_id" id="quotation_id" class="form-control" required></select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btn-submit-price-request-quotation"><i class="fa fa-paper-plane"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
    var canViewAllColumns = @json(auth()->user()->can('view all column price requests'));
    var priceRequestTable = $('#price-requests-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('costing.price-requests.index') }}',
        order: [[1, 'desc']],
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'request_no', name: 'request_no' },
            { data: 'customer_name', name: 'customer_id', orderable: false },
            { data: 'items_count', name: 'items_count', orderable: false, searchable: false },
            { data: 'quotation_no', name: 'quotation_id', orderable: false },
            ...(canViewAllColumns ? [
                { data: 'requester', name: 'requested_by', orderable: false },
                { data: 'created_at', name: 'created_at' }
            ] : []),
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
        ]
    });

    @canany(['view quotations', 'create quotations', 'edit quotations', 'approve quotations'])
    // Penawaran Harga: pilih quotation di modal, simpan, lalu tabel di-reload di halaman ini.
    var quotationAction = { url: '' };

    $('#quotation_id').select2({
        width: '100%',
        placeholder: 'Cari no penawaran harga',
        dropdownParent: $('#modal-price-request-quotation'),
        ajax: {
            url: @json(route('costing.price-requests.quotation-search')),
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '', page: params.page || 1 }),
            processResults: data => data,
            cache: true
        }
    });

    $(document).on('click', '.btn-open-price-request-quotation', function () {
        quotationAction.url = this.dataset.url;
        var $select = $('#quotation_id');
        $select.empty();
        if (this.dataset.quotationId) {
            $select.append(new Option(this.dataset.quotationText, this.dataset.quotationId, true, true));
        }
        $select.trigger('change');
        $('#modal-price-request-quotation').modal('show');
    });

    $('#price-request-quotation-form').on('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('btn-submit-price-request-quotation');
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(quotationAction.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(this)
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (! response.ok) {
                    var firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstError || data.message || 'HTTP ' + response.status);
                }
                return data;
            });
        })
        .then(function (data) {
            $('#modal-price-request-quotation').modal('hide');
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
            priceRequestTable.ajax.reload(null, false);
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    });
    @endcan

    // Hapus: konfirmasi standar lalu DELETE lewat AJAX, tabel di-reload tanpa pindah halaman.
    $(document).on('click', '.btn-delete-price-request', function () {
        var btn = this;

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (! result.isConfirmed) return;

            var originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

            fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (! response.ok) throw new Error(data.message || 'HTTP ' + response.status);
                    return data;
                });
            })
            .then(function (data) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
                priceRequestTable.ajax.reload(null, false);
            })
            .catch(function (error) {
                Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    });

    @can('create price requests')
    var itemIndex = 0;

    function formulaSelect2(el) {
        $(el).select2({
            width: '100%',
            placeholder: 'Cari nomor formulasi (boleh kosong)',
            allowClear: true,
            dropdownParent: $('#modal-price-request'),
            ajax: {
                url: @json(route('costing.formula-search')),
                dataType: 'json',
                delay: 250,
                data: params => ({ q: params.term || '', page: params.page || 1 }),
                processResults: data => data,
                cache: true
            }
        });
    }

    function renumberPriceRequestItems() {
        $('#price-request-items .price-request-item').each(function (i) {
            $(this).find('.item-no').text(i + 1);
        });
    }

    function addPriceRequestItem() {
        var html = document.getElementById('price-request-item-template').innerHTML.trim()
            .replace(/__INDEX__/g, itemIndex++);
        var $item = $(html);
        $('#price-request-items').append($item);
        formulaSelect2($item.find('.select-formula'));
        renumberPriceRequestItems();
    }

    $('#customer_id').select2({
        width: '100%',
        placeholder: 'Cari customer',
        dropdownParent: $('#modal-price-request'),
        ajax: {
            url: @json(route('costing.customer-search')),
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '', page: params.page || 1 }),
            processResults: data => data,
            cache: true
        }
    });

    $('#btn-open-price-request').on('click', function () {
        $('#modal-price-request').modal('show');
    });

    $('#modal-price-request').on('shown.bs.modal', function () {
        if ($('#price-request-items .price-request-item').length === 0) {
            addPriceRequestItem();
        }
    });

    $('#btn-add-price-request-item').on('click', addPriceRequestItem);

    $('#price-request-items').on('click', '.btn-remove-price-request-item', function () {
        if ($('#price-request-items .price-request-item').length <= 1) {
            Swal.fire('Gagal!', 'Minimal satu item request harga.', 'error');
            return;
        }
        var $item = $(this).closest('tr');
        $item.find('select').each(function () { if ($(this).data('select2')) $(this).select2('destroy'); });
        $item.remove();
        renumberPriceRequestItems();
    });

    $('#price-request-form').on('submit', function (e) {
        e.preventDefault();
        var form = this;
        var btn = document.getElementById('btn-submit-price-request');
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(form.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(form)
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (! response.ok) {
                    var firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstError || data.message || 'HTTP ' + response.status);
                }
                return data;
            });
        })
        .then(function (data) {
            $('#modal-price-request').modal('hide');
            $('#price-request-items').empty();
            $('#customer_id').val(null).trigger('change');
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
            priceRequestTable.ajax.reload(null, false);
        })
        .catch(function (error) {
            Swal.fire('Gagal!', error.message || 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    });
    @endcan
</script>
@endpush
