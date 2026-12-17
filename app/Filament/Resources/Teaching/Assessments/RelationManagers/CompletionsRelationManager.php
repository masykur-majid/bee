<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Filament\Exports\AssessmentCompletionExporter;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Models\AssessmentCompletion;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;

class CompletionsRelationManager extends RelationManager
{
    protected static string $relationship = 'completions';

    protected static ?string $title = 'Students Progress';

    #[Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewAssessment::class;
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
               ExportAction::make()
                ->exporter(AssessmentCompletionExporter::class)
                ->columnMapping(false)
                ->formats([
                    ExportFormat::Xlsx,
                    ExportFormat::Csv,
                ])
                ->fileName(fn (): string => Str::slug($this->getOwnerRecord()->title))
                ->modalHeading(fn (): string => 'Export Hasil: ' . $this->getOwnerRecord()->title)
                ->modalDescription('Sistem akan menyiapkan file rekap nilai siswa dalam format Excel (.xlsx) dan CSV. File siap diunduh melalui ikon notifikasi di pojok kanan atas.')
                ->modalSubmitActionLabel('Mulai Export')
                ->modalCancelActionLabel('Batal')
                ->modalIcon('heroicon-o-document-arrow-down')
                ->modalIconColor('success')
            ])
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in_progress' => 'warning',
                        'completed'   => 'success',
                        'abandoned'   => 'danger',
                        default       => 'gray',
                    }),

                TextColumn::make('tab_switches')
                    ->label('Tab Switch')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('final_score')
                    ->label('Skor Akhir')
                    ->numeric(2)
                    ->placeholder('-'),

                TextColumn::make('started_at')
                    ->label('Dimulai Pada')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum selesai'),

                TextColumn::make('completed_at')
                    ->label('Selesai Pada')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum selesai'),
                
                TextColumn::make('remaining_seconds')
                    ->label('Sisa Waktu')
                    ->badge()
                    ->formatStateUsing(function (?int $state): string {
                        if ($state === null) {
                            return '-';
                        }

                        if ($state <= 0) {
                            return '00:00';
                        }

                        $minutes = intdiv($state, 60);
                        $seconds = $state % 60;

                        return sprintf('%02d:%02d', $minutes, $seconds);
                    })
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state <= 0 => 'danger',
                        $state <= 300 => 'warning', // Sisa <= 5 menit
                        default => 'success',
                    }),
            ])
            ->recordActions([
                Action::make('view_submissions')
                    ->label('Lihat Jawaban')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->url(fn (AssessmentCompletion $record): string => AssessmentResource::getUrl('student-submissions', [
                        'record' => $this->getOwnerRecord()->id,
                        'user'   => $record->user_id,
                    ])),
                // Action::make('reopen_access')
                //     ->label('Re-open Access')
                //     ->icon('heroicon-o-play')
                //     ->color('success')
                //     ->requiresConfirmation()
                //     ->modalHeading('Re-open Access (Lanjutkan Sisa Waktu)')
                //     ->modalDescription(fn (AssessmentCompletion $record): string => "Akses ujian untuk {$record->user->name} akan dibuka kembali dengan sisa waktu sebelumnya. Jawaban dan nilai lama tetap tersimpan.")
                //     ->action(function (AssessmentCompletion $record): void {
                //         $record->reopenAccess();

                //         Notification::make()
                //             ->title('Akses Ujian Dibuka Kembali')
                //             ->body("Sesi milik {$record->user->name} dilanjutkan sesuai sisa waktu.")
                //             ->success()
                //             ->send();
                //     }),

                // Action::make('reset_and_open')
                //     ->label('Reset & Open')
                //     ->icon('heroicon-o-arrow-path')
                //     ->color('warning')
                //     ->requiresConfirmation()
                //     ->modalHeading('Reset & Open (Timer Penuh dari 0)')
                //     ->modalDescription(fn (AssessmentCompletion $record): string => "Timer ujian untuk {$record->user->name} akan di-reset penuh dari awal tanpa menghapus jawaban dan nilai sesi sebelumnya.")
                //     ->action(function (AssessmentCompletion $record): void {
                //         $record->resetAndOpen();

                //         Notification::make()
                //             ->title('Timer Di-reset & Akses Dibuka')
                //             ->body("Sesi milik {$record->user->name} dimulai ulang dengan waktu penuh.")
                //             ->success()
                //             ->send();
                //     }),
            ])
            ->toolbarActions([
                BulkAction::make('bulk_reopen_access')
                    ->label('Re-open Access')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->tooltip('Buka kembali akses siswa ke ujian dengan sisa waktu yang masih dimiliki siswa')
                    ->requiresConfirmation()
                    ->modalDescription('Aksi ini akan memngizinkan siswa untuk mengakses ujian yang sudah disubmit, dengan sisa waktu yang masih dimiliki siswa. Lanjutkan?')
                    ->action(function ($records): void {
                        $records->each(fn (AssessmentCompletion $record) => $record->reopenAccess());

                        Notification::make()
                            ->title('Akses Ujian Dibuka Kembali untuk Siswa Terpilih')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('bulk_reset_and_open')
                    ->label('Reset & Open')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->tooltip('Buka kembali akses siswa ke ujian dan mulai ulang waktu ujian.')
                    ->requiresConfirmation()
                    ->modalDescription('Aksi ini akan memngizinkan siswa untuk mengakses ujian yang sudah disubmit, dengan waktu pengerjaan dimulai dari awal. Lanjutkan?')
                    ->action(function ($records): void {
                        $records->each(fn (AssessmentCompletion $record) => $record->resetAndOpen());

                        Notification::make()
                            ->title('Timer Di-reset & Akses Dibuka untuk Siswa Terpilih')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('resetBulkQuestionAttempts')
                    ->label('Reset Attempt')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Reset Attempt Semua Soal untuk Siswa Terpilih?')
                    ->modalDescription('Jatah percobaan (max_attempts) pada seluruh soal di paket kuis ini akan dikembalikan ke 0 untuk semua siswa yang dicentang.')
                    ->schema([
                        Radio::make('reset_options')
                            ->label('Opsi Penghapusan Data')
                            ->options([
                                'attempts_only'    => 'Reset attempt saja (pertahankan jawaban & rekaman audio)',
                                'delete_recording' => 'Reset attempt & hapus recording audio saja (jawaban teks tetap ada)',
                                'delete_answers'   => 'Reset attempt & hapus semua jawaban (beserta rekaman audio)',
                            ])
                            ->default('attempts_only')
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $count = AssessmentCompletion::resetQuestionAttemptsBulk(
                            records: $records,
                            resetMode: $data['reset_options']
                        );

                        Notification::make()
                            ->title("Berhasil me-reset attempt semua soal untuk {$count} siswa.")
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),                
            ]);
    }
}
