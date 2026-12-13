<?php
declare(strict_types=1);
session_start();

// Talaba kabinetiga faqat tizimga kirgan talaba kira oladi.
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';

// Bu so‘rov loyiha bazasidagi enrollments, courses va users jadvallarini bog‘laydi.
// Kitobda tayyor EduTalim bazasi berilmagan; bog‘lanish platforma jadval tuzilmasiga mos yozildi.
$kursSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi, c.toifa, c.narx, c.tavsif,
            e.holat AS enrollment_status, e.yozilgan_vaqt,
            COALESCE(t.ism, u.ism) AS teacher_first_name,
            COALESCE(t.familiya, u.familiya) AS teacher_last_name,
            (SELECT COUNT(*) FROM kurs_yangiliklari n
             WHERE n.kurs_id = c.id AND n.holat = 'published'
               AND (n.oqituvchi_id = c.oqituvchi_id OR n.oqituvchi_id = e.oqituvchi_id)) AS news_count
     FROM kursga_yozilishlar e
     INNER JOIN kurslar c ON c.id = e.kurs_id
     INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
     LEFT JOIN foydalanuvchilar t ON t.id = e.oqituvchi_id
     WHERE e.talaba_id = :student_id
       AND e.holat IN ('active', 'completed')
       AND c.holat = 'approved'
     ORDER BY e.yozilgan_vaqt DESC"
);
$kursSorovi->execute(['student_id' => (int) $_SESSION['user_id']]);
$kurslar = $kursSorovi->fetchAll();
$sorovSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi, c.narx, c.toifa, e.yozilgan_vaqt
     FROM kursga_yozilishlar e INNER JOIN kurslar c ON c.id = e.kurs_id
     WHERE e.talaba_id = :student_id AND e.holat = 'pending'
     ORDER BY e.yozilgan_vaqt DESC"
);
$sorovSorovi->execute(['student_id' => (int) $_SESSION['user_id']]);
$kutilayotganSorovlar = $sorovSorovi->fetchAll();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$talabaIsmi = xavfsiz((string) ($_SESSION['user_name'] ?? 'Talaba'));
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mening ta’limim — Bilim Yo‘li</title>

    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap faylini ulash. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
          crossorigin="anonymous">
</head>
<body class="bg-light">
    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — Bootstrap navigatsiyasi. -->
    <header class="bg-white border-bottom">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <a class="navbar-brand fw-bold text-primary" href="../index.html">Bilim Yo‘li</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                        data-bs-target="#talabaMenyu" aria-controls="talabaMenyu"
                        aria-expanded="false" aria-label="Menyuni ochish">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="talabaMenyu">
                    <ul class="navbar-nav me-auto ms-lg-4">
                        <li class="nav-item"><a class="nav-link active" href="index.php">Mening ta’limim</a></li>
                        <li class="nav-item"><a class="nav-link" href="darslar.php">Darslar</a></li>
                        <li class="nav-item"><a class="nav-link" href="vazifalar.php">Vazifalar</a></li>
                        <li class="nav-item"><a class="nav-link" href="../auth/oqituvchi-arizasi.php">O‘qituvchi bo‘lish</a></li>
                        <li class="nav-item"><a class="nav-link" href="onlayn-darslar.php">Onlayn darslar</a></li>
                        <li class="nav-item"><a class="nav-link" href="testlar.php">Testlar</a></li>
                        <li class="nav-item"><a class="nav-link" href="duel.php">Duel</a></li>
                        <li class="nav-item"><a class="nav-link" href="reyting.php">Reyting</a></li>
                        <li class="nav-item"><a class="nav-link" href="profil.php">Mening profilim</a></li>
                    </ul>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-secondary small"><?= $talabaIsmi ?></span>
                        <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="container py-5">
        <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 318–320-betlar — Bootstrap konteyneri va sarlavha. -->
        <div class="mb-4">
            <p class="text-primary fw-bold mb-1">TALABA KABINETI</p>
            <h1 class="fw-bold">Xush kelibsiz, <?= $talabaIsmi ?>!</h1>
            <p class="text-secondary">Siz yozilgan kurslar shu sahifada ko‘rinadi.</p>
        </div>

        <section aria-labelledby="kurslarSarlavhasi">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 fw-bold mb-0" id="kurslarSarlavhasi">Mening kurslarim</h2>
                <a class="btn btn-outline-primary" href="../kurslar.php">Kurslarni ko‘rish</a>
            </div>

            <?php if ($kurslar): ?>
                <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — Bootstrap kartochkalari. -->
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                    <?php foreach ($kurslar as $kurs): ?>
                        <div class="col">
                            <article class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <span class="badge text-bg-primary mb-3"><?= xavfsiz($kurs['toifa']) ?></span>
                                    <h3 class="h5 fw-bold"><?= xavfsiz($kurs['nomi']) ?></h3>
                                    <p class="text-secondary mb-2">
                                        O‘qituvchi: <?= xavfsiz($kurs['teacher_first_name'] . ' ' . $kurs['teacher_last_name']) ?>
                                    </p>
                                    <p class="small text-secondary">
                                        <?= xavfsiz(mb_strimwidth(strip_tags($kurs['tavsif'] ?? ''), 0, 150, '…', 'UTF-8')) ?>
                                    </p>
                                    <span class="badge <?= $kurs['enrollment_status'] === 'completed' ? 'text-bg-success' : 'text-bg-info' ?>">
                                        <?= $kurs['enrollment_status'] === 'completed' ? 'Yakunlangan' : 'O‘qilmoqda' ?>
                                    </span>
                                    <a class="btn btn-primary w-100 mt-3" href="darslar.php?kurs_id=<?= (int) $kurs['id'] ?>">
                                        Kursni davom ettirish
                                    </a>
                                    <a class="btn btn-outline-primary w-100 mt-2" href="yangiliklar.php?kurs_id=<?= (int) $kurs['id'] ?>">
                                        Kurs yangiliklari (<?= (int) $kurs['news_count'] ?>)
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h5 fw-bold">Siz hali kursga yozilmagansiz</h3>
                        <p class="text-secondary mb-3">Kurslar katalogidan kerakli kursni tanlab, unga yozilganingizdan keyin u shu yerda chiqadi.</p>
                        <a class="btn btn-primary" href="../kurslar.php">Kurslar katalogini ochish</a>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($kutilayotganSorovlar): ?>
            <section class="mt-5" aria-labelledby="sorovlarSarlavhasi">
                <h2 class="h4 fw-bold mb-3" id="sorovlarSarlavhasi">Tasdiqlanishi kutilayotgan kurs so‘rovlari</h2>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <?php foreach ($kutilayotganSorovlar as $sorov): ?>
                        <div class="col"><article class="card h-100"><div class="card-body">
                            <h3 class="h5 fw-bold"><?= xavfsiz($sorov['nomi']) ?></h3>
                            <p class="text-secondary mb-0">Administrator so‘rovingizni ko‘rib chiqmoqda.</p>
                        </div></article></div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 302-bet — sahifa pastki qismi. -->
    <footer class="bg-dark text-white py-4 mt-4">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="fw-bold">Bilim Yo‘li</span>
            <span>© 2026 Bilim Yo‘li</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
            crossorigin="anonymous"></script>
</body>
</html>
