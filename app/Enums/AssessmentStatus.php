<?php

namespace App\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AssessmentStatus: string implements HasColor, HasLabel
{
    
    case NotStarted = 'not_started';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case AutoSubmitted = 'auto_submitted';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::NotStarted => 'Not Started',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::AutoSubmitted => 'Auto Submit',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::NotStarted => Color::Gray,
            self::Assigned => Color::Purple,
            self::InProgress => Color::Cyan,
            self::Completed => Color::Green,
            self::AutoSubmitted => Color::Amber,
        };
    }
}
