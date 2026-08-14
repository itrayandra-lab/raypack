<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrototypeRequest extends Model
{
    use HasFactory;

    protected $table = 't_prototype_request';

    protected $fillable = [
        'no_request',
        'no_formulasi',
        'nama_produk',
        'netto',
        'satuan_id',
        'quantity',
        'kemasan',
        'keterangan',
        'status',
        'reviewed_by',
        'review_note',
        'reviewed_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'netto'       => 'decimal:3',
        'quantity'    => 'decimal:3',
        'reviewed_at' => 'datetime',
    ];

    public static array $statusMap = [
        'new'      => ['label' => 'Baru',      'color' => 'primary'],
        'process'  => ['label' => 'Proses',    'color' => 'warning'],
        'approved' => ['label' => 'Disetujui', 'color' => 'success'],
        'rejected' => ['label' => 'Ditolak',   'color' => 'danger'],
        'done'     => ['label' => 'Selesai',   'color' => 'info'],
        'sent'     => ['label' => 'Terkirim',  'color' => 'default'],
    ];

    public static function generateRequestNumber(): string
    {
        $year   = date('y');
        $prefix = "PROTO{$year}-";

        $last = self::where('no_request', 'like', "{$prefix}%")
            ->orderBy('no_request', 'desc')
            ->first();

        $newNumber = $last ? ((int) substr($last->no_request, -3)) + 1 : 1;

        return sprintf('%s%03d', $prefix, $newNumber);
    }

    public function satuan()
    {
        return $this->belongsTo(Uom::class, 'satuan_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(\App\Models\User::class, 'reviewed_by');
    }

    public function chatActionRequests()
    {
        return $this->morphMany(\App\Models\ChatActionRequest::class, 'context');
    }
}
