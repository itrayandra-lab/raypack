<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryNote extends Model
{
    use HasFactory;

    protected $table = 't_delivery_note';

    protected $fillable = [
        'company_id',
        'sj_no',
        'uuid',
        'order_number',
        'po_id',
        'po_date',
        'category_code',
        'delivery_date',
        'customer_id',
        'customer_address_id',
        'address_name',
        'delivery_address',
        'phone_number',
        'sender_phone_number',
        'resi_no',
        'resi_file',
        'receiver_name',
        'sender_id',
        'status',
        'note',
        'created_by',
        'updated_by',
        'receiver_name',
    ];

    protected $casts = [
        'delivery_date' => 'date:Y-m-d',
        'po_date'       => 'date:Y-m-d',
        'category_code' => \App\Enums\SuratJalanCategory::class,
    ];

    public function po()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Label kategori dari Enum.
     */
    public function getCategoryLabelAttribute(): string
    {
        if ($this->category_code instanceof \App\Enums\SuratJalanCategory) {
            return $this->category_code->label();
        }
        if (is_string($this->category_code) && ($enum = \App\Enums\SuratJalanCategory::tryFrom($this->category_code))) {
            return $enum->label();
        }
        return '-';
    }

    public function isRegistrasi(): bool
    {
        $code = $this->category_code instanceof \App\Enums\SuratJalanCategory
            ? $this->category_code->value
            : $this->category_code;
        return $code === \App\Enums\SuratJalanCategory::REG->value;
    }

    public function isFinishGood(): bool
    {
        $code = $this->category_code instanceof \App\Enums\SuratJalanCategory
            ? $this->category_code->value
            : $this->category_code;
        return $code === \App\Enums\SuratJalanCategory::FG->value;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function customerAddress()
    {
        return $this->belongsTo(CustomerAddress::class, 'customer_address_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function signoffs()
    {
        return $this->hasMany(DeliveryNoteSignoff::class, 'delivery_note_id')->orderBy('order');
    }

    public function signoffFor(string $role): ?DeliveryNoteSignoff
    {
        if ($this->relationLoaded('signoffs')) {
            return $this->signoffs->firstWhere('role', $role);
        }
        return $this->signoffs()->where('role', $role)->first();
    }

    /**
     * Level status berdasar histori tanda tangan (tidak pernah mundur):
     * 1 pengirim=draft, 2 gudang, 3 qc (siap dikirim), 4 driver (delivery),
     * 5 penerima (diterima). pending/cancelled manual tidak ditimpa.
     */
    public static array $statusLevels = [
        'draft'     => 1,
        'warehouse' => 2,
        'qc'        => 3,
        'driver'    => 4,
        'received'  => 5,
    ];

    public static function statusLabels(): array
    {
        return [
            'draft'     => 'Draft',
            'warehouse' => 'Disiapkan Gudang',
            'qc'        => 'Siap Dikirim',
            'driver'    => 'Dalam Pengiriman',
            'received'  => 'Diterima',
            'pending'   => 'Ditunda',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return static::statusLabels()[$this->status] ?? $this->status;
    }

    /**
     * Sinkronkan status dari histori tanda tangan (maju saja).
     * Dipanggil setiap ada tanda tangan masuk.
     */
    public function syncStatusFromSignoffs(): string
    {
        if (in_array($this->status, ['pending', 'cancelled'], true)) {
            return $this->status;
        }

        $map = ['pengirim' => 'draft', 'gudang' => 'warehouse', 'qc' => 'qc', 'driver' => 'driver', 'penerima' => 'received'];
        $maxLevel = 0;
        $status = 'draft';
        foreach ($map as $role => $st) {
            $signoff = $this->signoffFor($role);
            if ($signoff && $signoff->isApproved()) {
                $level = static::$statusLevels[$st] ?? 0;
                if ($level > $maxLevel) {
                    $maxLevel = $level;
                    $status = $st;
                }
            }
        }

        $currentLevel = static::$statusLevels[$this->status] ?? 0;
        if ($maxLevel > $currentLevel) {
            $this->update(['status' => $status]);
            return $status;
        }
        return $this->status;
    }

    /**
     * Status manual oleh admin (pending/cancelled/aktifkan lagi).
     * Hanya selama driver belum tanda tangan.
     */
    public function canManualStatus(): bool
    {
        $driver = $this->signoffFor('driver');
        return !$driver || !$driver->isApproved();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items()
    {
        return $this->hasMany(DeliveryNoteItem::class, 'delivery_note_id')->orderBy('row_number');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'surat_jalan_id');
    }
}
