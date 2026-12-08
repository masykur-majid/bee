<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

class ManageAssessmentItem extends Page implements HasSchemas
{
    use InteractsWithRecord;
    use InteractsWithSchemas;

    protected static string $resource = AssessmentResource::class;

    protected string $view = 'filament.pages.manage-assessment-item';

    /**
     * 'standalone' | 'section' | 'section-question'
     */
    public string $kind = 'standalone';

    public ?int $itemId = null;

    public ?int $sectionId = null;

    public ?array $data = [];

    public function getTitle(): string
    {
        return match ($this->kind) {
            'section'          => $this->itemId ? 'Edit Section Group' : 'Tambah Section Group',
            'section-question' => $this->itemId ? 'Edit Butir Soal Section' : 'Tambah Butir Soal Section',
            default            => $this->itemId ? 'Edit Soal Standalone' : 'Tambah Soal Standalone',
        };
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->kind = request()->query('kind', 'standalone');
        $this->itemId = request()->filled('itemId') ? (int) request()->query('itemId') : null;
        $this->sectionId = request()->filled('sectionId') ? (int) request()->query('sectionId') : null;

        // Mode 1: Tambah / Edit Butir Soal di dalam Section (Halaman Penuh)
        if ($this->kind === 'section-question') {
            abort_unless($this->sectionId !== null, 404);
            AssessmentSection::where('assessment_id', $this->record->id)->findOrFail($this->sectionId);

            if ($this->itemId) {
                $question = AssessmentQuestion::where('assessment_id', $this->record->id)
                    ->where('assessment_section_id', $this->sectionId)
                    ->findOrFail($this->itemId);

                $type = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;

                $this->form->fill([
                    'kind'                 => 'section-question',
                    'type'                 => $type,
                    'prompt'               => $question->prompt,
                    'audio_path'           => $question->audio_path,
                    'options'              => is_array($question->options) && count($question->options) ? $question->options : ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                    'correct_answer'       => $question->correct_answer,
                    'max_score'            => $question->max_score,
                    'max_attempts'         => $question->max_attempts,
                    'max_duration_seconds' => $question->max_duration_seconds ?? 30,
                ]);
            } else {
                $this->form->fill([
                    'kind'                 => 'section-question',
                    'type'                 => 'multiple_choice',
                    'options'              => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                    'max_score'            => 10,
                    'max_attempts'         => null,
                    'max_duration_seconds' => 30,
                ]);
            }

            return;
        }

        // Mode 2: Edit Section Header & Daftar Soalnya
        if ($this->itemId && $this->kind === 'section') {
            $section = AssessmentSection::where('assessment_id', $this->record->id)->findOrFail($this->itemId);
            $this->form->fill([
                'kind'               => 'section',
                'title'              => $section->title,
                'instruction'        => $section->instruction,
                'audio_path'         => $section->audio_path,
                'max_plays'          => $section->max_plays,
                'show_all_questions' => (bool) ($section->show_all_questions ?? true),
                'passage'            => $section->passage,
            ]);
        } elseif ($this->itemId && $this->kind === 'standalone') {
            // Mode 3: Edit Soal Standalone
            $question = AssessmentQuestion::where('assessment_id', $this->record->id)
                ->whereNull('assessment_section_id')
                ->findOrFail($this->itemId);

            $type = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;

            $this->form->fill([
                'kind'                 => 'standalone',
                'type'                 => $type,
                'prompt'               => $question->prompt,
                'audio_path'           => $question->audio_path,
                'options'              => is_array($question->options) && count($question->options) ? $question->options : ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                'correct_answer'       => $question->correct_answer,
                'max_score'            => $question->max_score,
                'max_attempts'         => $question->max_attempts,
                'max_duration_seconds' => $question->max_duration_seconds ?? 30,
            ]);
        } else {
            // Mode 4: Buat Baru (Standalone / Section)
            $this->form->fill([
                'kind'                 => $this->kind === 'section' ? 'section' : 'standalone',
                'show_all_questions'   => true,
                'type'                 => 'multiple_choice',
                'options'              => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                'max_score'            => 10,
                'max_attempts'         => null,
                'max_duration_seconds' => 30,
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                // 1. Pemilih Bentuk Soal (Hanya tampil jika bukan mode edit butir soal section)
                Section::make('1. Pilih Bentuk Soal')
                    ->visible(fn (): bool => $this->kind !== 'section-question')
                    ->schema([
                        ToggleButtons::make('kind')
                            ->label('Bentuk Item Ujian')
                            ->options([
                                'standalone' => 'Standalone Question (1 Soal Mandiri)',
                                'section'    => 'Section Group (1 Audio / Bacaan + Beberapa Soal)',
                            ])
                            ->icons([
                                'standalone' => 'heroicon-o-document-text',
                                'section'    => 'heroicon-o-speaker-wave',
                            ])
                            ->inline()
                            ->live()
                            ->disabled(fn (): bool => $this->itemId !== null)
                            ->required(),
                    ]),

                // === 2A. FORM SOAL (Dipakai untuk Standalone MAUPUN Butir Soal dalam Section) ===
                Section::make(fn (): string => $this->kind === 'section-question'
                    ? 'Detail Butir Soal dalam Section'
                    : '2. Detail Soal Standalone')
                    ->visible(fn (Get $get): bool => in_array($get('kind') ?? $this->kind, ['standalone', 'section-question'], true))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('type')
                                    ->label('Tipe Soal')
                                    ->options([
                                        'multiple_choice' => 'Pilihan Ganda',
                                        'essay'           => 'Essay / Isian Singkat',
                                        'speaking'        => 'Rekaman Suara (Speaking)',
                                    ])
                                    ->default('multiple_choice')
                                    ->live()
                                    ->required(),

                                TextInput::make('max_score')
                                    ->label('Bobot Poin')
                                    ->numeric()
                                    ->default(10)
                                    ->required(),
                            ]),

                        RichEditor::make('prompt')
                            ->label('Pertanyaan')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('assessment-attachments')
                            ->fileAttachmentsVisibility('public')
                            ->required()
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('Audio Soal (Opsional)')
                            ->disk('public')
                            ->directory('assessment-audios/questions')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4'])
                            ->maxSize(25600)
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('max_attempts')
                            ->label('Batas Maksimal Putar Audio')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Kosongkan = Tanpa Batas (Unlimited)')
                            ->helperText('Berapa kali siswa dapat memutar audio soal ini.')
                            ->visible(fn (Get $get): bool =>
                                filled($get('audio_path'))
                                && ! in_array($get('type'), ['speaking', 'audio'], true)
                            ),

                        KeyValue::make('options')
                            ->label('Opsi Pilihan Ganda')
                            ->keyLabel('Kode (A/B/C/D)')
                            ->valueLabel('Teks Jawaban')
                            ->visible(fn (Get $get): bool => $get('type') === 'multiple_choice')
                            ->columnSpanFull(),

                        Textarea::make('correct_answer')
                            ->label('Kunci Jawaban / Rubrik Penilaian')
                            ->rows(2)
                            ->helperText('Untuk PG isi huruf kuncinya (misal: A). Untuk Essay/Speaking isi rubrik.')
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->visible(fn (Get $get): bool => in_array($get('type'), ['audio', 'speaking'], true))
                            ->schema([
                                TextInput::make('max_attempts')
                                    ->label('Maks. Percobaan Rekam')
                                    ->numeric()
                                    ->default(2),

                                TextInput::make('max_duration_seconds')
                                    ->label('Maks. Durasi Rekam (Detik)')
                                    ->numeric()
                                    ->default(30),
                            ]),
                    ]),

                // === 2B. FORM SECTION HEADER ===
                Section::make('2. Materi & Pengaturan Section')
                    ->visible(fn (Get $get): bool => ($get('kind') ?? $this->kind) === 'section')
                    ->schema([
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
                            ->placeholder('Contoh: Listen to the audio carefully and answer the questions below.')
                            ->rows(2)
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('File Audio Listening Section (Opsional)')
                            ->disk('public')
                            ->directory('assessment-audios/sections')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4'])
                            ->maxSize(25600)
                            ->columnSpanFull(),

                        RichEditor::make('passage')
                            ->label('Teks Bacaan / Transkrip (Opsional)')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('assessment-attachments')
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getNextGlobalOrderNum(): int
    {
        $maxSec = (int) AssessmentSection::where('assessment_id', $this->record->id)->max('order_num');
        $maxQ = (int) AssessmentQuestion::where('assessment_id', $this->record->id)
            ->whereNull('assessment_section_id')
            ->max('order_num');

        return max($maxSec, $maxQ) + 1;
    }

    public function saveItem(bool $stayOnSection = false): void
    {
        $state = $this->form->getState();
        $kind = $state['kind'] ?? $this->kind;

        // 1. Simpan Butir Soal dalam Section -> Kembali ke Halaman Section
        if ($kind === 'section-question') {
            $isRecordingType = in_array($state['type'], ['speaking', 'audio'], true);
            $cleanOptions = $state['type'] === 'multiple_choice'
                ? array_filter($state['options'] ?? [], fn ($v) => filled($v))
                : null;

            $payload = [
                'assessment_id'         => $this->record->id,
                'assessment_section_id' => $this->sectionId,
                'type'                  => $state['type'],
                'prompt'                => $state['prompt'],
                'audio_path'            => $state['audio_path'] ?? null,
                'options'               => $cleanOptions,
                'correct_answer'        => $state['correct_answer'] ?? null,
                'max_score'             => $state['max_score'] ?? 10,
                'max_attempts'          => $isRecordingType ? ($state['max_attempts'] ?? 2) : ($state['max_attempts'] ?? null),
                'max_duration_seconds'  => $state['max_duration_seconds'] ?? 30,
            ];

            if ($this->itemId) {
                AssessmentQuestion::where('id', $this->itemId)->update($payload);
            } else {
                $maxOrder = (int) AssessmentQuestion::where('assessment_section_id', $this->sectionId)->max('order_num');
                $payload['order_num'] = $maxOrder + 1;
                AssessmentQuestion::create($payload);
            }

            Notification::make()->title('Butir soal dalam section tersimpan')->success()->send();

            $this->redirect(static::getUrl([
                'record' => $this->record,
                'kind'   => 'section',
                'itemId' => $this->sectionId,
            ]));
            return;
        }

        // 2. Simpan Soal Standalone -> Kembali ke Edit Assessment
        if ($kind === 'standalone') {
            $isRecordingType = in_array($state['type'], ['speaking', 'audio'], true);
            $cleanOptions = $state['type'] === 'multiple_choice'
                ? array_filter($state['options'] ?? [], fn ($v) => filled($v))
                : null;

            $payload = [
                'assessment_id'         => $this->record->id,
                'assessment_section_id' => null,
                'type'                  => $state['type'],
                'prompt'                => $state['prompt'],
                'audio_path'            => $state['audio_path'] ?? null,
                'options'               => $cleanOptions,
                'correct_answer'        => $state['correct_answer'] ?? null,
                'max_score'             => $state['max_score'] ?? 10,
                'max_attempts'          => $isRecordingType ? ($state['max_attempts'] ?? 2) : ($state['max_attempts'] ?? null),
                'max_duration_seconds'  => $state['max_duration_seconds'] ?? 30,
            ];

            if ($this->itemId) {
                AssessmentQuestion::where('id', $this->itemId)->update($payload);
            } else {
                $payload['order_num'] = $this->getNextGlobalOrderNum();
                AssessmentQuestion::create($payload);
            }

            Notification::make()->title('Soal Standalone berhasil disimpan')->success()->send();
            $this->redirect(EditAssessment::getUrl(['record' => $this->record]));
            return;
        }

        // 3. Simpan Mode Section
        $sectionPayload = [
            'assessment_id'      => $this->record->id,
            'title'              => $state['title'],
            'instruction'        => $state['instruction'] ?? null,
            'audio_path'         => $state['audio_path'] ?? null,
            'max_plays'          => $state['max_plays'] ?? null,
            'show_all_questions' => (bool) ($state['show_all_questions'] ?? true),
            'passage'            => $state['passage'] ?? null,
        ];

        if ($this->itemId) {
            $section = AssessmentSection::findOrFail($this->itemId);
            $section->update($sectionPayload);
        } else {
            $sectionPayload['order_num'] = $this->getNextGlobalOrderNum();
            $section = AssessmentSection::create($sectionPayload);
            $this->itemId = $section->id;
            $this->kind = 'section';
        }

        if ($stayOnSection) {
            return;
        }

        Notification::make()->title('Section berhasil disimpan')->success()->send();
        $this->redirect(EditAssessment::getUrl(['record' => $this->record]));
    }

    /**
     * Redirect ke halaman penuh pembuatan butir soal di dalam Section aktif
     */
    public function goToCreateSectionQuestion(): void
    {
        if (! $this->itemId) {
            $this->saveItem(stayOnSection: true);
        }

        $this->redirect(static::getUrl([
            'record'    => $this->record,
            'kind'      => 'section-question',
            'sectionId' => $this->itemId,
        ]));
    }

    public function getCancelUrl(): string
    {
        if ($this->kind === 'section-question' && $this->sectionId) {
            return static::getUrl([
                'record' => $this->record,
                'kind'   => 'section',
                'itemId' => $this->sectionId,
            ]);
        }

        return EditAssessment::getUrl(['record' => $this->record]);
    }

    public function getActiveSectionProperty(): ?AssessmentSection
    {
        if ($this->kind === 'section-question' && $this->sectionId) {
            return AssessmentSection::find($this->sectionId);
        }

        return null;
    }

    /**
     * Daftar soal di dalam Section aktif
     */
    public function getSectionQuestionsProperty(): Collection
    {
        if (! $this->itemId || ($this->data['kind'] ?? $this->kind) !== 'section') {
            return collect();
        }

        return AssessmentQuestion::where('assessment_section_id', $this->itemId)
            ->orderBy('order_num')
            ->get();
    }

    public function deleteSubQuestion(int $questionId): void
    {
        AssessmentQuestion::where('assessment_section_id', $this->itemId)
            ->where('id', $questionId)
            ->delete();

        Notification::make()->title('Butir soal dihapus')->success()->send();
    }
}