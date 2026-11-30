<?php

namespace App\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SchoolSubject
: string implements HasColor, HasLabel
{
    case English = 'english';
    case SoftwareEngineering = 'software_engineering';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::English => 'English',
            self::SoftwareEngineering => 'Software Engineering',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::English => Color::Rose,
            self::SoftwareEngineering => 'info',
        };
    }
}