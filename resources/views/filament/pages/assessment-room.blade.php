<x-filament-panels::page>
    {{-- Peringatan Jika JavaScript Dinonaktifkan --}}
    <noscript>
        <div class="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950 p-6 text-center text-white">
            <div class="max-w-md space-y-3 rounded-2xl border border-danger-500 bg-gray-900 p-8">
                <h2 class="text-xl font-bold text-danger-400">JavaScript Wajib Diaktifkan</h2>
                <p class="text-sm text-gray-300">
                    Browser Anda menonaktifkan JavaScript. Aktifkan JavaScript dan muat ulang halaman untuk melanjutkan ujian.
                </p>
            </div>
        </div>
    </noscript>

    @php
        $questions = $this->record?->questions ?? collect();
        $totalQuestions = $questions->count();
        $activeQuestion = $questions->get($this->currentIndex);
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
        x-init="init()"
        x-on:stop-all-audio.window="stopAllAudio()"
        x-on:contextmenu.prevent
        x-on:copy.prevent
        x-on:cut.prevent
        x-on:paste.prevent
        x-on:selectstart.prevent
        class="notranslate select-none space-y-6"
    >
        {{-- Banner Peringatan Jika Mikrofon Belum Diizinkan / Diblokir --}}
        <template x-if="requiresMic && (micStatus === 'denied' || micStatus === 'unsupported')">
            <div class="rounded-xl border border-warning-400 bg-warning-50 p-4 text-warning-900 shadow-sm dark:border-warning-700 dark:bg-warning-950/60 dark:text-warning-200">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-bold">Izin Mikrofon Diperlukan untuk Ujian Ini</p>
                        <p class="text-sm" x-text="micErrorMessage"></p>
                    </div>
                    <button
                        type="button"
                        x-on:click="requestMicPermission(true)"
                        class="shrink-0 rounded-lg bg-warning-600 px-4 py-2 text-sm font-semibold text-white hover:bg-warning-500"
                    >
                        Izinkan Mikrofon
                    </button>
                </div>
            </div>
        </template>

        {{-- Wajib Fullscreen Gate Overlay --}}
        <div
            x-show="!isFullscreen"
            x-cloak
            class="fixed inset-0 z-[9990] flex items-center justify-center bg-gray-950/95 p-6 backdrop-blur-md"
        >
            <div class="w-full max-w-lg rounded-2xl border border-gray-800 bg-gray-900 p-8 text-center text-white shadow-2xl">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-warning-500/20 text-warning-400">
                    <x-heroicon-o-arrows-pointing-out class="h-8 w-8" />
                </div>
                <h2 class="text-xl font-bold">Mode Layar Penuh (Fullscreen) Wajib</h2>
                <p class="mt-2 text-sm leading-relaxed text-gray-300">
                    Ujian ini wajib dikerjakan dalam mode layar penuh. Jangan keluar dari fullscreen atau berpindah tab/aplikasi selama ujian berlangsung (maksimal peringatan: <strong>{{ $maxWarnings }} kali</strong>).
                </p>
                <div class="mt-6">
                    <button
                        type="button"
                        x-on:click="enterFullscreen()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-primary-500"
                    >
                        <x-heroicon-o-arrows-pointing-out class="h-5 w-5" />
                        <span>Aktifkan Fullscreen & Lanjutkan Ujian</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Top Status Bar: Timer, Tab Violation, & Upload Indicator --}}
        <div class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white/95 px-5 py-3.5 shadow-sm backdrop-blur dark:border-gray-800 dark:bg-gray-900/95">
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2 rounded-lg bg-gray-100 px-3 py-1.5 font-mono text-base font-bold dark:bg-gray-800"
                     :class="seconds <= 60 ? 'text-danger-600 animate-pulse' : 'text-gray-900 dark:text-white'">
                    <x-heroicon-o-clock class="h-5 w-5" />
                    <span x-text="formattedTime"></span>
                </div>

                <div class="text-xs text-gray-600 dark:text-gray-400">
                    Peringatan Pindah Tab:
                    <span class="font-bold" :class="violations > 0 ? 'text-danger-600' : 'text-gray-900 dark:text-white'">
                        {{ min($this->violationCount, $maxWarnings) }} / {{ $maxWarnings }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <template x-if="isAnyUploading()">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-3 py-1 text-xs font-medium text-warning-700 dark:bg-warning-950 dark:text-warning-300">
                        <x-filament::loading-indicator class="h-3.5 w-3.5" />
                        Mengunggah rekaman audio...
                    </span>
                </template>

                <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
                    Soal {{ $this->currentIndex + 1 }} dari {{ $totalQuestions }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            {{-- Question Navigator Sidebar --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-1">
                <h4 class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    Navigasi Soal
                </h4>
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
                            class="flex h-9 w-full items-center justify-center rounded-lg text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-50
                                {{ $isCurrent
                                    ? 'bg-primary-600 text-white ring-2 ring-primary-600 ring-offset-2 dark:ring-offset-gray-900'
                                    : ($isAnswered
                                        ? 'bg-success-100 text-success-800 hover:bg-success-200 dark:bg-success-950 dark:text-success-300'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300') }}"
                        >
                            {{ $idx + 1 }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Active Question Area --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-3">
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
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                            <span class="text-sm font-semibold text-primary-600 dark:text-primary-400">
                                Question #{{ $this->currentIndex + 1 }}
                            </span>
                            <span class="text-xs text-gray-500">
                                Bobot: {{ number_format((float) $activeQuestion->max_score, 0) }} Poin
                            </span>
                        </div>

                        {{-- Question Prompt --}}
                        <div class="prose max-w-none text-gray-900 dark:prose-invert dark:text-gray-100">
                            {!! str($activeQuestion->prompt ?? '')->sanitizeHtml() !!}
                        </div>

                        {{-- Optional Prompt Audio --}}
                        @if (filled($activeQuestion->audio_url))
                            <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/60">
                                <p class="mb-1.5 text-xs font-medium text-gray-500">Audio Soal:</p>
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
                                        class="flex cursor-pointer items-center gap-3 rounded-lg border p-3.5 transition
                                            {{ $selected
                                                ? 'border-primary-600 bg-primary-50/70 dark:border-primary-500 dark:bg-primary-950/40'
                                                : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800/50' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="question_{{ $qId }}"
                                            value="{{ $optionValue }}"
                                            wire:click="saveTextAnswer({{ $qId }}, @js($optionValue))"
                                            @checked($selected)
                                            class="h-4 w-4 text-primary-600 focus:ring-primary-500"
                                        />
                                        <span class="text-sm text-gray-800 dark:text-gray-200">{!! str($optionText)->sanitizeHtml() !!}</span>
                                    </label>
                                @endforeach
                            </div>
                        @elseif (in_array($typeValue, ['audio', 'speaking'], true))
                            {{-- Isolated Audio Recorder per Question --}}
                            <div class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        Percobaan Rekam: {{ $used }} / {{ $maxAttempts }} (Maks. {{ $maxDuration }} detik)
                                    </span>

                                    <template x-if="isRecording && recordingQuestionId === {{ $qId }}">
                                        <span class="inline-flex items-center gap-1.5 font-mono text-xs font-bold text-danger-600">
                                            <span class="h-2 w-2 rounded-full bg-danger-600 animate-ping"></span>
                                            Merekam: <span x-text="recordElapsed + 's'"></span> / {{ $maxDuration }}s
                                        </span>
                                    </template>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        x-show="!(isRecording && recordingQuestionId === {{ $qId }})"
                                        x-on:click="startRecording({{ $qId }}, {{ $maxDuration }})"
                                        :disabled="isRecording || uploadingQuestions[{{ $qId }}] || {{ $used >= $maxAttempts ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2 rounded-lg bg-danger-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-danger-500 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <x-heroicon-o-microphone class="h-4 w-4" />
                                        <span>{{ $used >= $maxAttempts ? 'Batas Percobaan Habis' : 'Mulai Rekam' }}</span>
                                    </button>

                                    <button
                                        type="button"
                                        x-show="isRecording && recordingQuestionId === {{ $qId }}"
                                        x-on:click="stopRecording()"
                                        class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 dark:bg-white dark:text-gray-900"
                                    >
                                        <x-heroicon-o-stop class="h-4 w-4" />
                                        <span>Selesai & Simpan Rekaman</span>
                                    </button>

                                    <span
                                        x-show="uploadingQuestions[{{ $qId }}]"
                                        class="inline-flex items-center gap-1.5 text-xs font-medium text-warning-600"
                                    >
                                        <x-filament::loading-indicator class="h-4 w-4" />
                                        Menyimpan audio ke server...
                                    </span>
                                </div>

                                @if (filled($this->recordingUrls[$qId] ?? null))
                                    <div class="pt-2">
                                        <p class="mb-1 text-xs font-medium text-success-600 dark:text-success-400">
                                            Rekaman Tersimpan:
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
                                    placeholder="Tuliskan jawaban Anda di sini..."
                                    class="select-text w-full rounded-lg border-gray-300 p-4 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                ></textarea>
                            </div>
                        @endif

                        {{-- Prev / Next Navigation --}}
                        <div class="flex items-center justify-between border-t border-gray-100 pt-4 dark:border-gray-800">
                            <x-filament::button
                                type="button"
                                color="gray"
                                wire:click="goToQuestion({{ $this->currentIndex - 1 }})"
                                :disabled="$this->currentIndex <= 0"
                                x-bind:disabled="isRecording || isAnyUploading()"
                            >
                                Sebelumnya
                            </x-filament::button>

                            @if ($this->currentIndex < $totalQuestions - 1)
                                <x-filament::button
                                    type="button"
                                    color="primary"
                                    wire:click="goToQuestion({{ $this->currentIndex + 1 }})"
                                    x-bind:disabled="isRecording || isAnyUploading()"
                                >
                                    Selanjutnya
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="success"
                                    wire:click="mountAction('submit')"
                                    x-bind:disabled="isRecording || isAnyUploading()"
                                >
                                    Kumpulkan Assessment
                                </x-filament::button>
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

                // Langsung minta izin mikrofon saat kuis dibuka
                if (this.requiresMic) {
                    this.requestMicPermission();
                } else {
                    this.micStatus = 'granted';
                }

                // Monitor perubahan Fullscreen
                document.addEventListener('fullscreenchange', () => {
                    const wasFullscreen = this.isFullscreen;
                    this.syncFullscreenState();

                    if (wasFullscreen && !this.isFullscreen) {
                        this.triggerViolation('exit_fullscreen');
                    }
                });

                // Monitor pindah tab / minimize browser
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        this.triggerViolation('tab_switch');
                    }
                });

                // Blokir shortcut DevTools, View Source, Copy, dan Print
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
                    this.micErrorMessage = 'Browser Anda tidak mendukung perekaman audio. Gunakan Chrome/Safari/Edge terbaru.';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach((track) => track.stop());
                    this.micStatus = 'granted';
                    this.micErrorMessage = '';
                } catch (err) {
                    this.micStatus = 'denied';
                    this.micErrorMessage = 'Akses mikrofon diperlukan untuk soal rekaman suara. Klik "Izinkan Mikrofon" atau aktifkan lewat ikon gembok di bilah alamat browser.';
                }
            },

            syncFullscreenState() {
                this.isFullscreen = Boolean(document.fullscreenElement);
            },

            async enterFullscreen() {
                // Minta izin mikrofon juga di sini karena ini adalah klik user gesture pertama
                if (this.requiresMic && this.micStatus !== 'granted') {
                    this.requestMicPermission(true);
                }

                try {
                    if (!document.fullscreenElement) {
                        await document.documentElement.requestFullscreen();
                    }
                    this.syncFullscreenState();
                } catch (err) {
                    alert('Browser menolak mode layar penuh otomatis. Tekan F11 atau izinkan fullscreen pada browser Anda.');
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
                    alert('Tidak dapat mengakses mikrofon. Pastikan izin mikrofon browser aktif.');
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
                        alert('Gagal mengunggah rekaman audio. Silakan coba lagi.');
                    }
                );
            }
        }));
    </script>
    @endscript
</x-filament-panels::page>