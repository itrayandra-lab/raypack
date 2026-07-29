@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-flask"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="search-box">
                    <div class="search-box-inner">
                        <div class="search-icon">
                            <i class="fa fa-search"></i>
                        </div>
                        <select id="select-formula" class="search-select" autofocus></select>
                        <button id="btn-refresh" class="search-btn-refresh" style="display:none;" title="Refresh Data">
                            <i class="fa fa-refresh"></i>
                        </button>
                    </div>
                </div>

                <div id="loading-wrapper" style="display:none; text-align:center; padding:60px 0;">
                    <i class="fa fa-spinner fa-pulse fa-3x text-primary"></i>
                    <p class="text-muted" style="margin-top:15px;">Memuat data inciname...</p>
                </div>

                <div id="error-wrapper" style="display:none;">
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-circle"></i> <span id="error-message"></span>
                    </div>
                </div>

                <div id="result-wrapper" style="display:none;">
                    <div class="row">
                        <div class="col-md-12">
                            <table class="table table-borderless table-condensed">
                                <tr>
                                    <td width="15%"><strong>No. Formula</strong></td>
                                    <td width="2%">:</td>
                                    <td><strong class="text-primary" id="info-formula-no"></strong></td>
                                    <td width="15%"><strong>Nama RND</strong></td>
                                    <td width="2%">:</td>
                                    <td id="info-product-name"></td>
                                </tr>
                                <tr>
                                    <td><strong>Customer</strong></td>
                                    <td>:</td>
                                    <td id="info-customer"></td>
                                    <td><strong>Nama BPOM</strong></td>
                                    <td>:</td>
                                    <td id="info-bpom"></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <hr style="border-top: 2px solid #337ab7;">

                    <div class="row">
                        <div class="col-md-6">
                            <h4 class="text-primary" style="margin-top: 0;">
                                <i class="fa fa-list"></i> Daftar Bahan Baku & Inciname
                            </h4>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm table-hover table-cek">
                                    <thead style="background-color: #337ab7;">
                                        <tr>
                                            <th width="5%" class="text-center">No</th>
                                            <th width="8%" class="text-center">Fase</th>
                                            <th width="40%">Bahan Baku</th>
                                            <th width="15%">Fungsi</th>
                                            <th width="10%" class="text-center">%</th>
                                            <th width="10%" class="text-center">Inci</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-bahan"></tbody>
                                    <tfoot id="tfoot-bahan"></tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0;margin-bottom:8px;">
                                <h4 class="text-primary" style="margin:0;">
                                    <i class="fa fa-table"></i> Breakdown INCINAME
                                </h4>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <select id="view-type" class="form-control input-sm" style="width:170px;font-size:12px;">
                                        <option value="rnd">Research &amp; Development</option>
                                        <option value="regist">Registrasi</option>
                                    </select>
                                    <a id="btn-print" href="#" class="btn btn-success btn-sm" target="_blank" style="display:none;">
                                        <i class="fa fa-print"></i> Print Report
                                    </a>
                                </div>
                            </div>

                            <div id="table-view-rnd" class="table-responsive">
                                <table class="table table-bordered table-sm table-hover table-cek">
                                    <thead style="background-color: #337ab7;">
                                        <tr>
                                            <th width="8%" class="text-center">No</th>
                                            <th width="30%">Bahan Baku</th>
                                            <th width="30%">Inciname</th>
                                            <th width="20%">Fungsi</th>
                                            <th width="12%" class="text-center">Konversi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-breakdown-rnd"></tbody>
                                    <tfoot id="tfoot-breakdown"></tfoot>
                                </table>
                            </div>

                            <div id="table-view-regist" class="table-responsive" style="display:none;">
                                <table class="table table-bordered table-sm table-hover table-cek">
                                    <thead style="background-color: #337ab7;">
                                        <tr>
                                            <th width="8%" class="text-center">No</th>
                                            <th width="30%">Bahan Baku</th>
                                            <th width="30%">Inciname</th>
                                            <th width="20%">Fungsi</th>
                                            <th width="12%" class="text-center">Konversi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-breakdown-regist"></tbody>
                                    <tfoot id="tfoot-breakdown-regist"></tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 20px;">
                        <a href="{{ route('registration.formulation-inciname.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali ke List
                        </a>
                        <a id="btn-detail" href="#" class="btn btn-info" style="display:none;">
                            <i class="fa fa-eye"></i> Lihat Detail Lengkap
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-borderless td { border: none !important; padding: 5px 8px !important; }
.table-condensed td { padding: 5px 8px !important; }
.table-hover tbody tr.danger:hover { background-color: #f2dede !important; }
.table tbody tr.danger { background-color: #f9e6e6; }
.table-cek thead th { color: #fff !important; }
.popover { max-width: 350px !important; width: 350px !important; border: none; box-shadow: 0 5px 25px rgba(0,0,0,0.2); }
.popover-content { padding: 0; width: 350px; }
.search-box { background: #fff; border: 2px solid #e0e0e0; border-radius: 50px; padding: 4px 6px; margin-bottom: 25px; transition: border-color 0.2s, box-shadow 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
.search-box:focus-within { border-color: #337ab7; box-shadow: 0 2px 12px rgba(51,122,183,0.15); }
.search-box-inner { display: flex; align-items: center; gap: 8px; }
.search-icon { display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; color: #999; font-size: 16px; flex-shrink: 0; margin-left: 10px; }
.search-select { flex: 1; border: none !important; background: transparent !important; font-size: 14px; color: #333; outline: none; box-shadow: none !important; }
.search-select .select2-selection,
.search-select + .select2-container--default .select2-selection--single { border: none !important; background: transparent !important; box-shadow: none !important; min-height: 36px; display: flex; align-items: center; }
.search-select .select2-selection__rendered { color: #333 !important; padding-left: 0 !important; font-size: 14px; }
.search-select .select2-selection__placeholder { color: #aaa !important; }
.search-select .select2-selection__arrow { position: relative !important; top: auto !important; right: auto !important; height: auto !important; }
.search-btn-refresh { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border: none; background: transparent; color: #888; border-radius: 50%; cursor: pointer; transition: all 0.2s; flex-shrink: 0; margin-right: 6px; }
.search-btn-refresh:hover { background: #f0f0f0; color: #337ab7; }
.inci-info-btn { text-decoration: none; transition: all 0.3s; }
.inci-info-btn:hover { transform: scale(1.2); }
</style>
@endpush

@push('scripts')
<script>
function formatNumber(num, decimals) {
    if (num === null || num === undefined) return '-';
    var s = num.toFixed(decimals).replace(/\.?0+$/, '');
    var parts = s.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.join(',');
}

function renderBahanTable(ingredients) {
    var html = '';
    var total = 0;
    $.each(ingredients, function(i, ing) {
        total += ing.percentage;
        var inciIcon = ing.has_inciname && ing.inciname_list.length > 0
            ? '<a href="#" class="inci-info-btn" data-toggle="popover" data-trigger="hover" data-placement="left" data-html="true" data-content=\'<div><div style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;padding:10px 15px;"><i class="fa fa-flask"></i> <strong style="font-size:13px;">INCI Name Information</strong></div>'
                + ing.inciname_list.map(function(inci) {
                    return '<div style="background:#f8f9fa;padding:12px 15px;margin-bottom:8px;border-left:3px solid #667eea;">'
                        + '<div style="margin-bottom:8px;"><strong style="color:#667eea;font-size:14px;display:block;">' + escHtml(inci.inci_name) + '</strong></div>'
                        + '<table style="width:100%;font-size:12px;color:#495057;">'
                        + '<tr><td style="width:90px;padding:2px 0;vertical-align:top;"><i class="fa fa-percent" style="width:18px;color:#6c757d;"></i> <span style="color:#6c757d;">Breakdown:</span></td>'
                        + '<td style="padding:2px 0;vertical-align:top;"><strong>' + inci.percentage_breakdown + '%</strong></td></tr>'
                        + '<tr><td style="width:90px;padding:2px 0;vertical-align:top;"><i class="fa fa-cog" style="width:18px;color:#6c757d;"></i> <span style="color:#6c757d;">Function:</span></td>'
                        + '<td style="padding:2px 0;vertical-align:top;"><strong>' + escHtml(inci.function_name) + '</strong></td></tr>'
                        + '</table></div>';
                }).join('')
                + '</div>\' style="cursor:pointer;"><i class="fa fa-check-circle text-success" style="font-size:16px;"></i></a>'
            : '<i class="fa fa-times-circle text-danger" style="font-size:16px;"></i>';

        html += '<tr class="' + (!ing.has_inciname ? 'danger' : '') + '">'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td class="text-center"><span class="badge badge-info">' + escHtml(ing.fase) + '</span></td>'
            + '<td><small><strong>' + escHtml(ing.ingredient_name) + '</strong></small><br><small class="text-muted"><i class="fa fa-building-o"></i> ' + escHtml(ing.supplier) + '</small></td>'
            + '<td><small>' + escHtml(ing.function) + '</small></td>'
            + '<td class="text-right">' + formatNumber(ing.percentage, 3) + '%</td>'
            + '<td class="text-center">' + inciIcon + '</td>'
            + '</tr>';
    });
    $('#tbody-bahan').html(html);
    $('#tfoot-bahan').html('<tr class="bg-light"><td colspan="4" class="text-right"><strong>TOTAL</strong></td><td class="text-right"><strong>' + formatNumber(total, 3) + '%</strong></td><td></td></tr>');
}

function renderBreakdownRnd(ingredients) {
    var html = '';
    var no = 1;
    var totalConversion = 0;
    $.each(ingredients, function(i, ing) {
        if (!ing.has_inciname || ing.inciname_list.length === 0) return;
        $.each(ing.inciname_list, function(j, inci) {
            var conversion = (ing.percentage / 100) * inci.percentage_breakdown;
            totalConversion += conversion;
            html += '<tr>'
                + '<td class="text-center">' + (no++) + '</td>'
                + (j === 0 ? '<td rowspan="' + ing.inciname_list.length + '" style="vertical-align:middle;"><small>' + escHtml(ing.ingredient_name) + '</small></td>' : '')
                + '<td><small><strong>' + escHtml(inci.inci_name) + '</strong></small></td>'
                + '<td><small>' + escHtml(inci.function_name) + '</small></td>'
                + '<td class="text-right" style="background-color:#e8f5e9;"><small><strong class="text-success">' + formatNumber(conversion, 12) + '%</strong></small></td>'
                + '</tr>';
        });
    });
    $('#tbody-breakdown-rnd').html(html || '<tr><td colspan="5" class="text-center text-muted">Belum ada data inciname</td></tr>');
    $('#tfoot-breakdown').html('<tr class="bg-light"><td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td><td class="text-right"><strong class="text-success">' + formatNumber(totalConversion, 8) + '%</strong></td></tr>');
}

function renderBreakdownRegist(flatRows) {
    var html = '';
    var totalConversion = 0;
    $.each(flatRows, function(i, row) {
        totalConversion += row.conversion;
        html += '<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td><small>' + escHtml(row.ingredient_name) + '</small></td>'
            + '<td><small><strong>' + escHtml(row.inci_name) + '</strong></small></td>'
            + '<td><small>' + escHtml(row.function_name) + '</small></td>'
            + '<td class="text-right" style="background-color:#e8f5e9;"><small><strong class="text-success">' + formatNumber(row.conversion, 12) + '%</strong></small></td>'
            + '</tr>';
    });
    $('#tbody-breakdown-regist').html(html || '<tr><td colspan="5" class="text-center text-muted">Belum ada data inciname</td></tr>');
    $('#tfoot-breakdown-regist').html('<tr class="bg-light"><td colspan="4" class="text-right"><strong>TOTAL KONVERSI</strong></td><td class="text-right"><strong class="text-success">' + formatNumber(totalConversion, 8) + '%</strong></td></tr>');
}

function escHtml(str) {
    if (!str) return '-';
    return $('<span>').text(str).html();
}

function loadFormula(id) {
    $('#loading-wrapper').show();
    $('#result-wrapper').hide();
    $('#error-wrapper').hide();

    $.ajax({
        url: '{{ url("portal/registration/formulation-inciname/simulasi") }}/' + id + '/data',
        dataType: 'json',
        success: function(res) {
            var d = res;
            $('#info-formula-no').text(d.formula.formula_no);
            $('#info-product-name').text(d.formula.product_name || '-');
            $('#info-customer').text(d.formula.customer || '-');
            $('#info-bpom').html(d.bpomData
                ? '<span class="text-success">' + escHtml(d.bpomData.brand_name) + ' ' + escHtml(d.bpomData.product_name) + '</span>'
                : '<span class="text-danger">Belum ada data</span>');

            renderBahanTable(d.ingredients);
            renderBreakdownRnd(d.ingredients);
            renderBreakdownRegist(d.flatRows);

            var basePrint = '{{ url("portal/registration/formulation-inciname") }}/' + id + '/print';
            var mode = $('#view-type').val();
            $('#btn-print').attr('href', basePrint + '?type=' + mode).show();
            $('#btn-detail').attr('href', '{{ url("portal/registration/formulation-inciname") }}/' + id).show();
            $('#btn-refresh').show();

            history.pushState(null, '', '{{ url("portal/registration/formulation-inciname/simulasi") }}/' + id);

            $('#loading-wrapper').hide();
            $('#result-wrapper').show();

            setTimeout(function() {
                $('[data-toggle="popover"]').popover({
                    html: true, container: 'body', trigger: 'hover',
                    template: '<div class="popover" role="tooltip"><div class="arrow"></div><div class="popover-content"></div></div>'
                });
            }, 100);
        },
        error: function(xhr) {
            $('#loading-wrapper').hide();
            $('#error-wrapper').show();
            $('#error-message').text('Gagal memuat data. Silakan coba lagi.');
        }
    });
}

$(document).ready(function() {
    $('#select-formula').select2({
        placeholder: 'Cari No Formula...',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
            url: '{{ route("registration.formulation-inciname.search-formula") }}',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function(data) {
                return { results: data.results, pagination: data.pagination };
            },
            cache: true
        },
        templateResult: function(data) {
            if (data.loading) return data.text;
            return $('<span>' + data.text + '</span>');
        },
        templateSelection: function(data) {
            return data.text || 'Cari No Formula...';
        }
    }).on('select2:select', function(e) {
        loadFormula(e.params.data.id);
    }).on('select2:clear', function() {
        $('#result-wrapper').hide();
        $('#error-wrapper').hide();
        $('#btn-print').hide();
        $('#btn-detail').hide();
        $('#btn-refresh').hide();
        history.pushState(null, '', '{{ route("registration.formulation-inciname.simulasi") }}');
    });

    @if(isset($formula))
    var initId = {{ $formula->id }};
    var initText = '{{ $formula->formula_no }} — {{ addslashes(str_replace("'", "\\'", $formula->product_name ?? "-")) }}';
    var option = new Option(initText, initId, true, true);
    $('#select-formula').append(option).trigger('change');
    loadFormula(initId);
    @endif

    $('#view-type').on('change', function() {
        var val = $(this).val();
        if (val === 'rnd') {
            $('#table-view-rnd').show();
            $('#table-view-regist').hide();
        } else {
            $('#table-view-rnd').hide();
            $('#table-view-regist').show();
        }
        var id = $('#select-formula').val();
        if (id) {
            var basePrint = '{{ url("portal/registration/formulation-inciname") }}/' + id + '/print';
            $('#btn-print').attr('href', basePrint + '?type=' + val);
        }
    });

    $('#btn-refresh').on('click', function() {
        var id = $('#select-formula').val();
        if (id) loadFormula(id);
    });
});
</script>
@endpush
