<?php

// Počet schválených členů (level >= 2 = aktivní/schválení)
$stmt = $pdo->query("SELECT COUNT(*) FROM uzivatele WHERE level >= 2");
$pocet_clenu = (int)$stmt->fetchColumn();

// Aktivní projekty (dokumenty) – tabulka `dokumenty` neexistuje, proto 0
$aktivni_projekty = 0;

// Statistiky podle úrovní
$statistiky_urovni = [];
$stmt = $pdo->query("
    SELECT l.nazev, COUNT(u.id) AS pocet
    FROM levely_nazvy l
    LEFT JOIN uzivatele u ON l.level = u.level
    GROUP BY l.level, l.nazev
    ORDER BY l.level ASC
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $statistiky_urovni[] = $row;
}

// Poslední schválení uživatelé (max 3) – používáme `date` místo `datum_registrace`
$posledni_uzivatele = [];
$stmt = $pdo->query("
    SELECT jmeno, level, date
    FROM uzivatele
    WHERE level >= 2
    ORDER BY date DESC
    LIMIT 3
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $posledni_uzivatele[] = $row;
}