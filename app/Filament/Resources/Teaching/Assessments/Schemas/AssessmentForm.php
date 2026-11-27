<?php

namespace App\Filament\Resources\Teaching\Assessments\Schemas;

use App\Models\Criteria;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TextInput\Actions\HidePasswordAction;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;

class AssessmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assessment_Info')
                    ->schema([
                        TextInput::make('student_id')
                            ->required()
                            ->numeric(),
                        Select::make('task_id')
                            ->relationship('task', 'task_name')
                            ->required()
                            ->live()  // ← this is the key
                            ->afterStateUpdated(function (Set $set, $state) {
                                if (!$state) {
                                    $set('checklist', []);
                                    return;
                                }

                                $criteria = Criteria::query()
                                    ->where(function ($q) use ($state) {
                                        $q->whereNull('task_id')
                                        ->orWhere('task_id', $state);
                                    })
                                    ->orderByRaw('task_id IS NULL DESC') // universal first
                                    ->get()
                                    ->map(fn ($c) => [
                                        'criteria_id'   => $c->id,
                                        'criterion'     => $c->criterion,
                                        'is_universal'  => is_null($c->task_id),
                                        'is_checked'    => false,
                                    ])
                                    ->toArray();
                                $set('checklist', $criteria);
                                $totalCriteria = Criteria::query()
                                                    ->where(function ($q) use ($state) {
                                                        $q
                                                            ->whereNull('task_id') 
                                                            ->orWhere('task_id', $state);
                                                        })->count();
                                $set('total_criteria', $totalCriteria);
                        }),
                        
                        TextInput::make('semester_id')
                            ->required()
                            ->numeric(),
                        DatePicker::make('assessed_date')
                            ->required(),
                ])
                ->columns(2),
        
                Section::make('Criteria checklist')
                    ->schema([
                        Repeater::make('checklist')
                            ->label('')
                            ->table([
                                TableColumn::make('Criteria'),
                                TableColumn::make('is met?'),
                                TableColumn::make('notes'),
                            ])
                            ->schema([
                                Hidden::make('criteria_id'),
                                Hidden::make('is_universal'),

                                TextInput::make('criterion')
                                    ->label(fn (Get $get): string =>
                                        $get('is_universal') ? 'General' : 'Task-specific'
                                    )
                                    ->readOnly()
                                    ->dehydrated(false), // don't include in saved data

                                Toggle::make('is_checked')
                                    ->label('Met')
                                    ->inline(false)
                                    ->live()
                                    ->AfterStateUpdated(function (Get $get, Set $set, $state){
                                        self::recalculateScore($get, $set);
                                    }),
                                Textarea::make('notes')

                            ])
                            ->deletable(false)
                            ->addable(false)
                            ->reorderable(false)
                    ]),

                    Section::make('Score')
                    ->schema([    
                        TextInput::make('total_checked')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('total_criteria')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('score')
                            ->required()
                            ->numeric()
                            ->default(0),
                ])
                ->columns(3),
            
            ])
        ->columns(1);
    }

    private static function recalculateScore(Get $get, Set $set): void
{
    $checklist = $get('../../checklist') ?? [];   // ← ../../ here

    $total   = count($checklist);
    $checked = collect($checklist)
        ->filter(fn ($item) => (bool) ($item['is_checked'] ?? false))
        ->count();

    $score = $total > 0 ? round(($checked / $total) * 100, 2) : 0;

    $set('../../total_criteria', $total);    // ← ../../ here
    $set('../../total_checked', $checked);   // ← ../../ here
    $set('../../score', $score);             // ← ../../ here
}
}
