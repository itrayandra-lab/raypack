@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <form action="{{ route('cash-flows.update', $cashFlow->id) }}" method="POST" enctype="multipart/form-data" id="cf-form">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Divisi</label>
                                <input type="text" class="form-control" value="{{ $userDivision?->division_name ?? '-' }}" readonly>
                                <input type="hidden" name="division_id" value="{{ $userDivision?->id }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tanggal Transaksi <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" class="form-control" value="{{ $cashFlow->transaction_date->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipe <span class="text-danger">*</span></label>
                                <select name="flow_type" class="form-control" required>
                                    <option value="">Pilih Tipe</option>
                                    <option value="debit" {{ $cashFlow->flow_type === 'debit' ? 'selected' : '' }}>Debit — Uang Masuk</option>
                                    <option value="credit" {{ $cashFlow->flow_type === 'credit' ? 'selected' : '' }}>Kredit — Uang Keluar</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kategori <span class="text-danger">*</span></label>
                                <select name="category" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <option value="debt" {{ $cashFlow->category === 'debt' ? 'selected' : '' }}>Utang</option>
                                    <option value="payment" {{ $cashFlow->category === 'payment' ? 'selected' : '' }}>Pembayaran</option>
                                    <option value="settlement" {{ $cashFlow->category === 'settlement' ? 'selected' : '' }}>Pelunasan</option>
                                    <option value="additional_cost" {{ $cashFlow->category === 'additional_cost' ? 'selected' : '' }}>Biaya Tambahan</option>
                                    <option value="return" {{ $cashFlow->category === 'return' ? 'selected' : '' }}>Retur</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jumlah (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="1" min="0" value="{{ (int) $cashFlow->amount }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Metode Pembayaran</label>
                                <select name="payment_method" class="form-control">
                                    <option value="">Pilih Metode</option>
                                    <option value="transfer_bank" {{ $cashFlow->payment_method === 'transfer_bank' ? 'selected' : '' }}>Transfer Bank</option>
                                    <option value="cash" {{ $cashFlow->payment_method === 'cash' ? 'selected' : '' }}>Tunai</option>
                                    <option value="kartu_kredit" {{ $cashFlow->payment_method === 'kartu_kredit' ? 'selected' : '' }}>Kartu Kredit</option>
                                    <option value="cek" {{ $cashFlow->payment_method === 'cek' ? 'selected' : '' }}>Cek</option>
                                    <option value="giro" {{ $cashFlow->payment_method === 'giro' ? 'selected' : '' }}>Giro</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Rekening Bank</label>
                                <select name="bank_account_id" class="form-control select2-bank">
                                    <option value="">Pilih Rekening</option>
                                    @foreach ($bankAccounts as $ba)
                                        <option value="{{ $ba->id }}" {{ $cashFlow->bank_account_id == $ba->id ? 'selected' : '' }}>{{ $ba->bank?->bank_name }} - {{ $ba->account_number }} ({{ $ba->account_name }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>File Bukti</label>
                                <input type="file" name="evidence_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="text-muted">Format: PDF, JPG, PNG. Maks 2MB. Kosongkan jika tidak ingin ganti.</small>
                                @if ($cashFlow->evidence_file)
                                    <br>
                                    <a href="{{ Storage::url($cashFlow->evidence_file) }}" target="_blank" class="btn btn-xs btn-info">
                                        <i class="fa fa-file"></i> Lihat File Saat Ini
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Deskripsi transaksi...">{{ $cashFlow->description }}</textarea>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <a href="{{ route('cash-flows.index') }}" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success" id="btn-submit">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2-bank').select2();

    $('#cf-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#btn-submit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        const formData = new FormData(this);
        formData.append('_method', 'PUT');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.redirect) {
                    window.location.href = res.redirect;
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    let msg = '';
                    $.each(errors, function (key, val) {
                        msg += val[0] + '<br>';
                    });
                    Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: msg });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Terjadi kesalahan' });
                }
            }
        });
    });
});
</script>
@endpush
