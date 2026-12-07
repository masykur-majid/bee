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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

class AssessmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Assessment Information')
                    ->columns(5)
                    ->schema([
                        

                        TextInput::make('title')
                            ->required()
                            ->columnSpanfull(),

                        

                        Select::make('school_subject')
                            ->label('Subject')
                            ->options(SchoolSubject::class)
                            ->searchable()
                            ->required()
                            ->columnSpan(2),
                        
                        TextInput::make('duration_minutes')
                            ->label('Duration (in Minute)')
                            ->numeric()
                            ->minValue(1)
                            ->default(60)
                            ->required()
                            ->columnSpan(1),

                        DateTimePicker::make('starts_at')
                            ->label('Start Time')
                            ->seconds(false)
                            ->columnSpan(1),

                        DateTimePicker::make('ends_at')
                            ->label('End Time')
                            ->seconds(false)
                            ->after('starts_at')
                            ->columnSpan(1),
                        

                        Select::make('class_group_id')
                            ->label('Assigned to')
                            ->relationship('classGroups', 'class_name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpan(3),

                        ToggleButtons::make('is_active')
                            ->label('Assessment Status')
                            ->boolean(
                                trueLabel: 'Open ',
                                falseLabel: 'Close',
                            )
                            ->icons([
                                true => 'heroicon-o-check-circle',
                                false => 'heroicon-o-x-circle',
                            ])
                            ->colors([
                                true => 'success',
                                false => 'danger',
                            ])
                            ->inline()
                            ->default(false)
                            ->grouped()

                        
                    ]),         
            ]);
    }

     protected static function calculateTotalPoints(?array $sections, ?array $standaloneQuestions): float
    {
        $sectionPoints = collect($sections ?? [])
            ->flatMap(fn ($section) => $section['questions'] ?? [])
            ->sum(fn ($q): float => (float) ($q['max_score'] ?? 0));

        $standalonePoints = collect($standaloneQuestions ?? [])
            ->sum(fn ($q): float => (float) ($q['max_score'] ?? 0));

        return $sectionPoints + $standalonePoints;
    }
}