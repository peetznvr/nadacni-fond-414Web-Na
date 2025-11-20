<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Živé zprávy – TTS</title>
  <style id="theme-style">
    :root {
      --bg: #ffffff;
      --text: #222222;
      --card-bg: #f8f9fa;
      --border: #e0e0e0;
      --btn-bg: #4CAF50;
      --btn-hover: #45a049;
      --accent: #1976d2;
    }
    .dark {
      --bg: #121212;
      --text: #e0e0e0;
      --card-bg: #1e1e1e;
      --border: #333333;
      --btn-bg: #388E3C;
      --btn-hover: #2E7D32;
      --accent: #64B5F6;
    }
    body {
      background: var(--bg);
      color: var(--text);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 20px;
      margin: 0;
      transition: background 0.3s, color 0.3s;
    }
    .container {
      max-width: 900px;
      margin: 0 auto;
    }
    h1 {
      text-align: center;
      margin-bottom: 20px;
      color: var(--accent);
    }
    .controls {
      display: flex;
      gap: 15px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }
    button {
      padding: 10px 16px;
      background: var(--btn-bg);
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 15px;
    }
    button:hover {
      background: var(--btn-hover);
    }
    .sources {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 12px;
      margin: 20px 0;
    }
    .source-item {
      background: var(--card-bg);
      padding: 10px;
      border-radius: 6px;
      border: 1px solid var(--border);
    }
    .news-list {
      margin-top: 20px;
    }
    .news-item {
      background: var(--card-bg);
      padding: 14px;
      margin: 10px 0;
      border-radius: 8px;
      border-left: 4px solid var(--accent);
    }
    .source-tag {
      font-size: 0.85em;
      color: var(--accent);
      margin-top: 6px;
    }
    .status {
      text-align: center;
      font-size: 0.9em;
      color: var(--accent);
      margin-top: 10px;
    }
    @media (max-width: 600px) {
      .sources { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body class="light">
  <div class="container">
    <h1>🔊 Živé zprávy – TTS</h1>

    <div class="controls">
      <button onclick="toggleTheme()">🌓 Dark/Light</button>
      <button onclick="loadNews()">Načíst hned</button>
      <button onclick="toggleAuto()">🔁 Auto: <span id="autoStatus">VYPNUTO</span></button>
      <button onclick="playAll()">Přehrát vše</button>
    </div>

    <h3>Zdroje zpráv:</h3>
    <div class="sources" id="sourcesContainer"></div>

    <div class="news-list" id="newsList"></div>
    <div class="status" id="status"></div>
  </div>

  <script>
    // === Konfigurace ===
    const SOURCES = {
      "iDNES": "https://www.idnes.cz/rss.aspx",
      "Novinky.cz": "https://www.novinky.cz/rss",
      "ČTK": "https://www.ceskenoviny.cz/rss/",
      "Aktuálně.cz": "https://www.aktualne.cz/rss",
      "Seznam Zprávy": "https://www.seznamzpravy.cz/rss",
      "Deník.cz": "https://www.denik.cz/rss.html",
      "Hospodářské noviny": "https://ihned.cz/rss",
      "BBC News": "http://feeds.bbci.co.uk/news/rss.xml",
      "Reuters": "http://feeds.reuters.com/reuters/topNews",
      "DW News": "http://rss.dw.com/xml/rss-cz-all",
      "ČRo Radiožurnál": "https://www.rozhlas.cz/radiozurnal/rss",
      "Respekt": "https://www.respekt.cz/rss",
      "Lidovky.cz": "https://www.lidovky.cz/rss.aspx",
      "Blesk.cz": "https://www.blesk.cz/rss",
      "Aha!": "https://www.ahaonline.cz/rss",
      "Česká televize": "https://www.ceskatelevize.cz/rss/ct24/"
    };

    let autoRefresh = false;
    let intervalId = null;
    let seenLinks = new Set();
    let selectedSources = JSON.parse(localStorage.getItem('selectedSources')) || {};
    
    // Inicializace výběru
    Object.keys(SOURCES).forEach(key => {
      if (selectedSources[key] === undefined) selectedSources[key] = true;
    });

    // === Načtení RSS přes proxy ===
    async function fetchRSS(url) {
      // Použijeme CORS proxy
      const proxyUrl = `https://api.allorigins.win/raw?url=${encodeURIComponent(url)}`;
      const res = await fetch(proxyUrl);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const text = await res.text();
      const parser = new DOMParser();
      return parser.parseFromString(text, "application/xml");
    }

    // === Načtení zpráv ===
    async function loadNews() {
      const newsList = document.getElementById('newsList');
      const statusEl = document.getElementById('status');
      let allNews = [];

      statusEl.textContent = "Načítám zprávy...";

      for (const [name, url] of Object.entries(SOURCES)) {
        if (!selectedSources[name]) continue;

        try {
          const xml = await fetchRSS(url);
          const items = xml.querySelectorAll('item');
          for (const item of items) {
            const title = item.querySelector('title')?.textContent?.trim();
            const link = item.querySelector('link')?.textContent?.trim();
            const pubDate = item.querySelector('pubDate')?.textContent;

            if (!title || !link || seenLinks.has(link)) continue;

            // Filtruj jen dnešní zprávy
            const pubTime = new Date(pubDate);
            const today = new Date();
            if (pubTime.toDateString() === today.toDateString()) {
              allNews.push({ title, source: name, link });
              seenLinks.add(link);
            }
          }
        } catch (err) {
          console.warn(`Chyba při načítání ${name}:`, err.message);
        }
      }

      // Zobraz nové zprávy
      if (allNews.length > 0) {
        allNews.forEach(item => {
          const div = document.createElement('div');
          div.className = 'news-item';
          div.innerHTML = `
            <strong>${escapeHtml(item.title)}</strong>
            <div class="source-tag">${escapeHtml(item.source)}</div>
            <a href="${escapeHtml(item.link)}" target="_blank" style="font-size:0.85em;color:var(--accent);">→ otevřít</a>
          `;
          newsList.prepend(div);

          // Přehrát TTS
          speak(item.title, item.source);
        });
        statusEl.textContent = `Přidáno ${allNews.length} nových zpráv.`;
      } else {
        statusEl.textContent = "Žádné nové zprávy.";
      }
    }

    // === TTS ===
    function speak(text, source) {
      if (!('speechSynthesis' in window)) return;
      const utterance = new SpeechSynthesisUtterance(`${source}: ${text}`);
      utterance.lang = source.includes('BBC') || source.includes('Reuters') ? 'en-US' : 'cs-CZ';
      utterance.rate = 0.9;
      speechSynthesis.speak(utterance);
    }

    // === Ostatní funkce ===
    function escapeHtml(str) {
      return str.replace(/[&<>"']/g, m => ({
        '&': '&amp;',
        '<': '<',
        '>': '>',
        '"': '&quot;',
        "'": '&#039;'
      }[m]));
    }

    function toggleAuto() {
      autoRefresh = !autoRefresh;
      document.getElementById('autoStatus').textContent = autoRefresh ? 'ZAPNUTO' : 'VYPNUTO';
      if (autoRefresh) {
        intervalId = setInterval(loadNews, 10000); // každých 10 sekund
        loadNews(); // načti hned
      } else {
        clearInterval(intervalId);
      }
    }

    function playAll() {
      const items = document.querySelectorAll('.news-item');
      const news = [];
      items.forEach(item => {
        const title = item.querySelector('strong').textContent;
        const source = item.querySelector('.source-tag').textContent;
        news.push({ title, source });
      });
      let i = 0;
      const play = () => {
        if (i >= news.length) return;
        speak(news[i].title, news[i].source);
        i++;
        setTimeout(play, 1000);
      };
      play();
    }

    function toggleTheme() {
      document.body.classList.toggle('dark');
      localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
    }

    // === Vykreslení checkboxů ===
    function renderSources() {
      const container = document.getElementById('sourcesContainer');
      container.innerHTML = '';
      for (const name in SOURCES) {
        const div = document.createElement('div');
        div.className = 'source-item';
        div.innerHTML = `
          <label>
            <input type="checkbox" data-source="${name}" ${selectedSources[name] ? 'checked' : ''}>
            ${name}
          </label>
        `;
        container.appendChild(div);
      }

      // Přidej posluchače
      document.querySelectorAll('input[data-source]').forEach(cb => {
        cb.addEventListener('change', (e) => {
          selectedSources[e.target.dataset.source] = e.target.checked;
          localStorage.setItem('selectedSources', JSON.stringify(selectedSources));
        });
      });
    }

    // === Inicializace ===
    window.onload = () => {
      // Načti téma
      if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark');
      }
      renderSources();
    };
  </script>
</body>
</html>