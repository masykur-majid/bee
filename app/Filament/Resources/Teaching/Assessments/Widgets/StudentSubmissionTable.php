<?php

namespace App\Filament\Resources\Teaching\Assessments\Widgets;

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Student;
use BackedEnum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class StudentSubmissionTable extends BaseWidget
{
    public ?Assessment $assessment = null;

    public ?Student $student = null;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Student Answers')
            ->query(
                AssessmentSubmission::query()
                    ->with('question')
                    ->when(
                        $this->assessment,
                        fn (Builder $query, Assessment $assessment) => $query->whereHas(
                            'question',
                            fn (Builder $q) => $q->where('assessment_id', $assessment->id)
                        )
                    )
                    ->when(
                        $this->student,
                        fn (Builder $query, Student $student) => $query->where('user_id', $student->user_id ?? $student->id)
                    )
                    ->orderBy('assessment_question_id')
            )
            ->columns([
                TextColumn::make('question.prompt')
                    ->label('Question')
                    ->formatStateUsing(function (?string $state): string {
                        $spaced = str_replace(
                            ['</p>', '</blockquote>', '<br>', '<br/>', '<br />', '</li>'],
                            ' ',
                            (string) $state
                        );

                        return trim(preg_replace('/\s+/', ' ', strip_tags($spaced)));
                    })
                    ->wrap()
                    ->limit(120)
                    ->tooltip(function (?string $state): string {
                        $spaced = str_replace(
                            ['</p>', '</blockquote>', '<br>', '<br/>', '<br />', '</li>'],
                            ' ',
                            (string) $state
                        );

                        return trim(preg_replace('/\s+/', ' ', strip_tags($spaced)));
                    }),

                TextColumn::make('question.type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(function (QuestionType | string | null $state): string {
                        $value = $state instanceof BackedEnum ? $state->value : (string) $state;

                        return match ($value) {
                            QuestionType::MultipleChoice->value => 'Multiple Choice',
                            QuestionType::Audio->value, 'speaking' => 'Audio / Speaking',
                            'essay' => 'Essay',
                            default => ucwords(str_replace('_', ' ', $value)),
                        };
                    })
                    ->color(function (QuestionType | string | null $state): string {
                        $value = $state instanceof BackedEnum ? $state->value : (string) $state;

                        return match ($value) {
                            QuestionType::MultipleChoice->value => 'info',
                            QuestionType::Audio->value, 'speaking' => 'warning',
                            'essay' => 'success',
                            default => 'gray',
                        };
                    }),

                TextColumn::make('attempts_used')
                    ->label('Attempt')
                    ->formatStateUsing(function ($state, AssessmentSubmission $record): string {
                        $max = (int) ($record->question?->max_attempts ?? 3);

                        return ((int) $state) . ' / ' . $max;
                    })
                    ->alignCenter(),

                TextColumn::make('answer')
                    ->label('Student Response')
                    ->getStateUsing(function (AssessmentSubmission $record): HtmlString {
                        $parts = [];

                        if (filled($record->answer)) {
                            $cleanAnswer = nl2br(e(trim(strip_tags($record->answer))));
                            $parts[] = "<div class=\"text-sm text-gray-900 dark:text-gray-100\">{$cleanAnswer}</div>";
                        }

                        if (filled($record->recording_path)) {
                            $cleanPath = ltrim(preg_replace('#^public/#', '', $record->recording_path), '/');
                            $url = e('/storage/' . $cleanPath);
                            $parts[] = "<audio controls preload=\"metadata\" class=\"mt-1 h-9 w-56\" src=\"{$url}\"></audio>";
                        }

                        if (empty($parts)) {
                            return new HtmlString('<span class="text-gray-400">-</span>');
                        }

                        return new HtmlString('<div class="space-y-2">' . implode('', $parts) . '</div>');
                    })
                    ->wrap(),

                TextInputColumn::make('score')
                    ->label('Score')
                    ->type('number')
                    ->step('0.5')
                    ->rules(fn (AssessmentSubmission $record): array => [
                        'nullable',
                        'numeric',
                        'min:0',
                        'max:' . (float) ($record->question?->max_score ?? 100),
                    ])
                    ->placeholder(fn (AssessmentSubmission $record): string => 'Max ' . ($record->question?->max_score ?? 0)),
            ])
            ->paginated([10, 25, 50]);
    }
}