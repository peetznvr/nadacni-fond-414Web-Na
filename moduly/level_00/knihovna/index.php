<?php
$booksDir = __DIR__ . '/knihy';
if (!is_dir($booksDir)) {
    mkdir($booksDir, 0755, true);
}

$existingBooks = [];
if ($handle = opendir($booksDir)) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry !== '.' && $entry !== '..' && pathinfo($entry, PATHINFO_EXTENSION) === 'txt') {
            $existingBooks[] = $entry;
        }
    }
    closedir($handle);
    sort($existingBooks);
}

$bookContent = "Vítej v Nadačním fondu 414. Nahraj knihu nebo vyber z knihovny.";
$fileName = 'Výchozí Kniha NF414';
$bookId = 414;
$selectedFile = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['book_file'])) {
    $file = $_FILES['book_file'];
    if ($file['error'] === UPLOAD_ERR_OK && mime_content_type($file['tmp_name']) === 'text/plain') {
        $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
        $safeName = preg_replace('/[\/\\\\:*?"<>|]/', '_', $originalName);
        $targetFile = "$booksDir/{$safeName}.txt";
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $selectedFile = basename($targetFile);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_book'])) {
    $requestedFile = basename($_POST['select_book']);
    if (in_array($requestedFile, $existingBooks)) {
        $selectedFile = $requestedFile;
    }
}

if ($selectedFile && file_exists("$booksDir/$selectedFile")) {
    $bookContent = file_get_contents("$booksDir/$selectedFile");
    $fileName = pathinfo($selectedFile, PATHINFO_FILENAME);
    $bookId = crc32($selectedFile);
} elseif (!empty($existingBooks)) {
    $selectedFile = $existingBooks[0];
    $bookContent = file_get_contents("$booksDir/$selectedFile");
    $fileName = pathinfo($selectedFile, PATHINFO_FILENAME);
    $bookId = crc32($selectedFile);
}

$sentences = preg_split('/(?<=[.!?])\s+/', $bookContent, -1, PREG_SPLIT_NO_EMPTY);
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Digitální Knihovna TTS - NF414</title>
    <style>
        body {
            background-color: #121212;
            color: #E0E0E0;
            font-family: Arial, sans-serif;
            margin: 10px;
        }
        h1 {
            color: #BB86FC;
            margin-bottom: 10px;
            font-size: 18px;
        }
        .toolbar {
            background-color: #1E1E1E;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        label {
            margin-right: 5px;
            color: #B0B0B0;
            font-size: 12px;
        }
        input[type="number"], select, button, input[type="file"] {
            padding: 4px;
            border-radius: 3px;
            border: 1px solid #333;
            background-color: #2C2C2C;
            color: #E0E0E0;
            margin-right: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        button {
            background-color: #03DAC6;
            color: #000;
            font-weight: bold;
            padding: 4px 6px;
            border: none;
            font-size: 12px;
        }
        button:hover {
            opacity: 0.9;
        }
        #book-text { 
            border: 1px solid #333; 
            padding: 6px; 
            max-height: 120px;
            overflow-y: auto;
            white-space: normal;
            font-size: 13px;
            line-height: 1.5;
        }
        .sentence {
            display: block;
            margin: 2px 0;
            padding: 1px 0;
            cursor: pointer;
        }
        .highlight { 
            background-color: #FFEB3B;
            color: #121212;
            padding: 1px 3px;
            border-radius: 2px;
        }
        .ctrl-btn {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #03DAC6;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            padding: 0;
            margin: 0;
            border: none;
        }
        .ctrl-btn:hover {
            opacity: 0.9;
        }
        .status {
            font-size: 11px;
            margin-left: 8px;
        }
    </style>
</head>
<body>

    <h1>📚 Digitální Knihovna NF414</h1>

    <div class="toolbar">
        <form method="POST" enctype="multipart/form-data" style="display:flex;align-items:center;gap:5px;">
            <input type="file" name="book_file" accept=".txt" style="width:auto;">
            <button type="submit">📁 Nahrát</button>
        </form>
        <form method="POST" style="display:flex;align-items:center;gap:5px;" id="book-select-form">
            <select name="select_book" required style="width:160px;">
                <?php if (empty($existingBooks)): ?>
                    <option value="">(žádné knihy)</option>
                <?php else: ?>
                    <?php foreach ($existingBooks as $book): ?>
                        <option value="<?= htmlspecialchars($book) ?>" <?= ($selectedFile === $book) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(pathinfo($book, PATHINFO_FILENAME)) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <button type="submit" <?= empty($existingBooks) ? 'disabled' : '' ?>>📖 Načíst</button>
        </form>
        <label>Hlas:</label>
        <select id="voice-select" style="width:140px;"></select>
        <label>Rychlost:</label>
        <input type="number" id="rate-input" min="0.1" max="10" step="0.1" value="1.0" style="width:50px;">
        <label>Hlasitost:</label>
        <input type="number" id="volume-input" min="0" max="1" step="0.1" value="1.0" style="width:50px;">
        <button class="ctrl-btn" id="play-button">▶️</button>
        <button class="ctrl-btn" id="pause-button">⏸️</button>
        <button class="ctrl-btn" id="stop-button">⏹️</button>
        <span id="status" class="status">⏳</span>
    </div>

    <div style="background-color:#1E1E1E;padding:8px;border-radius:4px;margin-bottom:10px;">
        <div id="book-text">
            <?php foreach ($sentences as $index => $sentence): ?>
                <?php $text = trim($sentence); ?>
                <?php if (!empty($text)): ?>
                    <div class="sentence" data-sentence-index="<?= $index ?>"><?= htmlspecialchars($text) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div style="font-size:11px;color:#BB86FC;margin-top:4px;">
            Aktuálně: <span id="current-book-name"><?= htmlspecialchars($fileName) ?> (ID: <?= $bookId ?>)</span>
        </div>
    </div>

    <script>
        const BOOK_ID = <?= $bookId ?>;
        const USER_ID = 1;
        const synth = window.speechSynthesis;
        const textElement = document.getElementById('book-text');
        const voiceSelect = document.getElementById('voice-select');
        const rateInput = document.getElementById('rate-input');
        const volumeInput = document.getElementById('volume-input');
        const playButton = document.getElementById('play-button');
        const pauseButton = document.getElementById('pause-button');
        const stopButton = document.getElementById('stop-button');
        const statusSpan = document.getElementById('status');
        const bookSelectForm = document.getElementById('book-select-form');

        let currentUtterance = null;
        let currentSentenceIndex = 0;
        let voices = [];
        let textSentences = [];

        const GLOBAL_SETTINGS_KEY = 'tts_global_settings';

        // === Ukládání a načítání globálních nastavení ===
        function loadGlobalSettings() {
            const saved = JSON.parse(localStorage.getItem(GLOBAL_SETTINGS_KEY)) || {};
            rateInput.value = saved.rate !== undefined ? saved.rate : 1.0;
            volumeInput.value = saved.volume !== undefined ? saved.volume : 1.0;
        }

        function saveGlobalSettings() {
            localStorage.setItem(GLOBAL_SETTINGS_KEY, JSON.stringify({
                rate: parseFloat(rateInput.value),
                volume: parseFloat(volumeInput.value)
            }));
        }

        // === Ukládání a načítání záložky pro aktuální knihu ===
        function getBookmarkKey() {
            return `bookmark_${BOOK_ID}_${USER_ID}`;
        }

        function loadBookmark() {
            const key = getBookmarkKey();
            const stored = JSON.parse(localStorage.getItem(key)) || {};
            const index = stored.index ?? 0;
            if (index < textSentences.length) {
                currentSentenceIndex = index;
            } else {
                currentSentenceIndex = 0;
            }
            highlightCurrentSentence();
        }

        function saveBookmark() {
            const key = getBookmarkKey();
            localStorage.setItem(key, JSON.stringify({
                index: currentSentenceIndex
            }));
        }

        // === Hlasy ===
        function populateVoiceList() {
            voices = synth.getVoices().filter(voice => voice.lang.startsWith('cs'));
            voiceSelect.innerHTML = '';
            if (voices.length === 0) {
                voiceSelect.innerHTML = '<option value="-1">❌ Žádné české hlasy</option>';
                statusSpan.textContent = ' ⚠️ TTS nedostupná.';
                return;
            }
            voices.forEach((voice, index) => {
                const option = document.createElement('option');
                option.textContent = `${voice.name} (${voice.lang})`;
                option.value = index;
                voiceSelect.appendChild(option);
            });
            statusSpan.textContent = ' ✅ Hlasy načteny.';
            loadBookmark();
        }

        populateVoiceList();
        if (synth.onvoiceschanged !== undefined) {
            synth.onvoiceschanged = populateVoiceList;
        }

        // === Příprava textu ===
        function prepareText() {
            textSentences = Array.from(textElement.querySelectorAll('.sentence'));
            textSentences.forEach((el, index) => {
                el.addEventListener('click', () => {
                    if (!synth.speaking) {
                        currentSentenceIndex = index;
                        highlightCurrentSentence();
                        saveBookmark();
                        statusSpan.textContent = ` 📍 Začátek nastaven na větu ${index + 1}`;
                    }
                });
            });
        }

        function highlightCurrentSentence() {
            textSentences.forEach(el => el.classList.remove('highlight'));
            if (textSentences[currentSentenceIndex]) {
                textSentences[currentSentenceIndex].classList.add('highlight');
                textSentences[currentSentenceIndex].scrollIntoView({ behavior: 'auto', block: 'nearest' });
            }
        }

        // === Čtení ===
        function speakNextSentence() {
            if (currentSentenceIndex >= textSentences.length) {
                statusSpan.textContent = ' ✅ Konec.';
                currentSentenceIndex = 0;
                highlightCurrentSentence();
                return;
            }

            if (voiceSelect.value === "-1" || voices.length === 0) {
                statusSpan.textContent = ' ❌ Chybí hlas.';
                return;
            }

            const sentenceElement = textSentences[currentSentenceIndex];
            const textToSpeak = sentenceElement.textContent.trim();
            if (!textToSpeak) {
                currentSentenceIndex++;
                speakNextSentence();
                return;
            }

            currentUtterance = new SpeechSynthesisUtterance(textToSpeak);
            currentUtterance.voice = voices[voiceSelect.value];
            currentUtterance.rate = parseFloat(rateInput.value);
            currentUtterance.volume = parseFloat(volumeInput.value); // Podpora hlasitosti (funguje v některých prohlížečích)

            currentUtterance.onend = () => {
                currentSentenceIndex++;
                speakNextSentence();
            };

            currentUtterance.onstart = () => {
                highlightCurrentSentence();
                statusSpan.textContent = ` 🎤 Věta ${currentSentenceIndex + 1}`;
            };

            synth.speak(currentUtterance);
        }

        function startReading() {
            if (synth.speaking && !synth.paused) return;
            if (synth.paused) {
                synth.resume();
                statusSpan.textContent = ' 🎙️ Pokračuje...';
            } else {
                synth.cancel();
                speakNextSentence();
            }
        }

        function pauseReading() {
            if (synth.speaking && !synth.paused) {
                synth.pause();
                statusSpan.textContent = ` ⏸️ Pozastaveno`;
                saveBookmark();
            }
        }

        function stopAndSave() {
            if (synth.speaking) synth.cancel();
            statusSpan.textContent = ` 🛑 Zastaveno`;
            saveBookmark();
        }

        // === Ošetření opuštění stránky nebo přepnutí knihy ===
        function handleBeforeUnload() {
            saveBookmark();
            saveGlobalSettings();
        }

        window.addEventListener('beforeunload', handleBeforeUnload);

        // Před odesláním formuláře pro výběr knihy uložíme aktuální stav
        if (bookSelectForm) {
            bookSelectForm.addEventListener('submit', () => {
                saveBookmark();
                saveGlobalSettings();
            });
        }

        // === Event listenery ===
        rateInput.addEventListener('change', saveGlobalSettings);
        volumeInput.addEventListener('change', saveGlobalSettings);

        playButton.addEventListener('click', startReading);
        pauseButton.addEventListener('click', pauseReading);
        stopButton.addEventListener('click', stopAndSave);

        // === Start ===
        document.addEventListener('DOMContentLoaded', () => {
            loadGlobalSettings();
            prepareText();
        });
    </script>
</body>
</html>