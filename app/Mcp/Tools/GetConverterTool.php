<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Converter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_converter')]
#[Description('Returns one ERP currency converter by ID (read-only). Requires the view converters permission. Includes from/to currency and type info.')]
#[IsReadOnly]
class GetConverterTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'converter';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->converters($user);
    }

    protected function idParameter(): string
    {
        return 'converter_id';
    }

    protected function requestQuery(): Builder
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
}
