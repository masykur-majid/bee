<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasColor, HasLabel
{
    case MultipleChoice = 'multiple_choice';
    case Essay = 'essay';
    case Audio = 'audio';
    case Speaking = 'speaking';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::MultipleChoice => 'Multiple Choice',
            self::Essay => 'Essay',
            self::Audio => 'Audio Recording',
            self::Speaking => 'Speaking',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::MultipleChoice => 'info',
            self::Essay => 'warning',
            self::Audio => 'success',
            self::Speaking => 'success',
        };
    }
}