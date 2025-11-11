@extends('layouts.admin.app')

@section('title', $page)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
           <div class="panel-heading d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="panel-title mb-2 mb-md-0">
                    {{ $requestSample->code }}
                </h3>

                @php
                    $statusMap = [
                        'new'     => ['text' => 'New / Belum Diproses R&D', 'style' => 'background-color:#0dcaf0; color:#000;'], 
                        'pending' => ['text' => 'Pending / Menunggu', 'style' => 'background-color:#ffc107; color:#000;'], 
                        'release' => ['text' => 'Release / Disetujui R&D', 'style' => 'background-color:#198754; color:#fff;'],
                        'reject'  => ['text' => 'Reject / Ditolak R&D', 'style' => 'background-color:#dc3545; color:#fff;'],
                        'cancel'  => ['text' => 'Cancel','style' => 'background-color:#212529; color:#fff;'],
                    ];

                    $status = $statusMap[$requestSample->status] ?? ['text' => ucfirst($requestSample->status), 'style' => 'background-color:#6c757d; color:#fff;'];
                @endphp

                <div class="status-container d-flex align-items-center">
                    <div class="me-2 fw-bold">STATUS REQUEST SAMPLE : &ensp;</div>
                    <span class="badge px-3 py-2" style="{{ $status['style'] }}">
                        {{ $status['text'] }}
                    </span>
                </div>
            </div>


            <div class="panel-body">
                <form id="requestSampleForm" action="{{ route('request-samples.update-status', $requestSample->id) }}" method="POST" style="margin: 10px 3px">
                    @csrf
                    @method('PUT')
                    <!-- STATUS -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="">Pilih Status</option>
                                    <option {{ $requestSample->status == 'pending' ? 'selected' : '' }} value="pending">Pending</option>
                                    <option {{ $requestSample->status == 'reject' ? 'selected' : '' }} value="reject">Reject</option>
                                    <option {{ $requestSample->status == 'release' ? 'selected' : '' }} value="release">Release</option>
                                </select>
                            </div>
                        </div>
                        <!-- === NOTE === -->
                        <div class="col-md-12">
                            <label for="status">Catatan ( Jika Ada )</label>
                            <div class="form-group">
                                <textarea id="note_rnd" name="note_rnd" class="form-control" rows="4" placeholder="Catatan tambahan...">{{ old('note_rnd', $requestSample->note_rnd) }}</textarea>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="text-right">
                        <a href="{{ route('request-samples.listRnd') }}" class="btn btn-default">Batal</a>
                        <button type="button" class="btn btn-success" id="saveBtn">Simpan Dan Kirim</button>
                        <button type="button" class="btn btn-success btn-loading" id="submitBtn" disabled>Menyimpan...</button>
                    </div>
                </form>

                <!-- Customer, Brand, Product Name, Type -->
                <h4 class="group-title">Basic Information</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td><strong>Customer</strong></td>
                            <td>{{ $requestSample->customer ? $requestSample->customer->prefix . ' ' . $requestSample->customer->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Brand</strong></td>
                            <td>{{ $requestSample->brand ? $requestSample->brand->code . ' ' . $requestSample->brand->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Product Name</strong></td>
                            <td>{{ $requestSample->product_name }}</td>
                        </tr>
                        <tr>
                            <td><strong>Type of Product</strong></td>
                            <td>{{ $requestSample->type_of_product ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Product Background -->
                <h4 class="group-title">Product Background</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td><strong>Product Purpose</strong></td>
                            <td>{{ $requestSample->product_purpose ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Product Category</strong></td>
                            <td>{{ $requestSample->category ? $requestSample->category->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Distribution Channel</strong></td>
                            <td>{{ $requestSample->distribution_channel ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Launching Schedule</strong></td>
                            <td>
                                {{ $requestSample->launch_schedule ? $requestSample->launch_schedule->translatedFormat('d F Y') : 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Product Application</strong></td>
                            <td>{{ $requestSample->product_application ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Product Concept -->
                <h4 class="group-title">Product Concept</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td><strong>Bench Mark</strong></td>
                            <td>{{ $requestSample->benchmark ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Target Price</strong></td>
                            <td>IDR {{ $requestSample->target_price ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Skin Type</strong></td>
                            <td>{{ $requestSample->skin_type ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Claim</strong></td>
                            <td>{{ $requestSample->claim ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- How to Use -->
                <h4 class="group-title">How to Use</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td>{{ $requestSample->how_to_use ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Product Specification -->
                <h4 class="group-title">Product Specification</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td><strong>Formulation</strong></td>
                            <td>{{ $requestSample->formulation ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Color</strong></td>
                            <td>{{ $requestSample->color ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Fragrance</strong></td>
                            <td>{{ $requestSample->fragrance ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Netto / Unit</strong></td>
                            <td>{{ $requestSample->netto }} {{ $requestSample->unit ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Primary Packaging</strong></td>
                            <td>{{ $requestSample->primaryPackaging ? $requestSample->primaryPackaging->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Secondary Packaging</strong></td>
                            <td>
                                @php
                                    $secondary = json_decode($requestSample->secondary_packaging_id, true) ?? [];
                                    $secondaryNames = \App\Models\Packagings::whereIn('id', $secondary)->pluck('name')->implode(', ');
                                @endphp
                                {{ $secondaryNames ?: 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Active Ingredients</strong></td>
                            <td>{{ $requestSample->active_ingredients ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Note -->
                <h4 class="group-title">Note</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td>{{ $requestSample->note ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Status and Timestamps -->
                <h4 class="group-title">Additional Information</h4>
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <td><strong>Dibuat Oleh</strong></td>
                            <td>{{ $requestSample->createdBy ? $requestSample->createdBy->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Diupdate Oleh</strong></td>
                            <td>{{ $requestSample->updatedBy ? $requestSample->updatedBy->name : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Dibuat Pada</strong></td>
                            <td>{{ $requestSample->created_at->translatedFormat('d F Y H:i:s') }}</td>
                        </tr>
                        <tr>
                            <td><strong>Diperbarui Pada</strong></td>
                            <td>{{ $requestSample->updated_at->translatedFormat('d F Y H:i:s') }}</td>
                        </tr>

                    </tbody>
                </table>

                <hr>
                <div class="text-right">
                    <a href="javascript:void(0)" onclick="history.back()" class="btn btn-default">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    #submitBtn {
        display: none;
    }
    .group-title {
        background-color: #337ab7;
        color: white;
        padding: 12px 18px;
        font-weight: bold;
        margin: 1px 0 15px 0;
        border-radius: 6px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        font-size: 18px;
        position: relative;
    }
    .group-title::before {
        content: "";
        position: absolute;
        top: 100%;
        left: 20px;
        border-width: 8px;
        border-style: solid;
        border-color: #337ab7 transparent transparent transparent;
    }
    .table td, .table th {
        vertical-align: middle;
    }
    .panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap; 
        gap: 8px;
    }

    .status-container {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
    }

    @media (max-width: 768px) {
        .panel-heading {
            flex-direction: column; 
            align-items: flex-start;
        }

        .status-container {
            width: 100%;
            justify-content: flex-start;
        }
    }
</style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#saveBtn').on('click', function() {
                const $saveBtn = $(this);
                const $submitBtn = $('#submitBtn');
                $saveBtn.hide();
                $submitBtn.show();

                $.ajax({
                    url: $('#requestSampleForm').attr('action'),
                    type: 'POST',
                    data: $('#requestSampleForm').serialize(),
                    success: function(response) {
                        $submitBtn.hide();
                        $saveBtn.show();
                        Swal.fire({
                            icon: 'success',
                            title: 'Sukses!',
                            text: response.message || 'Request Sample berhasil dibuat.',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            const currentUrl = window.location.href;

                            if (currentUrl.includes('/portal/rnd')) {
                                window.location.href = '/portal/rnd/request-samples/list-rnd';
                            } else {
                                window.location.href = '/portal/request-samples';
                            }

                        });
                    },
                    error: function(xhr) {
                        $submitBtn.hide();
                        $saveBtn.show();
                        let errors = xhr.responseJSON?.errors || {};
                        let msg = 'Terjadi kesalahan.';
                        if (errors) {
                            msg = Object.values(errors).flat().join('<br>');
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: msg,
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });
            
        });
    </script>
@endpush