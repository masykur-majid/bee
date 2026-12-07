<x-filament-panels::page>
    <style>
        /* Sembunyikan Navbar & Sidebar saat ujian berlangsung */
        .fi-topbar,
        .fi-sidebar,
        .fi-sidebar-close-overlay,
        .fi-header {
            display: none !important;
        }
        .fi-main {
            padding-top: 1rem !important;
        }

        /* =====================================================================
           SHARP MINIMALISM OVERRIDE UNTUK RUANG UJIAN (0px RADIUS, FLAT 1.5PX)
           ===================================================================== */
        .asmt-room-scope,
        .asmt-room-scope * {
            border-radius: 0px !important;
            box-shadow: none !important;
        }

        /* Ganti semua border-2 menjadi 1.5px tegas agar seragam dengan admin */
        .asmt-room-scope .border-2 {
            border-width: 1.5px !important;
        }

        /* Tombol kustom (Fullscreen Gate, Mic Gate, Rekam Suara, Navigasi) */
        .asmt-room-scope button:not(.fi-btn) {
            border-width: 1.5px !important;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease !important;
        }

        /* Input / Textarea jawaban essay siswa */
        .asmt-room-scope textarea,
        .asmt-room-scope input[type="text"] {
            border: 1.5px solid #183153 !important;
            background-color: #ffffff !important;
        }
        .asmt-room-scope textarea:focus,
        .asmt-room-scope input[type="text"]:focus {
            outline: none !important;
            background-color: #fffbeb !important;
        }

        /* =====================================================================
           RICH TEXT CONTENT STYLING (PASSAGE & QUESTION PROMPT)
           ===================================================================== */
        .asmt-room-scope .asmt-rich-content {
            line-height: 1.7;
            font-size: 0.95rem;
        }

        .asmt-room-scope .asmt-rich-content p {
            margin-bottom: 0.75rem;
        }
        .asmt-room-scope .asmt-rich-content p:last-child {
            margin-bottom: 0;
        }

        /* Headings */
        .asmt-room-scope .asmt-rich-content h1,
        .asmt-room-scope .asmt-rich-content h2,
        .asmt-room-scope .asmt-rich-content h3 {
            font-weight: 800;
            color: #183153;
            margin-top: 1rem;
            margin-bottom: 0.5rem;
        }
        .dark .asmt-room-scope .asmt-rich-content h1,
        .dark .asmt-room-scope .asmt-rich-content h2,
        .dark .asmt-room-scope .asmt-rich-content h3 {
            color: #ffd43b;
        }
        .asmt-room-scope .asmt-rich-content h1 { font-size: 1.35rem; }
        .asmt-room-scope .asmt-rich-content h2 { font-size: 1.2rem; }
        .asmt-room-scope .asmt-rich-content h3 { font-size: 1.05rem; }

        /* Blockquote (Quote) */
        .asmt-room-scope .asmt-rich-content blockquote {
            border-left: 4px solid #183153 !important;
            background-color: #fffbeb;
            padding: 0.75rem 1rem;
            margin: 1rem 0;
            font-style: italic;
            color: #183153;
        }
        .dark .asmt-room-scope .asmt-rich-content blockquote {
            border-left-color: #ffd43b !important;
            background-color: #1e293b;
            color: #f1f5f9;
        }

        /* Lists (Bullet & Numbered) */
        .asmt-room-scope .asmt-rich-content ul {
            list-style-type: disc !important;
            padding-left: 1.5rem;
            margin: 0.75rem 0;
        }
        .asmt-room-scope .asmt-rich-content ol {
            list-style-type: decimal !important;
            padding-left: 1.5rem;
            margin: 0.75rem 0;
        }
        .asmt-room-scope .asmt-rich-content li {
            margin-bottom: 0.25rem;
        }

        /* Tables (Garis Tegas & Header) */
        .asmt-room-scope .asmt-rich-content table {
            width: 100%;
            border-collapse: collapse !important;
            margin: 1rem 0;
            font-size: 0.875rem;
        }
        .asmt-room-scope .asmt-rich-content th,
        .asmt-room-scope .asmt-rich-content td {
            border: 1.5px solid #183153 !important;
            padding: 0.5rem 0.75rem;
            text-align: left;
            vertical-align: top;
        }
        .dark .asmt-room-scope .asmt-rich-content th,
        .dark .asmt-room-scope .asmt-rich-content td {
            border-color: #64748b !important;
        }
        .asmt-room-scope .asmt-rich-content th {
            background-color: #ffd43b;
            color: #183153;
            font-weight: 800;
        }
        .dark .asmt-room-scope .asmt-rich-content th {
            background-color: #334155;
            color: #ffd43b;
        }

        /* Links & Inline Code */
        .asmt-room-scope .asmt-rich-content a {
            color: #2563eb;
            text-decoration: underline;
            font-weight: 700;
        }
        .asmt-room-scope .asmt-rich-content code {
            background-color: #e2e8f0;
            padding: 0.15rem 0.35rem;
            font-family: monospace;
            font-size: 0.85em;
        }
    </style>

    @php
        $units = $this->pageUnits;
        $totalUnits = $units->count();
        $activeUnit = $units->get($this->currentUnitIndex);
        $maxWarnings = max(1, $this->maxViolations - 1);
    @endphp

    <div
        translate="no"
        x-data="assessmentRoomController({
            remainingSeconds: @js($this->remainingSeconds),
            violationCount: @js($this->violationCount),
            maxViolations: @js($this->maxViolations),
            requiresMic: @js($this->hasAudioQuestions),
        })"
        x-on:scroll-to-question.window="
            $nextTick(() => {
                const el = document.getElementById('question-card-' + $event.detail.questionId);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            })
        "
        x-on:scroll-to-top.window="window.scrollTo({ top: 0, behavior: 'smooth' })"
        x-on:contextmenu.prevent
        x-on:copy.prevent
        x-on:cut.prevent
        x-on:paste.prevent
        x-on:selectstart.prevent
        class="asmt-room-scope notranslate select-none space-y-6 text-[#183153] dark:text-slate-100"
    >
        {{-- Microphone Permission Banner --}}
        <template x-if="requiresMic && (micStatus === 'denied' || micStatus === 'unsupported')">
            <div class="border-[1.5px] border-[#183153] border-l-4 bg-rose-100 p-4 text-[#183153] dark:border-rose-400 dark:bg-rose-950/70 dark:text-rose-100">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-extrabold uppercase tracking-wide">Microphone Permission Required</p>
                        <p class="text-sm font-medium" x-text="micErrorMessage"></p>
                    </div>
                    <button
                        type="button"
                        x-on:click="requestMicPermission(true)"
                        class="shrink-0 border-[1.5px] border-[#183153] bg-[#ffd43b] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066]"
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
            class="fixed inset-0 z-[9990] flex items-center justify-center bg-[#0b1120]/90 p-6 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg border-[1.5px] border-[#183153] border-t-4 border-t-[#ffd43b] bg-white p-8 text-center text-[#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:text-white">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center border-[1.5px] border-[#183153] bg-[#ffd43b] text-[#183153]">
                    <x-heroicon-o-arrows-pointing-out class="h-8 w-8" />
                </div>
                <h2 class="text-xl font-extrabold uppercase tracking-wide">Fullscreen Mode Required</h2>
                <p class="mt-2 text-sm font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                    This assessment must be taken in fullscreen mode. Do not exit fullscreen or switch browser tabs/apps during the test (maximum warnings: <strong>{{ $maxWarnings }}</strong>).
                </p>
                <div class="mt-6">
                    <button
                        type="button"
                        x-on:click="enterFullscreen()"
                        class="inline-flex w-full items-center justify-center gap-2 border-[1.5px] border-[#183153] bg-[#ffd43b] px-5 py-3 text-sm font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066]"
                    >
                        <x-heroicon-o-arrows-pointing-out class="h-5 w-5" />
                        <span>Enter Fullscreen & Continue</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- In-DOM Submit Confirmation Modal (Stays inside Fullscreen!) --}}
        <div
            x-show="showSubmitModal"
            x-cloak
            class="fixed inset-0 z-[9980] flex items-center justify-center bg-[#0b1120]/80 p-6 backdrop-blur-sm"
        >
            <div class="w-full max-w-md border-[1.5px] border-[#183153] border-t-4 border-t-[#51cf66] bg-white p-7 text-center text-[#183153] dark:border-[#ffd43b] dark:bg-[#162032] dark:text-white">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center border-[1.5px] border-[#183153] bg-[#51cf66] text-[#183153]">
                    <x-heroicon-o-check-circle class="h-7 w-7" />
                </div>
                <h3 class="text-lg font-extrabold uppercase tracking-wide">Submit Assessment?</h3>
                <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                    Are you sure you want to submit all your answers? You will not be able to change your answers afterward.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        x-on:click="showSubmitModal = false"
                        class="flex-1 border-[1.5px] border-[#183153] bg-white px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-slate-100 dark:border-slate-500 dark:bg-slate-800 dark:text-white"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        x-on:click="showSubmitModal = false; $wire.submitAssessment(false)"
                        class="flex-1 border-[1.5px] border-[#183153] bg-[#51cf66] px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#69db7c]"
                    >
                        Yes, Submit
                    </button>
                </div>
            </div>
        </div>

        {{-- Top Sticky Status Bar --}}
        <div class="sticky top-3 z-20 flex flex-wrap items-center justify-between gap-4 border-[1.5px] border-[#183153] border-t-4 bg-white px-5 py-3.5 dark:border-slate-500 dark:border-t-[#ffd43b] dark:bg-[#162032]">
            <div class="flex flex-wrap items-center gap-3">
                <div
                    class="flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#f8fafc] px-3.5 py-1.5 font-mono text-base font-extrabold dark:border-slate-600 dark:bg-slate-900"
                    :class="seconds <= 60 ? 'bg-rose-100 text-rose-700 animate-pulse dark:bg-rose-950 dark:text-rose-300' : 'text-[#183153] dark:text-[#ffd43b]'"
                >
                    <x-heroicon-o-clock class="h-5 w-5" />
                    <span x-text="formattedTime"></span>
                </div>

                <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] px-3 py-1.5 text-xs font-bold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    Tab Warnings:
                    <span class="font-extrabold" :class="violations > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[#183153] dark:text-[#ffd43b]'">
                        {{ min($this->violationCount, $maxWarnings) }} / {{ $maxWarnings }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <template x-if="isListeningPlaying">
                    <span class="inline-flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                        <span class="h-2.5 w-2.5 bg-[#183153] animate-ping"></span>
                        Listening Audio Playing (Cannot Pause)
                    </span>
                </template>

                <template x-if="isAnyUploading()">
                    <span class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-amber-200 px-3 py-1 text-xs font-extrabold text-[#183153]">
                        <x-filament::loading-indicator class="h-3.5 w-3.5" />
                        Uploading audio...
                    </span>
                </template>

                <span class="border-[1.5px] border-[#183153] bg-[#183153] px-3 py-1.5 text-xs font-extrabold uppercase tracking-wider text-[#ffd43b]">
                    Page {{ $this->currentUnitIndex + 1 }} of {{ $totalUnits }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            {{-- Flat Sequential Question Navigator (Di bawah saat layar kecil, di kiri saat layar besar) --}}
            <div class="order-2 h-fit border-[1.5px] border-[#183153] bg-white p-4 dark:border-slate-500 dark:bg-[#162032] lg:sticky lg:top-24 lg:order-1 lg:col-span-1">
                <div class="mb-3 flex items-center justify-between border-b-[1.5px] border-[#183153] pb-2 dark:border-slate-600">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                        Question Navigator
                    </h4>
                    <span class="text-[11px] font-extrabold text-slate-600 dark:text-slate-400">
                        {{ $units->sum(fn ($u) => $u['questions']->count()) }} Qs
                    </span>
                </div>

                <div class="grid grid-cols-5 gap-2 sm:grid-cols-8 lg:grid-cols-4">
                    @foreach ($units as $uIdx => $unit)
                        @php
                            $isCurrentUnit = $uIdx === $this->currentUnitIndex;
                        @endphp

                        @foreach ($unit['questions'] as $q)
                            @php
                                $isAnswered = filled($this->answers[$q->id] ?? null) || filled($this->recordingUrls[$q->id] ?? null);
                                $clickAction = $unit['type'] === 'section'
                                    ? "goToUnit({$uIdx}, {$q->id})"
                                    : "goToUnit({$uIdx})";
                            @endphp
                            <button
                                type="button"
                                wire:key="nav-q-{{ $q->id }}"
                                wire:click="{{ $clickAction }}"
                                x-bind:disabled="isRecording || isAnyUploading() || (isListeningPlaying && {{ $isCurrentUnit ? 'false' : 'true' }})"
                                class="flex h-9 w-full items-center justify-center border-[1.5px] border-[#183153] text-xs font-extrabold disabled:cursor-not-allowed disabled:opacity-50
                                    {{ $isCurrentUnit
                                        ? ($isAnswered
                                            ? 'bg-[#51cf66] text-[#183153]'
                                            : 'bg-[#ffd43b] text-[#183153]')
                                        : ($isAnswered
                                            ? 'bg-emerald-200 text-[#183153] hover:bg-emerald-300 dark:border-emerald-400 dark:bg-emerald-950 dark:text-emerald-200'
                                            : 'bg-white text-[#183153] hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200') }}"
                            >
                                {{ $q->display_number }}
                            </button>
                        @endforeach
                    @endforeach
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 border-t-[1.5px] border-slate-200 pt-3 text-[11px] font-bold text-[#183153] dark:border-slate-700 dark:text-slate-300">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 border border-[#183153] bg-[#ffd43b]"></span> Active
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 border border-[#183153] bg-emerald-200 dark:border-emerald-400 dark:bg-emerald-950"></span> Answered
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 border border-[#183153] bg-white dark:border-slate-600 dark:bg-slate-800"></span> Unanswered
                    </span>
                </div>
            </div>

            {{-- Active Page Unit Area (Di atas saat layar kecil, di kanan saat layar besar) --}}
            <div class="order-1 space-y-6 lg:order-2 lg:col-span-3">
                @if ($activeUnit)
                    {{-- SHARED SECTION HEADER & NON-PAUSABLE LISTENING AUDIO PLAYER --}}
                    @if ($activeUnit['type'] === 'section')
                        @php
                            $section = $activeUnit['section'];
                            $secPlaysUsed = (int) ($this->sectionPlays[(string) $section->id] ?? 0);
                            $secMaxPlays = $section->max_plays;
                            $sectionAudioSrc = filled($section->audio_path)
                                ? '/storage/' . ltrim($section->audio_path, '/')
                                : null;
                        @endphp
                        <div
                            wire:key="section-header-{{ $section->id }}"
                            class="border-[1.5px] border-[#183153] border-l-4 bg-white p-6 dark:border-slate-500 dark:border-l-[#ffd43b] dark:bg-[#162032]"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-700">
                                <span class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                                    <x-heroicon-o-speaker-wave class="h-4 w-4" />
                                    {{ $section->title }}
                                </span>
                                <span class="border-[1.5px] border-[#183153] bg-[#f8fafc] px-2.5 py-1 text-xs font-extrabold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    Questions {{ $activeUnit['start_num'] }} – {{ $activeUnit['end_num'] }} ({{ $activeUnit['questions']->count() }} {{ Str::plural('Question', $activeUnit['questions']->count()) }})
                                </span>
                            </div>

                            @if (filled($section->instruction))
                                <p class="mt-3 text-sm font-bold italic text-[#183153] dark:text-slate-200">
                                    {{ $section->instruction }}
                                </p>
                            @endif

                            {{-- NON-PAUSABLE, NON-SEEKABLE CUSTOM AUDIO PLAYER --}}
                            @if (filled($sectionAudioSrc))
                                <div
                                    wire:ignore
                                    x-data="nonPausableAudioPlayer({
                                        scope: 'section',
                                        targetId: {{ $section->id }},
                                        audioUrl: @js($sectionAudioSrc),
                                        initialPlaysUsed: {{ $secPlaysUsed }},
                                        maxPlays: @js($secMaxPlays),
                                    })"
                                    x-init="initPlayer()"
                                    x-on:recording-state.window="isMicRecording = Boolean($event.detail?.recording)"
                                    class="mt-4 border-[1.5px] border-[#183153] bg-[#f8fafc] p-4 dark:border-slate-600 dark:bg-slate-900"
                                >
                                    <audio x-ref="audioEl" preload="metadata" class="hidden"></audio>

                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <button
                                                type="button"
                                                x-on:click="playOnce()"
                                                x-bind:disabled="isPlaying || isExhausted || isRequestingPlay || isMicRecording"
                                                class="inline-flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#ffd43b] px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066] disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <template x-if="!isPlaying && !isExhausted">
                                                    <span class="inline-flex items-center gap-2">
                                                        <x-heroicon-s-play class="h-4 w-4" />
                                                        <span x-text="isRequestingPlay ? 'Loading...' : 'Play Listening Audio'"></span>
                                                    </span>
                                                </template>
                                                <template x-if="isPlaying">
                                                    <span class="inline-flex items-center gap-2">
                                                        <span class="h-2.5 w-2.5 bg-[#183153] animate-ping"></span>
                                                        <span>Playing Audio...</span>
                                                    </span>
                                                </template>
                                                <template x-if="!isPlaying && isExhausted">
                                                    <span class="inline-flex items-center gap-2">
                                                        <x-heroicon-s-lock-closed class="h-4 w-4" />
                                                        <span>Play Limit Reached</span>
                                                    </span>
                                                </template>
                                            </button>

                                            <div class="border-[1.5px] border-[#183153] bg-white px-3 py-1.5 text-xs font-bold text-[#183153] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <template x-if="maxPlays !== null">
                                                    <span>
                                                        Plays Used:
                                                        <strong class="font-extrabold" x-text="playsUsed + ' / ' + maxPlays"></strong>
                                                    </span>
                                                </template>
                                                <template x-if="maxPlays === null">
                                                    <span>Plays: <strong x-text="playsUsed + 'x'"></strong> (Unlimited)</span>
                                                </template>
                                            </div>
                                        </div>

                                        {{-- Read-Only Progress Indicator --}}
                                        <div class="flex min-w-[190px] flex-1 items-center gap-3 sm:max-w-xs">
                                            <div class="h-3.5 flex-1 overflow-hidden border-[1.5px] border-[#183153] bg-white dark:border-slate-600 dark:bg-slate-800">
                                                <div
                                                    class="h-full bg-[#ffd43b] transition-all duration-200"
                                                    :style="'width: ' + progressPercent + '%'"
                                                ></div>
                                            </div>
                                            <span class="font-mono text-xs font-extrabold text-[#183153] dark:text-[#ffd43b]" x-text="timeDisplay"></span>
                                        </div>
                                    </div>

                                    <p x-show="loadError" x-text="loadError" class="mt-2 text-xs font-bold text-rose-600"></p>

                                    <p class="mt-2.5 text-[11px] font-bold text-slate-600 dark:text-slate-400">
                                        * Audio cannot be paused or rewound once playback starts.
                                    </p>
                                </div>
                            @endif

                            {{-- Optional Reading Passage --}}
                            @if (filled(trim(strip_tags((string) $section->passage))))
                                <div class="asmt-rich-content mt-4 max-w-none border-[1.5px] border-[#183153] bg-[#f8fafc] p-5 text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                    {!! str($section->passage)->sanitizeHtml() !!}
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- RENDER ALL QUESTIONS IN THIS UNIT --}}
                    <div class="space-y-6">
                        @foreach ($activeUnit['questions'] as $question)
                            @php
                                $qId = $question->id;
                                $typeValue = $question->type instanceof \BackedEnum
                                    ? $question->type->value
                                    : (string) $question->type;
                                $used = $this->attemptsUsed[$qId] ?? 0;
                                $maxAttempts = (int) ($question->max_attempts ?? 3);
                                $maxDuration = (int) ($question->max_duration_seconds ?? 30);
                                $qPlaysUsed = (int) ($this->sectionPlays['q_' . $qId] ?? 0);
                                $questionAudioSrc = filled($question->audio_path)
                                    ? '/storage/' . ltrim($question->audio_path, '/')
                                    : null;
                            @endphp

                            <div
                                id="question-card-{{ $qId }}"
                                wire:key="question-panel-{{ $qId }}"
                                class="border-[1.5px] border-[#183153] bg-white p-6 dark:border-slate-500 dark:bg-[#162032]"
                            >
                                <div class="flex items-center justify-between border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-700">
                                    <span class="inline-flex items-center border-[1.5px] border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                                        Question #{{ $question->display_number }}
                                    </span>
                                    <span class="border-[1.5px] border-[#183153] bg-[#f8fafc] px-2.5 py-1 text-xs font-extrabold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        Weight: {{ number_format((float) $question->max_score, 0) }} Pts
                                    </span>
                                </div>

                                {{-- Question Prompt --}}
                                <div class="asmt-rich-content mt-4 max-w-none border-[1.5px] border-slate-300 bg-[#f8fafc] p-5 text-[#183153] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                    {!! str($question->prompt ?? '')->sanitizeHtml() !!}
                                </div>

                                {{-- Standalone Question Audio (Non-Pausable) --}}
                                @if ($activeUnit['type'] === 'standalone' && filled($questionAudioSrc))
                                    <div
                                        wire:ignore
                                        x-data="nonPausableAudioPlayer({
                                            scope: 'question',
                                            targetId: {{ $qId }},
                                            audioUrl: @js($questionAudioSrc),
                                            initialPlaysUsed: {{ $qPlaysUsed }},
                                            maxPlays: @js($question->max_attempts),
                                        })"
                                        x-init="initPlayer()"
                                        x-on:recording-state.window="isMicRecording = Boolean($event.detail?.recording)"
                                        class="mt-4 border-[1.5px] border-[#183153] bg-[#f8fafc] p-4 dark:border-slate-600 dark:bg-slate-900"
                                    >
                                        <audio x-ref="audioEl" preload="metadata" class="hidden"></audio>
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <button
                                                    type="button"
                                                    x-on:click="playOnce()"
                                                    x-bind:disabled="isPlaying || isExhausted || isRequestingPlay || isMicRecording"
                                                    class="inline-flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#ffd43b] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066] disabled:cursor-not-allowed disabled:opacity-50"
                                                >
                                                    <x-heroicon-s-play class="h-4 w-4" />
                                                    <span x-text="isPlaying ? 'Playing...' : (isExhausted ? 'Play Limit Reached' : 'Play Question Audio')"></span>
                                                </button>
                                                <span class="text-xs font-bold text-[#183153] dark:text-slate-300" x-text="'Plays: ' + playsUsed + (maxPlays ? ' / ' + maxPlays : 'x')"></span>
                                            </div>
                                            <div class="flex min-w-[180px] flex-1 items-center gap-3 sm:max-w-xs">
                                                <div class="h-3.5 flex-1 overflow-hidden border-[1.5px] border-[#183153] bg-white dark:border-slate-600 dark:bg-slate-800">
                                                    <div class="h-full bg-[#ffd43b] transition-all duration-200" :style="'width: ' + progressPercent + '%'"></div>
                                                </div>
                                                <span class="font-mono text-xs font-extrabold text-[#183153] dark:text-[#ffd43b]" x-text="timeDisplay"></span>
                                            </div>
                                        </div>
                                        <p x-show="loadError" x-text="loadError" class="mt-2 text-xs font-bold text-rose-600"></p>
                                    </div>
                                @endif

                                {{-- Answer Input by Question Type --}}
                                @if ($typeValue === 'multiple_choice' && is_array($question->options))
                                    <div class="mt-4 space-y-2.5">
                                        @foreach ($question->options as $optKey => $optLabel)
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
                                                class="flex cursor-pointer items-center gap-3.5 border-[1.5px] p-4 transition
                                                    {{ $selected
                                                        ? 'border-[#183153] border-l-4 bg-[#ffd43b] text-[#183153] dark:border-[#ffd43b] dark:bg-[#ffd43b] dark:text-[#183153]'
                                                        : 'border-[#183153] bg-white text-[#183153] hover:bg-amber-50/50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800' }}"
                                            >
                                                <input
                                                    type="radio"
                                                    name="question_{{ $qId }}"
                                                    value="{{ $optionValue }}"
                                                    wire:click="saveTextAnswer({{ $qId }}, @js($optionValue))"
                                                    @checked($selected)
                                                    class="h-4 w-4 border-[1.5px] border-[#183153] text-[#183153] focus:ring-0"
                                                />
                                                <span class="text-sm font-bold">
                                                    <strong class="mr-1.5 font-extrabold">{{ $optionValue }}.</strong>{!! str($optionText)->sanitizeHtml() !!}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @elseif (in_array($typeValue, ['audio', 'speaking'], true))
                                    {{-- Isolated Audio Recorder per Question --}}
                                    <div class="mt-4 space-y-4 border-[1.5px] border-[#183153] bg-[#f8fafc] p-4 dark:border-slate-600 dark:bg-slate-900">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-slate-200">
                                                Recording Attempts: {{ $used }} / {{ $maxAttempts }} (Max {{ $maxDuration }}s)
                                            </span>

                                            <template x-if="isRecording && recordingQuestionId === {{ $qId }}">
                                                <span class="inline-flex items-center gap-1.5 border border-[#183153] bg-rose-200 px-2.5 py-0.5 font-mono text-xs font-extrabold text-[#183153]">
                                                    <span class="h-2 w-2 bg-rose-600 animate-ping"></span>
                                                    Recording: <span x-text="recordElapsed + 's'"></span> / {{ $maxDuration }}s
                                                </span>
                                            </template>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3">
                                            <button
                                                type="button"
                                                x-show="!(isRecording && recordingQuestionId === {{ $qId }})"
                                                x-on:click="startRecording({{ $qId }}, {{ $maxDuration }})"
                                                x-bind:disabled="isRecording || isListeningPlaying || uploadingQuestions[{{ $qId }}] || {{ $used >= $maxAttempts ? 'true' : 'false' }}"
                                                class="inline-flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#ff6b6b] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ff8787] disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <x-heroicon-o-microphone class="h-4 w-4" />
                                                <span>{{ $used >= $maxAttempts ? 'Max Attempts Reached' : 'Start Recording' }}</span>
                                            </button>

                                            <button
                                                type="button"
                                                x-show="isRecording && recordingQuestionId === {{ $qId }}"
                                                x-on:click="stopRecording()"
                                                class="inline-flex items-center gap-2 border-[1.5px] border-[#183153] bg-[#ffd43b] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066]"
                                            >
                                                <x-heroicon-o-stop class="h-4 w-4" />
                                                <span>Stop & Save Recording</span>
                                            </button>

                                            <span
                                                x-show="uploadingQuestions[{{ $qId }}]"
                                                class="inline-flex items-center gap-1.5 text-xs font-extrabold text-amber-700 dark:text-amber-400"
                                            >
                                                <x-filament::loading-indicator class="h-4 w-4" />
                                                Saving audio to server...
                                            </span>
                                        </div>

                                        @if (filled($this->recordingUrls[$qId] ?? null))
                                            <div class="border-[1.5px] border-[#183153] bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
                                                <p class="mb-1.5 text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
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
                                    <div class="mt-4">
                                        <textarea
                                            rows="4"
                                            wire:model.blur="answers.{{ $qId }}"
                                            wire:change="saveTextAnswer({{ $qId }}, $event.target.value)"
                                            placeholder="Type your answer here..."
                                            class="select-text w-full border-[1.5px] border-[#183153] bg-white p-4 text-sm font-medium text-[#183153] focus:border-[#183153] focus:bg-amber-50/40 focus:ring-0 dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:focus:border-[#ffd43b]"
                                        ></textarea>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Page Unit Prev / Next Navigation --}}
                    <div class="flex items-center justify-between border-[1.5px] border-[#183153] bg-white px-6 py-4 dark:border-slate-500 dark:bg-[#162032]">
                        <x-filament::button
                            type="button"
                            color="gray"
                            wire:key="btn-prev-unit-{{ $this->currentUnitIndex }}"
                            wire:click="goToUnit({{ $this->currentUnitIndex - 1 }})"
                            :disabled="$this->currentUnitIndex <= 0"
                            x-bind:disabled="isRecording || isAnyUploading() || isListeningPlaying"
                        >
                            Previous Page
                        </x-filament::button>

                        @if ($this->currentUnitIndex < $totalUnits - 1)
                            <x-filament::button
                                type="button"
                                color="primary"
                                wire:key="btn-next-unit-{{ $this->currentUnitIndex }}"
                                wire:click="goToUnit({{ $this->currentUnitIndex + 1 }})"
                                x-bind:disabled="isRecording || isAnyUploading() || isListeningPlaying"
                            >
                                Next Page
                            </x-filament::button>
                        @else
                            <x-filament::button
                                type="button"
                                color="success"
                                wire:key="btn-submit-assessment-{{ $this->currentUnitIndex }}"
                                x-on:click="showSubmitModal = true"
                                x-bind:disabled="isRecording || isAnyUploading() || isListeningPlaying"
                            >
                                Submit Assessment
                            </x-filament::button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    @script
    <script>
        /**
         * Non-Pausable, Non-Seekable Listening Audio Player
         */
        Alpine.data('nonPausableAudioPlayer', (config) => ({
            scope: config.scope,
            targetId: config.targetId,
            audioUrl: config.audioUrl,
            playsUsed: Number(config.initialPlaysUsed || 0),
            maxPlays: config.maxPlays !== null ? Number(config.maxPlays) : null,

            isPlaying: false,
            isRequestingPlay: false,
            isMicRecording: false,
            currentTime: 0,
            duration: 0,
            allowPause: false,
            loadError: '',

            get isExhausted() {
                return this.maxPlays !== null && this.playsUsed >= this.maxPlays;
            },

            get progressPercent() {
                if (!this.duration || this.duration <= 0) return 0;
                return Math.min(100, Math.round((this.currentTime / this.duration) * 100));
            },

            get timeDisplay() {
                const fmt = (sec) => {
                    if (!isFinite(sec) || sec < 0) return '00:00';
                    const m = Math.floor(sec / 60);
                    const s = Math.floor(sec % 60);
                    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                };
                return `${fmt(this.currentTime)} / ${fmt(this.duration)}`;
            },

            initPlayer() {
                const audio = this.$refs.audioEl;
                if (!this.audioUrl) return;

                audio.src = this.audioUrl;
                audio.load();

                audio.addEventListener('loadedmetadata', () => {
                    this.duration = audio.duration || 0;
                    this.loadError = '';
                });

                audio.addEventListener('error', () => {
                    this.loadError = 'Failed to load audio from: ' + this.audioUrl;
                });

                audio.addEventListener('timeupdate', () => {
                    this.currentTime = audio.currentTime || 0;
                });

                audio.addEventListener('pause', () => {
                    if (this.isPlaying && !this.allowPause && !audio.ended) {
                        audio.play().catch(() => {});
                    }
                });

                audio.addEventListener('seeking', () => {
                    if (this.isPlaying && Math.abs(audio.currentTime - this.currentTime) > 1.5) {
                        audio.currentTime = this.currentTime;
                    }
                });

                audio.addEventListener('ended', () => {
                    this.allowPause = true;
                    this.isPlaying = false;
                    this.currentTime = 0;
                    window.dispatchEvent(new CustomEvent('listening-audio-state', { detail: { playing: false } }));
                });
            },

            async playOnce() {
                if (this.isPlaying || this.isExhausted || this.isRequestingPlay || this.isMicRecording) return;

                this.isRequestingPlay = true;

                try {
                    const res = await this.$wire.consumeAudioPlay(this.scope, this.targetId);
                    this.playsUsed = Number(res.used || this.playsUsed);

                    if (!res.allowed) {
                        this.isRequestingPlay = false;
                        return;
                    }

                    const audio = this.$refs.audioEl;
                    if (audio.readyState >= 1) {
                        audio.currentTime = 0;
                    }

                    this.allowPause = false;
                    this.isPlaying = true;
                    window.dispatchEvent(new CustomEvent('listening-audio-state', { detail: { playing: true } }));

                    await audio.play();
                } catch (e) {
                    console.error('Audio play failed:', e, 'URL:', this.audioUrl);
                    this.allowPause = true;
                    this.isPlaying = false;
                    window.dispatchEvent(new CustomEvent('listening-audio-state', { detail: { playing: false } }));
                    this.loadError = 'Failed to play audio (' + (e?.message || 'Error') + ').';
                } finally {
                    this.isRequestingPlay = false;
                }
            }
        }));

        /**
         * Main Assessment Room Controller
         */
        Alpine.data('assessmentRoomController', (config) => ({
            seconds: config.remainingSeconds,
            violations: config.violationCount,
            maxViolations: config.maxViolations,
            requiresMic: Boolean(config.requiresMic),
            timerInterval: null,
            endTimestamp: null,
            hasAutoSubmitted: false,
            isFullscreen: false,
            isListeningPlaying: false,
            showSubmitModal: false,
            lastViolationAt: 0,

            micStatus: 'checking',
            micErrorMessage: '',
            hasPromptedMic: false,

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

                window.addEventListener('listening-audio-state', (e) => {
                    this.isListeningPlaying = Boolean(e.detail?.playing);
                });

                if (this.requiresMic) {
                    this.requestMicPermission();
                } else {
                    this.micStatus = 'granted';
                }

                document.addEventListener('fullscreenchange', () => {
                    const wasFullscreen = this.isFullscreen;
                    this.syncFullscreenState();

                    if (wasFullscreen && !this.isFullscreen) {
                        this.triggerViolation('exit_fullscreen');
                    }
                });

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        this.triggerViolation('tab_switch');
                    }
                });

                document.addEventListener('keydown', (e) => {
                    const key = e.key.toLowerCase();
                    if (
                        e.key === 'F12' ||
                        e.key === 'MediaPlayPause' ||
                        e.key === 'MediaStop' ||
                        ((e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key)) ||
                        ((e.ctrlKey || e.metaKey) && ['u', 's', 'p'].includes(key))
                    ) {
                        e.preventDefault();
                        return false;
                    }
                });
            },

            destroy() {
                if (this.timerInterval) {
                    clearInterval(this.timerInterval);
                }
                if (this.recordTimer) {
                    clearInterval(this.recordTimer);
                }
            },

            async requestMicPermission(force = false) {
                if (!this.requiresMic) return;
                if (!force && this.hasPromptedMic && this.micStatus === 'granted') return;
                this.hasPromptedMic = true;

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.micStatus = 'unsupported';
                    this.micErrorMessage = 'Your browser does not support audio recording. Please use the latest Chrome, Safari, or Edge.';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach((track) => track.stop());
                    this.micStatus = 'granted';
                    this.micErrorMessage = '';
                } catch (err) {
                    this.micStatus = 'denied';
                    this.micErrorMessage = 'Microphone access is required for speaking questions. Click "Allow Microphone".';
                }
            },

            syncFullscreenState() {
                this.isFullscreen = Boolean(document.fullscreenElement);
            },

            async enterFullscreen() {
                if (this.requiresMic && this.micStatus !== 'granted') {
                    this.requestMicPermission(true);
                }

                try {
                    if (!document.fullscreenElement) {
                        await document.documentElement.requestFullscreen();
                    }
                    this.syncFullscreenState();
                } catch (err) {
                    alert('Browser blocked automatic fullscreen. Press F11 or allow fullscreen in your browser.');
                }
            },

            triggerViolation(reason) {
                const now = Date.now();
                if (now - this.lastViolationAt < 1500) return;
                this.lastViolationAt = now;
                this.violations++;
                this.$wire.recordViolation(reason);
            },

            startCountdown() {
                if (this.timerInterval) {
                    clearInterval(this.timerInterval);
                }

                if (!this.endTimestamp) {
                    this.endTimestamp = Date.now() + (Math.max(0, Number(this.seconds)) * 1000);
                }

                const tick = () => {
                    const remaining = Math.max(0, Math.ceil((this.endTimestamp - Date.now()) / 1000));
                    this.seconds = remaining;

                    if (remaining <= 0 && !this.hasAutoSubmitted) {
                        this.hasAutoSubmitted = true;
                        clearInterval(this.timerInterval);
                        this.$wire.submitAssessment(true);
                    }
                };

                tick();
                this.timerInterval = setInterval(tick, 500);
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

            async startRecording(questionId, maxDurationSeconds) {
                if (this.isRecording || this.isListeningPlaying || this.uploadingQuestions[questionId]) return;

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
                        window.dispatchEvent(new CustomEvent('recording-state', { detail: { recording: false } }));
                        clearInterval(this.recordTimer);

                        if (targetQuestionId && blob.size > 0) {
                            this.uploadAudioBlob(targetQuestionId, blob);
                        }
                    };

                    this.mediaRecorder.start();
                    this.isRecording = true;
                    window.dispatchEvent(new CustomEvent('recording-state', { detail: { recording: true } }));

                    this.recordTimer = setInterval(() => {
                        this.recordElapsed++;
                        if (this.recordElapsed >= maxDurationSeconds) {
                            this.stopRecording();
                        }
                    }, 1000);
                } catch (err) {
                    this.micStatus = 'denied';
                    alert('Unable to access microphone. Please check browser permissions.');
                }
            },

            stopRecording() {
                if (this.mediaRecorder && this.isRecording) {
                    this.mediaRecorder.stop();
                }
            },

            uploadAudioBlob(questionId, blob) {
                this.uploadingQuestions[questionId] = true;

                this.$wire.upload(
                    'audioBlobs.' + questionId,
                    blob,
                    () => {
                        this.$wire.saveRecordedAudio(questionId).finally(() => {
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