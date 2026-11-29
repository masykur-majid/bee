<x-filament-panels::page>
    @php
        $questions = $record->questions;
        $totalQuestions = $questions->count();
        $answeredCount = collect($answers)->filter(fn ($val) => filled($val))->count();
    @endphp

    <div
        x-data="assessmentRunner({{ (int) $remainingSeconds }})"
        x-init="startTimer()"
        class="space-y-6"
    >
        {{-- Sticky Top Status & Timer Bar --}}
        <div class="sticky top-16 z-20 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                            Progress: {{ $answeredCount }} / {{ $totalQuestions }} Answered
                        </span>
                        <span
                            class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300"
                            x-text="saveStatus"
                        ></span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Duration: {{ $record->duration_minutes }} Minutes
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">
                        Time Remaining:
                    </span>
                    <div
                        class="rounded-lg px-3.5 py-1.5 font-mono text-lg font-bold tracking-wider ring-1 transition-colors"
                        :class="remaining <= 300
                            ? 'bg-danger-50 text-danger-600 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/30'
                            : 'bg-primary-50 text-primary-600 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30'"
                        x-text="formatTime(remaining)"
                    ></div>
                </div>
            </div>

            {{-- Progress Bar --}}
            <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                <div
                    class="h-full bg-primary-600 transition-all duration-300"
                    style="width: {{ $totalQuestions > 0 ? round(($answeredCount / $totalQuestions) * 100) : 0 }}%"
                ></div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            {{-- Main Question Area (3 Columns) --}}
            <div class="space-y-6 lg:col-span-3">
                @foreach ($questions as $index => $question)
                    @php
                        $typeValue = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;
                        $maxAttempts = (int) ($question->max_attempts ?? 3);
                        $used = (int) ($attemptsUsed[$question->id] ?? 0);
                        $maxDuration = (int) ($question->max_duration_seconds ?? 30);
                        $initialPreviewUrl = $recordingUrls[$question->id] ?? '';
                        $audioUrl = filled($question->audio_path)
                            ? \Illuminate\Support\Facades\Storage::disk('public')->url($question->audio_path)
                            : '';
                    @endphp

                    <div
                        wire:key="question-card-{{ $question->id }}"
                        x-show="$wire.currentIndex === {{ $index }}"
                        x-cloak
                        class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                    >
                        {{-- Question Header --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 dark:border-white/10">
                            <div class="flex items-center gap-2.5">
                                <span class="rounded-lg bg-primary-50 px-3 py-1 text-sm font-bold text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                                    Question {{ $index + 1 }} of {{ $totalQuestions }}
                                </span>
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                    {{ $question->max_score }} Points
                                </span>
                            </div>

                            <span class="text-xs font-medium uppercase tracking-wider text-gray-400">
                                {{ str_replace('_', ' ', $typeValue) }}
                            </span>
                        </div>

                        {{-- Question Prompt (Rich HTML rendered properly) --}}
                        <div class="prose mt-5 max-w-none text-base leading-relaxed text-gray-900 dark:prose-invert dark:text-gray-100">
                            {!! $question->prompt !!}
                        </div>

                        {{-- Optional Listening Audio Player --}}
                        @if (filled($audioUrl))
                            <div
                                wire:ignore
                                x-data="listeningPlayer({{ $question->id }}, {{ $used }}, {{ $maxAttempts }})"
                                class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5"
                            >
                                <audio
                                    x-ref="player"
                                    src="{{ $audioUrl }}"
                                    preload="auto"
                                    x-on:timeupdate="updateProgress()"
                                    x-on:ended="onEnded()"
                                    x-on:error="onError()"
                                ></audio>

                                <div class="flex flex-wrap items-center justify-between gap-4">
                                    <button
                                        type="button"
                                        x-on:click="playAudio()"
                                        :disabled="isPlaying || used >= max"
                                        class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <span x-text="isPlaying ? 'Playing Audio...' : (used >= max ? 'No Plays Remaining' : 'Play Audio')"></span>
                                    </button>

                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                        Plays used: <strong x-text="used"></strong> / <span x-text="max"></span>
                                    </span>
                                </div>

                                <p x-show="errorMessage" x-text="errorMessage" class="mt-2 text-xs font-medium text-danger-600"></p>

                                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                    <div class="h-full bg-primary-600 transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                                </div>
                            </div>
                        @endif

                        {{-- Answer Input Area --}}
                        <div class="mt-6">
                            @if (in_array($typeValue, [\App\Enums\QuestionType::MultipleChoice->value, 'listening'], true))
                                <div class="space-y-2.5">
                                    @foreach ($question->options ?? [] as $optionKey => $optionText)
                                        @php
                                            $isSelected = ($answers[$question->id] ?? null) === (string) $optionKey;
                                        @endphp
                                        <button
                                            type="button"
                                            x-on:click="markSaving(); await $wire.saveTextAnswer({{ $question->id }}, '{{ $optionKey }}'); markSaved();"
                                            class="flex w-full items-start gap-3.5 rounded-xl border p-4 text-left transition {{ $isSelected
                                                ? 'border-primary-600 bg-primary-50/70 ring-1 ring-primary-600 dark:border-primary-400 dark:bg-primary-400/10'
                                                : 'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5' }}"
                                        >
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-sm font-bold {{ $isSelected
                                                ? 'bg-primary-600 text-white'
                                                : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">
                                                {{ $optionKey }}
                                            </span>
                                            <span class="pt-0.5 text-sm text-gray-800 dark:text-gray-200">
                                                {{ $optionText }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @elseif (in_array($typeValue, [\App\Enums\QuestionType::Audio->value, 'speaking'], true))
                                <div
                                    x-data="audioRecorder({{ $question->id }}, {{ $maxDuration }}, {{ $used }}, {{ $maxAttempts }}, '{{ e($initialPreviewUrl) }}')"
                                    class="space-y-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <button
                                                type="button"
                                                x-show="!isRecording"
                                                x-on:click="startRecording()"
                                                :disabled="isUploading || used >= maxAttempts"
                                                class="rounded-lg bg-danger-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-danger-500 disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <span x-text="isUploading ? 'Saving Recording...' : (used >= maxAttempts ? 'No Attempts Left' : 'Start Recording')"></span>
                                            </button>

                                            <button
                                                type="button"
                                                x-show="isRecording"
                                                x-cloak
                                                x-on:click="stopRecording()"
                                                class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow-sm dark:bg-white dark:text-gray-900"
                                            >
                                                Stop Recording (<span x-text="secondsLeft"></span>s)
                                            </button>
                                        </div>

                                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                            Attempts used: <strong x-text="used"></strong> / {{ $maxAttempts }} (Max {{ $maxDuration }}s)
                                        </span>
                                    </div>

                                    <p x-show="errorMessage" x-text="errorMessage" class="text-xs font-medium text-danger-600"></p>

                                    <div x-show="localPreviewUrl !== ''" x-cloak class="border-t border-gray-200 pt-3 dark:border-white/10">
                                        <p class="mb-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                                            Recorded Audio Preview:
                                        </p>
                                        <audio controls preload="metadata" class="h-10 w-full max-w-md" :src="localPreviewUrl"></audio>
                                    </div>
                                </div>
                            @else
                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Your Answer
                                    </label>
                                    <textarea
                                        rows="5"
                                        placeholder="Write your answer here..."
                                        x-on:input="markSaving()"
                                        x-on:change="await $wire.saveTextAnswer({{ $question->id }}, $event.target.value); markSaved();"
                                        class="w-full rounded-xl border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                                    >{{ $answers[$question->id] ?? '' }}</textarea>
                                </div>
                            @endif
                        </div>

                        {{-- Bottom Previous / Next Navigation --}}
                        <div class="mt-6 flex items-center justify-between border-t border-gray-100 pt-4 dark:border-white/10">
                            <x-filament::button
                                type="button"
                                color="gray"
                                :disabled="$index === 0"
                                wire:click="goToQuestion({{ $index - 1 }})"
                            >
                                Previous
                            </x-filament::button>

                            @if ($index < $totalQuestions - 1)
                                <x-filament::button
                                    type="button"
                                    wire:click="goToQuestion({{ $index + 1 }})"
                                >
                                    Next Question
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="success"
                                    wire:click="mountAction('submit')"
                                >
                                    Finish & Submit
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Question Navigator Sidebar (1 Column) --}}
            <div class="space-y-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                        Question Navigator
                    </h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Click a number to jump to that question.
                    </p>

                    <div class="mt-4 grid grid-cols-5 gap-2">
                        @foreach ($questions as $index => $q)
                            @php
                                $isCurrent = $currentIndex === $index;
                                $isAnswered = filled($answers[$q->id] ?? null);
                            @endphp
                            <button
                                type="button"
                                wire:click="goToQuestion({{ $index }})"
                                class="flex h-10 w-full items-center justify-center rounded-lg text-sm font-semibold transition {{ $isCurrent
                                    ? 'bg-primary-600 text-white ring-2 ring-primary-600 ring-offset-2 dark:ring-offset-gray-900'
                                    : ($isAnswered
                                        ? 'bg-success-50 text-success-700 ring-1 ring-success-600/30 dark:bg-success-400/10 dark:text-success-400'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300') }}"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 space-y-2 border-t border-gray-100 pt-4 text-xs text-gray-600 dark:border-white/10 dark:text-gray-400">
                        <div class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded bg-primary-600"></span>
                            <span>Current Question</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded bg-success-100 ring-1 ring-success-600/40 dark:bg-success-400/20"></span>
                            <span>Answered ({{ $answeredCount }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded bg-gray-200 dark:bg-white/10"></span>
                            <span>Unanswered ({{ $totalQuestions - $answeredCount }})</span>
                        </div>
                    </div>

                    <div class="mt-5">
                        <x-filament::button
                            type="button"
                            class="w-full"
                            wire:click="mountAction('submit')"
                        >
                            Submit Assessment
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('assessmentRunner', (initialRemaining) => ({
                remaining: initialRemaining,
                saveStatus: 'All changes saved',
                interval: null,
                formatTime(seconds) {
                    if (seconds <= 0) return '00:00:00';
                    const hrs = Math.floor(seconds / 3600);
                    const mins = Math.floor((seconds % 3600) / 60);
                    const secs = seconds % 60;
                    return [hrs, mins, secs].map(v => v < 10 ? '0' + v : v).join(':');
                },
                startTimer() {
                    this.interval = setInterval(() => {
                        if (this.remaining > 0) {
                            this.remaining--;
                        } else {
                            clearInterval(this.interval);
                            this.$wire.submitAssessment(true);
                        }
                    }, 1000);
                },
                markSaving() {
                    this.saveStatus = 'Saving...';
                },
                markSaved() {
                    this.saveStatus = 'Saved just now';
                }
            }));

            Alpine.data('listeningPlayer', (questionId, initialUsed, maxPlays) => ({
                used: initialUsed,
                max: maxPlays,
                isPlaying: false,
                progress: 0,
                hasLoadError: false,
                errorMessage: '',
                onError() {
                    this.hasLoadError = true;
                    this.errorMessage = 'Audio file not found in public/storage. Run "php artisan storage:link" and re-upload the audio.';
                },
                async playAudio() {
                    if (this.isPlaying || this.used >= this.max) return;

                    if (this.hasLoadError || this.$refs.player.networkState === 3) {
                        this.onError();
                        return;
                    }

                    this.errorMessage = '';

                    try {
                        await this.$refs.player.play();
                        const allowed = await this.$wire.recordAttempt(questionId);
                        if (!allowed) {
                            this.$refs.player.pause();
                            this.$refs.player.currentTime = 0;
                            return;
                        }
                        this.used++;
                        this.isPlaying = true;
                    } catch (e) {
                        this.errorMessage = 'Failed to play audio file. Check storage link or file format.';
                    }
                },
                updateProgress() {
                    const p = this.$refs.player;
                    if (p && p.duration && !isNaN(p.duration)) {
                        this.progress = Math.round((p.currentTime / p.duration) * 100);
                    }
                },
                onEnded() {
                    this.isPlaying = false;
                    this.progress = 0;
                }
            }));

            Alpine.data('audioRecorder', (questionId, maxDuration, initialUsed, maxAttempts, initialPreview) => ({
                isRecording: false,
                isUploading: false,
                secondsLeft: maxDuration,
                maxDuration: maxDuration,
                used: initialUsed,
                maxAttempts: maxAttempts,
                mediaRecorder: null,
                chunks: [],
                recTimer: null,
                localPreviewUrl: initialPreview,
                errorMessage: '',
                getSupportedMimeType() {
                    const types = [
                        'audio/webm;codecs=opus',
                        'audio/webm',
                        'audio/ogg;codecs=opus',
                        'audio/mp4',
                    ];
                    return types.find(type => window.MediaRecorder && MediaRecorder.isTypeSupported(type)) || '';
                },
                async startRecording() {
                    if (this.isRecording || this.isUploading || this.used >= this.maxAttempts) return;
                    this.errorMessage = '';

                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.errorMessage = 'Browser blocks microphone access. Make sure you are using HTTPS or localhost.';
                        return;
                    }

                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({
                            audio: {
                                echoCancellation: true,
                                noiseSuppression: true,
                                autoGainControl: true,
                            }
                        });

                        this.chunks = [];
                        const mimeType = this.getSupportedMimeType();
                        this.mediaRecorder = mimeType
                            ? new MediaRecorder(stream, { mimeType })
                            : new MediaRecorder(stream);

                        this.mediaRecorder.ondataavailable = (e) => {
                            if (e.data && e.data.size > 0) {
                                this.chunks.push(e.data);
                            }
                        };

                        this.mediaRecorder.onstop = () => {
                            stream.getTracks().forEach(track => track.stop());

                            const finalMime = this.mediaRecorder.mimeType || 'audio/webm';
                            const ext = finalMime.includes('mp4') ? 'm4a' : (finalMime.includes('ogg') ? 'ogg' : 'webm');
                            const blob = new Blob(this.chunks, { type: finalMime });

                            if (blob.size === 0) {
                                this.errorMessage = 'No audio data captured. Please check your microphone input device.';
                                return;
                            }

                            this.localPreviewUrl = URL.createObjectURL(blob);

                            const file = new File([blob], `recording-${Date.now()}.${ext}`, { type: finalMime });
                            this.isUploading = true;
                            this.markSaving();

                            this.$wire.upload(
                                'audioBlob',
                                file,
                                () => {
                                    this.$wire.saveRecordedAudio(questionId).then(() => {
                                        this.isUploading = false;
                                        this.used++;
                                        this.markSaved();
                                    });
                                },
                                () => {
                                    this.isUploading = false;
                                    this.errorMessage = 'Failed to upload recording to server.';
                                }
                            );
                        };

                        this.mediaRecorder.start(250);
                        this.isRecording = true;
                        this.secondsLeft = this.maxDuration;

                        this.recTimer = setInterval(() => {
                            this.secondsLeft--;
                            if (this.secondsLeft <= 0) {
                                this.stopRecording();
                            }
                        }, 1000);
                    } catch (err) {
                        this.errorMessage = 'Microphone access denied or no microphone found.';
                    }
                },
                stopRecording() {
                    if (!this.isRecording) return;
                    clearInterval(this.recTimer);
                    this.isRecording = false;
                    if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                        this.mediaRecorder.stop();
                    }
                }
            }));
        });
    </script>
</x-filament-panels::page>