<?php

namespace App\Filament\Exports;

use App\Models\AssessmentCompletion;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class AssessmentCompletionExporter extends Exporter
{
    protected static ?string $model = AssessmentCompletion::class;

    public static function getColumns(): array
    {
        return [
            // ExportColumn::make('id')
            //     ->label('ID'),
            // ExportColumn::make('assessment.title'),
            ExportColumn::make('user.name')
                ->label('Students Name'),
            // ExportColumn::make('started_at'),
            // ExportColumn::make('completed_at'),
            // ExportColumn::make('status'),
            // ExportColumn::make('tab_switches'),
            // ExportColumn::make('created_at'),
            // ExportColumn::make('updated_at'),
            ExportColumn::make('final_score')
                ->label('Final Score'),
            // ExportColumn::make('section_plays'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your assessment completion export has completed and ' . Str::of('row')->counted($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Str::of('row')->counted($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
