<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview — Grade by Question</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .gbq-mockup,
        .gbq-mockup * {
            border-radius: 0px !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body class="bg-[#f1f5f9] p-6 text-[#183153] antialiased">
    <div class="gbq-mockup mx-auto max-w-6xl space-y-6">
        {{-- BANNER PREVIEW --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-[1.5px] border-[#183153] border-l-4 bg-[#ffd43b]/30 px-4 py-2.5 text-xs font-extrabold text-[#183153]">
            <span>UI MOCKUP PREVIEW — HARDCODED HTML &amp; CSS ONLY</span>
            <span class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-[10px] uppercase text-[#183153]">
                Grade by Question Layout
            </span>
        </div>

        {{-- 1. STICKY QUESTION STEPPER BAR --}}
        <div class="sticky top-4 z-20 border-[1.5px] border-[#183153] border-t-4 bg-white p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                    Pilih Nomor Soal (5 Soal)
                </span>

                <label class="inline-flex cursor-pointer items-center gap-2 border-[1.5px] border-[#183153] bg-[#f8fafc] px-3 py-1 text-xs font-extrabold text-[#183153]">
                    <input
                        type="checkbox"
                        class="h-3.5 w-3.5 border-[1.5px] border-[#183153] text-[#183153] focus:ring-0"
                    />
                    <span>Tampilkan Hanya yang Belum Dinilai</span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Q1: Sudah dinilai semua --}}
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-[#51cf66]/25 px-3.5 py-1.5 text-xs font-extrabold text-[#183153]"
                >
                    <span>Q1</span>
                    <span class="text-[10px] font-bold opacity-75">(PG)</span>
                    <span class="text-[10px] font-extrabold text-emerald-700">&#10003;</span>
                </button>

                {{-- Q2: Sedang Aktif (Kuning) + 2 Belum Dinilai --}}
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-[#ffd43b] px-3.5 py-1.5 text-xs font-extrabold text-[#183153]"
                >
                    <span>Q2</span>
                    <span class="text-[10px] font-bold opacity-80">(ESSAY)</span>
                    <span class="border border-[#183153] bg-[#ff6b6b] px-1.5 py-0.2 text-[10px] font-extrabold text-[#183153]">
                        2
                    </span>
                </button>

                {{-- Q3: 3 Belum Dinilai --}}
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-white px-3.5 py-1.5 text-xs font-extrabold text-[#183153] hover:bg-amber-50"
                >
                    <span>Q3</span>
                    <span class="text-[10px] font-bold opacity-75">(SPEAKING)</span>
                    <span class="border border-[#183153] bg-[#ff6b6b] px-1.5 py-0.2 text-[10px] font-extrabold text-[#183153]">
                        3
                    </span>
                </button>

                {{-- Q4: Sudah dinilai semua --}}
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-[#51cf66]/25 px-3.5 py-1.5 text-xs font-extrabold text-[#183153]"
                >
                    <span>Q4</span>
                    <span class="text-[10px] font-bold opacity-75">(PG)</span>
                    <span class="text-[10px] font-extrabold text-emerald-700">&#10003;</span>
                </button>

                {{-- Q5: 1 Belum Dinilai --}}
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 border-[1.5px] border-[#183153] bg-white px-3.5 py-1.5 text-xs font-extrabold text-[#183153] hover:bg-amber-50"
                >
                    <span>Q5</span>
                    <span class="text-[10px] font-bold opacity-75">(SPEAKING)</span>
                    <span class="border border-[#183153] bg-[#ff6b6b] px-1.5 py-0.2 text-[10px] font-extrabold text-[#183153]">
                        1
                    </span>
                </button>
            </div>
        </div>

        {{-- 2. KARTU KONTEKS SOAL AKTIF (PROMPT + AUDIO + KUNCI JAWABAN) --}}
        <div class="space-y-4 border-[1.5px] border-[#183153] border-t-4 bg-white p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-[#183153] pb-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                        Question #2
                    </span>
                    <span class="border-[1.5px] border-[#183153] bg-[#f8fafc] px-2.5 py-1 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                        ESSAY / SHORT ANSWER
                    </span>
                    <span class="border-[1.5px] border-[#183153] bg-white px-2.5 py-1 text-xs font-bold text-[#183153]">
                        Section 1 — Listening &amp; Analytical Comprehension
                    </span>
                </div>

                <span class="border-[1.5px] border-[#183153] bg-[#183153] px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#ffd43b]">
                    Bobot Maks: 20 Pts
                </span>
            </div>

            {{-- Prompt Soal --}}
            <div class="border-[1.5px] border-slate-300 bg-[#f8fafc] p-4 text-sm font-medium leading-relaxed text-[#183153]">
                Based on the audio lecture, explain two primary advantages of decentralized renewable microgrids in remote rural communities. Write at least two complete sentences.
            </div>

            {{-- Audio Referensi Guru --}}
            <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5">
                <p class="mb-2 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                    Audio Referensi Soal:
                </p>
                <div class="flex items-center gap-3 border-[1.5px] border-[#183153] bg-white px-3 py-2">
                    <button
                        type="button"
                        class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-3 py-1 text-xs font-extrabold uppercase text-[#183153]"
                    >
                        &#9654; Play
                    </button>
                    <div class="h-3 flex-1 border-[1.5px] border-[#183153] bg-slate-100">
                        <div class="h-full w-2/5 bg-[#ffd43b]"></div>
                    </div>
                    <span class="font-mono text-xs font-extrabold">00:48 / 02:00</span>
                </div>
            </div>

            {{-- Kunci Jawaban / Rubrik --}}
            <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#51cf66] bg-emerald-50/70 p-3.5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-800">
                    Kunci Jawaban / Rubrik Penilaian:
                </p>
                <p class="mt-1 text-sm font-bold text-[#183153]">
                    (1) Mengurangi biaya pembangunan infrastruktur transmisi jarak jauh (+10 Pts). (2) Menjaga keandalan pasokan listrik saat cuaca ekstrem terjadi pada jaringan utama (+10 Pts).
                </p>
            </div>
        </div>

        {{-- 3. DAFTAR JAWABAN SISWA --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#183153]">
                    Daftar Jawaban Siswa (3 Siswa)
                </h3>
            </div>

            {{-- CARD SISWA 1: SUDAH DINILAI (ESSAY) --}}
            <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#51cf66] bg-white p-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="space-y-3 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-slate-200 pb-2">
                            <div>
                                <span class="text-sm font-extrabold text-[#183153]">
                                    1. Alya Rahmawati
                                </span>
                                <span class="ml-2 text-xs font-medium text-slate-500">
                                    alya.rahma@student.test
                                </span>
                            </div>
                            <span class="border-[1.5px] border-[#183153] bg-[#51cf66] px-2.5 py-0.5 text-[11px] font-extrabold uppercase text-[#183153]">
                                Sudah Dinilai (20.0 Pts)
                            </span>
                        </div>

                        <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5 text-sm font-medium leading-relaxed text-[#183153]">
                            Decentralized microgrids eliminate the high expense of building long-distance power transmission lines to remote areas. Furthermore, they keep local electricity running reliably when extreme storms disrupt the central grid.
                        </div>
                    </div>

                    <div class="space-y-3 border-t-[1.5px] border-[#183153] pt-3 lg:col-span-5 lg:border-l-[1.5px] lg:border-t-0 lg:pl-5 lg:pt-0">
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="text-xs font-extrabold uppercase tracking-wider">
                                    Skor (0 – 20)
                                </label>
                                <button
                                    type="button"
                                    class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#183153]"
                                >
                                    Skor Penuh (20)
                                </button>
                            </div>
                            <input
                                type="number"
                                value="20"
                                class="w-full border-[1.5px] border-[#183153] bg-white px-3 py-2 font-mono text-sm font-extrabold text-[#183153] focus:bg-amber-50 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-extrabold uppercase tracking-wider">
                                Catatan / Feedback Guru (Opsional)
                            </label>
                            <textarea
                                rows="2"
                                class="w-full border-[1.5px] border-[#183153] bg-white p-2.5 text-xs font-medium text-[#183153] focus:bg-amber-50 focus:outline-none"
                            >Kedua poin utama dijelaskan dengan sangat lengkap, runtut, dan tata bahasa tepat.</textarea>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                class="border-[1.5px] border-[#183153] bg-[#51cf66] px-4 py-1.5 text-xs font-extrabold uppercase tracking-wider text-[#183153]"
                            >
                                Simpan Nilai
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD SISWA 2: PERLU DINILAI (ESSAY) --}}
            <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#ffd43b] bg-white p-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="space-y-3 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-slate-200 pb-2">
                            <div>
                                <span class="text-sm font-extrabold text-[#183153]">
                                    2. Bima Pratama
                                </span>
                                <span class="ml-2 text-xs font-medium text-slate-500">
                                    bima.pratama@student.test
                                </span>
                            </div>
                            <span class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-[11px] font-extrabold uppercase text-[#183153]">
                                Perlu Dinilai
                            </span>
                        </div>

                        <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5 text-sm font-medium leading-relaxed text-[#183153]">
                            Rural microgrids are cheaper because villages do not need long cables from the city power plant.
                        </div>
                    </div>

                    <div class="space-y-3 border-t-[1.5px] border-[#183153] pt-3 lg:col-span-5 lg:border-l-[1.5px] lg:border-t-0 lg:pl-5 lg:pt-0">
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="text-xs font-extrabold uppercase tracking-wider">
                                    Skor (0 – 20)
                                </label>
                                <button
                                    type="button"
                                    class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#183153]"
                                >
                                    Skor Penuh (20)
                                </button>
                            </div>
                            <input
                                type="number"
                                placeholder="Masukkan nilai..."
                                class="w-full border-[1.5px] border-[#183153] bg-white px-3 py-2 font-mono text-sm font-extrabold text-[#183153] focus:bg-amber-50 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-extrabold uppercase tracking-wider">
                                Catatan / Feedback Guru (Opsional)
                            </label>
                            <textarea
                                rows="2"
                                placeholder="Tulis feedback untuk siswa..."
                                class="w-full border-[1.5px] border-[#183153] bg-white p-2.5 text-xs font-medium text-[#183153] focus:bg-amber-50 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                class="border-[1.5px] border-[#183153] bg-[#51cf66] px-4 py-1.5 text-xs font-extrabold uppercase tracking-wider text-[#183153]"
                            >
                                Simpan Nilai
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD SISWA 3: PERLU DINILAI (REKAMAN SUARA / SPEAKING) --}}
            <div class="border-[1.5px] border-[#183153] border-l-4 border-l-[#ffd43b] bg-white p-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="space-y-3 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-[1.5px] border-slate-200 pb-2">
                            <div>
                                <span class="text-sm font-extrabold text-[#183153]">
                                    3. Citra Dewi Lestari
                                </span>
                                <span class="ml-2 text-xs font-medium text-slate-500">
                                    citra.dewi@student.test
                                </span>
                            </div>
                            <span class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-[11px] font-extrabold uppercase text-[#183153]">
                                Perlu Dinilai
                            </span>
                        </div>

                        <div class="border-[1.5px] border-[#183153] bg-[#f8fafc] p-3.5">
                            <p class="mb-2 text-xs font-extrabold uppercase tracking-wider text-[#183153]">
                                Rekaman Suara Siswa (2x percobaan):
                            </p>
                            <div class="flex items-center gap-3 border-[1.5px] border-[#183153] bg-white px-3 py-2">
                                <button
                                    type="button"
                                    class="border-[1.5px] border-[#183153] bg-[#ff6b6b] px-3 py-1 text-xs font-extrabold uppercase text-[#183153]"
                                >
                                    &#9654; Putar Rekaman
                                </button>
                                <div class="h-3 flex-1 border-[1.5px] border-[#183153] bg-slate-100">
                                    <div class="h-full w-3/5 bg-[#183153]"></div>
                                </div>
                                <span class="font-mono text-xs font-extrabold">00:34 / 00:45</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 border-t-[1.5px] border-[#183153] pt-3 lg:col-span-5 lg:border-l-[1.5px] lg:border-t-0 lg:pl-5 lg:pt-0">
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="text-xs font-extrabold uppercase tracking-wider">
                                    Skor (0 – 20)
                                </label>
                                <button
                                    type="button"
                                    class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#183153]"
                                >
                                    Skor Penuh (20)
                                </button>
                            </div>
                            <input
                                type="number"
                                placeholder="Masukkan nilai..."
                                class="w-full border-[1.5px] border-[#183153] bg-white px-3 py-2 font-mono text-sm font-extrabold text-[#183153] focus:bg-amber-50 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-extrabold uppercase tracking-wider">
                                Catatan / Feedback Guru (Opsional)
                            </label>
                            <textarea
                                rows="2"
                                placeholder="Tulis feedback untuk siswa..."
                                class="w-full border-[1.5px] border-[#183153] bg-white p-2.5 text-xs font-medium text-[#183153] focus:bg-amber-50 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                class="border-[1.5px] border-[#183153] bg-[#51cf66] px-4 py-1.5 text-xs font-extrabold uppercase tracking-wider text-[#183153]"
                            >
                                Simpan Nilai
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. NAVIGASI PREV / NEXT SOAL --}}
        <div class="flex items-center justify-between border-[1.5px] border-[#183153] bg-white px-5 py-4">
            <button
                type="button"
                class="border-[1.5px] border-[#183153] bg-white px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-slate-100"
            >
                &larr; Soal Sebelumnya (Q1)
            </button>

            <button
                type="button"
                class="border-[1.5px] border-[#183153] bg-[#ffd43b] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#183153] hover:bg-[#ffe066]"
            >
                Soal Berikutnya (Q3) &rarr;
            </button>
        </div>
    </div>
</body>
</html>