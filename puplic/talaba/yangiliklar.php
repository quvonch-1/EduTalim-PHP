<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60-betlar — prepared statement orqali kurs yangiliklarini olish.
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT) ?: 0;
$kursSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi, c.oqituvchi_id AS kurs_egasi_id, e.oqituvchi_id AS biriktirilgan_oqituvchi_id,
            COALESCE(t.ism, u.ism) AS oqituvchi_ismi, COALESCE(t.familiya, u.familiya) AS oqituvchi_familiyasi
     FROM kursga_yozilishlar e
     INNER JOIN kurslar c ON c.id = e.kurs_id
     INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
     LEFT JOIN foydalanuvchilar t ON t.id = e.oqituvchi_id
     WHERE e.talaba_id = :student_id AND e.kurs_id = :course_id
       AND e.holat IN ('active','completed') AND c.holat = 'approved' LIMIT 1"
);
$kursSorovi->execute(['student_id' => (int) $_SESSION['user_id'], 'course_id' => $kursId]);
$kurs = $kursSorovi->fetch();
if (!$kurs) {
    http_response_code(404);
    exit('Kurs topilmadi yoki sizga ochilmagan.');
}

$yangilikSorovi = $pdo->prepare(
    "SELECT n.sarlavha, n.matn, n.yaratilgan_vaqt, u.ism, u.familiya
     FROM kurs_yangiliklari n
     INNER JOIN foydalanuvchilar u ON u.id = n.oqituvchi_id
     WHERE n.kurs_id = :course_id AND n.holat = 'published'
       AND (n.oqituvchi_id = :course_owner_id OR n.oqituvchi_id = :assigned_teacher_id)
     ORDER BY n.yaratilgan_vaqt DESC, n.id DESC"
);
$yangilikSorovi->execute([
    'course_id' => (int) $kurs['id'],
    'course_owner_id' => (int) $kurs['kurs_egasi_id'],
    'assigned_teacher_id' => (int) ($kurs['biriktirilgan_oqituvchi_id'] ?? 0),
]);
$yangiliklar = $yangilikSorovi->fetchAll();

function talabaYangilikEscape(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kurs yangiliklari — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a><a class="btn btn-light btn-sm" href="darslar.php?kurs_id=<?= (int) $kurs['id'] ?>">Kursga qaytish</a></div></nav>
<main class="container py-5" style="max-width:900px"><p class="text-primary fw-semibold">KURS YANGILIKLARI</p><h1 class="fw-bold"><?= talabaYangilikEscape($kurs['nomi']) ?></h1><p class="text-secondary">O‘qituvchi: <?= talabaYangilikEscape($kurs['oqituvchi_ismi'] . ' ' . $kurs['oqituvchi_familiyasi']) ?></p>
<?php if (!$yangiliklar): ?><div class="alert alert-info">Bu kursda hozircha yangilik yo‘q.</div><?php else: ?><div class="d-grid gap-3"><?php foreach ($yangiliklar as $yangilik): ?><article class="card shadow-sm"><div class="card-body"><h2 class="h4 fw-bold"><?= talabaYangilikEscape($yangilik['sarlavha']) ?></h2><p class="text-secondary"><?= nl2br(talabaYangilikEscape($yangilik['matn'])) ?></p><time class="small text-secondary"><?= talabaYangilikEscape(date('d.m.Y H:i', strtotime($yangilik['yaratilgan_vaqt']))) ?> · <?= talabaYangilikEscape($yangilik['ism'] . ' ' . $yangilik['familiya']) ?></time></div></article><?php endforeach; ?></div><?php endif; ?>
</main></body></html>
