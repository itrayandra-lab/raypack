<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use LogsActivity;

    protected $fillable = ['product_id', 'adjusted_at', 'qty', 'reason', 'created_by'];

    protected $casts = ['adjusted_at' => 'date', 'qty' => 'integer'];
}
