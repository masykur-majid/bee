<x-filament-panels::page>
    @php
        $cards = $this->assessmentCards;
    @endphp

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap items-center gap-2 mb-6">
        @foreach ([
            'all' => 'All Assessments',
            'todo' => 'To Do',
            'completed' => 'Completed',
            'expired' => 'Closed',
        ] as $key => $label)
            <button
                type="button"
                wire:click="setFilter('{{ $key }}')"
                @class([
                    'px-4 py-2 rounded-xl text-sm font-medium transition',
                    'bg-primary-600 text-white shadow-sm' => $this->filter === $key,
                    'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800' => $this->filter !== $key,
                ])
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Assessment Cards Grid --}}
    @if ($cards->isEmpty())
        <div class="bg-white dark:bg-gray-900 rounded-2xl p-10 text-center ring-1 ring-gray-200 dark:ring-gray-800">
            <x-heroicon-o-clipboard-document-check class="w-12 h-12 mx-auto text-gray-400 mb-3" />
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">No assessments found</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                There are no assessments matching this filter right now.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($cards as $card)
                <div class="bg-white dark:bg-gray-900 rounded-2xl p-5 ring-1 ring-gray-200 dark:ring-gray-800 shadow-sm flex flex-col justify-between transition hover:shadow-md">
                    <div>
                        {{-- Header: Status Badge & Duration --}}
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <x-filament::badge :color="$card['badge_color']">
                                {{ $card['status_label'] }}
                            </x-filament::badge>

                            <span class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                <x-heroicon-m-clock class="w-4 h-4" />
                                {{ $card['duration_minutes'] }} min
                            </span>
                        </div>

                        {{-- Title & Description --}}
                        <h3 class="text-base font-bold text-gray-900 dark:text-white line-clamp-2">
                            {{ $card['title'] }}
                        </h3>

                        @if ($card['description'])
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5 line-clamp-2">
                                {{ $card['description'] }}
                            </p>
                        @endif

                        {{-- Meta Info --}}
                        <div class="mt-4 space-y-1.5 text-xs text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-2">
                                <x-heroicon-m-document-text class="w-4 h-4 text-gray-400 shrink-0" />
                                <span>{{ $card['questions_count'] }} Questions &bull; {{ $card['total_points'] }} Points</span>
                            </div>

                            @if ($card['ends_at'])
                                <div class="flex items-center gap-2">
                                    <x-heroicon-m-calendar class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span>Due: {{ $card['ends_at'] }}</span>
                                </div>
                            @elseif ($card['starts_at'])
                                <div class="flex items-center gap-2">
                                    <x-heroicon-m-calendar class="w-4 h-4 text-gray-400 shrink-0" />
                                    <span>Opens: {{ $card['starts_at'] }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Footer Action Button (Dynamic by Status) --}}
                    <div class="mt-5 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3">
                        @if ($card['is_completed'])
                            <div class="text-sm font-medium text-gray-600 dark:text-gray-300">
                                Score:
                                <span class="font-bold text-success-600 dark:text-success-400">
                                    {{ $card['score'] ?? 0 }} / {{ $card['total_points'] }}
                                </span>
                            </div>

                            <x-filament::button
                                color="success"
                                outlined
                                size="sm"
                                icon="heroicon-m-check-circle"
                                disabled
                            >
                                Completed
                            </x-filament::button>
                        @elseif ($card['status'] === 'in_progress')
                            <span class="text-xs font-medium text-warning-600 dark:text-warning-400">
                                In progress
                            </span>

                            <x-filament::button
                                tag="a"
                                :href="$card['take_url']"
                                color="warning"
                                size="sm"
                                icon="heroicon-m-play"
                            >
                                Continue
                            </x-filament::button>
                        @elseif ($card['can_take'])
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                Ready to start
                            </span>

                            <x-filament::button
                                tag="a"
                                :href="$card['take_url']"
                                color="primary"
                                size="sm"
                                icon="heroicon-m-arrow-right"
                                icon-position="after"
                            >
                                Start Assessment
                            </x-filament::button>
                        @else
                            <span class="text-xs text-gray-400 dark:text-gray-500">
                                {{ $card['status'] === 'upcoming' ? 'Not yet open' : 'Submission closed' }}
                            </span>

                            <x-filament::button
                                color="gray"
                                size="sm"
                                disabled
                            >
                                {{ $card['status_label'] }}
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>