@extends('layouts.admin.app')
@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <a href="{{ route('prices.index', ['tab' => $tabSlug]) }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                    <div class="col-md-6 text-right">
                        @can('create raw prices')
                        @if($usesMoq || !$currentPrice)
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#addMoqModal">
                            <i class="fa fa-plus"></i> {{ $usesMoq ? 'Tambah MOQ' : 'Tambah Harga' }}
                        </button>
                        @endif
                        @endcan
                    </div>
                </div>

                <div class="well">
                    <div class="row">
                        <div class="col-md-12">
                            <h4 style="margin-top:0;">{{ $itemName }}</h4>
                            <span class="label label-primary">{{ $contextLabels[$contextType] ?? $contextType }}</span>
                            @unless($usesMoq)
                                <span class="text-muted" style="margin-left:10px;">Supplier: {{ $supplierName }}</span>
                            @endunless
                        </div>
                    </div>
                </div>

                <table class="table table-bordered table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:50px">#</th>
                            @if($usesMoq)
                            <th>Qty Awal</th>
                            <th>Qty Akhir</th>
                            @endif
                            <th>Harga /Pcs</th>
                            <th>Status</th>
                            <th style="width:150px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prices as $idx => $moq)
                        <tr class="{{ $moq->status === 'non_active' ? 'text-muted' : '' }}">
                            <td>{{ $idx + 1 }}</td>
                            @if($usesMoq)
                            <td>{{ number_format($moq->start_qty, 0, ',', '.') }}</td>
                            <td>{{ number_format($moq->end_qty, 0, ',', '.') }}</td>
                            @endif
                            <td>{{ $moq->currency_code ?: 'IDR' }} {{ rtrim(rtrim(number_format((float) $moq->price, 3, ',', '.'), '0'), ',') }}</td>
                            <td>
                                @if($moq->status === 'active')
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-secondary">Non Active</span>
                                @endif
                            </td>
                            <td>
                                @if($moq->status === 'active' && ($usesMoq || $moq->id === $currentPrice?->id))
                                    @can('edit raw prices')
                                    <button class="btn btn-primary btn-sm btn-edit-moq"
                                        data-id="{{ $moq->id }}"
                                        data-start-qty="{{ $moq->start_qty }}"
                                        data-end-qty="{{ $moq->end_qty }}"
                                        data-price="{{ $moq->price }}"
                                        data-currency-code="{{ $moq->currency_code ?: 'IDR' }}">
                                        <i class="fa fa-pencil"></i> Edit
                                    </button>
                                    @endcan
                                    @can('delete raw prices')
                                    <button class="btn btn-danger btn-sm btn-delete-moq" data-id="{{ $moq->id }}">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                    @endcan
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $usesMoq ? 6 : 4 }}" class="text-center text-muted">Belum ada data harga</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</div>

{{-- Add MOQ Modal --}}
@can('create raw prices')
<div class="modal fade" id="addMoqModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="addMoqForm">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Tambah Harga</h4>
                </div>
                <div class="modal-body">
                    @if($usesMoq)
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Awal <span class="text-danger">*</span></label>
                                <input type="number" name="start_qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Akhir <span class="text-danger">*</span></label>
                                <input type="number" name="end_qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Harga /Pcs <span class="text-danger">*</span></label>
                                <input type="text" class="form-control price-amount-input" inputmode="decimal" autocomplete="off" placeholder="Contoh: 1.000,001" required>
                                <input type="hidden" name="price" class="price-amount-value">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mata Uang <span class="text-danger">*</span></label>
                                <select name="currency_code" class="form-control" required>
                                    <option value="">Memuat mata uang...</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

{{-- Edit MOQ Modal --}}
@can('edit raw prices')
<div class="modal fade" id="editMoqModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="editMoqForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Edit Harga</h4>
                </div>
                <div class="modal-body">
                    @if($usesMoq)
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Awal <span class="text-danger">*</span></label>
                                <input type="number" name="start_qty" id="edit-start-qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Qty Akhir <span class="text-danger">*</span></label>
                                <input type="number" name="end_qty" id="edit-end-qty" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="form-group">
                        <label>Harga /Pcs <span class="text-danger">*</span></label>
                        <input type="text" id="edit-price" class="form-control price-amount-input" inputmode="decimal" autocomplete="off" placeholder="Contoh: 1.000,001" required>
                        <input type="hidden" name="price" class="price-amount-value">
                    </div>
                    <div class="form-group">
                        <label>Mata Uang <span class="text-danger">*</span></label>
                        <select name="currency_code" id="edit-currency-code" class="form-control" required>
                            <option value="">Memuat mata uang...</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var contextType = '{{ $contextType }}';
    var contextId = '{{ $contextId }}';
    var usesMoq = @json($usesMoq);
    var baseUrl = '{{ url("portal/prices") }}/' + contextType + '/' + contextId;
    var currencyOptionsUrl = '{{ route("prices.currency-options") }}';
    var csrfToken = '{{ csrf_token() }}';

    function parsePriceInput(value) {
        var input = String(value).replace(/[^\d.,]/g, '');
        var commaIndex = input.lastIndexOf(',');
        var integerPart;
        var decimalPart = '';
        var hasDecimal = commaIndex >= 0;

        if (hasDecimal) {
            integerPart = input.slice(0, commaIndex).replace(/\D/g, '');
            decimalPart = input.slice(commaIndex + 1).replace(/\D/g, '').slice(0, 3);
        } else {
            var dotIndex = input.lastIndexOf('.');
            var trailingDigits = dotIndex >= 0 ? input.length - dotIndex - 1 : 0;
            var dotIsDecimal = input.indexOf('.') === dotIndex && trailingDigits > 0 && trailingDigits < 3;
            integerPart = (dotIsDecimal ? input.slice(0, dotIndex) : input).replace(/\D/g, '');
            if (dotIsDecimal) {
                hasDecimal = true;
                decimalPart = input.slice(dotIndex + 1).replace(/\D/g, '').slice(0, 3);
            }
        }

        integerPart = integerPart.replace(/^0+(?=\d)/, '');
        var displayInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var display = displayInteger + (hasDecimal ? ',' + decimalPart : '');
        var numericValue = integerPart + (hasDecimal && decimalPart ? '.' + decimalPart : '');

        return { display: display, value: numericValue };
    }

    function formatPriceValue(value) {
        var normalized = String(value || '0').trim();
        if (normalized.indexOf(',') >= 0) {
            normalized = normalized.replace(/\./g, '').replace(',', '.');
        }
        var parts = normalized.split('.');
        var integerPart = (parts[0] || '0').replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        var decimalPart = (parts[1] || '').replace(/\D/g, '').slice(0, 3).replace(/0+$/, '');
        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return integerPart + (decimalPart ? ',' + decimalPart : '');
    }

    $(document).on('input', '.price-amount-input', function () {
        var parsed = parsePriceInput(this.value);
        this.value = parsed.display;
        $(this).siblings('.price-amount-value').val(parsed.value);
    });

    $('#addMoqModal, #editMoqModal').on('show.bs.modal', function () {
        var $modal = $(this);
        var $form = $modal.find('form');
        var $currencySelect = $form.find('[name=currency_code]');
        var $submitButton = $form.find('button[type=submit]');
        var selectedCurrency = $modal.data('selected-currency') || '';
        $modal.removeData('selected-currency');
        $submitButton.prop('disabled', true);
        $currencySelect.empty().append($('<option>', {
            value: '',
            text: 'Memuat mata uang...'
        }));

        $.getJSON(currencyOptionsUrl)
            .done(function (currencies) {
                $currencySelect.empty().append($('<option>', {
                    value: '',
                    text: 'Pilih mata uang'
                }));
                $.each(currencies, function (_, currency) {
                    $currencySelect.append($('<option>', {
                        value: currency.code,
                        text: currency.label
                    }));
                });

                if (selectedCurrency && !$currencySelect.find('option').filter(function () {
                    return this.value === selectedCurrency;
                }).length) {
                    $currencySelect.append($('<option>', {
                        value: selectedCurrency,
                        text: selectedCurrency + ' (mata uang tersimpan)'
                    }));
                }
                $currencySelect.val(selectedCurrency);
                $submitButton.prop('disabled', false);

                if (!currencies.length) {
                    Swal.fire('Mata uang belum tersedia', 'Tambahkan parameter dengan jenis Kurs dan status Aktif di Parameter Biaya.', 'warning');
                }
            })
            .fail(function (xhr) {
                $currencySelect.empty().append($('<option>', {
                    value: '',
                    text: 'Gagal memuat mata uang'
                }));
                Swal.fire('Gagal memuat mata uang', xhr.responseJSON?.message || 'Daftar Kurs dari Parameter Biaya tidak dapat dimuat.', 'error');
            });
    });

    $('#addMoqForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        $form.find('.price-amount-input').trigger('input');
        var $btn = $form.find('button[type=submit]');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: baseUrl,
            type: 'POST',
            data: $form.serialize(),
        })
        .done(function (res) {
            window.location.href = res.redirect;
        })
        .fail(function (xhr) {
            var msg = xhr.responseJSON?.message || 'Gagal menyimpan data.';
            Swal.fire('Error', msg, 'error');
        })
        .always(function () {
            $btn.prop('disabled', false).html('Simpan');
        });
    });

    $(document).on('click', '.btn-edit-moq', function (e) {
        e.preventDefault();
        var btn = $(this);
        if (usesMoq) {
            $('#edit-start-qty').val(btn.data('start-qty'));
            $('#edit-end-qty').val(btn.data('end-qty'));
        }
        $('#edit-price').val(formatPriceValue(btn.data('price'))).trigger('input');
        $('#editMoqModal').data('selected-currency', btn.data('currency-code') || '');
        $('#editMoqForm').attr('action', baseUrl + '/' + btn.data('id'));
        $('#editMoqModal').modal('show');
    });

    $('#editMoqForm').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        $form.find('.price-amount-input').trigger('input');
        var $btn = $form.find('button[type=submit]');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize() + '&_method=PUT',
        })
        .done(function (res) {
            window.location.href = res.redirect;
        })
        .fail(function (xhr) {
            var msg = xhr.responseJSON?.message || 'Gagal menyimpan data.';
            Swal.fire('Error', msg, 'error');
        })
        .always(function () {
            $btn.prop('disabled', false).html('Simpan Perubahan');
        });
    });

    $(document).on('click', '.btn-delete-moq', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Harga?',
            text: 'Status akan berubah menjadi non active.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.isConfirmed) {
                $.ajax({
                    url: baseUrl + '/' + id,
                    type: 'POST',
                    data: { _token: csrfToken, _method: 'DELETE' }
                })
                .done(function () {
                    window.location.reload();
                })
                .fail(function (xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus data.', 'error');
                });
            }
        });
    });
});
</script>
@endpush
