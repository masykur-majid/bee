<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($this->assessments as $item)
            <x-filament::section>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold">{{ $item->title }}</h3>
                        <p class="text-sm text-gray-500 mt-1">{{ $item->description }}</p>
                        <p class="text-xs text-gray-400 mt-2">Total: {{ $item->questions_count }} soal</p>
                    </div>
                     @if (in_array($item->id, $this->completedAssessmentIds))
                        <span class="inline-flex items-center gap-1 rounded-full bg-success-100 px-3 py-1 text-xs font-semibold text-success-700 dark:bg-success-900/30 dark:text-success-400">
                            ✓ Sudah Dikerjakan
                        </span>
                    @else
                        <a href="{{ route('assessments.show', $item) }}" class="fi-btn fi-btn-size-sm fi-color-primary ...">
                            Mulai Ujian
                        </a>
                    @endif
                </div>
            </x-filament::section>
        @empty
            <p class="text-sm text-gray-500">Belum ada penilaian yang aktif saat ini.</p>
        @endforelse
    </div>
</x-filament-panels::page>