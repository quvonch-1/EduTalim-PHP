<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
$teacherId = (int) $_SESSION['user_id'];
$userRole = (string) ($_SESSION['user_role'] ?? '');
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT);
$kursCheklovi = $kursId !== false && $kursId !== null && $kursId > 0 ? ' AND c.id = :selected_course_id' : '';
$sorov = $pdo->prepare(
    "SELECT a.id, a.nomi, a.topshirish_muddati, a.maksimal_ball, c.nomi AS course_title,
            (SELECT COUNT(*) FROM topshiriq_javoblari s WHERE s.vazifa_id = a.id) AS submission_count,
            (SELECT COUNT(*) FROM topshiriq_javoblari s WHERE s.vazifa_id = a.id AND s.holat IN ('submitted', 'late')) AS waiting_count
     FROM vazifalar a INNER JOIN kurslar c ON c.id = a.kurs_id
     WHERE " . oqituvchiKursSharti('c') . ($userRole === 'teacher' ? ' AND a.oqituvchi_id = :task_teacher_id' : '') . $kursCheklovi . " ORDER BY a.yaratilgan_vaqt DESC"
);
$parametrlar = oqituvchiKursParametrlari($teacherId);
if ($userRole === 'teacher') {
    $parametrlar['task_teacher_id'] = $teacherId;
}
if ($kursCheklovi !== '') {
    $parametrlar['selected_course_id'] = $kursId;
}
$sorov->execute($parametrlar);
$vazifalar = $sorov->fetchAll();
function teacherXavfsiz(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vazifalar — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="<?= ($_SESSION['user_role'] ?? '') === 'admin' ? '../admin/index.php' : 'index.php' ?>">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="<?= ($_SESSION['user_role'] ?? '') === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>"><?= ($_SESSION['user_role'] ?? '') === 'admin' ? 'Boshqaruv' : 'Kurslarim' ?></a><a class="nav-link" href="darslarim.php">Darslar</a><a class="nav-link active" href="vazifalar.php">Vazifalar</a><?php if (($_SESSION['user_role'] ?? '') === 'teacher'): ?><a class="nav-link" href="talabalar.php">Talabalar</a><?php endif; ?><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h1 class="fw-bold">Kurs vazifalari</h1><p class="text-secondary mb-0">Vazifalar va talabalar yuborgan ishlarni shu yerdan kuzating.</p></div><a class="btn btn-primary" href="vazifa-yaratish.php">+ Yangi vazifa</a></div>
<?php if ($userRole !== 'teacher'): ?><p class="text-secondary">Administrator nazorati: barcha kurslarning vazifalari ko‘rsatilgan.</p><?php endif; ?>
<?php if (!$vazifalar): ?><div class="alert alert-info">Tasdiqlangan kurslaringizga hali vazifa qo‘shilmagan.</div><?php else: ?><div class="row row-cols-1 row-cols-lg-2 g-3"><?php foreach ($vazifalar as $vazifa): ?>
<div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold"><?= teacherXavfsiz($vazifa['nomi']) ?></h2><p class="text-secondary mb-1">Kurs: <?= teacherXavfsiz($vazifa['course_title']) ?></p><p class="small">Muddat: <?= $vazifa['topshirish_muddati'] ? teacherXavfsiz(date('d.m.Y H:i', strtotime($vazifa['topshirish_muddati']))) : 'Belgilanmagan' ?></p><p>Topshirilgan: <strong><?= (int) $vazifa['submission_count'] ?></strong> · Tekshirilishi kutilmoqda: <strong><?= (int) $vazifa['waiting_count'] ?></strong></p><a class="btn btn-outline-primary" href="vazifa-tekshirish.php?vazifa_id=<?= (int) $vazifa['id'] ?>">Talaba ishlarini ko‘rish</a></div></article></div>
<?php endforeach; ?></div><?php endif; ?></main></body></html>
