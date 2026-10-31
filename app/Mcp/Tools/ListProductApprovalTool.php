<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductApproval;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_approvals')]
#[Description('Lists ERP product approvals (read-only). Requires the view product approvals permission. Look up by id, exact approval_no, or q prefix; filter by formula, manufacture, and status.')]
#[IsReadOnly]
class ListProductApprovalTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'product_approvals';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function baseQuery(): Builder
    {
        return ProductApproval::query()
            ->select([
                'id',
                'approval_no',
                'approval_date',
                'formula_id',
                'manufacture_id',
                'application',
                'other_notes',
                'rnd_note',
                'status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'formula:id,formula_no,product_name,status',
                'manufacture:id,company_name',
                'creator:id,name',
                'updater:id,name',
            ])
            ->withCount(['signoffs', 'attachments']);
    }

    protected function nameColumn(): string
    {
        return 'approval_no';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'approval_no';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'manufacture_id', 'manufacture_id');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'approval_no' => $row->approval_no,
            'approval_date' => $row->approval_date?->format('Y-m-d'),
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'formula_product_name' => $row->formula?->product_name,
            'manufacture_id' => $row->manufacture_id,
            'manufacture_name' => $row->manufacture?->company_name,
            'application' => $row->application,
            'other_notes' => $row->other_notes,
            'rnd_note' => $row->rnd_note,
            'status' => $row->status,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'signoffs_count' => (int) ($row->signoffs_count ?? 0),
            'attachments_count' => (int) ($row->attachments_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'manufacture' => ['column' => 'manufacture_id', 'label_table' => 'm_company', 'label_column' => 'company_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'manufacture_id' => $schema->integer()
                ->description('Filter by manufacture company ID (from list_companies).'),
            'status' => $schema->string()
                ->description('Filter by exact approval status.'),
        ];
    }
}
