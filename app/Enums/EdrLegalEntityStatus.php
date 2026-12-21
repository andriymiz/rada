<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum EdrLegalEntityStatus: int implements HasColor, HasLabel
{
    case Undefined = 0;
    case Registered = 1;
    case RegistrationCertificateInvalid = 2;
    case Cancelled = 3;
    case TerminationInProgress = 4;
    case Terminated = 5;
    case BankruptcyProceedings = 6;
    case BankruptcySanation = 7;
    case Archived = 8;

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
            self::Undefined => 'невизначено',
            self::Registered => 'зареєстровано',
            self::RegistrationCertificateInvalid => 'зареєстровано, свідоцтво про державну реєстрацію недійсне',
            self::Cancelled => 'скасовано',
            self::TerminationInProgress => 'в стані припинення',
            self::Terminated => 'припинено',
            self::BankruptcyProceedings => 'порушено справу про банкрутство',
            self::BankruptcySanation => 'порушено справу про банкрутство (санація)',
            self::Archived => 'архівний',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Undefined,
            self::Terminated,
            self::Archived => 'gray',
            self::Registered => 'success',
            self::RegistrationCertificateInvalid,
            self::TerminationInProgress => 'warning',
            self::Cancelled,
            self::BankruptcyProceedings => 'danger',
            self::BankruptcySanation => 'info',
        };
    }
}
