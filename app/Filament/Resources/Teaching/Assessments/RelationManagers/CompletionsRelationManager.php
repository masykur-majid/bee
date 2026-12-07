<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Enums\AssessmentStatus;
use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Pages\ViewAssessment;
use App\Models\AssessmentCompletion;
use App\Models\AssessmentSubmission;
use App\Models\ClassGroup;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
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

                TextColumn::make('completed_at')
                    ->label('Selesai Pada')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum selesai'),
            ])
            ->recordActions([
                Action::make('reset_exam')
                    ->label('Reset Ujian')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reset Ujian Siswa')
                    ->modalDescription('Seluruh jawaban, rekaman suara, tab switch, jatah putar audio, dan skor siswa pada paket ujian ini akan dihapus.')
                    ->schema([
                        Radio::make('mode')
                            ->label('Tindakan Setelah Reset')
                            ->options([
                                'delete_session' => 'Hapus sesi ujian (Siswa klik "Mulai Ujian" lagi dari awal)',
                                'restart_timer'  => 'Langsung mulai ulang timer sekarang (Status kembali "in_progress")',
                            ])
                            ->default('delete_session')
                            ->required(),
                    ])
                    ->action(function (AssessmentCompletion $record, array $data): void {
                        $deleteSession = ($data['mode'] ?? 'delete_session') === 'delete_session';

                        $record->resetForStudent(deleteSession: $deleteSession);

                        Notification::make()
                            ->title('Ujian Siswa Berhasil Di-reset')
                            ->body("Data pengerjaan milik {$record->user->name} telah dibersihkan.")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('bulk_reset')
                    ->label('Reset Ujian Terpilih')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function ($records): void {
                        $records->each(fn (AssessmentCompletion $record) => $record->resetForStudent(deleteSession: true));

                        Notification::make()
                            ->title('Semua Sesi Terpilih Berhasil Di-reset')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
