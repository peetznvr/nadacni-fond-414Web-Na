<?php
session_start();
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';

// === TEST: Zobrazíme všechny session proměnné pro kontrolu ===
if (isset($_GET['debug'])) {
    echo "<pre>";
    echo "=== SESSION ===\n";
    print_r($_SESSION);
    echo "\n=== POST ===\n";
    print_r($_POST);
    echo "\n=== GET ===\n";
    print_r($_GET);
    echo "\n=== SERVER ===\n";
    print_r($_SERVER);
    echo "</pre>";
    exit;
}

// === ČIŠTĚNÍ HER STARŠÍCH NEŽ 1 HODINA ===
try {
    $pdo->query("DELETE FROM prsi_hry WHERE posledni_zmena < NOW() - INTERVAL 1 HOUR");
} catch (Exception $e) {}

function nahodnyKod() {
    return substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 6);
}

function vytvorBalicek() {
    $barvy = ['s','k','p','t'];
    $hodnoty = ['7','8','9','10','J','Q','K','A'];
    $balicek = [];
    foreach ($barvy as $b) {
        foreach ($hodnoty as $h) {
            $balicek[] = $b . $h;
        }
    }
    shuffle($balicek);
    return $balicek;
}

$session_id = session_id();

// === KONTROLA: UŽ NEJSI V JINÉ HŘE? ===
$existujici = $pdo->prepare("SELECT id FROM prsi_hry WHERE (hrac1_id = ? OR hrac2_id = ?) AND stav != 'konec'");
$existujici->execute([$session_id, $session_id]);
if ($existujici->fetch()) {
    die("<h2>❌ Už jsi ve hře! Počkej, než skončí.</h2><a href='index.php'>Zpět</a>");
}

// === VYTVOŘENÍ HRY ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vytvorit'])) {
    $kod = nahodnyKod();
    $balicek = vytvorBalicek();
    $hrac1_karty = array_slice($balicek, 0, 4);
    $hrac2_karty = array_slice($balicek, 4, 4);
    $hod = $balicek[8];
    $barva_hry = substr($hod, 0, 1);

    $stmt = $pdo->prepare("INSERT INTO prsi_hry (kod, hrac1_id, hod_karta, barva_hry, stav) VALUES (?, ?, ?, ?, 'cekani')");
    $stmt->execute([$kod, $session_id, $hod, $barva_hry]);
    $hra_id = $pdo->lastInsertId();

    $ins = $pdo->prepare("INSERT INTO prsi_karty (hra_id, hrac_id, karta) VALUES (?, ?, ?)");
    foreach ($hrac1_karty as $k) $ins->execute([$hra_id, $session_id, $k]);
    foreach ($hrac2_karty as $k) $ins->execute([$hra_id, 'temp2', $k]);

    $_SESSION['kod'] = $kod;
    $_SESSION['hrac_id'] = $session_id;
    header("Location: hra.php");
    exit;
}

// === PŘIPOJENÍ KE HŘE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pripojit'])) {
    $kod = strtoupper(trim($_POST['kod']));
    $stmt = $pdo->prepare("SELECT id, hrac1_id FROM prsi_hry WHERE kod = ? AND hrac2_id IS NULL");
    $stmt->execute([$kod]);
    $hra = $stmt->fetch();

    if ($hra) {
        $pdo->prepare("UPDATE prsi_hry SET hrac2_id = ?, stav = 'probihá', na_tahu = hrac1_id WHERE id = ?")
            ->execute([$session_id, $hra['id']]);
        $pdo->prepare("UPDATE prsi_karty SET hrac_id = ? WHERE hra_id = ? AND hrac_id = 'temp2'")
            ->execute([$session_id, $hra['id']]);

        $_SESSION['kod'] = $kod;
        $_SESSION['hrac_id'] = $session_id;
        header("Location: hra.php");
        exit;
    } else {
        die("<h2>❌ Hra s kódem '$kod' neexistuje nebo je plná.</h2><a href='index.php'>Zpět</a>");
    }
}

// === NAČTENÍ HRY ===
if (!isset($_SESSION['kod']) || !isset($_SESSION['hrac_id'])) {
    header("Location: index.php");
    exit;
}

$kod = $_SESSION['kod'];
$hrac_id = $_SESSION['hrac_id'];

$stmt = $pdo->prepare("SELECT * FROM prsi_hry WHERE kod = ?");
$stmt->execute([$kod]);
$hra = $stmt->fetch();

if (!$hra) {
    session_destroy();
    die("<h2>❌ Hra nebyla nalezena.</h2><a href='index.php'>Zpět</a>");
}

$stmt = $pdo->prepare("SELECT karta FROM prsi_karty WHERE hra_id = ? AND hrac_id = ?");
$stmt->execute([$hra['id'], $hrac_id]);
$ja_mam_karty = array_column($stmt->fetchAll(), 'karta');

$stmt->execute([$hra['id'], $hra['hrac1_id'] === $hrac_id ? $hra['hrac2_id'] : $hra['hrac1_id']]);
$protihrac_pocet = $stmt->rowCount();

$jsem_hrac1 = ($hrac_id === $hra['hrac1_id']);
$na_tahu_ja = ($hra['na_tahu'] === $hrac_id);
$cekani_na_barvu = ($hra['cekani_na_barvu'] === $hrac_id);
$konec = ($hra['stav'] === 'konec');
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Prší – Hra <?= htmlspecialchars($kod) ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; padding: 20px; }
        .info { background: #e7f3ff; padding: 12px; border-radius: 6px; margin: 15px 0; }
        .hod { font-size: 24px; margin: 20px 0; }
        .karta {
            display: inline-block; margin: 6px; padding: 10px 14px;
            background: white; border: 1px solid #ccc; border-radius: 6px;
            cursor: pointer; font-size: 20px;
        }
        .karta:hover { background: #f9f9f9; }
        .barva-vyber button {
            font-size: 24px; margin: 5px; padding: 10px 15px;
            border: 1px solid #ccc; border-radius: 6px;
            background: white; cursor: pointer;
        }
        .konec {
            background: #d4edda; padding: 20px; border-radius: 8px;
            font-size: 20px; text-align: center;
            margin: 20px 0;
        }
    </style>
    <script>
        function zahraj(karta) {
            if (!<?= json_encode(!$konec && $na_tahu_ja && !$cekani_na_barvu) ?>) return;
            fetch('ajax.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({kod: '<?= $kod ?>', karta: karta})
            }).then(r => r.json()).then(data => {
                if (data.error) {
                    alert('Chyba: ' + data.error);
                } else {
                    location.reload();
                }
            });
        }
        function zvolBarvu(b) {
            if (!<?= json_encode($cekani_na_barvu) ?>) return;
            fetch('ajax.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({kod: '<?= $kod ?>', barva: b})
            }).then(r => r.json()).then(data => {
                if (data.error) {
                    alert('Chyba: ' + data.error);
                } else {
                    location.reload();
                }
            });
        }
    </script>
</head>
<body>
    <h1>Prší – Hra <?= htmlspecialchars($kod) ?></h1>
    <p><strong>Jsi:</strong> <?= $jsem_hrac1 ? 'Hráč 1' : 'Hráč 2' ?></p>

    <?php if ($konec): ?>
        <div class="konec">
            <?php if ($hra['vitez_id'] === $hrac_id): ?>
                🎉 Vyhrál jsi!
            <?php else: ?>
                😢 Prohrál jsi.
            <?php endif; ?>
        </div>
        <a href="index.php">Nová hra</a>
        <?php exit; ?>
    <?php endif; ?>

    <div class="info">
        <?php if ($hra['stav'] === 'cekani'): ?>
            Čeká se na druhého hráče...
        <?php else: ?>
            Na tahu: <?= $hra['na_tahu'] === $hra['hrac1_id'] ? 'Hráč 1' : 'Hráč 2' ?>
            <?php if ($hra['brat_karty'] > 0): ?>
                | Sedmičky: <?= $hra['brat_karty'] ?> karet
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="hod">
        <h3>Hod: <?= zobrazKartu($hra['hod_karta']) ?></h3>
        <p>Barva hry: <?= zobrazKartu($hra['barva_hry'] . '7') ?></p>
    </div>

    <div class="karty">
        <h3>Tvé karty (<?= count($ja_mam_karty) ?>):</h3>
        <?php foreach ($ja_mam_karty as $k): ?>
            <div class="karta" onclick="zahraj('<?= $k ?>')"><?= zobrazKartu($k) ?></div>
        <?php endforeach; ?>
    </div>

    <p>Protivník má <?= $protihrac_pocet ?> karet.</p>

    <?php if ($cekani_na_barvu): ?>
        <div class="barva-vyber">
            <p>Zvol barvu:</p>
            <button onclick="zvolBarvu('s')">♥</button>
            <button onclick="zvolBarvu('k')">♦</button>
            <button onclick="zvolBarvu('p')">♠</button>
            <button onclick="zvolBarvu('t')">♣</button>
        </div>
    <?php endif; ?>
</body>
</html>

<?php
function zobrazKartu($karta) {
    if (!$karta) return '';
    $znaky = ['s' => '♥', 'k' => '♦', 'p' => '♠', 't' => '♣'];
    $barva = substr($karta, 0, 1);
    $hodnota = substr($karta, 1);
    $color = in_array($barva, ['s', 'k']) ? 'red' : 'black';
    return "<span style='color:$color'>{$znaky[$barva]}$hodnota</span>";
}
?>