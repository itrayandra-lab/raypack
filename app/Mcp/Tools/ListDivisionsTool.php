<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Division;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_divisions')]
#[Description('Lists ERP divisions (master data, read-only). Requires the view divisions permission. Look up by id, exact name, exact code, or q prefix.')]
#[IsReadOnly]
class ListDivisionsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'divisions';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->divisions($user);
    }

    protected function baseQuery(): Builder
    {
        return Division::query()
            ->select(['id', 'division_name', 'code_div'])
            ->withCount('employees');
    }

    protected function nameColumn(): string
    {
        return 'division_name';
    }

    protected function codeColumn(): ?string
    {
        return 'code_div';
    }

    protected function orderByColumn(): string
    {
        return 'division_name';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->division_name,
            'code' => $row->code_div,
            'employees_count' => (int) ($row->employees_count ?? 0),
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }
}
