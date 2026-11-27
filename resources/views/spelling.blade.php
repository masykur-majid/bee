<!DOCTYPE html>
<html lang="en" data-theme="corporate">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LexiSpell</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-base-200 text-base-content min-h-screen flex items-center justify-center p-4">

<main class="w-full max-w-lg">
    <!-- Top Bar -->
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-bold tracking-tight">LexiSpell</h1>

        <div class="flex items-center gap-3">
            <span class="text-sm text-base-content/70">
                <strong id="progressText">0/0</strong> &middot; Score: <strong id="scoreText">0</strong>
            </span>
            <select id="difficultySelect" class="select select-bordered select-sm">
                <option value="all">All Levels</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card bg-base-100 border border-base-300 shadow-sm">
        <div class="card-body p-6 space-y-5">

            <!-- 15s Timer -->
            <div>
                <div class="flex justify-between text-xs text-base-content/60 mb-1">
                    <span>Time left</span>
                    <span id="timerText" class="font-mono font-semibold">15s</span>
                </div>
                <progress id="timerBar" class="progress progress-primary w-full h-2" value="15" max="15"></progress>
            </div>

            <!-- Audio Controls -->
            <div class="flex items-center gap-2">
                <button type="button" onclick="speakWord(1)" class="btn btn-primary btn-sm flex-1">
                    Listen
                </button>
                <button type="button" onclick="speakWord(0.65)" class="btn btn-outline btn-sm">
                    Slow (0.65x)
                </button>
            </div>

            <!-- Clue -->
            <div class="bg-base-200/70 rounded-lg p-4 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span id="posBadge" class="badge badge-neutral badge-xs uppercase"></span>
                    <span id="audioSourceBadge" class="text-xs text-base-content/50"></span>
                </div>
                <p id="definitionText" class="text-sm font-medium leading-relaxed"></p>
                <p id="sentenceText" class="text-sm text-base-content/70 italic"></p>
            </div>

            <!-- Answer Form -->
            <form id="spellForm" class="space-y-3">
                <input
                    type="text"
                    id="answerInput"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Type the word..."
                    class="input input-bordered w-full text-base font-mono"
                />
                <div class="flex gap-2">
                    <button type="submit" id="submitBtn" class="btn btn-neutral flex-1">
                        Submit
                    </button>
                    <button type="button" id="skipBtn" onclick="nextWord()" class="btn btn-ghost">
                        Skip
                    </button>
                    <button type="button" id="nextBtn" onclick="nextWord()" class="btn btn-primary" disabled>
                        Next
                    </button>
                </div>
            </form>

            <!-- Result Feedback -->
            <div id="feedbackBox" class="hidden"></div>

        </div>
    </div>
</main>

<script>
    const TIME_LIMIT = 15;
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
        const submitBtn = document.getElementById('submitBtn');
        const skipBtn = document.getElementById('skipBtn');
        const nextBtn = document.getElementById('nextBtn');

        feedback.className = 'hidden';
        feedback.innerHTML = '';

        // Reset controls for active question
        input.value = '';
        input.disabled = false;
        submitBtn.disabled = false;
        skipBtn.disabled = false;
        nextBtn.disabled = true;
        input.focus();

        if (!words.length || currentIndex >= words.length) {
            document.getElementById('progressText').textContent = `${words.length}/${words.length}`;
            document.getElementById('timerText').textContent = '0s';
            document.getElementById('timerBar').value = 0;
            document.getElementById('audioSourceBadge').textContent = '';

            // Lock all question buttons at end of round
            input.disabled = true;
            submitBtn.disabled = true;
            skipBtn.disabled = true;
            nextBtn.disabled = true;

            feedback.className = 'alert bg-base-200 flex justify-between items-center';
            feedback.innerHTML = `
                <span class="text-sm font-medium">Finished. Final score: <strong>${score} / ${words.length}</strong></span>
                <button onclick="loadWords()" class="btn btn-primary btn-xs">Restart</button>
            `;
            return;
        }

        const word = words[currentIndex];
        document.getElementById('progressText').textContent = `${currentIndex + 1}/${words.length}`;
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

        timerText.textContent = `${timeLeft}s`;
        timerBar.value = Math.max(0, timeLeft);

        timerBar.classList.remove('progress-primary', 'progress-warning', 'progress-error');
        timerText.classList.remove('text-error', 'text-warning');

        if (timeLeft <= 5) {
            timerBar.classList.add('progress-error');
            timerText.classList.add('text-error');
        } else if (timeLeft <= 10) {
            timerBar.classList.add('progress-warning');
            timerText.classList.add('text-warning');
        } else {
            timerBar.classList.add('progress-primary');
        }
    }

    function lockQuestion() {
        isAnswered = true;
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

        const word = words[currentIndex];
        const feedback = document.getElementById('feedbackBox');
        feedback.className = 'alert alert-error alert-soft text-sm';
        feedback.innerHTML = `
            <span>Time's up. Correct spelling: <strong class="font-mono">${word.term.toLowerCase()}</strong></span>
        `;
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
            badge.textContent = 'Wiktionary audio';
            activeAudio.play().catch(() => fallbackTts(word.term, rate));
        } else {
            fallbackTts(word.term, rate);
        }
    }

    function fallbackTts(text, rate = 1) {
        document.getElementById('audioSourceBadge').textContent = 'TTS fallback';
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
            feedback.className = 'alert alert-success alert-soft text-sm';
            feedback.innerHTML = `
                <span>Correct (${timeLeft}s left): <strong class="font-mono">${target}</strong></span>
            `;
        } else {
            const maxLen = Math.max(guess.length, target.length);
            let diffHtml = '';
            for (let i = 0; i < maxLen; i++) {
                const gChar = guess[i] || '_';
                const tChar = target[i] || '';
                const isMatch = gChar === tChar;
                diffHtml += `<span class="inline-block px-1.5 py-0.5 mx-0.5 rounded font-mono text-xs ${isMatch ? 'bg-success/20 text-success' : 'bg-error/20 text-error font-bold'}">${gChar}</span>`;
            }

            feedback.className = 'border border-error/40 bg-error/5 rounded-lg p-3.5 space-y-2 text-sm';
            feedback.innerHTML = `
                <div class="font-medium text-error">Incorrect</div>
                <div>${diffHtml}</div>
                <p class="text-xs text-base-content/70">Answer: <strong class="font-mono text-base-content">${target}</strong></p>
            `;
        }
    });

    function nextWord() {
        currentIndex++;
        renderWord();
    }

    document.getElementById('difficultySelect').addEventListener('change', loadWords);
    loadWords();
</script>
</body>
</html>