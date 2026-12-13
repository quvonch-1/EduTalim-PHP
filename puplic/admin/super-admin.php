<?php
declare(strict_types=1);
session_start();

// Super administrator boshqaruv sahifasiga faqat super administrator kira oladi.
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'super_admin') {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$xatolar = [];
$xabar = '';
$birMartalikParol = '';
$ism = trim($_POST['first_name'] ?? '');
$familiya = trim($_POST['last_name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif (($_POST['amal'] ?? '') === 'foydalanuvchini_yangilash') {
        $foydalanuvchiId = filter_input(INPUT_POST, 'foydalanuvchi_id', FILTER_VALIDATE_INT);
        $yangiRol = $_POST['yangi_rol'] ?? '';
        $yangiHolat = $_POST['yangi_holat'] ?? '';
        if (!$foydalanuvchiId || $foydalanuvchiId === (int) $_SESSION['user_id']) {
            $xatolar[] = 'Bu hisobni o‘zgartirib bo‘lmaydi.';
        } elseif (!in_array($yangiRol, ['student', 'teacher', 'admin', 'super_admin'], true)
            || !in_array($yangiHolat, ['active', 'pending', 'blocked'], true)) {
            $xatolar[] = 'Tanlangan vazifa yoki holat noto‘g‘ri.';
        } else {
            // Super administrator odatiy hisoblarning vazifasi va kirish holatini boshqaradi.
            // Joriy hisob tasodifan o‘zidan admin huquqini olib qo‘ymasligi uchun himoyalangan.
            $yangilash = $pdo->prepare(
                'UPDATE foydalanuvchilar SET rol = :role, holat = :status
                 WHERE id = :id AND id <> :current_id'
            );
            $yangilash->execute([
                'role' => $yangiRol,
                'status' => $yangiHolat,
                'id' => $foydalanuvchiId,
                'current_id' => (int) $_SESSION['user_id'],
            ]);
            if ($yangilash->rowCount() === 1) {
                $xabar = 'Foydalanuvchining vazifasi va hisob holati yangilandi.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $xatolar[] = 'Hisob topilmadi yoki o‘zgartirish amalga oshmadi.';
            }
        }
    } elseif (($_POST['amal'] ?? '') === 'parolni_yangilash') {
        $foydalanuvchiId = filter_input(INPUT_POST, 'foydalanuvchi_id', FILTER_VALIDATE_INT);
        $yangiParol = (string) ($_POST['yangi_parol'] ?? '');
        if (!$foydalanuvchiId || $foydalanuvchiId === (int) $_SESSION['user_id']) {
            $xatolar[] = 'Joriy super administrator parolini shu sahifadan almashtirish mumkin emas.';
        } elseif (mb_strlen($yangiParol) < 12 || mb_strlen($yangiParol) > 200) {
            $xatolar[] = 'Yangi parol 12–200 belgidan iborat bo‘lsin.';
        } else {
            $parolSorovi = $pdo->prepare('UPDATE foydalanuvchilar SET parol_xeshi = :password_hash WHERE id = :id');
            $parolSorovi->execute(['password_hash' => password_hash($yangiParol, PASSWORD_DEFAULT), 'id' => $foydalanuvchiId]);
            if ($parolSorovi->rowCount() === 1) {
                $birMartalikParol = $yangiParol;
                $xabar = 'Parol yangilandi. Yangi parol quyida bir marta ko‘rsatiladi; bazada faqat xesh saqlanadi.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $xatolar[] = 'Foydalanuvchi topilmadi yoki yangi parol oldingisi bilan bir xil.';
            }
        }
    } elseif (($_POST['amal'] ?? 'create_admin') === 'create_admin') {
        $parol = $_POST['password'] ?? '';
        if ($ism === '' || $familiya === '') {
            $xatolar[] = 'Ism va familiyani kiriting.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $xatolar[] = 'Elektron pochta manzilini to‘g‘ri kiriting.';
        }

        if (!$xatolar) {
            $mavjud = $pdo->prepare('SELECT id, rol FROM foydalanuvchilar WHERE elektron_pochta = :email LIMIT 1');
            $mavjud->execute(['email' => $email]);
            $hisob = $mavjud->fetch();
            if ($hisob && in_array($hisob['rol'], ['student', 'teacher'], true)) {
                $kutarish = $pdo->prepare(
                    "UPDATE foydalanuvchilar SET rol = 'admin', holat = 'active' WHERE id = :id"
                );
                $kutarish->execute(['id' => (int) $hisob['id']]);
                $xabar = 'Mavjud hisob administratorga ko‘tarildi. Uning avvalgi paroli o‘zgarishsiz qoldi.';
                $ism = $familiya = $email = '';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } elseif ($hisob) {
                $xatolar[] = $hisob['rol'] === 'super_admin'
                    ? 'Bu hisob allaqachon super administrator.'
                    : 'Bu hisob allaqachon administrator.';
            } elseif (strlen($parol) < 12) {
                $xatolar[] = 'Yangi hisob uchun boshlang‘ich parol kamida 12 ta belgidan iborat bo‘lsin.';
            } else {
                $qoshish = $pdo->prepare(
                    "INSERT INTO foydalanuvchilar (ism, familiya, elektron_pochta, parol_xeshi, rol, holat)
                     VALUES (:first_name, :last_name, :email, :password_hash, 'admin', 'active')"
                );
                $qoshish->execute([
                    'first_name' => $ism,
                    'last_name' => $familiya,
                    'email' => $email,
                    'password_hash' => password_hash($parol, PASSWORD_DEFAULT),
                ]);
                $xabar = 'Administrator hisobi yaratildi. Kirish ma’lumotlarini yangi administratorga xavfsiz yetkazing.';
                $ism = $familiya = $email = '';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
        }
    }
}

$foydalanuvchilar = $pdo->query(
    "SELECT id, ism, familiya, elektron_pochta, rol, holat, yaratilgan_vaqt
     FROM foydalanuvchilar ORDER BY yaratilgan_vaqt DESC"
)->fetchAll();

// Boshqaruv kartalaridagi ko‘rsatkichlar bazadagi joriy sonlardan olinadi.
$foydalanuvchiSoni = $pdo->query('SELECT rol, COUNT(*) AS jami FROM foydalanuvchilar GROUP BY rol')->fetchAll(PDO::FETCH_KEY_PAIR);
$kursSoni = $pdo->query('SELECT holat, COUNT(*) AS jami FROM kurslar GROUP BY holat')->fetchAll(PDO::FETCH_KEY_PAIR);
$tolovJamlanma = $pdo->query(
    "SELECT COALESCE(SUM(CASE WHEN holat = 'paid' THEN summa ELSE 0 END), 0) AS paid_amount,
            COALESCE(SUM(CASE WHEN holat = 'paid' THEN COALESCE(oqituvchi_ulushi, ROUND(summa * 0.60, 2)) ELSE 0 END), 0) AS oqituvchi_ulushi,
            COALESCE(SUM(CASE WHEN holat = 'paid' THEN COALESCE(platforma_ulushi, summa - ROUND(summa * 0.60, 2)) ELSE 0 END), 0) AS platforma_ulushi,
            SUM(CASE WHEN holat = 'pending' THEN 1 ELSE 0 END) AS pending_count
     FROM tolovlar"
)->fetch();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rolNomlari = ['student' => 'Talaba', 'teacher' => 'O‘qituvchi', 'admin' => 'Administrator', 'super_admin' => 'Super administrator'];
$holatNomlari = ['active' => 'Faol', 'pending' => 'Kutilmoqda', 'blocked' => 'Bloklangan'];
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super administrator — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya. -->
  <nav class="navbar bg-white border-bottom"><div class="container">
    <a class="navbar-brand fw-bold text-primary" href="super-admin.php">Bilim Yo‘li · Super administrator</a>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="kurslar.php">Kurslarni ko‘rish</a>
      <a class="btn btn-outline-primary" href="biriktirishlar.php">Biriktirishlar</a>
      <a class="btn btn-outline-primary" href="oqituvchi-arizalari.php">O‘qituvchi arizalari</a>
      <a class="btn btn-outline-primary" href="../oqituvchi/darslarim.php">Barcha darslar</a>
      <a class="btn btn-outline-primary" href="../oqituvchi/vazifalar.php">Barcha vazifalar</a>
      <a class="btn btn-outline-primary" href="../oqituvchi/vazifa-tekshirish.php">Topshiriqlarni tekshirish</a>
      <a class="btn btn-primary" href="../oqituvchi/index.php">O‘qituvchi kabineti</a>
      <a class="btn btn-outline-primary" href="tolovlar.php">To‘lovlar</a>
      <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
    </div>
  </div></nav>

  <main class="container py-5">
    <h1 class="fw-bold">Super administrator boshqaruvi</h1>
    <p class="text-secondary mb-4">Bu sahifada foydalanuvchilar va kurslar holatini kuzatib, hisoblarning vazifasi hamda kirish huquqini boshqarasiz. Eski parol xeshdan tiklanmaydi; kerak bo‘lsa yangi parol o‘rnating.</p>
    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — Bootstrap kartochkalari. Sonlar loyiha bazasidan olinadi. -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-4">
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Barcha hisoblar</p>
        <p class="display-6 fw-bold mb-0"><?= array_sum($foydalanuvchiSoni) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">O‘qituvchilar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($foydalanuvchiSoni['teacher'] ?? 0) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Talabalar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($foydalanuvchiSoni['student'] ?? 0) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Administratorlar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($foydalanuvchiSoni['admin'] ?? 0) + (int) ($foydalanuvchiSoni['super_admin'] ?? 0) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Ko‘rib chiqilayotgan kurslar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($kursSoni['pending'] ?? 0) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Tasdiqlangan kurslar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($kursSoni['approved'] ?? 0) ?></p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Tasdiqlangan to‘lovlar</p>
        <p class="h3 fw-bold mb-0"><?= number_format((float) $tolovJamlanma['paid_amount'], 0, ',', ' ') ?> so‘m</p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">O‘qituvchilar ulushi — 60%</p>
        <p class="h3 fw-bold mb-0"><?= number_format((float) $tolovJamlanma['oqituvchi_ulushi'], 0, ',', ' ') ?> so‘m</p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Platforma ulushi — 40%</p>
        <p class="h3 fw-bold mb-0"><?= number_format((float) $tolovJamlanma['platforma_ulushi'], 0, ',', ' ') ?> so‘m</p>
      </div></article></div>
      <div class="col"><article class="card h-100 shadow-sm"><div class="card-body">
        <p class="text-secondary mb-1">Kutilayotgan to‘lovlar</p>
        <p class="display-6 fw-bold mb-0"><?= (int) ($tolovJamlanma['pending_count'] ?? 0) ?></p>
      </div></article></div>
    </div>
    <?php if ($xabar): ?><div class="alert alert-success"><?= xavfsiz($xabar) ?></div><?php endif; ?>
    <?php if ($birMartalikParol !== ''): ?><div class="alert alert-warning">Yangi vaqtinchalik parol: <code><?= xavfsiz($birMartalikParol) ?></code>. Uni foydalanuvchiga yetkazing. Sahifani yangilagandan keyin parol qayta ko‘rsatilmaydi.</div><?php endif; ?>
    <?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0">
      <?php foreach ($xatolar as $xato): ?><li><?= xavfsiz($xato) ?></li><?php endforeach; ?>
    </ul></div><?php endif; ?>

    <div class="row g-4">
      <section class="col-lg-5"><div class="card shadow-sm" id="administratorYaratish"><div class="card-body p-4">
        <h2 class="h5 fw-bold">Administrator tayinlash yoki yaratish</h2>
        <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — forma maydonlari. -->
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="amal" value="create_admin">
          <div class="mb-3"><label class="form-label" for="first_name">Ism</label><input class="form-control" id="first_name" name="first_name" value="<?= xavfsiz($ism) ?>" required></div>
          <div class="mb-3"><label class="form-label" for="last_name">Familiya</label><input class="form-control" id="last_name" name="last_name" value="<?= xavfsiz($familiya) ?>" required></div>
          <div class="mb-3"><label class="form-label" for="email">Elektron pochta — login</label><input class="form-control" type="email" id="email" name="email" value="<?= xavfsiz($email) ?>" required></div>
          <div class="mb-3"><label class="form-label" for="password">Yangi hisob uchun boshlang‘ich parol</label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password"></div>
          <div class="form-text mb-3">Elektron pochta oldin ro‘yxatdan o‘tgan bo‘lsa, shu hisob administratorga ko‘tariladi va paroli saqlanadi. Yangi hisob uchun kamida 12 belgili parol kiriting.</div>
          <button class="btn btn-primary w-100" type="submit">Administrator huquqini berish</button>
        </form>
      </div></div></section>

      <section class="col-lg-7"><div class="card shadow-sm" id="foydalanuvchilar"><div class="card-body">
        <h2 class="h5 fw-bold">Ro‘yxatdan o‘tgan foydalanuvchilar</h2>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>Ism-familiya</th><th>Elektron pochta</th><th>Vazifasi</th><th>Holati</th><th>Boshqarish</th></tr></thead>
          <tbody>
            <?php foreach ($foydalanuvchilar as $foydalanuvchi): ?>
              <tr>
                <td><?= xavfsiz($foydalanuvchi['ism'] . ' ' . $foydalanuvchi['familiya']) ?></td>
                <td><?= xavfsiz($foydalanuvchi['elektron_pochta']) ?></td>
                <td><?= xavfsiz($rolNomlari[$foydalanuvchi['rol']] ?? 'Noma’lum') ?></td>
                <td><?= xavfsiz($holatNomlari[$foydalanuvchi['holat']] ?? 'Noma’lum') ?></td>
                <td>
                  <?php if ((int) $foydalanuvchi['id'] === (int) $_SESSION['user_id']): ?>
                    <span class="text-secondary small">Joriy hisob himoyalangan</span>
                  <?php else: ?>
                    <form method="post" class="d-flex flex-wrap gap-1">
                      <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="amal" value="foydalanuvchini_yangilash">
                      <input type="hidden" name="foydalanuvchi_id" value="<?= (int) $foydalanuvchi['id'] ?>">
                      <select class="form-select form-select-sm" name="yangi_rol" aria-label="Foydalanuvchi vazifasi">
                        <?php foreach (['student' => 'Talaba', 'teacher' => 'O‘qituvchi', 'admin' => 'Administrator', 'super_admin' => 'Super administrator'] as $rolQiymati => $rolNomi): ?>
                          <option value="<?= $rolQiymati ?>" <?= $foydalanuvchi['rol'] === $rolQiymati ? 'selected' : '' ?>><?= xavfsiz($rolNomi) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <select class="form-select form-select-sm" name="yangi_holat" aria-label="Hisob holati">
                        <?php foreach (['active' => 'Faol', 'pending' => 'Kutilmoqda', 'blocked' => 'Bloklangan'] as $holatQiymati => $holatNomi): ?>
                          <option value="<?= $holatQiymati ?>" <?= $foydalanuvchi['holat'] === $holatQiymati ? 'selected' : '' ?>><?= xavfsiz($holatNomi) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button class="btn btn-sm btn-outline-primary" type="submit">Saqlash</button>
                    </form>
                    <form method="post" class="d-flex flex-wrap gap-1 mt-2">
                      <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="amal" value="parolni_yangilash">
                      <input type="hidden" name="foydalanuvchi_id" value="<?= (int) $foydalanuvchi['id'] ?>">
                      <input class="form-control form-control-sm" type="password" name="yangi_parol" minlength="12" maxlength="200" placeholder="Yangi parol (12+ belgi)" autocomplete="new-password" required>
                      <button class="btn btn-sm btn-outline-warning" type="submit">Parolni almashtirish</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$foydalanuvchilar): ?><tr><td colspan="5" class="text-center text-secondary">Ro‘yxatdan o‘tgan foydalanuvchilar yo‘q.</td></tr><?php endif; ?>
          </tbody>
        </table></div>
      </div></div></section>
    </div>
  </main>
</body>
</html>
