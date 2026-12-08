<?php

namespace App\Filament\Resources\Teaching\Assessments\Tables;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Pages\GradeByStudent;
use App\Models\Assessment;
use App\Models\AssessmentCompletion;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Colors\Color;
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
                ToggleColumn::make('is_active')
                    ->label('Open')
                    ->onColor('success')
                    ->onIcon(Heroicon::Check)
                    ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false),

                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->badge()
                    ->searchable(),

                TextColumn::make('title')
                    ->searchable(),

                TextColumn::make('classGroups.class_name')
                    ->label('Assigned to')
                    ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false)
                    ->badge()
                    ->width('2rem')
                    ->wrap()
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
                ActionGroup::make([
                    ViewAction::make()
                        ->label('View Student Progress')
                        ->color(Color::Blue)
                        ->icon(Heroicon::PresentationChartLine)
                        ->hiddenLabel()
                        ->visible(fn (): bool => Auth::user()?->hasRole(['admin', 'super_admin']) ?? false),
                    
                    EditAction::make()
                        ->label('Edit Assessment'),
                ])
                
               
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
