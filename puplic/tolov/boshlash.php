<?php
declare(strict_types=1);
session_start();

// Xarid faqat tizimga kirgan talaba uchun ochiladi.
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
$click = require __DIR__ . '/../../app/config/click.php';
$xabar = '';
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kursId = filter_input(INPUT_POST, 'kurs_id', FILTER_VALIDATE_INT);
}

if (!$kursId || $kursId < 1) {
    $kurslar = $pdo->query(
        "SELECT id, nomi, narx FROM kurslar WHERE holat = 'approved' AND narx > 0 ORDER BY yaratilgan_vaqt DESC"
    )->fetchAll();
    ?>
    <!doctype html>
    <html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kurs tanlash — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body class="bg-light"><main class="container py-5" style="max-width:850px"><h1 class="h3 fw-bold">Sotib olinadigan kursni tanlang</h1><p class="text-secondary">Faqat tasdiqlangan pulli kurslar ko‘rsatiladi.</p>
    <?php if (!$kurslar): ?><div class="alert alert-info">Hozircha sotib olish mumkin bo‘lgan tasdiqlangan kurs yo‘q.</div><?php endif; ?>
    <div class="list-group"><?php foreach ($kurslar as $tanlov): ?><a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="?kurs_id=<?= (int) $tanlov['id'] ?>"><span><?= htmlspecialchars($tanlov['nomi'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><strong><?= number_format((float) $tanlov['narx'], 0, ',', ' ') ?> so‘m</strong></a><?php endforeach; ?></div>
    <a class="btn btn-outline-secondary mt-3" href="../kurslar.php">Kurslarga qaytish</a></main></body></html>
    <?php
    exit;
}

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 106–124-betlar — PHP va MySQL bilan ishlash.
// Aniq kursni parametrli PDO so‘rovi bilan olish shu bilimning EduTalim loyihasiga moslangan ko‘rinishi.
$kursSorovi = $pdo->prepare(
    "SELECT id, nomi, narx FROM kurslar WHERE id = :id AND holat = 'approved' LIMIT 1"
);
$kursSorovi->execute(['id' => $kursId]);
$kurs = $kursSorovi->fetch();
if (!$kurs) {
    http_response_code(404);
    exit('Tasdiqlangan kurs topilmadi.');
}

$yozilgan = $pdo->prepare(
    "SELECT id FROM kursga_yozilishlar WHERE talaba_id = :student_id AND kurs_id = :course_id
     AND holat IN ('active', 'completed') LIMIT 1"
);
$yozilgan->execute(['student_id' => (int) $_SESSION['user_id'], 'course_id' => $kursId]);
if ($yozilgan->fetch()) {
    header('Location: ../talaba/darslar.php?kurs_id=' . $kursId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($token, (string) ($_POST['csrf_token'] ?? ''))) {
        $xabar = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif (($_POST['provayder'] ?? '') !== 'Click') {
        $xabar = 'Hozircha Click orqali to‘lov boshlash tayyorlanmoqda.';
    } elseif (!$click['service_id'] || !$click['merchant_id'] || !$click['secret_key'] || !$click['public_base_url']) {
        $xabar = 'Click kodi qo‘shildi, lekin merchant ma’lumotlari va ochiq sayt manzili hali sozlanmagan. Hozir pul yechilmaydi.';
    } elseif ((float) $kurs['narx'] <= 0) {
        $xabar = 'Bepul kurs uchun to‘lov talab qilinmaydi.';
    } else {
        // Buyurtma summasi kurs narxidan olinadi; brauzerdan yuborilgan summa ishlatilmaydi.
        $pdo->beginTransaction();
        try {
            $avvalgi = $pdo->prepare(
                "SELECT id FROM tolovlar WHERE talaba_id = :student_id AND kurs_id = :course_id
                 AND holat = 'pending' AND tolov_xizmati = 'Click' ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $avvalgi->execute(['student_id' => (int) $_SESSION['user_id'], 'course_id' => $kursId]);
            $tolov = $avvalgi->fetch();
            if ($tolov) {
                $tolovId = (int) $tolov['id'];
            } else {
                $qoshish = $pdo->prepare(
                    "INSERT INTO tolovlar (talaba_id, kurs_id, summa, holat, tolov_xizmati)
                     VALUES (:student_id, :course_id, :amount, 'pending', 'Click')"
                );
                $qoshish->execute([
                    'student_id' => (int) $_SESSION['user_id'],
                    'course_id' => $kursId,
                    'amount' => number_format((float) $kurs['narx'], 2, '.', ''),
                ]);
                $tolovId = (int) $pdo->lastInsertId();
            }
            $pdo->commit();

            // Click to‘lov havolasi. To‘lov tasdiqlanishi faqat imzosi tekshirilgan callback orqali amalga oshadi.
            $query = http_build_query([
                'service_id' => $click['service_id'],
                'merchant_id' => $click['merchant_id'],
                'amount' => number_format((float) $kurs['narx'], 2, '.', ''),
                'transaction_param' => (string) $tolovId,
                'return_url' => $click['public_base_url'] . '/tolov/natija.php?id=' . $tolovId,
            ]);
            header('Location: ' . $click['checkout_url'] . '?' . $query, true, 303);
            exit;
        } catch (Throwable $xato) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Click buyurtmasini yaratish xatosi: ' . $xato->getMessage());
            $xabar = 'To‘lov buyurtmasi yaratilmadi. Keyinroq qayta urinib ko‘ring.';
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function xavfsizTolov(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kurs uchun to‘lov — Bilim Yo‘li</title>
  <!-- Bootstrap ulanishi: WEB TEXNOLOGIYALARDAN1.pdf, 278–280-betlar. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
</head>
<body class="bg-light">
  <main class="container py-5" style="max-width: 760px">
    <a href="../kurslar.php" class="text-decoration-none">← Kurslarga qaytish</a>
    <section class="card shadow-sm mt-3"><div class="card-body p-4">
      <h1 class="h3 fw-bold">Kurs uchun to‘lov</h1>
      <p class="text-secondary">Kurs: <strong><?= xavfsizTolov($kurs['nomi']) ?></strong></p>
      <p class="fs-4 fw-bold"><?= number_format((float) $kurs['narx'], 0, ',', ' ') ?> so‘m</p>
      <?php if ($xabar !== ''): ?><div class="alert alert-info" role="status"><?= xavfsizTolov($xabar) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="kurs_id" value="<?= (int) $kurs['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= xavfsizTolov($_SESSION['csrf_token']) ?>">
        <label for="provayder" class="form-label">To‘lov usuli</label>
        <select class="form-select mb-3" id="provayder" name="provayder" required>
          <option value="Click">Click</option>
        </select>
        <button class="btn btn-primary w-100" type="submit">Click orqali to‘lovga o‘tish</button>
      </form>
      <p class="small text-secondary mt-3 mb-0">To‘lov faqat Click serveri tasdiqlagandan keyin qabul qilingan hisoblanadi. Kurs narxi va talaba hisobi serverda tekshiriladi.</p>
    </div></section>
  </main>
</body>
</html>
