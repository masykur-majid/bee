<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use App\Enums\QuestionType;
use App\Filament\Concerns\HasSectionAwareReordering;
use App\Filament\Imports\AssessmentQuestionImporter;
use App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment;
use App\Filament\Resources\Teaching\Assessments\Pages\ManageAssessmentItem;
use App\Filament\Resources\Teaching\Assessments\Resources\AssessmentQuestions\AssessmentQuestionResource;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Override;
use PhpParser\Node\Stmt\Foreach_;

class QuestionsRelationManager extends RelationManager
{
    use HasSectionAwareReordering;

    protected static string $relationship = 'allQuestions';

    protected static ?string $title = 'Daftar Butir Soal';

    public ?array $pendingMove = null;

    protected static ?string $relatedResource = AssessmentQuestionResource::class;

    public array $previousOrder = [];

    #[Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === EditAssessment::class;
    }

    public function form(Schema $schema): Schema
    {
        // Saat Edit: otomatis deteksi apakah soal ini milik section bernama (bukan standalone)
        return $schema
            ->components(
                $this->getQuestionFormSchema(
                    isSectionQuestion: fn ($record): bool => filled($record?->section?->title)
                )
            );
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->reorder()
                ->with(['section'])
            )
            ->recordTitleAttribute('prompt')
            ->reorderable('order_num')
            
            ->beforeReordering(fn(array $order) => $this->handleBeforeQuestionReordering($order))
            ->afterReordering(fn(array $order) => $this->handleAfterQuestionReordering($order))

            ->defaultSort('order_num', 'asc')
            ->searchable(false)
            ->columns([
                 ToggleColumn::make('is_active')
                    ->label('Active')
                    ->onColor('info')
                    ->extraAttributes(['class' => 'fi-toggle-sm']),

                TextColumn::make('order_num')
                    ->label('No.')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => str_pad((string) $state, 2, '0', STR_PAD_LEFT)),

                TextColumn::make('section.title')
                    ->label('Section')
                    ->badge()
                    ->color(fn ($state): string => filled($state) ? 'info' : 'gray')
                    ->default('Standalone'),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge(),

                TextColumn::make('prompt')
                    ->label('Butir Soal')
                    ->html()
                    ->size('sm')
                    ->wrap()
                    ->description(fn($record) => new HtmlString('Answer:  <b>'.$record->correct_answer.'</b>'))
                    ->extraAttributes(['class' => 'text-desc-sm']),

                TextColumn::make('max_score')
                    ->label('Poin')
                    ->numeric(),
            ])
            ->headerActions([
                // 1. Tambah Soal Standalone -> otomatis bungkus dalam AssessmentSection (title = null)
                CreateAction::make()
                    ->label('Tambah Soal'),

                ImportAction::make()
                    ->label('Import Soal (CSV/Excel)')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->importer(AssessmentQuestionImporter::class)
                    ->options(fn (): array => [
                        'assessment_id' => $this->getOwnerRecord()->id,
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit Soal'),

                DeleteAction::make()
                    ->after(function (AssessmentQuestion $record): void {
                        if ($record->audio_path && Storage::disk('public')->exists($record->audio_path)) {
                            Storage::disk('public')->delete($record->audio_path);
                        }
                    }),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),

                BulkAction::make('deactivateSelected')
                    ->label('Nonaktifkan Terpilih')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('activateSelected')
                    ->label('Aktifkan Terpilih')
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->action(fn (Collection $records) => $records->each->update(['is_active' => true]))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    protected function getQuestionFormSchema(bool|Closure $isSectionQuestion): array
    {
        return [
            Section::make('Bagian / Section Soal')
                ->visible($isSectionQuestion)
                ->schema([
                    Select::make('assessment_section_id')
                        ->label('Pilih Section')
                        ->relationship(
                            name: 'section',
                            titleAttribute: 'title',
                            modifyQueryUsing: fn (Builder $query) => $query
                                ->where('assessment_id', $this->getOwnerRecord()->id)
                                ->whereNotNull('title') // Cegah section standalone muncul di dropdown
                                ->orderBy('order_num')
                        )
                        ->searchable()
                        ->preload()
                        ->required()
                        ->createOptionForm([
                            Hidden::make('assessment_id')
                                ->default(fn () => $this->getOwnerRecord()->id),

                            Hidden::make('order_num')
                                ->default(fn () => ($this->getOwnerRecord()->sections()->max('order_num') ?? 0) + 1),

                            Grid::make(3)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Section Title')
                                        ->placeholder('e.g., Listening Part A - Campus Dialogue')
                                        ->required()
                                        ->columnSpan(2),

                                    TextInput::make('max_plays')
                                        ->label('Max Audio Plays')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(10)
                                        ->placeholder('Unlimited'),
                                ]),

                            Textarea::make('instruction')
                                ->label('Section Instruction (Optional)')
                                ->rows(2)
                                ->columnSpanFull(),

                            FileUpload::make('audio_path')
                                ->label('Shared Listening Audio (MP3/WAV/OGG)')
                                ->disk('public')
                                ->directory('assessment-audios/sections')
                                ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3'])
                                ->maxSize(25600)
                                ->columnSpanFull(),

                            RichEditor::make('passage')
                                ->label('Reading Passage / Audio Transcript (Optional)')
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('assessment-attachments')
                                ->fileAttachmentsVisibility('public')
                                ->toolbarButtons([
                                    'attachFiles', // Pastikan tombol attachFiles aktif
                                    'blockquote',
                                    'bold',
                                    'bulletList',
                                    'codeBlock',
                                    'h2',
                                    'h3',
                                    'italic',
                                    'link',
                                    'orderedList',
                                    'redo',
                                    'strike',
                                    'table',
                                    'underline',
                                    'undo',
                                ])
                                ->columnSpanFull(),
                        ])
                        ->createOptionModalHeading('Buat Section Baru'),
                ]),

            Section::make('Detail Pertanyaan')
                ->columns(2)
                ->schema([
                    Select::make('type')
                        ->label('Question Type')
                        ->options([
                            QuestionType::MultipleChoice->value => 'Multiple Choice (A/B/C/D)',
                            QuestionType::Essay->value => 'Essay / Short Answer',
                            QuestionType::Audio->value => 'Audio Recording (Speaking)',
                        ])
                        ->default(QuestionType::MultipleChoice->value)
                        ->required()
                        ->live(),

                    TextInput::make('max_score')
                        ->label('Max Score (Points)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->step(0.5)
                        ->default(10)
                        ->required(),

                    FileUpload::make('audio_path')
                        ->label('Question Audio File (Optional - MP3/WAV/OGG)')
                        ->disk('public')
                        ->directory('assessment-audios')
                        ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3'])
                        ->maxSize(10240)
                        ->live()
                        ->hidden($isSectionQuestion)
                        ->columnSpanFull(),

                    RichEditor::make('prompt')
                        ->label('Question / Prompt')
                        ->required()
                        ->fileAttachmentsDirectory('assessment-attachments')
                            ->fileAttachmentsVisibility('public')
                            ->toolbarButtons([
                                'attachFiles', // Pastikan tombol attachFiles aktif
                                'blockquote',
                                'bold',
                                'bulletList',
                                'codeBlock',
                                'h2',
                                'h3',
                                'italic',
                                'link',
                                'orderedList',
                                'redo',
                                'strike',
                                'table',
                                'underline',
                                'undo',
                            ])                        
                        ->columnSpanFull(),

                    KeyValue::make('options')
                        ->label('Multiple Choice Options (Key: A, B, C, D)')
                        ->keyLabel('Option (A/B/C/D)')
                        ->valueLabel('Option Text')
                        ->default([
                            'A' => '',
                            'B' => '',
                            'C' => '',
                            'D' => '',
                        ])
                        ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                        ->required(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                        ->columnSpanFull(),

                    Textarea::make('correct_answer')
                        ->label(fn (Get $get): string =>
                            ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value
                                ? 'Correct Option Key'
                                : 'Answer Key / Grading Rubric (Optional)'
                        )
                        ->placeholder(fn (Get $get): string =>
                            ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value
                                ? 'Example: A'
                                : 'Enter exact text for short-answer auto-check, or write grading notes for essay...'
                        )
                        ->rows(2)
                        ->visible(fn (Get $get): bool =>
                            in_array($get('type')?->value ?? $get('type'), [
                                QuestionType::MultipleChoice->value,
                                QuestionType::Essay->value,
                            ], true)
                        )
                        ->required(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::MultipleChoice->value)
                        ->columnSpanFull(),

                    TextInput::make('max_attempts')
                        ->label(fn (Get $get): string =>
                            ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                                ? 'Max Recording Attempts'
                                : 'Max Audio Plays'
                        )
                        ->numeric()
                        ->default(3)
                        ->minValue(1)
                        ->maxValue(10)
                        ->required()
                        ->visible(fn (Get $get): bool =>
                            filled($get('audio_path')) ||
                            ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value
                        ),

                    TextInput::make('max_duration_seconds')
                        ->label('Max Recording Duration (Seconds)')
                        ->numeric()
                        ->default(30)
                        ->minValue(5)
                        ->maxValue(300)
                        ->required()
                        ->visible(fn (Get $get): bool => ($get('type')?->value ?? $get('type')) === QuestionType::Audio->value),
                ]),
        ];
    }
}

