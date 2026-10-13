<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    use HasFactory;

    protected $table = 't_receipts';

    protected $fillable = [
        'payment_log_id',
        'invoice_id',
        'supplier_id',
        'receipt_no',
        'sequence',
        'year',
        'received_from',
        'for_payment',
        'amount',
        'issued_date',
        'verify_code',
        'signed_by',
        'signed_at',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'issued_date' => 'date',
        'signed_at' => 'datetime',
    ];

    public function paymentLog()
    {
        return $this->belongsTo(PaymentLog::class, 'payment_log_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getTerbilangAttribute(): string
    {
        return ucfirst(self::terbilang((int) round($this->amount))) . ' rupiah';
    }

    public static function terbilang(int $n): string
    {
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 0) return 'minus ' . self::terbilang(-$n);
        if ($n < 12) return $words[$n];
        if ($n < 20) return self::terbilang($n - 10) . ' belas';
        if ($n < 100) {
            $r = $n % 10;
            return self::terbilang((int) ($n / 10)) . ' puluh' . ($r ? ' ' . self::terbilang($r) : '');
        }
        if ($n < 200) return 'seratus' . ($n % 100 ? ' ' . self::terbilang($n % 100) : '');
        if ($n < 1000) return $words[(int) ($n / 100)] . ' ratus' . ($n % 100 ? ' ' . self::terbilang($n % 100) : '');
        if ($n < 2000) return 'seribu' . ($n % 1000 ? ' ' . self::terbilang($n % 1000) : '');
        if ($n < 1000000) return self::terbilang((int) ($n / 1000)) . ' ribu' . ($n % 1000 ? ' ' . self::terbilang($n % 1000) : '');
        if ($n < 1000000000) return self::terbilang((int) ($n / 1000000)) . ' juta' . ($n % 1000000 ? ' ' . self::terbilang($n % 1000000) : '');
        if ($n < 1000000000000) return self::terbilang((int) ($n / 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . self::terbilang($n % 1000000000) : '');
        return self::terbilang((int) ($n / 1000000000000)) . ' triliun' . ($n % 1000000000000 ? ' ' . self::terbilang($n % 1000000000000) : '');
    }
}
