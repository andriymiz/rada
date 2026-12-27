<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** @see https://data.rada.gov.ua/ogd/zak/laws/data/csv/stan.txt */
enum LawStatus: int implements HasColor, HasLabel
{
    case NotDefined = 0;
    case NoLongerInForce = 1;
    case ComingIntoForce = 2;
    case Suspended = 3;
    case Restored = 4;
    case InForce = 5;
    case NotYetInForce = 6;
    case NotApplicableInUkraine = 7;
    case PartiallyInForce = 8;
    case NoLongerInForceExceptCertainProvisions = 9;

    public function getLabel(): string
    {
        return match ($this) {
            self::NotDefined => 'Не визначено',
            self::NoLongerInForce => 'Втратив чинність',
            self::ComingIntoForce => 'Набирає чинності',
            self::Suspended => 'Дію зупинено',
            self::Restored => 'Дію відновлено',
            self::InForce => 'Чинний',
            self::NotYetInForce => 'Не набрав чинності',
            self::NotApplicableInUkraine => 'Не застосовується на території України',
            self::PartiallyInForce => 'Частково набрав чинності',
            self::NoLongerInForceExceptCertainProvisions => 'Втратив чинність крім окремих положень',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::NotDefined,
            self::NotYetInForce,
            self::NotApplicableInUkraine => 'gray',
            self::NoLongerInForce => 'danger',
            self::ComingIntoForce,
            self::PartiallyInForce => 'info',
            self::Suspended,
            self::NoLongerInForceExceptCertainProvisions => 'warning',
            self::Restored,
            self::InForce => 'success',
        };
    }
}
