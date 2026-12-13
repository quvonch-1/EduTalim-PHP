<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
$sorov = $pdo->prepare(
    "SELECT ls.sarlavha AS nomi, ls.platforma, ls.uchrashuv_manzili, ls.boshlanish_vaqti, ls.tavsif,
            c.nomi AS course_title, u.ism, u.familiya
     FROM jonli_darslar ls INNER JOIN kurslar c ON c.id = ls.kurs_id
     INNER JOIN kursga_yozilishlar e ON e.kurs_id = c.id
     INNER JOIN foydalanuvchilar u ON u.id = ls.oqituvchi_id
     WHERE e.talaba_id = :student_id AND e.holat IN ('active', 'completed')
       AND ls.holat = 'scheduled' AND ls.boshlanish_vaqti >= DATE_SUB(NOW(), INTERVAL 1 DAY)
     ORDER BY ls.boshlanish_vaqti ASC"
);
$sorov->execute(['student_id' => (int) $_SESSION['user_id']]);
$darslar = $sorov->fetchAll();
function talabaDarsXavfsiz(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Onlayn darslarim — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><nav class="navbar navbar-expand-lg bg-white border-bottom"><div class="container"><a class="navbar-brand text-primary fw-bold" href="index.php">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="index.php">Mening ta’limim</a><a class="nav-link" href="vazifalar.php">Vazifalar</a><a class="nav-link active" href="onlayn-darslar.php">Onlayn darslar</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Onlayn darslarim</h1><p class="text-secondary">Siz yozilgan kurslarning yaqin Zoom va Google Meet darslari.</p><?php if (!$darslar): ?><div class="alert alert-info">Hozircha jadvalda yaqin onlayn dars yo‘q.</div><?php else: ?><div class="row row-cols-1 row-cols-lg-2 g-3"><?php foreach ($darslar as $dars): ?><div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><span class="badge text-bg-primary"><?= $dars['platforma'] === 'google_meet' ? 'Google Meet' : ($dars['platforma'] === 'zoom' ? 'Zoom' : 'Onlayn dars') ?></span><h2 class="h5 fw-bold mt-2"><?= talabaDarsXavfsiz($dars['nomi']) ?></h2><p class="text-secondary mb-1">Kurs: <?= talabaDarsXavfsiz($dars['course_title']) ?></p><p class="small">O‘qituvchi: <?= talabaDarsXavfsiz($dars['ism'] . ' ' . $dars['familiya']) ?></p><p class="fw-semibold"><?= talabaDarsXavfsiz(date('d.m.Y H:i', strtotime($dars['boshlanish_vaqti']))) ?></p><?php if ($dars['tavsif']): ?><p><?= nl2br(talabaDarsXavfsiz($dars['tavsif'])) ?></p><?php endif; ?><a class="btn btn-primary" href="<?= talabaDarsXavfsiz($dars['uchrashuv_manzili']) ?>" target="_blank" rel="noopener">Darsga ulanish</a></div></article></div><?php endforeach; ?></div><?php endif; ?></main></body></html>
