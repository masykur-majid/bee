@php
    $record = $getRecord();
    $hasAudio = filled($record->recording_path);
    $url = $hasAudio ? asset('storage/' . ltrim((string) $record->recording_path, '/')) : null;
    $answerText = filled($record->answer) ? str(strip_tags((string) $record->answer))->limit(60)->toString() : null;
@endphp

<div style="padding: 4px 0;" onclick="event.stopPropagation()">
    @if ($hasAudio)
        <div
            wire:ignore
            wire:key="audio-{{ $record->getKey() }}-{{ md5((string) $record->recording_path) }}"
            x-data="{
                playing: false,
                unsupported: false,
                current: 0,
                duration: 0,
                fixing: false,
                ready: null,
                get audio() { return this.$refs.audio; },
                init() {
                    const a = this.audio;
                    a.addEventListener('loadedmetadata', () => { this.ready = this.fixDuration(); });
                    a.addEventListener('durationchange', () => { if (!this.fixing) this.setDur(); });
                    a.addEventListener('timeupdate', () => { if (!this.fixing) this.current = a.currentTime || 0; });
                    a.addEventListener('play', () => { this.playing = true; });
                    a.addEventListener('pause', () => { this.playing = false; });
                    a.addEventListener('ended', () => {
                        this.playing = false;
                        this.current = 0;
                        a.currentTime = 0;
                    });
                    a.addEventListener('error', () => {
                        this.unsupported = true;
                        this.playing = false;
                    });
                },
                setDur() {
                    const d = this.audio.duration;
                    if (isFinite(d) && d > 0) this.duration = d;
                },
                async fixDuration() {
                    const a = this.audio;
                    if (isFinite(a.duration) && a.duration > 0) {
                        this.duration = a.duration;
                        return;
                    }
                    // WebM dari MediaRecorder: durasi Infinity, paksa browser menghitung
                    this.fixing = true;
                    await new Promise((resolve) => {
                        const timer = setTimeout(done, 3000);
                        function done() {
                            clearTimeout(timer);
                            a.removeEventListener('timeupdate', onUpdate);
                            resolve();
                        }
                        function onUpdate() {
                            if (isFinite(a.duration)) done();
                        }
                        a.addEventListener('timeupdate', onUpdate);
                        a.currentTime = 1e101;
                    });
                    this.setDur();
                    a.currentTime = 0;
                    this.current = 0;
                    this.fixing = false;
                },
                fmt(s) {
                    if (!isFinite(s) || isNaN(s) || s <= 0) return '0:00';
                    const m = Math.floor(s / 60);
                    const sec = Math.floor(s % 60);
                    return m + ':' + String(sec).padStart(2, '0');
                },
                async toggle() {
                    const a = this.audio;
                    if (!a.paused) {
                        a.pause();
                        return;
                    }
                    if (a.readyState === 0) a.load();
                    if (this.fixing && this.ready) await this.ready;
                    if (window._activeFilamentAudio && window._activeFilamentAudio !== a) {
                        window._activeFilamentAudio.pause();
                    }
                    window._activeFilamentAudio = a;
                    try {
                        await a.play();
                    } catch (err) {
                        if (err && err.name === 'NotSupportedError') this.unsupported = true;
                    }
                },
                seek(e) {
                    if (this.fixing || !(this.duration > 0)) return;
                    const rect = e.currentTarget.getBoundingClientRect();
                    const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                    this.audio.currentTime = ratio * this.duration;
                    this.current = this.audio.currentTime;
                },
                pct() {
                    return this.duration > 0 ? Math.min(100, (this.current / this.duration) * 100) : 0;
                }
            }"
            style="display: inline-flex !important; align-items: center !important; gap: 10px !important; white-space: nowrap !important;"
        >
            <audio x-ref="audio" src="{{ $url }}" preload="metadata" style="display: none;"></audio>

            {{-- Pill Player --}}
            <div
                x-show="!unsupported"
                style="display: inline-flex !important; align-items: center !important; gap: 8px !important; height: 34px !important; width: 205px !important; flex-shrink: 0 !important; border-radius: 9999px !important; border: 1px solid #cbd5e1 !important; background-color: #f8fafc !important; padding: 0 12px 0 6px !important; box-shadow: 0 1px 2px rgba(0,0,0,0.04) !important; box-sizing: border-box !important;"
            >
                <button
                    type="button"
                    x-on:click.prevent.stop="toggle()"
                    style="display: inline-flex !important; align-items: center !important; justify-content: center !important; width: 22px !important; height: 22px !important; flex-shrink: 0 !important; border-radius: 9999px !important; background-color: #1e293b !important; color: #fbbf24 !important; cursor: pointer !important; border: none !important; padding: 0 !important; margin: 0 !important;"
                >
                    <span x-show="!playing" style="font-size: 9px !important; margin-left: 2px !important; line-height: 1 !important;">▶</span>
                    <span x-show="playing" x-cloak style="font-size: 9px !important; font-weight: bold !important; line-height: 1 !important;">❚❚</span>
                </button>

                <span
                    style="flex-shrink: 0 !important; font-family: ui-monospace, SFMono-Regular, Menlo, monospace !important; font-size: 11px !important; font-weight: 600 !important; color: #334155 !important; line-height: 1 !important; white-space: nowrap !important;"
                    x-text="fmt(current) + ' / ' + fmt(duration)"
                ></span>

                <span
                    x-on:click.prevent.stop="seek($event)"
                    style="position: relative !important; display: inline-block !important; width: 65px !important; height: 5px !important; flex-shrink: 0 !important; border-radius: 9999px !important; background-color: #cbd5e1 !important; cursor: pointer !important;"
                >
                    <span
                        x-bind:style="'position: absolute !important; left: 0 !important; top: 0 !important; display: block !important; height: 5px !important; border-radius: 9999px !important; background-color: #f59e0b !important; width: ' + pct() + '% !important;'"
                    >
                        <span
                            style="position: absolute !important; right: -4px !important; top: -2.5px !important; display: block !important; width: 10px !important; height: 10px !important; border-radius: 9999px !important; background-color: #f59e0b !important; box-shadow: 0 1px 2px rgba(0,0,0,0.3) !important;"
                        ></span>
                    </span>
                </span>
            </div>

            {{-- Fallback Safari / Format Tidak Didukung --}}
            <a
                x-show="unsupported"
                x-cloak
                href="{{ $url }}"
                download
                style="display: inline-flex !important; align-items: center !important; justify-content: center !important; height: 34px !important; width: 205px !important; flex-shrink: 0 !important; border-radius: 9999px !important; border: 1px solid #fbbf24 !important; background-color: #fffbeb !important; padding: 0 12px !important; font-size: 11px !important; font-weight: 600 !important; color: #92400e !important; text-decoration: none !important; box-sizing: border-box !important;"
            >
                Download Audio
            </a>

            {{-- Attempts --}}
            <span style="font-size: 12px !important; color: #4b5563 !important; flex-shrink: 0 !important; white-space: nowrap !important;">
                attempts: <strong>{{ $record->attempts_used }}/{{ $record->question?->max_attempts }}</strong>
            </span>
        </div>
    @elseif ($answerText)
        <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
            {{ $answerText }}
        </span>
    @else
        <span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10">
            (Kosong)
        </span>
    @endif

    @if (filled($record->teacher_feedback))
        <div class="mt-1 text-xs text-gray-500">
            Feedback: {{ str($record->teacher_feedback)->limit(45) }}
        </div>
    @endif
</div>