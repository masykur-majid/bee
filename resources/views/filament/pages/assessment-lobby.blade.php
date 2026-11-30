<x-filament-panels::page>
    @if (! $this->studentId || ! $this->classGroupId)
        <div class="rounded-xl border border-danger-300 bg-danger-50 p-6 text-danger-800 dark:border-danger-700 dark:bg-danger-950/50 dark:text-danger-200">
            <div class="flex items-center gap-3">
                <x-heroicon-o-exclamation-triangle class="h-6 w-6 shrink-0 text-danger-600" />
                <div>
                    <h3 class="text-base font-semibold">Profil Siswa Tidak Aktif</h3>
                    <p class="mt-1 text-sm">
                        Akun Anda belum terhubung dengan profil siswa aktif atau penempatan kelas. Silakan hubungi administrator sekolah.
                    </p>
                </div>
            </div>
        </div>
    @elseif ($this->assessments->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-12 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <x-heroicon-o-clipboard-document-list class="mx-auto h-12 w-12 text-gray-400" />
            <h3 class="mt-3 text-base font-semibold text-gray-900 dark:text-white">Belum Ada Assessment</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Saat ini belum ada ujian aktif yang ditugaskan untuk kelas Anda.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->assessments as $assessment)
                @php
                    $completion = $assessment->student_completion;
                    $statusEnum = $completion?->status instanceof \BackedEnum
                        ? $completion->status
                        : ($completion?->status ? \App\Enums\AssessmentStatus::tryFrom($completion->status) : null);
                @endphp

                <div
                    wire:key="lobby-assessment-{{ $assessment->id }}"
                    class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-gray-800 dark:bg-gray-900"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-950 dark:text-primary-300">
                                {{ $assessment->school_subject ?? 'General' }}
                            </span>

                            @if ($assessment->is_completed)
                                <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-medium text-success-700 dark:bg-success-950 dark:text-success-300">
                                    {{ $statusEnum?->getLabel() ?? 'Completed' }}
                                </span>
                            @elseif ($assessment->is_in_progress)
                                <span class="inline-flex items-center rounded-full bg-warning-50 px-2.5 py-0.5 text-xs font-medium text-warning-700 dark:bg-warning-950 dark:text-warning-300">
                                    In Progress
                                </span>
                            @elseif ($assessment->is_upcoming)
                                <span class="inline-flex items-center rounded-full bg-info-50 px-2.5 py-0.5 text-xs font-medium text-info-700 dark:bg-info-950 dark:text-info-300">
                                    Upcoming
                                </span>
                            @elseif ($assessment->is_expired)
                                <span class="inline-flex items-center rounded-full bg-danger-50 px-2.5 py-0.5 text-xs font-medium text-danger-700 dark:bg-danger-950 dark:text-danger-300">
                                    Expired
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    Not Started
                                </span>
                            @endif
                        </div>

                        <h3 class="mt-3 text-lg font-bold text-gray-900 dark:text-white">
                            {{ $assessment->title }}
                        </h3>

                        @if (filled($assessment->description))
                            <p class="mt-1.5 line-clamp-2 text-sm text-gray-600 dark:text-gray-400">
                                {{ $assessment->description }}
                            </p>
                        @endif

                        <dl class="mt-4 space-y-1.5 border-t border-gray-100 pt-3 text-xs text-gray-600 dark:border-gray-800 dark:text-gray-400">
                            <div class="flex items-center justify-between">
                                <dt class="font-medium">Durasi:</dt>
                                <dd>{{ $assessment->duration_minutes }} Menit</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="font-medium">Jumlah Soal:</dt>
                                <dd>{{ $assessment->questions_count }} Soal</dd>
                            </div>
                            @if ($assessment->starts_at)
                                <div class="flex items-center justify-between">
                                    <dt class="font-medium">Mulai:</dt>
                                    <dd>{{ $assessment->starts_at->format('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                            @if ($assessment->ends_at)
                                <div class="flex items-center justify-between">
                                    <dt class="font-medium">Batas Akhir:</dt>
                                    <dd>{{ $assessment->ends_at->format('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                            @if ($assessment->is_completed && $completion?->final_score !== null)
                                <div class="flex items-center justify-between pt-1 text-sm font-semibold text-success-600 dark:text-success-400">
                                    <dt>Nilai Akhir:</dt>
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
                                    {{ $assessment->is_in_progress ? 'Lanjutkan Assessment' : 'Masuk Assessment Room' }}
                                </span>
                                <span wire:loading wire:target="enterAssessmentRoom({{ $assessment->id }})">
                                    Mempersiapkan Ruangan...
                                </span>
                            </x-filament::button>
                        @elseif ($assessment->is_completed)
                            <x-filament::button color="gray" disabled class="w-full">
                                Sudah Selesai
                            </x-filament::button>
                        @elseif ($assessment->is_upcoming)
                            <x-filament::button color="gray" disabled class="w-full">
                                Belum Dimulai
                            </x-filament::button>
                        @else
                            <x-filament::button color="danger" disabled class="w-full">
                                Waktu Berakhir
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>