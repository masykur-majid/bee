<?php

namespace App\Filament\Resources\Teaching\Assessments\Pages;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use App\Filament\Resources\Teaching\Assessments\Pages\ManageAssessmentItem;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Override;

class EditAssessment extends EditRecord
{
    protected static string $resource = AssessmentResource::class;



    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save changes')
                ->color('primary')
                ->icon(Heroicon::CloudArrowDown)
                ->action('save'),

            ViewAction::make()
                ->label('Progress & Submission')
                ->icon(Heroicon::ArchiveBox)
                ->color(Color::Blue),

            DeleteAction::make()
                ->label('Delete Assessment')
                ->icon(Heroicon::Trash),
        ];
    }
    
    #[Override]
    protected function getFormActions(): array
    {
        return [false];
    }

    #[Computed]
    public function examItems(): Collection
    {
        $this->record->load(['sections.questions', 'questions']);

        $items = collect();

        foreach ($this->record->sections as $section) {
            $items->push([
                'uid'         => 'section-' . $section->id,
                'id'          => $section->id,
                'kind'        => 'section',
                'order_num'   => (int) $section->order_num,
                'title'       => $section->title,
                'subtitle'    => $section->instruction ?: 'Section Group (Audio / Bacaan)',
                'has_audio'   => filled($section->audio_path),
                'max_plays'   => $section->max_plays,
                'q_count'     => $section->questions->count(),
                'total_score' => (float) $section->questions->sum('max_score'),
            ]);
        }

        foreach ($this->record->questions as $question) {
            $type = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;
            $plainPrompt = trim(strip_tags((string) $question->prompt));

            $items->push([
                'uid'         => 'question-' . $question->id,
                'id'          => $question->id,
                'kind'        => 'standalone',
                'order_num'   => (int) $question->order_num,
                'title'       => $plainPrompt !== '' ? str($plainPrompt)->limit(85)->toString() : 'Soal Standalone #' . $question->id,
                'subtitle'    => strtoupper($type),
                'has_audio'   => filled($question->audio_path),
                'max_plays'   => $question->max_attempts,
                'q_count'     => 1,
                'total_score' => (float) $question->max_score,
            ]);
        }

        return $items->sortBy('order_num')->values();
    }

    /**
     * Simpan urutan baru hasil drag-and-drop dari tabel
     */
    public function reorderItems(array $orderedUids): void
    {
        foreach ($orderedUids as $index => $uid) {
            $newOrder = $index + 1;

            if (str_starts_with($uid, 'section-')) {
                $id = (int) str_replace('section-', '', $uid);
                AssessmentSection::where('assessment_id', $this->record->id)
                    ->where('id', $id)
                    ->update(['order_num' => $newOrder]);
            } elseif (str_starts_with($uid, 'question-')) {
                $id = (int) str_replace('question-', '', $uid);
                AssessmentQuestion::where('assessment_id', $this->record->id)
                    ->whereNull('assessment_section_id')
                    ->where('id', $id)
                    ->update(['order_num' => $newOrder]);
            }
        }

        unset($this->examItems);

        Notification::make()
            ->title('Urutan soal diperbarui')
            ->success()
            ->duration(1500)
            ->send();
    }

    public function deleteItem(string $kind, int $id): void
    {
        if ($kind === 'section') {
            $section = AssessmentSection::where('assessment_id', $this->record->id)->find($id);
            if ($section) {
                if ($section->audio_path && Storage::disk('public')->exists($section->audio_path)) {
                    Storage::disk('public')->delete($section->audio_path);
                }
                $section->questions()->delete();
                $section->delete();
            }
        } else {
            $question = AssessmentQuestion::where('assessment_id', $this->record->id)
                ->whereNull('assessment_section_id')
                ->find($id);
            if ($question) {
                if ($question->audio_path && Storage::disk('public')->exists($question->audio_path)) {
                    Storage::disk('public')->delete($question->audio_path);
                }
                $question->delete();
            }
        }

        unset($this->examItems);

        Notification::make()
            ->title('Item soal berhasil dihapus')
            ->success()
            ->send();
    }
}
