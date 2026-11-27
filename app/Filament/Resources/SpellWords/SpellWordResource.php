<?php

namespace App\Filament\Resources\SpellWords;

use App\Filament\Resources\SpellWords\Pages\CreateSpellWord;
use App\Filament\Resources\SpellWords\Pages\EditSpellWord;
use App\Filament\Resources\SpellWords\Pages\ListSpellWords;
use App\Filament\Resources\SpellWords\Pages\ViewSpellWord;
use App\Filament\Resources\SpellWords\Schemas\SpellWordForm;
use App\Filament\Resources\SpellWords\Schemas\SpellWordInfolist;
use App\Filament\Resources\SpellWords\Tables\SpellWordsTable;
use App\Models\SpellWord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SpellWordResource extends Resource
{
    protected static ?string $model = SpellWord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SpellWordForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SpellWordInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpellWordsTable::configure($table);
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
            'index' => ListSpellWords::route('/'),
            'create' => CreateSpellWord::route('/create'),
            'view' => ViewSpellWord::route('/{record}'),
            'edit' => EditSpellWord::route('/{record}/edit'),
        ];
    }
}
