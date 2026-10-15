@php $spec = $header->formula ? $header->formula->specification : null; @endphp
@if($spec)
@php $accId = $accId ?? 'specAccordion'; @endphp
<div class="panel-group" id="{{ $accId }}" style="margin:20px 0 0;">
    <div class="panel panel-default" style="margin-bottom:0;">
        <div class="panel-heading" style="padding:0;background:#f5f5f5;">
            <h4 class="panel-title">
                <a data-toggle="collapse" data-parent="#{{ $accId }}" href="#{{ $accId }}Body"
                   style="display:block;padding:10px 15px;text-decoration:none;color:#333;">
                    <i class="fa fa-flask"></i> Spesifikasi Formulasi
                    <span class="pull-right text-muted"><small>klik untuk lihat</small> <i class="fa fa-chevron-down"></i></span>
                </a>
            </h4>
        </div>
        <div id="{{ $accId }}Body" class="panel-collapse collapse">
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed" style="margin-bottom:10px;">
                            <thead>
                                <tr><th colspan="2" style="background:#f8f9fa;">Spesifikasi Fisik</th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td width="40%" style="background:#f8f9fa;"><strong>Warna</strong></td>
                                    <td>{{ $spec->color ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Bentuk</strong></td>
                                    <td>{{ $spec->form_types ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Bau</strong></td>
                                    <td>{{ $spec->odor ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Kemasan</strong></td>
                                    <td>{{ $spec->packagingType ? $spec->packagingType->package_name : '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Homogenitas</strong></td>
                                    <td>{{ $spec->homogeneity ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed" style="margin-bottom:10px;">
                            <thead>
                                <tr>
                                    <th>Parameter Uji</th>
                                    <th width="30%">Standar</th>
                                    <th width="30%">Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>pH</strong></td>
                                    <td>{{ $spec->ph_standard ?: '-' }}</td>
                                    <td>{{ $spec->ph_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Rotor</strong></td>
                                    <td>{{ $spec->viscosity_standard_rotor ?: '-' }}</td>
                                    <td>{{ $spec->viscosity_result_rotor ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Revs</strong></td>
                                    <td>{{ $spec->revs_standard ?: '-' }}</td>
                                    <td>{{ $spec->revs_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Time</strong></td>
                                    <td>{{ $spec->viscosity_time_standard ?: '-' }}</td>
                                    <td>{{ $spec->viscosity_time_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Angel</strong></td>
                                    <td>{{ $spec->angle_standard ?: '-' }}</td>
                                    <td>{{ $spec->angle_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Viskositas - Range</strong></td>
                                    <td>{{ $spec->range_standard ?: '-' }}</td>
                                    <td>{{ $spec->range_result ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="background:#f8f9fa;"><strong>Berat Jenis</strong></td>
                                    <td>{{ $spec->density_standard ?: '-' }}</td>
                                    <td>{{ $spec->density_result ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($spec->note)
                <div class="well well-sm" style="margin-bottom:0;">
                    <strong>Catatan Spesifikasi:</strong> {{ $spec->note }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
