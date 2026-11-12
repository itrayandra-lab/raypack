@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} - {{ $ingredientsTechnical->ingredient_name }}</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%"><strong>Ingredient Name / Nama Bahan:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredient_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>INCI Name / Nama INCI:</strong></td>
                                <td>{{ $ingredientsTechnical->inci_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>CAS Number / Nomor CAS:</strong></td>
                                <td>{{ $ingredientsTechnical->cas_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Kode Bahan / Ingredient Code:</strong></td>
                                <td><span class="badge badge-primary">{{ $ingredientsTechnical->ingredient_code }}</span></td>
                            </tr>
                            <tr>
                                <td><strong>NOI / NO:</strong></td>
                                <td>{{ $ingredientsTechnical->noi ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Master Bahan Global:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>INCI Name:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->inci_name : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>CAS Number:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->cas_number : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Function / Fungsi:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->ingredientMaster && $ingredientsTechnical->ingredientMaster->functions->count() > 0)
                                        @foreach($ingredientsTechnical->ingredientMaster->functions as $function)
                                            <span class="badge badge-info">{{ $function->function_name }}</span>
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Trade Name / Nama Dagang:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredient_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Supplier / Pemasok:</strong></td>
                                <td>{{ $ingredientsTechnical->supplier ? $ingredientsTechnical->supplier->getFullNameAttribute() : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Producer Country / Negara Produsen:</strong></td>
                                <td>
                                    @php
                                        $countryCode = $ingredientsTechnical->producer_country;
                                        $countryName = '-';
                                        if ($countryCode) {
                                            $countries = \App\Models\IngredientsTechnical::getAsianCountries();
                                            $countryName = $countries[$countryCode] ?? $countryCode;
                                        }
                                    @endphp
                                    {{ $countryName }}
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Manufacturer / Produsen:</strong></td>
                                <td>{{ $ingredientsTechnical->manufacturer ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Dosage Form / Bentuk Sediaan:</strong></td>
                                <td>{{ $ingredientsTechnical->ingredientMaster ? $ingredientsTechnical->ingredientMaster->dosage_form : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Appearance / Penampilan:</strong></td>
                                <td>{{ $ingredientsTechnical->appearance ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Odor / Bau:</strong></td>
                                <td>{{ $ingredientsTechnical->odor ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%"><strong>pH Range / Rentang pH:</strong></td>
                                <td>{{ $ingredientsTechnical->ph_range ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Shelf Life / Masa Simpan:</strong></td>
                                <td>{{ $ingredientsTechnical->shelf_life_months ? $ingredientsTechnical->shelf_life_months . ' bulan' : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Status / Status Halal:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->halal_status == 'Halal')
                                        <span class="badge badge-success">Halal</span>
                                    @else
                                        <span class="badge badge-warning">Belum</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certification Body / Lembaga Sertifikasi:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certification_body ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certificate Number / Nomor Sertifikat:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certificate_number ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certificate Start Date / Tanggal Terbit:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certificate_start_date ? $ingredientsTechnical->halal_certificate_start_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certificate Expired Date / Tanggal Kedaluwarsa:</strong></td>
                                <td>{{ $ingredientsTechnical->halal_certificate_expired_date ? $ingredientsTechnical->halal_certificate_expired_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Halal Certificate File / File Sertifikat:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->halal_certificate_file_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->halal_certificate_file_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download Sertifikat Halal
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Specification File / File Spesifikasi:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->specification_file_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->specification_file_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download Spesifikasi
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>MSDS File / File MSDS:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->msds_file_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->msds_file_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download MSDS
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>COA Sample / Contoh COA:</strong></td>
                                <td>
                                    @if($ingredientsTechnical->coa_sample_path)
                                        <a href="{{ asset('storage/' . $ingredientsTechnical->coa_sample_path) }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-download"></i> Download COA
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Dibuat:</strong></td>
                                <td>{{ $ingredientsTechnical->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Diperbarui:</strong></td>
                                <td>{{ $ingredientsTechnical->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                @if($ingredientsTechnical->breakdowns->isNotEmpty())
                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong><i class="fa fa-sitemap" style="color:#6f42c1;"></i> Bahan Antara — Breakdown Komponen:</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="40%">Bahan Baku Komponen</th>
                                        <th width="15%">%</th>
                                        <th width="30%">Supplier</th>
                                        <th width="10%">Kode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($ingredientsTechnical->breakdowns as $i => $bd)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $bd->childIngredient?->ingredient_name ?? '-' }}</td>
                                        <td>{{ rtrim(rtrim(number_format((float) $bd->percentage, 3, '.', ''), '0'), '.') }}%</td>
                                        <td>{{ optional($bd->childIngredient?->supplier)->full_name ?? '-' }}</td>
                                        <td><span class="badge badge-primary">{{ $bd->childIngredient?->ingredient_code ?? '-' }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong><i class="fa fa-cubes" style="color:#5cb85c;"></i> Stok Gudang:</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed" style="max-width:500px;">
                                <thead>
                                    <tr>
                                        <th>Keterangan</th>
                                        <th class="text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Stok Tersedia (Release)</td>
                                        <td class="text-right">
                                            @if($stockInfo['total_available'] > 0)
                                                <span class="text-success"><strong>{{ number_format($stockInfo['total_available'], 0, ',', '.') }}</strong></span>
                                            @else
                                                <span class="text-danger">0</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Stok Total (All Status)</td>
                                        <td class="text-right">{{ number_format($stockInfo['total_qty'], 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td>Stok Ter-reserve</td>
                                        <td class="text-right">{{ number_format($stockInfo['total_reserved'], 0, ',', '.') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @php
                            $addStockUrl = route('warehouse.gudang-bb.create') . '?' . http_build_query([
                                'ingredient_master_id' => $ingredientsTechnical->ingredient_master_id,
                                'supplier_id' => $ingredientsTechnical->supplier_id,
                                'item_id' => $ingredientsTechnical->id,
                                'redirect_back' => route('ingredients-technical.show', $ingredientsTechnical->id),
                            ]);
                        @endphp
                        <a href="{{ $addStockUrl }}" class="btn btn-success btn-sm">
                            <i class="fa fa-plus-circle"></i> Tambahkan Stok ke Gudang
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong><i class="fa fa-file-pdf-o" style="color:#d9534f;"></i> File COA per Batch:</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed" id="coa-files-table">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Batch</th>
                                        <th>Tanggal Masuk</th>
                                        <th>Exp. Batch</th>
                                        <th>Exp. COA</th>
                                        <th>Status QC</th>
                                        <th class="text-right">Qty Tersedia</th>
                                        <th>Gudang</th>
                                        <th width="12%">File COA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">Memuat file COA...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center" style="margin-top:8px;">
                            <button type="button" id="coa-load-more" class="btn btn-default btn-sm" style="display:none;">
                                <i class="fa fa-refresh"></i> Muat Lebih Banyak
                            </button>
                        </div>
                        <div class="text-muted text-center" id="coa-count-info" style="margin-top:4px;font-size:12px;"></div>
                    </div>
                </div>

                @if($halalHistories->isNotEmpty())
                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong><i class="fa fa-history" style="color:#f0ad4e;"></i> Riwayat Sertifikat Halal:</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th width="5%">Versi</th>
                                        <th width="8%">Aksi</th>
                                        <th>Status Halal</th>
                                        <th>Lembaga Sertifikasi</th>
                                        <th>Nomor Sertifikat</th>
                                        <th>Tanggal Terbit</th>
                                        <th>Tanggal Kedaluwarsa</th>
                                        <th width="11%">File</th>
                                        <th>Diubah Oleh</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($halalHistories as $h)
                                    <tr>
                                        <td>v{{ $h->version }}</td>
                                        <td>
                                            @if($h->action === 'created')
                                                <span class="badge badge-success">Dibuat</span>
                                            @else
                                                <span class="badge badge-warning">Diperbarui</span>
                                            @endif
                                        </td>
                                        <td>{{ $h->halal_status ?: '-' }}</td>
                                        <td>{{ $h->halal_certification_body ?: '-' }}</td>
                                        <td>{{ $h->halal_certificate_number ?: '-' }}</td>
                                        <td>{{ $h->halal_certificate_start_date ? $h->halal_certificate_start_date->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $h->halal_certificate_expired_date ? $h->halal_certificate_expired_date->format('d/m/Y') : '-' }}</td>
                                        <td class="text-center">
                                            @if($h->halal_certificate_file_path)
                                                <a href="{{ asset('storage/' . $h->halal_certificate_file_path) }}" target="_blank" class="btn btn-xs btn-info">
                                                    <i class="fa fa-download"></i> Sertifikat&nbsp;v{{ $h->version }}
                                                </a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ optional($h->changedBy)->name ?: '-' }}</td>
                                        <td>{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                @if($ingredientsTechnical->technical_note)
                <div class="row">
                    <div class="col-12">
                        <hr>
                        <h5><strong>Technical Note / Catatan Teknis:</strong></h5>
                        <div class="well">
                            {{ $ingredientsTechnical->technical_note }}
                        </div>
                    </div>
                </div>
                @endif
                
                <div class="form-group">
                    <a href="{{ route('ingredients-technical.index') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <a href="{{ route('ingredients-technical.edit', $ingredientsTechnical->id) }}" class="btn btn-warning">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview COA PDF -->
<div class="modal fade" id="coa-pdf-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coa-pdf-title">Preview COA PDF</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="padding:0;">
                <div id="coa-pdf-preview"></div>
            </div>
            <div class="modal-footer">
                <a href="#" id="coa-pdf-download" class="btn btn-danger"><i class="fa fa-download"></i> Download PDF</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview COA Image -->
<div class="modal fade" id="coa-image-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coa-image-title">Preview COA Image</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <img id="coa-image-preview" src="" style="max-width:100%;max-height:70vh;" alt="COA Preview">
            </div>
            <div class="modal-footer">
                <a href="#" id="coa-image-download" class="btn btn-success"><i class="fa fa-download"></i> Download Image</a>
                <a href="#" id="coa-image-pdf" class="btn btn-primary"><i class="fa fa-file-pdf-o"></i> Download as PDF</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var $tbody     = $('#coa-files-table tbody');
    var $loadMore  = $('#coa-load-more');
    var $info      = $('#coa-count-info');
    var page       = 0;
    var lastPage   = 1;

    function renderRow(number, row, isNewest) {
        var qty = row.qty_available.toLocaleString('id-ID') + ' ' + (row.uom_symbol || '');
        var file = '-';
        if (row.file_url) {
            var ext = (row.file_name || '').split('.').pop().toLowerCase();
            var isPdf = ext === 'pdf';
            var isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);

            if (isPdf) {
                file = '<button type="button" class="btn btn-xs btn-danger coa-pdf" data-url="' + row.file_url + '" data-name="' + (row.file_name || 'COA') + '"><i class="fa fa-download"></i> COA</button>';
            } else if (isImage) {
                file = '<button type="button" class="btn btn-xs btn-danger coa-image" data-url="' + row.file_url + '" data-name="' + (row.file_name || 'COA') + '" data-stock="' + row.stock_id + '"><i class="fa fa-download"></i> COA</button>';
            } else {
                file = '<a href="' + row.file_url + '" download class="btn btn-xs btn-danger"><i class="fa fa-download"></i> COA</a>';
            }
            if (isNewest) {
                file = '<span class="label label-success" style="margin-right:4px;">Terbaru</span> ' + file;
            }
        }

        var rowClass = isNewest ? 'success' : '';
        return '<tr class="' + rowClass + '">' +
            '<td>' + number + '</td>' +
            '<td>' + (row.batch_number || '-') + '</td>' +
            '<td>' + (row.date_in || '-') + '</td>' +
            '<td>' + (row.expiry_date || '-') + '</td>' +
            '<td>' + (row.coa_expired_date || '-') + '</td>' +
            '<td>' + (row.status_qc || '-') + '</td>' +
            '<td class="text-right">' + qty + '</td>' +
            '<td>' + (row.warehouse || '-') + '</td>' +
            '<td class="text-center">' + file + '</td>' +
        '</tr>';
    }

    function loadPage() {
        page++;
        $loadMore.prop('disabled', true);

        $.ajax({
            url: "{{ route('ingredients-technical.coa-files', $ingredientsTechnical->id) }}",
            type: 'GET',
            dataType: 'json',
            data: { page: page, per_page: 50 },
            success: function (res) {
                var pag = res.pagination;

                if (!res.success || !res.data || !pag) {
                    if (page === 1) {
                        $tbody.html('<tr><td colspan="9" class="text-center text-muted">Gagal memuat data COA.</td></tr>');
                    }
                    $loadMore.hide();
                    return;
                }

                lastPage = pag.last_page;

                if (res.data.length === 0) {
                    if (page === 1) {
                        $tbody.html('<tr><td colspan="9" class="text-center text-muted">Tidak ada file COA untuk bahan ini.</td></tr>');
                        $info.text('Jumlah data: 0');
                    }
                    $loadMore.hide();
                } else {
                    var start = (page - 1) * pag.per_page;
                    var html = '';
                    $.each(res.data, function (i, row) {
                        html += renderRow(start + i + 1, row, page === 1 && i === 0);
                    });

                    if (page === 1) {
                        $tbody.html(html);
                    } else {
                        $tbody.append(html);
                    }

                    $info.text('Menampilkan ' + Math.min(start + res.data.length, pag.total) + ' dari ' + pag.total + ' data');
                }

                if (page < lastPage) {
                    $loadMore.prop('disabled', false).show();
                } else {
                    $loadMore.hide();
                    if (page > 1 && res.data.length > 0) {
                        $info.text('Semua ' + pag.total + ' data sudah ditampilkan.');
                    }
                }
            },
            error: function () {
                if (page === 1) {
                    $tbody.html('<tr><td colspan="9" class="text-center text-muted">Gagal memuat data COA.</td></tr>');
                }
                $loadMore.hide();
            }
        });
    }

    $loadMore.on('click', loadPage);
    loadPage();

    $(document).on('click', '.coa-pdf', function () {
        var $btn = $(this);
        openCoaPdfModal($btn.data('url'), $btn.data('name'));
    });

    $(document).on('click', '.coa-image', function () {
        var $btn = $(this);
        openCoaImageModal($btn.data('url'), $btn.data('name'), $btn.data('stock'));
    });

    function openCoaPdfModal(fileUrl, fileName) {
        var modal = $('#coa-pdf-modal');
        modal.find('#coa-pdf-preview').html('<embed src="' + fileUrl + '#toolbar=0&navpanes=0&scrollbar=0" type="application/pdf" width="100%" height="600px">');
        modal.find('#coa-pdf-download').attr('href', fileUrl).attr('download', fileName);
        modal.find('#coa-pdf-title').text(fileName);
        modal.modal('show');
    }

    function openCoaImageModal(fileUrl, fileName, stockId) {
        var modal = $('#coa-image-modal');
        var pdfUrl = "{{ route('ingredients-technical.coa-download', $ingredientsTechnical->id) }}" + '?stock_id=' + stockId + '&action=pdf';
        modal.find('#coa-image-preview').attr('src', fileUrl);
        var imgDownloadUrl = "{{ route('ingredients-technical.coa-download', $ingredientsTechnical->id) }}" + '?stock_id=' + stockId + '&action=download';
        modal.find('#coa-image-download').attr('href', imgDownloadUrl).attr('download', fileName);
        modal.find('#coa-image-pdf').attr('href', pdfUrl).attr('download', fileName.replace(/\.[^/.]+$/, "") + '.pdf');
        modal.find('#coa-image-title').text(fileName);
        modal.modal('show');
    }
});
</script>
@endpush