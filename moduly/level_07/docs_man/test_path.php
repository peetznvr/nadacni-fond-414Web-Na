<?php
// test_path.php
echo "PHP Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Current Dir: " . getcwd() . "<br>";

// Pokus o nalezení docs_man
$possiblePaths = [
    '/docs_man',
    '/private/docs_man',
    '/var/www/docs_man',
    '/home/nf414.cz/docs_man',
    '/home/nf414.cz/private/docs_man'
];

foreach ($possiblePaths as $path) {
    if (is_dir($path)) {
        echo "<strong>Nalezeno:</strong> $path<br>";
    }
}
?>