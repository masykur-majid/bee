<x-filament-panels::page>
    <div class="asmt-scope space-y-6 text-[#183153] dark:text-slate-100">
        @php
            $questions = $this->orderedQuestions;
            $activeQ = $this->activeQuestion;
            $ungradedMap = $this->ungradedCounts;
            $activeIdx = $questions->search(fn ($q) => $q->id === $activeQ?->id);
            $prevQ = ($activeIdx !== false && $activeIdx > 0) ? $questions->get($activeIdx - 1) : null;
            $nextQ = ($activeIdx !== false && $activeIdx < $questions->count() - 1) ? $questions->get($activeIdx + 1) : null;
        @endphp

        @if ($questions->isEmpty())
            <div class="asmt-empty-box">
                <p class="text-sm font-extrabold uppercase tracking-wide">Belum ada soal pada assessment ini.</p>
            </div>
        @else
            {{-- 1. STICKY QUESTION STEPPER BAR --}}
            <div class="sticky top-16 z-20 border-[1.5px] border-[#183153] border-t-4 bg-white p-4 dark:border-slate-500 dark:border-t-[#ffd43b] dark:bg-[#162032]">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                        Pilih Nomor Soal ({{ $questions->count() }} Soal)
                    </span>

                    <label class="inline-flex cursor-pointer items-center gap-2 border-[1.5px] border-[#183153] bg-[#f8fafc] px-3 py-1 text-xs font-extrabold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <input
                            type="checkbox"
                            wire:model.live="onlyUngraded"
                            class="h-3.5 w-3.5 border-[1.5px] border-[#183153] text-[#183153] focus:ring-0"
                        />
                        <span>Tampilkan Hanya yang Belum Dinilai</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($questions as $q)
                        @php
                            $isActive = $activeQ && $activeQ->id === $q->id;
                            $ungradedCount = $ungradedMap[$q->id] ?? 0;
                        @endphp
                        <button
                            type="button"
                            wire:key="grade-step-{{ $q->id }}"
                            wire:click="selectQuestion({{ $q->id }})"
                            class="inline-flex items-center gap-1.5 border-[1.5px] px-3 py-1.5 text-xs font-extrabold transition
                                {{ $isActive
                                    ? 'border-[#183153] bg-[#ffd43b] text-[#183153]'
                                    : ($ungradedCount > 0
                                        ? 'border-[#183153] bg-white text-[#183153] hover:bg-amber-50 dark:border-slate-500 dark:bg-slate-900 dark:text-white'
                                        : 'border-[#183153] bg-[#51cf66]/25 text-[#183153] hover:bg-[#51cf66]/40 dark:border-emerald-500 dark:bg-emerald-950 dark:text-emerald-200') }}"
                        >
                            <span>Q{{ $q->display_number }}</span>
                            @if ($ungradedCount > 0)
                                <span class="border border-[#183153] bg-[#ff6b6b] px-1.5 py-0.2 text-[10px] font-extrabold text-[#183153]">
                                    {{ $ungradedCount }}
                                </span>
                            @else
                                <span class="text-[10px] font-extrabold text-emerald-700 dark:text-emerald-400">&#10003;</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- 2. KARTU KONTEKS SOAL AKTIF (PROMPT + AUDIO + KUNCI JAWABAN) --}}
            @if ($activeQ)
                @php
                    $qType = $activeQ->type instanceof \BackedEnum ? $activeQ->type->value : (string) $activeQ->type;
                    $section = $activeQ->section;
                    $audioPath = $activeQ->audio_path ?: $section?->audio_path;
                    $audioUrl = filled($audioPath) ? '/storage/' . ltrim($audioPath, '/') : null;
                @endphp

                <div class="asmt-card-accent space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-600">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="asmt-badge asmt-badge-section">
                                Question #{{ $activeQ->display_number }}
                            </span>
                            <span class="asmt-badge asmt-badge-standalone">
                                {{ strtoupper($qType) }}
                            </span>
                            @if ($section)
                                <span class="border-[1.5px] border-[#183153] bg-[#f8fafc] px-2.5 py-0.5 text-xs font-extrabold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    Section: {{ $section->title }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="border-[1.5px] border-[#183153] bg-[#183153] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#ffd43b]">
                                Bobot Maks: {{ number_format((float) $activeQ->max_score, 0) }} Pts
                            </span>
                        </div>
                    </div>

                    {{-- Prompt Pertanyaan --}}
                    <div class="prose max-w-none border-[1.5px] border-slate-300 bg-[#f8fafc] p-4 text-sm text-[#183153] dark:prose-invert dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        {!! str($activeQ->prompt ?? '')->sanitizeHtml() !!}
                    </div>

                    {{-- Audio Referensi Guru (Jika ada) --}}
                    @if ($audioUrl)
                        <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3 dark:border-slate-600 dark:bg-slate-900">
                            <p class="mb-1.5 text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                                Audio Referensi Soal:
                            </p>
                            <audio controls class="w-full" src="{{ $audioUrl }}"></audio>
                        </div>
                    @endif

                    {{-- Kunci Jawaban / Rubrik Penilaian --}}
                    @if (filled($activeQ->correct_answer))
                        <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#51cf66] bg-emerald-50/60 p-3.5 dark:border-slate-600 dark:bg-emerald-950/30">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                Kunci Jawaban / Rubrik Penilaian:
                            </p>
                            <p class="mt-1 text-sm font-bold text-[#183153] dark:text-white">
                                {{ $activeQ->correct_answer }}
                            </p>
                        </div>
                    @endif
                </div>

                {{-- 3. DAFTAR JAWABAN SISWA UNTUK SOAL INI --}}
                @php
                    $submissions = $this->activeSubmissions;
                @endphp

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#183153] dark:text-white">
                            Daftar Jawaban Siswa ({{ $submissions->count() }})
                        </h3>
                    </div>

                    @if ($submissions->isEmpty())
                        <div class="asmt-empty-box">
                            <p class="text-sm font-extrabold uppercase tracking-wide">
                                {{ $this->onlyUngraded ? 'Semua jawaban siswa untuk soal ini sudah dinilai!' : 'Belum ada siswa yang mengumpulkan jawaban untuk soal ini.' }}
                            </p>
                        </div>
                    @else
                        @foreach ($submissions as $sub)
                            @php
                                $studentName = $sub->user?->name ?? 'Siswa #' . ($sub->user_id ?? '-');
                                $recordingUrl = filled($sub->recording_path) ? '/storage/' . ltrim($sub->recording_path, '/') : null;
                                $isGraded = $sub->score !== null;
                            @endphp

                            <div
                                wire:key="sub-grade-card-{{ $sub->id }}"
                                class="border-[1.5px] border-[#183153] bg-white p-5 dark:border-slate-500 dark:bg-[#162032] {{ $isGraded ? 'border-l-4 border-l-[#51cf66]' : 'border-l-4 border-l-[#ffd43b]' }}"
                            >
                                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                                    {{-- Kolom Kiri: Identitas & Jawaban Siswa --}}
                                    <div class="space-y-3 lg:col-span-7">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-slate-200 pb-2 dark:border-slate-700">
                                            <span class="text-sm font-extrabold text-[#183153] dark:text-white">
                                                {{ $studentName }}
                                            </span>
                                            <span class="asmt-badge {{ $isGraded ? 'asmt-badge-done' : 'asmt-badge-section' }}">
                                                {{ $isGraded ? 'Sudah Dinilai' : 'Perlu Dinilai' }}
                                            </span>
                                        </div>

                                        @if ($recordingUrl)
                                            <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3 dark:border-slate-600 dark:bg-slate-900">
                                                <p class="mb-1.5 text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-slate-300">
                                                    Rekaman Suara Siswa ({{ $sub->attempts_used ?? 1 }}x percobaan):
                                                </p>
                                                <audio controls class="w-full" src="{{ $recordingUrl }}"></audio>
                                            </div>
                                        @elseif (filled($sub->answer))
                                            <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5 text-sm font-medium text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                {{ $sub->answer }}
                                            </div>
                                        @else
                                            <div class="border-[1.5px] border-dashed border-slate-400 bg-slate-50 p-3 text-xs font-bold italic text-slate-500 dark:border-slate-700 dark:bg-slate-900/50">
                                                (Siswa tidak mengisi jawaban)
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Kolom Kanan: Input Nilai & Feedback --}}
                                    <div class="space-y-3 border-t-[1.5px] border-[#183153] pt-3 lg:col-span-5 lg:border-l-[1.5px] lg:border-t-0 lg:pl-5 lg:pt-0 dark:border-slate-600">
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <label class="text-xs font-extrabold uppercase tracking-wider">
                                                    Skor (0 – {{ number_format((float) $activeQ->max_score, 0) }})
                                                </label>
                                                <button
                                                    type="button"
                                                    wire:click="giveFullScore({{ $sub->id }})"
                                                    class="border border-[#183153] bg-[#ffd43b] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#183153] hover:bg-[#ffe066]"
                                                >
                                                    Skor Penuh ({{ number_format((float) $activeQ->max_score, 0) }})
                                                </button>
                                            </div>
                                            <input
                                                type="number"
                                                step="0.5"
                                                min="0"
                                                max="{{ $activeQ->max_score }}"
                                                wire:model="scores.{{ $sub->id }}"
                                                wire:change="saveSubmissionGrade({{ $sub->id }})"
                                                placeholder="Masukkan nilai..."
                                                class="asmt-input font-mono font-extrabold"
                                            />
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-extrabold uppercase tracking-wider">
                                                Catatan / Feedback Guru (Opsional)
                                            </label>
                                            <textarea
                                                rows="2"
                                                wire:model="feedbacks.{{ $sub->id }}"
                                                wire:blur="saveSubmissionGrade({{ $sub->id }})"
                                                placeholder="Tulis feedback untuk siswa..."
                                                class="asmt-input text-xs"
                                            ></textarea>
                                        </div>

                                        <div class="flex justify-end">
                                            <button
                                                type="button"
                                                wire:click="saveSubmissionGrade({{ $sub->id }})"
                                                class="asmt-btn asmt-btn-sm asmt-btn-success"
                                            >
                                                Simpan Nilai
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- 4. NAVIGASI PREV / NEXT SOAL --}}
                <div class="flex items-center justify-between border-[1.5px] border-[#183153] bg-white px-5 py-4 dark:border-slate-500 dark:bg-[#162032]">
                    @if ($prevQ)
                        <button
                            type="button"
                            wire:click="selectQuestion({{ $prevQ->id }})"
                            class="asmt-btn asmt-btn-outline"
                        >
                            &larr; Soal Sebelumnya (Q{{ $prevQ->display_number }})
                        </button>
                    @else
                        <div></div>
                    @endif

                    @if ($nextQ)
                        <button
                            type="button"
                            wire:click="selectQuestion({{ $nextQ->id }})"
                            class="asmt-btn asmt-btn-primary"
                        >
                            Soal Berikutnya (Q{{ $nextQ->display_number }}) &rarr;
                        </button>
                    @else
                        <a
                            href="{{ \App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment::getUrl(['record' => $this->record]) }}"
                            class="asmt-btn asmt-btn-success"
                        >
                            Selesai Menilai &#10003;
                        </a>
                    @endif
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>