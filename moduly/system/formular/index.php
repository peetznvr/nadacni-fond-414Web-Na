<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['level'] ?? 0) !== 0) {
    header('Location: /dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registrace pro srdcaře – Nadační fond 414</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">

    <form method="POST" action="zaver.php" enctype="multipart/form-data">

      <?php include 'uvod.php'; ?>
      <?php include 'identita.php'; ?>
      <?php include 'vizual.php'; ?>
      <?php include 'role.php'; ?>
      <?php include 'dovednosti.php'; ?>
      <?php include 'financni.php'; ?>
      <?php include 'motivace.php'; ?>
      <?php include 'zaver.php'; ?>

    </form>

  </div>

  <script>
    function toggleConditional(checkboxId, targetId) {
      const cb = document.getElementById(checkboxId);
      const target = document.getElementById(targetId);
      if (cb && target) {
        cb.addEventListener('change', () => {
          target.style.display = cb.checked ? 'block' : 'none';
        });
      }
    }

    toggleConditional('nick_check', 'nick-pole');
    toggleConditional('datum_narozeni_check', 'datum-pole');
    toggleConditional('mesto_check', 'mesto-pole');
    toggleConditional('je_postizeny', 'postizeny-detail');
    toggleConditional('je_pecejici', 'pecejici-detail');
    toggleConditional('je_rodic', 'rodic-detail');
    toggleConditional('financni_pomoc', 'financni-options');
    toggleConditional('otevrena_zprava_check', 'otevrena-zprava-pole');
    toggleConditional('jina_profese_check', 'jina-profese-pole');
    toggleConditional('jine_dovednosti_check', 'jine-dovednosti-pole');

    const dovednosti = ['it_web', 'komunikace', 'pravo_finance', 'fundraising', 'fyzicka', 'mentoring'];
    dovednosti.forEach(id => {
      const cb = document.getElementById(id);
      const detail = document.getElementById(id + '-detail');
      if (cb && detail) {
        cb.addEventListener('change', () => {
          detail.style.display = cb.checked ? 'block' : 'none';
        });
      }
    });

    const vozickarCb = document.querySelector('input[name="postizeny_typ[]"][value="vozickar"]');
    const vozickarDetail = document.getElementById('vozickar-detail');
    if (vozickarCb && vozickarDetail) {
      vozickarCb.addEventListener('change', () => {
        vozickarDetail.style.display = vozickarCb.checked ? 'block' : 'none';
      });
    }
  </script>
</body>
</html>