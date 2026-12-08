<?php

namespace App\Services;

use App\Models\AssessmentQuestion;
use App\Models\AssessmentSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AssessmentQuestionReorderService
{
    /**
     * Ambil urutan ID soal saat ini sebelum proses reorder berlangsung.
     */
    public function captureCurrentOrder(array $order): array
    {
        $ids = array_map('intval', $order);

        return AssessmentQuestion::whereIn('id', $ids)
            ->orderBy('order_num')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Analisis hasil drag-and-drop:
     * Mengembalikan array konfigurasi modal jika butuh konfirmasi user,
     * atau null jika langsung dieksekusi tanpa pop-up.
     */
    public function processAfterReorder(array $rawOrder, array $oldOrder): ?array
    {
        $order = array_map('intval', $rawOrder);

        if (empty($oldOrder) || $oldOrder === $order) {
            return null;
        }

        $questionMap = AssessmentQuestion::whereIn('id', $order)
            ->get(['id', 'assessment_section_id'])
            ->keyBy('id');

        $moveId = $this->detectDraggedQuestionId($order, $oldOrder);
        if (! $moveId) {
            return null;
        }

        $sourceSectionId = $questionMap[$moveId]->assessment_section_id ?? null;
        $newPos = array_search($moveId, $order, true);

        // Cek apakah dijatuhkan di tengah-tengah blok section lain
        $droppedInsideSectionId = $this->detectDroppedInsideSection($order, $newPos, $questionMap);

        // Cek posisi anggota section asal
        $sectionPositions = collect($order)
            ->keys()
            ->filter(fn ($idx) => ($questionMap[$order[$idx]]->assessment_section_id ?? null) === $sourceSectionId)
            ->values();

        $isSectionSplit = $sourceSectionId !== null
            && $sectionPositions->count() > 1
            && ($sectionPositions->last() - $sectionPositions->first() + 1) !== $sectionPositions->count();

        $isAtOwnSectionEdge = $sourceSectionId !== null
            && $sectionPositions->isNotEmpty()
            && ($newPos === $sectionPositions->first() || $newPos === $sectionPositions->last());

        // KASUS A: Standalone masuk ke tengah blok Section
        if ($sourceSectionId === null && $droppedInsideSectionId !== null) {
            $this->applyOrder($oldOrder);
            $targetSection = AssessmentSection::find($droppedInsideSectionId);

            return [
                'type' => 'standalone_into_section',
                'description' => "Anda menjatuhkan soal standalone di tengah blok Section \"{$targetSection?->title}\".",
                'raw_order' => $order,
                'old_order' => $oldOrder,
                'move_id' => $moveId,
                'source_section_id' => null,
                'target_section_id' => $droppedInsideSectionId,
                'target_section_title' => $targetSection?->title,
            ];
        }

        // KASUS B1: Soal Section ditarik terpisah dari rombongannya
        if ($isSectionSplit) {
            $this->applyOrder($oldOrder);
            $sourceSection = AssessmentSection::find($sourceSectionId);
            $targetSection = $droppedInsideSectionId ? AssessmentSection::find($droppedInsideSectionId) : null;

            return [
                'type' => 'section_split',
                'description' => "Soal ini bagian dari Section \"{$sourceSection?->title}\". Apa yang ingin Anda lakukan?",
                'raw_order' => $order,
                'old_order' => $oldOrder,
                'move_id' => $moveId,
                'source_section_id' => $sourceSectionId,
                'source_section_title' => $sourceSection?->title,
                'target_section_id' => $droppedInsideSectionId,
                'target_section_title' => $targetSection?->title,
            ];
        }

        // KASUS B2: Soal Section ditarik ke posisi paling atas atau paling bawah Section-nya sendiri
        if ($isAtOwnSectionEdge) {
            $this->applyOrder($oldOrder);
            $sourceSection = AssessmentSection::find($sourceSectionId);
            $edgeSide = ($newPos === $sectionPositions->first()) ? 'top' : 'bottom';
            $posisiLabel = $edgeSide === 'top' ? 'paling atas' : 'paling bawah';

            return [
                'type' => 'section_edge',
                'edge_side' => $edgeSide,
                'description' => "Anda memindahkan soal ke posisi {$posisiLabel} Section \"{$sourceSection?->title}\". Apakah soal ini tetap di dalam section atau dikeluarkan menjadi Standalone?",
                'raw_order' => $order,
                'old_order' => $oldOrder,
                'move_id' => $moveId,
                'source_section_id' => $sourceSectionId,
                'source_section_title' => $sourceSection?->title,
                'target_section_id' => null,
                'target_section_title' => null,
            ];
        }

        // KASUS C: Langsung simpan tanpa konfirmasi
        $finalOrder = $this->buildBlockIntactOrder($order, $oldOrder, $moveId, $sourceSectionId, $questionMap);
        if ($finalOrder !== $order) {
            $this->applyOrder($finalOrder);
        }

        return null;
    }

    /**
     * Eksekusi pilihan guru dari modal konfirmasi.
     */
    public function resolvePendingMove(array $move, string $choice): void
    {
        $rawOrder = $move['raw_order'];
        $oldOrder = $move['old_order'];
        $moveId = $move['move_id'];
        $sourceSectionId = $move['source_section_id'];
        $targetSectionId = $move['target_section_id'];

        $questionMap = AssessmentQuestion::whereIn('id', $rawOrder)
            ->get(['id', 'assessment_section_id'])
            ->keyBy('id');

        DB::transaction(function () use ($choice, $rawOrder, $oldOrder, $moveId, $sourceSectionId, $targetSectionId, $questionMap): void {
            if (in_array($choice, ['insert_into_section', 'detach_single', 'detach_at_edge', 'keep_in_section_edge'], true)) {
                $newSectionId = match ($choice) {
                    'insert_into_section', 'detach_single' => $targetSectionId,
                    'detach_at_edge' => null,
                    'keep_in_section_edge' => $sourceSectionId,
                };

                AssessmentQuestion::where('id', $moveId)
                    ->update(['assessment_section_id' => $newSectionId]);

                $this->updateOrderNumbers($rawOrder);

                return;
            }

            $finalOrder = $this->buildBlockIntactOrder($rawOrder, $oldOrder, $moveId, $sourceSectionId, $questionMap);
            $this->updateOrderNumbers($finalOrder);
        });
    }

    public function applyOrder(array $orderedIds): void
    {
        DB::transaction(fn () => $this->updateOrderNumbers($orderedIds));
    }

    protected function updateOrderNumbers(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $questionId) {
            AssessmentQuestion::where('id', $questionId)
                ->update(['order_num' => $index + 1]);
        }
    }

    protected function detectDraggedQuestionId(array $order, array $oldOrder): ?int
    {
        $moveId = null;
        $maxShift = 0;

        foreach ($order as $newIndex => $id) {
            $oldIndex = array_search($id, $oldOrder, true);
            if ($oldIndex === false) {
                continue;
            }

            $shift = abs($newIndex - $oldIndex);
            if ($shift > $maxShift) {
                $maxShift = $shift;
                $moveId = $id;
            }
        }

        return $moveId;
    }

    protected function detectDroppedInsideSection(array $order, int $newPos, Collection $questionMap): ?int
    {
        $prevId = $newPos > 0 ? $order[$newPos - 1] : null;
        $nextId = $newPos < count($order) - 1 ? $order[$newPos + 1] : null;

        $prevSectionId = $prevId ? ($questionMap[$prevId]->assessment_section_id ?? null) : null;
        $nextSectionId = $nextId ? ($questionMap[$nextId]->assessment_section_id ?? null) : null;

        return ($prevSectionId !== null && $prevSectionId === $nextSectionId)
            ? $prevSectionId
            : null;
    }

    protected function buildBlockIntactOrder(array $order, array $oldOrder, int $moveId, ?int $moveSectionId, Collection $questionMap): array
    {
        $finalOrder = [];
        $processedSections = [];

        foreach ($order as $id) {
            $sectionId = $questionMap[$id]->assessment_section_id ?? null;

            if ($sectionId === null) {
                $finalOrder[] = $id;
                continue;
            }

            if (in_array($sectionId, $processedSections, true)) {
                continue;
            }

            $positionsInNewOrder = collect($order)
                ->keys()
                ->filter(fn ($idx) => ($questionMap[$order[$idx]]->assessment_section_id ?? null) === $sectionId)
                ->values();

            $isContiguous = $positionsInNewOrder->count() <= 1
                || ($positionsInNewOrder->last() - $positionsInNewOrder->first() + 1) === $positionsInNewOrder->count();

            $sourceOrder = $isContiguous ? $order : $oldOrder;

            $sectionMembers = collect($sourceOrder)
                ->filter(fn ($qId) => ($questionMap[$qId]->assessment_section_id ?? null) === $sectionId)
                ->values()
                ->all();

            if ($sectionId === $moveSectionId) {
                if ($id === $moveId) {
                    array_push($finalOrder, ...$sectionMembers);
                    $processedSections[] = $sectionId;
                }
                continue;
            }

            array_push($finalOrder, ...$sectionMembers);
            $processedSections[] = $sectionId;
        }

        return $finalOrder;
    }
}