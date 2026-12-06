<?php

namespace App\Filament\Resources\Teaching\Assessments\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;



class SectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static ?string $title = 'Listening & Section Groups (Maks. 5 Soal/Audio)';

    protected static ?string $modelLabel = 'Section';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Materi Audio / Bacaan Bersama')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Section / Bagian')
                            ->placeholder('Contoh: Listening Part A - Campus Conversation')
                            ->required()
                            ->maxLength(255),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('order_num')
                                    ->label('Urutan Section')
                                    ->numeric()
                                    ->default(fn () => ($this->getOwnerRecord()->sections()->max('order_num') ?? 0) + 1)
                                    ->required(),

                                TextInput::make('max_plays')
                                    ->label('Batas Maksimal Putar Audio')
                                    ->numeric()
                                    ->minValue(1)
                                    ->placeholder('Kosongkan = Tanpa Batas')
                                    ->helperText('Misal isi 2 jika audio hanya boleh diputar maksimal 2 kali tanpa pause.'),
                            ]),

                        Textarea::make('instruction')
                            ->label('Instruksi Pengerjaan')
                            ->placeholder('Contoh: Listen carefully to the recording and answer questions 1 to 5.')
                            ->rows(2)
                            ->columnSpanFull(),

                        FileUpload::make('audio_path')
                            ->label('File Audio Listening (1 Audio untuk Maks. 5 Soal)')
                            ->disk('public')
                            ->directory('assessments/sections')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/mp4'])
                            ->maxSize(25600)
                            ->columnSpanFull(),

                        RichEditor::make('passage')
                            ->label('Teks Bacaan / Transkrip Audio (Opsional)')
                            ->helperText('Bisa diisi transkrip audio untuk referensi guru saat menilai atau pembahasan siswa.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Soal dalam Section Ini (Maksimal 5 Soal)')
                    ->schema([
                        Repeater::make('questions')
                            ->relationship()
                            ->label('Butir Soal')
                            ->maxItems(5)
                            ->orderColumn('order_num')
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Soal ke Section Ini (Maks. 5)')
                            ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                                $data['assessment_id'] = $this->getOwnerRecord()->id;
                                return $data;
                            })
                            ->schema([
                                Grid::make(3)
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

                                        TextInput::make('order_num')
                                            ->label('Nomor Urut Soal')
                                            ->numeric()
                                            ->default(1)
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

                                KeyValue::make('options')
                                    ->label('Opsi Pilihan Ganda (Key => Teks Jawaban)')
                                    ->keyLabel('Kode (A/B/C/D)')
                                    ->valueLabel('Teks Pilihan')
                                    ->visible(fn (Get $get): bool => $get('type') === 'multiple_choice')
                                    ->columnSpanFull(),

                                Textarea::make('correct_answer')
                                    ->label('Kunci Jawaban / Rubrik Penilaian')
                                    ->rows(2)
                                    ->helperText('Untuk Pilihan Ganda isi kode kuncinya (misal: A). Untuk Essay/Speaking isi rubrik penilaian.')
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
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => 'Soal #' . ($state['order_num'] ?? '?') . ' — ' . strip_tags($state['prompt'] ?? 'Pertanyaan Baru')),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_num')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Judul Section')
                    ->searchable(),

                IconColumn::make('audio_path')
                    ->label('Audio')
                    ->boolean()
                    ->trueIcon('heroicon-o-speaker-wave')
                    ->falseIcon('heroicon-o-minus'),

                TextColumn::make('max_plays')
                    ->label('Batas Putar')
                    ->formatStateUsing(fn ($state) => $state ? "{$state}x putar" : 'Bebas')
                    ->badge()
                    ->color('info'),

                TextColumn::make('questions_count')
                    ->counts('questions')
                    ->label('Jumlah Soal')
                    ->formatStateUsing(fn ($state) => "{$state} / 5 soal")
                    ->badge()
                    ->color(fn ($state) => $state >= 5 ? 'success' : 'warning'),
            ])
            ->defaultSort('order_num')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
