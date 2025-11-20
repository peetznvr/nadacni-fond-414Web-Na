<?php
// PHP skript by měl zajistit:
// 1. Přijetí dat (BOOK_ID, USER_ID, sentence_index).
// 2. Ověření uživatele (zde PŘESKOČENO pro jednoduchost).
// 3. Uložení pozice do databáze (např. MySQL).

header('Content-Type: text/plain'); // Pro jednoduchou textovou odpověď
header('Access-Control-Allow-Origin: *'); // Může být potřeba při lokálním testování

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['book_id'], $data['user_id'], $data['sentence_index'])) {
    http_response_code(400); // Bad Request
    echo "CHYBA: Neúplná data.";
    exit;
}

$bookId = (int)$data['book_id'];
$userId = (int)$data['user_id'];
$sentenceIndex = (int)$data['sentence_index'];

// --- SIMULACE ULOŽENÍ DO DATABÁZE ---
$logMessage = sprintf(
    "[%s] Uložena záložka pro Uživatele %d (Kniha %d) na pozici %d.\n",
    date('Y-m-d H:i:s'),
    $userId,
    $bookId,
    $sentenceIndex
);

// V reálném případě by zde byl kód pro INSERT/UPDATE do databázové tabulky:
/*
$db = new PDO(...);
$stmt = $db->prepare("REPLACE INTO bookmarks (user_id, book_id, position) VALUES (?, ?, ?)");
$stmt->execute([$userId, $bookId, $sentenceIndex]);
*/

// Místo DB ukládáme do souboru pro ukázku funkčnosti:
file_put_contents('bookmarks.log', $logMessage, FILE_APPEND);


// V PHP byste zde teoreticky také načítal původní záložku při načítání index.html, 
// ale v této ukázce to řešíme lokálně v JS.

http_response_code(200); // OK
echo "Záložka úspěšně uložena na serveru: pozice $sentenceIndex.";
?>