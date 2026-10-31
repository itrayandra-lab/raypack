<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Hki;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_hki')]
#[Description('Returns one ERP HKI registration by ID (read-only). Requires the view hki permission. Includes customer, brand, creator, and classes info. File paths replaced with has_* flags.')]
#[IsReadOnly]
class GetHkiTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'hki';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->hki($user);
    }

    protected function idParameter(): string
    {
        return 'hki_id';
    }

    protected function requestQuery(): Builder
    {
        return Hki::query()
            ->select([
                'id',
                'customer_id',
                'brand_id',
                'ktp_file',
                'email',
                'phone',
                'mailing_address',
                'logo_file',
                'signature_file',
                'created_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'customer:id,nama_customer,greeting',
                'brand:id,brand_name,brand_code,customer_id',
                'creator:id,name',
                'classes:id,hki_id,class_number',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'email' => $row->email,
            'phone' => $row->phone,
            'mailing_address' => $row->mailing_address,
            'has_ktp_file' => $row->ktp_file !== null,
            'has_logo_file' => $row->logo_file !== null,
            'has_signature_file' => $row->signature_file !== null,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'classes' => $row->classes->map(fn ($c) => [
                'id' => $c->id,
                'class_number' => $c->class_number,
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
