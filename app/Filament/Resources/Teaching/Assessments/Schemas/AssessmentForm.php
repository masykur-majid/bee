<?php

namespace App\Filament\Resources\Teaching\Assessments\Schemas;

use App\Enums\QuestionType;
use App\Enums\SchoolSubject;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AssessmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Assessment Information')
                ->columnSpan(2)
                ->schema([
                    Select::make('school_subject')
                        ->label('Subject')
                        ->options(SchoolSubject::class)
                        ->searchable()
                        ->required(),
                        
                    TextInput::make('title')
                        ->required(),

                    Select::make('class_group_id')
                        ->label('Assigned to')
                        ->relationship('classGroups', 'class_name')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->required(),

                    Textarea::make('description')
                        ->columnSpanFull(),

                    Toggle::make('is_active')
                        ->label('Activate the Assessment')
                        ->required(),
                ]),

                Section::make('Assessment Time')
                ->columnSpan(1)
                ->schema([
                    TextInput::make('duration_minutes')
                        ->label('Duration (in Minute)')
                        ->numeric()
                        ->minValue(1)
                        ->default(60)
                        ->required(),

                    DateTimePicker::make('starts_at')
                        ->label('Start Time')
                        ->seconds(false),

                    DateTimePicker::make('ends_at')
                        ->label('End Time')
                        ->seconds(false)
                        ->after('starts_at'),
                ]),

                Section::make('Questions')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('total_points_indicator')
                        ->label('Total Score Weight')
                        ->columnSpanFull()
                        ->state(function (Get $get): string {
                            $total = collect($get('questions') ?? [])
                                ->sum(fn ($item): float => (float) ($item['max_score'] ?? 0));

                            $remaining = 100 - $total;
                            $status = $total > 100
                                ? 'Exceeds maximum limit of 100 points (over by ' . abs($remaining) . ' points)'
                                : "Remaining quota: {$remaining} points";

                            return "{$total} / 100 Points - {$status}";
                        })
                        ->color(function (Get $get): string {
                            $total = collect($get('questions') ?? [])
                                ->sum(fn ($item): float => (float) ($item['max_score'] ?? 0));

                            if ($total > 100) {
                                return 'danger';
                            }

                            return $total === 100.0 ? 'success' : 'warning';
                        })
                        ->weight('bold'),

                    Repeater::make('questions')
                        ->label('Questions')
                        ->columnSpanFull()
                        ->relationship()
                        ->orderColumn('order_num')
                        ->live()
                        ->rules([
                            fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                $totalScore = collect($value ?? [])
                                    ->sum(fn ($item): float => (float) ($item['max_score'] ?? 0));

                                if ($totalScore > 100) {
                                    $fail("Total score across all questions is {$totalScore} points. The maximum allowed total is 100 points.");
                                }
                            },
                        ])
                        ->schema([
                            Select::make('type')
                                ->label('Question Type')
                                ->options([
                                    QuestionType::MultipleChoice->value => 'Multiple Choice (A/B/C/D)',
                                    QuestionType::Essay->value => 'Essay / Short Answer',
                                    QuestionType::Audio->value => 'Audio Recording (Speaking)',
                                ])
                                ->default(QuestionType::MultipleChoice->value)
                                ->required()
                                ->live(),

                            TextInput::make('max_score')
                                ->label('Max Score (Points)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->step(0.5)
                                ->default(10)
                                ->required()
                                ->live(onBlur: true),
                                
                            FileUpload::make('audio_path')
                                ->label('Question Audio File (Optional - MP3/WAV/OGG)')
                                ->disk('public')
                                ->directory('assessment-audios')
                                ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3'])
                                ->maxSize(10240)
                                ->live()
                                ->columnSpanFull(),

                            RichEditor::make('prompt')
                                ->label('Question / Prompt')
                                ->required()
                                ->columnSpanFull(),

                            KeyValue::make('options')
                                ->label('Multiple Choice Options (Key: A, B, C, D)')
                                ->keyLabel('Option (A/B/C/D)')
                                ->valueLabel('Option Text')
                                ->default([
                                    'A' => '',
                                    'B' => '',
                                    'C' => '',
                                    'D' => '',
                                ])
                                ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                                ->required(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                                ->columnSpanFull(),

                            Textarea::make('correct_answer')
                                ->label(fn (Get $get): string =>
                                    ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value
                                        ? 'Correct Option Key'
                                        : 'Answer Key / Grading Rubric (Optional)'
                                )
                                ->placeholder(fn (Get $get): string =>
                                    ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value
                                        ? 'Example: A'
                                        : 'Enter exact text for short-answer auto-check, or write grading notes for essay...'
                                )
                                ->rows(2)
                                ->visible(fn (Get $get): bool =>
                                    in_array($get('type')?->value ?? $get('type'), [
                                        QuestionType::MultipleChoice->value,
                                        QuestionType::Essay->value,
                                    ], true)
                                )
                                ->required(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                                ->columnSpanFull(),

                            TextInput::make('max_attempts')
                                ->label(fn (Get $get): string =>
                                    ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                                        ? 'Max Recording Attempts'
                                        : 'Max Audio Plays'
                                )
                                ->numeric()
                                ->default(3)
                                ->minValue(1)
                                ->maxValue(10)
                                ->required()
                                ->visible(fn (Get $get): bool =>
                                    filled($get('audio_path')) ||
                                    ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                                ),

                            TextInput::make('max_duration_seconds')
                                ->label('Max Recording Duration (Seconds)')
                                ->numeric()
                                ->default(30)
                                ->minValue(5)
                                ->maxValue(300)
                                ->required()
                                ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value),
                        ])
                        ->columns(2)
                        ->itemLabel(fn (array $state): string =>
                            'Question (' . ($state['max_score'] ?? 0) . ' pts)'
                        ),
                ]),
                                
            ]);
    }
}
