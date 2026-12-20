<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum LegalBaseActType: int implements HasLabel
{
    case Constitution = 216;
    case Code = 21;
    case Law = 1;

    public static function tryFromLabel(string $label): ?self
    {
        $normalizedLabel = Str::of($label)->trim()->lower()->toString();

        foreach (self::cases() as $type) {
            if (Str::of($type->getLabel())->lower()->exactly($normalizedLabel)) {
                return $type;
            }
        }

        return null;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Constitution => 'Конституція України',
            self::Code => 'Кодекс України',
            self::Law => 'Закон України',
        };
    }
}
