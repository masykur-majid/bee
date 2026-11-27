<?php

namespace App\Filament\Resources\Teaching\TeachingLogs\Schemas;

use App\Models\Student;
use App\Models\TeachingLog;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TeachingLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->default(now())
                    ->required(),

                Select::make('class_group_id')
                    ->relationship('classgroup', 'class_name')
                    ->required()
                    ->live()
                    ->disabledOn('edit')
                    ->afterStateUpdated(function (Set $set, $state) {
                        // Class picked: load the whole roster, everyone Present
                        $set('attendances', (new TeachingLog(['class_group_id' => $state]))->attendanceRows());
                    }),

                Select::make('subject_id')
                    ->relationship('subject', 'name')
                    ->required(),

                // The roster table, shown before the lesson text
                
                ViewField::make('attendances')
                    ->label('Attendance')
                    ->view('filament.forms.attendance-table')
                    ->dehydrated(false)
                    ->afterStateHydrated(function (ViewField $component, ?TeachingLog $record) {
                        if ($record) {
                            $component->state($record->attendanceRows());
                        }
                    })
                    ->columnSpanFull(),

                Textarea::make('objective')->required()->columnSpanFull(),
                Textarea::make('activity')->required()->columnSpanFull(),
                Textarea::make('reflection')->label('Reflection / Evaluation')->columnSpanFull(),
                Textarea::make('homework')->columnSpanFull(),
            ])->columns(3);
    }
}
