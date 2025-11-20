<?php
// PHP pro zpracování nahrávání souborů a načítání obsahu knihy
$bookContent = "Vítej v Nadačním fondu 414. Zde se objeví text tvé nahrané knihy. Prozatím čtečka používá tento výchozí text pro ukázku funkcí.
Dnes se naučíš, jak funguje Text-to-Speech ve webovém prohlížeči. 
Díky PHP se pozice čtení dá snadno uložit do databáze, což ti umožní vrátit se ke čtení přesně tam, kde jsi přestal. 
Použij ovládací prvky nahoře pro spuštění, změnu hlasu nebo tempa. 
Pokud nevidíš český hlas, zkus jiný prohlížeč nebo zkontroluj nastavení řeči v tvém operačním systému. Zvýrazňování by mělo fungovat správně.";

$fileName = 'Výchozí Kniha NF414';
$bookId = 414; // Výchozí ID

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['book_file'])) {
    $file = $_FILES['book_file'];
    
    // Zkontrolovat chyby a typ souboru
    if ($file['error'] === UPLOAD_ERR_OK && mime_content_type($file['tmp_name']) === 'text/plain') {
        $bookContent = file_get_contents($file['tmp_name']);
        $fileName = pathinfo($file['name'], PATHINFO_FILENAME);
        // Generujeme jednoduché ID z názvu souboru (pro demonstraci)
        $bookId = crc32($fileName); 
    } else {
        $bookContent = "CHYBA PŘI NAHRÁVÁNÍ: Ujisti se, že nahráváš platný .txt soubor. (Chyba: " . $file['error'] . ")";
    }
}

// Rozdělení textu na odstavce/věty pro JS (oddělujeme dvěma novými řádky a filtrujeme prázdné)
$paragraphs = array_filter(explode("\n\n", $bookContent), 'trim');
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Digitální Knihovna TTS - Dark Theme (NF414)</title>
    <style>
        /* Dark Theme CSS */
        body {
            background-color: #121212;
            color: #E0E0E0;
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        h1, h2 {
            color: #BB86FC; /* Fialová pro nadpisy (přesně jako na tvém obrázku) */
        }
        #controls, #upload-form, #book-container {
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
            background-color: #03DAC6; /* Akcentní barva */
            color: #000;
            font-weight: bold;
        }
        button:hover {
            opacity: 0.9;
        }
        #book-text { 
            border: 1px solid #333; 
            padding: 15px; 
            max-height: 400px; 
            overflow-y: scroll;
            white-space: pre-wrap; /* Zachová formátování mezer */
        }
        /* KLÍČOVÁ OPRAVA CSS: Zajištění viditelnosti zvýraznění a správné zobrazení bloku */
        .sentence {
            padding: 5px 0; /* Malý padding pro lepší viditelnost zvýraznění */
            margin-bottom: 5px;
        }
        .highlight { 
            background-color: #FFEB3B; /* Nová, výrazná žlutá (Materiál Yellow 500) */
            color: #121212; /* Černý text na žlutém pozadí */
            padding: 5px; /* Více místa okolo textu */
            border-radius: 3px;
            display: block; /* Zvýrazní celý blok/řádek */
        }
    </style>
</head>
<body>

    <h1>Digitální Knihovna NF414 📚</h1>

    <div id="upload-form">
        <h2>Načíst Kniha (.txt)</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="book_file" accept=".txt" required>
            <button type="submit">Načíst Kniha</button>
        </form>
    </div>

    <div id="controls">
        <h2>Ovládání Čtečky</h2>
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
        <h2>Aktuálně čteno: <span id="current-book-name"><?php echo htmlspecialchars($fileName); ?> (ID: <?php echo $bookId; ?>)</span></h2>
        <div id="book-text">
            <?php 
            $sentenceIndex = 0;
            foreach ($paragraphs as $p) {
                $text = trim($p);
                if (!empty($text)) {
                    // Používáme DIV s třídou 'sentence' a indexem
                    echo "<div class='sentence' data-sentence-index=\"$sentenceIndex\">" . nl2br(htmlspecialchars($text)) . "</div>";
                    $sentenceIndex++;
                }
            }
            ?>
        </div>
    </div>

    <script>
        // Nastavení dynamických proměnných pro JavaScript z PHP
        const BOOK_ID = <?php echo $bookId; ?>;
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

        // --- 1. Načítání Hlasů ---

        function populateVoiceList() {
            voices = synth.getVoices().filter(voice => voice.lang.startsWith('cs'));
            
            voiceSelect.innerHTML = ''; 
            
            if (voices.length === 0) {
                voiceSelect.innerHTML = '<option value="-1">❌ Žádné české hlasy nenalezeny</option>';
                statusSpan.textContent = ' ⚠️ Česká TTS není dostupná. Zkuste jiný prohlížeč.';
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


        // --- 2. Načtení a Správa Záložky ---

        function prepareText() {
            // Správné načtení DIVů s třídou 'sentence'
            textSentences = Array.from(textElement.querySelectorAll('.sentence'));
            console.log(`Načteno ${textSentences.length} odstavců pro čtení.`);
        }

        function loadBookmark() {
            const storedIndex = localStorage.getItem(`bookmark_${BOOK_ID}_${USER_ID}`); 
            if (storedIndex !== null && parseInt(storedIndex, 10) < textSentences.length) {
                currentSentenceIndex = parseInt(storedIndex, 10);
                statusSpan.textContent += ` Načtena záložka: odstavec ${currentSentenceIndex + 1}.`;
            } else {
                currentSentenceIndex = 0;
                statusSpan.textContent += ' Připraveno k zahájení čtení.';
            }
            highlightCurrentSentence(); // Zvýrazní výchozí/načtenou pozici i před čtením
        }

        function saveBookmark() {
            localStorage.setItem(`bookmark_${BOOK_ID}_${USER_ID}`, currentSentenceIndex);
            console.log(`Záložka uložena lokálně na pozici: ${currentSentenceIndex}`);
            
            // Poznámka: Kód pro volání uloz_zalozku.php je pro jednoduchost vypuštěn,
            // ale v reálné aplikaci by zde byl AJAX požadavek.
        }


        // --- 3. Funkce pro Čtení ---

        function speakNextSentence() {
            if (currentSentenceIndex >= textSentences.length) {
                statusSpan.textContent = ' ✅ Kniha dočtena. Záložka resetována.';
                currentSentenceIndex = 0; 
                highlightCurrentSentence();
                synth.cancel();
                return;
            }

            if (voiceSelect.value === "-1" || voices.length === 0) {
                statusSpan.textContent = ' ❌ Nelze číst, chybí český hlas.';
                return;
            }

            const sentenceElement = textSentences[currentSentenceIndex];
            const textToSpeak = sentenceElement.textContent;
            
            currentUtterance = new SpeechSynthesisUtterance(textToSpeak);
            
            currentUtterance.voice = voices[voiceSelect.value];
            currentUtterance.rate = parseFloat(rateInput.value);

            currentUtterance.onend = () => {
                currentSentenceIndex++;
                speakNextSentence();
            };

            currentUtterance.onstart = () => {
                // Zajišťujeme zvýraznění hned při startu čtení aktuálního odstavce
                highlightCurrentSentence();
            };
            
            synth.speak(currentUtterance);
            statusSpan.textContent = ` 🎤 Čte odstavec ${currentSentenceIndex + 1}...`;
        }

        function highlightCurrentSentence() {
            // Odebrat zvýraznění ze všech
            textSentences.forEach(el => el.classList.remove('highlight'));
            
            // Zvýraznit aktuální
            if (textSentences[currentSentenceIndex]) {
                textSentences[currentSentenceIndex].classList.add('highlight');
                // Posunout scroll na aktuální odstavec (střed obrazovky)
                textSentences[currentSentenceIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }


        // --- 4. Ovládání ---

        function startReading() {
            if (synth.speaking && !synth.paused) {
                return; 
            }
            if (synth.paused) {
                synth.resume();
                statusSpan.textContent = ` 🎙️ Pokračuje ve čtení...`;
            } else {
                synth.cancel(); 
                // Vždy zvýrazníme, než začneme číst
                highlightCurrentSentence(); 
                speakNextSentence();
            }
        }

        function pauseReading() {
            if (synth.speaking && !synth.paused) {
                synth.pause();
                statusSpan.textContent = ` ⏸️ Pozastaveno na odstavci ${currentSentenceIndex + 1}.`;
                saveBookmark();
            }
        }

        function stopAndSave() {
            if (synth.speaking) {
                synth.cancel(); 
            }
            statusSpan.textContent = ` 🛑 Zastaveno a uložena záložka: odstavec ${currentSentenceIndex + 1}.`;
            saveBookmark();
        }

        // --- 5. Event Listenery ---

        playButton.addEventListener('click', startReading);
        pauseButton.addEventListener('click', pauseReading);
        stopButton.addEventListener('click', stopAndSave);

        document.addEventListener('DOMContentLoaded', prepareText);
    </script>
</body>
</html>