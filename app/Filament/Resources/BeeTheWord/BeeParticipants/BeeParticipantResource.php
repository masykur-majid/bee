<?php

namespace App\Filament\Resources\BeeTheWord\BeeParticipants;

use App\Filament\Resources\BeeTheWord\BeeParticipants\Pages\CreateBeeParticipant;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Pages\EditBeeParticipant;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Pages\ListBeeParticipants;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Pages\ViewBeeParticipant;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Schemas\BeeParticipantForm;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Schemas\BeeParticipantInfolist;
use App\Filament\Resources\BeeTheWord\BeeParticipants\Tables\BeeParticipantsTable;
use App\Models\BeeParticipant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BeeParticipantResource extends Resource
{
    protected static ?string $model = BeeParticipant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'BEE THE WORD';

    public static function form(Schema $schema): Schema
    {
        return BeeParticipantForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BeeParticipantInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BeeParticipantsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBeeParticipants::route('/'),
            'create' => CreateBeeParticipant::route('/create'),
            'view' => ViewBeeParticipant::route('/{record}'),
            'edit' => EditBeeParticipant::route('/{record}/edit'),
        ];
    }
}
