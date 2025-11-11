@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Manajemen {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create customer')
                    <div class="panel-action mb-3">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createCustomerModal">
                            <i class="fa fa-plus"></i> Tambah Data
                        </button>
                        @can('import customer')
                            <button class="btn btn-primary btn-sm ml-2" data-toggle="modal" data-target="#importCustomerModal">
                                <i class="fa fa-upload"></i> Impor Excel
                            </button>
                        @endcan
                    </div>
                @endcan

                @can('view customer')
                    <div class="table-responsive">
                        <table id="customers-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Telepon</th>
                                    <th>Bank</th>
                                    <th>PIC</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                @else
                    <p class="text-danger">Anda tidak memiliki izin untuk melihat data customer.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- Modal Tambah/Edit Customer --}}
@include('pages.admin.master_data.customers.modals.create')
@include('pages.admin.master_data.customers.modals.edit')
@include('pages.admin.master_data.customers.modals.import')

{{-- Modal Bank --}}
@include('pages.admin.master_data.customers.modals.bank_add')
@include('pages.admin.master_data.customers.modals.bank_edit')

{{-- Modal PIC (Custom Select2) --}}
@include('pages.admin.master_data.customers.modals.pic_add')
@include('pages.admin.master_data.customers.modals.pic_edit')

{{-- MODAL SHOW CUSTOMER --}}
@include('pages.admin.master_data.customers.modals.show')
@endsection

@push('styles')
    <style>
        .autocomplete-suggestions { position: absolute; background: #fff; border: 1px solid #ddd; z-index: 9999; width: 100%; max-height: 150px; overflow-y: auto; display: none; }
        .autocomplete-suggestions div { padding: 6px 10px; cursor: pointer; }
        .autocomplete-suggestions div:hover { background: #f0f0f0; }
    </style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('form input, form textarea').attr('autocomplete', 'off');
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // === DATATABLE ===
    const table = $('#customers-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('customer.index') }}',
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code' },
            { data: 'name' },
            { data: 'phone_number' },
            { data: 'bank', orderable: false, searchable: false },
            { data: 'pic', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false }
        ],
        language: {
            processing: "Memuat data...",
            emptyTable: "Tidak ada data tersedia",
            zeroRecords: "Tidak ditemukan data yang cocok"
        }
    });

    // ===== AUTOCOMPLETE (cek duplikasi nama) =====
    function setupAutocomplete(inputId, url, statusId) {
        const input = document.getElementById(inputId);
        const status = document.getElementById(statusId);
        if (!input || !status) return;

        const suggestionBox = document.createElement('div');
        suggestionBox.classList.add('autocomplete-suggestions');

        input.parentNode.style.position = 'relative';
        input.parentNode.appendChild(suggestionBox);

        let currentFocus = -1;

        input.addEventListener('input', async function() {
            const query = this.value.trim().toUpperCase();
            suggestionBox.innerHTML = '';
            suggestionBox.style.display = 'none';
            currentFocus = -1;
            status.textContent = '';

            if (query.length < 2) return;

            try {
                const response = await fetch(`${url}?term=${encodeURIComponent(query)}`);
                const data = await response.json();

                if (Array.isArray(data) && data.length > 0) {
                    status.textContent = 'Nama ini ada yang mirip !';
                    status.className = 'form-text text-danger';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.textContent = String(item.value || item.name || '').toUpperCase();
                        div.addEventListener('click', () => {
                            input.value = div.textContent;
                            suggestionBox.innerHTML = '';
                            suggestionBox.style.display = 'none';
                            status.textContent = 'Nama ini ada yang mirip !';
                            status.className = 'form-text text-danger';
                        });
                        suggestionBox.appendChild(div);
                    });
                    suggestionBox.style.display = 'block';
                } else {
                    status.textContent = 'Nama ini belum terdaftar';
                    status.className = 'form-text text-success';
                }
            } catch (error) {
                console.error('Autocomplete error:', error);
                status.textContent = 'Terjadi kesalahan saat memeriksa nama';
                status.className = 'form-text text-danger';
            }
        });

        input.addEventListener('keydown', function(e) {
            const items = suggestionBox.querySelectorAll('div');
            if (e.key === 'ArrowDown') {
                currentFocus++;
                addActive(items);
            } else if (e.key === 'ArrowUp') {
                currentFocus--;
                addActive(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (currentFocus > -1 && items[currentFocus]) items[currentFocus].click();
            }
        });

        document.addEventListener('click', function(e) {
            if (e.target !== input) {
                suggestionBox.innerHTML = '';
                suggestionBox.style.display = 'none';
            }
        });

        function addActive(items) {
            if (!items.length) return;
            removeActive(items);
            if (currentFocus >= items.length) currentFocus = 0;
            if (currentFocus < 0) currentFocus = items.length - 1;
            items[currentFocus].style.background = '#f0f0f0';
        }

        function removeActive(items) {
            items.forEach(i => i.style.background = '#fff');
        }
    }

    setupAutocomplete('create_name', '{{ route('customer.autocomplete') }}', 'name-status');
    setupAutocomplete('edit_name', '{{ route('customer.autocomplete') }}', 'edit-name-status');

    class CustomSelect2 {
        constructor(element, options = {}) {
            this.element = element;
            this.options = Object.assign({
                placeholder: 'Ketik untuk mencari...',
                allowClear: true,
                multiple: true
            }, options);

            this.selected = [];
            this.data = [];
            this.filtered = [];
            this.searchTerm = '';

            this.init();
        }

        init() {
            this.createStructure();
            this.bindEvents();
            this.render();
        }

        createStructure() {
            const wrapper = document.createElement('div');
            wrapper.className = 'custom-select2';

            const selection = document.createElement('div');
            selection.className = 'select2-selection';

            const search = document.createElement('div');
            search.className = 'select2-search';
            const input = document.createElement('input');
            input.type = 'text';
            input.placeholder = this.options.placeholder;
            search.appendChild(input);

            const arrow = document.createElement('div');
            arrow.className = 'select2-arrow';
            arrow.innerHTML = '<b></b>';

            const dropdown = document.createElement('div');
            dropdown.className = 'select2-dropdown';
            const results = document.createElement('div');
            results.className = 'select2-results';
            dropdown.appendChild(results);

            selection.appendChild(search);
            selection.appendChild(arrow);
            wrapper.appendChild(selection);
            wrapper.appendChild(dropdown);
            this.element.parentNode.insertBefore(wrapper, this.element);
            wrapper.appendChild(this.element);
            this.element.style.display = 'none';

            this.wrapper = wrapper;
            this.selection = selection;
            this.input = input;
            this.dropdown = dropdown;
            this.results = results;
        }

        bindEvents() {
            this.selection.addEventListener('click', (e) => {
                if (e.target.closest('.select2-selection__choice__remove')) return;
                this.open();
                this.input.focus();
            });

            this.input.addEventListener('input', () => {
                this.searchTerm = this.input.value.toLowerCase();
                this.filter();
                this.renderResults();
                this.open();
            });

            this.input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') this.close();
                if (e.key === 'Enter') {
                    const highlighted = this.results.querySelector('.highlighted');
                    if (highlighted) this.selectOption(highlighted.dataset.value);
                }
            });

            document.addEventListener('click', (e) => {
                if (!this.wrapper.contains(e.target)) this.close();
            });
        }

        setData(data) {
            this.data = data.map(item => ({
                id: item.id,
                text: item.greeting + ' ' + item.name
            }));
            console.log(data);
            
            this.filter();
            this.renderResults();
        }

        filter() {
            this.filtered = this.data.filter(item =>
                item.text.toLowerCase().includes(this.searchTerm)
            );
        }

        render() {
            const choices = this.selection.querySelectorAll('.select2-selection__choice');
            choices.forEach(c => c.remove());

            this.selected.forEach(item => {
                const choice = document.createElement('span');
                choice.className = 'select2-selection__choice';
                choice.innerHTML = `
                    ${item.text}
                    <span class="select2-selection__choice__remove" data-id="${item.id}">×</span>
                `;
                choice.querySelector('.select2-selection__choice__remove').addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.remove(item.id);
                });
                this.selection.insertBefore(choice, this.selection.querySelector('.select2-search'));
            });

            if (this.selected.length === 0) {
                this.input.placeholder = this.options.placeholder;
            } else {
                this.input.placeholder = '';
            }
        }

        renderResults() {
            this.results.innerHTML = '';
            if (this.filtered.length === 0) {
                const opt = document.createElement('div');
                opt.className = 'select2-results__option';
                opt.textContent = 'Tidak ditemukan';
                opt.style.color = '#999';
                this.results.appendChild(opt);
                return;
            }

            this.filtered.forEach((item) => {
                if (this.selected.find(s => s.id == item.id)) return;

                const opt = document.createElement('div');
                opt.className = 'select2-results__option';
                opt.dataset.value = item.id;
                opt.textContent = item.text;
                opt.addEventListener('click', () => this.selectOption(item.id));
                opt.addEventListener('mouseenter', () => {
                    this.results.querySelectorAll('.highlighted').forEach(h => h.classList.remove('highlighted'));
                    opt.classList.add('highlighted');
                });
                this.results.appendChild(opt);
            });
        }

        selectOption(id) {
            const item = this.data.find(d => d.id == id);
            if (item && !this.selected.find(s => s.id == id)) {
                this.selected.push(item);
                this.element.value = this.selected.map(s => s.id).join(',');
                this.render();
                this.input.value = '';
                this.searchTerm = '';
                this.filter();
                this.renderResults();
            }
            this.input.focus();
        }

        remove(id) {
            this.selected = this.selected.filter(s => s.id != id);
            this.element.value = this.selected.map(s => s.id).join(',');
            this.render();
            this.filter();
            this.renderResults();
        }

        open() {
            this.dropdown.classList.add('open');
            this.renderResults();
        }

        close() {
            this.dropdown.classList.remove('open');
            this.input.value = '';
            this.searchTerm = '';
            this.filter();
        }

        setSelected(ids) {
            if (!Array.isArray(ids)) ids = [];
            this.selected = this.data
                .filter(d => ids.includes(d.id))
                .map(d => ({ id: d.id, text: d.text }));
            this.element.value = ids.join(',');
            this.render();
        }
    }

    // === INIT CUSTOM SELECT2 ===
    let addPicSelect, editPicSelect;
    function initCustomSelect2() {
        const addEl = document.getElementById('add_pic_input');
        const editEl = document.getElementById('edit_pic_input');
        if (addEl && !addPicSelect) addPicSelect = new CustomSelect2(addEl);
        if (editEl && !editPicSelect) editPicSelect = new CustomSelect2(editEl);
    }

    // === TAMBAH PIC ===
    $(document).on('click', '.add-pic', function(e) {
        e.preventDefault();
        const customerId = $(this).data('customer-id');
        $.get(`/portal/customer/${customerId}/pic/add`, function(res) {
            initCustomSelect2();
            addPicSelect.setData(res.pics);
            addPicSelect.setSelected([]);
            $('#add_pic_customer_id').val(customerId);
            $('#add-pic-form').attr('action', `/portal/customer/${customerId}/pic`);
            $('#addPicModal').modal('show');
        });
    });

    $('#add-pic-form').on('submit', function(e) {
        e.preventDefault();
        const picIds = $('#add_pic_input').val().split(',').filter(id => id);
        if (picIds.length === 0) {
            Swal.fire('Pilih PIC', 'Pilih minimal 1 PIC', 'warning');
            return;
        }

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: { pic_id: picIds },
            success: function(res) {
                $('#addPicModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
            }
        });
    });

    // === EDIT PIC ===
    $(document).on('click', '.edit-pic', function(e) {
        e.preventDefault();
        const customerId = $(this).data('customer-id');
        $.get(`/portal/customer/pic/${customerId}/edit`, function(res) {
            initCustomSelect2();

            const pics = Array.isArray(res.pics) ? res.pics : [];
            const selected = Array.isArray(res.selected_pics) ? res.selected_pics : [];

            editPicSelect.setData(pics);
            editPicSelect.setSelected(selected);

            $('#edit-pic-form').attr('action', `/portal/customer/pic/${customerId}`);
            $('#editPicModal').modal('show');
        }).fail(function() {
            Swal.fire('Error', 'Gagal memuat data PIC', 'error');
        });
    });

    $('#edit-pic-form').on('submit', function(e) {
        e.preventDefault();
        const picIds = $('#edit_pic_input').val().split(',').filter(id => id);
        if (picIds.length === 0) {
            Swal.fire('Pilih PIC', 'Pilih minimal 1 PIC', 'warning');
            return;
        }

        $.ajax({
            url: $(this).attr('action'),
            method: 'PUT',
            data: { pic_id: picIds },
            success: function(res) {
                $('#editPicModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
            }
        });
    });

    // === CUSTOMER & BANK (Tetap sama) ===
    $('#create-customer-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#createCustomerModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
                $('#create-customer-form')[0].reset();
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
            }
        });
    });

    $(document).on('click', '.edit-customer', function() {
        const data = $(this).data();
        $('#edit-customer-form').attr('action', '/portal/customer/' + data.id);
        ['prefix', 'name', 'phone_number', 'email', 'address', 'city', 'note'].forEach(f => {
            $(`#edit_${f}`).val(data[f] || '');
        });
        $('#editCustomerModal').modal('show');
    });

    $('#edit-customer-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            method: 'PUT',
            data: $(this).serialize(),
            success: function(res) {
                $('#editCustomerModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
            }
        });
    });

    $(document).on('click', '.show-customer', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        $.get(`/portal/customer/${id}`, function(data) {
            $('#show_name').text(data.prefix ? data.prefix + ' ' + data.name : data.name);
            $('#show_phone').text(data.phone_number || '-');
            $('#show_email').text(data.email || '-');
            $('#show_address').text(data.address || '-');
            $('#show_city').text(data.city || '-');
            $('#show_note').text(data.note || '-');

            // Bank
            const bankHtml = data.banks.map(b => `
                <div class="mb-2 p-2 border rounded">
                    <strong>${b.bank}</strong><br>
                    A/N: ${b.account_owner_name}<br>
                    No. Rek: ${b.account_number}
                </div>
            `).join('');
            $('#show_banks').html(bankHtml || '<em>Tidak ada rekening</em>');

            // PIC
            const picHtml = data.pics.length > 0
                ? `<div class="row">
                    ${data.pics.map(p => `
                        <div class="col-md-6 mb-2">
                            <div>
                                <strong>${p.name}</strong><br>
                                ${p.email ? `<small class="text-muted">${p.email}</small>` : ''}
                            </div>
                        </div>
                    `).join('')}
                </div>`
                : '<em>Tidak ada PIC</em>';

            $('#show_pics').html(picHtml);

            $('#showCustomerModal').modal('show');
        });
    });

    // Bank Add/Edit
    $(document).on('click', '.add-bank', function(e) {
        e.preventDefault();
        const id = $(this).data('customer-id');
        $('#add_bank_customer_id').val(id);
        $('#add-bank-form').attr('action', `/portal/customer/${id}/bank`);
        $('#addBankModal').modal('show');
    });

    $('#add-bank-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#addBankModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
            }
        });
    });

    $(document).on('click', '.edit-bank', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        $.get(`/portal/customer/bank/${id}/edit`, function(data) {
            $('#edit_account_owner_name').val(data.account_owner_name);
            $('#edit_bank').val(data.bank);
            $('#edit_account_number').val(data.account_number);
            $('#edit-bank-form').attr('action', `/portal/customer/bank/${id}`);
            $('#editBankModal').modal('show');
        });
    });

    $('#edit-bank-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            method: 'PUT',
            data: $(this).serialize(),
            success: function(res) {
                $('#editBankModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses!', res.message, 'success');
            }
        });
    });

    // Delete confirm
    $(document).on('submit', '.delete-form', function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Yakin hapus?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus!'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: this.action,
                    method: 'DELETE',
                    data: $(this).serialize(),
                    success: () => {
                        table.ajax.reload();
                        Swal.fire('Terhapus!', '', 'success');
                    }
                });
            }
        });
    });
});
</script>
@endpush