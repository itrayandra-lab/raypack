@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Status Alert -->
        @if($sampleRequest->status === 'new')
            <div class="alert alert-info alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-info-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_new_alt') }}</h4>
                <p>{{ __('page.sample_alert_marketing_new') }}</p>
            </div>
        @elseif($sampleRequest->status === 'pending')
            <div class="alert alert-warning alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-clock-o"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_pending') }}</h4>
                <p>{{ __('page.sample_alert_marketing_pending') }}</p>
            </div>
        @elseif($sampleRequest->status === 'release')
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-check-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_release_alt') }}</h4>
                <p>{{ __('page.sample_alert_marketing_release') }}</p>
            </div>
        @elseif($sampleRequest->status === 'reject')
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-times-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_reject_alt') }}</h4>
                <p>{{ __('page.sample_alert_marketing_reject') }}</p>
            </div>
        @endif
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ __('page.sample_title_show') }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @if(in_array($sampleRequest->status, ['new', 'reject']))
                                <a href="{{ route('marketing.sample-requests.edit', $sampleRequest->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit"></i> {{ __('page.sample_btn_edit') }}
                                </a>
                                <button type="button" class="btn btn-primary btn-sm" id="submit-review-btn" data-id="{{ $sampleRequest->id }}">
                                    <i class="fa fa-paper-plane"></i> {{ __('page.sample_btn_submit_review') }}
                                </button>
                            @endif

                            <a href="{{ route('marketing.sample-requests.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> {{ __('page.sample_btn_back') }}
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Request Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-info-circle"></i> {{ __('page.sample_section_basic') }}</h4>
                        <hr>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_request_no') }}</strong></td>
                                <td>{{ $sampleRequest->no_request }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_customer') }}</strong></td>
                                <td>{{ $sampleRequest->customer->full_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_brand') }}</strong></td>
                                <td>{{ $sampleRequest->brand->brand_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Sales</strong></td>
                                <td>{{ $sampleRequest->customer->salesPic->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_product_name') }}</strong></td>
                                <td>{{ $sampleRequest->product_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_product_line') }}</strong></td>
                                <td>{{ $sampleRequest->type_request }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_category') }}</strong></td>
                                <td>{{ $sampleRequest->category->category_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_target_price') }}</strong></td>
                                <td>{{ $sampleRequest->target_price ? 'Rp ' . number_format($sampleRequest->target_price, 0, ',', '.') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_distribution') }}</strong></td>
                                <td>{{ $sampleRequest->distribution_channel }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_launch') }}</strong></td>
                                <td>{{ $sampleRequest->launching_schedule ? $sampleRequest->launching_schedule->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_mechanism') }}</strong></td>
                                <td>{{ $sampleRequest->appMech->name ?? '-' }}</td>
                            </tr>
                            <tr>
                            <tr>
                                <td><strong>{{ __('page.msr_th_status') }}</strong></td>
                                <td>
                                    @php
                                        $statusLabels = [
                                            'new' => __('page.sample_status_new_alt'),
                                            'pending' => __('page.sample_status_pending'),
                                            'release' => __('page.sample_status_release_alt'),
                                            'reject' => __('page.sample_status_reject_alt'),
                                            'cancel' => __('page.sample_status_cancel_alt')
                                        ];
                                        $statusColors = [
                                            'new' => 'badge-info',
                                            'pending' => 'badge-warning',
                                            'release' => 'badge-success',
                                            'reject' => 'badge-danger',
                                            'cancel' => 'badge-secondary'
                                        ];
                                    @endphp
                                    <span class="badge {{ $statusColors[$sampleRequest->status] ?? 'badge-secondary' }}">
                                        {{ $statusLabels[$sampleRequest->status] ?? $sampleRequest->status }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Product Details -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-cube"></i> {{ __('page.sample_section_details') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_purpose') }}:</strong></label>
                            <p>{{ $sampleRequest->product_purpose }}</p>
                        </div>
                    </div>
                </div>

                @if($sampleRequest->benchmark)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_benchmark') }}:</strong></label>
                            <p>{{ $sampleRequest->benchmark }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Product Specifications -->
                @if($sampleRequest->skin_type || $sampleRequest->product_application || $sampleRequest->color || $sampleRequest->fragrance || $sampleRequest->formulation)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-flask"></i> {{ __('page.sample_section_specs') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            @if($sampleRequest->skin_type)
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_skin_type') }}</strong></td>
                                <td>{{ $sampleRequest->skin_type }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->product_application)
                            <tr>
                                <td><strong>{{ __('page.sample_label_app_area') }}</strong></td>
                                <td>{{ $sampleRequest->product_application }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->color)
                            <tr>
                                <td><strong>{{ __('page.sample_label_color') }}</strong></td>
                                <td>{{ $sampleRequest->color }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            @if($sampleRequest->fragrance)
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_scent') }}</strong></td>
                                <td>{{ $sampleRequest->fragrance }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->formulation)
                            <tr>
                                <td><strong>{{ __('page.sample_label_texture') }}</strong></td>
                                <td>{{ $sampleRequest->formulation }}</td>
                            </tr>
                            @endif
                            @if($sampleRequest->netto_value)
                            <tr>
                                <td><strong>{{ __('page.sample_label_netto') }}</strong></td>
                                <td>{{ $sampleRequest->netto_value }} {{ $sampleRequest->nettoUom->symbol ?? '' }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>
                @endif

                @if($sampleRequest->active_ingredients)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_active_ingredients') }}:</strong></label>
                            <p>{{ $sampleRequest->active_ingredients }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Packaging -->
                @if($sampleRequest->primary_packaging_names || $sampleRequest->secondary_packaging_names)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-archive"></i> {{ __('page.sample_section_packaging') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        @if($sampleRequest->primary_packaging_names)
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_packaging') }}:</strong></label>
                            <ul class="list-unstyled">
                                @foreach($sampleRequest->primary_packaging_names as $name)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $name }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        @if(!empty($sampleRequest->secondary_packaging_names))
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_finishing') }}:</strong></label>
                            <ul class="list-unstyled">
                                @foreach($sampleRequest->secondary_packaging_names as $name)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $name }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_mechanism') }}:</strong></label>
                            <div style="background: #f9f9f9; border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
                                <i class="fa fa-hand-pointer-o text-primary"></i> {{ $sampleRequest->appMech->name ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Additional Information -->
                @if($sampleRequest->claim || $sampleRequest->how_to_use)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-file-text"></i> {{ __('page.sample_section_additional') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    @if($sampleRequest->claim)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_claims') }}:</strong></label>
                            <p>{{ $sampleRequest->claim }}</p>
                        </div>
                    </div>
                    @endif
                    @if($sampleRequest->how_to_use)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_usage') }}:</strong></label>
                            <p>{{ $sampleRequest->how_to_use }}</p>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Color Reference File -->
                @if($sampleRequest->color_reference_file)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-file-image-o"></i> Color Reference</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Color Reference File:</strong></label>
                            <div style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 4px;">
                                @php
                                    $fileExtension = strtolower(pathinfo($sampleRequest->color_reference_file, PATHINFO_EXTENSION));
                                    $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                @endphp
                                
                                @if($isImage)
                                    <div class="text-center">
                                        <img src="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                             alt="Color Reference" 
                                             class="img-responsive" 
                                             style="max-width: 400px; max-height: 400px; border: 1px solid #ddd; border-radius: 4px;">
                                    </div>
                                    <div class="text-center" style="margin-top: 10px;">
                                        <a href="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                           target="_blank" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fa fa-download"></i> Download Image
                                        </a>
                                    </div>
                                @else
                                    <div class="text-center">
                                        <i class="fa fa-file-pdf-o fa-5x text-danger"></i>
                                        <p style="margin-top: 10px;">
                                            <strong>{{ basename($sampleRequest->color_reference_file) }}</strong>
                                        </p>
                                        <a href="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                           target="_blank" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fa fa-download"></i> Download PDF
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Notes -->
                @if($sampleRequest->note_marketing || $sampleRequest->note_rnd)
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-comments"></i> {{ __('page.sample_section_notes') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    @if($sampleRequest->note_marketing)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_note_marketing') }}:</strong></label>
                            <div class="alert alert-info">
                                {{ $sampleRequest->note_marketing }}
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($sampleRequest->note_rnd)
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>{{ __('page.review_label_note') }}:</strong></label>
                            <div class="alert {{ $sampleRequest->status === 'release' ? 'alert-success' : 'alert-warning' }}">
                                {{ $sampleRequest->note_rnd }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Audit Trail -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary"><i class="fa fa-history"></i> {{ __('page.sample_section_history') }}</h4>
                        <hr>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_created_by') }}</strong></td>
                                <td>{{ $sampleRequest->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_created_at') }}</strong></td>
                                <td>{{ $sampleRequest->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <td width="40%"><strong>{{ __('page.sample_label_updated_by') }}</strong></td>
                                <td>{{ $sampleRequest->updater->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_updated_at') }}</strong></td>
                                <td>{{ $sampleRequest->updated_at ? $sampleRequest->updated_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Submit for review
    $('#submit-review-btn').on('click', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        Swal.fire({
            title: "{{ __('page.swal_submit_title') }}",
            text: "{{ __('page.swal_submit_text') }}",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: "{{ __('page.swal_submit_confirm') }}",
            cancelButtonText: "{{ __('page.swal_submit_cancel') }}"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('marketing.sample-requests.submit-review', ':id') }}".replace(':id', id),
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: "{{ __('page.swal_success_title') }}",
                            text: response.message,
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: "{{ __('page.swal_error_title') }}",
                            text: xhr.responseJSON?.message || 'Gagal submit request'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush