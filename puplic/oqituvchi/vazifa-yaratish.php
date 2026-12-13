<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$kursSorovi = $pdo->prepare("SELECT c.id, c.nomi FROM kurslar c WHERE " . oqituvchiKursSharti('c') . " AND c.holat = 'approved' ORDER BY c.nomi");
$kursSorovi->execute(oqituvchiKursParametrlari((int) $_SESSION['user_id']));
$kurslar = $kursSorovi->fetchAll();
$xatolar = [];
$nomi = trim((string) ($_POST['vazifa_nomi'] ?? ''));
$shart = trim((string) ($_POST['vazifa_sharti'] ?? ''));
$kursId = (int) ($_POST['kurs_id'] ?? $_GET['kurs_id'] ?? 0);
$muddat = trim((string) ($_POST['muddat'] ?? ''));
$maksBall = filter_var($_POST['maks_ball'] ?? 100, FILTER_VALIDATE_FLOAT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) { $xatolar[] = 'So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.'; }
    if ($nomi === '' || mb_strlen($nomi) > 190) { $xatolar[] = 'Vazifa nomini kiriting (190 belgigacha).'; }
    if ($shart === '') { $xatolar[] = 'Vazifa shartini kiriting.'; }
    if ($maksBall === false || $maksBall <= 0 || $maksBall > 1000) { $xatolar[] = 'Maksimal ball 1 dan 1000 gacha bo‘lishi kerak.'; }
    $kursBor = false;
    foreach ($kurslar as $kurs) { if ((int) $kurs['id'] === $kursId) { $kursBor = true; break; } }
    if (!$kursBor) { $xatolar[] = 'O‘zingizning tasdiqlangan kursingizni tanlang.'; }
    $dueAt = null;
    if ($muddat !== '') {
        $vaqt = DateTime::createFromFormat('Y-m-d\TH:i', $muddat);
        if (!$vaqt) { $xatolar[] = 'Topshirish muddatini to‘g‘ri kiriting.'; } else { $dueAt = $vaqt->format('Y-m-d H:i:s'); }
    }
    if (!$xatolar) {
        $insert = $pdo->prepare('INSERT INTO vazifalar (kurs_id, oqituvchi_id, nomi, topshiriq_matni, topshirish_muddati, maksimal_ball) VALUES (:course_id, :teacher_id, :title, :instructions, :due_at, :max_score)');
        $insert->execute(['course_id' => $kursId, 'teacher_id' => (int) $_SESSION['user_id'], 'title' => $nomi, 'instructions' => $shart, 'due_at' => $dueAt, 'max_score' => $maksBall]);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: vazifalar.php?yaratildi=1'); exit;
    }
}
function yaratishXavfsiz(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vazifa yaratish — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><main class="container py-5" style="max-width:850px"><a href="vazifalar.php">← Vazifalarga qaytish</a><section class="card shadow-sm mt-3"><div class="card-body p-4"><h1 class="h3 fw-bold">Yangi vazifa yaratish</h1><p class="text-secondary">Vazifa faqat sizning tasdiqlangan kursingizga qo‘shiladi.</p>
<?php if (!$kurslar): ?><div class="alert alert-info">Vazifa berish uchun avval administrator tasdiqlagan kursingiz bo‘lishi kerak.</div><?php endif; ?>
<?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($xatolar as $xato): ?><li><?= yaratishXavfsiz($xato) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= yaratishXavfsiz($_SESSION['csrf_token']) ?>"><div class="mb-3"><label class="form-label" for="kurs_id">Kurs</label><select class="form-select" id="kurs_id" name="kurs_id" required><option value="">Kurs tanlang</option><?php foreach ($kurslar as $kurs): ?><option value="<?= (int) $kurs['id'] ?>" <?= $kursId === (int) $kurs['id'] ? 'selected' : '' ?>><?= yaratishXavfsiz($kurs['nomi']) ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label" for="vazifa_nomi">Vazifa nomi</label><input class="form-control" id="vazifa_nomi" name="vazifa_nomi" maxlength="190" value="<?= yaratishXavfsiz($nomi) ?>" required></div>
<div class="mb-3"><label class="form-label" for="vazifa_sharti">Vazifa sharti</label><textarea class="form-control" id="vazifa_sharti" name="vazifa_sharti" rows="5" required><?= yaratishXavfsiz($shart) ?></textarea></div>
<div class="row g-3"><div class="col-md-8"><label class="form-label" for="muddat">Topshirish muddati</label><input class="form-control" type="datetime-local" id="muddat" name="muddat" value="<?= yaratishXavfsiz($muddat) ?>"></div><div class="col-md-4"><label class="form-label" for="maks_ball">Maksimal ball</label><input class="form-control" type="number" min="1" max="1000" step="0.01" id="maks_ball" name="maks_ball" value="<?= yaratishXavfsiz((string) ($maksBall ?: 100)) ?>" required></div></div>
<button class="btn btn-primary mt-4" type="submit" <?= !$kurslar ? 'disabled' : '' ?>>Vazifani saqlash</button></form></div></section></main></body></html>
