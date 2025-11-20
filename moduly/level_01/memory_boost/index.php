<?php
$scoresFile = 'scores.json';
$topScores = file_exists($scoresFile) ? json_decode(file_get_contents($scoresFile), true) : [];
$topScores = is_array($topScores) ? array_slice($topScores, 0, 10) : [];
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memory Boost</title>
    <style>
        :root {
            --bg: #f8f9fa;
            --text: #212529;
            --card-bg: white;
            --shadow: rgba(0,0,0,0.1);
            --btn: #0d6efd;
            --btn-hover: #0b5ed7;
        }
        .dark-theme {
            --bg: #121212;
            --text: #e9ecef;
            --card-bg: #1e1e1e;
            --shadow: rgba(0,0,0,0.4);
            --btn: #4d79ff;
            --btn-hover: #3a5fd6;
        }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 15px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .main-layout {
            display: flex;
            gap: 20px;
            flex: 1;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        .panel {
            background: var(--card-bg);
            padding: 16px;
            border-radius: 12px;
            box-shadow: 0 4px 12px var(--shadow);
            flex: 1;
            min-width: 250px;
        }
        .game-area {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 16px 0;
        }
        .square {
            height: 120px;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 4px 8px var(--shadow);
            transition: transform 0.1s, opacity 0.2s;
        }
        #red { background-color: #ff4d4d; }
        #blue { background-color: #4d79ff; }
        #green { background-color: #4dff88; }
        #yellow { background-color: #ffeb3b; }
        .active {
            opacity: 0.5;
            transform: scale(0.94);
        }
        button {
            background: var(--btn);
            color: white;
            border: none;
            padding: 8px 14px;
            margin: 4px 2px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95em;
        }
        button:hover {
            background: var(--btn-hover);
        }
        input {
            padding: 6px;
            font-size: 1em;
            border-radius: 6px;
            border: 1px solid var(--shadow);
            background: var(--card-bg);
            color: var(--text);
            width: 100%;
            margin: 4px 0;
        }
        .message {
            margin: 10px 0;
            padding: 8px;
            border-radius: 6px;
            background: var(--shadow);
            color: var(--text);
        }
        .hidden { display: none; }
        .theme-toggle {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--card-bg);
            color: var(--text);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--shadow);
        }
        h2 {
            margin-top: 0;
            font-size: 1.3em;
        }
        ol.leaderboard {
            padding-left: 20px;
        }
        ol.leaderboard li {
            padding: 4px 0;
            border-bottom: 1px solid var(--shadow);
        }
    </style>
</head>
<body>
    <button class="theme-toggle" id="theme-toggle">🌓</button>
    <h1 style="text-align:center">Memory Boost</h1>

    <div class="main-layout">
        <!-- TOP 10 vlevo -->
        <div class="panel">
            <h2>TOP 10</h2>
            <ol class="leaderboard" id="leaderboard">
                <?php if (!empty($topScores)): ?>
                    <?php foreach ($topScores as $entry): ?>
                        <li><?= htmlspecialchars($entry['name']) ?> – <?= $entry['score'] ?></li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li>Zatím žádné výsledky</li>
                <?php endif; ?>
            </ol>
        </div>

        <!-- Hra uprostřed -->
        <div class="panel" style="flex: 2;">
            <div id="login-section">
                <h2>Přihlášení</h2>
                <input type="text" id="login-name" placeholder="Jméno" maxlength="15">
                <input type="password" id="login-pass" placeholder="Heslo (admin123)">
                <button id="login-btn">Přihlásit</button>
                <div id="login-message" class="message hidden"></div>
            </div>

            <div id="game-section" class="hidden">
                <div>Skóre: <span id="current-score">0</span></div>
                <div>Úroveň: <span id="game-level">1</span></div>
                <div class="game-area" id="game">
                    <div class="square" id="red"></div>
                    <div class="square" id="blue"></div>
                    <div class="square" id="green"></div>
                    <div class="square" id="yellow"></div>
                </div>
                <div id="game-message" class="message hidden"></div>
            </div>
        </div>

        <!-- Statistika vpravo -->
        <div class="panel" id="stats-panel" style="display:none;">
            <h2>Statistika</h2>
            <p><strong>Jméno:</strong> <span id="stat-name">–</span></p>
            <p><strong>Hrané hry:</strong> <span id="stat-games">0</span></p>
            <p><strong>Průměrné skóre:</strong> <span id="stat-avg">0</span></p>
            <p><strong>Aktuální úroveň:</strong> <span id="stat-level">1</span></p>
        </div>
    </div>

    <script>
        const levelConfig = [
            { games: 10, colors: ['red', 'blue'] },
            { games: 10, colors: ['red', 'blue', 'green'] },
            { games: Infinity, colors: ['red', 'blue', 'green', 'yellow'] }
        ];

        let playerName = '';
        let currentLevel = 1;
        let gamesPlayedInLevel = 0;
        let totalGames = 0;
        let totalScore = 0;
        let sequence = [];
        let playerSequence = [];
        let playing = false;
        let currentGameScore = 0;

        const loginSection = document.getElementById('login-section');
        const gameSection = document.getElementById('game-section');
        const statsPanel = document.getElementById('stats-panel');
        const loginName = document.getElementById('login-name');
        const loginPass = document.getElementById('login-pass');
        const loginBtn = document.getElementById('login-btn');
        const loginMessage = document.getElementById('login-message');
        const currentScoreEl = document.getElementById('current-score');
        const gameLevelEl = document.getElementById('game-level');
        const gameMessage = document.getElementById('game-message');
        const squares = document.querySelectorAll('.square');
        const statName = document.getElementById('stat-name');
        const statGames = document.getElementById('stat-games');
        const statAvg = document.getElementById('stat-avg');
        const statLevel = document.getElementById('stat-level');

        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const colorTones = {
            red: 261.63,
            blue: 329.63,
            green: 392.00,
            yellow: 523.25
        };

        function playTone(frequency, duration = 250) {
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gainNode.gain.value = 0.25;
            oscillator.start();
            setTimeout(() => oscillator.stop(), duration);
        }

        loginBtn.addEventListener('click', () => {
            const name = loginName.value.trim();
            const pass = loginPass.value;
            if (!name || pass !== 'admin123') {
                loginMessage.textContent = 'Špatné jméno nebo heslo!';
                loginMessage.classList.remove('hidden');
                return;
            }
            playerName = name;
            loadPlayerData();
        });

        function loadPlayerData() {
            fetch('save_data.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'load', name: playerName })
            })
            .then(r => r.json())
            .then(data => {
                if (data.exists) {
                    currentLevel = data.level;
                    gamesPlayedInLevel = data.gamesInLevel;
                    totalGames = data.totalGames;
                    totalScore = data.totalScore;
                } else {
                    currentLevel = 1;
                    gamesPlayedInLevel = 0;
                    totalGames = 0;
                    totalScore = 0;
                }
                updateStats();
                loginSection.classList.add('hidden');
                gameSection.classList.remove('hidden');
                statsPanel.style.display = 'block';
                startGame();
            });
        }

        function startGame() {
            playing = true;
            currentGameScore = 0;
            sequence = [];
            playerSequence = [];
            currentScoreEl.textContent = currentGameScore;

            let allowedColors = levelConfig[2].colors;
            if (currentLevel === 1) allowedColors = levelConfig[0].colors;
            else if (currentLevel === 2) allowedColors = levelConfig[1].colors;

            const nextColor = allowedColors[Math.floor(Math.random() * allowedColors.length)];
            sequence.push(nextColor);
            gameLevelEl.textContent = currentLevel;
            setTimeout(playSequence, 800);
        }

        function playSequence() {
            let i = 0;
            const playNext = () => {
                if (i >= sequence.length) return;
                const color = sequence[i];
                const el = document.getElementById(color);
                if (el) {
                    flash(el);
                    playTone(colorTones[color]);
                }
                i++;
                setTimeout(playNext, 600);
            };
            playNext();
        }

        function flash(element) {
            element.classList.add('active');
            setTimeout(() => element.classList.remove('active'), 300);
        }

        squares.forEach(square => {
            square.addEventListener('click', () => {
                if (!playing) return;
                let allowedColors = levelConfig[2].colors;
                if (currentLevel === 1) allowedColors = levelConfig[0].colors;
                else if (currentLevel === 2) allowedColors = levelConfig[1].colors;
                if (!allowedColors.includes(square.id)) return;

                playerSequence.push(square.id);
                flash(square);
                playTone(colorTones[square.id]);

                const idx = playerSequence.length - 1;
                if (playerSequence[idx] !== sequence[idx]) {
                    endGame(false);
                    return;
                }

                if (playerSequence.length === sequence.length) {
                    currentGameScore++;
                    currentScoreEl.textContent = currentGameScore;
                    let allowed = levelConfig[2].colors;
                    if (currentLevel === 1) allowed = levelConfig[0].colors;
                    else if (currentLevel === 2) allowed = levelConfig[1].colors;
                    const next = allowed[Math.floor(Math.random() * allowed.length)];
                    sequence.push(next);
                    playerSequence = [];
                    setTimeout(playSequence, 800);
                }
            });
        });

        function endGame(success) {
            playing = false;
            totalGames++;
            totalScore += currentGameScore;
            gamesPlayedInLevel++;

            if (currentLevel <= 2) {
                const needed = levelConfig[currentLevel - 1].games;
                if (gamesPlayedInLevel >= needed) {
                    currentLevel = Math.min(currentLevel + 1, 10);
                    gamesPlayedInLevel = 0;
                }
            }

            // Uložení skóre do TOP 10
            fetch('save_data.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save_score',
                    name: playerName,
                    score: currentGameScore
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.leaderboard) updateLeaderboard(data.leaderboard);
            });

            // Uložení statistiky hráče
            fetch('save_data.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save_player',
                    name: playerName,
                    level: currentLevel,
                    gamesInLevel: gamesPlayedInLevel,
                    totalGames: totalGames,
                    totalScore: totalScore
                })
            });

            gameMessage.textContent = success 
                ? `Skvělé! Skóre: ${currentGameScore}` 
                : `Konec hry! Skóre: ${currentGameScore}`;
            gameMessage.classList.remove('hidden');

            updateStats();

            setTimeout(() => {
                gameMessage.classList.add('hidden');
                startGame();
            }, 2000);
        }

        function updateStats() {
            statName.textContent = playerName;
            statGames.textContent = totalGames;
            statAvg.textContent = totalGames > 0 ? (totalScore / totalGames).toFixed(1) : '0';
            statLevel.textContent = currentLevel;
        }

        function updateLeaderboard(newList) {
            const lb = document.getElementById('leaderboard');
            lb.innerHTML = '';
            if (newList.length === 0) {
                lb.innerHTML = '<li>Zatím žádné výsledky</li>';
                return;
            }
            newList.slice(0, 10).forEach(entry => {
                const li = document.createElement('li');
                li.textContent = `${entry.name} – ${entry.score}`;
                lb.appendChild(li);
            });
        }

        const savedTheme = localStorage.getItem('theme') || 'light';
        if (savedTheme === 'dark') document.body.classList.add('dark-theme');
        document.getElementById('theme-toggle').addEventListener('click', () => {
            document.body.classList.toggle('dark-theme');
            localStorage.setItem('theme', document.body.classList.contains('dark-theme') ? 'dark' : 'light');
        });
    </script>
</body>
</html>