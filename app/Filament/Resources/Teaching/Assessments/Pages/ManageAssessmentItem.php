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

    protected static ?string $title = 'Tambah / Edit Soal Ujian';

    protected string $view = 'filament.pages.manage-assessment-item';

    public string $kind = 'standalone'; // 'standalone' | 'section'

    public ?int $itemId = null;

    public ?array $data = [];

    // State Modal untuk menambah/mengedit butir soal di dalam Section (Opsi A - Tanpa Repeater)
    public bool $showSubQuestionModal = false;
    public ?int $editingSubQuestionId = null;
    public array $subQuestionForm = [
        'type'                 => 'multiple_choice',
        'prompt'               => '',
        'options'              => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
        'correct_answer'       => '',
        'max_score'            => 10,
        'max_attempts'         => 2,
        'max_duration_seconds' => 30,
    ];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->kind = request()->query('kind', 'standalone');
        $this->itemId = request()->filled('itemId') ? (int) request()->query('itemId') : null;

        if ($this->itemId && $this->kind === 'section') {
            $section = AssessmentSection::where('assessment_id', $this->record->id)->findOrFail($this->itemId);
            $this->form->fill([
                'kind'        => 'section',
                'title'       => $section->title,
                'instruction' => $section->instruction,
                'audio_path'  => $section->audio_path,
                'max_plays'   => $section->max_plays,
                'passage'     => $section->passage,
            ]);
        } elseif ($this->itemId && $this->kind === 'standalone') {
            $question = AssessmentQuestion::where('assessment_id', $this->record->id)
                ->whereNull('assessment_section_id')
                ->findOrFail($this->itemId);

            $type = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;

            $this->form->fill([
                'kind'                 => 'standalone',
                'type'                 => $type,
                'prompt'               => $question->prompt,
                'audio_path'           => $question->audio_path,
                'options'              => is_array($question->options) ? $question->options : ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                'correct_answer'       => $question->correct_answer,
                'max_score'            => $question->max_score,
                'max_attempts'         => $question->max_attempts ?? 2,
                'max_duration_seconds' => $question->max_duration_seconds ?? 30,
            ]);
        } else {
            $this->form->fill([
                'kind'                 => 'standalone',
                'type'                 => 'multiple_choice',
                'options'              => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
                'max_score'            => 10,
                'max_attempts'         => 2,
                'max_duration_seconds' => 30,
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('1. Pilih Bentuk Soal')
                    ->schema([
                        ToggleButtons::make('kind')
                            ->label('Bentuk Item Ujian')
                            ->options([
                                'standalone' => 'Standalone Question (1 Soal Mandiri)',
                                'section'    => 'Section Group (1 Audio / Bacaan + Maks. 5 Soal)',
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

                // === FORM STANDALONE QUESTION ===
                Section::make('2. Detail Soal Standalone')
                    ->visible(fn (Get $get): bool => ($get('kind') ?? 'standalone') === 'standalone')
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
                            ->required()
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('Audio Soal (Opsional)')
                            ->disk('public')
                            ->directory('assessment-audios/questions')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4'])
                            ->maxSize(25600)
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

                // === FORM SECTION HEADER ===
                Section::make('2. Materi Section (Audio / Bacaan Bersama)')
                    ->visible(fn (Get $get): bool => $get('kind') === 'section')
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

                        Textarea::make('instruction')
                            ->label('Instruksi Section')
                            ->placeholder('Contoh: Listen to the audio carefully and answer the questions below.')
                            ->rows(2)
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('File Audio Listening (Untuk Maks. 5 Soal)')
                            ->disk('public')
                            ->directory('assessment-audios/sections')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4'])
                            ->maxSize(25600)
                            ->columnSpanFull(),

                        RichEditor::make('passage')
                            ->label('Teks Bacaan / Transkrip (Opsional)')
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

        if ($kind === 'standalone') {
            $payload = [
                'assessment_id'         => $this->record->id,
                'assessment_section_id' => null,
                'type'                  => $state['type'],
                'prompt'                => $state['prompt'],
                'audio_path'            => $state['audio_path'] ?? null,
                'options'               => $state['type'] === 'multiple_choice' ? ($state['options'] ?? []) : null,
                'correct_answer'        => $state['correct_answer'] ?? null,
                'max_score'             => $state['max_score'] ?? 10,
                'max_attempts'          => $state['max_attempts'] ?? 2,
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

        // Mode Section
        $sectionPayload = [
            'assessment_id' => $this->record->id,
            'title'         => $state['title'],
            'instruction'   => $state['instruction'] ?? null,
            'audio_path'    => $state['audio_path'] ?? null,
            'max_plays'     => $state['max_plays'] ?? null,
            'passage'       => $state['passage'] ?? null,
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
     * Daftar 1-5 soal di dalam Section aktif (Opsi A)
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

    public function openAddSubQuestionModal(): void
    {
        // Simpan header section terlebih dahulu jika section baru dibuat
        if (! $this->itemId) {
            $this->saveItem(stayOnSection: true);
        }

        if ($this->sectionQuestions->count() >= 5) {
            Notification::make()->title('Maksimal 5 soal per Section')->warning()->send();
            return;
        }

        $this->editingSubQuestionId = null;
        $this->subQuestionForm = [
            'type'                 => 'multiple_choice',
            'prompt'               => '',
            'options'              => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
            'correct_answer'       => '',
            'max_score'            => 10,
            'max_attempts'         => 2,
            'max_duration_seconds' => 30,
        ];
        $this->showSubQuestionModal = true;
    }

    public function openEditSubQuestionModal(int $questionId): void
    {
        $q = AssessmentQuestion::where('assessment_section_id', $this->itemId)->findOrFail($questionId);
        $type = $q->type instanceof \BackedEnum ? $q->type->value : (string) $q->type;

        $this->editingSubQuestionId = $q->id;
        $this->subQuestionForm = [
            'type'                 => $type,
            'prompt'               => strip_tags((string) $q->prompt),
            'options'              => is_array($q->options) && count($q->options) ? $q->options : ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
            'correct_answer'       => (string) ($q->correct_answer ?? ''),
            'max_score'            => (float) $q->max_score,
            'max_attempts'         => (int) ($q->max_attempts ?? 2),
            'max_duration_seconds' => (int) ($q->max_duration_seconds ?? 30),
        ];
        $this->showSubQuestionModal = true;
    }

    public function saveSubQuestion(): void
    {
        $this->validate([
            'subQuestionForm.prompt'    => 'required|string|min:2',
            'subQuestionForm.max_score' => 'required|numeric|min:0',
        ]);

        $type = $this->subQuestionForm['type'];
        $cleanOptions = $type === 'multiple_choice'
            ? array_filter($this->subQuestionForm['options'] ?? [], fn ($v) => filled($v))
            : null;

        $payload = [
            'assessment_id'         => $this->record->id,
            'assessment_section_id' => $this->itemId,
            'type'                  => $type,
            'prompt'                => '<p>' . e($this->subQuestionForm['prompt']) . '</p>',
            'options'               => $cleanOptions,
            'correct_answer'        => $this->subQuestionForm['correct_answer'] ?: null,
            'max_score'             => (float) $this->subQuestionForm['max_score'],
            'max_attempts'          => (int) ($this->subQuestionForm['max_attempts'] ?? 2),
            'max_duration_seconds'  => (int) ($this->subQuestionForm['max_duration_seconds'] ?? 30),
        ];

        if ($this->editingSubQuestionId) {
            AssessmentQuestion::where('id', $this->editingSubQuestionId)->update($payload);
        } else {
            $maxOrder = (int) AssessmentQuestion::where('assessment_section_id', $this->itemId)->max('order_num');
            $payload['order_num'] = $maxOrder + 1;
            AssessmentQuestion::create($payload);
        }

        $this->showSubQuestionModal = false;
        $this->editingSubQuestionId = null;

        Notification::make()->title('Butir soal dalam section tersimpan')->success()->send();
    }

    public function deleteSubQuestion(int $questionId): void
    {
        AssessmentQuestion::where('assessment_section_id', $this->itemId)
            ->where('id', $questionId)
            ->delete();

        Notification::make()->title('Butir soal dihapus')->success()->send();
    }
}