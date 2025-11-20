<?php
/*
  Název modulu: Přehled pro správce
  Účel: Reálný přehled pro super administrátory (level 10) – ostrý provoz
  Přístup pouze pro: Level 10!!!
  Závislosti:
    - /config/config.php (DB připojení)
    - /css/global.css (vzhled)
    - Google Analytics (G0Y540HBY5B)
  Použití:
    - Samostatně: přímo v prohlížeči
    - Jako modul: define('MODUL', true); include 'prehled_spravce.php';
*/

session_start();

require __DIR__ . '/auth_check.php';
require __DIR__ . '/fetch_data.php';

if (defined('MODUL')) {
    require __DIR__ . '/render_module.php';
    return;
}

require __DIR__ . '/render_page.php';