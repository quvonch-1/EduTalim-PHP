<?php
declare(strict_types=1);
session_start();

// To‘lov ma’lumotlarini faqat administrator va super administrator ko‘ra oladi.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

// To‘lov provayderi tasdiqlagan yozuvlargina daromad hisobiga qo‘shiladi.
$jamlanma = $pdo->query(
    "SELECT COUNT(*) AS count_all,
            COALESCE(SUM(CASE WHEN holat = 'paid' THEN summa ELSE 0 END), 0) AS paid_amount,
            COALESCE(SUM(CASE WHEN holat = 'paid' THEN COALESCE(oqituvchi_ulushi, ROUND(summa * 0.60, 2)) ELSE 0 END), 0) AS oqituvchi_ulushi,
            COALESCE(SUM(CASE WHEN holat = 'paid' THEN COALESCE(platforma_ulushi, summa - ROUND(summa * 0.60, 2)) ELSE 0 END), 0) AS platforma_ulushi,
            SUM(CASE WHEN holat = 'pending' THEN 1 ELSE 0 END) AS pending_count
     FROM tolovlar"
)->fetch();

$sorov = $pdo->query(
    'SELECT p.id, p.summa, p.oqituvchi_ulushi, p.platforma_ulushi, p.holat,
            p.tolov_xizmati, p.tashqi_tolov_id, p.yaratilgan_vaqt, p.tolangan_vaqt,
            s.ism AS student_first_name, s.familiya AS student_last_name,
            c.nomi AS course_title,
            t.ism AS teacher_first_name, t.familiya AS teacher_last_name
     FROM tolovlar p
     INNER JOIN foydalanuvchilar s ON s.id = p.talaba_id
     INNER JOIN kurslar c ON c.id = p.kurs_id
     INNER JOIN foydalanuvchilar t ON t.id = c.oqituvchi_id
     ORDER BY p.yaratilgan_vaqt DESC, p.id DESC'
);
$tolovlar = $sorov->fetchAll();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$holatlar = [
    'pending' => ['Kutilmoqda', 'warning'],
    'paid' => ['To‘langan', 'success'],
    'failed' => ['Muvaffaqiyatsiz', 'danger'],
    'refunded' => ['Qaytarilgan', 'secondary'],
];

function som(float|string|null $qiymat): string
{
    return number_format((float) ($qiymat ?? 0), 0, ',', ' ') . ' so‘m';
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>To‘lovlar — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya. -->
  <nav class="navbar bg-white border-bottom"><div class="container">
    <a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li</a>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="foydalanuvchilar.php">Foydalanuvchilar</a>
      <a class="btn btn-outline-primary" href="kurslar.php">Kurslar</a>
      <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
    </div>
  </div></nav>

  <main class="container py-5">
    <h1 class="fw-bold">To‘lovlar va daromad taqsimoti</h1>
    <p class="text-secondary mb-4">To‘lov provayderidan kelgan holat va bazada saqlangan 60/40 ulushlar.</p>

    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — Bootstrap kartochkalari. 60/40 ulush platforma qoidasi. -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Tasdiqlangan tushum</p><p class="h3 fw-bold mb-0"><?= som($jamlanma['paid_amount']) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">O‘qituvchilar ulushi — 60%</p><p class="h3 fw-bold mb-0"><?= som($jamlanma['oqituvchi_ulushi']) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Platforma ulushi — 40%</p><p class="h3 fw-bold mb-0"><?= som($jamlanma['platforma_ulushi']) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Kutilayotgan to‘lovlar</p><p class="h3 fw-bold mb-0"><?= (int) ($jamlanma['pending_count'] ?? 0) ?></p>
      </div></article></div>
    </div>

    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 289-bet — Bootstrap jadvali. -->
    <section class="card shadow-sm"><div class="card-body">
      <h2 class="h5 fw-bold mb-3">To‘lovlar ro‘yxati</h2>
      <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-dark"><tr>
          <th>Talaba</th><th>Kurs va o‘qituvchi</th><th>Jami</th><th>O‘qituvchi 60%</th><th>Platforma 40%</th><th>Provayder</th><th>Holati</th><th>Sana</th>
        </tr></thead>
        <tbody>
          <?php foreach ($tolovlar as $tolov): ?>
            <?php [$holatNomi, $rang] = $holatlar[$tolov['holat']] ?? ['Noma’lum', 'secondary']; ?>
            <?php $ustozUlushi = $tolov['oqituvchi_ulushi'] ?? round((float) $tolov['summa'] * 0.60, 2); ?>
            <?php $platformaUlushi = $tolov['platforma_ulushi'] ?? ((float) $tolov['summa'] - $ustozUlushi); ?>
            <tr>
              <td><?= xavfsiz($tolov['student_first_name'] . ' ' . $tolov['student_last_name']) ?></td>
              <td><?= xavfsiz($tolov['course_title']) ?><br><small class="text-secondary"><?= xavfsiz($tolov['teacher_first_name'] . ' ' . $tolov['teacher_last_name']) ?></small></td>
              <td><?= som($tolov['summa']) ?></td>
              <td><?= $tolov['holat'] === 'paid' ? som($ustozUlushi) : '—' ?></td>
              <td><?= $tolov['holat'] === 'paid' ? som($platformaUlushi) : '—' ?></td>
              <td><?= xavfsiz($tolov['tolov_xizmati'] ?: 'Ulanmagan') ?><?php if ($tolov['tashqi_tolov_id']): ?><br><small><?= xavfsiz($tolov['tashqi_tolov_id']) ?></small><?php endif; ?></td>
              <td><span class="badge text-bg-<?= xavfsiz($rang) ?>"><?= xavfsiz($holatNomi) ?></span></td>
              <td><?= xavfsiz(date('d.m.Y H:i', strtotime($tolov['yaratilgan_vaqt']))) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$tolovlar): ?><tr><td colspan="8" class="text-center text-secondary py-4">Hozircha to‘lov yozuvlari yo‘q.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div></section>

    <div class="alert alert-info mt-3" role="status">
      Click callback kodi qo‘shilgan. Haqiqiy to‘lovni yoqish uchun Click merchant ma’lumotlari va ochiq HTTPS manzili sozlanishi kerak. Tasdiqlanmagan to‘lov daromadga qo‘shilmaydi.
    </div>
  </main>
</body>
</html>
