<?php
// level_007/dluhopisy/index.php
// Pokud se soubor includuje, proměnné $user_level a $target_level již existují z profil.php
$required_level = 7; 

if (!isset($user_level) || $user_level < $required_level) {
    // Pokud by byl soubor volán PŘÍMO bez profil.php (což by se nemělo stát), musí se bránit!
    // V tomto případě to řeší profil.php, ale pro jistotu je to dobré zopakovat.
    die("Přímý přístup k modulu zamítnut.");
}

// Zde je obsah modulu pro Level 7 (Dluhopisy)
echo '<h3>Správa Interních Nadačních Dluhopisů</h3>';
// ... formuláře pro nákup, výpisy dluhopisů ...
?>