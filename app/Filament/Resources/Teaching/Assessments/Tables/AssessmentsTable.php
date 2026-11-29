<?php

namespace App\Filament\Resources\Teaching\Assessments\Tables;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class AssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable(),

                TextColumn::make('classGroups.class_name')
                    ->label('Assigned to')
                    ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false)
                    ->badge()
                    ->searchable(),

                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('ends_at')
                    ->label('Selesai')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('duration_minutes')
                    ->label('Durasi')
                    ->suffix(' Menit')
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Activate')
                    ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false),

                TextColumn::make('status')
                    ->badge()
                    ->visible(fn (): bool => Auth::user()?->hasRole(['student']) ?? false)
                    ->state(
                        function($record){
                            $currentStatus = AssessmentCompletion::where('user_id', auth()->id())->value('status');
                            
                            if($currentStatus){
                                return $currentStatus;
                            }

                            if(!$currentStatus && now() >= $record->starts_at){
                                return AssessmentStatus::Assigned;
                            }

                            if(!$currentStatus && now() <= $record->starts_at){
                                return AssessmentStatus::NotStarted;
                            }
                        }  
                    ),
                    
                    
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make()
                    ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false),
                Action::make('take_assessment')
                    ->label('Take the Test')
                    ->icon(Heroicon::PlayCircle)
                    ->color('danger')
                    ->url(fn (Assessment $record): string => AssessmentResource::getUrl('take', ['record' => $record]))
                    ->visible(function (Assessment $record): bool {
                        if (! $record->is_active) {
                            return false;
                        }

                        if($record->starts_at >= now()){
                            return false;
                        }

                        // Sembunyikan jika siswa sudah menyelesaikan assessment ini
                        $alreadyCompleted = AssessmentCompletion::where('assessment_id', $record->id)
                            ->where('user_id', Auth::id())
                            ->where(fn ($q) => $q->where('status', 'completed')->orWhereNotNull('completed_at'))
                            ->exists();

                        return ! $alreadyCompleted;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
