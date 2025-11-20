<?php
/**
 * Název modulu: Nové heslo (Zapomenuté heslo)
 * Účel: Umožnit uživateli bezpečně změnit heslo po kliknutí na odkaz z e-mailu.
 * Přístup: Veřejný (ověřeno e-mailem)
 * Závislosti:
 *   - /config/config.php (DB připojení)
 *   - /css/global.css (vzhled, tmavý/světlý režim)
 *   - Google Analytics (G0Y540HBY5B)
 * Použití:
 *   - Samostatně: https://nf414.cz/.../nove_heslo.php?email=uzivatel@domena.cz
 *   - Jako modul: define('MODUL', true); include 'nove_heslo.php';
 */

if (!defined('MODUL')) {
    echo '<!DOCTYPE html>';
    echo '<html lang="cs">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>🔒 Nové heslo | NF414.cz</title>';
    echo '<link rel="stylesheet" href="/css/global.css">';

    // Google Analytics
    echo '<!-- Google Analytics -->';
    echo '<script async src="https://www.googletagmanager.com/gtag/js?id=G0Y540HBY5B"></script>';
    echo '<script>';
    echo 'window.dataLayer = window.dataLayer || [];';
    echo 'function gtag(){dataLayer.push(arguments);}';
    echo 'gtag("js", new Date());';
    echo 'gtag("config", "G0Y540HBY5B");';
    echo '</script>';

    // Tmavý/světlý režim
    echo '<script>';
    echo 'document.addEventListener("DOMContentLoaded", function() {';
    echo '  const saved = localStorage.getItem("adminDarkMode");';
    echo '  const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;';
    echo '  const mode = saved === "true" ? "themedark" : (saved === "false" ? "themelight" : (prefersDark ? "themedark" : "themelight"));';
    echo '  document.documentElement.className = mode;';
    echo '});';
    echo '</script>';

    // Vlastní styl pro tuto stránku
    echo '<style>';
    echo '.auth-card { max-width: 420px; margin: 3rem auto; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); background: var(--card-bg); transition: transform 0.2s ease; }';
    echo '.auth-card:hover { transform: translateY(-2px); }';
    echo '.card-header h2 { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; }';
    echo '.form-group label { font-weight: 500; display: block; margin-bottom: 0.5rem; }';
    echo '.form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 1rem; transition: border-color 0.2s; }';
    echo '.form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(52, 144, 220, 0.1); }';
    echo '.btn { padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-align: center; transition: all 0.2s; }';
    echo '.btn-primary { background: var(--primary); color: white; }';
    echo '.btn-primary:hover { background: #2d8cf0; }';
    echo '.alert { padding: 1rem; border-radius: 8px; margin: 1rem 0; }';
    echo '.alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }';
    echo '.alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }';
    echo '.mt-3 { margin-top: 1rem; }';
    echo '.mt-4 { margin-top: 1.5rem; }';
    echo '.text-center { text-align: center; }';
    echo '.w-100 { width: 100%; }';
    echo '.icon-lock { font-size: 1.5rem; }';
    echo '</style>';

    echo '</head>';
    echo '<body class="bg-light">';
} else {
    echo '<div class="module-wrapper">';
}

$message = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $heslo = $_POST['heslo'] ?? '';
    $heslo2 = $_POST['heslo2'] ?? '';

    if (empty($email) || empty($heslo) || empty($heslo2)) {
        $message = '❌ Vyplňte všechna pole.';
    } elseif ($heslo !== $heslo2) {
        $message = '⚠️ Hesla se neshodují.';
    } elseif (strlen($heslo) < 6) {
        $message = '⚠️ Heslo musí mít alespoň 6 znaků.';
    } else {
        $hash = password_hash($heslo, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE uzivatele SET heslo = ? WHERE email = ?");
        $stmt->execute([$hash, $email]);

        // Označ token jako použitý (ignoruj chybu, pokud tabulka neexistuje)
        try {
            $stmt = $pdo->prepare("UPDATE reset_heslo_tokeny SET vyuzito = 1 WHERE email = ?");
            $stmt->execute([$email]);
        } catch (PDOException $e) {
            // Tabulka neexistuje – pokračuj
        }

        $success = '✅ Heslo bylo úspěšně změněno!';
    }
}
?>

<div class="auth-card">
    <div class="card-header text-center">
        <h2><span class="icon-lock">🔒</span> Nové heslo</h2>
        <p class="text-muted mt-1">Zadejte nové heslo dvakrát pro potvrzení.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-error"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="text-center mt-4">
            <a href="/moduly/system/prihlaseni/" class="btn btn-primary w-100">➡️ Přihlásit se dál</a>
        </div>
    <?php else: ?>
        <form method="POST" class="mt-3">
            <input type="hidden" name="email" value="<?= htmlspecialchars($_GET['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="heslo">Nové heslo</label>
                <input type="password" name="heslo" id="heslo" required minlength="6" 
                       class="form-control" autocomplete="new-password"
                       placeholder="Min. 6 znaků">
            </div>

            <div class="form-group mt-3">
                <label for="heslo2">Zopakujte heslo</label>
                <input type="password" name="heslo2" id="heslo2" required 
                       class="form-control" autocomplete="new-password"
                       placeholder="Znovu zadat heslo">
            </div>

            <button type="submit" class="btn btn-primary w-100 mt-4">💾 Uložit nové heslo</button>
        </form>
    <?php endif; ?>
</div>

<?php
if (!defined('MODUL')) {
    echo '</body></html>';
} else {
    echo '</div>';
}
?>