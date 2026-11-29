<?php

namespace App\Filament\Resources\Academic\Students\Schemas;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make("")
                    ->schema([
                        TextInput::make('nisn')
                            ->columnSpan(2),
                        TextInput::make('nis')
                            ->columnSpan(2),
                        TextInput::make('name')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('class_group_id')
                            ->relationship('classGroup', 'class_name')
                            ->columnSpan(1),
                        ToggleButtons::make('status')
                            ->columnSpan(3)
                            ->grouped()
                            ->options([
                                'active' => 'Active',
                                'graduated' => 'Graduated',
                                'transferred' => 'Transferred',
                                'dropout' => 'Drop Out',
                                'inactive' => 'Inactive'
                            ])
                            ->colors([
                                'active' => Color::Green,
                                'graduated' => Color::Blue,
                                'transferred' => Color::Amber,
                                'dropout' => Color::Red,
                                'inactive' => Color::Zinc
                            ])
                            ->default('active'),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->columnSpanFull(),

                        Actions::make([
                            Action::make('submit')
                                ->label('Simpan')
                                ->color('primary')
                                ->icon(Heroicon::PencilSquare)
                                ->submit('save'), 
                            Action::make('delete')
                                ->label('Delete')
                                ->icon(Heroicon::Trash)
                                ->color('danger')
                                ->requiresConfirmation()
                                ->action(fn ($livewire) => $livewire->delete())
                                ->visible(fn ($livewire) => $livewire instanceof EditRecord),
                            Action::make('cancel')
                                ->label('Batalkan')
                                ->color('gray')
                                ->url(UserResource::getUrl('index')), // Navigates back to resource list
                        ])
                        ->columnSpanFull()
                        ->alignment('right'),
                    ])
                    ->columns(4)
            ])
            ->columns(1);
    }
}
