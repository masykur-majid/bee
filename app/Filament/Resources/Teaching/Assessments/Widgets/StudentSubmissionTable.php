<?php

namespace App\Filament\Resources\Teaching\Assessments\Widgets;

use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Student;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class StudentSubmissionTable extends TableWidget
{

    public Assessment $record;
    public Student $student;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Student Answers';
    
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => AssessmentSubmission::query())
            ->columns([

                    TextColumn::make('question.prompt')
                        ->label('Question')
                        ->width('50%')
                        ->wrap()
                        ->lineClamp(2)
                        ->tooltip(fn (AssessmentSubmission $record): string => $record->question?->prompt ?? ''),

                    TextColumn::make('question.type')
                        ->label('Type')

                        ->badge()
                        ->formatStateUsing(fn (string $state): string => ucfirst($state))
                        ->color(fn (string $state): string => $state === 'listening' ? 'info' : 'danger'),

                    TextColumn::make('attempts_used')
                        ->label('Attempt')

                        ->formatStateUsing(fn ($state, AssessmentSubmission $record): string => "{$state} / " . ($record->question?->max_attempts ?? 3)),

                    TextColumn::make('selected_option')
                        ->label('Option')
                     
                        ->color('gray')
                        ->placeholder('-'),

                    // Pemutar audio langsung di dalam sel tabel Filament v5
                    TextColumn::make('recording_path')
                        ->label('Recording')
                      
                        ->html()
                        ->formatStateUsing(function (?string $state, AssessmentSubmission $record): string {
                            if (! $state) {
                                return '<span class="text-xs text-gray-400">-</span>';
                            }

                            return '<audio controls preload="none" style="height: 32px; max-width: 210px;">
                                        <source src="' . e($record->recording_url) . '" type="audio/webm">
                                    </audio>';
                        }),

                    TextInputColumn::make('score')
                        ->label('Nilai')
                        ->width('1%') // Memaksa sel tabel (td) mengecil mengikuti isi
                        ->grow(false)
                        ->extraAttributes([
                            'style' => 'width: 75px !important; min-width: 75px !important; max-width: 75px !important;',
                        ])
                        ->extraInputAttributes([
                            'maxlength' => 3,
                            'inputmode' => 'numeric',
                            'style' => 'width: 75px !important;',
                        ])
                        ->rules(['nullable', 'numeric', 'max:100']),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //
                ]),
            ]);
    }
}
