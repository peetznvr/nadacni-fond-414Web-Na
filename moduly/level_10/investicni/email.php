<?php
function send_email($to, $subject, $body) {
    // Dočasně e-mail neodesíláme – jen to necháme fungovat
    error_log("E-mail by byl odeslán na: " . $to);
    return true;
}