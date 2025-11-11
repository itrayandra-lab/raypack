{{-- Form yang dipakai di create & edit --}}
<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label>Prefix</label>
            <select name="prefix" class="form-control" {{ $mode === 'edit' ? 'id=edit_prefix' : '' }}>
                <option value="">-- Pilih --</option>
                @foreach (greeting_prefixes() as $prefix)
                    <option value="{{ $prefix }}"
                        {{ old('prefix', $data->prefix ?? '') == $prefix ? 'selected' : '' }}>
                        {{ $prefix }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>


    <div class="col-md-9">
        <div class="form-group">
            <label>Nama <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control"
                   placeholder="Nama Supplier" required
                   oninput="this.value = this.value.toUpperCase()"
                   autocomplete="off"
                   {{ $mode === 'create' ? 'id=create_name' : 'id=edit_name' }}>
            <small {{ $mode === 'create' ? 'id=name-status' : 'id=edit-name-status' }} class="form-text"></small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Kode</label>
            <input type="text" name="code" class="form-control"
                   placeholder="Masukkan kode supplier" required
                   oninput="this.value = this.value.toUpperCase()"
                   {{ $mode === 'edit' ? 'id=edit_code' : '' }}>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Tipe Supplier</label>
            <select name="supplier_type" class="form-control" required
                    {{ $mode === 'edit' ? 'id=edit_supplier_type' : '' }}>
                <option value="raw_material">Bahan Baku</option>
                <option value="packaging">Kemasan</option>
                <option value="both">Kemasan & Bahan Baku</option>
            </select>
        </div>
    </div>

    <input type="hidden" name="type" value="external">

    <div class="col-md-6">
        <div class="form-group">
            <label>Telepon</label>
            <input type="text" name="phone" class="form-control"
                   placeholder="Masukkan nomor telepon"
                   {{ $mode === 'edit' ? 'id=edit_phone' : '' }}>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control"
                   placeholder="Masukkan email"
                   {{ $mode === 'edit' ? 'id=edit_email' : '' }}>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Alamat</label>
            <textarea name="address" class="form-control" placeholder="Masukkan alamat"
                              {{ $mode === 'edit' ? 'id=edit_address' : '' }}></textarea>
        </div>
    </div>
</div>