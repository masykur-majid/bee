<!DOCTYPE html>
<html lang="id" data-theme="light" translate="no" class="notranslate">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $assessment->title }}</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- Jika JavaScript dimatikan di browser, sembunyikan seluruh soal ujian --}}
    <noscript>
        <style>
            #exam-container { display: none !important; }
        </style>
    </noscript>
</head>
<body
    class="bg-base-200 min-h-screen py-8 px-4 select-none"
    oncontextmenu="return false;"
    oncopy="return false;"
    oncut="return false;"
>
    {{-- Peringatan Wajib Aktifkan JavaScript --}}
    <noscript>
        <div class="max-w-md mx-auto mt-20 card bg-base-100 shadow-lg border-2 border-error">
            <div class="card-body text-center space-y-4">
                <h2 class="text-xl font-bold text-error">⚠️ JavaScript Tidak Aktif</h2>
                <p class="text-sm text-base-content/80">
                    Halaman ujian ini membutuhkan <strong>JavaScript</strong> agar audio, perekam suara, dan sistem penyimpanan jawaban dapat berjalan.
                </p>
                <p class="text-xs text-base-content/60">
                    Silakan aktifkan JavaScript pada pengaturan browser Anda, lalu muat ulang (refresh) halaman ini.
                </p>
                <a href="{{ url()->current() }}" class="btn btn-primary btn-sm">
                    Muat Ulang Halaman
                </a>
            </div>
        </div>
    </noscript>

    {{-- Kontainer Utama Ujian (Disembunyikan otomatis saat halaman awal dimuat, lalu dibuka oleh JS) --}}
    <div id="exam-container" class="max-w-3xl mx-auto space-y-6 hidden">

        <!-- Header Paket Ujian -->
        <div class="card bg-base-100 shadow-sm border border-base-300">
            <div class="card-body space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold">{{ $assessment->title }}</h1>
                        @if ($assessment->description)
                            <p class="text-sm text-base-content/70 mt-1">{{ $assessment->description }}</p>
                        @endif
                    </div>
                    <a href="{{ url('/admin/student-assessments') }}" class="btn btn-ghost btn-sm exit-exam-link">
                        &larr; Keluar
                    </a>
                </div>

                <!-- Navigasi Nomor Soal (Status Terjawab / Belum) -->
                <div class="pt-2 border-t border-base-200">
                    <div class="flex items-center justify-between text-xs text-base-content/60 mb-2">
                        <span>Navigasi Soal (Klik nomor untuk melompat):</span>
                        <span id="progress-summary">0 / {{ $questions->count() }} Terjawab</span>
                    </div>
                    <div class="flex flex-wrap gap-2" id="question-nav-pills">
                        @foreach ($questions as $index => $q)
                            <button
                                type="button"
                                onclick="goToQuestion({{ $index }})"
                                id="nav-pill-{{ $index }}"
                                class="btn btn-xs btn-outline w-8 h-8 font-bold"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Soal (Tampil Satu per Satu) -->
        @foreach ($questions as $index => $question)
            @php
                $sub = $submissions->get($question->id);
                $attemptsUsed = $sub?->attempts_used ?? 0;
                $remaining = max(0, $question->max_attempts - $attemptsUsed);
                $isAnswered = $question->type === 'listening'
                    ? filled($sub?->selected_option)
                    : filled($sub?->recording_path);
            @endphp

            <div
                class="card bg-base-100 shadow-sm border border-base-300 question-slide {{ $index === 0 ? '' : 'hidden' }}"
                data-index="{{ $index }}"
                data-question-id="{{ $question->id }}"
                data-answered="{{ $isAnswered ? '1' : '0' }}"
                id="question-card-{{ $question->id }}"
            >
                <div class="card-body space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="badge {{ $question->type === 'listening' ? 'badge-info' : 'badge-error' }} badge-outline font-semibold">
                            Soal {{ $index + 1 }} dari {{ $questions->count() }} • {{ strtoupper($question->type) }}
                        </span>
                        <span
                            class="text-xs font-medium text-base-content/70"
                            id="attempt-badge-{{ $question->id }}"
                            data-max="{{ $question->max_attempts }}"
                        >
                            Sisa Percobaan: <strong>{{ $remaining }}</strong> / {{ $question->max_attempts }}
                        </span>
                    </div>

                    <p class="text-base font-medium leading-relaxed">{{ $question->prompt }}</p>

                    {{-- ==================== TIPE LISTENING ==================== --}}
                    @if ($question->type === 'listening')
                        <div class="p-4 bg-base-200 rounded-xl flex items-center justify-between gap-4">
                            <audio id="audio-{{ $question->id }}" src="{{ $question->audio_url }}" preload="none"></audio>

                            <button
                                type="button"
                                id="play-btn-{{ $question->id }}"
                                onclick="playListeningAudio({{ $question->id }})"
                                class="btn btn-primary btn-sm"
                                {{ $remaining <= 0 ? 'disabled' : '' }}
                            >
                                ▶️ Putar Audio Soal
                            </button>

                            <span id="audio-status-{{ $question->id }}" class="text-xs text-base-content/60">
                                {{ $remaining <= 0 ? 'Kesempatan memutar habis' : 'Klik untuk memutar (maks ' . $question->max_attempts . 'x)' }}
                            </span>
                        </div>

                        <!-- Pilihan Ganda A - D -->
                        <div class="space-y-2 pt-2">
                            @foreach (($question->options ?? []) as $key => $label)
                                <label class="flex items-center gap-3 p-3 rounded-lg border border-base-300 hover:bg-base-200 cursor-pointer">
                                    <input
                                        type="radio"
                                        name="option_{{ $question->id }}"
                                        value="{{ $key }}"
                                        class="radio radio-primary radio-sm"
                                        onchange="submitListening({{ $question->id }}, '{{ $key }}')"
                                        {{ ($sub?->selected_option === $key) ? 'checked' : '' }}
                                    />
                                    <span class="font-bold">{{ $key }}.</span>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div id="save-status-{{ $question->id }}" class="text-xs text-success font-medium">
                            {{ $sub?->selected_option ? '✓ Jawaban tersimpan (' . $sub->selected_option . ')' : '' }}
                        </div>

                    {{-- ==================== TIPE SPEAKING ==================== --}}
                    @elseif ($question->type === 'speaking')
                        <div class="p-4 bg-base-200 rounded-xl space-y-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    id="rec-btn-{{ $question->id }}"
                                    onclick="toggleRecording({{ $question->id }}, {{ $question->max_duration_seconds }})"
                                    class="btn btn-error btn-sm"
                                    {{ $remaining <= 0 ? 'disabled' : '' }}
                                >
                                    🎙️ Mulai Rekam (Maks {{ $question->max_duration_seconds }}d)
                                </button>

                                <span id="timer-{{ $question->id }}" class="font-mono text-sm font-bold text-error hidden">
                                    00:00
                                </span>

                                <span id="rec-status-{{ $question->id }}" class="text-xs text-base-content/70">
                                    {{ $remaining <= 0 ? 'Batas ' . $question->max_attempts . 'x rekam telah habis' : 'Siap merekam' }}
                                </span>
                            </div>

                            <!-- Preview Rekaman Siswa -->
                            <div id="preview-box-{{ $question->id }}" class="{{ $sub?->recording_url ? '' : 'hidden' }}">
                                <p class="text-xs text-base-content/60 mb-1">Hasil Rekaman Tersimpan:</p>
                                <audio id="preview-audio-{{ $question->id }}" controls src="{{ $sub?->recording_url }}" class="w-full h-9"></audio>
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Navigasi Bawah (Sebelumnya / Lewati / Berikutnya / Kirim Ujian) -->
                    <div class="flex items-center justify-between pt-4 border-t border-base-200">
                        <button
                            type="button"
                            onclick="prevQuestion()"
                            class="btn btn-outline btn-sm"
                            {{ $index === 0 ? 'disabled' : '' }}
                        >
                            &larr; Sebelumnya
                        </button>

                        <div class="flex items-center gap-2">
                            @if ($index < $questions->count() - 1)
                                <button
                                    type="button"
                                    onclick="nextQuestion()"
                                    id="next-btn-{{ $question->id }}"
                                    class="btn btn-primary btn-sm"
                                >
                                    {{ $isAnswered ? 'Berikutnya →' : 'Lewati Soal →' }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    onclick="handleFinalSubmit()"
                                    class="btn btn-success btn-sm text-white"
                                >
                                    ✓ Selesai & Kirim Ujian
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

    </div>

    <!-- Modal Peringatan Jika Ada Soal yang Belum Dijawab -->
    <dialog id="unanswered-modal" class="modal">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-warning">⚠️ Masih Ada Soal Belum Dijawab!</h3>
            <p class="py-3 text-sm" id="unanswered-message"></p>
            <div class="modal-action">
                <button type="button" onclick="jumpToFirstUnanswered()" class="btn btn-primary btn-sm">
                    Kerjakan Soal Kosong
                </button>
                <button type="button" onclick="confirmFinishExam()" class="btn btn-ghost btn-sm text-error">
                    Tetap Kirim Ujian
                </button>
            </div>
        </div>
    </dialog>

    <!-- Modal Peringatan Pelanggaran Pindah Tab -->
    <dialog id="violation-modal" class="modal">
        <div class="modal-box border-2 border-error">
            <h3 class="font-bold text-lg text-error">
                🚨 Peringatan Pelanggaran (<span id="violation-count">0</span>/3)
            </h3>
            <p class="py-3 text-sm">
                Anda terdeteksi meninggalkan halaman ujian atau berpindah tab. Jika mencapai <strong>3 kali</strong> pelanggaran, ujian akan otomatis dihentikan dan dikumpulkan!
            </p>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn btn-error btn-sm text-white">Saya Mengerti, Lanjutkan</button>
                </form>
            </div>
        </div>
    </dialog>

    <script>
        // Tampilkan kontainer ujian hanya ketika JavaScript terbukti aktif & berjalan
        document.getElementById('exam-container').classList.remove('hidden');

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const slides = Array.from(document.querySelectorAll('.question-slide'));
        let currentIndex = 0;

        // ==================== PAGINATION & STATUS TRACKER ====================
        function updateNavigationUI() {
            let answeredCount = 0;

            slides.forEach((slide, idx) => {
                const isAnswered = slide.dataset.answered === '1';
                if (isAnswered) answeredCount++;

                slide.classList.toggle('hidden', idx !== currentIndex);

                const pill = document.getElementById(`nav-pill-${idx}`);
                pill.classList.remove('btn-primary', 'btn-success', 'btn-outline', 'text-white');

                if (idx === currentIndex) {
                    pill.classList.add('btn-primary', 'text-white');
                } else if (isAnswered) {
                    pill.classList.add('btn-success', 'text-white');
                } else {
                    pill.classList.add('btn-outline');
                }
            });

            document.getElementById('progress-summary').textContent =
                `${answeredCount} / ${slides.length} Terjawab`;
        }

        function markQuestionAnswered(questionId) {
            const card = document.getElementById(`question-card-${questionId}`);
            if (!card) return;

            card.dataset.answered = '1';

            const nextBtn = document.getElementById(`next-btn-${questionId}`);
            if (nextBtn) {
                nextBtn.textContent = 'Berikutnya →';
            }

            updateNavigationUI();
        }

        function stopAllListeningAudios() {
            document.querySelectorAll('audio[id^="audio-"]').forEach(audio => {
                if (!audio.paused) {
                    audio.pause();
                    audio.currentTime = 0;

                    const questionId = audio.id.replace('audio-', '');
                    const btn = document.getElementById(`play-btn-${questionId}`);
                    const status = document.getElementById(`audio-status-${questionId}`);
                    const badgeText = document.getElementById(`attempt-badge-${questionId}`)?.innerText || '';

                    const hasRemaining = !badgeText.includes('Sisa Percobaan: 0');
                    if (btn) btn.disabled = !hasRemaining;
                    if (status) {
                        status.textContent = hasRemaining
                            ? 'Audio dihentikan saat pindah soal.'
                            : 'Kesempatan memutar habis.';
                    }
                }
            });
        }

        function goToQuestion(index) {
            if (index >= 0 && index < slides.length && index !== currentIndex) {
                stopAllListeningAudios();
                currentIndex = index;
                updateNavigationUI();
            }
        }

        function nextQuestion() {
            if (currentIndex < slides.length - 1) {
                stopAllListeningAudios();
                currentIndex++;
                updateNavigationUI();
            }
        }

        function prevQuestion() {
            if (currentIndex > 0) {
                stopAllListeningAudios();
                currentIndex--;
                updateNavigationUI();
            }
        }

        function getUnansweredNumbers() {
            return slides
                .map((slide, idx) => (slide.dataset.answered !== '1' ? idx + 1 : null))
                .filter(num => num !== null);
        }

        function handleFinalSubmit() {
            stopAllListeningAudios();
            const unanswered = getUnansweredNumbers();

            if (unanswered.length > 0) {
                document.getElementById('unanswered-message').innerHTML =
                    `Kamu belum menjawab <strong>${unanswered.length} soal</strong> (Nomor: <strong>${unanswered.join(', ')}</strong>). Apakah kamu ingin kembali mengerjakannya atau tetap mengumpulkan ujian sekarang?`;
                document.getElementById('unanswered-modal').showModal();
                return;
            }

            confirmFinishExam();
        }

        function jumpToFirstUnanswered() {
            document.getElementById('unanswered-modal').close();
            const firstEmptyIdx = slides.findIndex(slide => slide.dataset.answered !== '1');
            if (firstEmptyIdx !== -1) {
                goToQuestion(firstEmptyIdx);
            }
        }

        function confirmFinishExam() {
            isExamFinished = true;
            window.location.href = "{{ url('/admin/student-assessments') }}";
        }

        updateNavigationUI();

        // ==================== LISTENING LOGIC ====================
        async function playListeningAudio(questionId) {
            const audio = document.getElementById(`audio-${questionId}`);
            const btn = document.getElementById(`play-btn-${questionId}`);
            const status = document.getElementById(`audio-status-${questionId}`);
            const badge = document.getElementById(`attempt-badge-${questionId}`);
            const maxAttempts = badge.dataset.max;

            if (!audio.paused) return;

            btn.disabled = true;
            status.textContent = 'Memverifikasi kuota putar...';

            try {
                const res = await fetch(`/assessments/questions/${questionId}/attempt`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (!res.ok || !data.allowed) {
                    status.textContent = data.message || 'Batas putar habis.';
                    return;
                }

                badge.innerHTML = `Sisa Percobaan: <strong>${data.remaining}</strong> / ${maxAttempts}`;

                status.textContent = 'Sedang memutar audio...';
                audio.currentTime = 0;
                await audio.play();

                audio.onended = () => {
                    if (data.remaining > 0) {
                        btn.disabled = false;
                        status.textContent = `Selesai. Sisa ${data.remaining}x putar.`;
                    } else {
                        btn.disabled = true;
                        status.textContent = 'Kesempatan memutar habis.';
                    }
                };
            } catch (err) {
                btn.disabled = false;
                status.textContent = 'Gagal memutar audio.';
            }
        }

        async function submitListening(questionId, option) {
            const saveStatus = document.getElementById(`save-status-${questionId}`);
            saveStatus.textContent = 'Menyimpan jawaban...';

            const res = await fetch(`/assessments/questions/${questionId}/submit`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ selected_option: option })
            });

            if (res.ok) {
                saveStatus.textContent = `✓ Jawaban tersimpan (${option})`;
                markQuestionAnswered(questionId);
            } else {
                saveStatus.textContent = 'Gagal menyimpan jawaban.';
            }
        }

        // ==================== SPEAKING LOGIC ====================
        const recorders = {};

        async function toggleRecording(questionId, maxSeconds) {
            const btn = document.getElementById(`rec-btn-${questionId}`);
            const timerEl = document.getElementById(`timer-${questionId}`);
            const statusEl = document.getElementById(`rec-status-${questionId}`);
            const badge = document.getElementById(`attempt-badge-${questionId}`);
            const maxAttempts = badge.dataset.max;

            if (recorders[questionId] && recorders[questionId].state === 'recording') {
                recorders[questionId].stop();
                return;
            }

            btn.disabled = true;
            statusEl.textContent = 'Memulai mikrofon...';

            const attemptRes = await fetch(`/assessments/questions/${questionId}/attempt`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const attemptData = await attemptRes.json();

            if (!attemptRes.ok || !attemptData.allowed) {
                statusEl.textContent = attemptData.message || 'Batas rekam habis.';
                return;
            }

            badge.innerHTML = `Sisa Percobaan: <strong>${attemptData.remaining}</strong> / ${maxAttempts}`;

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' });
                const chunks = [];
                recorders[questionId] = mediaRecorder;

                let seconds = 0;
                timerEl.classList.remove('hidden');
                timerEl.textContent = `00:${String(maxSeconds).padStart(2, '0')}`;

                const interval = setInterval(() => {
                    seconds++;
                    const left = maxSeconds - seconds;
                    timerEl.textContent = `00:${String(Math.max(0, left)).padStart(2, '0')}`;
                    if (left <= 0) {
                        mediaRecorder.stop();
                    }
                }, 1000);

                mediaRecorder.ondataavailable = e => { if (e.data.size > 0) chunks.push(e.data); };

                mediaRecorder.onstop = async () => {
                    clearInterval(interval);
                    stream.getTracks().forEach(track => track.stop());
                    timerEl.classList.add('hidden');
                    btn.disabled = true;
                    btn.textContent = '⏳ Mengunggah...';
                    statusEl.textContent = 'Menyimpan rekaman ke server...';

                    const blob = new Blob(chunks, { type: 'audio/webm' });
                    const formData = new FormData();
                    formData.append('audio', blob, 'recording.webm');

                    const uploadRes = await fetch(`/assessments/questions/${questionId}/submit`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: formData
                    });
                    const uploadData = await uploadRes.json();

                    if (uploadRes.ok) {
                        document.getElementById(`preview-box-${questionId}`).classList.remove('hidden');
                        document.getElementById(`preview-audio-${questionId}`).src = uploadData.recording_url;
                        statusEl.textContent = '✓ Rekaman berhasil disimpan!';
                        markQuestionAnswered(questionId);
                    } else {
                        statusEl.textContent = 'Gagal mengunggah rekaman.';
                    }

                    btn.textContent = `🎙️ Rekam Ulang (Maks ${maxSeconds}d)`;
                    btn.disabled = attemptData.remaining <= 0;
                    if (attemptData.remaining <= 0) {
                        statusEl.textContent += ` (Batas ${maxAttempts}x rekam habis)`;
                    }
                };

                mediaRecorder.start();
                btn.disabled = false;
                btn.textContent = '⏹️ Stop Rekam';
                statusEl.textContent = 'Sedang merekam suara...';
            } catch (err) {
                btn.disabled = false;
                statusEl.textContent = 'Izin mikrofon ditolak oleh browser.';
            }
        }

        // ==================== ANTI-CHEAT & TAB SWITCH DETECTOR ====================
        let violationCount = 0;
        const maxViolations = 3;
        let isExamFinished = false;

        document.querySelectorAll('.exit-exam-link').forEach(link => {
            link.addEventListener('click', () => { isExamFinished = true; });
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden && !isExamFinished) {
                violationCount++;
                stopAllListeningAudios();

                if (violationCount >= maxViolations) {
                    isExamFinished = true;
                    alert('Batas maksimal pindah tab (3x) terlampaui. Ujian otomatis dikumpulkan.');
                    window.location.href = "{{ url('/admin/student-assessments') }}";
                    return;
                }

                document.getElementById('violation-count').textContent = violationCount;
                const modal = document.getElementById('violation-modal');
                if (!modal.open) {
                    modal.showModal();
                }
            }
        });

        document.addEventListener('keydown', (e) => {
            if (
                (e.ctrlKey && ['c', 'u', 'p', 's', 'a'].includes(e.key.toLowerCase())) ||
                e.key === 'F12'
            ) {
                e.preventDefault();
            }
        });

        async function submitExamToServer(status = 'completed') {
            try {
                const response = await fetch("{{ route('assessments.finish', $assessment) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        status: status,
                        tab_switches: typeof tabSwitchCount !== 'undefined' ? tabSwitchCount : 0
                    })
                });

                const data = await response.json();
                window.location.href = data.redirect_url || '/admin/student-assessments';
            } catch (error) {
                alert('Gagal menyimpan status penyelesaian ujian. Periksa koneksi internet Anda.');
            }
        }

        // Panggil fungsi ini saat siswa klik konfirmasi selesai di modal:
        function confirmFinishExam() {
            submitExamToServer('completed');
        }
    </script>
</body>
</html>