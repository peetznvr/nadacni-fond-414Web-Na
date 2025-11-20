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
        // Pokud soubor už existuje, přeskoč ho – nemáme důvod ho duplikovat
        if (!file_exists($targetFile) && move_uploaded_file($file['tmp_name'], $targetFile)) {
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
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        label {
            margin-right: 10px;
            color: #B0B0B0;
            font-size: 14px;
        }
        input[type="number"], select, button, input[type="file"] {
            padding: 6px;
            border-radius: 4px;
            border: 1px solid #333;
            background-color: #2C2C2C;
            color: #E0E0E0;
            margin-right: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        button {
            cursor: pointer;
            background-color: #03DAC6;
            color: #000;
            font-weight: bold;
            padding: 6px 10px;
            font-size: 14px;
        }
        button:hover {
            opacity: 0.9;
        }
        #book-text { 
            border: 1px solid #333; 
            padding: 10px; 
            max-height: 120px;
            overflow-y: auto;
            white-space: normal;
            font-size: 15px;
            line-height: 1.5;
        }
        .sentence {
            display: block;
            margin: 3px 0;
            padding: 1px 0;
        }
        .highlight { 
            background-color: #FFEB3B;
            color: #121212;
            padding: 1px 3px;
            border-radius: 2px;
        }
        #controls {
            background-color: #1E1E1E;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ctrl-btn {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #03DAC6;
            border-radius: 4px;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            margin: 0;
            border: none;
        }
        .ctrl-btn:hover {
            opacity: 0.9;
        }
        .ctrl-label {
            font-size: 13px;
            margin: 0 5px;
        }
    </style>
</head>
<body>

    <h1>📚 Digitální Knihovna NF414</h1>

    <div id="upload-form">
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="book_file" accept=".txt" style="width: auto;">
            <button type="submit">📁 Nahrát</button>
        </form>
    </div>

    <div id="library-select">
        <form method="POST">
            <select name="select_book" required style="width: 250px;">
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
    </div>

    <div id="controls">
        <label class="ctrl-label">Hlas:</label>
        <select id="voice-select" style="width: 180px;"></select>

        <label class="ctrl-label">Rychlost:</label>
        <input type="number" id="rate-input" min="0.1" max="10" step="0.1" value="1.0" style="width: 60px;">

        <button class="ctrl-btn" id="play-button">▶️</button>
        <button class="ctrl-btn" id="pause-button">⏸️</button>
        <button class="ctrl-btn" id="stop-button">⏹️</button>
        <span id="status" style="font-size: 13px; margin-left: 10px;">⏳</span>
    </div>

    <div id="book-container">
        <h2 style="font-size: 16px; margin: 5px 0;">📖 Aktuálně čteno: <span id="current-book-name"><?= htmlspecialchars($fileName) ?> (ID: <?= $bookId ?>)</span></h2>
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
                statusSpan.textContent = ' ✅ Dočteno.';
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

        playButton.addEventListener('click', startReading);
        pauseButton.addEventListener('click', pauseReading);
        stopButton.addEventListener('click', stopAndSave);

        document.addEventListener('DOMContentLoaded', prepareText);
    </script>
</body>
</html>