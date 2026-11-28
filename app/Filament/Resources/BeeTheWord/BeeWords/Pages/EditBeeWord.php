<?php

namespace App\Filament\Resources\BeeTheWord\BeeWords\Pages;

use App\Filament\Resources\BeeTheWord\BeeWords\BeeWordResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBeeWord extends EditRecord
{
    protected static string $resource = BeeWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
