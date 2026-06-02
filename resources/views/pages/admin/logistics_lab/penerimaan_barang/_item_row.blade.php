<tr class="item-row">
    <td>
        <input type="text" name="items[__IDX__][description]" class="form-control"
            placeholder="Deskripsi barang..." required maxlength="500">
    </td>
    <td>
        <input type="number" name="items[__IDX__][netto]" class="form-control"
            step="0.001" min="0" placeholder="0">
    </td>
    <td>
        <select name="items[__IDX__][unit_id]" class="form-control select2-unit" required style="width:100%;">
            <option value="">Satuan</option>
            @foreach($uoms as $uom)
                <option value="{{ $uom->id }}">{{ $uom->symbol }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="number" name="items[__IDX__][qty]" class="form-control"
            step="0.001" min="0.001" placeholder="0" required>
    </td>
    <td>
        <input type="text" name="items[__IDX__][notes]" class="form-control"
            placeholder="Keterangan..." maxlength="500">
    </td>
    <td>
        <input type="file" name="items[__IDX__][attachment]" class="form-control"
            accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
    </td>
    <td class="text-center">
        <button type="button" class="btn btn-danger btn-xs remove-row">
            <i class="fa fa-trash"></i>
        </button>
    </td>
</tr>
