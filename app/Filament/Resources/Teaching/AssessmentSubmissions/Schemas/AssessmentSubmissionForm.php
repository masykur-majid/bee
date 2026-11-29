<?php

namespace App\Filament\Resources\Teaching\AssessmentSubmissions\Schemas;

use App\Models\AssessmentSubmission;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

class AssessmentSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('student_info')
                    ->label('Siswa & Paket Ujian')
                    ->content(fn (?AssessmentSubmission $record): string => $record
                        ? "{$record->user?->name} — {$record->question?->assessment?->title}"
                        : '-'),

                Placeholder::make('question_prompt')
                    ->label('Soal / Teks Bacaan')
                    ->content(fn (?AssessmentSubmission $record): string => $record?->question?->prompt ?? '-'),

                Placeholder::make('audio_player')
                    ->label('Rekaman Suara Siswa')
                    ->visible(fn (?AssessmentSubmission $record): bool => filled($record?->recording_path))
                    ->content(fn (?AssessmentSubmission $record): HtmlString => new HtmlString(
                        '<audio controls preload="none" class="w-full mt-1">
                            <source src="' . e($record->recording_url) . '" type="audio/webm">
                            Browser tidak mendukung pemutar audio.
                        </audio>'
                    )),

                TextInput::make('score')
                    ->label('Nilai (0 - 100)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->required(),

                Textarea::make('teacher_feedback')
                    ->label('Catatan / Umpan Balik Guru')
                    ->placeholder('Contoh: Pelafalan sudah jelas, perhatikan intonasi di akhir kalimat.')
                    ->rows(3),
            ]);
    }
}
