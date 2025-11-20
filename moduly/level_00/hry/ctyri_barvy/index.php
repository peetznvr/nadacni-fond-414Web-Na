<?php
session_start();

// Kontrola přihlášení
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: /login/');
    exit;
}

// Načtení konfigurace
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// Debug: kontrola připojení
if (!isset($pdo)) {
    die('<div style="background:#ffcccc; padding:15px; font-family:monospace; color:#333;">❌ Chyba: Proměnná $pdo není definována v config.php</div>');
}
echo "<!-- ✅ Debug: Připojení k DB OK -->";

// Načtení TOP 10
try {
    $stmt = $pdo->query("
        SELECT nickname, max_level, success_rate 
        FROM players 
        ORDER BY max_level DESC, success_rate DESC, last_played DESC 
        LIMIT 10
    ");
    $topPlayers = $stmt->fetchAll();
} catch (Exception $e) {
    $topPlayers = [];
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Čtyři Barvy – Paměťová hra</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            user-select: none;
        }
        body {
            background: #121212;
            color: #e0e0e0;
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        h1 {
            margin-bottom: 20px;
            font-size: 2.2rem;
            color: #bb86fc;
        }
        .stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 20px;
            font-size: 1.2rem;
        }
        .board {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        .key {
            width: 140px;
            height: 140px;
            border-radius: 12px;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
        }
        .key[data-color="green"] { background: #00c853; }
        .key[data-color="red"]    { background: #ff5252; }
        .key[data-color="yellow"] { background: #ffd600; }
        .key[data-color="blue"]   { background: #2962ff; }
        .key.active {
            opacity: 0.6;
            transform: scale(0.95);
        }
        button {
            background: #1e1e1e;
            color: #bb86fc;
            border: 2px solid #bb86fc;
            padding: 12px 24px;
            font-size: 1.1rem;
            border-radius: 8px;
            cursor: pointer;
            margin: 15px 0;
            transition: background 0.3s;
        }
        button:hover {
            background: #2a2a2a;
        }
        .top10 {
            margin-top: 30px;
            text-align: left;
            background: #1e1e1e;
            padding: 15px;
            border-radius: 10px;
        }
        .top10 h2 {
            margin-bottom: 10px;
            color: #03dac6;
        }
        .top10 ul {
            list-style: none;
            padding-left: 10px;
        }
        .top10 li {
            padding: 4px 0;
            font-size: 0.95rem;
        }
        @media (max-width: 500px) {
            .key {
                width: 120px;
                height: 120px;
            }
            h1 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎮 Čtyři Barvy</h1>
        <div class="stats">
            <div>Level: <span id="level">1</span></div>
            <div>Opakování: <span id="repeat">0</span>/10</div>
        </div>

        <div class="board">
            <div class="key" data-color="green"></div>
            <div class="key" data-color="red"></div>
            <div class="key" data-color="yellow"></div>
            <div class="key" data-color="blue"></div>
        </div>

        <button id="startBtn">▶️ Start</button>

        <div class="top10">
            <h2>🏆 TOP 10</h2>
            <ul>
                <?php if (empty($topPlayers)): ?>
                    <li>Žádné výsledky</li>
                <?php else: ?>
                    <?php foreach ($topPlayers as $i => $p): ?>
                        <li>
                            <?= htmlspecialchars($i + 1) ?>. 
                            <?= htmlspecialchars($p['nickname']) ?> – 
                            Level <?= (int)$p['max_level'] ?> 
                            (<?= number_format((float)$p['success_rate'], 2) ?>%)
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <script>
        const COLORS = ['green', 'red', 'yellow', 'blue'];
        const FREQUENCIES = { green: 392, red: 330, yellow: 262, blue: 523 };
        let level = 1, repeat = 0, gameSequence = [], playerInput = [], isPlayingSequence = false, audioContext = null;

        const keys = document.querySelectorAll('.key');
        const startBtn = document.getElementById('startBtn');
        const levelEl = document.getElementById('level');
        const repeatEl = document.getElementById('repeat');

        function playTone(color, duration = 300) {
            if (!audioContext) audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const o = audioContext.createOscillator(), g = audioContext.createGain();
            o.type = 'sine'; o.frequency.value = FREQUENCIES[color]; g.gain.value = 0.3;
            o.connect(g); g.connect(audioContext.destination);
            o.start(); g.gain.exponentialRampToValueAtTime(0.001, audioContext.currentTime + duration/1000);
            o.stop(audioContext.currentTime + duration/1000);
        }

        function flashKey(color) {
            const key = document.querySelector(`.key[data-color="${color}"]`);
            key.classList.add('active');
            playTone(color);
            setTimeout(() => key.classList.remove('active'), 300);
        }

        function generateSequence(len) {
            return Array.from({length: len}, () => COLORS[Math.floor(Math.random() * COLORS.length)]);
        }

        async function playSequence(seq) {
            isPlayingSequence = true;
            for (const color of seq) {
                await new Promise(r => setTimeout(() => { flashKey(color); r(); }, 600));
            }
            isPlayingSequence = false;
        }

        function resetGame() {
            level = 1; repeat = 0; gameSequence = []; playerInput = [];
            levelEl.textContent = level; repeatEl.textContent = repeat;
        }

        function nextRound() {
            repeat++;
            if (repeat >= 10) { level++; repeat = 0; }
            levelEl.textContent = level; repeatEl.textContent = repeat;
            if (level > 10) {
                alert('Gratulujeme! Dokončil jsi všechny úrovně!');
                sendStats(true);
                resetGame();
                return;
            }
            startRound();
        }

        function startRound() {
            gameSequence = generateSequence(level);
            playerInput = [];
            playSequence(gameSequence);
        }

        function handlePlayerInput(color) {
            if (isPlayingSequence || playerInput.length >= gameSequence.length) return;
            playerInput.push(color);
            flashKey(color);
            if (playerInput[playerInput.length - 1] !== gameSequence[playerInput.length - 1]) {
                alert(`Chyba! Správná sekvence měla ${gameSequence.length} kroků.`);
                sendStats(false);
                resetGame();
                return;
            }
            if (playerInput.length === gameSequence.length) setTimeout(nextRound, 500);
        }

        keys.forEach(key => {
            key.addEventListener('click', () => handlePlayerInput(key.dataset.color));
            key.addEventListener('touchstart', e => { e.preventDefault(); handlePlayerInput(key.dataset.color); });
        });

        startBtn.addEventListener('click', () => { resetGame(); startRound(); });

        function sendStats(completed) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'save_score.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            const data = `level=${level}&repeat=${repeat}&completed=${completed ? 1 : 0}`;
            xhr.send(data);
        }
    </script>
</body>
</html>