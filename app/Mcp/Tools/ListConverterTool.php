<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Converter;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_converters')]
#[Description('Lists ERP currency converters (read-only). Requires the view converters permission. Look up by id; filter by from/to currency and type.')]
#[IsReadOnly]
class ListConverterTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'converters';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->converters($user);
    }

    protected function baseQuery(): Builder
    {
        return Converter::query()
            ->select([
                'id',
                'start_date',
                'end_date',
                'from_currency_id',
                'to_currency_id',
                'rate_buy',
                'rate_sell',
                'type_id',
                'created_at',
                'updated_at',
            ])
            ->with(['fromCurrency:id,code,name', 'toCurrency:id,code,name', 'type:id,code,name']);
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
        return 'start_date';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'from_currency_id', 'from_currency_id');
        $this->lookup->equal($query, $request, 'to_currency_id', 'to_currency_id');
        $this->lookup->equal($query, $request, 'type_id', 'type_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'start_date' => $row->start_date?->format('Y-m-d'),
            'end_date' => $row->end_date?->format('Y-m-d'),
            'from_currency_id' => $row->from_currency_id,
            'from_currency_code' => $row->fromCurrency?->code,
            'from_currency_name' => $row->fromCurrency?->name,
            'to_currency_id' => $row->to_currency_id,
            'to_currency_code' => $row->toCurrency?->code,
            'to_currency_name' => $row->toCurrency?->name,
            'rate_buy' => $row->rate_buy,
            'rate_sell' => $row->rate_sell,
            'type_id' => $row->type_id,
            'type_code' => $row->type?->code,
            'type_name' => $row->type?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'from_currency' => ['column' => 'from_currency_id', 'label_table' => 'm_attribute', 'label_column' => 'name'],
            'to_currency' => ['column' => 'to_currency_id', 'label_table' => 'm_attribute', 'label_column' => 'name'],
            'type' => ['column' => 'type_id', 'label_table' => 'm_attribute', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'from_currency_id' => $schema->integer()
                ->description('Filter by from currency attribute ID.'),
            'to_currency_id' => $schema->integer()
                ->description('Filter by to currency attribute ID.'),
            'type_id' => $schema->integer()
                ->description('Filter by converter type attribute ID.'),
        ];
    }
}
