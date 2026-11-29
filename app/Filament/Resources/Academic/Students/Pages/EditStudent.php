<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected Width|string|null $maxContentWidth = Width::ThreeExtraLarge;

    #[Override]
    protected function getFormActions(): array
    {
        return [];
    }
}
