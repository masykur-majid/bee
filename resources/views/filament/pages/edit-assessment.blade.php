<x-filament-panels::page>
    <div class="asmt-scope space-y-6">
        {{-- Form Informasi Test --}}
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex items-center justify-end gap-3">
                <x-filament::button
                    type="button"
                    color="gray"
                    tag="a"
                    :href="\App\Filament\Resources\Teaching\Assessments\AssessmentResource::getUrl('index')"
                >
                    Cancel
                </x-filament::button>

                <x-filament::button
                    type="submit"
                    color="primary"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">Save changes</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-filament::button>
            </div>
        </form>

        @php
            $items = $this->examItems;
            $totalPoints = $items->sum('total_score');
            $totalQuestions = $items->sum('q_count');
        @endphp

        {{-- Tabel Daftar Soal Gabungan (Drag & Drop Reorderable) --}}
        <div
            x-data="{
                draggingUid: null,
                handleDrop(targetUid) {
                    if (!this.draggingUid || this.draggingUid === targetUid) return;
                    const rows = Array.from(this.$refs.tbody.querySelectorAll('tr[data-uid]'));
                    const uids = rows.map(r => r.dataset.uid);
                    const fromIdx = uids.indexOf(this.draggingUid);
                    const toIdx = uids.indexOf(targetUid);
                    if (fromIdx === -1 || toIdx === -1) return;

                    uids.splice(toIdx, 0, uids.splice(fromIdx, 1)[0]);
                    this.draggingUid = null;
                    $wire.reorderItems(uids);
                }
            }"
            class="asmt-card-accent"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b-[1.5px] border-[#183153] pb-3 dark:border-slate-600">
                <div>
                    <h3 class="text-base font-extrabold uppercase tracking-wide text-[#183153] dark:text-white">
                        Susunan Soal & Section Ujian
                    </h3>
                    <p class="mt-0.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                        Geser (drag & drop) baris untuk mengatur urutan kemunculan di ruang ujian siswa.
                        &bull; Total: <strong>{{ $totalQuestions }} Soal</strong> ({{ number_format($totalPoints, 0) }} Poin)
                    </p>
                </div>

                <a
                    href="{{ \App\Filament\Resources\Teaching\Assessments\Pages\ManageAssessmentItem::getUrl(['record' => $this->record]) }}"
                    class="asmt-btn asmt-btn-primary"
                >
                    <x-heroicon-o-plus class="h-4 w-4" />
                    <span>Tambah Soal</span>
                </a>
            </div>

            @if ($items->isEmpty())
                <div class="asmt-empty-box">
                    <p class="text-sm font-extrabold uppercase tracking-wide text-[#183153] dark:text-white">
                        Belum ada soal pada ujian ini.
                    </p>
                    <p class="mt-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                        Klik tombol <strong>+ Tambah Soal</strong> untuk membuat soal Standalone atau Section Group.
                    </p>
                </div>
            @else
                <div class="asmt-table-wrap">
                    <table class="asmt-table">
                        <thead>
                            <tr>
                                <th class="w-16 text-center">Urut</th>
                                <th class="w-36">Jenis</th>
                                <th>Judul Section / Pertanyaan</th>
                                <th class="w-28 text-center">Audio</th>
                                <th class="w-28 text-center">Jumlah</th>
                                <th class="w-24 text-center">Bobot</th>
                                <th class="w-36 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody x-ref="tbody">
                            @foreach ($items as $idx => $item)
                                <tr
                                    wire:key="exam-item-{{ $item['uid'] }}"
                                    data-uid="{{ $item['uid'] }}"
                                    draggable="true"
                                    x-on:dragstart="draggingUid = '{{ $item['uid'] }}'"
                                    x-on:dragover.prevent
                                    x-on:drop.prevent="handleDrop('{{ $item['uid'] }}')"
                                    class="cursor-move"
                                >
                                    <td class="text-center font-mono font-bold">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-heroicon-o-bars-3 class="h-4 w-4 text-[#183153] dark:text-slate-300" />
                                            #{{ $idx + 1 }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($item['kind'] === 'section')
                                            <span class="asmt-badge asmt-badge-section">SECTION</span>
                                        @else
                                            <span class="asmt-badge asmt-badge-standalone">STANDALONE</span>
                                        @endif
                                    </td>
                                    <td>
                                        <p class="font-bold text-[#183153] dark:text-white">{{ $item['title'] }}</p>
                                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ $item['subtitle'] }}</p>
                                    </td>
                                    <td class="text-center">
                                        @if ($item['has_audio'])
                                            <span class="asmt-badge asmt-badge-done">
                                                Ada {{ $item['max_plays'] ? "({$item['max_plays']}x)" : '' }}
                                            </span>
                                        @else
                                            <span class="text-xs font-bold text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-semibold">
                                        {{ $item['q_count'] }} Soal
                                    </td>
                                    <td class="text-center font-mono font-bold">
                                        {{ number_format($item['total_score'], 0) }} Pts
                                    </td>
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a
                                                href="{{ \App\Filament\Resources\Teaching\Assessments\Pages\ManageAssessmentItem::getUrl([
                                                    'record' => $this->record,
                                                    'kind'   => $item['kind'],
                                                    'itemId' => $item['id'],
                                                ]) }}"
                                                class="asmt-btn asmt-btn-sm asmt-btn-outline"
                                            >
                                                Edit
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="deleteItem('{{ $item['kind'] }}', {{ $item['id'] }})"
                                                wire:confirm="Yakin ingin menghapus item ini?"
                                                class="asmt-btn asmt-btn-sm asmt-btn-danger"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>