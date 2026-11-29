<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches;

use App\Filament\Resources\BeeTheWord\WordBenches\Pages\CreateWordBench;
use App\Filament\Resources\BeeTheWord\WordBenches\Pages\EditWordBench;
use App\Filament\Resources\BeeTheWord\WordBenches\Pages\ListWordBenches;
use App\Filament\Resources\BeeTheWord\WordBenches\Schemas\WordBenchForm;
use App\Filament\Resources\BeeTheWord\WordBenches\Tables\WordBenchesTable;
use App\Models\WordBench;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Override;

class WordBenchResource extends Resource
{
    protected static ?string $model = WordBench::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'BEE THE WORD';

    public static function form(Schema $schema): Schema
    {
        return WordBenchForm::configure($schema);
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
            'edit' => EditWordBench::route('/{record}/edit'),
        ];
    }
}
