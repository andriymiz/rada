<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TypicalDocumentPart: int implements HasLabel
{
    case Management = 1;
    case Research = 2;

    public function getLabel(): string
    {
        return match ($this) {
            self::Management => 'Організація системи управління',
            self::Research => 'Науково-дослідна і дослідно-конструкторська робота',
        };
    }
}
