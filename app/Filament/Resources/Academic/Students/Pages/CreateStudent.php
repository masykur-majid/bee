<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected Width|string|null $maxContentWidth = Width::ThreeExtraLarge;

    #[Override]
    protected function getFormActions(): array
    {
        return [];
    }
}
