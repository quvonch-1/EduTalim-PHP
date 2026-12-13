<?php
declare(strict_types=1);
session_start();

// Darslar sahifasiga faqat tizimga kirgan talaba kira oladi.
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/mavzu-test-huquqi.php';

// Talaba faqat o‘zi yozilgan va tasdiqlangan kursni ko‘rishi mumkin.
// Bu so‘rov loyiha bazasi uchun tuzilgan; kitobda tayyor EduTalim bazasi yo‘q.
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT) ?: 0;
$sql = "SELECT c.id, c.oqituvchi_id AS kurs_egasi_id, c.nomi, c.toifa, c.tavsif,
               e.oqituvchi_id AS biriktirilgan_oqituvchi_id,
               COALESCE(t.ism, u.ism) AS teacher_first_name,
               COALESCE(t.familiya, u.familiya) AS teacher_last_name
        FROM kursga_yozilishlar e
        INNER JOIN kurslar c ON c.id = e.kurs_id
        INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
        LEFT JOIN foydalanuvchilar t ON t.id = e.oqituvchi_id
        WHERE e.talaba_id = :student_id
          AND e.holat IN ('active', 'completed')
          AND c.holat = 'approved'";
$parametrlar = ['student_id' => (int) $_SESSION['user_id']];
if ($kursId > 0) {
    $sql .= ' AND c.id = :kurs_id';
    $parametrlar['kurs_id'] = $kursId;
}
$sql .= ' ORDER BY e.yozilgan_vaqt DESC LIMIT 1';
$kursSorovi = $pdo->prepare($sql);
$kursSorovi->execute($parametrlar);
$kurs = $kursSorovi->fetch();

$darslar = [];
$darsProgressi = [];
$tanlanganDars = null;
$materiallar = [];
$mavzuTestlari = [];
$mavzuVazifalari = [];
$mazmunHtml = '';
$qulflanganTanlov = false;
if ($kurs) {
    // Faqat o‘qituvchi e’lon qilgan darslar talabaga ko‘rsatiladi.
    $darsSorovi = $pdo->prepare(
        "SELECT id, nomi, tavsif, video_manzili, mazmun_fayli, tartib_raqami
         FROM darslar
        WHERE kurs_id = :course_id AND holat = 'published'
          AND (oqituvchi_id = :course_owner_id OR oqituvchi_id = :assigned_teacher_id)
         ORDER BY tartib_raqami ASC, id ASC"
    );
    $darsSorovi->execute([
        'course_id' => (int) $kurs['id'],
        'course_owner_id' => (int) $kurs['kurs_egasi_id'],
        'assigned_teacher_id' => (int) ($kurs['biriktirilgan_oqituvchi_id'] ?? 0),
    ]);
    $darslar = $darsSorovi->fetchAll();
    $darsProgressi = talabaKursMavzuProgress($pdo, (int) $_SESSION['user_id'], (int) $kurs['id']);
    $testlarSoni = 0;
    foreach ($darsProgressi as $holat) {
        if ($holat['test'] !== null) {
            $testlarSoni++;
        }
    }
    $loyihaSorovi = $pdo->prepare('SELECT COUNT(*) FROM vazifalar WHERE kurs_id = :course_id AND majburiy = 1');
    $loyihaSorovi->execute(['course_id' => (int) $kurs['id']]);
    $majburiyLoyihalarSoni = (int) $loyihaSorovi->fetchColumn();

    $darsId = filter_input(INPUT_GET, 'dars_id', FILTER_VALIDATE_INT) ?: 0;
    foreach ($darslar as $dars) {
        $holat = $darsProgressi[(int) $dars['id']] ?? null;
        if ((int) $dars['id'] === $darsId) {
            if ($holat && $holat['ochiq']) {
                $tanlanganDars = $dars;
            } else {
                $qulflanganTanlov = true;
            }
        }
    }
    if (!$tanlanganDars && $darslar) {
        foreach ($darslar as $dars) {
            if (($darsProgressi[(int) $dars['id']]['ochiq'] ?? false) === true) {
                $tanlanganDars = $dars;
            }
        }
        $tanlanganDars ??= $darslar[0];
    }

    if ($tanlanganDars) {
        // Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 19–22 va 106–124-betlar —
        // serverdagi fayl manzilidan dars mazmunini olish va sahifaga chiqarish.
        $mazmunIldizi = realpath(__DIR__ . '/../materiallar/kurs_mavzulari');
        $mazmunNomi = basename((string) ($tanlanganDars['mazmun_fayli'] ?? ''));
        if ($mazmunIldizi && $mazmunNomi !== '') {
            $faylYoli = realpath($mazmunIldizi . DIRECTORY_SEPARATOR . $mazmunNomi);
            if ($faylYoli && str_starts_with($faylYoli, $mazmunIldizi . DIRECTORY_SEPARATOR) && is_file($faylYoli)) {
                $mazmunHtml = file_get_contents($faylYoli) ?: '';
            }
        }

        // Materiallar faqat tanlangan, e’lon qilingan dars bo‘yicha olinadi.
        $materialSorovi = $pdo->prepare(
            'SELECT id, asl_fayl_nomi, yuklangan_vaqt
             FROM dars_materiallari
             WHERE dars_id = :lesson_id
             ORDER BY yuklangan_vaqt DESC, id DESC'
        );
        $materialSorovi->execute(['lesson_id' => (int) $tanlanganDars['id']]);
        $materiallar = $materialSorovi->fetchAll();

        $tanlanganProgress = $darsProgressi[(int) $tanlanganDars['id']] ?? null;
        if ($tanlanganProgress && $tanlanganProgress['test']) {
            $mavzuTestlari = [$tanlanganProgress['test']];
        }

        $vazifaSorovi = $pdo->prepare(
            'SELECT id, nomi, majburiy FROM vazifalar
             WHERE dars_id = :lesson_id
               AND (oqituvchi_id = :course_owner_id OR oqituvchi_id = :assigned_teacher_id OR majburiy = 1)
             ORDER BY majburiy DESC, id'
        );
        $vazifaSorovi->execute([
            'lesson_id' => (int) $tanlanganDars['id'],
            'course_owner_id' => (int) $kurs['kurs_egasi_id'],
            'assigned_teacher_id' => (int) ($kurs['biriktirilgan_oqituvchi_id'] ?? 0),
        ]);
        $mavzuVazifalari = $vazifaSorovi->fetchAll();
    }
}

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$youtubeId = '';
$videoFaylNomi = '';
if ($tanlanganDars && !empty($tanlanganDars['video_manzili'])) {
    if (preg_match('~^fayl:([a-f0-9]{48}\.(?:mp4|webm|ogv))$~', $tanlanganDars['video_manzili'], $videoMoslik)) {
        $videoFaylNomi = $videoMoslik[1];
    }
    $videoQismlari = $videoFaylNomi === '' ? parse_url(trim($tanlanganDars['video_manzili'])) : [];
    $host = strtolower($videoQismlari['host'] ?? '');
    if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
        parse_str($videoQismlari['query'] ?? '', $videoParametrlar);
        $youtubeId = $videoParametrlar['v'] ?? '';
        if (!$youtubeId && preg_match('~^/embed/([A-Za-z0-9_-]{11})~', $videoQismlari['path'] ?? '', $moslik)) {
            $youtubeId = $moslik[1];
        }
    } elseif (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
        $youtubeId = trim($videoQismlari['path'] ?? '', '/');
    }
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $youtubeId)) {
        $youtubeId = '';
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Darslar va materiallar — Bilim Yo‘li</title>
    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap faylini ulash. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
          crossorigin="anonymous">
    <style>
        .course-lesson-content { overflow-wrap: anywhere; line-height: 1.75; }
        .course-lesson-content img { max-width: 100%; height: auto; }
        .course-lesson-content figure { margin: 1.25rem 0; text-align: center; }
        .course-lesson-content pre { overflow-x: auto; padding: 1rem; border-radius: .6rem; background: #101b38; color: #edf4ff; }
        .course-lesson-content table { display: block; max-width: 100%; overflow-x: auto; }
        .course-lesson-content h2, .course-lesson-content h3 { margin-top: 1.4rem; }
    </style>
</head>
<body class="bg-light">
    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya menyusi. -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li</a>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a class="nav-link" href="index.php">Mening ta’limim</a>
                <a class="nav-link" href="vazifalar.php">Vazifalar</a>
                <a class="nav-link" href="onlayn-darslar.php">Onlayn darslar</a>
                <a class="nav-link" href="testlar.php">Testlar</a>
                <a class="nav-link" href="profil.php">Profilim</a>
                <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if (!empty($_GET['yozildi'])): ?>
            <div class="alert alert-success" role="status">Kursga muvaffaqiyatli yozildingiz. Birinchi darsdan boshlang.</div>
        <?php endif; ?>
        <?php if ($qulflanganTanlov): ?>
            <div class="alert alert-warning" role="alert">Bu mavzu qulflangan. Keyingi mavzuni ochish uchun avvalgi mavzu testidan kamida 90% oling.</div>
        <?php endif; ?>
        <?php if (!$kurs): ?>
            <section class="card shadow-sm"><div class="card-body p-4">
                <h1 class="h3 fw-bold">Siz yozilgan kurs topilmadi</h1>
                <p class="text-secondary">Darslarni ko‘rish uchun avval kursga yoziling.</p>
                <a class="btn btn-primary" href="../kurslar.php">Kurslar katalogiga o‘tish</a>
            </div></section>
        <?php else: ?>
            <section class="card border-0 shadow-sm mb-4 overflow-hidden">
                <div class="card-body p-4 p-lg-5 text-white" style="background:radial-gradient(circle at 90% 10%,#617ef0 0,transparent 35%),linear-gradient(115deg,#101b38,#2849ad 70%,#3574ee)">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <p class="small fw-bold text-uppercase mb-2" style="letter-spacing:.08em">Quvonch_MadDevOP kursi</p>
                            <h1 class="display-6 fw-bold mb-2"><?= xavfsiz($kurs['nomi']) ?></h1>
                            <p class="text-white-50 mb-3"><?= xavfsiz($kurs['tavsif'] ?? '') ?></p>
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge rounded-pill text-bg-light text-primary"><?= count($darslar) ?> mavzu</span>
                                <span class="badge rounded-pill text-bg-light text-primary"><?= $testlarSoni ?> test</span>
                                <span class="badge rounded-pill text-bg-light text-primary"><?= $majburiyLoyihalarSoni ?> majburiy loyiha</span>
                                <span class="badge rounded-pill text-bg-light text-primary">O‘tish bali: 90%</span>
                            </div>
                        </div>
                        <div class="col-lg-4 text-center"><img src="../assets/quvonch-maddevop-kurs.svg" alt="Quvonch_MadDevOP kurs belgisi" class="img-fluid" style="max-height:220px"></div>
                    </div>
                </div>
            </section>
            <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 318–320-betlar — sahifa sarlavhasi va konteyneri. -->
            <div class="mb-4">
                <p class="text-primary fw-bold mb-1"><?= xavfsiz($kurs['toifa']) ?></p>
                <p class="small text-secondary">O‘qituvchi: <?= xavfsiz($kurs['teacher_first_name'] . ' ' . $kurs['teacher_last_name']) ?></p>
            </div>

            <div class="row g-4">
                <section class="col-lg-8"><div class="card shadow-sm"><div class="card-body p-4">
                    <?php if (!$tanlanganDars): ?>
                        <div class="alert alert-info mb-0">Bu kursga o‘qituvchi hali dars joylamagan.</div>
                    <?php else: ?>
                        <span class="badge text-bg-primary mb-2"><?= (int) $tanlanganDars['tartib_raqami'] ?>-dars</span>
                        <h2 class="h4 fw-bold"><?= xavfsiz($tanlanganDars['nomi']) ?></h2>
                        <?php if (!empty($tanlanganDars['tavsif'])): ?>
                            <p class="text-secondary"><?= nl2br(xavfsiz($tanlanganDars['tavsif'])) ?></p>
                        <?php endif; ?>
                        <?php if ($youtubeId): ?>
                            <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 75–100-betlar — sahifada video media ko‘rsatish. -->
                            <div class="ratio ratio-16x9 bg-dark rounded overflow-hidden">
                                <iframe src="https://www.youtube-nocookie.com/embed/<?= xavfsiz($youtubeId) ?>"
                                        title="<?= xavfsiz($tanlanganDars['nomi']) ?> videosi" allowfullscreen></iframe>
                            </div>
                        <?php elseif (!empty($tanlanganDars['video_manzili'])): ?>
                            <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 75–100-betlar — video fayl ko‘rsatish. -->
                            <video class="w-100 rounded bg-dark" controls preload="metadata">
                                <source src="<?= $videoFaylNomi !== '' ? '../video-oqish.php?dars_id=' . (int) $tanlanganDars['id'] : xavfsiz($tanlanganDars['video_manzili']) ?>">
                                Brauzeringiz video ko‘rsatishni qo‘llamaydi.
                            </video>
                        <?php else: ?>
                            <?php if ($mazmunHtml === ''): ?><div class="alert alert-secondary mb-0">Bu dars uchun video yoki matnli material hali joylanmagan.</div><?php endif; ?>
                        <?php endif; ?>

                        <?php if ($mazmunHtml !== ''): ?>
                            <article class="course-lesson-content mt-4 p-3 p-md-4 bg-white border rounded-3">
                                <h3 class="h5 fw-bold mb-3">Dars mazmuni</h3>
                                <?= $mazmunHtml ?>
                            </article>
                        <?php endif; ?>

                        <h3 class="h5 fw-bold mt-4">Dars materiallari</h3>
                        <?php if ($materiallar): ?>
                            <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 75–100-betlar — sahifada fayl va havolalardan foydalanish. -->
                            <div class="list-group">
                                <?php foreach ($materiallar as $material): ?>
                                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                       href="../material-yuklab-ol.php?id=<?= (int) $material['id'] ?>">
                                        <span><?= xavfsiz($material['asl_fayl_nomi']) ?></span>
                                        <span class="badge text-bg-primary">Yuklab olish</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-secondary mb-0">Bu dars uchun fayl materiallari hali yuklanmagan.</p>
                        <?php endif; ?>

                        <section class="border-top mt-4 pt-4">
                            <h3 class="h5 fw-bold">Mavzu testi</h3>
                            <p class="text-secondary">Testda joriy va avval o‘tilgan mavzulardan 10 ta savol bor. Keyingi mavzuga o‘tish uchun kamida 9 ta savolga to‘g‘ri javob bering (90%). Testni qayta ishlash mumkin.</p>
                            <?php $joriyHolat = $darsProgressi[(int) $tanlanganDars['id']] ?? null; ?>
                            <?php if ($joriyHolat && $joriyHolat['foiz'] !== null): ?>
                                <div class="alert <?= $joriyHolat['testdan_otdi'] ? 'alert-success' : 'alert-warning' ?> py-2">
                                    Eng yaxshi natijangiz: <strong><?= xavfsiz((string) $joriyHolat['foiz']) ?>%</strong>
                                    <?php if ($joriyHolat['testdan_otdi']): ?> — keyingi mavzu ochiq.<?php else: ?> — 90% olish uchun testni qayta ishlang.<?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($mavzuTestlari): ?>
                                <div class="list-group">
                                    <?php foreach ($mavzuTestlari as $test): ?>
                                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="test-ishlash.php?test_id=<?= (int) $test['id'] ?>">
                                            <span><?= xavfsiz($test['nomi']) ?></span><span class="badge text-bg-primary">Testni boshlash</span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-secondary">Bu mavzu uchun test hali joylanmagan.</p>
                            <?php endif; ?>
                        </section>

                        <section class="border-top mt-4 pt-4">
                            <h3 class="h5 fw-bold">Mavzu topshiriqlari</h3>
                            <?php if ($mavzuVazifalari): ?>
                                <div class="list-group">
                                    <?php foreach ($mavzuVazifalari as $vazifa): ?>
                                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" href="vazifa-topshirish.php?id=<?= (int) $vazifa['id'] ?>">
                                            <span><?= xavfsiz($vazifa['nomi']) ?><?php if ((int) $vazifa['majburiy'] === 1): ?> <span class="badge text-bg-danger">Majburiy</span><?php endif; ?></span>
                                            <span class="badge text-bg-secondary">Topshirish</span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-secondary">Bu mavzu uchun topshiriq hali joylanmagan.</p>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                </div></div></section>

                <aside class="col-lg-4"><div class="card shadow-sm"><div class="card-body">
                    <h2 class="h5 fw-bold">Kurs darslari</h2>
                    <?php if ($darslar): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($darslar as $raqam => $dars): ?>
                                <?php $darsHolati = $darsProgressi[(int) $dars['id']] ?? null; ?>
                                <?php if ($darsHolati && $darsHolati['ochiq']): ?>
                                    <a class="list-group-item list-group-item-action <?= (int) $tanlanganDars['id'] === (int) $dars['id'] ? 'active' : '' ?> d-flex justify-content-between gap-2"
                                       href="darslar.php?kurs_id=<?= (int) $kurs['id'] ?>&amp;dars_id=<?= (int) $dars['id'] ?>">
                                        <span><?= $raqam + 1 ?>. <?= xavfsiz($dars['nomi']) ?></span>
                                        <?php if ($darsHolati['testdan_otdi']): ?><span aria-label="Testdan o‘tilgan">✓</span><?php endif; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="list-group-item d-flex justify-content-between gap-2 text-secondary" aria-disabled="true">
                                        <span><?= $raqam + 1 ?>. <?= xavfsiz($dars['nomi']) ?></span><span class="badge text-bg-secondary">Qulflangan</span>
                                    </span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-secondary">Darslar ro‘yxati hozircha bo‘sh.</p>
                    <?php endif; ?>
                    <a class="btn btn-outline-primary w-100 mt-3" href="vazifalar.php">Vazifalarni ko‘rish</a>
                </div></div></aside>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
