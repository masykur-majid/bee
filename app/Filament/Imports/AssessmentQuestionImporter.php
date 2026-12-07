<?php

namespace App\Filament\Imports;

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

class AssessmentQuestionImporter extends Importer
{
    protected static ?string $model = AssessmentQuestion::class;

    public static function getColumns(): array
    {
        return [
           ImportColumn::make('section_title')
                ->label('Section Title (Kosongkan jika Standalone)')
                ->example('Listening Part 1')
                ->fillRecordUsing(fn () => null), // Diproses manual di beforeCreate

            ImportColumn::make('type')
                ->label('Question Type')
                ->requiredMapping()
                ->rules(['required', 'in:multiple_choice,essay,audio'])
                ->example('multiple_choice'),

            ImportColumn::make('prompt')
                ->label('Question Prompt')
                ->requiredMapping()
                ->rules(['required', 'string'])
                ->example('What does the speaker imply?'),

            ImportColumn::make('option_a')
                ->label('Option A')
                ->example('She agrees with the plan')
                ->fillRecordUsing(fn () => null),

            ImportColumn::make('option_b')
                ->label('Option B')
                ->example('She needs more time')
                ->fillRecordUsing(fn () => null),

            ImportColumn::make('option_c')
                ->label('Option C')
                ->example('She missed the meeting')
                ->fillRecordUsing(fn () => null),

            ImportColumn::make('option_d')
                ->label('Option D')
                ->example('She will call later')
                ->fillRecordUsing(fn () => null),

            ImportColumn::make('option_e')
                ->label('Option E')
                ->example('She will call later')
                ->fillRecordUsing(fn () => null),

            ImportColumn::make('correct_answer')
                ->label('Correct Answer')
                ->example('A'),

            ImportColumn::make('max_score')
                ->label('Max Score')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0', 'max:100'])
                ->example('10'),
        ];
    }

    public function resolveRecord(): ?AssessmentQuestion
    {
        return new AssessmentQuestion();
    }

    protected function beforeFill(): void
    {
        /** @var Assessment $assessment */
        $assessment = Assessment::findOrFail($this->options['assessment_id']);

        $this->record->assessment_id = $assessment->id;
        $this->record->max_score = filled($this->data['max_score'] ?? null)
            ? (float) $this->data['max_score']
            : 10;

        // 1. Resolusi Section (Opsi A: Section bernama vs Implicit Section title = null)
        $sectionTitle = trim((string) ($this->data['section_title'] ?? ''));

        if ($sectionTitle !== '') {
            $section = AssessmentSection::firstOrCreate(
                [
                    'assessment_id' => $assessment->id,
                    'title' => $sectionTitle,
                ],
                [
                    'order_num' => ($assessment->sections()->max('order_num') ?? 0) + 1,
                ]
            );
        } else {
            $section = AssessmentSection::create([
                'assessment_id' => $assessment->id,
                'title' => null,
                'order_num' => ($assessment->sections()->max('order_num') ?? 0) + 1,
            ]);
        }

        $this->record->assessment_section_id = $section->id;

        // 2. Susun JSON options jika tipe soal adalah multiple_choice
        $type = $this->data['type'] ?? QuestionType::MultipleChoice->value;

        if ($type === QuestionType::MultipleChoice->value) {
            $this->record->options = array_filter([
                'A' => $this->data['option_a'] ?? null,
                'B' => $this->data['option_b'] ?? null,
                'C' => $this->data['option_c'] ?? null,
                'D' => $this->data['option_d'] ?? null,
                'E' => $this->data['option_e'] ?? null,
            ], fn ($val) => filled($val));
        } else {
            $this->record->options = null;
        }

        // 3. Penomoran urut otomatis melanjutkan nomor terakhir
        $this->record->order_num = ($assessment->allQuestions()->max('order_num') ?? 0) + 1;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import soal selesai: ' . number_format($import->successful_rows) . ' soal berhasil ditambahkan.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal diimpor.';
        }

        return $body;
    }
}
