<?php

namespace App\Filament\Concerns;

use App\Services\AssessmentQuestionReorderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;

trait HasSectionAwareReordering
{
    public ?array $pendingMove = null;

    protected function handleBeforeQuestionReordering(array $order): void
    {
        $sessionKey = 'reorder_prev_' . $this->getOwnerRecord()->id;
        $oldOrder = app(AssessmentQuestionReorderService::class)->captureCurrentOrder($order);

        session()->put($sessionKey, $oldOrder);
    }

    protected function handleAfterQuestionReordering(array $order): void
    {
        $sessionKey = 'reorder_prev_' . $this->getOwnerRecord()->id;
        $oldOrder = session()->pull($sessionKey, []);

        $confirmation = app(AssessmentQuestionReorderService::class)
            ->processAfterReorder($order, $oldOrder);

        if ($confirmation !== null) {
            $this->pendingMove = $confirmation;
            $this->mountAction('confirmReorderMove');
        }
    }

    public function confirmReorderMoveAction(): Action
    {
        return Action::make('confirmReorderMove')
            ->modalHeading(fn (): string => match ($this->pendingMove['type'] ?? '') {
                'standalone_into_section' => 'Sisipkan Soal ke dalam Section?',
                'section_edge' => 'Keluarkan dari Section atau Urutkan Saja?',
                default => 'Pindahkan Satu Soal atau Rombongan Section?',
            })
            ->modalDescription(fn (): string => $this->pendingMove['description'] ?? '')
            ->modalSubmitActionLabel('Terapkan')
            ->modalCancelActionLabel('Batalkan Perpindahan')
            ->schema(function (): array {
                $type = $this->pendingMove['type'] ?? '';
                $targetSectionName = $this->pendingMove['target_section_title'] ?? 'Section';
                $sourceSectionName = $this->pendingMove['source_section_title'] ?? 'Section';
                $edgeSide = $this->pendingMove['edge_side'] ?? 'top';
                $posisiLabel = $edgeSide === 'top' ? 'paling atas' : 'paling bawah';

                if ($type === 'standalone_into_section') {
                    return [
                        Radio::make('choice')
                            ->label('Pilih tindakan:')
                            ->options([
                                'insert_into_section' => "Sisipkan ke dalam Section \"{$targetSectionName}\"",
                                'keep_standalone' => "Tetap Standalone (letakkan setelah Section \"{$targetSectionName}\")",
                            ])
                            ->default('insert_into_section')
                            ->required(),
                    ];
                }

                if ($type === 'section_edge') {
                    return [
                        Radio::make('choice')
                            ->label('Pilih tindakan:')
                            ->options([
                                'keep_in_section_edge' => "Hanya urutkan di posisi {$posisiLabel} di dalam Section \"{$sourceSectionName}\"",
                                'detach_at_edge' => "Keluarkan dari Section \"{$sourceSectionName}\" (jadikan Standalone di posisi {$posisiLabel})",
                            ])
                            ->default('keep_in_section_edge')
                            ->required(),
                    ];
                }

                return [
                    Radio::make('choice')
                        ->label('Pilih tindakan:')
                        ->options([
                            'move_whole_section' => "Bawa seluruh rombongan Section \"{$sourceSectionName}\" ke posisi baru",
                            'detach_single' => filled($this->pendingMove['target_section_id'] ?? null)
                                ? "Keluarkan dari \"{$sourceSectionName}\" & masukkan ke \"{$targetSectionName}\""
                                : "Keluarkan soal ini saja (jadikan Standalone)",
                        ])
                        ->default('move_whole_section')
                        ->required(),
                ];
            })
            ->action(function (array $data): void {
                if (! $this->pendingMove) {
                    return;
                }

                $move = $this->pendingMove;
                $this->pendingMove = null;

                app(AssessmentQuestionReorderService::class)
                    ->resolvePendingMove($move, $data['choice']);

                Notification::make()
                    ->success()
                    ->title('Urutan soal berhasil diperbarui')
                    ->send();
            });
    }
}