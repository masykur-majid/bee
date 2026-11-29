<?php

namespace App\Filament\Resources\Academic\Students;

use App\Filament\Resources\Academic\Students\Pages\CreateStudent;
use App\Filament\Resources\Academic\Students\Pages\EditStudent;
use App\Filament\Resources\Academic\Students\Pages\ListStudents;
use App\Filament\Resources\Academic\Students\Schemas\StudentForm;
use App\Filament\Resources\Academic\Students\Tables\StudentsTable;
use App\Models\Student;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Override;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;


    protected static  string|UnitEnum|null $navigationGroup = 'Master Data';
   

    public static function form(Schema $schema): Schema
    {
        return StudentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentsTable::configure($table);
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
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
