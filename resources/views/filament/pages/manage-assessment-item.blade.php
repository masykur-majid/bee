<x-filament-panels::page>
    <div class="asmt-scope space-y-6 text-[#183153] dark:text-slate-100">
        {{-- Form Utama (Pemilih Jenis + Input Standalone atau Header Section) --}}
        <form wire:submit="saveItem">
            {{ $this->form }}

            {{-- PANEL DAFTAR BUTIR SOAL DALAM SECTION --}}
            @if (($this->data['kind'] ?? $this->kind) === 'section')
                <div class="asmt-card-accent mt-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-600">
                        <div>
                            <h3 class="text-base font-extrabold uppercase tracking-wide text-[#183153] dark:text-white">
                                3. Daftar Soal dalam Section Ini ({{ $this->sectionQuestions->count() }} / 5 Soal)
                            </h3>
                            <p class="mt-0.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                Klik tombol tambah untuk menambahkan soal yang mengacu pada audio/bacaan section di atas.
                            </p>
                        </div>

                        @if ($this->sectionQuestions->count() < 5)
                            <button
                                type="button"
                                wire:click="openAddSubQuestionModal"
                                class="asmt-btn asmt-btn-primary"
                            >
                                <x-heroicon-o-plus class="h-4 w-4" />
                                <span>Tambah Butir Soal ({{ $this->sectionQuestions->count() }}/5)</span>
                            </button>
                        @endif
                    </div>

                    @if ($this->sectionQuestions->isEmpty())
                        <div class="asmt-empty-box">
                            <p class="text-sm font-extrabold uppercase tracking-wide text-[#183153] dark:text-white">
                                Belum ada soal di dalam section ini.
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                                Klik tombol <strong>+ Tambah Butir Soal</strong> di atas untuk mulai menambahkan pertanyaan.
                            </p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($this->sectionQuestions as $idx => $sq)
                                @php
                                    $sqType = $sq->type instanceof \BackedEnum ? $sq->type->value : (string) $sq->type;
                                @endphp
                                <div
                                    wire:key="sub-q-{{ $sq->id }}"
                                    class="flex flex-wrap items-center justify-between gap-3 border-[1.5px] border-[#183153] bg-[#f8fafc] p-4 dark:border-slate-600 dark:bg-slate-900"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="asmt-badge asmt-badge-section">
                                                Soal #{{ $idx + 1 }}
                                            </span>
                                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                                {{ $sqType }} &bull; {{ number_format((float) $sq->max_score, 0) }} Pts
                                            </span>
                                        </div>
                                        <p class="mt-1.5 truncate text-sm font-bold text-[#183153] dark:text-white">
                                            {{ strip_tags((string) $sq->prompt) }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="openEditSubQuestionModal({{ $sq->id }})"
                                            class="asmt-btn asmt-btn-sm asmt-btn-outline"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteSubQuestion({{ $sq->id }})"
                                            wire:confirm="Hapus butir soal ini?"
                                            class="asmt-btn asmt-btn-sm asmt-btn-danger"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Tombol Simpan & Kembali --}}
            <div class="mt-6 flex items-center justify-between border-t-[1.5px] border-[#183153] pt-4 dark:border-slate-600">
                <a
                    href="{{ \App\Filament\Resources\Teaching\Assessments\Pages\EditAssessment::getUrl(['record' => $this->record]) }}"
                    class="asmt-btn asmt-btn-outline"
                >
                    &larr; Kembali ke Daftar Soal
                </a>

                <button
                    type="submit"
                    class="asmt-btn asmt-btn-success"
                >
                    Simpan &amp; Selesai
                </button>
            </div>
        </form>

        {{-- MODAL TAMBAH / EDIT BUTIR SOAL SECTION --}}
        @if ($this->showSubQuestionModal)
            <div class="asmt-modal-backdrop">
                <div class="asmt-modal-panel">
                    <div class="mb-4 flex items-center justify-between border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-600">
                        <h3 class="text-base font-extrabold uppercase tracking-wide text-[#183153] dark:text-white">
                            {{ $this->editingSubQuestionId ? 'Edit Butir Soal Section' : 'Tambah Butir Soal Section' }}
                        </h3>
                        <button
                            type="button"
                            wire:click="$set('showSubQuestionModal', false)"
                            class="asmt-btn asmt-btn-sm asmt-btn-outline"
                        >
                            &#10005;
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Tipe Soal</label>
                                <select
                                    wire:model.live="subQuestionForm.type"
                                    class="asmt-input font-bold"
                                >
                                    <option value="multiple_choice">Pilihan Ganda</option>
                                    <option value="essay">Essay / Isian Singkat</option>
                                    <option value="speaking">Rekaman Suara (Speaking)</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Bobot Poin</label>
                                <input
                                    type="number"
                                    wire:model="subQuestionForm.max_score"
                                    class="asmt-input font-bold"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Pertanyaan</label>
                            <textarea
                                rows="3"
                                wire:model="subQuestionForm.prompt"
                                placeholder="Tulis pertanyaan di sini..."
                                class="asmt-input font-medium"
                            ></textarea>
                        </div>

                        @if (($this->subQuestionForm['type'] ?? 'multiple_choice') === 'multiple_choice')
                            <div class="space-y-2.5 border-[1.5px] border-[#183153] bg-[#f8fafc] p-4 dark:border-slate-600 dark:bg-slate-900">
                                <p class="text-xs font-extrabold uppercase tracking-wider">Opsi Pilihan Ganda</p>
                                @foreach (['A', 'B', 'C', 'D'] as $opt)
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center border-[1.5px] border-[#183153] bg-[#ffd43b] text-xs font-extrabold text-[#183153]">
                                            {{ $opt }}
                                        </span>
                                        <input
                                            type="text"
                                            wire:model="subQuestionForm.options.{{ $opt }}"
                                            placeholder="Teks opsi {{ $opt }}"
                                            class="asmt-input"
                                        />
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (in_array($this->subQuestionForm['type'] ?? '', ['speaking', 'audio'], true))
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Maks. Percobaan Rekam</label>
                                    <input type="number" wire:model="subQuestionForm.max_attempts" class="asmt-input font-bold" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Maks. Durasi Rekam (Detik)</label>
                                    <input type="number" wire:model="subQuestionForm.max_duration_seconds" class="asmt-input font-bold" />
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider">Kunci Jawaban / Rubrik</label>
                            <input
                                type="text"
                                wire:model="subQuestionForm.correct_answer"
                                placeholder="Contoh: A (untuk Pilihan Ganda) atau rubrik penilaian"
                                class="asmt-input font-medium"
                            />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3 border-t-[1.5px] border-[#183153] pt-4 dark:border-slate-600">
                        <button
                            type="button"
                            wire:click="$set('showSubQuestionModal', false)"
                            class="asmt-btn asmt-btn-outline"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="saveSubQuestion"
                            class="asmt-btn asmt-btn-primary"
                        >
                            Simpan Butir Soal
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>