<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcSpecification extends Model
{
    protected $table = 't_qc_specification';

    public const TYPE_RAW_MATERIAL = 'RAW_MATERIAL';
    public const TYPE_PACKAGING = 'PACKAGING';
    public const TYPE_BULK = 'BULK';
    public const TYPE_FINISHED_GOOD = 'FINISHED_GOOD';

    /**
     * Konfigurasi per jenis: slug URL, judul, tipe kop (kop_batch_records.type),
     * akhiran permission dan departemen yang tampil di kop.
     */
    public const TYPES = [
        self::TYPE_RAW_MATERIAL => [
            'slug' => 'raw-material',
            'label' => 'Spesifikasi Bahan Baku',
            'kop' => 'raw_material_specification',
            'permission' => 'spesifikasi bahan baku',
            'department' => 'Quality Control',
        ],
        self::TYPE_PACKAGING => [
            'slug' => 'packaging',
            'label' => 'Spesifikasi Bahan Pengemas',
            'kop' => 'packaging_material_specification',
            'permission' => 'spesifikasi bahan pengemas',
            'department' => 'Quality Control',
        ],
        self::TYPE_BULK => [
            'slug' => 'bulk',
            'label' => 'Spesifikasi Produk Ruahan',
            'kop' => 'ruahan_specification',
            'permission' => 'spesifikasi produk ruahan',
            'department' => 'Research and Development',
        ],
        self::TYPE_FINISHED_GOOD => [
            'slug' => 'finished-goods',
            'label' => 'Spesifikasi Produk Jadi',
            'kop' => 'finished_good_specification',
            'permission' => 'spesifikasi produk jadi',
            'department' => 'Quality Control',
        ],
    ];

    /** Poin awal ruahan (lampiran Spesifikasi Produk Ruahan). */
    public const BULK_POINTS = ['Warna', 'Bau', 'pH', 'Viskositas', 'Berat Jenis', 'Homogenitas'];

    /** Poin produk jadi yang nilainya otomatis dari No. NA (BPOM) produk, tetap bisa diedit. */
    public const POM_NA_POINT = 'Kesesuaian POM NA';

    protected $fillable = [
        'type',
        'ingredient_technical_id',
        'packaging_type_id',
        'product_id',
        'formula_id',
        'physical_form',
        'image',
        'company_id',
        'created_by',
        'updated_by',
    ];

    /** Label kolom physical_form per jenis. */
    public static function physicalFormLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_PACKAGING => 'Jenis Kemasan',
            self::TYPE_BULK => 'Penampakan',
            default => 'Bentuk Sediaan',
        };
    }

    public static function typeBySlug(string $slug): ?string
    {
        foreach (self::TYPES as $type => $cfg) {
            if ($cfg['slug'] === $slug) {
                return $type;
            }
        }

        return null;
    }

    public function config(): array
    {
        return self::TYPES[$this->type];
    }

    public function items()
    {
        return $this->hasMany(QcSpecificationItem::class, 'qc_specification_id')->orderBy('id');
    }

    public function ingredientTechnical()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'ingredient_technical_id')->withTrashed();
    }

    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'packaging_type_id')->withTrashed();
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Poin awal form baru sesuai jenis (sama dengan poin pengecekan QC). */
    public static function defaultPoints(string $type): array
    {
        if ($type === self::TYPE_PACKAGING) {
            $rows = [];
            foreach (MixingQc::PACKAGING_SECTIONS as $section => $list) {
                foreach ($list as $tes) {
                    $rows[] = $section . ' - ' . $tes;
                }
            }

            return $rows;
        }

        return match ($type) {
            self::TYPE_RAW_MATERIAL => MixingQc::STOCK_TESTS,
            self::TYPE_FINISHED_GOOD => MixingQc::FINISHED_GOOD_TESTS,
            default => self::BULK_POINTS,
        };
    }

    /**
     * Nilai spesifikasi per poin (poin => spesifikasi) untuk mengisi form pengecekan QC.
     * $subjectId = bahan baku teknis / tipe kemasan / produk; ruahan juga dicocokkan dengan no formulasi aktif.
     */
    public static function specificationMap(string $type, ?int $subjectId, ?int $formulaId = null): array
    {
        if (! $subjectId) {
            return [];
        }

        $column = match ($type) {
            self::TYPE_RAW_MATERIAL => 'ingredient_technical_id',
            self::TYPE_PACKAGING => 'packaging_type_id',
            default => 'product_id',
        };

        $spec = static::query()->where('type', $type)->where($column, $subjectId)
            ->when($type === self::TYPE_BULK, fn ($q) => $q->whereRaw('formula_id <=> ?', [$formulaId]))
            ->latest('id')->first();

        if (! $spec) {
            return [];
        }

        return QcSpecificationItem::where('qc_specification_id', $spec->id)
            ->pluck('specification', 'specification_point')
            ->filter(fn ($v) => trim((string) $v) !== '')
            ->all();
    }

    /** Nama bahan/kemasan/produk untuk daftar dan PDF (relasi harus sudah di-eager load). */
    public function subjectName(): string
    {
        return match ($this->type) {
            self::TYPE_RAW_MATERIAL => $this->ingredientTechnical?->ingredient_name ?? '-',
            self::TYPE_PACKAGING => $this->packagingType ? PackagingType::formatDisplayName($this->packagingType) : '-',
            default => $this->product ? trim(($this->product->brand?->brand_name ?? '') . ' ' . $this->product->name) : '-',
        };
    }

    public function supplierName(): string
    {
        $supplier = $this->type === self::TYPE_RAW_MATERIAL
            ? $this->ingredientTechnical?->supplier
            : $this->packagingType?->supplier;

        return $supplier?->full_name ?? '-';
    }
}
