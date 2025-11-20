<?php
// Cesta ke složce knih
$booksDir = __DIR__ . '/knihy';

// Vytvoření složky, pokud neexistuje
if (!is_dir($booksDir)) {
    mkdir($booksDir, 0755, true);
}

// Načtení seznamu knih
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

// Výchozí obsah
$bookContent = "Vítej v Nadačním fondu 414. Nahraj knihu nebo vyber z knihovny.";
$fileName = 'Výchozí Kniha NF414';
$bookId = 414;
$selectedFile = null;

// Zpracování nahrávání
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['book_file'])) {
    $file = $_FILES['book_file'];
    if ($file['error'] === UPLOAD_ERR_OK && mime_content_type($file['tmp_name']) === 'text/plain') {
        $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $timestamp = time();
        $targetFile = "$booksDir/{$safeName}_{$timestamp}.txt";
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $selectedFile = basename($targetFile);
        }
    }
}

// Načtení knihy z roletky
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_book'])) {
    $requestedFile = basename($_POST['select_book']);
    if (in_array($requestedFile, $existingBooks)) {
        $selectedFile = $requestedFile;
    }
}

// Načtení obsahu vybrané knihy
if ($selectedFile && file_exists("$booksDir/$selectedFile")) {
    $bookContent = file_get_contents("$booksDir/$selectedFile");
    $fileName = pathinfo($selectedFile, PATHINFO_FILENAME);
    $bookId = crc32($selectedFile);
} elseif (!empty($existingBooks)) {
    // Pokud není vybrána kniha, načti první
    $selectedFile = $existingBooks[0];
    $bookContent = file_get_contents("$booksDir/$selectedFile");
    $fileName = pathinfo($selectedFile, PATHINFO_FILENAME);
    $bookId = crc32($selectedFile);
}

// Rozdělení na věty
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
            margin: 20px;
        }
        h1, h2 {
            color: #BB86FC;
        }
        #upload-form, #library-select, #book-container {
            background-color: #1E1E1E;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        label {
            margin-right: 10px;
            color: #B0B0B0;
        }
        input[type="number"], select, button, input[type="file"] {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #333;
            background-color: #2C2C2C;
            color: #E0E0E0;
            margin-right: 15px;
            cursor: pointer;
        }
        button {
            cursor: pointer;
            background-color: #03DAC6;
            color: #000;
            font-weight: bold;
        }
        button:hover {
            opacity: 0.9;
        }
        #book-text { 
            border: 1px solid #333; 
            padding: 15px; 
            max-height: 120px;
            overflow-y: auto;
            white-space: normal;
            font-size: 16px;
            line-height: 1.5;
        }
        .sentence {
            display: block;
            margin: 4px 0;
            padding: 2px 0;
        }
        .highlight { 
            background-color: #FFEB3B;
            color: #121212;
            padding: 2px 4px;
            border-radius: 2px;
        }
        #controls {
            background-color: #1E1E1E;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>

    <h1>Digitální Knihovna NF414 📚</h1>

    <div id="upload-form">
        <h2>Načíst novou knihu (.txt)</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="book_file" accept=".txt" required>
            <button type="submit">Nahrát knihu</button>
        </form>
    </div>

    <div id="library-select">
        <h2>Knihovna – vyber uloženou knihu</h2>
        <form method="POST">
            <select name="select_book" required>
                <?php if (empty($existingBooks)): ?>
                    <option value="">(žádné knihy nejsou uloženy)</option>
                <?php else: ?>
                    <?php foreach ($existingBooks as $book): ?>
                        <option value="<?= htmlspecialchars($book) ?>" <?= ($selectedFile === $book) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(pathinfo($book, PATHINFO_FILENAME)) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <button type="submit" <?= empty($existingBooks) ? 'disabled' : '' ?>>Načíst knihu</button>
        </form>
    </div>

    <div id="controls">
        <label for="voice-select">Hlas:</label>
        <select id="voice-select"></select>

        <label for="rate-input">Rychlost (0.1–10.0):</label>
        <input type="number" id="rate-input" min="0.1" max="10" step="0.1" value="1.0">

        <button id="play-button">▶️ Přehrát</button>
        <button id="pause-button">⏸️ Pozastavit</button>
        <button id="stop-button">⏹️ Zastavit / Uložit záložku</button>
        <span id="status"> ⏳ Načítám hlasy...</span>
    </div>

    <div id="book-container">
        <h2>Aktuálně čteno: <span id="current-book-name"><?= htmlspecialchars($fileName) ?> (ID: <?= $bookId ?>)</span></h2>
        <div id="book-text">
            <?php foreach ($sentences as $index => $sentence): ?>
                <?php $text = trim($sentence); ?>
                <?php if (!empty($text)): ?>
                    <div class="sentence" data-sentence-index="<?= $index ?>"><?= htmlspecialchars($text) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        const BOOK_ID = <?= $bookId ?>;
        const USER_ID = 1;
        
        const synth = window.speechSynthesis;
        const textElement = document.getElementById('book-text');
        const voiceSelect = document.getElementById('voice-select');
        const rateInput = document.getElementById('rate-input');
        const playButton = document.getElementById('play-button');
        const pauseButton = document.getElementById('pause-button');
        const stopButton = document.getElementById('stop-button');
        const statusSpan = document.getElementById('status');

        let currentUtterance = null;
        let currentSentenceIndex = 0;
        let voices = [];
        let textSentences = [];

        function populateVoiceList() {
            voices = synth.getVoices().filter(voice => voice.lang.startsWith('cs'));
            voiceSelect.innerHTML = '';
            if (voices.length === 0) {
                voiceSelect.innerHTML = '<option value="-1">❌ Žádné české hlasy</option>';
                statusSpan.textContent = ' ⚠️ Česká TTS není dostupná.';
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

        function prepareText() {
            textSentences = Array.from(textElement.querySelectorAll('.sentence'));
        }

        function loadBookmark() {
            const storedIndex = localStorage.getItem(`bookmark_${BOOK_ID}_${USER_ID}`);
            if (storedIndex !== null && parseInt(storedIndex, 10) < textSentences.length) {
                currentSentenceIndex = parseInt(storedIndex, 10);
            } else {
                currentSentenceIndex = 0;
            }
            highlightCurrentSentence();
        }

        function saveBookmark() {
            localStorage.setItem(`bookmark_${BOOK_ID}_${USER_ID}`, currentSentenceIndex);
        }

        function speakNextSentence() {
            if (currentSentenceIndex >= textSentences.length) {
                statusSpan.textContent = ' ✅ Kniha dočtena.';
                currentSentenceIndex = 0;
                highlightCurrentSentence();
                return;
            }

            if (voiceSelect.value === "-1" || voices.length === 0) {
                statusSpan.textContent = ' ❌ Chybí český hlas.';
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

            currentUtterance.onend = () => {
                currentSentenceIndex++;
                speakNextSentence();
            };

            currentUtterance.onstart = () => {
                highlightCurrentSentence();
                statusSpan.textContent = ` 🎤 Čte větu ${currentSentenceIndex + 1}...`;
            };

            synth.speak(currentUtterance);
        }

        function highlightCurrentSentence() {
            textSentences.forEach(el => el.classList.remove('highlight'));
            if (textSentences[currentSentenceIndex]) {
                textSentences[currentSentenceIndex].classList.add('highlight');
                textSentences[currentSentenceIndex].scrollIntoView({ behavior: 'auto', block: 'nearest' });
            }
        }

        function startReading() {
            if (synth.speaking && !synth.paused) return;
            if (synth.paused) {
                synth.resume();
                statusSpan.textContent = ' 🎙️ Pokračuje ve čtení...';
            } else {
                synth.cancel();
                speakNextSentence();
            }
        }

        function pauseReading() {
            if (synth.speaking && !synth.paused) {
                synth.pause();
                statusSpan.textContent = ` ⏸️ Pozastaveno na větě ${currentSentenceIndex + 1}.`;
                saveBookmark();
            }
        }

        function stopAndSave() {
            if (synth.speaking) synth.cancel();
            statusSpan.textContent = ` 🛑 Zastaveno. Záložka uložena: věta ${currentSentenceIndex + 1}.`;
            saveBookmark();
        }

        playButton.addEventListener('click', startReading);
        pauseButton.addEventListener('click', pauseReading);
        stopButton.addEventListener('click', stopAndSave);

        document.addEventListener('DOMContentLoaded', prepareText);
    </script>
</body>
</html>