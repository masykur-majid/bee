<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;
}
