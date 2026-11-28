<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Pages;

use App\Filament\Resources\BeeTheWord\WordBenches\WordBenchResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditWordBench extends EditRecord
{
    protected static string $resource = WordBenchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
