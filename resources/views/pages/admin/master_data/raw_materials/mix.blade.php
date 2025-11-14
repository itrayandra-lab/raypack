@extends('layouts.admin.app')
@section('title', 'Mix Formulasi - ' . $rawMaterial->name)

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .remove-row {
            cursor: pointer;
        }

        .table-mix tbody tr:hover {
            background-color: #f8f9fa;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
        }

        .select2-container--open .select2-dropdown--below {
            border-top: none;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-flask"></i>
                        Mix Formulasi - {{ $rawMaterial->name }} ({{ $rawMaterial->code }})
                    </h3>
                </div>
                <div class="panel-body">

                    <div class="alert alert-info">
                        <strong>Bahan Baku Utama:</strong> {{ $rawMaterial->name }}
                        ({{ $rawMaterial->percentage }}%) - Kode: {{ $rawMaterial->code }}
                    </div>

                    <form id="mixForm" action="{{ route('material.mix.store', $rawMaterial->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="parent_material_id" value="{{ $rawMaterial->id }}">

                        <table class="table table-bordered table-mix" id="mixTable">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th style="color: white;" width="5%">No</th>
                                    <th style="color: white;" width="45%">Bahan Baku Child</th>
                                    <th style="color: white;" width="25%">Persentase (%)</th>
                                    <th style="color: white;" width="15%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($mixMaterials as $index => $mix)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <select name="mix[{{ $index }}][child_material_id]"
                                                class="form-control select2-ajax" data-parent-id="{{ $rawMaterial->id }}"
                                                required>
                                                <option value="">Pilih Bahan Baku</option>
                                                @if (isset($mix))
                                                    <option value="{{ $mix->child_material_id }}" selected>
                                                        {{ $mix->childMaterial->name }} ({{ $mix->childMaterial->code }})
                                                    </option>
                                                @endif
                                            </select>
                                            <input type="hidden" name="mix[{{ $index }}][id]"
                                                value="{{ $mix->id ?? '' }}">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="100"
                                                name="mix[{{ $index }}][percentage]" class="form-control"
                                                value="{{ $mix->percentage }}" required>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-danger remove-row">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="empty-row">
                                        <td colspan="4" class="text-center text-muted">
                                            Belum ada formulasi mix. Klik tombol di bawah untuk menambahkan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>

                        <div class="text-right mb-3" style="margin: 0 0 10px 0;">
                            <button type="button" id="addRow" class="btn btn-success">
                                <i class="fa fa-plus"></i> Tambah Bahan Mix
                            </button>
                        </div>

                        <div class="text-right">
                            <a href="{{ route('material.index') }}" class="btn btn-default">
                                Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Semua Mix
                            </button>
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
        let rowIndex = {{ $mixMaterials->count() }};

        function initSelect2Ajax(element) {
            element.select2({
                width: '100%',
                placeholder: "Ketik nama atau kode bahan...",
                allowClear: true,
                ajax: {
                    url: '{{ route('material.search') }}',
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            q: params.term || '',
                            exclude: $(this).data('parent-id'), 
                            page: params.page || 1
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data.items.map(item => ({
                                id: item.id,
                                text: `${item.name} (${item.code})`
                            })),
                            pagination: {
                                more: data.current_page < data.last_page
                            }
                        };
                    },
                    cache: true
                }
            });
        }

        $(document).ready(function() {
            $('.select2-ajax').each(function() {
                const $this = $(this);
                const selectedId = $this.find('option:selected').val() ||
                    ($this.attr('data-selected-id') ? $this.attr('data-selected-id') : null);

                if (selectedId) {
                    $.ajax({
                        url: '{{ route('material.search') }}',
                        data: {
                            id: selectedId
                        }
                    }).then(function(data) {
                        if (data.item) {
                            const option = new Option(
                                `${data.item.name} (${data.item.code})`,
                                data.item.id,
                                true,
                                true
                            );
                            $this.append(option).trigger('change');
                        }
                    });
                }

                initSelect2Ajax($this);
            });

            $('#addRow').click(function() {
                $('.empty-row').remove();

                let newRow = `
        <tr>
            <td class="text-center">${$('#mixTable tbody tr').length + 1}</td>
            <td>
                <select name="mix[${rowIndex}][child_material_id]" 
                        class="form-control select2-ajax" 
                        data-parent-id="{{ $rawMaterial->id }}" 
                        required>
                    <option value="">Ketik untuk mencari bahan...</option>
                </select>
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100"
                       name="mix[${rowIndex}][percentage]" class="form-control" required>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-xs btn-danger remove-row">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>`;

                $('#mixTable tbody').append(newRow);
                initSelect2Ajax($(`select[name="mix[${rowIndex}][child_material_id]"]`));
                rowIndex++;
            });

            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                renumberRows();
            });

            function renumberRows() {
                $('#mixTable tbody tr').each(function(i) {
                    $(this).find('td:first').text(i + 1);
                });
            }
        });
    </script>
@endpush
