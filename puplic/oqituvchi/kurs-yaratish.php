<?php
declare(strict_types=1);
session_start();

// Kurs yaratish huquqi faqat tizimga kirgan o‘qituvchiga beriladi.
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$xatolar = [];
$muvaffaqiyat = '';
$nom = trim($_POST['kurs_nomi'] ?? '');
$tavsif = trim($_POST['kurs_tavsifi'] ?? '');
$kategoriya = trim($_POST['kategoriya'] ?? '');
$narxMatni = trim($_POST['narx'] ?? '0');
$narx = filter_var($narxMatni, FILTER_VALIDATE_FLOAT);
$ruxsatEtganKategoriyalar = ['Dasturlash', 'Dizayn', 'Biznes', 'Boshqa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang va qayta urinib ko‘ring.';
    }
    if ($nom === '' || mb_strlen($nom) > 190) {
        $xatolar[] = 'Kurs nomini kiriting. U 190 belgidan oshmasin.';
    }
    if ($tavsif === '') {
        $xatolar[] = 'Kurs haqida ma’lumot kiriting.';
    }
    if (!in_array($kategoriya, $ruxsatEtganKategoriyalar, true)) {
        $xatolar[] = 'Kurs yo‘nalishini tanlang.';
    }
    if ($narx === false || $narx < 0 || $narx > 9999999999.99) {
        $xatolar[] = 'Kurs narxini to‘g‘ri kiriting. Bepul kurs narxi 0 bo‘ladi.';
    }
    if (!$xatolar) {
        // Yangi kurs avval administrator ko‘rigiga yuboriladi.
        $sorov = $pdo->prepare(
            "INSERT INTO kurslar (oqituvchi_id, nomi, tavsif, toifa, narx, holat)
             VALUES (:teacher_id, :title, :description, :category, :price, 'pending')"
        );
        $sorov->execute([
            'teacher_id' => (int) $_SESSION['user_id'],
            'title' => $nom,
            'description' => $tavsif,
            'category' => $kategoriya,
            'price' => number_format((float) $narx, 2, '.', ''),
        ]);
        $muvaffaqiyat = 'Kurs administrator ko‘rigiga yuborildi. Tasdiqlangach, talabalar uchun ochiladi.';
        $nom = $tavsif = '';
        $kategoriya = '';
        $narxMatni = '0';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kurs yaratish — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya menyusi. -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a>
      <div class="d-flex flex-wrap align-items-center gap-3">
        <a class="nav-link text-white" href="index.php">O‘qituvchi kabineti</a>
        <a class="nav-link text-white" href="kurslar.php">Kurslarim</a>
        <a class="btn btn-light btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
      </div>
    </div>
  </nav>

  <main class="container py-5">
    <div class="row justify-content-center"><div class="col-lg-8">
      <section class="card shadow-sm"><div class="card-body p-4">
        <h1 class="h3 fw-bold">Yangi kurs yaratish</h1>
        <p class="text-secondary">Kurs haqidagi ma’lumotlarni kiriting. Kurs administrator tasdig‘idan keyin katalogda ko‘rinadi.</p>
        <?php if ($muvaffaqiyat): ?><div class="alert alert-success"><?= xavfsiz($muvaffaqiyat) ?></div><?php endif; ?>
        <?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0">
          <?php foreach ($xatolar as $xato): ?><li><?= xavfsiz($xato) ?></li><?php endforeach; ?>
        </ul></div><?php endif; ?>

        <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — forma maydonlari. -->
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
          <div class="mb-3"><label class="form-label" for="kurs_nomi">Kurs nomi</label>
            <input class="form-control" id="kurs_nomi" name="kurs_nomi" maxlength="190" value="<?= xavfsiz($nom) ?>" required>
          </div>
          <div class="mb-3"><label class="form-label" for="kategoriya">Yo‘nalish</label>
            <select class="form-select" id="kategoriya" name="kategoriya" required>
              <option value="">Yo‘nalishni tanlang</option>
              <?php foreach ($ruxsatEtganKategoriyalar as $tur): ?>
                <option value="<?= xavfsiz($tur) ?>" <?= $kategoriya === $tur ? 'selected' : '' ?>><?= xavfsiz($tur) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label" for="kurs_tavsifi">Kurs haqida batafsil ma’lumot</label>
            <textarea class="form-control" id="kurs_tavsifi" name="kurs_tavsifi" rows="5" required><?= xavfsiz($tavsif) ?></textarea>
          </div>
          <div class="mb-4"><label class="form-label" for="narx">Kurs narxi (so‘m)</label>
            <input class="form-control" type="number" id="narx" name="narx" min="0" max="9999999999.99" step="0.01" value="<?= xavfsiz($narxMatni) ?>" required>
            <div class="form-text">Bepul kurs bo‘lsa, 0 kiriting.</div>
          </div>
          <button class="btn btn-primary" type="submit">Kursni ko‘rikka yuborish</button>
          <a class="btn btn-outline-secondary ms-2" href="kurslar.php">Kurslarimga qaytish</a>
        </form>
      </div></section>
    </div></div>
  </main>
</body>
</html>
