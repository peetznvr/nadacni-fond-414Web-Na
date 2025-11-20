<?php
// Test PHP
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
        <button onclick="toggleTranslate()">🔄 Překládat: <span id="translateStatus">ANO</span></button>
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
      "Respekt": "https://www.respekt.cz/api/rss?type=articles&unlocked=1",
      "Lidovky.cz": "https://www.lidovky.cz/rss.aspx",
      "Blesk.cz": "https://www.blesk.cz/rss",
      "Aha!": "https://www.ahaonline.cz/rss",
      "Česká televize": "https://www.ceskatelevize.cz/rss/ct24/"
    };

    let autoRefresh = false;
    let translateEnabled = true;
    let intervalId = null;
    let seenLinks = new Set();
    let selectedSources = JSON.parse(localStorage.getItem('selectedSources')) || {};
    
    Object.keys(SOURCES).forEach(key => {
      if (selectedSources[key] === undefined) selectedSources[key] = true;
    });

    // === Detekce jazyka ===
    function detectSourceLang(sourceName) {
      const enSources = ['BBC News', 'Reuters', 'CNN', 'Guardian', 'DW News', 'Al Jazeera', 'France 24', 'Sky News', 'Euronews', 'New York Times'];
      return enSources.some(name => sourceName.includes(name)) ? 'en' : 'cs';
    }

    // === Překlad ===
    async function translateText(text, sourceLang, targetLang) {
      if (sourceLang === targetLang) return text;
      try {
        const res = await fetch('https://libretranslate.com/translate', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            q: text,
            source: sourceLang,
            target: targetLang,
            format: 'text'
          })
        });
        const data = await res.json();
        return data.translatedText || text;
      } catch (err) {
        console.warn('Překlad selhal:', err.message);
        return text;
      }
    }

    // === Načtení RSS ===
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
            if (!title || !link || seenLinks.has(link)) continue;

            const pubDate = item.querySelector('pubDate')?.textContent;
            if (!pubDate) {
              if (count >= 10) continue;
              count++;
            } else {
              const pubTime = new Date(pubDate);
              const today = new Date();
              if (pubTime.toDateString() !== today.toDateString()) continue;
            }

            // Překlad (pokud je zapnutý)
            let finalTitle = title;
            const sourceLang = detectSourceLang(name);
            if (sourceLang !== 'cs' && translateEnabled) {
              finalTitle = await translateText(title, 'en', 'cs');
            }

            // Vytvoř DOM element
            const div = document.createElement('div');
            div.className = 'news-item';
            div.dataset.source = name;
            div.dataset.lang = 'cs-CZ';
            div.innerHTML = `
              <strong>${escapeHtml(finalTitle)}</strong>
              <div class="source-tag">${escapeHtml(name)} ${finalTitle !== title ? ' (přeloženo)' : ''}</div>
              <a href="${escapeHtml(link)}" target="_blank" style="font-size:0.85em;color:var(--accent);">→ otevřít</a>
            `;
            newsList.prepend(div);

            // Přehrát TTS
            speakElement(div);

            seenLinks.add(link);
            allNews.push(div);
          }
        } catch (err) {
          console.error(`❌ Chyba při načítání ${name}:`, err.message);
        }
      }

      if (allNews.length > 0) {
        statusEl.textContent = `Přidáno ${allNews.length} nových zpráv.`;
      } else {
        statusEl.textContent = "Žádné nové zprávy.";
      }
    }

    // === TTS z DOM elementu ===
    function speakElement(element) {
      const title = element.querySelector('strong').textContent;
      const source = element.dataset.source;
      const lang = element.dataset.lang || 'cs-CZ';

      if (!('speechSynthesis' in window)) return;

      const utterance = new SpeechSynthesisUtterance(`${source}: ${title}`);
      utterance.lang = lang;
      utterance.rate = 0.9;
      utterance.onend = () => {
        element.style.opacity = '0.6';
        element.style.borderLeftColor = '#999';
        setTimeout(() => {
          document.getElementById('newsList').appendChild(element);
        }, 1000);
      };
      speechSynthesis.speak(utterance);
    }

    // === Přehrát všechny zprávy ===
    function playAll() {
      const items = document.querySelectorAll('.news-item');
      let i = 0;
      const playNext = () => {
        if (i >= items.length) return;
        speakElement(items[i]);
        i++;
      };
      playNext();
    }

    // === Přepínač překladu ===
    function toggleTranslate() {
      translateEnabled = !translateEnabled;
      document.getElementById('translateStatus').textContent = translateEnabled ? 'ANO' : 'NE';
    }

    // === Auto-refresh ===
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

    // === Dark mode ===
    function toggleTheme() {
      document.body.classList.toggle('dark');
      localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
    }

    // === Checkboxy ===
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

    // === Pomocná funkce ===
    function escapeHtml(str) {
      return str.replace(/[&<>"']/g, m => ({
        '&': '&amp;',
        '<': '<',
        '>': '>',
        '"': '&quot;',
        "'": '&#039;'
      }[m]));
    }
  </script>
</body>
</html>