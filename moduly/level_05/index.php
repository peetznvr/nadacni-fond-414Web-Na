<?php
if (!isset($current_user) || !isset($current_user['level'])) {
    return;
}
$userLevel = (int)$current_user['level'];
$thisLevel = (int)ltrim(basename(__DIR__), 'level_');

// Level 11+ má speciální pravidlo
if ($thisLevel === 11 && $userLevel < 11) return;
if ($thisLevel !== 11 && $userLevel < $thisLevel) return;

$items = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(__DIR__, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php' && $file->getFilename() !== 'index.php') {
        $relPath = str_replace($_SERVER['DOCUMENT_ROOT'], '', $file->getPathname());
        $name = ucwords(str_replace(['_', '-'], ' ', pathinfo($file->getFilename(), PATHINFO_FILENAME)));
        $items[] = ['url' => $relPath, 'name' => $name];
    }
}

if (empty($items)) return;
usort($items, fn($a, $b) => strcmp($a['name'], $b['name']));
?>

<div class="level-section" data-level="<?= str_pad($thisLevel, 2, '0', STR_PAD_LEFT) ?>">
    <h4>Level <?= $thisLevel === 0 ? '0 (Úvod)' : ($thisLevel === 11 ? '11+ (Speciální)' : $thisLevel) ?></h4>
    <ul>
        <?php foreach ($items as $item): ?>
            <li><a href="<?= htmlspecialchars($item['url']) ?>"><?= htmlspecialchars($item['name']) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>