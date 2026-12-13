<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$teacherId = (int) $_SESSION['user_id'];
$kursSorovi = $pdo->prepare("SELECT c.id, c.nomi FROM kurslar c WHERE " . oqituvchiKursSharti('c') . " AND c.holat = 'approved' ORDER BY c.nomi");
$kursSorovi->execute(oqituvchiKursParametrlari($teacherId));
$kurslar = $kursSorovi->fetchAll();
$xabar = '';
$xatolar = [];
$tanlanganKurs = (int) ($_POST['kurs_id'] ?? 0);
$nomi = trim((string) ($_POST['nomi'] ?? ''));
$platforma = (string) ($_POST['platforma'] ?? 'google_meet');
$havola = trim((string) ($_POST['havola'] ?? ''));
$boshlanish = trim((string) ($_POST['boshlanish'] ?? ''));
$tavsif = trim((string) ($_POST['tavsif'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) { $xatolar[] = 'So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.'; }
    if (($_POST['amal'] ?? '') === 'bekor_qilish' && !$xatolar) {
        $id = filter_var($_POST['uchrashuv_id'] ?? null, FILTER_VALIDATE_INT);
        $bekor = $pdo->prepare("UPDATE jonli_darslar ls INNER JOIN kurslar c ON c.id = ls.kurs_id SET ls.holat = 'cancelled' WHERE ls.id = :session_id AND (ls.oqituvchi_id = :session_teacher_id OR " . oqituvchiKursSharti('c') . ")");
        $parametrlar = oqituvchiKursParametrlari($teacherId);
        $parametrlar['session_id'] = $id ?: 0;
        $parametrlar['session_teacher_id'] = $teacherId;
        $bekor->execute($parametrlar);
        $xabar = $bekor->rowCount() ? 'Onlayn dars bekor qilindi.' : 'Dars topilmadi yoki bekor qilib bo‘lmadi.';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        if ($nomi === '' || mb_strlen($nomi) > 190) { $xatolar[] = 'Dars nomini kiriting (190 belgigacha).'; }
        if (!in_array($platforma, ['zoom', 'google_meet', 'other'], true)) { $xatolar[] = 'Uchrashuv turini tanlang.'; }
        if (!filter_var($havola, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($havola, PHP_URL_SCHEME)), ['http', 'https'], true)) { $xatolar[] = 'Zoom yoki Google Meet havolasini to‘g‘ri kiriting.'; }
        $vaqt = DateTime::createFromFormat('Y-m-d\TH:i', $boshlanish);
        if (!$vaqt || $vaqt->getTimestamp() < time()) { $xatolar[] = 'Dars boshlanish vaqtini kelajakdan tanlang.'; }
        $kursMavjud = false;
        foreach ($kurslar as $kurs) { if ((int) $kurs['id'] === $tanlanganKurs) { $kursMavjud = true; break; } }
        if (!$kursMavjud) { $xatolar[] = 'O‘zingizning tasdiqlangan kursingizni tanlang.'; }
        if (!$xatolar) {
            $insert = $pdo->prepare(
                "INSERT INTO jonli_darslar (kurs_id, oqituvchi_id, sarlavha, platforma, uchrashuv_manzili, boshlanish_vaqti, tavsif)
                 VALUES (:course_id, :teacher_id, :title, :platform, :meeting_url, :starts_at, :description)"
            );
            $insert->execute([
                'course_id' => $tanlanganKurs, 'teacher_id' => $teacherId, 'title' => $nomi,
                'platform' => $platforma, 'meeting_url' => $havola,
                'starts_at' => $vaqt->format('Y-m-d H:i:s'), 'description' => $tavsif !== '' ? $tavsif : null,
            ]);
            $xabar = 'Onlayn dars jadvalga qo‘shildi. Talabalar uni o‘z kabinetida ko‘radi.';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $nomi = $havola = $boshlanish = $tavsif = '';
        }
    }
}
$darsSorovi = $pdo->prepare(
    "SELECT ls.id, ls.sarlavha AS nomi, ls.platforma, ls.uchrashuv_manzili, ls.boshlanish_vaqti, ls.tavsif, ls.holat, c.nomi AS course_title
     FROM jonli_darslar ls INNER JOIN kurslar c ON c.id = ls.kurs_id
     WHERE (ls.oqituvchi_id = :session_teacher_id OR " . oqituvchiKursSharti('c') . ") ORDER BY ls.boshlanish_vaqti DESC"
);
$parametrlar = oqituvchiKursParametrlari($teacherId);
$parametrlar['session_teacher_id'] = $teacherId;
$darsSorovi->execute($parametrlar);
$onlaynDarslar = $darsSorovi->fetchAll();
function onlaynXavfsiz(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Onlayn darslar — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="kurslar.php">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="kurslar.php">Kurslarim</a><a class="nav-link" href="vazifalar.php">Vazifalar</a><a class="nav-link active" href="onlayn-darslar.php">Onlayn darslar</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Onlayn dars belgilash</h1><p class="text-secondary">Zoom yoki Google Meet havolasini qo‘shing. Kursga yozilgan talabalar dars vaqtini va havolani ko‘radi.</p>
<?php if ($xabar): ?><div class="alert alert-success"><?= onlaynXavfsiz($xabar) ?></div><?php endif; ?><?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($xatolar as $xato): ?><li><?= onlaynXavfsiz($xato) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="row g-4"><section class="col-lg-5"><div class="card shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Yangi dars</h2><?php if (!$kurslar): ?><div class="alert alert-info mb-0">Avval tasdiqlangan kursingiz bo‘lishi kerak.</div><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?= onlaynXavfsiz($_SESSION['csrf_token']) ?>"><div class="mb-3"><label class="form-label" for="kurs_id">Kurs</label><select class="form-select" id="kurs_id" name="kurs_id" required><option value="">Kursni tanlang</option><?php foreach ($kurslar as $kurs): ?><option value="<?= (int) $kurs['id'] ?>" <?= $tanlanganKurs === (int) $kurs['id'] ? 'selected' : '' ?>><?= onlaynXavfsiz($kurs['nomi']) ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label" for="nomi">Dars mavzusi</label><input class="form-control" id="nomi" name="nomi" maxlength="190" value="<?= onlaynXavfsiz($nomi) ?>" required></div><div class="mb-3"><label class="form-label" for="platforma">Uchrashuv platformasi</label><select class="form-select" id="platforma" name="platforma"><option value="google_meet">Google Meet</option><option value="zoom" <?= $platforma === 'zoom' ? 'selected' : '' ?>>Zoom</option><option value="other" <?= $platforma === 'other' ? 'selected' : '' ?>>Boshqa</option></select></div>
<div class="mb-3"><label class="form-label" for="havola">Uchrashuv havolasi</label><input class="form-control" type="url" id="havola" name="havola" placeholder="https://..." value="<?= onlaynXavfsiz($havola) ?>" required></div><div class="mb-3"><label class="form-label" for="boshlanish">Boshlanish vaqti</label><input class="form-control" type="datetime-local" id="boshlanish" name="boshlanish" value="<?= onlaynXavfsiz($boshlanish) ?>" required></div><div class="mb-3"><label class="form-label" for="tavsif">Qo‘shimcha ma’lumot</label><textarea class="form-control" id="tavsif" name="tavsif" rows="3"><?= onlaynXavfsiz($tavsif) ?></textarea></div><button class="btn btn-primary" type="submit">Darsni jadvalga qo‘shish</button></form><?php endif; ?></div></div></section>
<section class="col-lg-7"><h2 class="h5 fw-bold mb-3">Belgilangan darslar</h2><?php if (!$onlaynDarslar): ?><div class="alert alert-info">Hali onlayn dars belgilanmagan.</div><?php else: ?><div class="vstack gap-3"><?php foreach ($onlaynDarslar as $dars): ?><article class="card shadow-sm"><div class="card-body"><div class="d-flex justify-content-between"><div><h3 class="h6 fw-bold"><?= onlaynXavfsiz($dars['nomi']) ?></h3><p class="text-secondary mb-1"><?= onlaynXavfsiz($dars['course_title']) ?> · <?= $dars['platforma'] === 'google_meet' ? 'Google Meet' : ($dars['platforma'] === 'zoom' ? 'Zoom' : 'Boshqa') ?></p><p class="mb-2"><?= onlaynXavfsiz(date('d.m.Y H:i', strtotime($dars['boshlanish_vaqti']))) ?> · <?= $dars['holat'] === 'scheduled' ? 'Rejalashtirilgan' : 'Bekor qilingan' ?></p></div></div><?php if ($dars['holat'] === 'scheduled'): ?><a class="btn btn-outline-primary btn-sm" href="<?= onlaynXavfsiz($dars['uchrashuv_manzili']) ?>" target="_blank" rel="noopener">Uchrashuv havolasini ochish</a><form class="d-inline" method="post"><input type="hidden" name="csrf_token" value="<?= onlaynXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="bekor_qilish"><input type="hidden" name="uchrashuv_id" value="<?= (int) $dars['id'] ?>"><button class="btn btn-outline-danger btn-sm ms-2" type="submit">Bekor qilish</button></form><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?></section></div></main></body></html>
