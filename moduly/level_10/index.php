<?php
if (!isset($current_user) || !isset($current_user['level'])) {
    return;
}
$userLevel = (int)$current_user['level'];
$thisLevel = (int)ltrim(basename(__DIR__), 'level_');

// Ochrana přístupu
if ($thisLevel === 11 && $userLevel < 11) return;
if ($thisLevel !== 11 && $userLevel < $thisLevel) return;

// Najdi všechny podsložky
$subdirs = [];
$iterator = new DirectoryIterator(__DIR__);
foreach ($iterator as $fileinfo) {
    if ($fileinfo->isDir() && !$fileinfo->isDot()) {
        $dirname = $fileinfo->getFilename();
        if (in_array($dirname, ['.', '..', 'assets', 'css', 'js'])) continue;
        $subdirs[] = $dirname;
    }
}

if (empty($subdirs)) return;
sort($subdirs);

// Rozděl na 3 sloupce
$chunkSize = ceil(count($subdirs) / 3);
$columns = array_chunk($subdirs, $chunkSize);
?>

<div class="level-section" data-level="<?= str_pad($thisLevel, 2, '0', STR_PAD_LEFT) ?>" style="border: 1px solid #444; padding: 15px; background: #121212; margin-top: 10px;">
    <h4 style="color: #f1c40f; margin-top: 0;">Level <?= $thisLevel === 0 ? '0 (Úvod)' : ($thisLevel === 11 ? '11+ (Speciální)' : $thisLevel) ?></h4>

    <div style="display: flex; gap: 30px; color: #f1c40f;">
        <?php foreach ($columns as $col): ?>
            <ul style="list-style: none; padding: 0; margin: 0; flex: 1; font-size: 0.9em;">
                <?php foreach ($col as $dir): ?>
                    <li>
                        <a href="/moduly/level_10/<?= htmlspecialchars($dir) ?>/" 
                           style="color: #f1c40f; text-decoration: none; display: block; padding: 4px 0;">
                            <?= htmlspecialchars(ucwords(str_replace(['_', '-'], ' ', $dir))) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </div>
</div>