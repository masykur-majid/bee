<?php

namespace App\Filament\Resources\Academic\ClassGroups;

use App\Filament\Resources\Academic\ClassGroups\Pages\CreateClassGroup;
use App\Filament\Resources\Academic\ClassGroups\Pages\EditClassGroup;
use App\Filament\Resources\Academic\ClassGroups\Pages\ListClassGroups;
use App\Filament\Resources\Academic\ClassGroups\Pages\ViewClassGroup;
use App\Filament\Resources\Academic\ClassGroups\Schemas\ClassGroupForm;
use App\Filament\Resources\Academic\ClassGroups\Schemas\ClassGroupInfolist;
use App\Filament\Resources\Academic\ClassGroups\Tables\ClassGroupsTable;
use App\Models\ClassGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;



class ClassGroupResource extends Resource
{
    protected static ?string $model = ClassGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    public static function form(Schema $schema): Schema
    {
        return ClassGroupForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ClassGroupInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassGroupsTable::configure($table);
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
            'index' => ListClassGroups::route('/'),
            'create' => CreateClassGroup::route('/create'),
            // 'view' => ViewClassGroup::route('/{record}'),
            'edit' => EditClassGroup::route('/{record}/edit'),
        ];
    }
}
