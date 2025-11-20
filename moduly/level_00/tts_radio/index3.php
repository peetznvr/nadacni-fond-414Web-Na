<?php
// Malý test: zda PHP funguje
if (isset($_GET['test'])) {
    echo "<h2>PHP funguje!</h2>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Živé zprávy – TTS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="light">
  <div class="container">
    <!-- Levý sloupec -->
    <div class="main-content">
      <div class="header">
        <button onclick="toggleTheme()">🌓 Dark/Light</button>
        <button onclick="loadNews()">Načíst hned</button>
        <button onclick="toggleAuto()">🔁 Auto: <span id="autoStatus">VYPNUTO</span></button>
        <button onclick="playAll()">Přehrát vše</button>
      </div>

      <div class="news-list" id="newsList"></div>
      <div class="status" id="status">Čekám na zprávy...</div>
    </div>

    <!-- Pravý sloupec -->
    <div class="sidebar">
      <h3 class="sidebar-title">Zdroje zpráv:</h3>
      <div class="sources" id="sourcesContainer"></div>
    </div>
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
          let count = 0;

          for (const item of items) {
            const title = item.querySelector('title')?.textContent?.trim();
            const link = item.querySelector('link')?.textContent?.trim();
            const pubDate = item.querySelector('pubDate')?.textContent;

            if (!title || !link || seenLinks.has(link)) continue;

            // Pokud není pubDate, ber prvních 10
            if (!pubDate) {
              if (count >= 10) continue; // jen prvních 10
              count++;
            } else {
              // Pokud je pubDate, ber jen dnešní
              const pubTime = new Date(pubDate);
              const today = new Date();
              if (pubTime.toDateString() !== today.toDateString()) continue;
            }

            allNews.push({ title, source: name, link });
            seenLinks.add(link);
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

    // === Pomocné funkce ===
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
        intervalId = setInterval(loadNews, 10000);
        loadNews();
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

      document.querySelectorAll('input[data-source]').forEach(cb => {
        cb.addEventListener('change', (e) => {
          selectedSources[e.target.dataset.source] = e.target.checked;
          localStorage.setItem('selectedSources', JSON.stringify(selectedSources));
        });
      });
    }

    // === Inicializace ===
    window.onload = () => {
      if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark');
      }
      renderSources();
    };
  </script>
</body>
</html>