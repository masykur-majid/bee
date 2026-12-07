<x-filament-panels::page>
    <div class="asmt-scope space-y-6 text-[#183153] dark:text-slate-100">
        @php
            $completions = $this->completions;
            $activeComp = $this->activeCompletion;
            $questions = $this->orderedQuestions;
            $submissionsMap = $this->activeStudentSubmissions;
            $maxTotalScore = $questions->sum(fn ($q) => (float) $q->max_score);

            $activeIdx = $completions->search(fn ($c) => $c->user_id === $activeComp?->user_id);
            $prevComp = ($activeIdx !== false && $activeIdx > 0) ? $completions->get($activeIdx - 1) : null;
            $nextComp = ($activeIdx !== false && $activeIdx < $completions->count() - 1) ? $completions->get($activeIdx + 1) : null;
        @endphp

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- SIDEBAR KIRI: DAFTAR SISWA --}}
            <div class="space-y-3 lg:col-span-4">
                <div class="border-[1.5px] border-[#183153] border-t-4 bg-white p-4 dark:border-slate-500 dark:border-t-[#ffd43b] dark:bg-[#162032]">
                    <div class="mb-3 flex items-center justify-between border-b-[1.5px] border-[#183153] pb-2 dark:border-slate-600">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                            Daftar Siswa ({{ $completions->count() }})
                        </h3>
                    </div>

                    <div class="space-y-2.5">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="searchStudent"
                            placeholder="Cari nama siswa..."
                            class="asmt-input text-xs font-bold"
                        />

                        <label class="flex cursor-pointer items-center gap-2 border-[1.5px] border-[#183153] bg-[#f8fafc] px-3 py-1.5 text-xs font-extrabold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <input
                                type="checkbox"
                                wire:model.live="onlyNeedsGrading"
                                class="h-3.5 w-3.5 border-[1.5px] border-[#183153] text-[#183153] focus:ring-0"
                            />
                            <span>Hanya yang Perlu Dinilai</span>
                        </label>
                    </div>

                    <div class="mt-4 max-h-[68vh] space-y-2 overflow-y-auto pr-1">
                        @forelse ($completions as $comp)
                            @php
                                $isSelected = $activeComp && (int) $activeComp->user_id === (int) $comp->user_id;
                                $isAllGraded = $comp->ungraded_count === 0;
                            @endphp
                            <button
                                type="button"
                                wire:key="student-item-{{ $comp->id }}"
                                wire:click="selectStudent({{ $comp->user_id }})"
                                class="w-full border-[1.5px] p-3 text-left transition
                                    {{ $isSelected
                                        ? 'border-[#183153] border-l-4 bg-[#ffd43b] text-[#183153]'
                                        : 'border-[#183153] bg-white text-[#183153] hover:bg-amber-50/60 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-extrabold">
                                            {{ $comp->user?->name ?? 'Siswa #' . $comp->user_id }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] font-bold opacity-80">
                                            Dinilai: {{ $comp->graded_count }}/{{ $comp->total_questions }} soal
                                            @if ($comp->tab_switches > 0)
                                                &bull; Pelanggaran: {{ $comp->tab_switches }}x
                                            @endif
                                        </p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <span class="block font-mono text-sm font-extrabold">
                                            {{ number_format((float) ($comp->final_score ?? 0), 1) }}
                                        </span>
                                        <span class="mt-0.5 inline-block border border-[#183153] px-1.5 py-0.2 text-[10px] font-extrabold uppercase {{ $isAllGraded ? 'bg-[#51cf66] text-[#183153]' : 'bg-[#ff6b6b] text-[#183153]' }}">
                                            {{ $isAllGraded ? 'Selesai' : $comp->ungraded_count . ' Belum' }}
                                        </span>
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="asmt-empty-box py-6">
                                <p class="text-xs font-extrabold uppercase">Tidak ada data siswa ditemukan.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- PANEL KANAN: LEMBAR JAWABAN SISWA TERPILIH --}}
            <div class="space-y-5 lg:col-span-8">
                @if (! $activeComp)
                    <div class="asmt-empty-box">
                        <p class="text-sm font-extrabold uppercase tracking-wide">
                            Pilih salah satu siswa di panel kiri untuk melihat dan menilai seluruh jawabannya.
                        </p>
                    </div>
                @else
                    {{-- HEADER PROFIL & TOTAL NILAI SISWA --}}
                    <div class="asmt-card-accent">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <span class="asmt-badge asmt-badge-section">Lembar Jawaban Siswa</span>
                                <h2 class="mt-1.5 text-lg font-extrabold text-[#183153] dark:text-white">
                                    {{ $activeComp->user?->name ?? 'Siswa #' . $activeComp->user_id }}
                                </h2>
                                <p class="mt-0.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                    Selesai: {{ $activeComp->completed_at?->format('d M Y, H:i') ?? '-' }}
                                    &bull; Tab Warnings: <strong>{{ (int) $activeComp->tab_switches }}x</strong>
                                </p>
                            </div>

                            <div class="border-[1.5px] border-[#183153] bg-[#183153] px-4 py-2.5 text-right text-[#ffd43b]">
                                <span class="block text-[10px] font-extrabold uppercase tracking-wider opacity-85">
                                    Total Skor Akhir
                                </span>
                                <span class="font-mono text-xl font-extrabold">
                                    {{ number_format((float) ($activeComp->final_score ?? 0), 1) }}
                                    <span class="text-xs font-bold text-white">/ {{ number_format($maxTotalScore, 0) }} Pts</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- DAFTAR SELURUH SOAL & JAWABAN SISWA INI --}}
                    <div class="space-y-4">
                        @foreach ($questions as $question)
                            @php
                                $qId = $question->id;
                                $qType = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;
                                $sub = $submissionsMap->get($qId);
                                $isGraded = $sub && $sub->score !== null;
                                $recordingUrl = ($sub && filled($sub->recording_path))
                                    ? '/storage/' . ltrim($sub->recording_path, '/')
                                    : null;
                                $audioRefPath = $question->audio_path ?: $question->section?->audio_path;
                                $audioRefUrl = filled($audioRefPath) ? '/storage/' . ltrim($audioRefPath, '/') : null;
                            @endphp

                            <div
                                wire:key="student-q-card-{{ $activeComp->user_id }}-{{ $qId }}"
                                class="border-[1.5px] border-[#183153] bg-white p-5 dark:border-slate-500 dark:bg-[#162032] {{ $isGraded ? 'border-l-4 border-l-[#51cf66]' : 'border-l-4 border-l-[#ffd43b]' }}"
                            >
                                {{-- Header Nomor Soal --}}
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-[#183153] pb-2.5 dark:border-slate-700">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="asmt-badge asmt-badge-section">
                                            Soal #{{ $question->display_number }}
                                        </span>
                                        <span class="asmt-badge asmt-badge-standalone">
                                            {{ strtoupper($qType) }}
                                        </span>
                                        @if ($question->section)
                                            <span class="border border-[#183153] bg-[#f8fafc] px-2 py-0.5 text-[11px] font-bold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                                {{ $question->section->title }}
                                            </span>
                                        @endif
                                    </div>

                                    <span class="asmt-badge {{ $isGraded ? 'asmt-badge-done' : 'asmt-badge-section' }}">
                                        {{ $isGraded ? 'Dinilai: ' . number_format((float) $sub->score, 1) . ' / ' . number_format((float) $question->max_score, 0) . ' Pts' : 'Belum Dinilai (Maks ' . number_format((float) $question->max_score, 0) . ' Pts)' }}
                                    </span>
                                </div>

                                {{-- Prompt Soal --}}
                                <div class="prose mb-3 max-w-none border-[1.5px] border-slate-300 bg-[#f8fafc] p-3.5 text-xs text-[#183153] dark:prose-invert dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                    {!! str($question->prompt ?? '')->sanitizeHtml() !!}
                                </div>

                                @if ($audioRefUrl)
                                    <div class="mb-3 border-[1.5px] border-slate-300 bg-[#f8fafc] p-2.5 dark:border-slate-700 dark:bg-slate-900">
                                        <p class="mb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Audio Referensi Soal:
                                        </p>
                                        <audio controls class="h-8 w-full" src="{{ $audioRefUrl }}"></audio>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                                    {{-- Jawaban Siswa + Kunci Jawaban --}}
                                    <div class="space-y-2.5 lg:col-span-7">
                                        <div>
                                            <p class="mb-1 text-[11px] font-extrabold uppercase tracking-wider text-[#183153] dark:text-[#ffd43b]">
                                                Jawaban Siswa:
                                            </p>

                                            @if ($recordingUrl)
                                                <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3 dark:border-slate-600 dark:bg-slate-900">
                                                    <p class="mb-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                                        Rekaman Suara ({{ $sub->attempts_used ?? 1 }}x percobaan):
                                                    </p>
                                                    <audio controls class="w-full" src="{{ $recordingUrl }}"></audio>
                                                </div>
                                            @elseif ($sub && filled($sub->answer))
                                                <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3 text-sm font-bold text-[#183153] dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                                                    {{ $sub->answer }}
                                                </div>
                                            @else
                                                <div class="border-[1.5px] border-dashed border-slate-400 bg-slate-50 p-3 text-xs font-bold italic text-slate-500 dark:border-slate-700 dark:bg-slate-900/50">
                                                    (Tidak dijawab oleh siswa)
                                                </div>
                                            @endif
                                        </div>

                                        @if (filled($question->correct_answer))
                                            <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#51cf66] bg-emerald-50/60 p-2.5 text-xs dark:border-slate-600 dark:bg-emerald-950/30">
                                                <span class="font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                                    Kunci / Rubrik:
                                                </span>
                                                <span class="ml-1 font-bold text-[#183153] dark:text-white">
                                                    {{ $question->correct_answer }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Form Penilaian & Feedback --}}
                                    <div class="space-y-2.5 border-t-[1.5px] border-[#183153] pt-3 lg:col-span-5 lg:border-l-[1.5px] lg:border-t-0 lg:pl-4 lg:pt-0 dark:border-slate-600">
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <label class="text-[11px] font-extrabold uppercase tracking-wider">
                                                    Skor (0 – {{ number_format((float) $question->max_score, 0) }})
                                                </label>
                                                <button
                                                    type="button"
                                                    wire:click="giveFullScore({{ $qId }})"
                                                    class="border border-[#183153] bg-[#ffd43b] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#183153] hover:bg-[#ffe066]"
                                                >
                                                    Skor Penuh
                                                </button>
                                            </div>
                                            <input
                                                type="number"
                                                step="0.5"
                                                min="0"
                                                max="{{ $question->max_score }}"
                                                wire:model="scores.{{ $qId }}"
                                                wire:change="saveQuestionGrade({{ $qId }})"
                                                placeholder="Nilai..."
                                                class="asmt-input font-mono text-sm font-extrabold"
                                            />
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider">
                                                Feedback Guru
                                            </label>
                                            <textarea
                                                rows="2"
                                                wire:model="feedbacks.{{ $qId }}"
                                                wire:blur="saveQuestionGrade({{ $qId }})"
                                                placeholder="Catatan untuk siswa..."
                                                class="asmt-input text-xs"
                                            ></textarea>
                                        </div>

                                        <div class="flex justify-end">
                                            <button
                                                type="button"
                                                wire:click="saveQuestionGrade({{ $qId }})"
                                                class="asmt-btn asmt-btn-sm asmt-btn-success"
                                            >
                                                Simpan
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- NAVIGASI PREV / NEXT SISWA --}}
                    <div class="flex items-center justify-between border-[1.5px] border-[#183153] bg-white px-5 py-4 dark:border-slate-500 dark:bg-[#162032]">
                        @if ($prevComp)
                            <button
                                type="button"
                                wire:click="selectStudent({{ $prevComp->user_id }})"
                                class="asmt-btn asmt-btn-outline"
                            >
                                &larr; Siswa Sebelumnya ({{ $prevComp->user?->name }})
                            </button>
                        @else
                            <div></div>
                        @endif

                        @if ($nextComp)
                            <button
                                type="button"
                                wire:click="selectStudent({{ $nextComp->user_id }})"
                                class="asmt-btn asmt-btn-primary"
                            >
                                Siswa Berikutnya ({{ $nextComp->user?->name }}) &rarr;
                            </button>
                        @else
                            <a
                                href="{{ \App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment::getUrl(['record' => $this->record]) }}"
                                class="asmt-btn asmt-btn-success"
                            >
                                Selesai &#10003;
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>