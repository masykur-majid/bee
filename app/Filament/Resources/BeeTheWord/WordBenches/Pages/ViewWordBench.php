<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Pages;

use App\Filament\Resources\BeeTheWord\WordBenches\WordBenchResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewWordBench extends ViewRecord
{
    protected static string $resource = WordBenchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
