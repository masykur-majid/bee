@php
    $paginator = $records;
    $currentPage = $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator ? $paginator->currentPage() : 1;
    $lastPage = $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator ? $paginator->lastPage() : 1;
@endphp

@if ($lastPage > 1)
    <div
        wire:key="pagination-goto-{{ $currentPage }}"
        x-data
        class="flex items-center justify-end gap-2 border-b border-gray-200 px-4 py-2.5 dark:border-white/10"
    >
        <label for="goto-page-input" class="text-xs font-medium text-gray-600 dark:text-gray-300">
            Jump to question number:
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

      

        <button
            type="button"
            x-on:click="$wire.jumpToPage($refs.pageInput.value)"
            wire:loading.attr="disabled"
            wire:target="jumpToPage"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary-600 px-3 text-xs font-semibold text-black shadow-sm hover:bg-primary-500 disabled:opacity-60 focus:outline-none focus:ring-2 focus:ring-primary-500"
        >
            <span wire:loading.remove wire:target="jumpToPage">Go</span>
            <span wire:loading wire:target="jumpToPage">...</span>
        </button>
    </div>
@endif