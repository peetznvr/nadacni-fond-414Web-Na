<?php
/**
 * PROMPT PRO APLIKACI:
 * 
 * Vytvoř zabezpečený, chat pro interní komunikaci uživatelů 
 * 
 * Požadavky:
 * - Uživatelé musí být přihlášeni (session 'auth' === true) a mít level 0–10.
 * - Každá zpráva je označena časem, levelem odesílatele a jeho jménem.
 * - Zprávy se ukládají do souboru 'admin_chat.txt' v adresáři '/docs_man/' (mimo web root).
 * - Uživatelé v místnosti se ukládají do 'chat_users.json' – automaticky se čistí neaktivní (>10 min).
 * 
 * Rozhraní obsahuje:
 *     • pravý panel/okno seznam aktivních uživatelů
 *     • nad hlavním panelem a nad pravým panelem možnost checkbox, TTS (text-to-speech) pro nové zprávy,
 *     • podporu základních emotikon (:) → emoji).
 * - AJAX načítá zprávy každé 4 sekundy a umožňuje odesílání bez obnovení stránky.
 * - Všechny vstupy musí být bezpečně zpracovány (XSS ochrana při výpisu jmen).
 * - Design je dark mode, responzivní, s ikonami Font Awesome.
 * 
 * Technologie: PHP (session, JSON, souborový I/O), HTML5, CSS, JavaScript (Fetch API, TTS).
 */

session_start();

// === Bezpečnostní kontrola ===
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true || !isset($_SESSION['level']) || ($_SESSION['level'] < 0 || $_SESSION['level'] > 10)) {
    http_response_code(403);
    die('<div style="padding:20px; background:#1a1a1a; color:#ff6b6b; font-family:monospace; border-radius:6px;">❌ Přístup odepřen (vyžadován level 0–10).</div>');
}

// === Pomocné funkce ===
function getDocsManPath($filename) {
    return dirname($_SERVER['DOCUMENT_ROOT']) . '/docs_man/' . $filename;
}

function sanitizeOutput($str) {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function convertEmoticons($text) {
    $map = [
        ':)' => '🙂', ':(' => '🙁', ':D' => '😄', ';)' => '😉',
        ':P' => '😛', '<3' => '❤️', ':O' => '😮', ':/' => '😕', ':|' => '😐'
    ];
    return str_replace(array_keys($map), array_values($map), $text);
}

// === Správa aktivních uživatelů ===
function saveUserToRoom($jmeno, $level) {
    $roomFile = getDocsManPath('chat_users.json');
    $users = file_exists($roomFile) ? json_decode(file_get_contents($roomFile), true) : [];
    
    $users[$jmeno] = [
        'level' => (int)$level,
        'last_activity' => time()
    ];
    
    // Vyčištění neaktivních (>10 minut)
    $now = time();
    foreach ($users as $name => $data) {
        if ($now - ($data['last_activity'] ?? 0) > 600) {
            unset($users[$name]);
        }
    }
    
    file_put_contents($roomFile, json_encode($users, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function getActiveUsers() {
    $roomFile = getDocsManPath('chat_users.json');
    return file_exists($roomFile) ? json_decode(file_get_contents($roomFile), true) : [];
}

// === Získání aktuálního uživatele ===
$currentUser = explode(' ', $_SESSION['jmeno'] ?? 'Anonym')[0];
$currentUserLevel = (int)($_SESSION['level'] ?? 0);

// Uložení aktivity
saveUserToRoom($currentUser, $currentUserLevel);

// === AJAX: Načtení zpráv ===
if (isset($_GET['action']) && $_GET['action'] === 'load') {
    header('Content-Type: application/json; charset=utf-8');
    $chatFile = getDocsManPath('admin_chat.txt');
    $messages = [];
    
    if (file_exists($chatFile)) {
        $lines = file($chatFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2})\] \[(\d+)\] (.+?): (.+)$/', $line, $matches)) {
                $time = $matches[1];
                $level = (int)$matches[2];
                $name = sanitizeOutput($matches[3]);
                $msg = sanitizeOutput($matches[4]);
                $msg = convertEmoticons($msg);
                $messages[] = "[$time] [$level] $name: $msg";
            }
        }
    }
    echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE);
    exit;
}

// === AJAX: Odeslání zprávy ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_message'])) {
    header('Content-Type: application/json; charset=utf-8');
    $message = trim($_POST['new_message']);
    if (empty($message)) {
        http_response_code(400);
        echo json_encode(['error' => 'Zpráva je prázdná.']);
        exit;
    }

    $message = convertEmoticons($message);
    $message = str_replace(["\r", "\n"], ' ', $message);

    $time = date('Y-m-d H:i');
    $line = "[$time] [$currentUserLevel] $currentUser: $message\n";

    $chatFile = getDocsManPath('admin_chat.txt');
    file_put_contents($chatFile, $line, FILE_APPEND | LOCK_EX);

    saveUserToRoom($currentUser, $currentUserLevel);
    echo json_encode(['success' => true]);
    exit;
}

$activeUsers = getActiveUsers();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💬 Interní chat</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #121212;
            color: #e0e0e0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
            overflow: hidden;
        }
        .container {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        .top-controls {
            padding: 10px 15px;
            background: #1e1e1e;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: flex-end;
        }
        .top-controls label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: #aaa;
        }
        .main-layout {
            display: flex;
            flex: 1;
            overflow: hidden;
        }
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 15px;
            overflow: hidden;
        }
        .chat-history {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            background: #1a1a1a;
            border-radius: 8px;
            margin-bottom: 15px;
            font-family: monospace;
            line-height: 1.5;
            white-space: pre-wrap;
        }
        .input-area {
            display: flex;
            gap: 10px;
        }
        #message-input {
            flex: 1;
            padding: 12px;
            border-radius: 20px;
            border: 1px solid #444;
            background: #252525;
            color: white;
            resize: none;
            max-height: 120px;
            outline: none;
        }
        .send-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .send-btn:hover {
            background: #45a049;
        }
        .sidebar {
            width: 220px;
            background: #1a1a1a;
            padding: 15px;
            border-left: 1px solid #333;
            display: flex;
            flex-direction: column;
        }
        .sidebar h4 {
            margin-bottom: 12px;
            font-size: 15px;
            color: #64b5f6;
        }
        .user-list {
            list-style: none;
            overflow-y: auto;
        }
        .user-list li {
            padding: 6px 0;
            font-size: 14px;
            color: #bbb;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                border-left: none;
                border-top: 1px solid #333;
                max-height: 120px;
            }
            .main-layout {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="top-controls">
        <label>
            <input type="checkbox" id="tts-toggle"> <i class="fas fa-volume-up"></i> TTS (přečti hlasem)
        </label>
    </div>

    <div class="main-layout">
        <div class="chat-area">
            <div class="chat-history" id="chat-history">
                <em>Načítání zpráv...</em>
            </div>
            <form id="chat-form">
                <div class="input-area">
                    <textarea 
                        name="new_message"
                        id="message-input"
                        placeholder="Napiš zprávu... (Enter = odeslat)"
                    ></textarea>
                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </form>
        </div>

        <div class="sidebar">
            <h4><i class="fas fa-users"></i> Aktivní uživatelé (<?= count($activeUsers) ?>)</h4>
            <ul class="user-list">
                <?php foreach ($activeUsers as $name => $data): ?>
                    <li><?= sanitizeOutput($name) ?> (L<?= (int)$data['level'] ?>)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<script>
let lastMessageCount = 0;
let ttsEnabled = localStorage.getItem('ttsEnabled') === 'true';
document.getElementById('tts-toggle').checked = ttsEnabled;

function loadMessages() {
    fetch('?action=load')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('chat-history');
            if (!Array.isArray(data.messages)) {
                container.innerHTML = '<em>Chyba načítání.</em>';
                return;
            }

            const newCount = data.messages.length;
            const isNewMessage = newCount > lastMessageCount && lastMessageCount > 0;

            container.innerHTML = newCount 
                ? data.messages.map(msg => `<div>${msg}</div>`).join('')
                : '<em>Žádné zprávy.</em>';

            container.scrollTop = container.scrollHeight;

            if (isNewMessage && ttsEnabled) {
                const newMessages = data.messages.slice(lastMessageCount);
                if (newMessages.length > 0) {
                    const lastMsg = newMessages[newMessages.length - 1];
                    const match = lastMsg.match(/\]\s*\[\d+\]\s*(.+)$/);
                    const ttsText = match ? match[1] : lastMsg;
                    const utterance = new SpeechSynthesisUtterance(ttsText);
                    utterance.lang = 'cs-CZ';
                    utterance.rate = 0.9;
                    speechSynthesis.speak(utterance);
                }
            }

            lastMessageCount = newCount;
        })
        .catch(() => {
            document.getElementById('chat-history').innerHTML = '<em>Chyba připojení.</em>';
        });
}

document.getElementById('chat-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const input = document.getElementById('message-input');
    const msg = input.value.trim();
    if (!msg) return;

    const fd = new FormData();
    fd.append('new_message', msg);

    fetch('', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                input.value = '';
                loadMessages();
            } else {
                alert('Chyba odeslání: ' + (data.error || 'neznámá'));
            }
        })
        .catch(() => alert('Chyba sítě.'));
});

document.getElementById('message-input').addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('chat-form').requestSubmit();
    }
});

document.getElementById('tts-toggle').addEventListener('change', function() {
    ttsEnabled = this.checked;
    localStorage.setItem('ttsEnabled', ttsEnabled);
});

loadMessages();
setInterval(loadMessages, 4000);
</script>
</body>
</html>