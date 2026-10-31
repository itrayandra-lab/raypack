<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\HkiClass;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_hki_classes')]
#[Description('Lists ERP HKI classes (read-only). Requires the view hki permission. Look up by id; filter by HKI and class number.')]
#[IsReadOnly]
class ListHkiClassTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'hki';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->hki($user);
    }

    protected function baseQuery(): Builder
    {
        return HkiClass::query()
            ->select([
                'id',
                'hki_id',
                'class_number',
                'created_at',
                'updated_at',
            ])
            ->with(['hki:id,customer_id,brand_id']);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'class_number';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'hki_id', 'hki_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'hki_id' => $row->hki_id,
            'class_number' => $row->class_number,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'hki' => ['column' => 'hki_id', 'label_table' => 't_hki', 'label_column' => 'id'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'hki_id' => $schema->integer()
                ->description('Filter by HKI ID (from list_hkis).'),
        ];
    }
}
