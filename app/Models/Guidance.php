<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Guidance extends Model
{
    protected $table = 't_guidance';

    protected $fillable = [
        'doc_number',
        'effective_date',
        'brand_id',
        'product_id',
        'primary_packaging',
        'secondary_packaging',
        'marking_design',
        'additional_notes',
        'signatures',
        'status',
        'token',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'primary_packaging' => 'array',
        'secondary_packaging' => 'array',
        'marking_design' => 'array',
        'additional_notes' => 'array',
        'signatures' => 'array',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getBpomNumberAttribute()
    {
        return $this->product?->no_bpom;
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'draft' => 'Draft',
            'published' => 'Published',
            'completed' => 'Completed',
        ];
        return $labels[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'draft' => 'badge-secondary',
            'published' => 'badge-info',
            'completed' => 'badge-success',
        ];
        return $colors[$this->status] ?? 'badge-secondary';
    }

    public function getShareUrlAttribute()
    {
        return $this->token ? route('public.guidance.show', $this->token) : null;
    }

    public static function getNextDocNumber($customerCode)
    {
        $yearMonth = now()->format('my');
        $prefix = 'GD/' . $customerCode . '/';
        $lastDoc = static::where('doc_number', 'like', $prefix . '%/' . $yearMonth)
            ->orderBy('id', 'desc')
            ->value('doc_number');

        if ($lastDoc) {
            $parts = explode('/', $lastDoc);
            $lastSeq = (int)($parts[2] ?? 0);
            $newSeq = $lastSeq + 1;
        } else {
            $newSeq = 1;
        }

        return $prefix . str_pad($newSeq, 3, '0', STR_PAD_LEFT) . '/' . $yearMonth;
    }

    public static function defaultTemplate()
    {
        return [
            'primary_packaging' => [
                [
                    'image' => null,
                    'details' => [
                        ['label' => 'Jenis Kemasan', 'value' => ''],
                        ['label' => 'Bahan', 'value' => ''],
                        ['label' => 'Ukuran', 'value' => ''],
                        ['label' => 'Bagian Kemasan', 'value' => ''],
                    ],
                ],
            ],
            'secondary_packaging' => [
                [
                    'image' => null,
                    'details' => [
                        ['label' => 'Tipe', 'value' => ''],
                        ['label' => 'Bahan', 'value' => ''],
                        ['label' => 'Ukuran (p x l)', 'value' => ''],
                        ['label' => 'Warna', 'value' => ''],
                        ['label' => 'Posisi', 'value' => ''],
                    ],
                ],
            ],
            'marking_design' => [
                [
                    'section_title' => '1. [Nama Bagian]',
                    'images' => [],
                    'details' => [
                        ['label' => 'Tipe', 'value' => ''],
                        ['label' => 'Finishing', 'value' => ''],
                    ],
                ],
            ],
            'additional_notes' => [
                [
                    'title' => '[Keterangan Umum]',
                    'points' => [''],
                ],
            ],
            'signatures' => [
                [
                    'role' => '',
                    'name' => '',
                    'position' => '',
                    'date' => '',
                    'signature_image' => '',
                ],
            ],
        ];
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->token) {
                $model->token = Str::random(64);
            }
        });
    }
}
