<?php
declare(strict_types=1);
session_start();

// Kurslar ro‘yxatini faqat tizimga kirgan o‘qituvchi ko‘radi.
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
$userRole = (string) ($_SESSION['user_role'] ?? '');
$lessonScope = $userRole === 'teacher' ? ' AND d.oqituvchi_id = :lesson_teacher_id' : '';
$studentScope = $userRole === 'teacher' ? ' AND e.oqituvchi_id = :student_teacher_id' : '';
$newsScope = $userRole === 'teacher' ? " AND n.oqituvchi_id = :news_teacher_id" : '';

// O‘qituvchining faqat o‘z kurslari va ularga yozilgan talabalar soni olinadi.
$sorov = $pdo->prepare(
    "SELECT c.id, c.oqituvchi_id, c.nomi, c.tavsif, c.toifa, c.narx, c.holat, c.yaratilgan_vaqt,
            muallif.ism AS muallif_ismi, muallif.familiya AS muallif_familiyasi,
            (SELECT COUNT(*) FROM darslar d WHERE d.kurs_id = c.id" . $lessonScope . ") AS darslar_soni,
            (SELECT COUNT(*) FROM kursga_yozilishlar e
             WHERE e.kurs_id = c.id AND e.holat IN ('active', 'completed')" . $studentScope . ") AS student_count,
            (SELECT COUNT(*) FROM kurs_yangiliklari n
             WHERE n.kurs_id = c.id AND n.holat = 'published'" . $newsScope . ") AS news_count
     FROM kurslar c
     INNER JOIN foydalanuvchilar muallif ON muallif.id = c.oqituvchi_id
     WHERE " . oqituvchiKursSharti('c') . "
     ORDER BY c.yaratilgan_vaqt DESC"
);
$parametrlar = oqituvchiKursParametrlari((int) $_SESSION['user_id']);
if ($userRole === 'teacher') {
    $parametrlar['lesson_teacher_id'] = (int) $_SESSION['user_id'];
    $parametrlar['student_teacher_id'] = (int) $_SESSION['user_id'];
    $parametrlar['news_teacher_id'] = (int) $_SESSION['user_id'];
}
$sorov->execute($parametrlar);
$kurslar = $sorov->fetchAll();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$holatlar = [
    'draft' => ['Qoralama', 'secondary'],
    'pending' => ['Administrator ko‘rigida', 'warning'],
    'approved' => ['Tasdiqlangan', 'success'],
    'rejected' => ['Rad etilgan', 'danger'],
    'closed' => ['Yopilgan', 'dark'],
];
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kurslarim — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya. -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container">
    <a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <?php if ($userRole !== 'teacher'): ?><a class="nav-link text-white fw-bold" href="../admin/index.php">Administrator paneli</a><?php endif; ?>
      <a class="nav-link text-white" href="index.php">Kabinet</a>
      <a class="nav-link text-white" href="kurs-yaratish.php">Kurs yaratish</a>
      <a class="nav-link text-white" href="talabalar.php">Talabalar</a>
      <a class="nav-link text-white" href="onlayn-darslar.php">Onlayn darslar</a>
      <a class="nav-link text-white" href="vazifalar.php">Vazifalar</a>
      <a class="btn btn-light btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
    </div>
  </div></nav>

  <main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div><h1 class="fw-bold mb-1">Kurslarim</h1><p class="text-secondary mb-0">O‘zingizning va sizga biriktirilgan kurslar, darslar hamda talabalar soni.</p></div>
      <a class="btn btn-primary" href="kurs-yaratish.php">+ Yangi kurs yaratish</a>
    </div>
    <?php if (!$kurslar): ?>
      <div class="card shadow-sm"><div class="card-body p-4">
        <h2 class="h5 fw-bold">Sizga kurs biriktirilmagan</h2>
        <p class="text-secondary">Yangi kurs yarating yoki administrator sizga mavjud kursni biriktirsin.</p>
        <a class="btn btn-primary" href="kurs-yaratish.php">Kurs yaratish</a>
      </div></div>
    <?php else: ?>
      <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — Bootstrap kartochkalari. -->
      <div class="row row-cols-1 row-cols-lg-2 g-3">
        <?php foreach ($kurslar as $kurs): ?>
          <?php [$holatNomi, $rang] = $holatlar[$kurs['holat']] ?? ['Noma’lum', 'secondary']; ?>
          <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
            <div class="d-flex justify-content-between gap-3">
              <h2 class="h5 fw-bold"><?= xavfsiz($kurs['nomi']) ?></h2>
              <span class="badge text-bg-<?= xavfsiz($rang) ?> align-self-start"><?= xavfsiz($holatNomi) ?></span>
            </div>
            <p class="text-secondary"><?= xavfsiz(mb_strimwidth(strip_tags($kurs['tavsif']), 0, 190, '…', 'UTF-8')) ?></p>
            <p class="small mb-1">Kurs muallifi: <?= xavfsiz($kurs['muallif_ismi'] . ' ' . $kurs['muallif_familiyasi']) ?></p>
            <p class="small mb-1">Yo‘nalish: <?= xavfsiz($kurs['toifa'] ?? 'Ko‘rsatilmagan') ?></p>
            <p class="small mb-3">Darslar: <?= (int) $kurs['darslar_soni'] ?> · Narxi: <?= number_format((float) $kurs['narx'], 0, ',', ' ') ?> so‘m · Sizga biriktirilgan talabalar: <?= (int) $kurs['student_count'] ?> · Yangiliklar: <?= (int) $kurs['news_count'] ?></p>
            <?php if ($userRole !== 'teacher' || (int) $kurs['oqituvchi_id'] === (int) $_SESSION['user_id']): ?>
              <a class="btn btn-warning btn-sm mb-2" href="kurs-tahrirlash.php?kurs_id=<?= (int) $kurs['id'] ?>">Kursni tahrirlash</a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary btn-sm mb-2" href="darslarim.php?kurs_id=<?= (int) $kurs['id'] ?>">Kurs darslarini ko‘rish</a>
            <a class="btn btn-outline-dark btn-sm mb-2" href="kurs-korish.php?kurs_id=<?= (int) $kurs['id'] ?>">Talaba ko‘rinishida ko‘rish</a>
            <?php if ($kurs['holat'] === 'approved'): ?>
              <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary btn-sm" href="dars-yaratish.php?kurs_id=<?= (int) $kurs['id'] ?>">Video yoki PDF dars qo‘shish</a>
                <a class="btn btn-outline-primary btn-sm" href="vazifa-yaratish.php?kurs_id=<?= (int) $kurs['id'] ?>">Vazifa berish</a>
                <a class="btn btn-outline-primary btn-sm" href="vazifalar.php?kurs_id=<?= (int) $kurs['id'] ?>">Vazifalarni ko‘rish</a>
                <a class="btn btn-outline-primary btn-sm" href="test-yaratish.php?kurs_id=<?= (int) $kurs['id'] ?>">Dars testi tuzish</a>
                <a class="btn btn-outline-success btn-sm" href="yangiliklar.php?kurs_id=<?= (int) $kurs['id'] ?>">Kurs yangiligini qo‘shish</a>
                <a class="btn btn-outline-secondary btn-sm" href="talabalar.php?kurs_id=<?= (int) $kurs['id'] ?>">Talabalarni kuzatish</a>
              </div>
            <?php elseif ($kurs['holat'] === 'rejected'): ?>
              <p class="small text-danger mb-0">Kurs rad etilgan. Uni tahrirlab saqlasangiz, qayta ko‘rikka yuboriladi.</p>
            <?php else: ?>
              <p class="small text-secondary mb-0">Kurs tasdiqlangandan keyin talabalarga ko‘rinadi.</p>
            <?php endif; ?>
          </div></article></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
