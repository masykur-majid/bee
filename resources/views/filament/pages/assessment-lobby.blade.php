<x-filament-panels::page>
    @if (! $this->studentId || ! $this->classGroupId)
        <div class="border-[1.5px] border-[#183153] bg-rose-100 p-6 text-[#183153] dark:border-rose-500 dark:bg-rose-950/60 dark:text-rose-200">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center border-[1.5px] border-[#183153] bg-rose-500 text-white dark:border-rose-400">
                    <x-heroicon-o-exclamation-triangle class="h-6 w-6" />
                </div>
                <div>
                    <h3 class="text-base font-extrabold uppercase tracking-wide">Inactive Student Profile</h3>
                    <p class="mt-1 text-sm font-medium">
                        Your account is not yet linked to an active student profile or class placement. Please contact your school administrator.
                    </p>
                </div>
            </div>
        </div>
    @elseif ($this->assessments->isEmpty())
        <div class="border-[1.5px] border-[#183153] bg-white p-12 text-center dark:border-slate-500 dark:bg-[#162032]">
            <div class="mx-auto flex h-14 w-14 items-center justify-center border-[1.5px] border-[#183153] bg-[#ffd43b] text-[#183153]">
                <x-heroicon-o-clipboard-document-list class="h-8 w-8" />
            </div>
            <h3 class="mt-4 text-lg font-extrabold text-[#183153] dark:text-white">No Assessments Available</h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                There are currently no active assessments assigned to your class.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->assessments as $assessment)
                @php
                    $completion = $assessment->student_completion;
                    $statusEnum = $completion?->status instanceof \BackedEnum
                        ? $completion->status
                        : ($completion?->status ? \App\Enums\AssessmentStatus::tryFrom($completion->status) : null);
                @endphp

                <div
                    wire:key="lobby-assessment-{{ $assessment->id }}"
                    class="flex flex-col justify-between border-[1.5px] border-[#183153] border-t-4 bg-white p-5 transition hover:bg-amber-50/40 dark:border-slate-500 dark:border-t-[#ffd43b] dark:bg-[#162032] dark:hover:bg-slate-800/70"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex items-center border border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                                {{ $assessment->school_subject ?? 'General' }}
                            </span>

                            @if ($assessment->is_completed)
                                <span class="inline-flex items-center border border-[#183153] bg-[#51cf66] px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#183153]">
                                    {{ $statusEnum?->getLabel() ?? 'Completed' }}
                                </span>
                            @elseif ($assessment->is_in_progress)
                                <span class="inline-flex items-center border border-[#183153] bg-amber-200 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#183153]">
                                    In Progress
                                </span>
                            @elseif ($assessment->is_upcoming)
                                <span class="inline-flex items-center border border-[#183153] bg-sky-200 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#183153]">
                                    Upcoming
                                </span>
                            @elseif ($assessment->is_expired)
                                <span class="inline-flex items-center border border-[#183153] bg-[#ff6b6b] px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#183153]">
                                    Expired
                                </span>
                            @else
                                <span class="inline-flex items-center border border-[#183153] bg-slate-100 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#183153] dark:border-slate-500 dark:bg-slate-800 dark:text-slate-200">
                                    Not Started
                                </span>
                            @endif
                        </div>

                        <h3 class="mt-3.5 text-lg font-extrabold text-[#183153] dark:text-white">
                            {{ $assessment->title }}
                        </h3>

                        @if (filled($assessment->description))
                            <p class="mt-1.5 line-clamp-2 text-sm text-slate-600 dark:text-slate-300">
                                {{ $assessment->description }}
                            </p>
                        @endif

                        <dl class="mt-4 space-y-2 border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5 text-xs text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <div class="flex items-center justify-between">
                                <dt class="font-bold text-[#183153] dark:text-slate-200">Duration:</dt>
                                <dd class="font-semibold">{{ $assessment->duration_minutes }} {{ Str::plural('Minute', (int) $assessment->duration_minutes) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="font-bold text-[#183153] dark:text-slate-200">Total Questions:</dt>
                                <dd class="font-semibold">{{ $assessment->questions_count }} {{ Str::plural('Question', (int) $assessment->questions_count) }}</dd>
                            </div>
                            @if ($assessment->starts_at)
                                <div class="flex items-center justify-between">
                                    <dt class="font-bold text-[#183153] dark:text-slate-200">Starts At:</dt>
                                    <dd class="font-semibold">{{ $assessment->starts_at->format('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                            @if ($assessment->ends_at)
                                <div class="flex items-center justify-between">
                                    <dt class="font-bold text-[#183153] dark:text-slate-200">Deadline:</dt>
                                    <dd class="font-semibold">{{ $assessment->ends_at->format('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                            @if ($assessment->is_completed && $completion?->final_score !== null)
                                <div class="flex items-center justify-between border-t-[1.5px] border-[#183153] pt-2 text-sm font-extrabold text-emerald-700 dark:border-slate-600 dark:text-emerald-400">
                                    <dt>Final Score:</dt>
                                    <dd>{{ number_format((float) $completion->final_score, 2) }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div class="mt-5">
                        @if ($assessment->can_enter)
                            <x-filament::button
                                wire:click="enterAssessmentRoom({{ $assessment->id }})"
                                wire:loading.attr="disabled"
                                wire:target="enterAssessmentRoom({{ $assessment->id }})"
                                color="{{ $assessment->is_in_progress ? 'warning' : 'primary' }}"
                                class="w-full"
                            >
                                <span wire:loading.remove wire:target="enterAssessmentRoom({{ $assessment->id }})">
                                    {{ $assessment->is_in_progress ? 'Resume Assessment' : 'Start Assessment' }}
                                </span>
                                <span wire:loading wire:target="enterAssessmentRoom({{ $assessment->id }})">
                                    Preparing Room...
                                </span>
                            </x-filament::button>
                        @elseif ($assessment->is_completed)
                            <x-filament::button color="gray" disabled class="w-full">
                                Completed
                            </x-filament::button>
                        @elseif ($assessment->is_upcoming)
                            <x-filament::button color="gray" disabled class="w-full">
                                Not Started
                            </x-filament::button>
                        @else
                            <x-filament::button color="danger" disabled class="w-full">
                                Time's Up
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>