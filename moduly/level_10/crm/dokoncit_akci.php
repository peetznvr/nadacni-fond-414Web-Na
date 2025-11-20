<?php
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

$id = (int)($_GET['id'] ?? 0);
$crm_id = (int)($_GET['crm_id'] ?? 0);

if ($id) {
    $pdo->prepare("UPDATE crm_akce SET dokonceno = 1 WHERE id = ?")->execute([$id]);
}
header("Location: detail.php?id=$crm_id");
exit;
?>