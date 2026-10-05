<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionKopBatchRecord extends Model
{
    protected $table = 'production_kop_batch_records';

    protected $fillable = [
        'production_item_id',
        'weighing_id',
        'raw_material_id',
        'packaging_id',
        'readiness_id',
        'line_inspection_id',
        'review_id',
    ];

    // Relationships to KopBatchRecord
    public function batchWeighingRecord()
    {
        return $this->belongsTo(KopBatchRecord::class, 'weighing_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(KopBatchRecord::class, 'raw_material_id');
    }

    public function packaging()
    {
        return $this->belongsTo(KopBatchRecord::class, 'packaging_id');
    }

    public function facilityReadinessChecklist()
    {
        return $this->belongsTo(KopBatchRecord::class, 'readiness_id');
    }

    public function packagingLineInspection()
    {
        return $this->belongsTo(KopBatchRecord::class, 'line_inspection_id');
    }

    public function batchReviewRecord()
    {
        return $this->belongsTo(KopBatchRecord::class, 'review_id');
    }

    // Inverse on ProductionItem
    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }
}
