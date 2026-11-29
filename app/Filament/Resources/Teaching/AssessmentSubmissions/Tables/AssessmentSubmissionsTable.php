<?php

namespace App\Filament\Resources\Teaching\AssessmentSubmissions\Tables;

use App\Models\AssessmentSubmission;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AssessmentSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
                ->defaultSort('submitted_at', 'desc')
                ->columns([
                    TextColumn::make('user.name')
                        ->label('Nama Siswa')
                        ->searchable()
                        ->sortable(),

                    TextColumn::make('question.assessment.title')
                        ->label('Paket Ujian')
                        ->sortable()
                        ->wrap(),

                    TextColumn::make('question.prompt')
                        ->label('Soal')
                        ->limit(35)
                        ->tooltip(fn (AssessmentSubmission $record): string => $record->question?->prompt ?? ''),

                    TextColumn::make('question.type')
                        ->label('Jenis')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => ucfirst($state))
                        ->color(fn (string $state): string => $state === 'listening' ? 'info' : 'danger'),

                    TextColumn::make('attempts_used')
                        ->label('Percobaan')
                        ->formatStateUsing(fn ($state, AssessmentSubmission $record): string => "{$state} / " . ($record->question?->max_attempts ?? 3)),

                    TextColumn::make('selected_option')
                        ->label('Opsi')
                        ->badge()
                        ->color('gray')
                        ->placeholder('-'),

                    // Pemutar audio langsung di dalam sel tabel Filament v5
                    TextColumn::make('recording_path')
                        ->label('Rekaman Speaking')
                        ->html()
                        ->formatStateUsing(function (?string $state, AssessmentSubmission $record): string {
                            if (! $state) {
                                return '<span class="text-xs text-gray-400">-</span>';
                            }

                            return '<audio controls preload="none" style="height: 32px; max-width: 210px;">
                                        <source src="' . e($record->recording_url) . '" type="audio/webm">
                                    </audio>';
                        }),

                    TextColumn::make('score')
                        ->label('Nilai')
                        ->badge()
                        ->sortable()
                        ->color(fn (?int $state): string => match (true) {
                            $state === null => 'warning',
                            $state >= 75 => 'success',
                            default => 'danger',
                        })
                        ->placeholder('Belum Dinilai'),
                ])
                ->filters([
                    SelectFilter::make('type')
                        ->label('Jenis Soal')
                        ->options([
                            'listening' => 'Listening',
                            'speaking' => 'Speaking',
                        ])
                        ->query(fn ($query, array $data) => filled($data['value'])
                            ? $query->whereHas('question', fn ($q) => $q->where('type', $data['value']))
                            : $query),

                    TernaryFilter::make('score')
                        ->label('Status Penilaian')
                        ->placeholder('Semua Jawaban')
                        ->trueLabel('Sudah Dinilai')
                        ->falseLabel('Belum Dinilai')
                        ->nullable(),
                ])
                ->recordActions([
                    EditAction::make()
                        ->label('Beri Nilai')
                        ->modalHeading('Penilaian Jawaban Siswa'),
                ]);
    }
}
