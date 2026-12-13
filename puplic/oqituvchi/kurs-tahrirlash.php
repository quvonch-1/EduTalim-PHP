<?php
declare(strict_types=1);
session_start();

/*
 * Kursni tahrirlash.
 * - Administrator (admin, super_admin): istalgan kursning barcha maydonlarini,
 *   holatini va mas’ul o‘qituvchisini o‘zgartiradi.
 * - O‘qituvchi (teacher): faqat o‘zi muallif bo‘lgan kursning nomi, tavsifi,
 *   yo‘nalishi va narxini o‘zgartiradi. Rad etilgan yoki qoralama kurs
 *   tahrirdan so‘ng qayta administrator ko‘rigiga yuboriladi.
 */
$userRole = (string) ($_SESSION['user_role'] ?? '');
$isAdmin = in_array($userRole, ['admin', 'super_admin'], true);
if (!isset($_SESSION['user_id']) || (!$isAdmin && $userRole !== 'teacher')) {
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

$userId = (int) $_SESSION['user_id'];
$ortgaManzil = $isAdmin ? '../admin/kurslar.php' : 'kurslar.php';
$kursId = filter_var($_POST['kurs_id'] ?? $_GET['kurs_id'] ?? null, FILTER_VALIDATE_INT);

// Kurs huquq bilan birga olinadi: o‘qituvchi faqat o‘z kursini topa oladi.
$kurs = false;
if ($kursId) {
    $sql = 'SELECT id, oqituvchi_id, nomi, tavsif, toifa, narx, holat FROM kurslar WHERE id = :id';
    $parametr = ['id' => $kursId];
    if (!$isAdmin) {
        $sql .= ' AND oqituvchi_id = :owner_id';
        $parametr['owner_id'] = $userId;
    }
    $sorov = $pdo->prepare($sql);
    $sorov->execute($parametr);
    $kurs = $sorov->fetch();
}
if (!$kurs) {
    http_response_code(404);
    exit('Kurs topilmadi yoki uni tahrirlashga huquqingiz yo‘q. <a href="' . xavfsiz($ortgaManzil) . '">Orqaga</a>');
}

$holatlar = [
    'draft' => 'Qoralama',
    'pending' => 'Ko‘rib chiqilmoqda',
    'approved' => 'Tasdiqlangan',
    'rejected' => 'Rad etilgan',
    'closed' => 'Yopilgan',
];
$kategoriyalar = ['Dasturlash', 'Dizayn', 'Biznes', 'Boshqa'];
if ($kurs['toifa'] !== null && $kurs['toifa'] !== '' && !in_array($kurs['toifa'], $kategoriyalar, true)) {
    $kategoriyalar[] = $kurs['toifa'];
}

$oqituvchilar = [];
if ($isAdmin) {
    $oqituvchilar = $pdo->query(
        "SELECT id, ism, familiya, rol FROM foydalanuvchilar
         WHERE rol IN ('teacher', 'admin', 'super_admin') AND holat = 'active'
         ORDER BY ism, familiya"
    )->fetchAll();
}

$nom = (string) $kurs['nomi'];
$tavsif = (string) $kurs['tavsif'];
$kategoriya = (string) ($kurs['toifa'] ?? '');
$narxMatni = (string) $kurs['narx'];
$holat = (string) $kurs['holat'];
$oqituvchiId = (int) $kurs['oqituvchi_id'];
$xatolar = [];
$muvaffaqiyat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['kurs_nomi'] ?? '');
    $tavsif = trim($_POST['kurs_tavsifi'] ?? '');
    $kategoriya = trim($_POST['kategoriya'] ?? '');
    $narxMatni = trim($_POST['narx'] ?? '0');
    $narx = filter_var($narxMatni, FILTER_VALIDATE_FLOAT);

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang va qayta urinib ko‘ring.';
    }
    if ($nom === '' || mb_strlen($nom) > 190) {
        $xatolar[] = 'Kurs nomini kiriting. U 190 belgidan oshmasin.';
    }
    if ($tavsif === '') {
        $xatolar[] = 'Kurs haqida ma’lumot kiriting.';
    }
    if (!in_array($kategoriya, $kategoriyalar, true)) {
        $xatolar[] = 'Kurs yo‘nalishini tanlang.';
    }
    if ($narx === false || $narx < 0 || $narx > 9999999999.99) {
        $xatolar[] = 'Kurs narxini to‘g‘ri kiriting. Bepul kurs narxi 0 bo‘ladi.';
    }

    if ($isAdmin) {
        $holat = (string) ($_POST['holat'] ?? '');
        $oqituvchiId = (int) ($_POST['oqituvchi_id'] ?? 0);
        if (!array_key_exists($holat, $holatlar)) {
            $xatolar[] = 'Kurs holatini tanlang.';
        }
        if (!in_array($oqituvchiId, array_map(static fn ($o) => (int) $o['id'], $oqituvchilar), true)) {
            $xatolar[] = 'Mas’ul o‘qituvchini tanlang.';
        }
    } elseif (in_array($kurs['holat'], ['draft', 'rejected'], true)) {
        // O‘qituvchi tuzatgan rad etilgan kurs yana administrator ko‘rigiga tushadi.
        $holat = 'pending';
    }

    if (!$xatolar) {
        $yangilash = $pdo->prepare(
            'UPDATE kurslar
             SET nomi = :title, tavsif = :description, toifa = :category, narx = :price,
                 holat = :status, oqituvchi_id = :teacher_id, yangilangan_vaqt = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $yangilash->execute([
            'title' => $nom,
            'description' => $tavsif,
            'category' => $kategoriya,
            'price' => number_format((float) $narx, 2, '.', ''),
            'status' => $holat,
            'teacher_id' => $oqituvchiId,
            'id' => (int) $kurs['id'],
        ]);
        $muvaffaqiyat = ($holat === 'pending' && $kurs['holat'] !== 'pending' && !$isAdmin)
            ? 'Kurs saqlandi va qayta administrator ko‘rigiga yuborildi.'
            : 'Kurs ma’lumotlari saqlandi.';
        $kurs['holat'] = $holat;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kursni tahrirlash — Bilim Yo‘li</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg <?= $isAdmin ? 'bg-white border-bottom' : 'navbar-dark bg-primary' ?>">
    <div class="container">
      <a class="navbar-brand fw-bold <?= $isAdmin ? 'text-primary' : '' ?>" href="<?= $isAdmin ? '../admin/index.php' : 'index.php' ?>">Bilim Yo‘li</a>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a class="btn <?= $isAdmin ? 'btn-outline-primary' : 'btn-light' ?> btn-sm" href="<?= xavfsiz($ortgaManzil) ?>"><?= $isAdmin ? 'Kurslarni boshqarish' : 'Kurslarim' ?></a>
        <a class="btn <?= $isAdmin ? 'btn-outline-secondary' : 'btn-outline-light' ?> btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
      </div>
    </div>
  </nav>

  <main class="container py-5">
    <div class="row justify-content-center"><div class="col-lg-8">
      <section class="card shadow-sm"><div class="card-body p-4">
        <h1 class="h3 fw-bold">Kursni tahrirlash</h1>
        <p class="text-secondary">
          <?php if ($isAdmin): ?>
            Administrator sifatida kursning barcha ma’lumotlarini, holatini va mas’ul o‘qituvchisini o‘zgartirishingiz mumkin.
          <?php else: ?>
            Kurs ma’lumotlarini yangilang. Rad etilgan kurs saqlangach, qayta ko‘rikka yuboriladi.
          <?php endif; ?>
        </p>
        <?php if ($muvaffaqiyat): ?><div class="alert alert-success"><?= xavfsiz($muvaffaqiyat) ?></div><?php endif; ?>
        <?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0">
          <?php foreach ($xatolar as $xato): ?><li><?= xavfsiz($xato) ?></li><?php endforeach; ?>
        </ul></div><?php endif; ?>

        <form method="post" action="kurs-tahrirlash.php?kurs_id=<?= (int) $kurs['id'] ?>">
          <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="kurs_id" value="<?= (int) $kurs['id'] ?>">
          <div class="mb-3"><label class="form-label" for="kurs_nomi">Kurs nomi</label>
            <input class="form-control" id="kurs_nomi" name="kurs_nomi" maxlength="190" value="<?= xavfsiz($nom) ?>" required>
          </div>
          <div class="mb-3"><label class="form-label" for="kategoriya">Yo‘nalish</label>
            <select class="form-select" id="kategoriya" name="kategoriya" required>
              <option value="">Yo‘nalishni tanlang</option>
              <?php foreach ($kategoriyalar as $tur): ?>
                <option value="<?= xavfsiz($tur) ?>" <?= $kategoriya === $tur ? 'selected' : '' ?>><?= xavfsiz($tur) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label" for="kurs_tavsifi">Kurs haqida batafsil ma’lumot</label>
            <textarea class="form-control" id="kurs_tavsifi" name="kurs_tavsifi" rows="6" required><?= xavfsiz($tavsif) ?></textarea>
          </div>
          <div class="mb-3"><label class="form-label" for="narx">Kurs narxi (so‘m)</label>
            <input class="form-control" type="number" id="narx" name="narx" min="0" max="9999999999.99" step="0.01" value="<?= xavfsiz($narxMatni) ?>" required>
          </div>

          <?php if ($isAdmin): ?>
            <div class="row g-3 mb-4">
              <div class="col-md-6"><label class="form-label" for="holat">Holati</label>
                <select class="form-select" id="holat" name="holat" required>
                  <?php foreach ($holatlar as $kalit => $nomi): ?>
                    <option value="<?= xavfsiz($kalit) ?>" <?= $holat === $kalit ? 'selected' : '' ?>><?= xavfsiz($nomi) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label" for="oqituvchi_id">Mas’ul o‘qituvchi (muallif)</label>
                <select class="form-select" id="oqituvchi_id" name="oqituvchi_id" required>
                  <?php foreach ($oqituvchilar as $o): ?>
                    <option value="<?= (int) $o['id'] ?>" <?= $oqituvchiId === (int) $o['id'] ? 'selected' : '' ?>>
                      <?= xavfsiz(trim($o['ism'] . ' ' . $o['familiya'])) ?> (<?= xavfsiz($o['rol']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          <?php else: ?>
            <p class="small text-secondary mb-4">Joriy holat: <strong><?= xavfsiz($holatlar[$kurs['holat']] ?? $kurs['holat']) ?></strong></p>
          <?php endif; ?>

          <button class="btn btn-primary" type="submit">Saqlash</button>
          <a class="btn btn-outline-secondary ms-2" href="<?= xavfsiz($ortgaManzil) ?>">Orqaga</a>
        </form>
      </div></section>
    </div></div>
  </main>
</body>
</html>
