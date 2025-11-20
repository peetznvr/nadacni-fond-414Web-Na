<?php
function getTodaysNews() {
    $feeds = [
        'iDNES' => 'https://www.idnes.cz/rss.aspx',
        'ČTK' => 'https://www.ceskenoviny.cz/rss/',
        'Novinky.cz' => 'https://www.novinky.cz/rss'
    ];

    $news = [];
    $today = date('Y-m-d');

    foreach ($feeds as $source => $url) {
        // Použij cURL pro lepší kompatibilitu
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; NewsReader/1.0)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $content = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$content) {
            continue; // přeskoč, pokud feed nefunguje
        }

        libxml_use_internal_errors(true);
        $rss = simplexml_load_string($content);
        if (!$rss) continue;

        foreach ($rss->channel->item as $item) {
            $pubDate = (string)$item->pubDate;
            $timestamp = strtotime($pubDate);
            if ($timestamp === false) continue;

            $itemDate = date('Y-m-d', $timestamp);
            if ($itemDate === $today) {
                $news[] = [
                    'title' => trim((string)$item->title),
                    'source' => $source
                ];
            }
        }
    }

    return array_slice($news, 0, 10);
}

$newsList = getTodaysNews();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dnešní zprávy – TTS</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
    button { padding: 12px 24px; font-size: 18px; background: #2196F3; color: white; border: none; cursor: pointer; margin: 10px 0; }
    button:hover { background: #0b7dda; }
    .news-item { padding: 8px; border-bottom: 1px solid #eee; }
    .source { color: #666; font-size: 0.9em; }
    .error { color: red; font-weight: bold; }
  </style>
</head>
<body>

  <h1>🔊 Dnešní zprávy</h1>
  <button onclick="playNews()">Přehrát dnešní zprávy</button>

  <div id="news-list">
    <?php if (empty($newsList)): ?>
      <p class="error">❌ Žádné dnešní zprávy nebyly nalezeny.</p>
    <?php else: ?>
      <?php foreach ($newsList as $item): ?>
        <div class="news-item">
          <strong><?= htmlspecialchars($item['title']) ?></strong><br>
          <span class="source"><?= htmlspecialchars($item['source']) ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <script>
    function playNews() {
        const newsItems = <?= json_encode($newsList, JSON_UNESCAPED_UNICODE) ?>;
        if (newsItems.length === 0) {
            alert("Žádné zprávy k přehrání.");
            return;
        }

        let i = 0;
        function speakNext() {
            if (i >= newsItems.length) return;

            const item = newsItems[i];
            const text = `${item.source}: ${item.title}`;

            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'cs-CZ';
                utterance.rate = 0.9;
                utterance.onend = () => {
                    i++;
                    setTimeout(speakNext, 500);
                };
                speechSynthesis.speak(utterance);
            } else {
                alert("TTS není podporován v tomto prohlížeči.");
            }
        }

        speakNext();
    }
  </script>

</body>
</html>