<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Override;

enum StudentStatus: string implements HasColor, HasLabel, HasIcon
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

    #[Override]
    public function getIcon(): string|BackedEnum|Htmlable|null
    {
       return match($this){
            self::Active         => Heroicon::Check,
            self::Graduated      => Heroicon::AcademicCap,
            self::Transferred    => Heroicon::ArrowLeftStartOnRectangle,
            self::DropOut        => Heroicon::XCircle,
            self::Inactive       => Heroicon::MinusCircle,
       };
    }
}

