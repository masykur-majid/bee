<?php

namespace App\Filament\Resources\Teaching\Tasks\Schemas;

use App\Models\TaskType;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('task_type_id')
                    ->relationship('task_type', 'name')
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required()
                            ->label('Task Type')
                            ->unique(),
                    ])
                    ->createOptionUsing(function (array $data) {
                        return TaskType::create($data)->id;
                    }),
                TextInput::make('task_name')
                    ->required(),
                Textarea::make('task_objective')
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),

                Section::make('Criteria of Assessment')
                    ->schema([
                        Repeater::make('')
                            ->label('')
                            ->table([
                                TableColumn::make('Criteria'),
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
                                    ->live(),
                                Textarea::make('notes')

                            ])
                            ->deletable(false)
                            ->addable(false)
                            ->reorderable(false)
                    ]),
            ])
            ->columns(1);
    }
}
