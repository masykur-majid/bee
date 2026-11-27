<?php

namespace App\Filament\Resources\Teaching\AssessmentDetails;

use App\Filament\Resources\Teaching\AssessmentDetails\Pages\CreateAssessmentDetail;
use App\Filament\Resources\Teaching\AssessmentDetails\Pages\EditAssessmentDetail;
use App\Filament\Resources\Teaching\AssessmentDetails\Pages\ListAssessmentDetails;
use App\Filament\Resources\Teaching\AssessmentDetails\Pages\ViewAssessmentDetail;
use App\Filament\Resources\Teaching\AssessmentDetails\Schemas\AssessmentDetailForm;
use App\Filament\Resources\Teaching\AssessmentDetails\Schemas\AssessmentDetailInfolist;
use App\Filament\Resources\Teaching\AssessmentDetails\Tables\AssessmentDetailsTable;
use App\Models\AssessmentDetail;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AssessmentDetailResource extends Resource
{
    protected static ?string $model = AssessmentDetail::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static bool $shouldRegisterNavigation = false;
    
    public static function form(Schema $schema): Schema
    {
        return AssessmentDetailForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AssessmentDetailInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentDetailsTable::configure($table);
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
            'index' => ListAssessmentDetails::route('/'),
            'create' => CreateAssessmentDetail::route('/create'),
            'view' => ViewAssessmentDetail::route('/{record}'),
            'edit' => EditAssessmentDetail::route('/{record}/edit'),
        ];
    }
}
