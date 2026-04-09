<tr>
    <td>
        <select name="items[{{ $index }}][item_type]" class="form-control select2-item-type" required style="width:100%">
            <option value="">-- Pilih --</option>
            <option value="INGREDIENT" {{ isset($item) && $item->item_type === 'INGREDIENT' ? 'selected' : '' }}>Bahan Baku</option>
            <option value="PACKAGING"  {{ isset($item) && $item->item_type === 'PACKAGING'  ? 'selected' : '' }}>Kemasan</option>
            <option value="SPAREPART"  {{ isset($item) && $item->item_type === 'SPAREPART'  ? 'selected' : '' }}>Sparepart</option>
            <option value="OTHER"      {{ isset($item) && $item->item_type === 'OTHER'      ? 'selected' : '' }}>Lainnya</option>
        </select>
    </td>
    <td>
        <input type="text" name="items[{{ $index }}][item_name]" class="form-control"
               value="{{ $item->item_name ?? '' }}" placeholder="Nama barang...">
    </td>
    <td>
        <input type="number" name="items[{{ $index }}][quantity]" class="form-control"
               value="{{ $item->quantity ?? 1 }}" min="0.0001" step="any" required>
    </td>
    <td>
        <select name="items[{{ $index }}][uom_id]" class="form-control" required>
            <option value="">--</option>
            @foreach($uoms as $uom)
                <option value="{{ $uom->id }}" {{ isset($item) && $item->uom_id == $uom->id ? 'selected' : '' }}>
                    {{ $uom->symbol }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="date" name="items[{{ $index }}][required_date]" class="form-control"
               value="{{ isset($item) && $item->required_date ? $item->required_date->format('Y-m-d') : '' }}">
    </td>
    <td>
        <input type="text" name="items[{{ $index }}][note]" class="form-control"
               value="{{ $item->note ?? '' }}" placeholder="Catatan...">
    </td>
    <td>
        <button type="button" class="btn btn-danger btn-xs remove-row"><i class="fa fa-trash"></i></button>
    </td>
</tr>
