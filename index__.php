<?php
error_reporting(E_ALL); // Dočasně pro ladění
ini_set('display_errors', 1); // Dočasně pro ladění

// Předpokládá, že celý web je v adresáři /var/www/
// a moduly jsou v /www/moduly/system/index/...
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/header_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/uvod_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/onas_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/verime_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/transparentnost_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/aktuality_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/kariera_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/kontakt_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/tym_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/footer_.php';
include $_SERVER['DOCUMENT_ROOT'] . '/moduly/system/index/scripts_.php';
?>