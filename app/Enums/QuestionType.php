<?php

namespace App\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasColor, HasLabel
{
    case MultipleChoice = 'multiple_choice';
    case Essay = 'essay';
    case Audio = 'audio';
    case ShortAnswer = 'short_answer';
    case Speaking = 'speaking';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::MultipleChoice => 'Multiple Choice',
            self::Essay => 'Essay',
            self::Audio => 'Audio Recording',
            self::ShortAnswer => 'Short Answer',
            self::Speaking => 'Speaking',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::MultipleChoice => Color::Pink,
            self::Essay => Color::Mauve,
            self::ShortAnswer => Color::Purple,
            self::Audio => 'success',
            self::Speaking => 'success',
        };
    }
}