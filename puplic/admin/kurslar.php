<?php
declare(strict_types=1);
session_start();

// Kurslarni ko‘rib chiqish huquqi administratorga tegishli.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$xabar = '';
$xato = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kursId = filter_input(INPUT_POST, 'kurs_id', FILTER_VALIDATE_INT);
    $amal = $_POST['amal'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xato = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif (!$kursId || !in_array($amal, ['approve', 'reject'], true)) {
        $xato = 'Kurs yoki amal xato.';
    } else {
        $yangiHolat = $amal === 'approve' ? 'approved' : 'rejected';
        $yangilash = $pdo->prepare(
            "UPDATE kurslar SET holat = :status, yangilangan_vaqt = CURRENT_TIMESTAMP
             WHERE id = :id AND holat = 'pending'"
        );
        $yangilash->execute(['status' => $yangiHolat, 'id' => $kursId]);
        if ($yangilash->rowCount() === 1) {
            $xabar = $amal === 'approve' ? 'Kurs tasdiqlandi.' : 'Kurs rad etildi.';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $xato = 'Kurs topilmadi yoki u allaqachon ko‘rib chiqilgan.';
        }
    }
}

// Kutilayotgan kurslar yuqorida, qolgan holatlar quyida ko‘rsatiladi.
$sorov = $pdo->query(
    "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, c.holat, c.yaratilgan_vaqt,
            u.ism, u.familiya, u.elektron_pochta,
            (SELECT COUNT(*) FROM kursga_yozilishlar e WHERE e.kurs_id = c.id
             AND e.holat IN ('active', 'completed')) AS student_count
     FROM kurslar c
     INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
     ORDER BY (c.holat = 'pending') DESC, c.yaratilgan_vaqt DESC"
);
$kurslar = $sorov->fetchAll();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$holatlar = [
    'draft' => ['Qoralama', 'secondary'],
    'pending' => ['Ko‘rib chiqilmoqda', 'warning'],
    'approved' => ['Tasdiqlangan', 'success'],
    'rejected' => ['Rad etilgan', 'danger'],
    'closed' => ['Yopilgan', 'dark'],
];
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kurslarni boshqarish — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya. -->
  <nav class="navbar bg-white border-bottom"><div class="container">
    <a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li</a>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="foydalanuvchilar.php">Foydalanuvchilar</a>
      <a class="btn btn-outline-primary" href="index.php">Administrator paneliga qaytish</a>
    </div>
  </div></nav>

  <main class="container py-5">
    <h1 class="fw-bold">Kurslarni ko‘rib chiqish</h1>
    <p class="text-secondary mb-4">O‘qituvchi yuborgan kursni tekshirib, tasdiqlang yoki rad eting.</p>
    <?php if ($xabar): ?><div class="alert alert-success"><?= xavfsiz($xabar) ?></div><?php endif; ?>
    <?php if ($xato): ?><div class="alert alert-danger"><?= xavfsiz($xato) ?></div><?php endif; ?>

    <?php if (!$kurslar): ?>
      <div class="card shadow-sm"><div class="card-body p-4">Hozircha kurs yaratilmagan.</div></div>
    <?php else: ?>
      <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 289-bet — Bootstrap jadvali. -->
      <div class="card shadow-sm"><div class="card-body"><div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-dark"><tr>
            <th>Kurs</th><th>O‘qituvchi</th><th>Yo‘nalish</th><th>Narxi</th><th>Talaba</th><th>Holati</th><th>Darslar</th><th>Amal</th>
          </tr></thead>
          <tbody>
          <?php foreach ($kurslar as $kurs): ?>
            <?php [$holatNomi, $rang] = $holatlar[$kurs['holat']] ?? ['Noma’lum', 'secondary']; ?>
            <tr>
              <td><strong><?= xavfsiz($kurs['nomi']) ?></strong><br><small class="text-secondary"><?= xavfsiz(mb_strimwidth(strip_tags($kurs['tavsif']), 0, 100, '…', 'UTF-8')) ?></small></td>
              <td><?= xavfsiz($kurs['ism'] . ' ' . $kurs['familiya']) ?><br><small class="text-secondary"><?= xavfsiz($kurs['elektron_pochta']) ?></small></td>
              <td><?= xavfsiz($kurs['toifa'] ?? 'Ko‘rsatilmagan') ?></td>
              <td><?= number_format((float) $kurs['narx'], 0, ',', ' ') ?> so‘m</td>
              <td><?= (int) $kurs['student_count'] ?></td>
              <td><span class="badge text-bg-<?= xavfsiz($rang) ?>"><?= xavfsiz($holatNomi) ?></span></td>
              <td><a class="btn btn-sm btn-outline-primary" href="../oqituvchi/darslarim.php?kurs_id=<?= (int) $kurs['id'] ?>">Darslarni ko‘rish</a></td>
              <td>
                <?php if ($kurs['holat'] === 'pending'): ?>
                  <form method="post" class="d-flex flex-wrap gap-1">
                    <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="kurs_id" value="<?= (int) $kurs['id'] ?>">
                    <button class="btn btn-sm btn-success" name="amal" value="approve" type="submit">Tasdiqlash</button>
                    <button class="btn btn-sm btn-outline-danger" name="amal" value="reject" type="submit">Rad etish</button>
                  </form>
                <?php endif; ?>
                <a class="btn btn-sm btn-warning mt-1" href="../oqituvchi/kurs-tahrirlash.php?kurs_id=<?= (int) $kurs['id'] ?>">Tahrirlash</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div></div></div>
    <?php endif; ?>
  </main>
</body>
</html>
