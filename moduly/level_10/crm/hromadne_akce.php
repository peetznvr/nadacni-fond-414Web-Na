<?php
/**
 * 📦 Modul: Hromadné akce
 * 
 * 🔧 Funkce:
 * - Zpracovává POST požadavky na hromadné akce
 * - Nebo zobrazuje tlačítka (pokud není POST)
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vybrane_id = $_POST['vybrane_id'] ?? [];
    if (!empty($vybrane_id)) {
        $placeholders = str_repeat('?,', count($vybrane_id) - 1) . '?';
        if (isset($_POST['hromadne_smazat'])) {
            $pdo->prepare("DELETE FROM uzivatele WHERE id IN ($placeholders)")->execute($vybrane_id);
        } elseif (isset($_POST['hromadne_email'])) {
            header('Location: hromadny_email.php?ids=' . implode(',', $vybrane_id));
            exit;
        }
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}
?>
<form method="POST" style="margin:10px 0;">
    <button type="submit" name="hromadne_email" class="btn btn-green" onclick="return potvrzeniHromadne('email')">📧 Hromadný email</button>
    <button type="submit" name="hromadne_smazat" class="btn btn-danger" onclick="return potvrzeniHromadne('smazat')">🗑️ Smazat</button>
</form>