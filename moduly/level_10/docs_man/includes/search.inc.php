<?php
/**
 * === VYHLEDÁVÁNÍ ===
 * Filtrování seznamu souborů podle hledaného výrazu.
 */

$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$filteredFiles = $files;

// Pokud je zadán výraz, filtrujeme
if ($searchTerm) {
    $filteredFiles = array_filter($files, function($f) use ($searchTerm) {
        return stripos($f, $searchTerm) !== false;
    });
}