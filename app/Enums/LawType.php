<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** @see https://data.rada.gov.ua/ogd/zak/laws/data/csv/typ.txt */
enum LawType: int implements HasLabel
{
    case ConstitutionOfUkraine = 216;
    case CodeOfUkraine = 21;
    case Code = 124;
    case Law = 1;
    case Resolution = 2;
    case Decree = 3;
    case AdministrativeOrder = 6;
    case DecreeLaw = 8;
    case Order = 9;

    public function getLabel(): string
    {
        return match ($this) {
            self::ConstitutionOfUkraine => 'Конституція України',
            self::CodeOfUkraine => 'Кодекс України',
            self::Code => 'Кодекс',
            self::Law => 'Закон',
            self::Resolution => 'Постанова',
            self::Decree => 'Указ',
            self::AdministrativeOrder => 'Розпорядження',
            self::DecreeLaw => 'Декрет',
            self::Order => 'Наказ',
        };
    }
}
