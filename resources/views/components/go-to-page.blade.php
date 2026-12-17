@php
    $paginator = $records;
    $currentPage = $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator ? $paginator->currentPage() : 1;
    $lastPage = $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator ? $paginator->lastPage() : 1;
@endphp

@if ($lastPage > 1)
    <div
        wire:key="pagination-goto-{{ $currentPage }}"
        x-data
        class="flex items-center justify-between gap-2 border-b border-gray-200 px-4 py-2.5 dark:border-white/10"
    >
        {{-- Tombol Previous --}}
        <button
            type="button"
            x-on:click="$wire.jumpToPage({{ max(1, $currentPage - 1) }})"
            @disabled($currentPage <= 1)
            class="inline-flex h-8 items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/20 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5"
        >
            &larr; Prev
        </button>

        {{-- Input Go to Page --}}
        <div class="flex items-center gap-2">
            <label for="goto-page-input" class="text-xs font-medium text-gray-600 dark:text-gray-300">
                Soal:
            </label>

            <input
                x-ref="pageInput"
                id="goto-page-input"
                type="number"
                min="1"
                max="{{ $lastPage }}"
                value="{{ $currentPage }}"
                x-on:keydown.enter.prevent="$wire.jumpToPage($refs.pageInput.value)"
                class="h-8 w-16 rounded-lg border-gray-300 bg-white px-2 text-center text-xs font-medium text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/20 dark:bg-gray-900 dark:text-white"
            />

            <span class="text-xs text-gray-500 dark:text-gray-400">
                / {{ $lastPage }}
            </span>

            <button
                type="button"
                x-on:click="$wire.jumpToPage($refs.pageInput.value)"
                class="inline-flex h-8 items-center rounded-lg bg-primary-600 px-3 text-xs font-semibold text-white shadow-sm hover:bg-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500"
            >
                Go
            </button>
        </div>

        {{-- Tombol Next --}}
        <button
            type="button"
            x-on:click="$wire.jumpToPage({{ min($lastPage, $currentPage + 1) }})"
            @disabled($currentPage >= $lastPage)
            class="inline-flex h-8 items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/20 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5"
        >
            Next &rarr;
        </button>
    </div>
@endif
