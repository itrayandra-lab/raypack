<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const SUBJECTS = [
        'Quotation' => 'Quotation', 'PoCustomer' => 'PO Customer', 'PoSupplier' => 'PO Supplier',
        'DeliveryOrder' => 'Surat Jalan', 'Invoice' => 'Invoice', 'InvoicePayment' => 'Pembayaran customer',
        'InvoiceCharge' => 'Biaya tambahan', 'SupplierPayment' => 'Pembayaran supplier',
        'StockAdjustment' => 'Penyesuaian stok', 'Customer' => 'Customer', 'Supplier' => 'Supplier',
        'Product' => 'Produk', 'Role' => 'Hak akses', 'User' => 'Pengguna', 'Setting' => 'Pengaturan',
    ];

    protected $fillable = ['user_id', 'user_name', 'action', 'subject_type', 'subject_id', 'label', 'changes'];

    protected $casts = ['changes' => 'array'];
}
