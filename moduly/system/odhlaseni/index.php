<?php
session_start();
session_save_path('/www/session/');

session_destroy();
header('Location: /moduly/system/prihlaseni/');
exit;
?>