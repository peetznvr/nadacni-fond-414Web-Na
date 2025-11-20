const BOOK_ID = 414; // Pevná ID knihy pro ukázku
const USER_ID = 1;   // Pevná ID uživatele (reálně by se bralo ze session/PHP)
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
let textToSpeak = '';
let textSentences = []; // Pole pro jednotlivé věty/odstavce

// --- 1. Inicializace a Hlasy ---

function populateVoiceList() {
    voices = synth.getVoices().filter(voice => voice.lang.startsWith('cs-'));
    
    // Vyčistíme a naplníme seznam
    voiceSelect.innerHTML = ''; 
    
    if (voices.length === 0) {
        voiceSelect.innerHTML = '<option value="">Žádné české hlasy nenalezeny</option>';
        statusSpan.textContent = ' ⚠️ Česká TTS není v prohlížeči dostupná.';
        return;
    }

    voices.forEach((voice, index) => {
        const option = document.createElement('option');
        option.textContent = `${voice.name} (${voice.lang})`;
        option.setAttribute('data-name', voice.name);
        option.value = index;
        voiceSelect.appendChild(option);
    });
}

// Získání hlasů trvá, musíme počkat na událost
populateVoiceList();
if (synth.onvoiceschanged !== undefined) {
    synth.onvoiceschanged = populateVoiceList;
}

// --- 2. Načtení a Rozdělení Textu ---

function prepareText() {
    // Vezmeme text z HTML a rozdělíme ho na pole
    textSentences = Array.from(textElement.querySelectorAll('[data-sentence-index]'));
    
    // Nastavíme, aby se čtení začalo od 0, pokud nemáme záložku
    // V reálné aplikaci by zde bylo načtení uložené záložky přes AJAX
    loadBookmark();
}

function loadBookmark() {
    // *SIMULACE* načtení pozice z databáze:
    // Mělo by volat PHP, které vrátí 'currentSentenceIndex'
    const storedIndex = localStorage.getItem(`bookmark_${BOOK_ID}_${USER_ID}`); 
    if (storedIndex !== null) {
        currentSentenceIndex = parseInt(storedIndex, 10);
        statusSpan.textContent = ` Načtena záložka: věta ${currentSentenceIndex + 1}.`;
    } else {
        currentSentenceIndex = 0;
        statusSpan.textContent = ' Připraveno k zahájení čtení.';
    }
    highlightCurrentSentence();
}

// --- 3. Funkce pro Čtení ---

function speakNextSentence() {
    if (currentSentenceIndex >= textSentences.length) {
        statusSpan.textContent = ' ✅ Kniha dočtena.';
        currentSentenceIndex = 0; // Reset na začátek
        highlightCurrentSentence();
        return;
    }

    const sentenceElement = textSentences[currentSentenceIndex];
    textToSpeak = sentenceElement.textContent;
    
    currentUtterance = new SpeechSynthesisUtterance(textToSpeak);
    
    // Nastavení vybraného hlasu
    const selectedVoiceIndex = voiceSelect.value;
    if (selectedVoiceIndex !== "" && voices.length > 0) {
        currentUtterance.voice = voices[selectedVoiceIndex];
    }
    
    // Nastavení tempa
    currentUtterance.rate = parseFloat(rateInput.value);

    // Událost po dočtení věty
    currentUtterance.onend = () => {
        // Po dočtení jedné věty přejdeme na další
        currentSentenceIndex++;
        speakNextSentence();
    };

    // Událost pro zvýraznění (na začátku slova) - *Volitelný bonus, často komplexní*
    // Pro jednoduchost implementujeme pouze zvýraznění celé věty/odstavce
    currentUtterance.onstart = () => {
        highlightCurrentSentence();
    };
    
    synth.speak(currentUtterance);
    statusSpan.textContent = ` 🎤 Čte větu ${currentSentenceIndex + 1}...`;
}

function highlightCurrentSentence() {
    // Odebrat zvýraznění ze všech
    textSentences.forEach(el => el.classList.remove('highlight'));
    
    // Zvýraznit aktuální
    if (textSentences[currentSentenceIndex]) {
        textSentences[currentSentenceIndex].classList.add('highlight');
        // Posunout scroll na aktuální větu
        textSentences[currentSentenceIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}


// --- 4. Ovládání a Ukládání Záložek ---

function startReading() {
    if (synth.speaking && !synth.paused) {
        return; // Už čteme
    }
    if (synth.paused) {
        synth.resume();
        statusSpan.textContent = ` 🎙️ Pokračuje ve čtení...`;
    } else {
        // Zastavíme cokoliv starého a začneme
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
    if (synth.speaking) {
        synth.cancel(); // Zastaví čtení a triggeruje save
    }
    statusSpan.textContent = ` 🛑 Zastaveno a uložena záložka: věta ${currentSentenceIndex + 1}.`;
    saveBookmark();
}

function saveBookmark() {
    // Uložení aktuální pozice
    localStorage.setItem(`bookmark_${BOOK_ID}_${USER_ID}`, currentSentenceIndex);

    // Odeslání pozice na server pomocí AJAX (reálně by se volalo PHP)
    const position = {
        book_id: BOOK_ID,
        user_id: USER_ID,
        sentence_index: currentSentenceIndex
    };

    // *SIMULACE* AJAX požadavku na PHP skript
    fetch('uloz_zalozku.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(position)
    })
    .then(response => response.text())
    .then(data => {
        console.log('Odpověď ze serveru:', data);
    })
    .catch(error => {
        console.error('Chyba při ukládání záložky na server:', error);
    });
}

// --- 5. Event Listenery ---

playButton.addEventListener('click', startReading);
pauseButton.addEventListener('click', pauseReading);
stopButton.addEventListener('click', stopAndSave);

// Spustit přípravu textu po načtení DOM
document.addEventListener('DOMContentLoaded', prepareText);