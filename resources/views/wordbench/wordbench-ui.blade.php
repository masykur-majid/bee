<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WordBench</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        .pb-btn {
            border: 2px solid #183153;
            box-shadow: 0 4px 0 #183153;
            transition: transform 0.08s ease, box-shadow 0.08s ease, background-color 0.12s ease;
        }
        .pb-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 5px 0 #183153;
        }
        .pb-btn:active:not(:disabled) {
            transform: translateY(2px);
            box-shadow: 0 1px 0 #183153;
        }
        .pb-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
            box-shadow: 0 2px 0 #183153;
        }
        @keyframes pinBlink {
            0%, 49% { opacity: 1; }
            50%, 100% { opacity: 0; }
        }
        .pin-caret {
            animation: pinBlink 1s infinite;
        }
    </style>
</head>
<body class="min-h-screen bg-white text-[#183153] flex items-center justify-center p-4 selection:bg-[#ffd43b] selection:text-[#183153]">

<main class="w-full max-w-2xl">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border-2 border-[#183153] bg-[#ffd43b] font-mono text-lg font-black text-[#183153] shadow-[0_3px_0_#183153]">
                W
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-[#183153]">WordBench</h1>
        </div>

        <div class="flex items-center gap-2.5">
            <div class="rounded-xl border-2 border-[#183153] bg-[#f3f4f6] px-3 py-1.5 text-xs font-extrabold text-[#183153] shadow-[0_3px_0_#183153]">
                <span id="progressText">0/0</span>
                <span class="mx-1.5 text-slate-400">|</span>
                Score: <span id="scoreText" class="text-emerald-700">0</span>
            </div>

            <select
                id="difficultySelect"
                class="cursor-pointer hidden rounded-xl border-2 border-[#183153] bg-white px-3 py-1.5 text-xs font-extrabold text-[#183153] shadow-[0_3px_0_#183153] focus:bg-[#ffd43b] focus:outline-none"
            >
                <option value="all">All Levels</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
        </div>
    </div>

    <!-- Main Pop-Brutalist Card -->
    <div class="rounded-2xl border-2 border-[#183153] bg-[#f3f4f6] p-6 shadow-[0_6px_0_#183153] space-y-5">

        <!-- 15s Timer -->
        <div class="mb-6">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-extrabold tracking-widest uppercase text-slate-500">
                    TIME LEFT
                </span>
                <span id="timerText" class="text-sm font-black font-mono text-rose-600">
                    30s
                </span>
            </div>

            <div class="w-full h-3 bg-white border-2 border-[#162447] rounded-full overflow-hidden">
                <div
                    id="timerFill"
                    class="h-full bg-[#FFD12E] transition-all duration-200 ease-linear"
                    style="width: 100%;"
                ></div>
            </div>
        </div>

        <!-- Audio Controls -->
        <div class="flex items-center gap-3">
            <button
                type="button"
                onclick="speakTerm(1)"
                class="pb-btn flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-[#ffd43b] px-4 py-2.5 text-sm font-extrabold text-[#183153] hover:bg-[#ffe066]"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>
                <span>Listen</span>
            </button>

            <button
                type="button"
                onclick="speakTerm(0.65)"
                class="pb-btn inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-extrabold text-[#183153] hover:bg-slate-100"
            >
                <span>Slow (0.65x)</span>
            </button>
        </div>

        <!-- Clue Box -->
        <div class="rounded-xl border-2 border-[#183153] bg-white p-4 space-y-2 shadow-[0_3px_0_#183153]">
            <div class="flex items-center justify-between gap-2">
                <span
                    id="posBadge"
                    class="inline-flex items-center rounded-md border border-[#183153] bg-[#ffd43b] px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-[#183153]"
                >
                    word
                </span>
                <span id="audioSourceBadge" class="text-[11px] font-bold text-slate-400"></span>
            </div>
            <p id="definitionText" class="text-sm font-semibold leading-relaxed text-[#183153]"></p>
            <p id="sentenceText" class="rounded-lg border border-slate-200 bg-[#f3f4f6] px-3 py-2 text-xs italic text-slate-600"></p>
        </div>

        <!-- PIN-Style Spelling Form -->
        <form id="spellForm" class="space-y-4">
            <div class="rounded-xl border-2 border-[#183153] bg-white p-4 shadow-[0_3px_0_#183153]">
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        Spell the Word
                    </span>
                    <span
                        id="charCountBadge"
                        class="rounded-md border border-[#183153] bg-[#f3f4f6] px-2 py-0.5 font-mono text-xs font-extrabold text-[#183153]"
                    >
                        0 / 0
                    </span>
                </div>

                <!-- PIN-Style Square Input Field (Fits up to 12 letters on 1 row) -->
                <div
                    id="pinContainer"
                    onclick="focusPinInput()"
                    class="relative flex min-h-[3.25rem] flex-wrap items-center justify-center gap-1.5 cursor-text py-1"
                >
                    <input
                        type="text"
                        id="answerInput"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="off"
                        spellcheck="false"
                        aria-label="Spell the target word"
                        class="absolute inset-0 z-10 h-full w-full cursor-text opacity-0"
                    />
                    <div id="pinBoxesWrapper" class="flex flex-wrap items-center justify-center gap-1.5"></div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-2.5">
                <button
                    type="submit"
                    id="submitBtn"
                    class="pb-btn flex-1 rounded-xl bg-[#183153] px-4 py-2.5 text-sm font-extrabold text-[#ffd43b] hover:bg-slate-800"
                >
                    Submit
                </button>
                <button
                    type="button"
                    id="skipBtn"
                    onclick="nextTerm()"
                    class="pb-btn rounded-xl bg-amber-200 px-4 py-2.5 text-sm font-extrabold text-[#183153] hover:bg-amber-300"
                >
                    Skip
                </button>
                <button
                    type="button"
                    id="nextBtn"
                    onclick="nextTerm()"
                    disabled
                    class="pb-btn rounded-xl bg-[#ffd43b] px-5 py-2.5 text-sm font-extrabold text-[#183153] hover:bg-[#ffe066]"
                >
                    Next
                </button>
            </div>
        </form>

        <!-- Result Feedback -->
        <div id="feedbackBox" class="hidden"></div>

    </div>
</main>

<script>
    const TIME_LIMIT = 15;
    let terms = [];
    let currentIndex = 0;
    let score = 0;
    let activeAudio = null;
    let timerInterval = null;
    let timeLeft = TIME_LIMIT;
    let isAnswered = false;

    // PIN-input state
    let currentSlots = [];
    let editableLength = 0;
    let isInputFocused = false;
    let boxStatus = null; // null | 'correct' | 'incorrect'

    function getTargetTerm(item) {
        return (item?.term ?? item?.word ?? '').trim();
    }

    async function loadTerms() {
        clearInterval(timerInterval);
        const difficulty = document.getElementById('difficultySelect').value;
        const res = await fetch(`/api/words?difficulty=${encodeURIComponent(difficulty)}`);
        terms = await res.json();
        currentIndex = 0;
        score = 0;
        renderTerm();
    }

    function buildSlots(targetWord) {
        const chars = Array.from((targetWord || '').trim());
        let editableIdx = 0;
        currentSlots = chars.map((ch) => {
            if (ch === ' ') {
                return { type: 'space', char: ' ' };
            }
            if (/[-'.,!?]/.test(ch)) {
                return { type: 'fixed', char: ch };
            }
            const slot = {
                type: 'letter',
                char: ch.toLowerCase(),
                editableIndex: editableIdx,
            };
            editableIdx++;
            return slot;
        });
        editableLength = editableIdx;

        const input = document.getElementById('answerInput');
        input.maxLength = editableLength;
        input.value = '';
        boxStatus = null;
        renderPinBoxes();
    }

    function renderPinBoxes() {
        const wrapper = document.getElementById('pinBoxesWrapper');
        const input = document.getElementById('answerInput');
        const typed = input.value || '';
        const activeIdx = Math.min(typed.length, Math.max(0, editableLength - 1));

        document.getElementById('charCountBadge').textContent = `${typed.length} / ${editableLength}`;

        if (!currentSlots.length) {
            wrapper.innerHTML = '';
            return;
        }

        wrapper.innerHTML = currentSlots.map((slot) => {
            if (slot.type === 'space') {
                return `<div class="w-2.5 sm:w-4" aria-hidden="true"></div>`;
            }
            if (slot.type === 'fixed') {
                return `
                    <div class="flex h-10 w-7 items-center justify-center rounded-lg border-2 border-[#183153] bg-slate-200 font-mono text-base font-black text-[#183153] shadow-[0_3px_0_#183153] sm:h-11 sm:w-8">
                        ${slot.char}
                    </div>
                `;
            }

            const charVal = typed[slot.editableIndex] || '';
            const isActive = !isAnswered && isInputFocused && activeIdx === slot.editableIndex;

            let stateClasses = '';
            if (boxStatus === 'correct') {
                stateClasses = 'border-[#183153] bg-emerald-200 text-[#183153] shadow-[0_4px_0_#183153]';
            } else if (boxStatus === 'incorrect') {
                const isCharMatch = charVal.toLowerCase() === slot.char;
                stateClasses = isCharMatch
                    ? 'border-[#183153] bg-emerald-100 text-emerald-900 shadow-[0_4px_0_#183153]'
                    : 'border-[#183153] bg-rose-200 text-rose-900 shadow-[0_4px_0_#183153]';
            } else if (isActive) {
                stateClasses = 'border-[#183153] bg-[#ffd43b] text-[#183153] -translate-y-0.5 shadow-[0_5px_0_#183153]';
            } else if (charVal !== '') {
                stateClasses = 'border-[#183153] bg-white text-[#183153] shadow-[0_4px_0_#183153]';
            } else {
                stateClasses = 'border-[#183153]/40 bg-[#f3f4f6] text-slate-400 shadow-[0_3px_0_#cbd5e1]';
            }

            let innerContent = charVal;
            if (charVal === '') {
                if (isActive) {
                    innerContent = `<span class="pin-caret inline-block h-5 w-0.5 bg-[#183153]"></span>`;
                } else {
                    innerContent = `<span class="h-1.5 w-1.5 rounded-full bg-slate-400/70"></span>`;
                }
            }

            return `
                <div class="flex h-10 w-8.5 select-none items-center justify-center rounded-lg border-2 font-mono text-lg font-black uppercase transition-all duration-100 sm:h-11 sm:w-10 sm:text-xl ${stateClasses}">
                    ${innerContent}
                </div>
            `;
        }).join('');
    }

    function focusPinInput() {
        const input = document.getElementById('answerInput');
        if (!input.disabled) {
            input.focus();
            isInputFocused = true;
            renderPinBoxes();
        }
    }

    function reconstructFullGuess(typedLetters) {
        let letterPointer = 0;
        return currentSlots.map((slot) => {
            if (slot.type === 'space' || slot.type === 'fixed') {
                return slot.char;
            }
            const ch = typedLetters[letterPointer] || '';
            letterPointer++;
            return ch;
        }).join('').toLowerCase();
    }

    function renderTerm() {
        clearInterval(timerInterval);
        isAnswered = false;

        const feedback = document.getElementById('feedbackBox');
        const input = document.getElementById('answerInput');
        const submitBtn = document.getElementById('submitBtn');
        const skipBtn = document.getElementById('skipBtn');
        const nextBtn = document.getElementById('nextBtn');

        feedback.className = 'hidden';
        feedback.innerHTML = '';

        input.value = '';
        input.disabled = false;
        submitBtn.disabled = false;
        skipBtn.disabled = false;
        nextBtn.disabled = true;

        if (!terms.length || currentIndex >= terms.length) {
            document.getElementById('progressText').textContent = `${terms.length}/${terms.length}`;
            document.getElementById('timerText').textContent = '0s';
            document.getElementById('timerFill').style.width = '0%';
            document.getElementById('audioSourceBadge').textContent = '';
            buildSlots('');

            input.disabled = true;
            submitBtn.disabled = true;
            skipBtn.disabled = true;
            nextBtn.disabled = true;

            feedback.className = 'rounded-xl border-2 border-[#183153] bg-[#ffd43b] p-4 flex items-center justify-between gap-3 text-[#183153] shadow-[0_4px_0_#183153]';
            feedback.innerHTML = `
                <span class="text-sm font-extrabold">Round Complete! Final Score: <strong class="underline">${score} / ${terms.length}</strong></span>
                <button type="button" onclick="loadTerms()" class="pb-btn rounded-lg bg-white px-3 py-1.5 text-xs font-extrabold text-[#183153]">
                    Restart
                </button>
            `;
            return;
        }

        const item = terms[currentIndex];
        const targetWord = getTargetTerm(item);

        document.getElementById('progressText').textContent = `${currentIndex + 1}/${terms.length}`;
        document.getElementById('scoreText').textContent = score;
        document.getElementById('posBadge').textContent = item.part_of_speech || 'word';
        document.getElementById('definitionText').textContent = item.definition || 'No definition available.';

        const rawSentence = item.example_sentence || '';
        const escapedWord = targetWord.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const maskedSentence = (escapedWord && rawSentence)
            ? rawSentence.replace(new RegExp(`\\b${escapedWord}\\b`, 'gi'), '_'.repeat(targetWord.length))
            : rawSentence;

        const sentenceEl = document.getElementById('sentenceText');
        sentenceEl.textContent = maskedSentence ? `"${maskedSentence}"` : '';
        sentenceEl.classList.toggle('hidden', !maskedSentence);

        buildSlots(targetWord);
        focusPinInput();
        speakTerm(1);
        startTimer();
    }

    function startTimer() {
        clearInterval(timerInterval);
        timeLeft = TIME_LIMIT;
        updateTimerUI();

        timerInterval = setInterval(() => {
            timeLeft--;
            updateTimerUI();

            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                handleTimeout();
            }
        }, 1000);
    }

    function updateTimerUI() {
        const timerText = document.getElementById('timerText');
        const timerFill = document.getElementById('timerFill');
        const pct = Math.max(0, (timeLeft / TIME_LIMIT) * 100);

        timerText.textContent = `${timeLeft}s`;
        timerFill.style.width = `${pct}%`;

        timerFill.classList.remove('bg-[#ffd43b]', 'bg-amber-400', 'bg-rose-500');
        timerText.classList.remove('text-rose-600', 'text-amber-600', 'text-[#183153]');

        if (timeLeft <= 5) {
            timerFill.classList.add('bg-rose-500');
            timerText.classList.add('text-rose-600');
        } else if (timeLeft <= 10) {
            timerFill.classList.add('bg-amber-400');
            timerText.classList.add('text-amber-600');
        } else {
            timerFill.classList.add('bg-[#ffd43b]');
            timerText.classList.add('text-[#183153]');
        }
    }

    function lockQuestion() {
        isAnswered = true;
        isInputFocused = false;
        clearInterval(timerInterval);

        document.getElementById('answerInput').disabled = true;
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('skipBtn').disabled = true;

        const nextBtn = document.getElementById('nextBtn');
        nextBtn.disabled = false;
        nextBtn.focus();
    }

    function handleTimeout() {
        if (isAnswered) return;
        lockQuestion();

        boxStatus = 'incorrect';
        renderPinBoxes();

        const targetWord = getTargetTerm(terms[currentIndex]).toLowerCase();
        const feedback = document.getElementById('feedbackBox');
        feedback.className = 'rounded-xl border-2 border-[#183153] bg-rose-100 p-3.5 text-sm font-bold text-rose-900 shadow-[0_3px_0_#183153]';
        feedback.innerHTML = `
            <span>Time's up! Correct spelling: <strong class="font-mono uppercase underline">${targetWord}</strong></span>
        `;
    }

    function speakTerm(rate = 1) {
        const item = terms[currentIndex];
        if (!item) return;

        const targetWord = getTargetTerm(item);

        if (activeAudio) {
            activeAudio.pause();
            activeAudio = null;
        }
        window.speechSynthesis.cancel();

        const badge = document.getElementById('audioSourceBadge');
        const audioSrc = item.playable_audio_url || (item.audio_path ? `/audio/${item.audio_path}` : item.audio_url);

        if (audioSrc) {
            activeAudio = new Audio(audioSrc);
            activeAudio.playbackRate = rate;
            badge.textContent = item.audio_path ? 'Local audio' : 'Wiktionary audio';
            activeAudio.onerror = () => fallbackTts(targetWord, rate);
            activeAudio.play().catch(() => fallbackTts(targetWord, rate));
        } else {
            fallbackTts(targetWord, rate);
        }
    }

    function fallbackTts(text, rate = 1) {
        document.getElementById('audioSourceBadge').textContent = 'TTS fallback';
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = rate;
        window.speechSynthesis.speak(utterance);
    }

    // Input & Focus Listeners for PIN-Style Squares
    const answerInputEl = document.getElementById('answerInput');
    answerInputEl.addEventListener('input', () => {
        answerInputEl.value = answerInputEl.value
            .replace(/[^a-zA-Z0-9]/g, '')
            .slice(0, editableLength);
        renderPinBoxes();
    });
    answerInputEl.addEventListener('focus', () => {
        isInputFocused = true;
        renderPinBoxes();
    });
    answerInputEl.addEventListener('blur', () => {
        isInputFocused = false;
        renderPinBoxes();
    });

    document.getElementById('spellForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const item = terms[currentIndex];
        if (!item || isAnswered) return;

        lockQuestion();

        const rawTyped = answerInputEl.value.trim();
        const guess = reconstructFullGuess(rawTyped);
        const target = getTargetTerm(item).toLowerCase();
        const feedback = document.getElementById('feedbackBox');

        if (guess === target) {
            score++;
            boxStatus = 'correct';
            renderPinBoxes();

            document.getElementById('scoreText').textContent = score;
            feedback.className = 'rounded-xl border-2 border-[#183153] bg-emerald-200 p-3.5 text-sm font-bold text-[#183153] shadow-[0_3px_0_#183153]';
            feedback.innerHTML = `
                <span>Correct (${timeLeft}s left): <strong class="font-mono uppercase">${target}</strong></span>
            `;
        } else {
            boxStatus = 'incorrect';
            renderPinBoxes();

            const maxLen = Math.max(guess.length, target.length);
            let diffHtml = '';
            for (let i = 0; i < maxLen; i++) {
                const gChar = guess[i] || '_';
                const tChar = target[i] || '';
                const isMatch = gChar === tChar;
                diffHtml += `<span class="inline-block px-2 py-0.5 mr-1 rounded-md border border-[#183153] font-mono text-xs font-extrabold uppercase ${isMatch ? 'bg-emerald-200 text-[#183153]' : 'bg-rose-200 text-rose-900'}">${gChar}</span>`;
            }

            feedback.className = 'rounded-xl border-2 border-[#183153] bg-rose-50 p-3.5 space-y-2 text-sm shadow-[0_3px_0_#183153]';
            feedback.innerHTML = `
                <div class="font-extrabold text-rose-700">Incorrect</div>
                <div class="flex flex-wrap gap-y-1">${diffHtml}</div>
                <p class="text-xs font-semibold text-slate-600">Correct Answer: <strong class="font-mono uppercase text-[#183153]">${target}</strong></p>
            `;
        }
    });

    function nextTerm() {
        if (currentIndex >= terms.length) return;
        currentIndex++;
        renderTerm();
    }

    document.getElementById('difficultySelect').addEventListener('change', loadTerms);
    loadTerms();
</script>
</body>
</html>