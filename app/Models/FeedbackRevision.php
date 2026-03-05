<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeedbackRevision extends Model
{
    use HasFactory;

    protected $table = 't_feedback_revisions';

    protected $fillable = [
        'feedback_item_id',
        'original_formula_id',
        'revision_formula_id',
        'created_by',
    ];

    // Relationships
    public function feedbackItem()
    {
        return $this->belongsTo(SampleDeliveryItem::class, 'feedback_item_id');
    }

    public function originalFormula()
    {
        return $this->belongsTo(Formula::class, 'original_formula_id');
    }

    public function revisionFormula()
    {
        return $this->belongsTo(Formula::class, 'revision_formula_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
