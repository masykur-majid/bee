<?php

namespace App\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StudentStatus: string implements HasColor, HasLabel
{
    
     case Active         = 'active';
     case Graduated      = 'graduated';
     case Transferred    = 'transferred';
     case DropOut        = 'dropout';
     case Inactive       = 'inactive';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Active         => 'active',
            self::Graduated      => 'graduated',
            self::Transferred    => 'transferred',
            self::DropOut        => 'dropout',
            self::Inactive       => 'inactive',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Active         => Color::Green,
            self::Graduated      => Color::Blue,
            self::Transferred    => Color::Amber,
            self::DropOut        => Color::Red,
            self::Inactive       => Color::Gray,
        };
    }
}
{
    //
}
