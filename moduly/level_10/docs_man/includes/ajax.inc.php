<?php
/**
 * === AJAX HANDLER ===
 * Zpracovává změny zaškrtávacích políček bez obnovení stránky.
 */

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    // Ověříme vstupní data
    if (!isset($_POST['file']) || !isset($_POST['group']) || !isset($_POST['checked'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Chybějící data']);
        exit;
    }

    $file = basename($_POST['file']);
    $group = $_POST['group'];
    $checked = $_POST['checked'] === 'true';

    // Ověříme platnost skupiny
    if (!in_array($group, ['radni', 'ucetni', 'uzivatel', 'system'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Neplatná skupina']);
        exit;
    }

    // Načteme existující záznam
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE filename = ?");
    $stmt->execute([$file]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        // Pokud neexistuje, vytvoříme nový
        $groups = $checked ? [$group] : [];
        $system = $group === 'system' ? 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO documents (filename, groups, system) VALUES (?, ?, ?)");
        $stmt->execute([$file, json_encode($groups), $system]);
    } else {
        // Pokud existuje, aktualizujeme
        if ($group === 'system') {
            $stmt = $pdo->prepare("UPDATE documents SET system = ? WHERE filename = ?");
            $stmt->execute([$checked ? 1 : 0, $file]);
        } else {
            $groups = json_decode($doc['groups'], true) ?: [];
            if ($checked) {
                if (!in_array($group, $groups)) $groups[] = $group;
            } else {
                $groups = array_filter($groups, fn($g) => $g !== $group);
            }
            $stmt = $pdo->prepare("UPDATE documents SET groups = ? WHERE filename = ?");
            $stmt->execute([json_encode(array_values($groups)), $file]);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}