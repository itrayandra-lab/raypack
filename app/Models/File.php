<?php

namespace App\Models;

use App\Helpers\FileHelper;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class File extends Model
{
    use HasFactory;

    protected $table = 'files';
    protected $fillable = [
        'name',
        'type',
        'file_path',
        'raw_material_detail_id',
        'product_notification_request_id',
        'raw_material_id',
    ];

    public static function createFileRecord(
        string $originalName,
        string $type,
        UploadedFile $uploadedFile,
        ?int $rawMaterialDetailId = null,
        ?int $productNotificationRequestId = null,
        ?int $rawMaterialId = null
    ): File {
        $extension = $uploadedFile->getClientOriginalExtension();
        $randomName = Str::random(12) . '_' . date('YmdHis') . '.' . $extension;

        $path = FileHelper::saveFile(
            $uploadedFile,
            $type,
            $randomName
        );

        return self::create([
            'name'                          => $originalName,
            'type'                          => $type,
            'file_path'                     => $path,
            'raw_material_detail_id'        => $rawMaterialDetailId,
            'product_notification_request_id' => $productNotificationRequestId,
            'raw_material_id'               => $rawMaterialId,
        ]);
    }

    public function rawMaterialDetail(): BelongsTo
    {
        return $this->belongsTo(RawMaterialDetail::class, 'raw_material_detail_id');
    }

    public function productNotificationRequest(): BelongsTo
    {
        return $this->belongsTo(ProductNotificationRequest::class, 'product_notification_request_id');
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }
}