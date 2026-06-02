@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            <a href="{{ route('products.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                @php
                    $formula = $product->formulation;
                    $steps = [
                        'sample-request' => ['icon' => 'fa-file-text-o', 'title' => 'Sample Request', 'exists' => $formula && $formula->sampleRequest, 'status' => $formula && $formula->sampleRequest ? $formula->sampleRequest->status_label : null],
                        'formulation' => ['icon' => 'fa-flask', 'title' => 'Formulasi', 'exists' => (bool)$formula, 'status' => $formula ? $formula->status_label : null],
                        'specification' => ['icon' => 'fa-list-alt', 'title' => 'Spesifikasi', 'exists' => $formula && $formula->specification, 'status' => $formula && $formula->specification ? $formula->specification->status_label : null],
                        'procedures' => ['icon' => 'fa-cogs', 'title' => 'Prosedur', 'exists' => $formula && $formula->procedures->count() > 0, 'status' => $formula && $formula->procedures->count() > 0 ? $formula->procedures->count().' Step' : null],
                        'product-approval' => ['icon' => 'fa-check-circle', 'title' => 'Approval', 'exists' => $formula && $formula->productApproval, 'status' => $formula && $formula->productApproval ? $formula->productApproval->status : null],
                        'bpom' => ['icon' => 'fa-tag', 'title' => 'BPOM', 'exists' => $formula && $formula->bpomProducts->count() > 0, 'status' => $formula && $formula->bpomProducts->count() > 0 ? 'Registered' : null],
                        'delivery' => ['icon' => 'fa-truck', 'title' => 'Delivery', 'exists' => $formula && $formula->deliveryItems->count() > 0, 'status' => $formula && $formula->deliveryItems->count() > 0 ? $formula->deliveryItems->first()->delivery->status_delivery ?? '-' : null],
                        'purchase-order' => ['icon' => 'fa-shopping-cart', 'title' => 'PO', 'exists' => $formula && $formula->purchaseOrderItems->count() > 0, 'status' => $formula && $formula->purchaseOrderItems->count() > 0 ? $formula->purchaseOrderItems->first()->purchaseOrder->statusOrder->name ?? '-' : null],
                    ];

                    $totalSteps = count($steps);
                    $completedSteps = 0;
                    $activeFound = false;
                    $activeKey = null;
                    foreach ($steps as $key => $step) {
                        $steps[$key]['is_completed'] = $step['exists'];
                        if ($step['exists']) {
                            $completedSteps++;
                            $steps[$key]['is_active'] = false;
                        } elseif (!$activeFound) {
                            $steps[$key]['is_active'] = true;
                            $activeFound = true;
                            $activeKey = $key;
                        } else {
                            $steps[$key]['is_active'] = false;
                        }
                    }
                    if (!$activeKey) $activeKey = array_key_last($steps);
                    $trackFill = $totalSteps > 1 ? round(($completedSteps / ($totalSteps - 1)) * 100) : 0;
                @endphp

                <div class="stepper-wrapper">
                    <div class="stepper-header">
                        <div class="stepper-product-info">
                            <div class="stepper-product-name">{{ $product->name }}</div>
                            <div class="stepper-product-meta">
                                <span>{{ $product->sku_code ?? '-' }}</span>
                                <span class="meta-divider">|</span>
                                <span>{{ $product->brand->brand_name ?? '-' }}</span>
                                <span class="meta-divider">|</span>
                                <span>{{ $product->category->name ?? '-' }}</span>
                            </div>
                        </div>
                        <div class="stepper-progress">
                            <div class="stepper-progress-text">{{ $completedSteps }}/{{ $totalSteps }} langkah</div>
                            <div class="stepper-progress-bar">
                                <div class="stepper-progress-fill" style="width:{{ $totalSteps > 0 ? round(($completedSteps / $totalSteps) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="stepper-steps">
                        <div class="stepper-track">
                            <div class="stepper-track-fill" style="width:{{ $trackFill }}%"></div>
                        </div>
                        @foreach($steps as $key => $step)
                            @php
                                $stClass = $step['is_completed'] ? 'st-done' : ($step['is_active'] ? 'st-active' : 'st-pending');
                            @endphp
                            <div class="stepper-step {{ $stClass }}" data-step="{{ $key }}">
                                <div class="stepper-circle">
                                    @if($step['is_completed'])
                                        <i class="fa fa-check"></i>
                                    @else
                                        <span>{{ $loop->iteration }}</span>
                                    @endif
                                </div>
                                <div class="stepper-label">{{ $step['title'] }}</div>
                                @if($step['status'])
                                    <div class="stepper-status">{!! $step['status'] !!}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="stepper-detail" id="stepper-detail">
                        <div class="stepper-detail-placeholder">
                            <i class="fa fa-hand-pointer-o"></i>
                            <p>Klik salah satu step di atas untuk melihat detail</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.stepper-wrapper {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
}

/* ── Header ── */
.stepper-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    background: linear-gradient(135deg, #f8f9ff 0%, #fff 100%);
    border-bottom: 1px solid #e9ecef;
}
.stepper-product-name {
    font-size: 16px;
    font-weight: 700;
    color: #1a1a2e;
}
.stepper-product-meta {
    font-size: 12px;
    color: #8898aa;
    margin-top: 2px;
}
.meta-divider {
    margin: 0 8px;
    color: #d0d4d8;
}
.stepper-progress {
    text-align: right;
    min-width: 140px;
}
.stepper-progress-text {
    font-size: 12px;
    font-weight: 600;
    color: #555;
    margin-bottom: 4px;
}
.stepper-progress-bar {
    height: 6px;
    background: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
}
.stepper-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    border-radius: 3px;
    transition: width 0.8s ease;
}

/* ── Steps ── */
.stepper-steps {
    position: relative;
    display: flex;
    padding: 28px 40px 20px;
    background: #fafbfc;
    border-bottom: 1px solid #e9ecef;
}

/* Continuous track line behind circles */
.stepper-track {
    position: absolute;
    top: 47px;
    left: 60px;
    right: 60px;
    height: 3px;
    background: #e0e4e8;
    border-radius: 2px;
    z-index: 0;
}
.stepper-track-fill {
    height: 100%;
    border-radius: 2px;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.6s ease;
}

/* Each step sits on top of the track */
.stepper-step {
    position: relative;
    z-index: 1;
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    cursor: pointer;
    user-select: none;
    transition: all 0.2s;
}
.stepper-step:hover .stepper-circle {
    transform: scale(1.08);
}
.stepper-step.st-pending {
    opacity: 0.45;
}
.stepper-step.st-pending:hover {
    opacity: 0.65;
}

/* Circle node */
.stepper-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.3s;
    flex-shrink: 0;
    background: #fafbfc;
    position: relative;
}
/* Cover the track behind each circle */
.stepper-circle::after {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 50%;
    background: #fafbfc;
    z-index: -1;
}

/* ── States ── */
.stepper-step.st-done .stepper-circle {
    background: #28a745;
    color: #fff;
    box-shadow: 0 2px 6px rgba(40,167,69,0.3);
}
.stepper-step.st-done .stepper-circle::after {
    background: transparent;
}

.stepper-step.st-active .stepper-circle {
    background: #007bff;
    color: #fff;
    box-shadow: 0 0 0 4px rgba(0,123,255,0.15);
    animation: stepper-pulse 2s infinite;
}
.stepper-step.st-active .stepper-circle::after {
    background: transparent;
}

.stepper-step.st-pending .stepper-circle {
    background: #fff;
    color: #adb5bd;
    border: 2px solid #d0d4d8;
}
.stepper-step.st-pending .stepper-circle::after {
    background: transparent;
}

/* ── Selected state (clicked) ── */
.stepper-step.st-selected .stepper-circle {
    box-shadow: 0 0 0 4px rgba(0,123,255,0.25), 0 0 0 8px rgba(0,123,255,0.08);
}
.stepper-step.st-done.st-selected .stepper-circle {
    box-shadow: 0 0 0 4px rgba(40,167,69,0.25), 0 0 0 8px rgba(40,167,69,0.08);
}

@keyframes stepper-pulse {
    0%, 100% { box-shadow: 0 0 0 4px rgba(0,123,255,0.15); }
    50% { box-shadow: 0 0 0 8px rgba(0,123,255,0.08); }
}

.stepper-label {
    font-size: 11px;
    font-weight: 600;
    color: #333;
    margin-top: 7px;
    text-align: center;
    line-height: 1.3;
}
.stepper-step.st-done .stepper-label { color: #155724; }
.stepper-step.st-active .stepper-label { color: #004085; }
.stepper-step.st-pending .stepper-label { color: #8898aa; }

.stepper-status {
    font-size: 9px;
    margin-top: 2px;
}
.stepper-step.st-done .stepper-status { color: #28a745; }
.stepper-step.st-active .stepper-status { color: #007bff; }
.stepper-step.st-pending .stepper-status { color: #adb5bd; }

/* ── Detail Panel ── */
.stepper-detail {
    padding: 20px 24px;
    min-height: 120px;
    background: #fff;
}
.stepper-detail-placeholder {
    text-align: center;
    padding: 40px 20px;
    color: #adb5bd;
}
.stepper-detail-placeholder i {
    font-size: 36px;
    display: block;
    margin-bottom: 10px;
}
.stepper-detail-placeholder p {
    font-size: 14px;
    margin: 0;
}
.stepper-loading {
    text-align: center;
    padding: 30px;
    color: #8898aa;
}
.stepper-loading i {
    font-size: 24px;
    display: block;
    margin-bottom: 8px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const productId = {{ $product->id }};
    const $detail = $('#stepper-detail');

    $('.stepper-step').on('click', function() {
        const step = $(this).data('step');

        $('.stepper-step').removeClass('st-selected');
        $(this).addClass('st-selected');

        $detail.html('<div class="stepper-loading"><i class="fa fa-spinner fa-spin"></i>Memuat data...</div>');

        $.ajax({
            url: '{{ route("products.monitoring-detail", [":id", ":step"]) }}'
                .replace(':id', productId)
                .replace(':step', step),
            method: 'GET',
            success: function(response) {
                $detail.html(response.html);
            },
            error: function() {
                $detail.html('<div class="alert alert-danger" style="margin:0;">Gagal memuat data.</div>');
            }
        });
    });


});
</script>
@endpush