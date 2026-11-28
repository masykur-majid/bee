<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches;

use App\Filament\Resources\BeeTheWord\WordBenches\Pages\CreateWordBench;
use App\Filament\Resources\BeeTheWord\WordBenches\Pages\EditWordBench;
use App\Filament\Resources\BeeTheWord\WordBenches\Pages\ListWordBenches;
use App\Filament\Resources\BeeTheWord\WordBenches\Pages\ViewWordBench;
use App\Filament\Resources\BeeTheWord\WordBenches\Schemas\WordBenchForm;
use App\Filament\Resources\BeeTheWord\WordBenches\Schemas\WordBenchInfolist;
use App\Filament\Resources\BeeTheWord\WordBenches\Tables\WordBenchesTable;
use App\Models\WordBench;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WordBenchResource extends Resource
{
    protected static ?string $model = WordBench::class;
    protected static ?string $navigationLabel = 'WordBench';
    protected static ?string $pluralModelLabel = 'WordBench';
    protected static ?string $modelLabel = 'WordBench Word';
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'BEE THE WORD';

    public static function form(Schema $schema): Schema
    {
        return WordBenchForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return WordBenchInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WordBenchesTable::configure($table);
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
            'index' => ListWordBenches::route('/'),
            'create' => CreateWordBench::route('/create'),
            'view' => ViewWordBench::route('/{record}'),
            'edit' => EditWordBench::route('/{record}/edit'),
        ];
    }
}
