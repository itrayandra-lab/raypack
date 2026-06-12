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
                <p>{{ __('page.sample_alert_rnd_new') }}</p>
            </div>
        @elseif($sampleRequest->status === 'pending')
            <div class="alert alert-warning" style="border-left: 5px solid #f39c12; background: #fff8e1; border-radius: 8px; box-shadow: 0 2px 8px rgba(243, 156, 18, 0.2);" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 style="color: #e67e22; margin-bottom: 10px;">
                    <i class="fa fa-clock-o" style="margin-right: 8px;"></i>
                    {{ __('page.msr_status_review') }}
                </h4>
                <p style="color: #8b6914; margin: 0;">
                    {{ __('page.sample_msg_pending_review') }}
                </p>
            </div>
        @elseif($sampleRequest->status === 'release')
            <div class="alert alert-success alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-check-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_release_alt') }}</h4>
                <p>{{ __('page.sample_msg_approved') }}</p>
            </div>
        @elseif($sampleRequest->status === 'reject')
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-times-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_reject_alt') }}</h4>
                <p>{{ __('page.sample_msg_rejected') }}</p>
            </div>
        @elseif($sampleRequest->status === 'hold')
            <div class="alert alert-warning alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4><i class="fa fa-pause-circle"></i> Status: Ditahan (Hold)</h4>
                @if($sampleRequest->note_rnd)
                    <p><strong>Alasan:</strong> {{ $sampleRequest->note_rnd }}</p>
                @endif
            </div>
        @endif
        
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $sampleRequest->no_request }}</h3>
            </div>
            <div class="panel-body">
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="pull-right">
                            @if(Auth::user()->hasRole('admin') || $sampleRequest->created_by == Auth::user()->id)
                                <a href="{{ route('rnd.sample-requests.edit', $sampleRequest->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit"></i> {{ __('page.sample_btn_edit') }}
                                </a>
                            @endif
                            <a href="{{ route('rnd.sample-requests.index') }}" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> {{ __('page.sample_btn_back') }}
                            </a>
                        </div>
                        <div class="clearfix"></div>
                        <hr>
                    </div>
                </div>

                <!-- Main Content Layout -->
                <div class="row">
                    <!-- Left Column - Request Details -->
                    <div class="col-md-8">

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
                                <td width="40%"><strong>{{ __('page.msr_th_no_request') }}</strong></td>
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
                                <td>
                                    {{ $sampleRequest->customer->salesPic->name ?? '-' }}
                                    @if(str_starts_with($sampleRequest->no_request, 'RND'))
                                        <br><small class="text-muted"><em>Produk Inovasi</em></small>
                                    @endif
                                </td>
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
                                <td><strong>{{ __('page.sample_label_formulation') }}</strong></td>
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
                        <div style="background: #fff8e1; border-left: 4px solid #f39c12; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">
                            <div style="font-weight: 700; color: #e67e22; font-size: 14px; margin-bottom: 6px;">
                                <i class="fa fa-flask" style="margin-right: 6px;"></i>
                                {{ __('page.sample_label_active_ingredients') }}
                            </div>
                            <div style="color: #333; font-size: 14px; line-height: 1.6; white-space: pre-line;">{{ $sampleRequest->active_ingredients }}</div>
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
                                @foreach($sampleRequest->primary_packaging_names as $packageName)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $packageName }}</li>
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
                                @foreach($sampleRequest->secondary_packaging_names as $packageName)
                                    <li><i class="fa fa-check-circle text-success"></i> {{ $packageName }}</li>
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
                @if($sampleRequest->claim || $sampleRequest->how_to_use || $sampleRequest->color_reference_file)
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
                
                @if($sampleRequest->color_reference_file)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label><strong>Color Reference File:</strong></label>
                            @php
                                $fileExtension = strtolower(pathinfo($sampleRequest->color_reference_file, PATHINFO_EXTENSION));
                                $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            @endphp
                            
                            @if($isImage)
                                <div>
                                    <img src="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                         alt="Color Reference" 
                                         style="max-width: 300px; max-height: 300px; border: 1px solid #ddd; border-radius: 4px; margin-top: 5px;">
                                </div>
                            @else
                                <div style="margin-top: 5px;">
                                    <a href="{{ asset('storage/' . $sampleRequest->color_reference_file) }}" 
                                       target="_blank" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fa fa-file-pdf-o"></i> {{ basename($sampleRequest->color_reference_file) }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endif
                @endif

                <!-- Notes + Riwayat di kolom kiri -->
                <div class="row" style="margin-top:10px;">
                    <div class="col-md-12">
                        @if($sampleRequest->note_marketing || $sampleRequest->note_rnd)
                        <h4 class="text-primary"><i class="fa fa-comments"></i> {{ __('page.sample_section_notes') }}</h4>
                        <hr style="margin-top:5px;">
                        @if($sampleRequest->note_marketing)
                        <div class="form-group">
                            <label><strong>{{ __('page.sample_label_note_marketing') }}:</strong></label>
                            <div class="alert alert-info">{{ $sampleRequest->note_marketing }}</div>
                        </div>
                        @endif
                        @if($sampleRequest->note_rnd)
                        <div class="form-group">
                            <label><strong>{{ __('page.review_label_note') }}:</strong></label>
                            <div class="alert {{ $sampleRequest->status === 'release' ? 'alert-success' : 'alert-warning' }}">
                                {{ $sampleRequest->note_rnd }}
                            </div>
                        </div>
                        @endif
                        @endif

                        <h4 class="text-primary" style="margin-top:10px;"><i class="fa fa-history"></i> {{ __('page.sample_section_history') }}</h4>
                        <hr style="margin-top:5px;">
                        <table class="table table-bordered table-condensed">
                            <tr>
                                <td width="30%"><strong>{{ __('page.sample_label_created_by') }}</strong></td>
                                <td>{{ $sampleRequest->creator->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_division') }}</strong></td>
                                <td>
                                    @if($sampleRequest->creator?->employee?->division)
                                        {{ $sampleRequest->creator->employee->division->division_name }}
                                        <span class="badge badge-info">{{ $sampleRequest->creator->employee->division->code_div }}</span>
                                    @else -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_created_at') }}</strong></td>
                                <td>{{ $sampleRequest->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_updated_by') }}</strong></td>
                                <td>{{ $sampleRequest->updater->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('page.sample_label_updated_at') }}</strong></td>
                                <td>{{ $sampleRequest->updated_at ? $sampleRequest->updated_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                    </div> <!-- End Left Column -->

                    <!-- Right Column - Review Section -->
                    <div class="col-md-4">
                        @if(in_array($sampleRequest->status, ['pending', 'hold']) && Auth::user()->can('edit rnd sample requests'))
                            <div class="panel panel-primary" style="border: 2px solid #3498db; border-radius: 10px; box-shadow: 0 4px 12px rgba(52, 152, 219, 0.15);">
                                <div class="panel-heading" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; border-radius: 8px 8px 0 0; position: relative;">
                                    <h4 class="panel-title" style="font-size: 16px; font-weight: 600; margin: 0;">
                                        <i class="fa fa-clipboard-check" style="margin-right: 8px;"></i> 
                                        {{ __('page.review_title') }}
                                    </h4>
                                    <span style="position: absolute; top: -8px; right: -8px; background: #e74c3c; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; animation: gentle-pulse 3s infinite;">
                                        <i class="fa fa-exclamation"></i>
                                    </span>
                                </div>
                                <div class="panel-body" style="background: #f8fbff; padding: 20px;">
                                    <div class="alert alert-info" style="background: #e3f2fd; border: 1px solid #bbdefb; color: #1565c0; margin-bottom: 20px; border-radius: 6px;">
                                        <h5 style="margin: 0 0 8px 0; font-weight: 600;">
                                            <i class="fa fa-info-circle" style="margin-right: 6px;"></i>
                                            {{ __('page.review_info_title') }}
                                        </h5>
                                        <p style="margin: 0; font-size: 14px;">{{ __('page.review_info_msg') }}</p>
                                    </div>

                                    <div style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #e3f2fd;">
                                        <ul style="margin: 0; padding-left: 18px; color: #555; font-size: 14px;">
                                            <li style="margin-bottom: 6px;"><strong style="color: #27ae60;">Approve</strong> - {{ __('page.review_instruction_approve') }}</li>
                                            <li style="margin-bottom: 6px;"><strong style="color: #e74c3c;">Reject</strong> - {{ __('page.review_instruction_reject') }}</li>
                                            <li style="margin-bottom: 6px;"><strong style="color: #f39c12;">Hold</strong> - Tahan sementara, alasan wajib diisi</li>
                                            <li><strong style="color: #3498db;">{{ __('page.sample_section_notes') }}</strong> - {{ __('page.review_instruction_note') }}</li>
                                        </ul>
                                    </div>

                                    <form action="{{ route('rnd.sample-requests.process-review', $sampleRequest->id) }}" method="POST" id="reviewForm">
                                        @csrf
                                        
                                        <div class="form-group">
                                            <label style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                                <i class="fa fa-gavel" style="margin-right: 6px;"></i> {{ __('page.review_label_decision') }} <span class="text-danger">*</span>
                                            </label>
                                            <select name="status" id="statusSelect" class="form-control" required style="border: 2px solid #3498db; border-radius: 6px; height: 42px; font-size: 15px;">
                                                <option value="">{{ __('page.review_option_select') }}</option>
                                                <option value="release">{{ __('page.review_option_approve') }}</option>
                                                <option value="reject">{{ __('page.review_option_reject') }}</option>
                                                <option value="hold">Hold - Tahan Sementara</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                                <i class="fa fa-comment-o" style="margin-right: 6px;"></i> {{ __('page.review_label_note') }} <span id="noteRequired" class="text-danger" style="display:none;">*</span>
                                            </label>
                                            <textarea name="note_rnd" id="noteRnd" class="form-control" rows="4" 
                                                style="border: 2px solid #95a5a6; border-radius: 6px; resize: vertical; font-size: 14px;"
                                                placeholder="{{ __('page.review_placeholder_note') }}"></textarea>
                                            <small id="noteHint" class="text-muted" style="font-size: 12px;">{{ __('page.review_note_optional') }}</small>
                                            <small id="noteHintHold" class="text-warning" style="font-size: 12px; display:none;"><i class="fa fa-exclamation-triangle"></i> Alasan hold wajib diisi</small>
                                        </div>
                                        
                                        <div class="form-group" style="margin-top: 20px;">
                                            <button type="submit" class="btn btn-primary btn-block" style="background: linear-gradient(135deg, #3498db, #2980b9); border: none; font-size: 16px; font-weight: 600; padding: 12px; border-radius: 6px; box-shadow: 0 2px 4px rgba(52, 152, 219, 0.3); transition: all 0.2s ease;">
                                                <i class="fa fa-paper-plane" style="margin-right: 8px;"></i> 
                                                {{ __('page.review_btn_submit') }}
                                            </button>
                                        </div>
                                    </form>
                                    <script>
                                    document.getElementById('statusSelect').addEventListener('change', function() {
                                        var noteField = document.getElementById('noteRnd');
                                        var noteRequired = document.getElementById('noteRequired');
                                        var noteHint = document.getElementById('noteHint');
                                        var noteHintHold = document.getElementById('noteHintHold');
                                        if (this.value === 'hold') {
                                            noteField.required = true;
                                            noteField.style.border = '2px solid #f39c12';
                                            noteRequired.style.display = 'inline';
                                            noteHint.style.display = 'none';
                                            noteHintHold.style.display = 'inline';
                                        } else {
                                            noteField.required = false;
                                            noteField.style.border = '2px solid #95a5a6';
                                            noteRequired.style.display = 'none';
                                            noteHint.style.display = 'inline';
                                            noteHintHold.style.display = 'none';
                                        }
                                    });
                                    </script>
                                </div>
                            </div>
                        @else
                            <!-- Status Information Panel -->
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h4 class="panel-title"><i class="fa fa-info-circle"></i> {{ __('page.sample_label_status_request') }}</h4>
                                </div>
                                <div class="panel-body">
                                    @if($sampleRequest->status === 'new')
                                        <div class="alert alert-info">
                                            <h5><i class="fa fa-info-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_new_alt') }}</h5>
                                            <p>{{ __('page.sample_alert_rnd_new') }}</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'release')
                                        <div class="alert alert-success">
                                            <h5><i class="fa fa-check-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_release_alt') }}</h5>
                                            <p>{{ __('page.sample_msg_approved') }}</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'reject')
                                        <div class="alert alert-danger">
                                            <h5><i class="fa fa-times-circle"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_reject_alt') }}</h5>
                                            <p>{{ __('page.sample_msg_rejected') }}</p>
                                        </div>
                                    @elseif($sampleRequest->status === 'cancel')
                                        <div class="alert alert-secondary">
                                            <h5><i class="fa fa-ban"></i> {{ __('page.sample_label_current_status') }}: {{ __('page.sample_status_cancel_alt') }}</h5>
                                            <p>{{ __('page.sample_msg_cancelled') }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Diskusi â€” di bawah card Review --}}
                        <div class="panel panel-default" style="margin-top:15px;">
                            <div class="panel-heading" style="background:#f8f9fa;padding:10px 15px;display:flex;align-items:center;justify-content:space-between;">
                                <h4 class="panel-title" style="margin:0;font-size:14px;font-weight:600;">
                                    <i class="fa fa-comments text-primary"></i> Diskusi
                                </h4>
                                <button id="btn-expand-chat" title="Perbesar" style="background:none;border:none;cursor:pointer;color:#3498db;font-size:15px;padding:0;line-height:1;">
                                    <i class="fa fa-expand"></i>
                                </button>
                            </div>
                            <div class="panel-body" style="padding:12px;display:flex;flex-direction:column;">
                                <div id="chat-box" style="height:500px;overflow-y:auto;background:#eef2f7;border:1px solid #dee2e6;border-radius:8px;padding:12px;margin-bottom:8px;">
                                    <div id="chat-loading" class="text-center text-muted" style="padding:20px;">
                                        <i class="fa fa-spinner fa-spin"></i> Memuat...
                                    </div>
                                    <div id="chat-messages"></div>
                                </div>
                                <div id="reply-preview" style="display:none;background:#e3f2fd;border-left:3px solid #3498db;padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:12px;">
                                    <span class="text-muted">Membalas <strong id="reply-sender"></strong>:</span>
                                    <span id="reply-body" style="font-style:italic;"></span>
                                    <button type="button" id="cancel-reply" class="close" style="float:right;font-size:13px;">&times;</button>
                                    <input type="hidden" id="reply-to-id" value="">
                                </div>
                                <div style="display:flex;gap:6px;align-items:flex-end;">
                                    <textarea id="chat-input" class="form-control" rows="2" placeholder="Tulis pesan..." style="resize:none;border-radius:8px;flex:1;font-size:12px;"></textarea>
                                    <button id="chat-send" class="btn btn-primary btn-xs" style="border-radius:8px;padding:10px 12px;">
                                        <i class="fa fa-paper-plane"></i>
                                    </button>
                                </div>
                                <small class="text-muted" style="font-size:10px;">Enter kirim Â· Shift+Enter baris baru</small>
                            </div>
                        </div>

                        {{-- Fullscreen Modal Diskusi --}}
                        <div id="diskusi-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:9998;"></div>
                        <div id="diskusi-fullscreen" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);width:92%;max-width:960px;height:88vh;background:#fff;border-radius:12px;box-shadow:0 24px 64px rgba(0,0,0,0.35);z-index:9999;flex-direction:column;">
                            <div style="padding:14px 18px;border-bottom:1px solid #dee2e6;display:flex;align-items:center;justify-content:space-between;background:#f8f9fa;border-radius:12px 12px 0 0;">
                                <h4 style="margin:0;font-size:16px;font-weight:600;"><i class="fa fa-comments text-primary"></i> Diskusi</h4>
                                <button id="btn-collapse-chat" style="background:none;border:none;cursor:pointer;color:#e74c3c;font-size:18px;padding:0;" title="Tutup">
                                    <i class="fa fa-compress"></i>
                                </button>
                            </div>
                            <div id="chat-box-fs" style="flex:1;overflow-y:auto;padding:14px;background:#f8f9fa;">
                                <div id="chat-messages-fs"></div>
                            </div>
                            <div style="padding:12px 16px;border-top:1px solid #dee2e6;background:#fff;border-radius:0 0 12px 12px;">
                                <div id="reply-preview-fs" style="display:none;background:#e3f2fd;border-left:3px solid #3498db;padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:12px;">
                                    <span class="text-muted">Membalas <strong id="reply-sender-fs"></strong>:</span>
                                    <span id="reply-body-fs" style="font-style:italic;"></span>
                                    <button type="button" id="cancel-reply-fs" style="float:right;background:none;border:none;font-size:14px;cursor:pointer;line-height:1;">&times;</button>
                                </div>
                                <div style="display:flex;gap:8px;align-items:flex-end;">
                                    <textarea id="chat-input-fs" class="form-control" rows="2" placeholder="Tulis pesan..." style="resize:none;border-radius:8px;flex:1;font-size:13px;"></textarea>
                                    <button id="chat-send-fs" class="btn btn-primary" style="border-radius:8px;padding:10px 16px;">
                                        <i class="fa fa-paper-plane"></i>
                                    </button>
                                </div>
                                <small class="text-muted" style="font-size:11px;">Enter kirim Â· Shift+Enter baris baru</small>
                            </div>
                        </div>

                    </div> <!-- End Right Column -->

                </div> <!-- End Main Content Layout -->
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
@keyframes gentle-pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.9; }
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(52, 152, 219, 0.4) !important;
}
.bubble-wrap:hover .bubble-actions { display: block !important; }
#chat-box { background: #e5ddd5 !important; }
.bubble-wrap:hover .bubble-chevron { display: flex !important; }
.bubble-chevron {
    display: none;
    position: absolute;
    top: -8px;
    right: -8px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,0.25);
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    font-size: 12px;
    color: #555;
    border: none;
    padding: 0;
    line-height: 1;
}
.bubble-dropdown {
    position: absolute;
    top: 26px;
    background: #fff;
    border-radius: 6px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.18);
    min-width: 130px;
    z-index: 100;
    overflow: hidden;
}
.bubble-dropdown a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 14px;
    font-size: 13px;
    color: #333;
    text-decoration: none;
}
.bubble-dropdown a:hover { background: #f5f5f5; }
</style>
@endpush

@push('scripts')
<script>
(function() {
    var CONTEXT_TYPE = 'App\\Models\\SampleRequest';
    var CONTEXT_ID   = {{ $sampleRequest->id }};
    var CSRF         = '{{ csrf_token() }}';
    var GET_URL      = '{{ route("messaging.context.messages") }}';
    var SEND_URL     = '{{ route("messaging.context.send") }}';
    var DEL_URL      = '{{ url("portal/messaging/context/messages") }}';
    var replyToId    = null;
    var conversationId = null;
    var echoChannel = null;

    function subscribeToConversation() {
        if (!window.Echo || !conversationId) return;
        if (echoChannel) {
            echoChannel.stopListening('.message.sent');
        }
        echoChannel = Echo.private('conversation.' + conversationId);
        echoChannel.listen('.message.sent', function(e) {
            loadMessages();
            var $chatBox = $('#chat-box');
            $chatBox.scrollTop($chatBox[0].scrollHeight);
        });
    }

    function escHtml(str) {
        return $('<div>').text(str || '').html();
    }

    function renderMessages(messages) {
        var $box = $('#chat-messages');
        $box.empty();
        if (!messages.length) {
            $box.html('<div style="text-align:center;padding:40px 20px;color:#aaa;"><i class="fa fa-comments" style="font-size:36px;display:block;margin-bottom:10px;opacity:0.3;"></i><span style="font-size:13px;">Belum ada pesan. Mulai diskusi!</span></div>');
            return;
        }
        var prevDate = '';
        messages.forEach(function(m) {
            var mine = m.is_mine;
            var parts = m.created_at.split(' ');
            var msgDate = parts[0], msgTime = parts[1];
            if (msgDate !== prevDate) {
                $box.append('<div style="text-align:center;margin:14px 0 10px;"><span style="background:rgba(0,0,0,0.12);color:#555;font-size:11px;padding:3px 14px;border-radius:20px;">' + msgDate + '</span></div>');
                prevDate = msgDate;
            }
            var replyHtml = '';
            if (m.reply_to) {
                replyHtml = '<div style="background:' + (mine ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.06)') + ';border-left:3px solid ' + (mine ? '#25d366' : '#128c7e') + ';padding:5px 8px;border-radius:4px;margin-bottom:6px;font-size:11px;cursor:pointer;" onclick="var el=document.querySelector(\'.chat-msg[data-id=\\\'' + m.reply_to.id + '\\\']\');if(el)el.scrollIntoView({behavior:\'smooth\'})"><div style="font-weight:700;color:' + (mine ? '#128c7e' : '#128c7e') + ';margin-bottom:2px;">' + escHtml(m.reply_to.sender) + '</div><div style="opacity:0.8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escHtml(m.reply_to.body.substring(0,60)) + (m.reply_to.body.length>60?'...':'') + '</div></div>';
            }
            var reads = m.reads || [];
            var readIcon = '';
            if (mine) {
                var dbl = reads.length > 1;
                readIcon = '<span class="msg-reads-info" data-id="' + m.id + '" style="cursor:pointer;margin-left:3px;vertical-align:middle;" title="' + reads.length + ' orang membaca">'
                    + '<svg width="15" height="10" viewBox="0 0 18 12"><polyline points="17,1 7,11 1,5" fill="none" stroke="' + (dbl?'#53bdeb':'rgba(0,0,0,0.35)') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' + (dbl?'<polyline points="13,1 7,7" fill="none" stroke="#53bdeb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>':'') + '</svg>'
                    + '</span>';
            }
            var replyBtn = '<a href="#" class="msg-reply" data-id="' + m.id + '" data-body="' + escHtml(m.body) + '" data-sender="' + escHtml(mine?'Saya':m.sender.name) + '"><i class="fa fa-reply"></i> Balas</a>';
            var deleteBtn = mine ? '<a href="#" class="msg-delete" data-id="' + m.id + '" style="color:#e74c3c;"><i class="fa fa-trash"></i> Hapus</a>' : '';
            var dropdownSide = mine ? 'right:0' : 'right:0';
            var actionBar = '<button class="bubble-chevron" title="Opsi"><i class="fa fa-ellipsis-v"></i></button>'
                + '<div class="bubble-dropdown" style="display:none;right:0;">'
                + replyBtn + deleteBtn
                + '</div>';
            var nameHtml = !mine ? '<div style="font-size:12px;font-weight:700;color:#128c7e;margin-bottom:3px;">' + escHtml(m.sender.name) + '</div>' : '';
            var footer = '<div style="display:flex;align-items:center;justify-content:flex-end;gap:3px;margin-top:2px;float:right;clear:both;padding-left:8px;">'
                + '<span style="font-size:11px;color:' + (mine?'rgba(0,0,0,0.45)':'#999') + ';">' + msgTime + '</span>'
                + readIcon + '</div>';
            var bubbleBg = mine ? '#dcf8c6' : '#fff';
            var $row = $('<div class="chat-msg" data-id="' + m.id + '" style="display:flex;justify-content:' + (mine?'flex-end':'flex-start') + ';margin-bottom:2px;padding:1px ' + (mine?'8px 1px 50px':'50px 1px 1px 8px') + ';"></div>');
            var $wrap = $('<div class="bubble-wrap" style="position:relative;max-width:75%;"></div>');
            $wrap.append(actionBar);
            $wrap.append('<div style="background:' + bubbleBg + ';border-radius:' + (mine?'8px 0 8px 8px':'0 8px 8px 8px') + ';padding:6px 9px 4px;box-shadow:0 1px 2px rgba(0,0,0,0.12);word-break:break-word;">'
                + nameHtml + replyHtml
                + '<div style="font-size:13.5px;line-height:1.45;white-space:pre-wrap;">' + escHtml(m.body) + '</div>'
                + footer + '</div>');
            $row.append($wrap);
            $box.append($row);
            if (reads.length) $row.find('.msg-reads-info').data('reads-data', reads);
        });
        var $chatBox = $('#chat-box');
        $chatBox.scrollTop($chatBox[0].scrollHeight);
    }

    function loadMessages() {
        $.get(GET_URL, { context_type: CONTEXT_TYPE, context_id: CONTEXT_ID })
            .done(function(res) {
                $('#chat-loading').hide();
                renderMessages(res.messages);
                if (res.conversation_id && !conversationId) {
                    conversationId = res.conversation_id;
                    subscribeToConversation();
                }
            })
            .fail(function() {
                $('#chat-loading').html('<span class="text-danger">Gagal memuat pesan.</span>');
            });
    }

    function sendMessage() {
        var body = $('#chat-input').val().trim();
        if (!body) return;

        var payload = {
            _token:       CSRF,
            context_type: CONTEXT_TYPE,
            context_id:   CONTEXT_ID,
            body:         body,
        };
        if (replyToId) payload.reply_to_id = replyToId;

        $('#chat-send').prop('disabled', true);

        $.post(SEND_URL, payload)
            .done(function() {
                $('#chat-input').val('');
                cancelReply();
            })
            .fail(function(xhr) {
                alert(xhr.responseJSON?.message || 'Gagal mengirim pesan');
            })
            .always(function() {
                $('#chat-send').prop('disabled', false);
            });
    }

    function cancelReply() {
        replyToId = null;
        $('#reply-preview').hide();
        $('#reply-to-id').val('');
    }


$('#chat-send').on('click', sendMessage);
    $('#chat-input').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });
    $('#cancel-reply').on('click', cancelReply);

    // Chevron dropdown (WA style)
    $(document).on('click', '.bubble-chevron', function(e) {
        e.stopPropagation();
        var $dd = $(this).closest('.bubble-wrap').find('.bubble-dropdown');
        $('.bubble-dropdown').not($dd).hide();
        $dd.toggle();
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.bubble-wrap, .popover').length) {
            $('.bubble-dropdown').hide();
            $('.msg-reads-info').popover('hide');
        }
    });
    $(document).on('click', '.msg-reply', function(e) {
        e.preventDefault();
        $('.bubble-dropdown').hide();
        replyToId = $(this).data('id');
        $('#reply-sender').text($(this).data('sender'));
        $('#reply-body').text($(this).data('body').substring(0, 80));
        $('#reply-preview').show();
        $('#chat-input').focus();
    });
    $(document).on('click', '.msg-delete', function(e) {
        e.preventDefault();
        $('.bubble-dropdown').hide();
        var id = $(this).data('id');
        if (!confirm('Hapus pesan ini?')) return;
        $.ajax({ url: DEL_URL + '/' + id, type: 'DELETE', data: { _token: CSRF } })
            .done(function() { loadMessages(); });
    });
    $(document).on('click', '.msg-reads-info', function(e) {
        e.preventDefault();
        var reads = $(this).data('reads-data') || [];
        if (!reads.length) return;
        var html = reads.map(function(r) {
            return '<div style="padding:4px 0;border-bottom:1px solid #f0f0f0;font-size:12px;"><i class="fa fa-eye text-info"></i> <strong>' + escHtml(r.name) + '</strong><span style="float:right;color:#aaa;font-size:11px;">' + r.read_at + '</span></div>';
        }).join('');
        var $btn = $(this);
        if ($btn.data('bs.popover')) { $btn.popover('toggle'); return; }
        $btn.popover({ html: true, content: html, placement: 'top', trigger: 'manual', container: 'body', title: 'Dilihat oleh' });
        $btn.popover('show');
    });

    loadMessages();

    var READS_URL = '{{ url("portal/messaging/context/messages") }}';
    var fsReplyToId = null;

    function openFullscreen() {
        // Sync pesan ke fullscreen
        $('#chat-messages-fs').html($('#chat-messages').html());
        $('#diskusi-overlay').show();
        $('#diskusi-fullscreen').css('display', 'flex');
        var $fs = $('#chat-box-fs');
        $fs.scrollTop($fs[0].scrollHeight);
        $('body').css('overflow', 'hidden');
    }

    function closeFullscreen() {
        $('#diskusi-overlay').hide();
        $('#diskusi-fullscreen').hide();
        $('body').css('overflow', '');
        fsReplyToId = null;
        $('#reply-preview-fs').hide();
    }

    $('#btn-expand-chat').on('click', openFullscreen);
    $('#btn-collapse-chat').on('click', closeFullscreen);
    $('#diskusi-overlay').on('click', closeFullscreen);

    // Kirim dari fullscreen
    function sendMessageFs() {
        var body = $('#chat-input-fs').val().trim();
        if (!body) return;
        var payload = { _token: CSRF, context_type: CONTEXT_TYPE, context_id: CONTEXT_ID, body: body };
        if (fsReplyToId) payload.reply_to_id = fsReplyToId;
        $('#chat-send-fs').prop('disabled', true);
        $.post(SEND_URL, payload)
            .done(function() {
                $('#chat-input-fs').val('');
                fsReplyToId = null;
                $('#reply-preview-fs').hide();
                setTimeout(function() {
                    $('#chat-messages-fs').html($('#chat-messages').html());
                    var $fs = $('#chat-box-fs');
                    $fs.scrollTop($fs[0].scrollHeight);
                }, 400);
            })
            .fail(function(xhr) { alert(xhr.responseJSON?.message || 'Gagal mengirim'); })
            .always(function() { $('#chat-send-fs').prop('disabled', false); });
    }

    $('#chat-send-fs').on('click', sendMessageFs);
    $('#chat-input-fs').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessageFs(); }
    });

    $('#cancel-reply-fs').on('click', function() {
        fsReplyToId = null;
        $('#reply-preview-fs').hide();
    });

    $(document).on('click', '#chat-messages-fs .msg-reply', function(e) {
        e.preventDefault();
        fsReplyToId = $(this).data('id');
        $('#reply-sender-fs').text($(this).data('sender'));
        $('#reply-body-fs').text($(this).data('body').substring(0, 80));
        $('#reply-preview-fs').show();
        $('#chat-input-fs').focus();
    });

    // ESC untuk tutup fullscreen
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') closeFullscreen();
    });
})();
</script>
@endpush





