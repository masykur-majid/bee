<?php

namespace App\Filament\Resources\Academic\Semesters;

use App\Filament\Resources\Academic\Semesters\Pages\CreateSemester;
use App\Filament\Resources\Academic\Semesters\Pages\EditSemester;
use App\Filament\Resources\Academic\Semesters\Pages\ListSemesters;
use App\Filament\Resources\Academic\Semesters\Pages\ViewSemester;
use App\Filament\Resources\Academic\Semesters\Schemas\SemesterForm;
use App\Filament\Resources\Academic\Semesters\Schemas\SemesterInfolist;
use App\Filament\Resources\Academic\Semesters\Tables\SemestersTable;
use App\Models\Semester;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SemesterResource extends Resource
{
    protected static ?string $model = Semester::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    public static function form(Schema $schema): Schema
    {
        return SemesterForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SemesterInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SemestersTable::configure($table);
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
            'index' => ListSemesters::route('/'),
            'create' => CreateSemester::route('/create'),
            'view' => ViewSemester::route('/{record}'),
            'edit' => EditSemester::route('/{record}/edit'),
        ];
    }
}
