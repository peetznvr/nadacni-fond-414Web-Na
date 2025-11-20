<?php
error_reporting(E_ALL); // Dočasně pro ladění
ini_set('display_errors', 1); // Dočasně pro ladění

// Předpokládá, že celý web je v adresáři /var/www/
// a moduly jsou v /www/moduly/system/index/...
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_header.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_uvod.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_onas.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_verime.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_transparentnost.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_kariera.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_kontakt.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_tym.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_footer.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/_scripts.php';
?>