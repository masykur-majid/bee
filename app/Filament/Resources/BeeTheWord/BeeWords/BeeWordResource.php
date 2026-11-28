<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords;

use App\Filament\Resources\BeeTheWord\BeeWords\Pages\CreateBeeWord;
use App\Filament\Resources\BeeTheWord\BeeWords\Pages\EditBeeWord;
use App\Filament\Resources\BeeTheWord\BeeWords\Pages\ListBeeWords;
use App\Filament\Resources\BeeTheWord\BeeWords\Pages\ViewBeeWord;
use App\Filament\Resources\BeeTheWord\BeeWords\Schemas\BeeWordForm;
use App\Filament\Resources\BeeTheWord\BeeWords\Schemas\BeeWordInfolist;
use App\Filament\Resources\BeeTheWord\BeeWords\Tables\BeeWordsTable;
use App\Models\BeeWord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BeeWordResource extends Resource
{
    protected static ?string $model = BeeWord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    
    protected static string|UnitEnum|null $navigationGroup = 'BEE THE WORD';

    public static function form(Schema $schema): Schema
    {
        return BeeWordForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BeeWordInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BeeWordsTable::configure($table);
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
            'index' => ListBeeWords::route('/'),
            'create' => CreateBeeWord::route('/create'),
            'view' => ViewBeeWord::route('/{record}'),
            'edit' => EditBeeWord::route('/{record}/edit'),
        ];
    }
}
