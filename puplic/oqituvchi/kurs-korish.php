<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60 va 106–124-betlar — PDO so‘rovlari va fayldan mazmun olish.
// Sahifa talaba ko‘radigan kursni ko‘rsatadi, lekin o‘qituvchiga test yoki vazifa topshirmaydi.
$userId = (int) $_SESSION['user_id'];
$userRole = (string) $_SESSION['user_role'];
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT) ?: 0;
$kursSorovi = $pdo->prepare(
    'SELECT c.id, c.nomi, c.tavsif, c.toifa, c.holat, c.oqituvchi_id AS kurs_egasi_id,
            u.ism AS egasi_ismi, u.familiya AS egasi_familiyasi
     FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
     WHERE ' . oqituvchiKursSharti('c') . ' AND c.id = :course_id LIMIT 1'
);
$kursParametrlari = oqituvchiKursParametrlari($userId);
$kursParametrlari['course_id'] = $kursId;
$kursSorovi->execute($kursParametrlari);
$kurs = $kursSorovi->fetch();
if (!$kurs) {
    http_response_code(404);
    exit('Kurs topilmadi yoki sizga biriktirilmagan.');
}

$darsSql = "SELECT d.id, d.nomi, d.tavsif, d.mazmun_fayli, d.video_manzili, d.tartib_raqami, d.holat
            FROM darslar d WHERE d.kurs_id = :course_id AND d.holat = 'published'";
$darsParametrlari = ['course_id' => (int) $kurs['id']];
if ($userRole === 'teacher') {
    $darsSql .= ' AND d.oqituvchi_id = :lesson_teacher_id';
    $darsParametrlari['lesson_teacher_id'] = $userId;
}
$darsSql .= ' ORDER BY d.tartib_raqami, d.id';
$darsSorovi = $pdo->prepare($darsSql);
$darsSorovi->execute($darsParametrlari);
$darslar = $darsSorovi->fetchAll();

$testSql = "SELECT t.id, t.dars_id, t.nomi, COUNT(DISTINCT q.id) AS savollar_soni
            FROM testlar t
            INNER JOIN darslar d ON d.id = t.dars_id AND d.holat = 'published'
            LEFT JOIN test_savollari q ON q.sinov_id = t.id
            WHERE t.kurs_id = :course_id AND t.holat = 'published'";
$testParametrlari = ['course_id' => (int) $kurs['id']];
if ($userRole === 'teacher') {
    $testSql .= ' AND d.oqituvchi_id = :test_teacher_id';
    $testParametrlari['test_teacher_id'] = $userId;
}
$testSql .= ' GROUP BY t.id, t.dars_id, t.nomi ORDER BY t.id';
$testSorovi = $pdo->prepare($testSql);
$testSorovi->execute($testParametrlari);
$testlarByDars = [];
foreach ($testSorovi->fetchAll() as $test) {
    $testlarByDars[(int) $test['dars_id']][] = $test;
}

$vazifaSql = 'SELECT id, dars_id, nomi, topshiriq_matni, maksimal_ball, majburiy
              FROM vazifalar WHERE kurs_id = :course_id';
$vazifaParametrlari = ['course_id' => (int) $kurs['id']];
if ($userRole === 'teacher') {
    $vazifaSql .= ' AND (oqituvchi_id = :task_teacher_id OR majburiy = 1)';
    $vazifaParametrlari['task_teacher_id'] = $userId;
}
$vazifaSql .= ' ORDER BY majburiy DESC, id';
$vazifaSorovi = $pdo->prepare($vazifaSql);
$vazifaSorovi->execute($vazifaParametrlari);
$vazifalarByDars = [];
$umumiyVazifalar = [];
foreach ($vazifaSorovi->fetchAll() as $vazifa) {
    if ($vazifa['dars_id'] === null) {
        $umumiyVazifalar[] = $vazifa;
    } else {
        $vazifalarByDars[(int) $vazifa['dars_id']][] = $vazifa;
    }
}

$yangilikSql = "SELECT n.sarlavha, n.matn, n.yaratilgan_vaqt, u.ism, u.familiya
                FROM kurs_yangiliklari n INNER JOIN foydalanuvchilar u ON u.id = n.oqituvchi_id
                WHERE n.kurs_id = :course_id AND n.holat = 'published'";
$yangilikParametrlari = ['course_id' => (int) $kurs['id']];
if ($userRole === 'teacher') {
    $yangilikSql .= ' AND n.oqituvchi_id = :news_teacher_id';
    $yangilikParametrlari['news_teacher_id'] = $userId;
}
$yangilikSql .= ' ORDER BY n.yaratilgan_vaqt DESC, n.id DESC LIMIT 5';
$yangilikSorovi = $pdo->prepare($yangilikSql);
$yangilikSorovi->execute($yangilikParametrlari);
$yangiliklar = $yangilikSorovi->fetchAll();

$tanlanganDarsId = filter_input(INPUT_GET, 'dars_id', FILTER_VALIDATE_INT) ?: 0;
$tanlanganDars = null;
foreach ($darslar as $dars) {
    if ((int) $dars['id'] === $tanlanganDarsId) {
        $tanlanganDars = $dars;
        break;
    }
}
if (!$tanlanganDars && $darslar) {
    $tanlanganDars = $darslar[0];
}

$mazmunHtml = '';
$materiallar = [];
$youtubeId = '';
$videoFaylBormi = false;
if ($tanlanganDars) {
    $mazmunIldizi = realpath(__DIR__ . '/../materiallar/kurs_mavzulari');
    $mazmunNomi = basename((string) ($tanlanganDars['mazmun_fayli'] ?? ''));
    if ($mazmunIldizi && $mazmunNomi !== '') {
        $faylYoli = realpath($mazmunIldizi . DIRECTORY_SEPARATOR . $mazmunNomi);
        if ($faylYoli && str_starts_with($faylYoli, $mazmunIldizi . DIRECTORY_SEPARATOR) && is_file($faylYoli)) {
            $mazmunHtml = file_get_contents($faylYoli) ?: '';
        }
    }
    $videoManzili = (string) ($tanlanganDars['video_manzili'] ?? '');
    if (preg_match('~^fayl:([a-f0-9]{48}\.(?:mp4|webm|ogv))$~', $videoManzili)) {
        $videoFaylBormi = true;
    } else {
        $videoQismlari = parse_url(trim($videoManzili));
        $host = strtolower((string) ($videoQismlari['host'] ?? ''));
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
            parse_str((string) ($videoQismlari['query'] ?? ''), $videoParametrlari);
            $youtubeId = (string) ($videoParametrlari['v'] ?? '');
            if ($host === 'youtu.be') {
                $youtubeId = trim((string) ($videoQismlari['path'] ?? ''), '/');
            }
            if ($youtubeId === '' && preg_match('~^/embed/([A-Za-z0-9_-]{11})~', (string) ($videoQismlari['path'] ?? ''), $moslik)) {
                $youtubeId = $moslik[1];
            }
            if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $youtubeId)) {
                $youtubeId = '';
            }
        }
    }
    $materialSorovi = $pdo->prepare(
        'SELECT id, asl_fayl_nomi FROM dars_materiallari WHERE dars_id = :lesson_id ORDER BY id DESC'
    );
    $materialSorovi->execute(['lesson_id' => (int) $tanlanganDars['id']]);
    $materiallar = $materialSorovi->fetchAll();
}

function kursKorishEscape(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Talaba ko‘rinishida — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"><style>.lesson-content img,.lesson-content video{max-width:100%;height:auto}.lesson-content{overflow-wrap:anywhere}</style></head>
<body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="kurslar.php">Bilim Yo‘li · O‘qituvchi</a><div class="d-flex gap-2"><a class="btn btn-light btn-sm" href="yangiliklar.php?kurs_id=<?= (int) $kurs['id'] ?>">Yangilik qo‘shish</a><a class="btn btn-outline-light btn-sm" href="kurslar.php">Kurslarim</a></div></div></nav>
<main class="container py-4"><div class="alert alert-info"><strong>Talaba ko‘rinishi.</strong> Darslar, testlar va vazifalar ko‘rsatiladi; bu sahifada test yoki vazifa topshirilmaydi.</div>
<section class="card shadow-sm mb-4"><div class="card-body p-4"><span class="badge text-bg-primary mb-2"><?= kursKorishEscape((string) ($kurs['toifa'] ?? 'Kurs')) ?></span><h1 class="fw-bold"><?= kursKorishEscape($kurs['nomi']) ?></h1><p class="text-secondary mb-2"><?= nl2br(kursKorishEscape((string) $kurs['tavsif'])) ?></p><p class="small text-secondary mb-0">Kurs muallifi: <?= kursKorishEscape($kurs['egasi_ismi'] . ' ' . $kurs['egasi_familiyasi']) ?> · Holati: <?= kursKorishEscape($kurs['holat']) ?></p></div></section>
<?php if ($yangiliklar): ?><section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h4 fw-bold">Kurs yangiliklari</h2><?php foreach ($yangiliklar as $yangilik): ?><article class="border-top py-3"><h3 class="h6 fw-bold"><?= kursKorishEscape($yangilik['sarlavha']) ?></h3><p class="mb-1"><?= nl2br(kursKorishEscape($yangilik['matn'])) ?></p><small class="text-secondary"><?= kursKorishEscape($yangilik['ism'] . ' ' . $yangilik['familiya']) ?> · <?= kursKorishEscape(date('d.m.Y H:i', strtotime($yangilik['yaratilgan_vaqt']))) ?></small></article><?php endforeach; ?></div></section><?php endif; ?>
<div class="row g-4"><aside class="col-lg-4"><section class="card shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Darslar</h2><?php if (!$darslar): ?><p class="text-secondary mb-0">Sizga tegishli e’lon qilingan dars topilmadi.</p><?php else: ?><div class="list-group"><?php foreach ($darslar as $dars): ?><a class="list-group-item list-group-item-action <?= $tanlanganDars && (int) $tanlanganDars['id'] === (int) $dars['id'] ? 'active' : '' ?>" href="kurs-korish.php?kurs_id=<?= (int) $kurs['id'] ?>&amp;dars_id=<?= (int) $dars['id'] ?>"><span class="badge text-bg-secondary me-2"><?= (int) $dars['tartib_raqami'] ?></span><?= kursKorishEscape($dars['nomi']) ?></a><?php endforeach; ?></div><?php endif; ?></div></section></aside>
<div class="col-lg-8"><?php if ($tanlanganDars): ?><article class="card shadow-sm mb-4"><div class="card-body p-4"><p class="text-primary fw-semibold mb-1">MAVZU <?= (int) $tanlanganDars['tartib_raqami'] ?></p><h2 class="h3 fw-bold"><?= kursKorishEscape($tanlanganDars['nomi']) ?></h2><?php if ($tanlanganDars['tavsif']): ?><p class="text-secondary"><?= kursKorishEscape($tanlanganDars['tavsif']) ?></p><?php endif; ?>
<?php if ($youtubeId !== ''): ?><div class="ratio ratio-16x9 mb-3"><iframe src="https://www.youtube-nocookie.com/embed/<?= kursKorishEscape($youtubeId) ?>" title="<?= kursKorishEscape($tanlanganDars['nomi']) ?>" allowfullscreen loading="lazy"></iframe></div><?php elseif ($videoFaylBormi): ?><video class="w-100 rounded mb-3" controls preload="metadata" src="../video-oqish.php?dars_id=<?= (int) $tanlanganDars['id'] ?>"></video><?php endif; ?>
<?php if ($mazmunHtml !== ''): ?><div class="lesson-content border-top pt-3"><?= $mazmunHtml ?></div><?php endif; ?>
<?php if ($materiallar): ?><h3 class="h5 mt-4">Dars materiallari</h3><ul><?php foreach ($materiallar as $material): ?><li><a href="../material-yuklab-ol.php?id=<?= (int) $material['id'] ?>"><?= kursKorishEscape($material['asl_fayl_nomi']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
</div></article><?php else: ?><div class="alert alert-secondary">Kursda ko‘rsatish uchun dars yo‘q.</div><?php endif; ?>
<?php if ($tanlanganDars): ?><section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h5 fw-bold">Mavzu testi</h2><?php $testlar = $testlarByDars[(int) $tanlanganDars['id']] ?? []; if (!$testlar): ?><p class="text-secondary mb-0">Bu darsga test biriktirilmagan.</p><?php else: ?><?php foreach ($testlar as $test): ?><p class="mb-1"><?= kursKorishEscape($test['nomi']) ?> · <?= (int) $test['savollar_soni'] ?> savol · O‘tish talabi: 90%</p><?php endforeach; ?><p class="small text-secondary mb-0">Talaba oldingi mavzulardagi savollar bilan aralash testni bajaradi.</p><?php endif; ?></div></section><?php endif; ?>
<?php if ($tanlanganDars): ?><section class="card shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Mavzu vazifalari</h2><?php $vazifalar = $vazifalarByDars[(int) $tanlanganDars['id']] ?? []; if (!$vazifalar): ?><p class="text-secondary mb-0">Bu mavzu uchun vazifa yo‘q.</p><?php else: ?><div class="d-grid gap-3"><?php foreach ($vazifalar as $vazifa): ?><article class="border rounded p-3"><div class="d-flex justify-content-between gap-2"><h3 class="h6 fw-bold"><?= kursKorishEscape($vazifa['nomi']) ?></h3><?php if ((int) $vazifa['majburiy'] === 1): ?><span class="badge text-bg-danger">Majburiy loyiha</span><?php endif; ?></div><p class="mb-1"><?= nl2br(kursKorishEscape($vazifa['topshiriq_matni'])) ?></p><small class="text-secondary">Eng yuqori ball: <?= kursKorishEscape((string) $vazifa['maksimal_ball']) ?></small></article><?php endforeach; ?></div><?php endif; ?></div></section><?php endif; ?>
</div></div>
<?php if ($umumiyVazifalar): ?><section class="card shadow-sm mt-4"><div class="card-body"><h2 class="h5 fw-bold">Kurs yakunidagi loyihalar</h2><?php foreach ($umumiyVazifalar as $vazifa): ?><article class="border-top py-3"><h3 class="h6 fw-bold"><?= kursKorishEscape($vazifa['nomi']) ?></h3><p class="mb-0"><?= nl2br(kursKorishEscape($vazifa['topshiriq_matni'])) ?></p></article><?php endforeach; ?></div></section><?php endif; ?>
</main></body></html>
