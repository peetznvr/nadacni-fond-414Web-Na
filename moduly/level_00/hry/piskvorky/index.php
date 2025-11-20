<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karetní Hra Prší proti AI</title>
    <!-- Načtení Tailwind CSS pro stylování -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Konfigurace tmavého motivu */
        :root {
            color-scheme: dark;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #1f2937; /* Tmavě šedé pozadí */
        }
        .card-container {
            perspective: 1000px;
        }
        .card {
            width: 80px;
            height: 120px;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 4px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            user-select: none;
        }
        .card-back {
            background-color: #3b82f6; /* Modré rub karty */
            background-image: repeating-linear-gradient(45deg, #2563eb 0, #3b82f6 10px);
            border: 4px solid #fff;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        .card.active:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.6);
        }
        .card.disabled {
            opacity: 0.6;
            cursor: not-allowed;
            filter: grayscale(10%);
        }
        .red {
            color: #ef4444; /* Červená barva pro srdce a kule */
        }
        .black {
            color: #1f2937; /* Tmavá barva pro žaludy a listy */
        }
        .card-inner {
            background-color: #fff;
            border-radius: 4px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 8px;
            border: 1px solid #ccc;
        }
        .card-symbol {
            font-size: 1.5rem;
            line-height: 1;
        }
        .card-rank {
            font-size: 1.2rem;
            line-height: 1;
        }
        #playerHand {
            min-height: 140px; /* Zajištění prostoru */
        }
        #aiHand .card {
            cursor: default;
        }
    </style>
</head>
<body class="p-8">

    <div class="container mx-auto max-w-4xl">
        <h1 class="text-4xl font-extrabold text-white mb-8 text-center border-b border-gray-700 pb-4">
            Karetní Hra Prší 🌧️
        </h1>

        <!-- Herní Stav a UI -->
        <div class="bg-gray-800 p-6 rounded-xl shadow-2xl mb-8">
            <div id="status" class="text-2xl font-bold text-center mb-4 text-white">
                Vítejte! Stiskněte "Nová Hra" pro začátek.
            </div>
            <div id="message" class="text-lg text-center text-yellow-400 mb-4 h-6"></div>

            <div class="flex justify-center space-x-4 mb-6">
                <button id="newGameButton" class="px-6 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition duration-200 shadow-md">
                    Nová Hra
                </button>
                <button id="restartButton" class="px-6 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition duration-200 shadow-md hidden">
                    Restart
                </button>
            </div>
        </div>

        <!-- Ruka AI -->
        <div class="bg-gray-800 p-4 rounded-lg mb-8 shadow-xl">
            <h2 class="text-xl font-bold text-gray-400 mb-2">AI (Počítač) <span id="aiCardCount" class="text-red-400">(0 karet)</span></h2>
            <div id="aiHand" class="flex flex-wrap gap-2 justify-center">
                <!-- AI karty zde -->
            </div>
        </div>

        <!-- Herní plocha: Balíček a Odhozené karty -->
        <div class="flex justify-center space-x-12 mb-8 items-start min-h-[140px]">

            <!-- Balíček pro dobírání -->
            <div class="text-center">
                <h3 class="text-lg font-semibold text-gray-300 mb-2">Balíček (<span id="drawPileCount">0</span>)</h3>
                <div id="drawPile" class="card-container">
                    <!-- Karta z rubu -->
                </div>
                <button id="drawCardButton" class="px-4 py-2 mt-3 bg-blue-600 text-white font-bold text-sm rounded-lg hover:bg-blue-700 transition duration-200 disabled:opacity-50" disabled>
                    Vzít kartu
                </button>
            </div>

            <!-- Odhozená karta -->
            <div class="text-center">
                <h3 class="text-lg font-semibold text-gray-300 mb-2">Odhozeno (Barva: <span id="currentSuitDisplay" class="text-yellow-400">---</span>)</h3>
                <div id="discardPile" class="card-container">
                    <!-- Vrchní karta zde -->
                </div>
                <!-- Výběr barvy po zahrání Svrška (Q) -->
                <div id="suitSelection" class="mt-4 flex flex-col items-center space-y-2 hidden">
                    <h4 class="text-sm font-semibold text-gray-300">Zvolte barvu:</h4>
                    <div class="flex space-x-1">
                        <button data-suit="♥️" class="suit-button text-red-500 text-xl hover:scale-125 transition">♥️</button>
                        <button data-suit="♦️" class="suit-button text-red-500 text-xl hover:scale-125 transition">♦️</button>
                        <button data-suit="♣️" class="suit-button text-black text-xl hover:scale-125 transition">♣️</button>
                        <button data-suit="♠️" class="suit-button text-black text-xl hover:scale-125 transition">♠️</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ruka hráče -->
        <div class="bg-gray-800 p-4 rounded-lg shadow-xl border-t-4 border-blue-500">
            <h2 class="text-xl font-bold text-white mb-2">VY <span id="playerCardCount" class="text-green-400">(0 karet)</span></h2>
            <div id="playerHand" class="flex flex-wrap gap-2 justify-center">
                <!-- Karty hráče zde -->
            </div>
        </div>
    </div>

    <script>
        // --- DECK A KARTY ---
        const SUITS = [
            { name: 'Srdce', symbol: '♥️', color: 'red' },
            { name: 'Kule', symbol: '♦️', color: 'red' },
            { name: 'Žaludy', symbol: '♣️', color: 'black' },
            { name: 'Listy', symbol: '♠️', color: 'black' }
        ];
        const RANKS = ['7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
        
        // --- GAME STATE ---
        let deck = [];
        let playerHand = [];
        let aiHand = [];
        let discardPile = [];
        let currentPlayer = 'player'; // 'player' nebo 'ai'
        let gameActive = false;
        let specialAction = { draw: 0, skip: 0, requestedSuit: null };

        // --- DOM REFERENCES ---
        const statusEl = document.getElementById('status');
        const messageEl = document.getElementById('message');
        const playerHandEl = document.getElementById('playerHand');
        const aiHandEl = document.getElementById('aiHand');
        const discardPileEl = document.getElementById('discardPile');
        const drawPileEl = document.getElementById('drawPile');
        const drawPileCountEl = document.getElementById('drawPileCount');
        const playerCardCountEl = document.getElementById('playerCardCount');
        const aiCardCountEl = document.getElementById('aiCardCount');
        const newGameButton = document.getElementById('newGameButton');
        const restartButton = document.getElementById('restartButton');
        const drawCardButton = document.getElementById('drawCardButton');
        const currentSuitDisplayEl = document.getElementById('currentSuitDisplay');
        const suitSelectionEl = document.getElementById('suitSelection');

        // --- HELPER FUNCTIONS ---

        // Vytvoří nový balíček 32 karet
        function createDeck() {
            const newDeck = [];
            for (const suit of SUITS) {
                for (const rank of RANKS) {
                    newDeck.push({ rank, suit: suit.symbol, color: suit.color });
                }
            }
            return newDeck;
        }

        // Zamíchá balíček (Fisher-Yates)
        function shuffle(array) {
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
        }

        // Vykreslí jednu kartu (HTML element)
        function renderCard(card, isFaceUp = true, isPlayable = false) {
            const cardEl = document.createElement('div');
            cardEl.classList.add('card', 'card-container', 'transition');
            cardEl.dataset.rank = card.rank;
            cardEl.dataset.suit = card.suit;
            cardEl.classList.toggle('active', isPlayable);
            cardEl.classList.toggle('disabled', !isPlayable && isFaceUp);

            if (isFaceUp) {
                cardEl.innerHTML = `
                    <div class="card-inner ${card.color === 'red' ? 'red' : 'black'}">
                        <div class="card-rank">${card.rank}</div>
                        <div class="card-symbol text-center">${card.suit}</div>
                        <div class="card-rank self-end">${card.rank}</div>
                    </div>
                `;
            } else {
                cardEl.classList.add('card-back');
                cardEl.innerHTML = '🂠'; // Unicode pro zadní stranu karty
            }
            return cardEl;
        }

        // Vrátí vrchní kartu odhozené hromádky
        function getTopCard() {
            return discardPile[0];
        }

        // Zjistí, zda je karta platná pro zahrání
        function isCardValid(card) {
            // Kontrola, zda je hra aktivní
            if (!gameActive) return false;
            
            const topCard = getTopCard();
            const currentSuit = specialAction.requestedSuit || topCard.suit;

            // Královna (Q) se může hrát kdykoli
            if (card.rank === 'Q') return true;

            // Přebíjení speciální akce (7 na 7, A na A)
            if (specialAction.draw > 0 && card.rank === '7') return true;
            if (specialAction.skip > 0 && card.rank === 'A') return true;
            
            // Základní pravidlo: stejná hodnota nebo barva (včetně požadované barvy po Q)
            if (card.rank === topCard.rank || card.suit === currentSuit) return true;

            return false;
        }

        // --- GAME LOGIC ---

        function startGame() {
            // Skrytí/Zobrazení tlačítek
            newGameButton.classList.add('hidden');
            restartButton.classList.remove('hidden');

            // Inicializace stavu
            deck = createDeck();
            shuffle(deck);
            playerHand = [];
            aiHand = [];
            discardPile = [];
            currentPlayer = 'player';
            gameActive = true;
            specialAction = { draw: 0, skip: 0, requestedSuit: null };

            // Rozdání karet (4 pro každého)
            for (let i = 0; i < 4; i++) {
                playerHand.push(deck.pop());
                aiHand.push(deck.pop());
            }

            // Položení první karty na odhazovací balíček (musí být hrací)
            let firstCard = deck.pop();
            // První karta nesmí být speciální (Q, 7, A), pokud ano, vracíme ji a dobíráme novou
            while (firstCard.rank === 'Q' || firstCard.rank === '7' || firstCard.rank === 'A') {
                deck.unshift(firstCard); // Vložíme zpět na začátek
                shuffle(deck);
                firstCard = deck.pop();
            }
            discardPile.push(firstCard);
            
            // První tah je vždy na hráči
            updateUI();
            updateStatus('Začíná Hráč. Táhněte nebo zahrajte kartu.', 'text-green-400');
        }

        function updateStatus(message, colorClass = 'text-white') {
            statusEl.textContent = message;
            statusEl.className = `text-2xl font-bold text-center mb-4 ${colorClass}`;
        }
        
        function showMessage(message, colorClass = 'text-yellow-400') {
            messageEl.textContent = message;
            messageEl.className = `text-lg text-center mb-4 h-6 ${colorClass}`;
            setTimeout(() => {
                messageEl.textContent = '';
                messageEl.className = `text-lg text-center text-yellow-400 mb-4 h-6`;
            }, 3000);
        }

        // Vykreslí celý herní stav
        function updateUI() {
            // 1. Ruka hráče
            playerHandEl.innerHTML = '';
            // Třídění pro lepší přehled (podle barvy a pak podle hodnoty)
            playerHand.sort((a, b) => SUITS.indexOf(SUITS.find(s => s.symbol === a.suit)) - SUITS.indexOf(SUITS.find(s => s.symbol === b.suit)) || RANKS.indexOf(a.rank) - RANKS.indexOf(b.rank));
            playerHand.forEach(card => {
                // Karta je hratelná jen, když je na tahu hráč a NENÍ potřeba vybírat barvu
                const isPlayable = isCardValid(card) && currentPlayer === 'player' && !suitSelectionEl.classList.contains('flex'); 
                const cardEl = renderCard(card, true, isPlayable);
                if (isPlayable) {
                    cardEl.addEventListener('click', () => handlePlayerMove(card));
                }
                playerHandEl.appendChild(cardEl);
            });
            playerCardCountEl.textContent = `(${playerHand.length} karet)`;

            // 2. Ruka AI (jen rub karet)
            aiHandEl.innerHTML = '';
            for (let i = 0; i < aiHand.length; i++) {
                aiHandEl.appendChild(renderCard({ rank: '', suit: '' }, false));
            }
            aiCardCountEl.textContent = `(${aiHand.length} karet)`;

            // 3. Odhozená hromádka (vrchní karta)
            discardPileEl.innerHTML = '';
            if (discardPile.length > 0) {
                discardPileEl.appendChild(renderCard(getTopCard(), true));
            } else {
                 discardPileEl.innerHTML = '<div class="card bg-gray-700/50 flex items-center justify-center text-gray-500">PRÁZDNÉ</div>';
            }

            // 4. Dobírací balíček
            drawPileEl.innerHTML = '';
            if (deck.length > 0) {
                 drawPileEl.appendChild(renderCard({ rank: '', suit: '' }, false));
            } else {
                drawPileEl.innerHTML = '<div class="card bg-gray-700/50 flex items-center justify-center text-gray-500">PRÁZDNÉ</div>';
            }
            drawPileCountEl.textContent = deck.length;
            
            // 5. Zobrazení aktuální požadované barvy
            const currentSuit = specialAction.requestedSuit || (discardPile.length > 0 ? getTopCard().suit : '---');
            currentSuitDisplayEl.textContent = currentSuit;
            const suitColor = SUITS.find(s => s.symbol === currentSuit)?.color;
            currentSuitDisplayEl.classList.remove('text-yellow-400', 'text-red-500', 'text-black');
            if (suitColor === 'red') {
                currentSuitDisplayEl.classList.add('text-red-500');
            } else if (suitColor === 'black') {
                currentSuitDisplayEl.classList.add('text-black');
            } else {
                currentSuitDisplayEl.classList.add('text-yellow-400');
            }

            
            // 6. Tlačítko Vzít kartu - OPRAVENÁ LOGIKA ZDE
            if (currentPlayer === 'player' && gameActive && !suitSelectionEl.classList.contains('flex')) {
                 if (specialAction.draw > 0) {
                     // Musí dobírat kvůli 7 (a buď nemá 7 na přebití, nebo se rozhodl nehrát)
                     drawCardButton.textContent = `Dobrat ${specialAction.draw} karet (7)`;
                     drawCardButton.disabled = false;
                 } else if (!canPlayerPlayCard(false)) { 
                     // Nemá co hrát, dobírá 1 kartu
                     drawCardButton.textContent = `Vzít 1 kartu`;
                     drawCardButton.disabled = false;
                 } else {
                     // Může hrát, tlačítko je neaktivní, aby hrál
                     drawCardButton.textContent = `Vzít kartu`;
                     drawCardButton.disabled = true;
                 }
            } else {
                 drawCardButton.textContent = `Vzít kartu`;
                 drawCardButton.disabled = true;
            }
        }
        
        // --- TAH HRÁČE ---
        function handlePlayerMove(card) {
            if (currentPlayer !== 'player' || !gameActive || suitSelectionEl.classList.contains('flex')) return;

            if (isCardValid(card)) {
                // Odstranění karty z ruky hráče
                const index = playerHand.findIndex(c => c.rank === card.rank && c.suit === card.suit);
                if (index > -1) {
                    const playedCard = playerHand.splice(index, 1)[0];
                    discardPile.unshift(playedCard); // Přidání na odhazovací balíček
                    
                    applySpecialRule(playedCard, 'ai');

                    updateUI();
                    
                    if (checkWin()) return;
                    
                    // Volba barvy pro Královnu
                    if (playedCard.rank === 'Q') {
                        showSuitSelection();
                    } else {
                        // Normální karta, přepínáme na AI
                        switchTurn();
                    }
                }
            } else {
                showMessage('Tato karta není platná!', 'text-red-500');
            }
        }
        
        // --- SPECIÁLNÍ PRAVIDLA ---
        
        // Aplikuje speciální pravidlo na protihráče
        function applySpecialRule(card, targetPlayer) {
            let actionText = '';
            
            // Královna (Q) se řeší volbou barvy později
            if (card.rank !== 'Q') {
                 specialAction.requestedSuit = null; // Reset požadované barvy
            }
            
            if (card.rank === '7') {
                specialAction.draw += 2;
                actionText = `Zahráno 7. ${targetPlayer === 'player' ? 'Musíte' : 'AI musí'} dobírat ${specialAction.draw} karet.`;
            } else if (card.rank === 'A') {
                specialAction.skip += 1;
                actionText = `Zahráno A. ${targetPlayer === 'player' ? 'Musíte' : 'AI musí'} stát ${specialAction.skip} tah(y).`;
            } else if (card.rank === 'Q') {
                actionText = `Zahráno Q. Volí se nová barva.`;
            }
            
            if (actionText) showMessage(actionText);
        }

        // --- DOBÍRÁNÍ ---
        function drawCards(count, targetHand) {
            let cardsDrawn = 0;
            for (let i = 0; i < count; i++) {
                if (deck.length === 0) {
                    if (discardPile.length > 1) {
                        // Přesun odhozených karet zpět do balíčku
                        const topCard = discardPile.shift(); // Udržíme vrchní kartu
                        deck = discardPile;
                        discardPile = [topCard];
                        shuffle(deck);
                        showMessage('Zamíchání odhozených karet do balíčku!', 'text-blue-400');
                    } else {
                        showMessage('Balíček je prázdný a nelze jej doplnit.', 'text-red-500');
                        break;
                    }
                }
                targetHand.push(deck.pop());
                cardsDrawn++;
            }
            return cardsDrawn;
        }

        // Listener pro tlačítko Vzít kartu
        drawCardButton.addEventListener('click', () => {
            if (currentPlayer !== 'player' || !gameActive || drawCardButton.disabled) return;
            
            let drawnCount = 0;

            if (specialAction.draw > 0) {
                // Hráč dobírá, protože nemůže/nechce přebít 7
                drawnCount = drawCards(specialAction.draw, playerHand);
                showMessage(`Dobráno ${drawnCount} karet kvůli Sedmě.`);
                specialAction.draw = 0; // Akce splněna
            } else {
                // Hráč nemá co hrát, dobírá 1
                drawnCount = drawCards(1, playerHand);
                showMessage('Dobrána 1 karta. Zkuste ji zahrát.');
            }
            
            updateUI();
            
            // Kontrola: Pokud má novou hratelnou kartu, zůstává tah
            if (drawnCount > 0 && canPlayerPlayCard(true)) {
                showMessage('Můžete zahrát právě dobranou kartu.', 'text-green-500');
            } else {
                // Tah přechází na AI
                switchTurn();
            }
        });

        // Kontrola, zda hráč může zahrát nějakou kartu
        function canPlayerPlayCard(checkOnlyLastCard = false) {
             const handToCheck = checkOnlyLastCard ? [playerHand[playerHand.length - 1]] : playerHand;
             
             // Pokud je aktivní 7, musíme mít 7 na přebití. Jinak můžeme hrát na barvu/hodnotu.
             for (const card of handToCheck) {
                 if (isCardValid(card)) return true;
             }
             return false;
        }

        // --- VOLBA BARVY (KRÁLOVNA) ---
        function showSuitSelection() {
            // Skrytí všech ovládacích prvků (deaktivace hratelných karet)
            playerHandEl.querySelectorAll('.card').forEach(el => el.classList.remove('active'));
            drawCardButton.disabled = true;
            
            // Zobrazení výběru barvy
            suitSelectionEl.classList.remove('hidden');
            suitSelectionEl.classList.add('flex');
            updateStatus('Zvolte barvu po zahrání Svrška (Q).', 'text-yellow-400');
        }

        document.querySelectorAll('.suit-button').forEach(button => {
            button.addEventListener('click', () => {
                const newSuit = button.dataset.suit;
                specialAction.requestedSuit = newSuit;
                
                // Skrytí výběru a přepnutí tahu
                suitSelectionEl.classList.add('hidden');
                suitSelectionEl.classList.remove('flex');
                
                updateUI();
                switchTurn(); // Po volbě barvy se tah vždy přepíná
            });
        });


        // --- TAH AI (OPRAVENÁ LOGIKA) ---
        
        // Pomocná funkce, která pouze zahraje kartu a aplikuje pravidlo
        function playAICard(card) {
            const index = aiHand.findIndex(c => c.rank === card.rank && c.suit === card.suit);
            if (index > -1) {
                const playedCard = aiHand.splice(index, 1)[0];
                discardPile.unshift(playedCard);
                
                applySpecialRule(playedCard, 'player'); 
                
                updateUI();
                return playedCard; // Vracíme zahranou kartu pro další logiku
            }
            return null;
        }

        // AI volba barvy (pro Královnu)
        function determineAISuit() {
            const suitCounts = {};
            for (const card of aiHand) {
                suitCounts[card.suit] = (suitCounts[card.suit] || 0) + 1;
            }
            
            // Vybereme barvu, které má AI nejvíce
            let bestSuit = null;
            let maxCount = -1;
            for (const suit of SUITS) {
                const count = suitCounts[suit.symbol] || 0;
                if (count > maxCount) {
                    maxCount = count;
                    bestSuit = suit.symbol;
                }
            }
            return bestSuit || SUITS[Math.floor(Math.random() * SUITS.length)].symbol;
        }

        function aiMove() {
            if (currentPlayer !== 'ai' || !gameActive) return;
            
            updateStatus('AI hraje...', 'text-red-400');
            
            // 1. Zpracování speciální akce (AI musí brát nebo stát)
            if (specialAction.draw > 0) {
                // Pokus o přebití Sedmou
                const sevenCard = aiHand.find(c => c.rank === '7');
                if (sevenCard) {
                    playAICard(sevenCard);
                    if (checkWin()) return;
                    setTimeout(switchTurn, 500); // Hraje 7, předá tah hráči
                    return; 
                } else {
                    // AI bere karty
                    const drawnCount = drawCards(specialAction.draw, aiHand);
                    showMessage(`AI dobírá ${drawnCount} karet kvůli Sedmě.`);
                    specialAction.draw = 0; // Akce splněna
                    updateUI();
                    setTimeout(switchTurn, 500); // Dobírá, předá tah hráči
                    return;
                }
            }
            
            if (specialAction.skip > 0) {
                 // Pokus o přebití Esom
                const aceCard = aiHand.find(c => c.rank === 'A');
                if (aceCard) {
                    playAICard(aceCard);
                    if (checkWin()) return;
                    setTimeout(switchTurn, 500); // Hraje A, předá tah hráči
                    return; 
                } else {
                    // AI stojí
                    showMessage(`AI stojí tah kvůli Esům. Zbývá ${specialAction.skip} stání.`);
                    specialAction.skip--; // Jeden tah stání odečten
                    updateUI();
                    setTimeout(switchTurn, 500); // Stojí, předá tah hráči
                    return;
                }
            }
            
            // 2. Najít platné karty
            const playableCards = aiHand.filter(isCardValid);

            if (playableCards.length > 0) {
                let cardToPlay;
                
                // a) Hrát Královnu (Q)
                const queenCard = playableCards.find(c => c.rank === 'Q');
                if (queenCard) {
                    cardToPlay = queenCard;
                }
                
                // b) Hrát speciální kartu (7 nebo A)
                else if (playableCards.find(c => c.rank === '7' || c.rank === 'A')) {
                    cardToPlay = playableCards.find(c => c.rank === '7' || c.rank === 'A');
                }
                
                // c) Hrát normální kartu (Preferuje shodnou barvu)
                else {
                    const topCard = getTopCard();
                    cardToPlay = playableCards.find(c => c.suit === (specialAction.requestedSuit || topCard.suit)) || playableCards[0];
                }
                
                const playedCard = playAICard(cardToPlay);
                if (!playedCard) return; // Karta nebyla zahrána
                
                if (checkWin()) return;

                // Zpracování Královny
                if (playedCard.rank === 'Q') {
                    const chosenSuit = determineAISuit();
                    specialAction.requestedSuit = chosenSuit;
                    showMessage(`AI zahrála Q a zvolila barvu ${chosenSuit}.`);
                    updateUI();
                }
                
                setTimeout(switchTurn, 500); // Po jakémkoli hraní karty přepínáme tah
                return;

            } else {
                // 3. AI nemá co hrát, dobírá 1 kartu
                drawCards(1, aiHand);
                showMessage('AI dobírá 1 kartu.', 'text-yellow-400');
                updateUI();
                
                // Kontrola, zda nová karta je hratelná
                if (aiHand.length > 0 && isCardValid(aiHand[aiHand.length - 1])) {
                    // AI může hrát právě dobranou kartu (zůstává na tahu)
                    showMessage('AI hraje právě dobranou kartu.');
                    setTimeout(aiMove, 500); // Opakování tahu AI
                } else {
                    // Tah přechází na hráče
                    setTimeout(switchTurn, 500); // Předá tah hráči
                }
            }
        }

        // --- ŘÍZENÍ TAHU ---

        function switchTurn() {
            if (!gameActive) return;
            
            currentPlayer = currentPlayer === 'player' ? 'ai' : 'player';

            if (currentPlayer === 'ai') {
                 // Tah AI
                 updateStatus('Na řadě je AI (Počítač).', 'text-red-400');
                 setTimeout(aiMove, 1000); 
            } else {
                 // Tah Hráče
                 updateStatus('Na řadě jste VY.', 'text-green-400');
                 
                 // Zpracování stání (Eso)
                 if (specialAction.skip > 0) {
                     showMessage(`Stojíte tah kvůli Esům. Zbývá ${specialAction.skip} stání.`);
                     specialAction.skip--;
                     setTimeout(switchTurn, 1000); // Okamžitý přechod zpět na AI
                     return;
                 }
                 
                 // Zpracování dobírání (Sedma)
                 if (specialAction.draw > 0) {
                     showMessage(`Musíte dobírat ${specialAction.draw} karet nebo hrát další Sedmu!`);
                 }
                 
                 updateUI();
            }
        }

        // --- VÝHRA A KONEC HRY ---
        function checkWin() {
            if (playerHand.length === 0) {
                endGame('player');
                return true;
            } else if (aiHand.length === 0) {
                endGame('ai');
                return true;
            }
            return false;
        }

        function endGame(winner) {
            gameActive = false;
            let message = '';
            let color = '';

            if (winner === 'player') {
                message = 'GRATULUJEME! VYHRÁLI JSTE! 👑';
                color = 'text-green-400';
            } else {
                message = 'AI VÁS PORAZILA. Zkuste to znovu. 🤖';
                color = 'text-red-400';
            }
            updateStatus(message, color);
            
            // Odhalíme karty AI
            aiHandEl.innerHTML = '';
            aiHand.forEach(card => {
                aiHandEl.appendChild(renderCard(card, true, false));
            });
            playerHandEl.querySelectorAll('.card').forEach(el => el.classList.remove('active'));
            drawCardButton.disabled = true;
        }

        // --- INITIAL SETUP ---
        document.addEventListener('DOMContentLoaded', () => {
            newGameButton.addEventListener('click', startGame);
            restartButton.addEventListener('click', startGame);
            
            // Inicializace UI před hrou
            updateUI(); 
            updateStatus('Vítejte v karetní hře Prší. Stiskněte "Nová Hra".', 'text-white');
        });

    </script>
</body>
</html>