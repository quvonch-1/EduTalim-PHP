<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

// Talabaga faqat faol yoki yakunlangan kurslaridagi vazifalar chiqadi.
$sorov = $pdo->prepare(
    "SELECT a.id, a.nomi, a.topshirish_muddati, a.maksimal_ball, a.majburiy, c.nomi AS course_title,
            s.id AS submission_id, s.holat AS submission_status, s.yuborilgan_vaqt, s.ball
     FROM vazifalar a
     INNER JOIN kurslar c ON c.id = a.kurs_id
     INNER JOIN kursga_yozilishlar e ON e.kurs_id = c.id
     LEFT JOIN topshiriq_javoblari s ON s.id = (
        SELECT s2.id FROM topshiriq_javoblari s2
        WHERE s2.vazifa_id = a.id AND s2.talaba_id = :submission_student_id
        ORDER BY s2.id DESC LIMIT 1
     )
     WHERE e.talaba_id = :enrolled_student_id AND e.holat IN ('active', 'completed')
       AND c.holat = 'approved'
         AND (a.majburiy = 1
              OR (e.oqituvchi_id IS NOT NULL AND a.oqituvchi_id = e.oqituvchi_id)
              OR (e.oqituvchi_id IS NULL AND a.oqituvchi_id = c.oqituvchi_id))
     ORDER BY (a.topshirish_muddati IS NULL), a.topshirish_muddati ASC, a.id DESC"
);
$sorov->execute([
    'submission_student_id' => (int) $_SESSION['user_id'],
    'enrolled_student_id' => (int) $_SESSION['user_id'],
]);
$vazifalar = $sorov->fetchAll();
function talabaXavfsiz(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$holatNomlari = ['submitted' => ['Yuborildi', 'primary'], 'reviewed' => ['Tekshirildi', 'success'], 'late' => ['Kech topshirildi', 'warning']];
?>
<!doctype html>
<html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vazifalarim — Bilim Yo‘li</title>
<!-- Bootstrap forma va jadval ko‘rinishi: WEB TEXNOLOGIYALARDAN1.pdf, 278–280 va 289-betlar. -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="index.php">Mening ta’limim</a><a class="nav-link active" href="vazifalar.php">Vazifalar</a><a class="nav-link" href="onlayn-darslar.php">Onlayn darslar</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Vazifalarim</h1><p class="text-secondary">Faqat siz yozilgan kurslarga tegishli vazifalar ko‘rsatiladi.</p>
<?php if (!$vazifalar): ?><div class="alert alert-info">Kurslaringizda hozircha topshiriq yo‘q.</div><?php else: ?><div class="row row-cols-1 row-cols-lg-2 g-3">
<?php foreach ($vazifalar as $vazifa): $holatKaliti = (string) ($vazifa['submission_status'] ?? ''); $holat = $holatKaliti !== '' ? ($holatNomlari[$holatKaliti] ?? null) : null; ?>
<div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between gap-2"><h2 class="h5 fw-bold"><?= talabaXavfsiz($vazifa['nomi']) ?></h2><?php if ($holat): ?><span class="badge text-bg-<?= $holat[1] ?> align-self-start"><?= $holat[0] ?></span><?php else: ?><span class="badge text-bg-secondary align-self-start">Topshirilmagan</span><?php endif; ?></div>
<p class="text-secondary mb-1">Kurs: <?= talabaXavfsiz($vazifa['course_title']) ?><?php if ((int) $vazifa['majburiy'] === 1): ?> · <span class="badge text-bg-danger">Majburiy loyiha</span><?php endif; ?></p><p class="small text-secondary">Muddat: <?= $vazifa['topshirish_muddati'] ? talabaXavfsiz(date('d.m.Y H:i', strtotime($vazifa['topshirish_muddati']))) : 'Belgilanmagan' ?> · Eng yuqori ball: <?= talabaXavfsiz((string) $vazifa['maksimal_ball']) ?></p>
<?php if ($vazifa['ball'] !== null): ?><p class="mb-2">O‘qituvchi bahosi: <strong><?= talabaXavfsiz((string) $vazifa['ball']) ?></strong></p><?php endif; ?>
<a class="btn btn-primary" href="vazifa-topshirish.php?id=<?= (int) $vazifa['id'] ?>"><?= $vazifa['submission_id'] ? 'Yana topshirish' : 'Vazifani topshirish' ?></a></div></article></div>
<?php endforeach; ?></div><?php endif; ?></main></body></html>
