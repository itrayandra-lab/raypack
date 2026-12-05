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
        'product_variant',
        'customer_id',
        'no_bpom',
        'is_template',
        'file_path',
        'primary_packaging',
        'secondary_packaging',
        'marking_design',
        'additional_notes',
        'signatures',
        'token',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'is_template' => 'boolean',
        'product_variant' => 'array',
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

    public function customer()
    {
        return $this->belongsTo(Customer::class);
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
        return $this->no_bpom ?: $this->product?->no_bpom;
    }

    public function getShareUrlAttribute()
    {
        return $this->token ? route('public.guidance.show', $this->token) : null;
    }

    public static function getNextDocNumber($customerCode)
    {
        $yearMonth = now()->format('my');

        $docs = static::where('doc_number', 'like', 'GD/%/' . $yearMonth)
            ->pluck('doc_number');

        $maxSeq = 0;
        foreach ($docs as $doc) {
            $parts = explode('/', $doc);
            $seq = (int)($parts[2] ?? 0);
            if ($seq > $maxSeq) $maxSeq = $seq;
        }

        return 'GD/' . $customerCode . '/' . str_pad($maxSeq + 1, 3, '0', STR_PAD_LEFT) . '/' . $yearMonth;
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
                    'role' => 'Dibuat Oleh',
                    'name' => '',
                    'position' => '',
                    'date' => '',
                    'signature_image' => '',
                ],
                [
                    'role' => 'Customer',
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
