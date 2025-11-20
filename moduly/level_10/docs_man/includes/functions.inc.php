<?php
/**
 * === POMOCNÉ FUNKCE ===
 * Obsahuje funkce pro práci se soubory a ikonami.
 */

/**
 * Načte všechny soubory ze složky (bez ., .. a index.php)
 */
function getFiles($docsPath) {
    $files = @scandir($docsPath);
    if ($files === false) return [];

    return array_filter($files, function($f) use ($docsPath) {
        return !in_array($f, ['.', '..', 'index.php']) && is_file($docsPath . '/' . $f);
    });
}

/**
 * Určí ikonu podle přípony souboru
 */
function getFileTypeIcon($ext) {
    $icons = [
        'txt' => 'fas fa-file-alt',
        'pdf' => 'fas fa-file-pdf',
        'csv' => 'fas fa-file-csv',
        'php' => 'fab fa-php',
        'doc' => 'fas fa-file-word',
        'xls' => 'fas fa-file-excel',
        'zip' => 'fas fa-file-archive',
        'jpg' => 'fas fa-file-image',
        'png' => 'fas fa-file-image',
        'mp3' => 'fas fa-file-audio',
        'mp4' => 'fas fa-file-video',
    ];
    return $icons[strtolower($ext)] ?? 'fas fa-file';
}

/**
 * Zjistí, zda je soubor textový (ne binární)
 */
function isTextFile($path) {
    $content = file_get_contents($path);
    return mb_check_encoding($content, 'UTF-8') && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\xFF]/', $content);
}

/**
 * Vrátí ikonu pro danou skupinu
 */
function getGroupIcon($group) {
    switch($group) {
        case 'radni': return 'fas fa-users';
        case 'ucetni': return 'fas fa-briefcase';
        case 'uzivatel': return 'fas fa-user-friends';
        case 'system': return 'fas fa-cogs';
        default: return 'fas fa-question';
    }
}