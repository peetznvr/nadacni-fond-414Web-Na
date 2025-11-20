<?php
// Zabrání přímému přístupu
if (!defined('PROFIL_SCRIPT')) {
    die('Přímý přístup k modulu není povolen.');
}

// Zkontroluj, že $_SESSION existuje a má level
if (!isset($_SESSION['level'])) {
    return; // Nezobrazuj nic, pokud není level
}

// Zobraz admin pruh jen pro level >= 10
if ($_SESSION['level'] >= 10): ?>
    <div style="
        background: #2c3e50;
        color: white;
        padding: 8px 15px;
        text-align: center;
        font-size: 0.9em;
        margin: 0 -15px 15px -15px;
        border-bottom: 2px solid #3498db;
        position: relative;
        z-index: 100;
    ">
        👑 <strong>ADMIN PANEL</strong> | 
        <a href="/admin_dashboard.php" style="color: #3498db; text-decoration: none;">Otevřít dashboard</a>
    </div>
<?php endif; ?>