<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LexiSpell — Laravel Spelling Trainer</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col items-center justify-center p-4">

<div class="w-full max-w-xl bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-6">
    <!-- Header & Controls -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-indigo-400">LexiSpell</h1>
            <p class="text-sm text-slate-400">Listen, read the clue, and spell within 15 seconds</p>
        </div>
        <div class="flex items-center gap-2">
            <select id="difficultySelect" class="bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-sm">
                <option value="all">All Levels</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
            <button onclick="toggleAddModal(true)" class="bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 border border-indigo-500/30 px-3 py-2 rounded-lg text-sm font-medium transition">
                + Add Word
            </button>
        </div>
    </div>

    <!-- Score Bar -->
    <div class="flex justify-between text-sm bg-slate-800/60 px-4 py-2.5 rounded-lg">
        <span>Progress: <strong id="progressText">0 / 0</strong></span>
        <span>Score: <strong id="scoreText" class="text-emerald-400">0</strong></span>
    </div>

    <!-- Exercise Card -->
    <div id="exerciseCard" class="space-y-4">
        <!-- 15-Second Countdown Timer -->
        <div class="space-y-1.5">
            <div class="flex justify-between items-center text-xs font-medium">
                <span class="text-slate-400">Time Remaining</span>
                <span id="timerText" class="font-mono text-sm text-emerald-400">15s</span>
            </div>
            <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden">
                <div id="timerBar" class="h-full bg-emerald-500 transition-all duration-1000 ease-linear" style="width: 100%"></div>
            </div>
        </div>

        <!-- Audio Controls -->
        <div class="space-y-1">
            <div class="flex gap-3">
                <button type="button" onclick="speakWord(1)" class="flex-1 bg-indigo-600 hover:bg-indigo-500 py-2.5 rounded-lg font-medium transition">
                    🔊 Pronounce Word
                </button>
                <button type="button" onclick="speakWord(0.6)" class="bg-slate-800 hover:bg-slate-700 px-4 py-2.5 rounded-lg text-sm transition">
                    🐢 Slow
                </button>
            </div>
            <p id="audioSourceBadge" class="text-xs text-slate-400 text-right h-4"></p>
        </div>

        <!-- Clue Box -->
        <div class="bg-slate-800/50 p-4 rounded-xl space-y-2 border border-slate-800">
            <span id="posBadge" class="text-xs uppercase tracking-wider bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded"></span>
            <p id="definitionText" class="text-slate-200"></p>
            <p id="sentenceText" class="text-sm text-slate-400 italic"></p>
        </div>

        <!-- Spelling Input Form -->
        <form id="spellForm" class="space-y-3">
            <input
                type="text"
                id="answerInput"
                autocomplete="off"
                spellcheck="false"
                placeholder="Type the spelling here..."
                class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 focus:outline-none rounded-xl px-4 py-3 text-lg tracking-wide"
            >
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-emerald-600 hover:bg-emerald-500 py-2.5 rounded-xl font-semibold transition">
                    Check Answer
                </button>
                <button type="button" onclick="nextWord()" class="bg-slate-800 hover:bg-slate-700 px-4 py-2.5 rounded-xl text-sm">
                    Skip →
                </button>
            </div>
        </form>

        <!-- Letter-by-letter Feedback -->
        <div id="feedbackBox" class="hidden p-4 rounded-xl border"></div>
    </div>
</div>

<!-- Add New Word Modal -->
<div id="addWordModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 z-50">
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4 shadow-2xl">
        <div class="flex justify-between items-center">
            <h2 class="text-lg font-bold text-white">Add Word to Dictionary</h2>
            <button onclick="toggleAddModal(false)" class="text-slate-400 hover:text-white text-xl">&times;</button>
        </div>
        <p class="text-xs text-slate-400">Wiktionary audio will be fetched and cached automatically.</p>

        <form id="addWordForm" class="space-y-3">
            <div>
                <label class="block text-xs text-slate-400 mb-1">Word *</label>
                <input type="text" name="term" required placeholder="e.g., serendipity" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Difficulty *</label>
                    <select name="difficulty" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Part of Speech</label>
                    <input type="text" name="part_of_speech" placeholder="noun, verb, adj..." class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Definition *</label>
                <textarea name="definition" required rows="2" placeholder="Clear meaning of the word" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Example Sentence *</label>
                <textarea name="example_sentence" required rows="2" placeholder="Include the word in a sentence" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-sm"></textarea>
            </div>
            <p id="addWordStatus" class="text-xs hidden"></p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="toggleAddModal(false)" class="bg-slate-800 hover:bg-slate-700 px-4 py-2 rounded-lg text-sm">Cancel</button>
                <button type="submit" id="saveWordBtn" class="bg-indigo-600 hover:bg-indigo-500 px-4 py-2 rounded-lg text-sm font-semibold">Save Word</button>
            </div>
        </form>
    </div>
</div>

<script>
    const TIME_LIMIT = 15; // Seconds per word
    let words = [];
    let currentIndex = 0;
    let score = 0;
    let activeAudio = null;
    let timerInterval = null;
    let timeLeft = TIME_LIMIT;
    let isAnswered = false;

    async function loadWords() {
        clearInterval(timerInterval);
        const difficulty = document.getElementById('difficultySelect').value;
        const res = await fetch(`/api/words?difficulty=${difficulty}`);
        words = await res.json();
        currentIndex = 0;
        score = 0;
        renderWord();
    }

    function renderWord() {
        clearInterval(timerInterval);
        isAnswered = false;

        const feedback = document.getElementById('feedbackBox');
        const input = document.getElementById('answerInput');
        const submitBtn = document.querySelector('#spellForm button[type="submit"]');

        feedback.classList.add('hidden');
        input.value = '';
        input.disabled = false;
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        input.focus();

        if (!words.length || currentIndex >= words.length) {
            document.getElementById('progressText').textContent = `${words.length} / ${words.length}`;
            document.getElementById('timerText').textContent = '0s';
            document.getElementById('timerBar').style.width = '0%';
            document.getElementById('audioSourceBadge').textContent = '';
            feedback.className = 'p-4 rounded-xl border border-indigo-500/40 bg-indigo-500/10 text-center';
            feedback.innerHTML = `<p class="font-semibold text-lg">Round Complete! Final Score: ${score} / ${words.length}</p>
                <button onclick="loadWords()" class="mt-3 bg-indigo-600 px-4 py-2 rounded-lg text-sm">Play Again</button>`;
            feedback.classList.remove('hidden');
            return;
        }

        const word = words[currentIndex];
        document.getElementById('progressText').textContent = `${currentIndex + 1} / ${words.length}`;
        document.getElementById('scoreText').textContent = score;
        document.getElementById('posBadge').textContent = word.part_of_speech || 'word';
        document.getElementById('definitionText').textContent = word.definition;

        const regex = new RegExp(word.term, 'gi');
        document.getElementById('sentenceText').textContent =
            `"${word.example_sentence.replace(regex, '_____')}"`;

        speakWord(1);
        startTimer();
    }

    function startTimer() {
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
        const timerBar = document.getElementById('timerBar');
        const percentage = Math.max(0, (timeLeft / TIME_LIMIT) * 100);

        timerText.textContent = `${timeLeft}s`;
        timerBar.style.width = `${percentage}%`;

        if (timeLeft <= 5) {
            timerText.className = 'font-mono text-sm text-rose-400 font-bold';
            timerBar.className = 'h-full bg-rose-500 transition-all duration-1000 ease-linear';
        } else if (timeLeft <= 10) {
            timerText.className = 'font-mono text-sm text-amber-400 font-semibold';
            timerBar.className = 'h-full bg-amber-500 transition-all duration-1000 ease-linear';
        } else {
            timerText.className = 'font-mono text-sm text-emerald-400';
            timerBar.className = 'h-full bg-emerald-500 transition-all duration-1000 ease-linear';
        }
    }

    function lockQuestion() {
        isAnswered = true;
        clearInterval(timerInterval);
        const input = document.getElementById('answerInput');
        const submitBtn = document.querySelector('#spellForm button[type="submit"]');
        input.disabled = true;
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }

    function handleTimeout() {
        if (isAnswered) return;
        lockQuestion();

        const word = words[currentIndex];
        const feedback = document.getElementById('feedbackBox');
        feedback.className = 'p-4 rounded-xl border border-rose-500/40 bg-rose-500/10 space-y-2';
        feedback.innerHTML = `
            <p class="text-rose-300 font-semibold">⏰ Time's up!</p>
            <p class="text-sm text-slate-300">Correct spelling: <strong class="text-white">${word.term.toLowerCase()}</strong>
            <button onclick="nextWord()" class="underline text-indigo-400 ml-2">Next Word →</button></p>
        `;
        feedback.classList.remove('hidden');
    }

    function speakWord(rate = 1) {
        const word = words[currentIndex];
        if (!word) return;

        if (activeAudio) {
            activeAudio.pause();
            activeAudio = null;
        }
        window.speechSynthesis.cancel();

        const badge = document.getElementById('audioSourceBadge');

        if (word.audio_url) {
            activeAudio = new Audio(word.audio_url);
            activeAudio.playbackRate = rate;
            badge.textContent = '🎙️ Wiktionary human recording';
            activeAudio.play().catch(() => fallbackTts(word.term, rate));
        } else {
            fallbackTts(word.term, rate);
        }
    }

    function fallbackTts(text, rate = 1) {
        document.getElementById('audioSourceBadge').textContent = '🤖 Browser voice fallback';
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = rate;
        window.speechSynthesis.speak(utterance);
    }

    document.getElementById('spellForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const word = words[currentIndex];
        if (!word || isAnswered) return;

        lockQuestion();

        const guess = document.getElementById('answerInput').value.trim().toLowerCase();
        const target = word.term.toLowerCase();
        const feedback = document.getElementById('feedbackBox');

        if (guess === target) {
            score++;
            document.getElementById('scoreText').textContent = score;
            feedback.className = 'p-4 rounded-xl border border-emerald-500/40 bg-emerald-500/10 text-emerald-300';
            feedback.innerHTML = `✅ Correct (${timeLeft}s left)! <strong>${target}</strong> — <button onclick="nextWord()" class="underline ml-2">Next Word →</button>`;
        } else {
            const maxLen = Math.max(guess.length, target.length);
            let diffHtml = '';
            for (let i = 0; i < maxLen; i++) {
                const gChar = guess[i] || '_';
                const tChar = target[i] || '';
                const isMatch = gChar === tChar;
                diffHtml += `<span class="px-1.5 py-0.5 mx-0.5 rounded font-mono ${isMatch ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">${gChar}</span>`;
            }
            feedback.className = 'p-4 rounded-xl border border-rose-500/40 bg-rose-500/10 space-y-2';
            feedback.innerHTML = `
                <p class="text-rose-300 font-medium">Not quite! Your attempt:</p>
                <div>${diffHtml}</div>
                <p class="text-sm text-slate-300">Correct spelling: <strong class="text-white">${target}</strong>
                <button onclick="nextWord()" class="underline text-indigo-400 ml-2">Next Word →</button></p>
            `;
        }
        feedback.classList.remove('hidden');
    });

    function nextWord() {
        currentIndex++;
        renderWord();
    }

    function toggleAddModal(show) {
        const modal = document.getElementById('addWordModal');
        const status = document.getElementById('addWordStatus');
        status.classList.add('hidden');
        if (show) {
            clearInterval(timerInterval);
            modal.classList.remove('hidden');
        } else {
            modal.classList.add('hidden');
            if (words[currentIndex] && !isAnswered) {
                startTimer();
            }
        }
    }

    document.getElementById('addWordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const btn = document.getElementById('saveWordBtn');
        const status = document.getElementById('addWordStatus');

        btn.disabled = true;
        btn.textContent = 'Saving & fetching audio...';
        status.classList.add('hidden');

        const payload = Object.fromEntries(new FormData(form).entries());

        try {
            const res = await fetch('/api/words', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Failed to save word.');
            }

            form.reset();
            status.className = 'text-xs text-emerald-400';
            status.textContent = data.audio_url
                ? `Saved "${data.term}" with Wiktionary audio!`
                : `Saved "${data.term}" (no Wiktionary recording found; will use browser voice).`;
            status.classList.remove('hidden');
            loadWords();
        } catch (err) {
            status.className = 'text-xs text-rose-400';
            status.textContent = err.message;
            status.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Save Word';
        }
    });

    document.getElementById('difficultySelect').addEventListener('change', loadWords);
    loadWords();
</script>
</body>
</html>
