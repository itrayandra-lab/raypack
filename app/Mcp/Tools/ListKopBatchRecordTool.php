<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\KopBatchRecord;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_kop_batch_records')]
#[Description('Lists ERP KOP batch records (read-only). Requires the view production permission. Look up by id, exact number, or q prefix; filter by type and active state.')]
#[IsReadOnly]
class ListKopBatchRecordTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'produksi';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->produksi($user);
    }

    protected function baseQuery(): Builder
    {
        return KopBatchRecord::query()
            ->select([
                'id',
                'number',
                'type',
                'effective_date',
                'replaces_id',
                'prepared_by_id',
                'prepared_at',
                'reviewed_by_id',
                'reviewed_at',
                'approved_by_id',
                'approved_at',
                'is_active',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'replaces:id,number,type',
                'preparedBy:id,name',
                'reviewedBy:id,name',
                'approvedBy:id,name',
                'creator:id,name',
                'updater:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'number';
    }

    protected function codeColumn(): ?string
    {
        return 'number';
    }

    protected function orderByColumn(): string
    {
        return 'number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->boolean($query, $request, 'is_active', 'is_active');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'number' => $row->number,
            'type' => $row->type,
            'type_label' => KopBatchRecord::TYPES[$row->type] ?? $row->type,
            'effective_date' => $row->effective_date?->format('Y-m-d'),
            'replaces_id' => $row->replaces_id,
            'replaces_number' => $row->replaces?->number,
            'prepared_by_id' => $row->prepared_by_id,
            'prepared_by_name' => $row->preparedBy?->name,
            'prepared_at' => $row->prepared_at?->format('Y-m-d'),
            'reviewed_by_id' => $row->reviewed_by_id,
            'reviewed_by_name' => $row->reviewedBy?->name,
            'reviewed_at' => $row->reviewed_at?->format('Y-m-d'),
            'approved_by_id' => $row->approved_by_id,
            'approved_by_name' => $row->approvedBy?->name,
            'approved_at' => $row->approved_at?->format('Y-m-d'),
            'is_active' => (bool) $row->is_active,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'is_active' => ['column' => 'is_active'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('Filter by exact KOP batch record type.'),
            'is_active' => $schema->boolean()
                ->description('Filter by active flag.'),
        ];
    }
}
