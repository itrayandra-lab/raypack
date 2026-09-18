<?php

namespace App\Enums;

enum ProductionCategory: string
{
    case FinishedGoods = 'finished_goods';
    case Sample = 'sample';

    public function label(): string
    {
        return match ($this) {
            self::FinishedGoods => 'Finished Goods',
            self::Sample => 'Sample',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn($case) => [$case->value => $case->label()])
            ->all();
    }
}