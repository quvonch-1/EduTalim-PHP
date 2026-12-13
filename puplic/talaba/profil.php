<?php
declare(strict_types=1);
session_start();

// Bu sahifaga faqat tizimga kirgan talaba kira oladi.
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';

// Profil ma’lumotlari ro‘yxatdan o‘tishda kiritilgan foydalanuvchidan olinadi.
$profilSorovi = $pdo->prepare(
    'SELECT ism, familiya, elektron_pochta, yaratilgan_vaqt FROM foydalanuvchilar WHERE id = :id LIMIT 1'
);
$profilSorovi->execute(['id' => (int) $_SESSION['user_id']]);
$profil = $profilSorovi->fetch();

if (!$profil) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$ismFamiliya = trim($profil['ism'] . ' ' . $profil['familiya']);
$boshHarf = mb_strtoupper(mb_substr($profil['ism'], 0, 1, 'UTF-8'), 'UTF-8')
    . mb_strtoupper(mb_substr($profil['familiya'], 0, 1, 'UTF-8'), 'UTF-8');
$royxatSanasi = date('d.m.Y', strtotime($profil['yaratilgan_vaqt']));
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profilim — Bilim Yo‘li</title>

  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — Bootstrap kartochkalari. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya. -->
  <nav class="navbar navbar-expand-lg bg-white border-bottom">
    <div class="container">
      <a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li</a>
      <div class="d-flex align-items-center gap-3">
        <a class="nav-link" href="index.php">Mening ta’limim</a>
        <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
      </div>
    </div>
  </nav>

  <main class="container py-5">
    <h1 class="fw-bold">Mening profilim</h1>
    <p class="text-secondary">Bu ma’lumotlar ro‘yxatdan o‘tgan hisobingizdan olindi.</p>

    <div class="row g-4 mt-1">
      <aside class="col-lg-4">
        <section class="card shadow-sm">
          <div class="card-body text-center p-4">
            <div class="rounded-circle bg-primary text-white d-inline-flex justify-content-center align-items-center mb-3"
                 style="width: 96px; height: 96px; font-size: 2rem;">
              <?= xavfsiz($boshHarf) ?>
            </div>
            <h2 class="h5 mb-1"><?= xavfsiz($ismFamiliya) ?></h2>
            <p class="text-secondary mb-0">Talaba</p>
            <p class="small text-secondary mt-2 mb-0">Ro‘yxatdan o‘tgan sana: <?= xavfsiz($royxatSanasi) ?></p>
          </div>
        </section>
      </aside>

      <section class="col-lg-8">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <h2 class="h5 mb-3">Ro‘yxatdan o‘tish ma’lumotlari</h2>
            <div class="mb-3">
              <label class="form-label" for="ism">Ism</label>
              <input class="form-control" id="ism" value="<?= xavfsiz($profil['ism']) ?>" readonly>
            </div>
            <div class="mb-3">
              <label class="form-label" for="familiya">Familiya</label>
              <input class="form-control" id="familiya" value="<?= xavfsiz($profil['familiya']) ?>" readonly>
            </div>
            <div class="mb-0">
              <label class="form-label" for="email">Elektron pochta</label>
              <input class="form-control" id="email" type="email" value="<?= xavfsiz($profil['elektron_pochta']) ?>" readonly>
            </div>
            <div class="alert alert-info mt-4 mb-0" role="alert">
              Profil hozir ro‘yxatdan o‘tishda saqlangan ma’lumotlarni ko‘rsatadi.
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</body>
</html>