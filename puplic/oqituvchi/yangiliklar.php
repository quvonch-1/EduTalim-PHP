<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60 va 106–124-betlar — PDO prepare()/execute() va forma ma’lumotlarini tekshirish.
$userId = (int) $_SESSION['user_id'];
$userRole = (string) $_SESSION['user_role'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$kursSorovi = $pdo->prepare(
    'SELECT c.id, c.nomi, c.holat FROM kurslar c WHERE ' . oqituvchiKursSharti('c') . ' ORDER BY c.nomi'
);
$kursSorovi->execute(oqituvchiKursParametrlari($userId));
$kurslar = $kursSorovi->fetchAll();

$tanlanganKursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanlanganKursId = filter_input(INPUT_POST, 'kurs_id', FILTER_VALIDATE_INT);
}
$tanlanganKursId = $tanlanganKursId ?: 0;
$tanlanganKurs = null;
foreach ($kurslar as $kurs) {
    if ((int) $kurs['id'] === $tanlanganKursId) {
        $tanlanganKurs = $kurs;
        break;
    }
}

$xato = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xato = 'So‘rov tekshirilmadi. Sahifani yangilang.';
    } elseif (!$tanlanganKurs || $tanlanganKurs['holat'] !== 'approved') {
        $xato = 'Tasdiqlangan, o‘zingizga biriktirilgan kursni tanlang.';
    } else {
        $sarlavha = trim((string) ($_POST['sarlavha'] ?? ''));
        $matn = trim((string) ($_POST['matn'] ?? ''));
        if ($sarlavha === '' || mb_strlen($sarlavha, 'UTF-8') > 190) {
            $xato = 'Yangilik sarlavhasi bo‘sh bo‘lmasin va 190 belgidan oshmasin.';
        } elseif ($matn === '' || mb_strlen($matn, 'UTF-8') > 10000) {
            $xato = 'Yangilik matnini kiriting (10 000 belgigacha).';
        } else {
            $qoshish = $pdo->prepare(
                "INSERT INTO kurs_yangiliklari (kurs_id, oqituvchi_id, sarlavha, matn, holat)
                 VALUES (:course_id, :teacher_id, :title, :body, 'published')"
            );
            $qoshish->execute([
                'course_id' => $tanlanganKursId,
                'teacher_id' => $userId,
                'title' => $sarlavha,
                'body' => $matn,
            ]);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: yangiliklar.php?kurs_id=' . $tanlanganKursId . '&qoshildi=1');
            exit;
        }
    }
}

$shart = oqituvchiKursSharti('c');
$parametrlar = oqituvchiKursParametrlari($userId);
$yangilikSql = "SELECT n.id, n.kurs_id, n.sarlavha, n.matn, n.yaratilgan_vaqt,
                       c.nomi AS kurs_nomi, u.ism, u.familiya
                FROM kurs_yangiliklari n
                INNER JOIN kurslar c ON c.id = n.kurs_id
                INNER JOIN foydalanuvchilar u ON u.id = n.oqituvchi_id
                WHERE {$shart} AND n.holat = 'published'";
if ($userRole === 'teacher') {
    $yangilikSql .= ' AND n.oqituvchi_id = :news_teacher_id';
    $parametrlar['news_teacher_id'] = $userId;
}
if ($tanlanganKursId > 0 && $tanlanganKurs) {
    $yangilikSql .= ' AND n.kurs_id = :selected_course_id';
    $parametrlar['selected_course_id'] = $tanlanganKursId;
}
$yangilikSql .= ' ORDER BY n.yaratilgan_vaqt DESC, n.id DESC';
$yangilikSorovi = $pdo->prepare($yangilikSql);
$yangilikSorovi->execute($parametrlar);
$yangiliklar = $yangilikSorovi->fetchAll();

function kursYangilikEscape(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kurs yangiliklari — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="<?= $userRole === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>">Bilim Yo‘li</a><div class="navbar-nav flex-row gap-3"><a class="nav-link" href="<?= $userRole === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>">Kurslar</a><a class="nav-link" href="vazifalar.php">Vazifalar</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-4"><div><h1 class="fw-bold">Kurs yangiliklari</h1><p class="text-secondary mb-0">O‘qituvchi e’lonlari shu kursga yozilgan talabalarga ko‘rinadi.</p></div><?php if ($tanlanganKurs): ?><a class="btn btn-outline-primary" href="kurs-korish.php?kurs_id=<?= (int) $tanlanganKurs['id'] ?>">Talaba ko‘rinishida ko‘rish</a><?php endif; ?></div>
<?php if (isset($_GET['qoshildi'])): ?><div class="alert alert-success">Yangilik kursga qo‘shildi va talabalarga ko‘rinadi.</div><?php endif; ?>
<?php if ($xato !== ''): ?><div class="alert alert-danger"><?= kursYangilikEscape($xato) ?></div><?php endif; ?>
<?php if ($userRole !== 'teacher'): ?><div class="alert alert-info">Administrator rejimi: barcha kurslarning e’lonlari ko‘rsatiladi va istalgan kursga yangilik qo‘sha olasiz.</div><?php endif; ?>
<section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h4">Yangi yangilik qo‘shish</h2><?php if (!$kurslar): ?><p class="text-secondary mb-0">Avval administrator sizga kurs biriktirishi kerak.</p><?php else: ?><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?= kursYangilikEscape((string) $_SESSION['csrf_token']) ?>"><div class="col-12"><label class="form-label" for="kurs_id">Kurs</label><select class="form-select" id="kurs_id" name="kurs_id" required><?php foreach ($kurslar as $kurs): if ($kurs['holat'] === 'approved'): ?><option value="<?= (int) $kurs['id'] ?>" <?= $tanlanganKursId === (int) $kurs['id'] ? 'selected' : '' ?>><?= kursYangilikEscape($kurs['nomi']) ?></option><?php endif; endforeach; ?></select></div><div class="col-12"><label class="form-label" for="sarlavha">Sarlavha</label><input class="form-control" id="sarlavha" name="sarlavha" maxlength="190" required></div><div class="col-12"><label class="form-label" for="matn">Yangilik matni</label><textarea class="form-control" id="matn" name="matn" rows="5" maxlength="10000" required></textarea></div><div class="col-12"><button class="btn btn-primary" type="submit">Yangilikni joylash</button></div></form><?php endif; ?></div></section>
<section><h2 class="h4 fw-bold mb-3"><?= $userRole === 'teacher' ? 'Siz joylagan yangiliklar' : 'Barcha kurs yangiliklari' ?></h2><?php if (!$yangiliklar): ?><div class="alert alert-secondary">Hozircha yangilik yo‘q.</div><?php else: ?><div class="row row-cols-1 row-cols-lg-2 g-3"><?php foreach ($yangiliklar as $yangilik): ?><div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><p class="small text-primary mb-1"><?= kursYangilikEscape($yangilik['kurs_nomi']) ?> · <?= kursYangilikEscape($yangilik['ism'] . ' ' . $yangilik['familiya']) ?></p><h3 class="h5 fw-bold"><?= kursYangilikEscape($yangilik['sarlavha']) ?></h3><p class="mb-2"><?= nl2br(kursYangilikEscape($yangilik['matn'])) ?></p><time class="small text-secondary"><?= kursYangilikEscape(date('d.m.Y H:i', strtotime($yangilik['yaratilgan_vaqt']))) ?></time></div></article></div><?php endforeach; ?></div><?php endif; ?></section></main>
</body></html>
