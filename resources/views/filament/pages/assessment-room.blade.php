<x-filament-panels::page>
    {{-- Warning if JavaScript is disabled --}}
    <noscript>
        <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950 p-6 text-center text-white">
            <div class="max-w-md space-y-3 rounded-2xl border-2 border-rose-500 bg-slate-900 p-8 shadow-[0_4px_0_#f43f5e]">
                <h2 class="text-xl font-bold text-rose-400">JavaScript Must Be Enabled</h2>
                <p class="text-sm text-slate-300">
                    Your browser has JavaScript disabled. Please enable JavaScript and reload the page to continue the assessment.
                </p>
            </div>
        </div>
    </noscript>

    @php
        $questions = $this->record?->questions ?? collect();
        $totalQuestions = $questions->count();
        $activeQuestion = $questions->get($this->currentIndex);
        $maxWarnings = max(1, $this->maxViolations - 1);

        // Calculate unanswered questions
        $unansweredItems = [];
        foreach ($questions as $idx => $q) {
            if (! filled($this->answers[$q->id] ?? null)) {
                $unansweredItems[] = [
                    'index' => $idx,
                    'number' => $idx + 1,
                ];
            }
        }
        $unansweredCount = count($unansweredItems);
        $firstUnansweredIndex = $unansweredItems[0]['index'] ?? null;
    @endphp

    <div
        translate="no"
        x-data="assessmentRoomController({
            remainingSeconds: @js($this->remainingSeconds),
            violationCount: @js($this->violationCount),
            maxViolations: @js($this->maxViolations),
            requiresMic: @js($this->hasAudioQuestions),
        })"
        x-init="init()"
        x-on:stop-all-audio.window="stopAllAudio()"
        x-on:contextmenu.prevent
        x-on:copy.prevent
        x-on:cut.prevent
        x-on:paste.prevent
        x-on:selectstart.prevent
        class="notranslate select-none space-y-6"
    >
        {{-- Warning Banner if Microphone is Denied / Blocked --}}
        <template x-if="requiresMic && (micStatus === 'denied' || micStatus === 'unsupported')">
            <div class="rounded-xl border-2 border-[#183153] bg-amber-100 p-4 text-[#183153] shadow-[0_4px_0_#183153] dark:border-[#ffd43b] dark:bg-slate-900 dark:text-amber-200 dark:shadow-[0_4px_0_#ffd43b]">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-bold">Microphone Permission Required for This Assessment</p>
                        <p class="text-sm" x-text="micErrorMessage"></p>
                    </div>
                    <button
                        type="button"
                        x-on:click="requestMicPermission(true)"
                        class="shrink-0 rounded-lg border-2 border-[#183153] bg-[#ffd43b] px-4 py-2 text-sm font-bold text-[#183153] shadow-[0_3px_0_#183153] transition hover:bg-[#ffe066] active:translate-y-0.5 active:shadow-[0_1px_0_#183153]"
                    >
                        Allow Microphone
                    </button>
                </div>
            </div>
        </template>

        {{-- Mandatory Fullscreen Gate Overlay --}}
        <div
            x-show="!isFullscreen"
            x-cloak
            class="fixed inset-0 z-[9990] flex items-center justify-center bg-slate-950/90 p-6 backdrop-blur-md"
        >
            <div class="w-full max-w-lg rounded-2xl border-2 border-[#183153] bg-[#f3f4f6] p-8 text-center text-[#183153] shadow-[0_6px_0_#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:text-white dark:shadow-[0_6px_0_#ffd43b]">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full border-2 border-[#183153] bg-[#ffd43b] text-[#183153] shadow-[0_3px_0_#183153]">
                    <x-heroicon-o-arrows-pointing-out class="h-7 w-7" />
                </div>
                <h2 class="text-xl font-extrabold">Fullscreen Mode Required</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    This assessment must be taken in fullscreen mode. Do not exit fullscreen or switch tabs/applications during the assessment (maximum warnings: <strong class="text-[#183153] dark:text-[#ffd43b]">{{ $maxWarnings }} {{ Str::plural('time', $maxWarnings) }}</strong>).
                </p>
                <div class="mt-6">
                    <button
                        type="button"
                        x-on:click="enterFullscreen()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-[#183153] bg-[#ffd43b] px-5 py-3 text-sm font-bold text-[#183153] shadow-[0_4px_0_#183153] transition hover:bg-[#ffe066] active:translate-y-0.5 active:shadow-[0_1px_0_#183153]"
                    >
                        <x-heroicon-o-arrows-pointing-out class="h-5 w-5" />
                        <span>Enable Fullscreen & Continue Assessment</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Unanswered Questions Reminder Modal (Before Final Submit) --}}
        <div
            x-show="showUnansweredModal"
            x-cloak
            class="fixed inset-0 z-[9980] flex items-center justify-center bg-slate-950/80 p-6 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-2xl border-2 border-[#183153] bg-[#f3f4f6] p-6 text-[#183153] shadow-[0_6px_0_#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:text-white dark:shadow-[0_6px_0_#ffd43b]">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border-2 border-[#183153] bg-[#ffd43b] text-[#183153] shadow-[0_3px_0_#183153]">
                        <x-heroicon-o-exclamation-circle class="h-6 w-6" />
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold">Unanswered Questions Remaining</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            You still have <strong class="text-rose-600 dark:text-amber-300">{{ $unansweredCount }} {{ Str::plural('question', $unansweredCount) }}</strong> unanswered. Are you sure you want to submit now?
                        </p>
                    </div>
                </div>

                @if ($unansweredCount > 0)
                    <div class="mt-4 rounded-xl border-2 border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Click a question number to answer:
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($unansweredItems as $item)
                                <button
                                    type="button"
                                    x-on:click="showUnansweredModal = false"
                                    wire:click="goToQuestion({{ $item['index'] }})"
                                    class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border-2 border-[#183153] bg-amber-100 px-2 text-xs font-extrabold text-[#183153] transition hover:bg-[#ffd43b] dark:border-[#ffd43b] dark:bg-slate-800 dark:text-[#ffd43b]"
                                >
                                    #{{ $item['number'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    @if ($firstUnansweredIndex !== null)
                        <button
                            type="button"
                            x-on:click="showUnansweredModal = false"
                            wire:click="goToQuestion({{ $firstUnansweredIndex }})"
                            class="inline-flex items-center justify-center rounded-lg border-2 border-[#183153] bg-[#ffd43b] px-4 py-2 text-sm font-bold text-[#183153] shadow-[0_3px_0_#183153] transition hover:bg-[#ffe066] active:translate-y-0.5 active:shadow-[0_1px_0_#183153]"
                        >
                            Review Unanswered
                        </button>
                    @endif

                    <button
                        type="button"
                        x-on:click="showUnansweredModal = false"
                        wire:click="mountAction('submit')"
                        class="inline-flex items-center justify-center rounded-lg border-2 border-[#183153] bg-white px-4 py-2 text-sm font-bold text-[#183153] shadow-[0_3px_0_#183153] transition hover:bg-slate-100 active:translate-y-0.5 active:shadow-[0_1px_0_#183153] dark:border-slate-500 dark:bg-slate-800 dark:text-slate-200"
                    >
                        Submit Anyway
                    </button>
                </div>
            </div>
        </div>

        {{-- Top Status Bar: Timer, Tab Violation, Unanswered Counter & Upload Indicator --}}
        <div class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-4 rounded-xl border-2 border-[#183153] bg-[#f3f4f6]/95 px-5 py-3.5 shadow-[0_4px_0_#183153] backdrop-blur dark:border-[#ffd43b] dark:bg-[#162032]/95 dark:shadow-[0_4px_0_#ffd43b]">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-2 rounded-lg border-2 border-[#183153] bg-white px-3 py-1.5 font-mono text-base font-extrabold dark:border-slate-600 dark:bg-slate-900"
                     :class="seconds <= 60 ? 'text-rose-600 animate-pulse border-rose-600' : 'text-[#183153] dark:text-[#ffd43b]'">
                    <x-heroicon-o-clock class="h-5 w-5" />
                    <span x-text="formattedTime"></span>
                </div>

                <div class="text-xs font-medium text-slate-600 dark:text-slate-300">
                    Tab Switch Warnings:
                    <span class="font-bold" :class="violations > 0 ? 'text-rose-600' : 'text-[#183153] dark:text-white'">
                        {{ min($this->violationCount, $maxWarnings) }} / {{ $maxWarnings }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <template x-if="isAnyUploading()">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-bold text-[#183153]">
                        <x-filament::loading-indicator class="h-3.5 w-3.5" />
                        Uploading audio recording...
                    </span>
                </template>

                @if ($unansweredCount > 0 && $firstUnansweredIndex !== null)
                    <button
                        type="button"
                        wire:click="goToQuestion({{ $firstUnansweredIndex }})"
                        :disabled="isRecording || isAnyUploading()"
                        title="Jump to first unanswered question"
                        class="inline-flex items-center gap-1.5 rounded-lg border-2 border-[#183153] bg-amber-100 px-3 py-1 text-xs font-extrabold text-[#183153] transition hover:bg-[#ffd43b] disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#ffd43b] dark:bg-amber-950/60 dark:text-[#ffd43b]"
                    >
                        <x-heroicon-o-exclamation-circle class="h-4 w-4 text-rose-600 dark:text-[#ffd43b]" />
                        <span>{{ $unansweredCount }} Unanswered</span>
                    </button>
                @else
                    <span class="inline-flex items-center gap-1 rounded-lg border border-emerald-600 bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950 dark:text-emerald-300">
                        <x-heroicon-o-check-circle class="h-4 w-4" />
                        All Answered
                    </span>
                @endif

                <span class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-[#183153] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    Question {{ $this->currentIndex + 1 }} of {{ $totalQuestions }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            {{-- Question Navigator Sidebar --}}
            <div class="rounded-xl border-2 border-[#183153] bg-[#f3f4f6] p-4 shadow-[0_4px_0_#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:shadow-[0_4px_0_#ffd43b] lg:col-span-1">
                <div class="mb-3 flex items-center justify-between">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                        Question Navigator
                    </h4>
                    <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                        {{ $totalQuestions - $unansweredCount }}/{{ $totalQuestions }} Done
                    </span>
                </div>

                <div class="grid grid-cols-5 gap-2">
                    @foreach ($questions as $idx => $q)
                        @php
                            $isCurrent = $idx === $this->currentIndex;
                            $isAnswered = filled($this->answers[$q->id] ?? null);
                        @endphp
                        <button
                            type="button"
                            wire:key="nav-q-{{ $q->id }}"
                            wire:click="goToQuestion({{ $idx }})"
                            :disabled="isRecording || isAnyUploading()"
                            class="relative flex h-9 w-full items-center justify-center rounded-lg border-2 text-xs font-extrabold transition disabled:cursor-not-allowed disabled:opacity-50
                                {{ $isCurrent
                                    ? 'border-[#183153] bg-[#ffd43b] text-[#183153] shadow-[0_2px_0_#183153] dark:border-slate-950'
                                    : ($isAnswered
                                        ? 'border-[#183153] bg-emerald-200 text-[#183153] hover:bg-emerald-300 dark:border-emerald-500 dark:bg-emerald-950 dark:text-emerald-300'
                                        : 'border-slate-300 bg-white text-slate-700 hover:border-[#183153] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300') }}"
                        >
                            {{ $idx + 1 }}
                            @if (! $isAnswered && ! $isCurrent)
                                <span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full border border-[#183153] bg-rose-500" title="Unanswered"></span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Unanswered Reminder Callout inside Navigator
                @if ($unansweredCount > 0 && $firstUnansweredIndex !== null)
                    <div class="mt-4 rounded-xl border-2 border-[#183153] bg-amber-100 p-3 text-xs text-[#183153] dark:border-[#ffd43b] dark:bg-slate-900 dark:text-amber-200">
                        <p class="font-bold">
                            {{ $unansweredCount }} {{ Str::plural('question', $unansweredCount) }} still unanswered.
                        </p>
                        <button
                            type="button"
                            wire:click="goToQuestion({{ $firstUnansweredIndex }})"
                            :disabled="isRecording || isAnyUploading()"
                            class="mt-2 inline-flex w-full items-center justify-center gap-1 rounded-lg border-2 border-[#183153] bg-[#ffd43b] px-2.5 py-1.5 text-xs font-extrabold text-[#183153] shadow-[0_2px_0_#183153] transition hover:bg-[#ffe066] active:translate-y-0.5 disabled:opacity-50"
                        >
                            Go to Question #{{ $firstUnansweredIndex + 1 }}
                        </button>
                    </div>
                @endif --}}
            </div>

            {{-- Active Question Area --}}
            <div class="rounded-xl border-2 border-[#183153] bg-[#f3f4f6] p-6 shadow-[0_4px_0_#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:shadow-[0_4px_0_#ffd43b] lg:col-span-3">
                @if ($activeQuestion)
                    @php
                        $qId = $activeQuestion->id;
                        $typeValue = $activeQuestion->type instanceof \BackedEnum
                            ? $activeQuestion->type->value
                            : (string) $activeQuestion->type;
                        $used = $this->attemptsUsed[$qId] ?? 0;
                        $maxAttempts = (int) ($activeQuestion->max_attempts ?? 3);
                        $maxDuration = (int) ($activeQuestion->max_duration_seconds ?? 30);
                    @endphp

                    <div wire:key="question-panel-{{ $qId }}" class="space-y-5">
                        <div class="flex items-center justify-between border-b-2 border-slate-200 pb-3 dark:border-slate-700">
                            <span class="inline-flex items-center rounded-md border border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-xs font-extrabold text-[#183153]">
                                Question #{{ $this->currentIndex + 1 }}
                            </span>
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-400">
                                Weight: {{ number_format((float) $activeQuestion->max_score, 0) }} {{ Str::plural('Point', (int) $activeQuestion->max_score) }}
                            </span>
                        </div>

                        {{-- Question Prompt --}}
                        <div class="prose max-w-none rounded-xl border-2 border-slate-200 bg-white p-4 text-[#183153] dark:prose-invert dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            {!! str($activeQuestion->prompt ?? '')->sanitizeHtml() !!}
                        </div>

                        {{-- Optional Prompt Audio --}}
                        @if (filled($activeQuestion->audio_url))
                            <div class="rounded-xl border-2 border-slate-300 bg-white p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                <p class="mb-1.5 text-xs font-bold text-[#183153] dark:text-slate-300">Question Audio:</p>
                                <audio
                                    controls
                                    controlsList="nodownload"
                                    class="w-full"
                                    src="{{ $activeQuestion->audio_url }}"
                                ></audio>
                            </div>
                        @endif

                        {{-- Answer Input by Question Type --}}
                        @if ($typeValue === 'multiple_choice' && is_array($activeQuestion->options))
                            <div class="space-y-2.5 pt-2">
                                @foreach ($activeQuestion->options as $optKey => $optLabel)
                                    @php
                                        if (is_array($optLabel)) {
                                            $optionValue = (string) ($optLabel['value'] ?? $optLabel['key'] ?? $optLabel['option'] ?? $optKey);
                                            $optionText = $optLabel['label'] ?? $optLabel['text'] ?? $optLabel['option_text'] ?? $optLabel['answer'] ?? $optionValue;
                                        } else {
                                            $optionValue = (string) $optKey;
                                            $optionText = (string) $optLabel;
                                        }
                                        $selected = (string) ($this->answers[$qId] ?? '') === $optionValue;
                                    @endphp
                                    <label
                                        wire:key="opt-{{ $qId }}-{{ $optionValue }}"
                                        class="flex cursor-pointer items-center gap-3 rounded-xl border-2 p-3.5 transition
                                            {{ $selected
                                                ? 'border-[#183153] bg-amber-100 shadow-[0_3px_0_#183153] dark:border-[#ffd43b] dark:bg-amber-950/50 dark:shadow-[0_3px_0_#ffd43b]'
                                                : 'border-slate-300 bg-white hover:border-[#183153] dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-500' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="question_{{ $qId }}"
                                            value="{{ $optionValue }}"
                                            wire:click="saveTextAnswer({{ $qId }}, @js($optionValue))"
                                            @checked($selected)
                                            class="h-4 w-4 border-2 border-[#183153] text-amber-500 focus:ring-amber-400"
                                        />
                                        <span class="text-sm font-medium text-[#183153] dark:text-slate-100">{!! str($optionText)->sanitizeHtml() !!}</span>
                                    </label>
                                @endforeach
                            </div>
                        @elseif (in_array($typeValue, ['audio', 'speaking'], true))
                            {{-- Isolated Audio Recorder per Question --}}
                            <div class="space-y-4 rounded-xl border-2 border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#183153] dark:text-slate-300">
                                        Recording Attempts: {{ $used }} / {{ $maxAttempts }} (Max. {{ $maxDuration }} seconds)
                                    </span>

                                    <template x-if="isRecording && recordingQuestionId === {{ $qId }}">
                                        <span class="inline-flex items-center gap-1.5 font-mono text-xs font-extrabold text-rose-600">
                                            <span class="h-2.5 w-2.5 rounded-full bg-rose-600 animate-ping"></span>
                                            Recording: <span x-text="recordElapsed + 's'"></span> / {{ $maxDuration }}s
                                        </span>
                                    </template>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        x-show="!(isRecording && recordingQuestionId === {{ $qId }})"
                                        x-on:click="startRecording({{ $qId }}, {{ $maxDuration }})"
                                        :disabled="isRecording || uploadingQuestions[{{ $qId }}] || {{ $used >= $maxAttempts ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2 rounded-lg border-2 border-[#183153] bg-[#ff6b6b] px-4 py-2 text-sm font-bold text-[#183153] shadow-[0_3px_0_#183153] transition hover:bg-[#ff8787] active:translate-y-0.5 active:shadow-[0_1px_0_#183153] disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <x-heroicon-o-microphone class="h-4 w-4" />
                                        <span>{{ $used >= $maxAttempts ? 'Attempt Limit Reached' : 'Start Recording' }}</span>
                                    </button>

                                    <button
                                        type="button"
                                        x-show="isRecording && recordingQuestionId === {{ $qId }}"
                                        x-on:click="stopRecording()"
                                        class="inline-flex items-center gap-2 rounded-lg border-2 border-[#183153] bg-[#183153] px-4 py-2 text-sm font-bold text-[#ffd43b] shadow-[0_3px_0_#000000] transition hover:bg-slate-800 active:translate-y-0.5"
                                    >
                                        <x-heroicon-o-stop class="h-4 w-4" />
                                        <span>Stop & Save Recording</span>
                                    </button>

                                    <span
                                        x-show="uploadingQuestions[{{ $qId }}]"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600"
                                    >
                                        <x-filament::loading-indicator class="h-4 w-4" />
                                        Saving audio to server...
                                    </span>
                                </div>

                                @if (filled($this->recordingUrls[$qId] ?? null))
                                    <div class="pt-2">
                                        <p class="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                            Saved Recording:
                                        </p>
                                        <audio
                                            controls
                                            class="w-full"
                                            src="{{ $this->recordingUrls[$qId] }}"
                                        ></audio>
                                    </div>
                                @endif
                            </div>
                        @else
                            {{-- Essay / Short Answer --}}
                            <div class="pt-2">
                                <textarea
                                    rows="5"
                                    wire:model.blur="answers.{{ $qId }}"
                                    wire:change="saveTextAnswer({{ $qId }}, $event.target.value)"
                                    placeholder="Type your answer here..."
                                    class="select-text w-full rounded-xl border-2 border-[#183153] bg-white p-4 text-sm text-[#183153] focus:border-[#183153] focus:shadow-[0_3px_0_#ffd43b] focus:ring-0 dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                                ></textarea>
                            </div>
                        @endif

                        {{-- Prev / Next Navigation --}}
                        <div class="flex items-center justify-between border-t-2 border-slate-200 pt-4 dark:border-slate-700">
                            <x-filament::button
                                type="button"
                                color="gray"
                                wire:click="goToQuestion({{ $this->currentIndex - 1 }})"
                                :disabled="$this->currentIndex <= 0"
                                x-bind:disabled="isRecording || isAnyUploading()"
                            >
                                Previous
                            </x-filament::button>

                            @if ($this->currentIndex < $totalQuestions - 1)
                                <x-filament::button
                                    type="button"
                                    color="primary"
                                    wire:click="goToQuestion({{ $this->currentIndex + 1 }})"
                                    x-bind:disabled="isRecording || isAnyUploading()"
                                >
                                    Next
                                </x-filament::button>
                            @else
                                @if ($unansweredCount > 0)
                                    <x-filament::button
                                        type="button"
                                        color="warning"
                                        x-on:click="showUnansweredModal = true"
                                        x-bind:disabled="isRecording || isAnyUploading()"
                                    >
                                        Submit Assessment ({{ $unansweredCount }} Unanswered)
                                    </x-filament::button>
                                @else
                                    <x-filament::button
                                        type="button"
                                        color="success"
                                        wire:click="mountAction('submit')"
                                        x-bind:disabled="isRecording || isAnyUploading()"
                                    >
                                        Submit Assessment
                                    </x-filament::button>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @script
    <script>
        Alpine.data('assessmentRoomController', (config) => ({
            seconds: config.remainingSeconds,
            violations: config.violationCount,
            maxViolations: config.maxViolations,
            requiresMic: Boolean(config.requiresMic),
            timerInterval: null,
            isFullscreen: false,
            lastViolationAt: 0,
            showUnansweredModal: false,

            // Microphone Permission State
            micStatus: 'checking',
            micErrorMessage: '',
            hasPromptedMic: false,

            // Isolated Recording State
            mediaRecorder: null,
            audioChunks: [],
            isRecording: false,
            recordingQuestionId: null,
            recordElapsed: 0,
            recordTimer: null,
            uploadingQuestions: {},

            init() {
                this.startCountdown();
                this.syncFullscreenState();

                // Lock down translation at the root <html> & <head> level
                document.documentElement.setAttribute('translate', 'no');
                document.documentElement.classList.add('notranslate');
                if (!document.querySelector('meta[name="google"][content="notranslate"]')) {
                    const meta = document.createElement('meta');
                    meta.name = 'google';
                    meta.content = 'notranslate';
                    document.head.appendChild(meta);
                }

                // Block right-click across the entire window (including topbar, margins & overlays)
                window.addEventListener('contextmenu', (e) => {
                    e.preventDefault();
                    return false;
                }, { capture: true });

                // Block copy/cut/paste globally except inside essay inputs
                ['copy', 'cut', 'paste'].forEach((evt) => {
                    window.addEventListener(evt, (e) => {
                        if (e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'INPUT') {
                            e.preventDefault();
                        }
                    }, { capture: true });
                });

                // Prompt for microphone permission immediately when the assessment opens
                if (this.requiresMic) {
                    this.requestMicPermission();
                } else {
                    this.micStatus = 'granted';
                }

                // Monitor Fullscreen changes
                document.addEventListener('fullscreenchange', () => {
                    const wasFullscreen = this.isFullscreen;
                    this.syncFullscreenState();

                    if (wasFullscreen && !this.isFullscreen) {
                        this.triggerViolation('exit_fullscreen');
                    }
                });

                // Monitor tab switching / browser minimizing
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        this.triggerViolation('tab_switch');
                    }
                });

                // Block DevTools, View Source, Copy, and Print shortcuts
                document.addEventListener('keydown', (e) => {
                    const key = e.key.toLowerCase();
                    if (
                        e.key === 'F12' ||
                        ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
                        ((e.ctrlKey || e.metaKey) && ['u', 's', 'p'].includes(key))
                    ) {
                        e.preventDefault();
                        return false;
                    }
                });
            },

            async requestMicPermission(force = false) {
                if (!this.requiresMic) return;
                if (!force && this.hasPromptedMic && this.micStatus === 'granted') return;
                this.hasPromptedMic = true;

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.micStatus = 'unsupported';
                    this.micErrorMessage = 'Your browser does not support audio recording. Please use the latest version of Chrome, Safari, or Edge.';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach((track) => track.stop());
                    this.micStatus = 'granted';
                    this.micErrorMessage = '';
                } catch (err) {
                    this.micStatus = 'denied';
                    this.micErrorMessage = 'Microphone access is required for speaking/audio questions. Click "Allow Microphone" or enable it via the lock icon in your browser\'s address bar.';
                }
            },

            syncFullscreenState() {
                this.isFullscreen = Boolean(document.fullscreenElement);
            },

            async enterFullscreen() {
                // Request microphone permission here too since this is the first user gesture
                if (this.requiresMic && this.micStatus !== 'granted') {
                    this.requestMicPermission(true);
                }

                try {
                    if (!document.fullscreenElement) {
                        await document.documentElement.requestFullscreen();
                    }
                    this.syncFullscreenState();
                } catch (err) {
                    alert('Your browser blocked automatic fullscreen mode. Please press F11 or allow fullscreen permissions in your browser.');
                }
            },

            triggerViolation(reason) {
                const now = Date.now();
                if (now - this.lastViolationAt < 1500) {
                    return;
                }
                this.lastViolationAt = now;
                this.violations++;
                $wire.recordViolation(reason);
            },

            startCountdown() {
                this.timerInterval = setInterval(() => {
                    if (this.seconds <= 0) {
                        clearInterval(this.timerInterval);
                        $wire.submitAssessment(true);
                        return;
                    }
                    this.seconds--;
                }, 1000);
            },

            get formattedTime() {
                const hrs = Math.floor(this.seconds / 3600);
                const mins = Math.floor((this.seconds % 3600) / 60);
                const secs = this.seconds % 60;
                const pad = (n) => String(n).padStart(2, '0');
                return hrs > 0
                    ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}`
                    : `${pad(mins)}:${pad(secs)}`;
            },

            isAnyUploading() {
                return Object.values(this.uploadingQuestions).some(Boolean);
            },

            stopAllAudio() {
                document.querySelectorAll('audio').forEach((el) => {
                    el.pause();
                });
            },

            async startRecording(questionId, maxDurationSeconds) {
                if (this.isRecording || this.uploadingQuestions[questionId]) return;

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.micStatus = 'granted';
                    this.audioChunks = [];
                    this.recordingQuestionId = questionId;
                    this.recordElapsed = 0;

                    this.mediaRecorder = new MediaRecorder(stream);

                    this.mediaRecorder.ondataavailable = (event) => {
                        if (event.data.size > 0) {
                            this.audioChunks.push(event.data);
                        }
                    };

                    this.mediaRecorder.onstop = () => {
                        stream.getTracks().forEach((track) => track.stop());
                        const targetQuestionId = this.recordingQuestionId;
                        const blob = new Blob(this.audioChunks, { type: 'audio/webm' });

                        this.isRecording = false;
                        this.recordingQuestionId = null;
                        clearInterval(this.recordTimer);

                        if (targetQuestionId && blob.size > 0) {
                            this.uploadAudioBlob(targetQuestionId, blob);
                        }
                    };

                    this.mediaRecorder.start();
                    this.isRecording = true;

                    this.recordTimer = setInterval(() => {
                        this.recordElapsed++;
                        if (this.recordElapsed >= maxDurationSeconds) {
                            this.stopRecording();
                        }
                    }, 1000);
                } catch (err) {
                    this.micStatus = 'denied';
                    alert('Unable to access the microphone. Please make sure browser microphone permissions are enabled.');
                }
            },

            stopRecording() {
                if (this.mediaRecorder && this.isRecording) {
                    this.mediaRecorder.stop();
                }
            },

            uploadAudioBlob(questionId, blob) {
                this.uploadingQuestions[questionId] = true;

                $wire.upload(
                    'audioBlobs.' + questionId,
                    blob,
                    () => {
                        $wire.saveRecordedAudio(questionId).finally(() => {
                            this.uploadingQuestions[questionId] = false;
                        });
                    },
                    () => {
                        this.uploadingQuestions[questionId] = false;
                        alert('Failed to upload audio recording. Please try again.');
                    }
                );
            }
        }));
    </script>
    @endscript
</x-filament-panels::page>