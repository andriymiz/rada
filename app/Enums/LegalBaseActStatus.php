<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum LegalBaseActStatus: int implements HasColor, HasLabel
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

    public static function tryFromLabel(string $label): ?self
    {
        $normalizedLabel = Str::of($label)->trim()->lower()->toString();

        foreach (self::cases() as $status) {
            if (Str::of($status->getLabel())->lower()->exactly($normalizedLabel)) {
                return $status;
            }
        }

        return null;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::ComingIntoForce => 'Набирає чинності',
            self::InForce => 'Чинний',
            self::NotApplicableInUkraine => 'Не застосовується на території України',
            self::NoLongerInForce => 'Втратив чинність',
            self::Suspended => 'Дію зупинено',
            self::Restored => 'Дію відновлено',
            self::NotYetInForce => 'Не набрав чинності',
            self::NotDefined => 'Не визначено',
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
