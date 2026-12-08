<?php

namespace App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\Schemas;

use App\Enums\QuestionType;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class AssessmentQuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                // 1. Kelompok Section (Kosongkan = Standalone)
                Section::make('1. Kelompok Section (Opsional)')
                    ->description('Pilih Section jika soal ini berbagi Audio Listening atau Reading Passage. Kosongkan jika soal berdiri sendiri (Standalone).')
                    ->columnSpan(1)
                    ->collapsible()
                    ->extraAttributes([
                        'class' => 'sticky top-20 z-20',
                    ])
                    ->schema([
                        Select::make('assessment_section_id')
                            ->label('Section Group')
                            ->relationship(
                                name: 'section',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query, $livewire) => $query
                                    ->where('assessment_id', $livewire->getParentRecord()->id)
                                    ->whereNotNull('title')
                                    ->where('title', '!=', '')
                                    ->orderBy('order_num')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('Standalone (Tanpa Section)')
                            ->createOptionForm(fn ($livewire): array => self::getSectionFormSchema($livewire->getParentRecord()->id))
                            ->editOptionForm(fn ($livewire): array => self::getSectionFormSchema($livewire->getParentRecord()->id))
                            ->columnSpanFull(),
                    ]),

                // 2. Detail Pertanyaan
                Section::make('2. Detail Butir Soal')
                    ->columnSpan(2)
                    ->columns(3)
                    ->schema([
                        Select::make('type')
                            ->label('Tipe Soal')
                            ->options([
                                QuestionType::MultipleChoice->value => 'Pilihan Ganda (A/B/C/D)',
                                QuestionType::Essay->value          => 'Essay / Isian Singkat',
                                QuestionType::Audio->value          => 'Rekaman Suara (Speaking)',
                            ])
                            ->default(QuestionType::MultipleChoice->value)
                            ->required()
                            ->live(),

                        TextInput::make('max_score')
                            ->label('Bobot Poin')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.5)
                            ->default(10)
                            ->required(),

                        TextInput::make('order_num')
                            ->label('Urutan')
                            ->numeric()
                            ->default(fn ($livewire): int => ($livewire->getParentRecord()->allQuestions()->max('order_num') ?? 0) + 1)
                            ->required(),

                        RichEditor::make('prompt')
                            ->label('Pertanyaan')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('assessment-attachments')
                            ->fileAttachmentsVisibility('public')
                            ->required()
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('Audio Soal Mandiri (Opsional)')
                            ->disk('public')
                            ->directory('assessment-audios/questions')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3', 'audio/mp4'])
                            ->maxSize(25600)
                            ->live()
                            ->visible(fn (Get $get): bool => blank($get('assessment_section_id')))
                            ->columnSpanFull(),

                        TextInput::make('max_attempts')
                            ->label(fn (Get $get): string =>
                                ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                                    ? 'Maks. Percobaan Rekam'
                                    : 'Batas Maksimal Putar Audio'
                            )
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Kosongkan = Tanpa Batas')
                            ->visible(fn (Get $get): bool =>
                                filled($get('audio_path')) ||
                                ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                            ),

                        TextInput::make('max_duration_seconds')
                            ->label('Maks. Durasi Rekam (Detik)')
                            ->numeric()
                            ->default(30)
                            ->minValue(5)
                            ->maxValue(300)
                            ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value),

                        KeyValue::make('options')
                            ->label('Opsi Pilihan Ganda (A / B / C / D)')
                            ->keyLabel('Kode (A/B/C/D)')
                            ->valueLabel('Teks Jawaban')
                            ->default(['A' => '', 'B' => '', 'C' => '', 'D' => ''])
                            ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                            ->required(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                            ->columnSpanFull(),

                        Textarea::make('correct_answer')
                            ->label('Kunci Jawaban / Rubrik Penilaian')
                            ->rows(2)
                            ->helperText('Untuk Pilihan Ganda isi huruf kuncinya (misal: A). Untuk Essay/Speaking isi rubrik penilaian.')
                            ->columnSpanFull(),
                            
                        Toggle::make('is_active')
                            ->label('Make this question available')
                            ->columnSpanFull()
                            ->default(true)
                            ->extraFieldWrapperAttributes([
                                'class' => 'flex justify-end',
                            ])
                    ]),
            ]);
    }

    public static function getSectionFormSchema(int $assessmentId): array
    {
        return [
            Hidden::make('assessment_id')->default($assessmentId),

            Grid::make(2)
                ->schema([
                    TextInput::make('title')
                        ->label('Judul Section')
                        ->placeholder('Contoh: Listening Part 1')
                        ->required(),

                    TextInput::make('max_plays')
                        ->label('Batas Maksimal Putar Audio')
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('Kosongkan = Tanpa Batas'),
                ]),

            ToggleButtons::make('show_all_questions')
                ->label('Tampilan Soal di Section Ini')
                ->boolean(
                    trueLabel: 'Semua Soal dalam 1 Halaman',
                    falseLabel: 'Satu Soal per Halaman',
                )
                ->icons([
                    true  => 'heroicon-o-queue-list',
                    false => 'heroicon-o-document',
                ])
                ->colors([
                    true  => 'success',
                    false => 'warning',
                ])
                ->inline()
                ->default(true)
                ->columnSpanFull(),

            Textarea::make('instruction')
                ->label('Instruksi Section')
                ->rows(2)
                ->columnSpanFull(),

            FileUpload::make('audio_path')
                ->label('File Audio Listening Section (Opsional)')
                ->disk('public')
                ->directory('assessment-audios/sections')
                ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3', 'audio/mp4'])
                ->maxSize(25600)
                ->columnSpanFull(),

            RichEditor::make('passage')
                ->label('Teks Bacaan / Transkrip (Opsional)')
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsDirectory('assessment-attachments')
                ->fileAttachmentsVisibility('public')
                ->columnSpanFull(),
        ];
    }
}
