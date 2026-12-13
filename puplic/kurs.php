<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 79–80 va 106–124-betlar —
// kurs ma’lumotini PDO orqali olish va POST formani tekshirish.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: kurslar.php');
    exit;
}

$kursSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, u.ism, u.familiya
     FROM kurslar c
     INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
     WHERE c.id = :course_id AND c.holat = 'approved'
     LIMIT 1"
);
$kursSorovi->execute(['course_id' => $id]);
$kurs = $kursSorovi->fetch();
if (!$kurs) {
    http_response_code(404);
    exit('Kurs topilmadi yoki hali tasdiqlanmagan.');
}

$darsSorovi = $pdo->prepare(
    "SELECT id, nomi, tavsif, tartib_raqami
     FROM darslar
     WHERE kurs_id = :course_id AND holat = 'published'
     ORDER BY tartib_raqami, id"
);
$darsSorovi->execute(['course_id' => $id]);
$darslar = $darsSorovi->fetchAll();

$statSorovi = $pdo->prepare(
    "SELECT COUNT(DISTINCT t.id) AS testlar_soni,
            COUNT(DISTINCT q.id) AS savollar_soni
     FROM testlar t
     LEFT JOIN test_savollari q ON q.sinov_id = t.id
     WHERE t.kurs_id = :course_id
       AND t.holat = 'published'
       AND t.dars_id IS NOT NULL"
);
$statSorovi->execute(['course_id' => $id]);
$statistika = $statSorovi->fetch() ?: ['testlar_soni' => 0, 'savollar_soni' => 0];

$loyihaSorovi = $pdo->prepare(
    "SELECT id, nomi, topshiriq_matni
     FROM vazifalar
     WHERE kurs_id = :course_id AND majburiy = 1
     ORDER BY id"
);
$loyihaSorovi->execute(['course_id' => $id]);
$loyihalar = $loyihaSorovi->fetchAll();

$talaba = isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'student';
$yozilgan = false;
$arizaKutilmoqda = false;
$xabar = '';
if ($talaba) {
    $yozilganSorovi = $pdo->prepare(
        "SELECT id, holat FROM kursga_yozilishlar
         WHERE talaba_id = :student_id AND kurs_id = :course_id
         LIMIT 1"
    );
    $yozilganSorovi->execute(['student_id' => (int) $_SESSION['user_id'], 'course_id' => $id]);
    $yozilish = $yozilganSorovi->fetch();
    $yozilgan = $yozilish && in_array($yozilish['holat'], ['active', 'completed'], true);
    $arizaKutilmoqda = $yozilish && $yozilish['holat'] === 'pending';
}

$xatolar = [];
if (isset($_GET['sorov_yuborildi'])) {
    $xabar = 'Kursga yozilish so‘rovi yuborildi. Administrator tasdiqlagach, kurs ochiladi.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$talaba) {
        header('Location: auth/login.php');
        exit;
    }
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xatolar[] = 'So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.';
    } elseif ((float) $kurs['narx'] > 0) {
        $xatolar[] = 'Bu pulli kurs. Xarid uchun to‘lov sahifasiga o‘ting.';
    } elseif (!$yozilgan && !$arizaKutilmoqda) {
        $yozuvSorovi = $pdo->prepare(
            "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, holat)
             VALUES (:student_id, :course_id, 'pending')
             ON DUPLICATE KEY UPDATE holat = IF(holat = 'cancelled', 'pending', holat)"
        );
        $yozuvSorovi->execute(['student_id' => (int) $_SESSION['user_id'], 'course_id' => $id]);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: kurs.php?id=' . $id . '&sorov_yuborildi=1');
        exit;
    }
}

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 31–32-betlar — htmlspecialchars() bilan xavfsiz chiqarish.
function kursSahifaXavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= kursSahifaXavfsiz($kurs['nomi']) ?> — Quvonch_MadDevOP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fc; color: #17213a; }
        .kurs-hero { color: white; border-radius: 1.5rem; overflow: hidden; background: radial-gradient(circle at 90% 15%, #627ff0 0, transparent 35%), linear-gradient(120deg, #101b38, #243f9d 70%, #3175ed); }
        .kurs-hero .text-white-50 { color: rgba(255, 255, 255, .88) !important; }
        .kurs-hero-art { width: min(100%, 450px); height: auto; filter: drop-shadow(0 18px 35px #08132c66); }
        .kurs-stat { min-height: 100%; border: 1px solid #e7ebf4; border-radius: 1rem; background: white; }
        .kurs-stat strong { display: block; font-size: 1.6rem; }
        .loyiha-belgi { width: 3rem; height: 3rem; display: grid; place-items: center; border-radius: .85rem; color: white; background: linear-gradient(135deg, #315de9, #7c4ee8); font-weight: 800; }
        .lesson-list { max-height: 680px; overflow: auto; }
        .brand-label { letter-spacing: .08em; text-transform: uppercase; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom">
    <div class="container"><a class="navbar-brand fw-bold text-primary" href="index.html">Bilim Yo‘li</a>
        <div class="navbar-nav ms-auto"><a class="nav-link" href="kurslar.php">Kurslar</a><a class="nav-link" href="auth/login.php">Kirish</a></div>
    </div>
</nav>
<main class="container py-4 py-lg-5">
    <section class="kurs-hero p-4 p-lg-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="brand-label fw-bold mb-2">Quvonch_MadDevOP taqdim etadi</p>
                <span class="badge rounded-pill text-bg-light text-primary mb-3"><?= kursSahifaXavfsiz((string) ($kurs['toifa'] ?: 'Kurs')) ?></span>
                <h1 class="display-5 fw-bold mb-3"><?= kursSahifaXavfsiz($kurs['nomi']) ?></h1>
                <p class="lead text-white-50 mb-4"><?= kursSahifaXavfsiz($kurs['tavsif']) ?></p>
                <p class="mb-0">O‘qituvchi: <strong><?= kursSahifaXavfsiz($kurs['ism'] . ' ' . $kurs['familiya']) ?></strong></p>
            </div>
            <div class="col-lg-5 text-center">
                <img class="kurs-hero-art" src="assets/quvonch-maddevop-kurs.svg" alt="Quvonch_MadDevOP kurs belgisi">
            </div>
        </div>
    </section>

    <section class="row row-cols-2 row-cols-lg-4 g-3 mb-4" aria-label="Kurs statistikasi">
        <div class="col"><div class="kurs-stat p-3"><strong><?= count($darslar) ?></strong><span class="text-secondary">mavzu</span></div></div>
        <div class="col"><div class="kurs-stat p-3"><strong><?=(int) $statistika['testlar_soni']?></strong><span class="text-secondary">mavzu testi</span></div></div>
        <div class="col"><div class="kurs-stat p-3"><strong><?= count($loyihalar) ?></strong><span class="text-secondary">majburiy loyiha</span></div></div>
        <div class="col"><div class="kurs-stat p-3"><strong><?=(int) $statistika['savollar_soni']?></strong><span class="text-secondary">test savoli</span></div></div>
    </section>

    <div class="row g-4">
        <section class="col-lg-8">
            <article class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div><p class="text-primary fw-bold mb-1">KURS MAZMUNI</p><h2 class="h3 fw-bold">37 mavzu ketma-ketligi</h2></div>
                        <?php if ($yozilgan): ?><a class="btn btn-primary flex-shrink-0" href="talaba/darslar.php?kurs_id=<?=(int)$id?>">Kursga o‘tish</a><?php endif; ?>
                    </div>
                    <div class="lesson-list list-group list-group-flush mt-3">
                        <?php foreach ($darslar as $dars): ?>
                            <div class="list-group-item d-flex align-items-start gap-3 py-3">
                                <span class="badge rounded-pill text-bg-primary mt-1"><?= (int) $dars['tartib_raqami'] ?></span>
                                <div><strong><?= kursSahifaXavfsiz($dars['nomi']) ?></strong><?php if (!empty($dars['tavsif'])): ?><div class="small text-secondary mt-1"><?= kursSahifaXavfsiz($dars['tavsif']) ?></div><?php endif; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>

            <article class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <p class="text-primary fw-bold mb-1">YAKUNIY AMALIY ISHLAR</p>
                    <h2 class="h3 fw-bold">Bajarilishi majburiy 4 loyiha</h2>
                    <div class="row row-cols-1 row-cols-md-2 g-3 mt-1">
                        <?php foreach ($loyihalar as $raqam => $loyiha): ?>
                            <div class="col"><article class="h-100 border rounded-4 p-3 bg-white">
                                <div class="d-flex align-items-center gap-3 mb-2"><span class="loyiha-belgi"><?= $raqam + 1 ?></span><h3 class="h5 fw-bold mb-0"><?= kursSahifaXavfsiz($loyiha['nomi']) ?></h3></div>
                                <p class="small text-secondary mb-0"><?= kursSahifaXavfsiz(mb_strimwidth((string) $loyiha['topshiriq_matni'], 0, 220, '…', 'UTF-8')) ?></p>
                            </article></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>
        </section>

        <aside class="col-lg-4">
            <section class="card border-0 shadow-sm sticky-lg-top" style="top:1rem">
                <div class="card-body p-4">
                    <p class="text-secondary mb-1">Kurs narxi</p>
                    <p class="display-6 fw-bold"><?= (float) $kurs['narx'] > 0 ? number_format((float) $kurs['narx'], 0, ',', ' ') . ' so‘m' : 'Bepul' ?></p>
                    <ul class="list-unstyled text-secondary small">
                        <li class="mb-2">✓ Har mavzuda kitobdan olingan dars mazmuni</li>
                        <li class="mb-2">✓ Har mavzudan keyin 10 savolli aralash test</li>
                        <li class="mb-2">✓ Keyingi mavzuga o‘tish uchun kamida 90%</li>
                        <li>✓ Yakuniy 4 ta majburiy loyiha</li>
                    </ul>
                    <?php if ($xabar): ?><div class="alert alert-success"><?= kursSahifaXavfsiz($xabar) ?></div><?php endif; ?>
                    <?php foreach ($xatolar as $xato): ?><div class="alert alert-danger"><?= kursSahifaXavfsiz($xato) ?></div><?php endforeach; ?>
                    <?php if ($yozilgan): ?>
                        <a class="btn btn-success btn-lg w-100" href="talaba/darslar.php?kurs_id=<?=(int)$id?>">Kursga o‘tish</a>
                    <?php elseif ($arizaKutilmoqda): ?>
                        <button class="btn btn-warning btn-lg w-100" type="button" disabled>Administrator tasdig‘ini kutmoqda</button>
                    <?php elseif ($talaba && (float) $kurs['narx'] === 0.0): ?>
                        <form method="post"><input type="hidden" name="csrf_token" value="<?= kursSahifaXavfsiz((string) $_SESSION['csrf_token']) ?>"><button class="btn btn-primary btn-lg w-100" type="submit">Kursga yozilish uchun so‘rov yuborish</button></form>
                    <?php elseif ($talaba): ?>
                        <a class="btn btn-primary btn-lg w-100" href="tolov/boshlash.php?kurs_id=<?=(int)$id?>">Kursni sotib olish</a>
                    <?php else: ?>
                        <a class="btn btn-primary btn-lg w-100" href="auth/login.php">Kirish va kursga yozilish</a>
                    <?php endif; ?>
                    <p class="text-center text-secondary small mt-3 mb-0">Brend: Quvonch_MadDevOP</p>
                </div>
            </section>
        </aside>
    </div>
</main>
</body>
</html>
