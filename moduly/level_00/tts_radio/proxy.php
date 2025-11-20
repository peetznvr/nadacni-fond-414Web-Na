<?php
// proxy.php – bezpečný proxy pro RSS feedy
header('Content-Type: application/xml; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$url = $_GET['url'] ?? '';
if (!$url) {
    http_response_code(400);
    exit('Chybí parametr url');
}

// Povolené domény (pro bezpečnost)
$allowed = [
    'idnes.cz', 'novinky.cz', 'ceskenoviny.cz', 'aktualne.cz', 'seznamzpravy.cz',
    'denik.cz', 'ihned.cz', 'bbci.co.uk', 'reuters.com', 'theguardian.com',
    'dw.com', 'rozhlas.cz', 'respekt.cz', 'lidovky.cz', 'blesk.cz',
    'ahaonline.cz', 'mfcr.cz', 'eurozpravy.cz', 'cnn.com', 'aljazeera.com',
    'france24.com', 'nytimes.com', 'washingtonpost.com', 'sky.com',
    'euronews.com', 'ceskatelevize.cz', 'parlamentnilisty.cz'
];

$host = parse_url($url, PHP_URL_HOST);
$allowedHost = false;
foreach ($allowed as $domain) {
    if (strpos($host, $domain) !== false) {
        $allowedHost = true;
        break;
    }
}
if (!$allowedHost) {
    http_response_code(403);
    exit('Nepovolený zdroj');
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36');
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/rss+xml, text/xml, */*',
    'Cache-Control: no-cache'
]);

$content = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$content) {
    http_response_code(500);
    exit('Nelze načíst RSS');
}

echo $content;
?>