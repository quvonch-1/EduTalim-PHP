<?php
declare(strict_types=1);
session_start();

// Foydalanuvchilarni boshqarish huquqi administrator va super administratorga beriladi.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$xatolar = [];
$xabar = '';
$ism = trim($_POST['first_name'] ?? '');
$familiya = trim($_POST['last_name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif (($_POST['amal'] ?? '') === 'activate_teacher') {
        $foydalanuvchiId = filter_input(INPUT_POST, 'foydalanuvchi_id', FILTER_VALIDATE_INT);
        if (!$foydalanuvchiId) {
            $xatolar[] = 'O‘qituvchi hisobi topilmadi.';
        } else {
            $faollashtirish = $pdo->prepare(
                "UPDATE foydalanuvchilar SET holat = 'active'
                 WHERE id = :id AND rol = 'teacher' AND holat = 'pending'"
            );
            $faollashtirish->execute(['id' => $foydalanuvchiId]);
            if ($faollashtirish->rowCount() === 1) {
                $xabar = 'O‘qituvchi hisobi faollashtirildi. Endi u ro‘yxatdan o‘tishda belgilagan login va parol bilan kira oladi.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $xatolar[] = 'Hisob topilmadi yoki u avval faollashtirilgan.';
            }
        }
    } else {
        $parol = $_POST['password'] ?? '';
        if ($ism === '' || $familiya === '') {
            $xatolar[] = 'Ism va familiyani to‘ldiring.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $xatolar[] = 'Elektron pochta manzilini to‘g‘ri kiriting.';
        }
        if (strlen($parol) < 12) {
            $xatolar[] = 'Boshlang‘ich parol kamida 12 ta belgidan iborat bo‘lsin.';
        }
    }

    if (!$xatolar && ($_POST['amal'] ?? 'create_teacher') !== 'activate_teacher') {
        $mavjud = $pdo->prepare('SELECT id FROM foydalanuvchilar WHERE elektron_pochta = :email LIMIT 1');
        $mavjud->execute(['email' => $email]);
        if ($mavjud->fetch()) {
            $xatolar[] = 'Bu elektron pochta bilan hisob mavjud.';
        } else {
            $qoshish = $pdo->prepare(
                "INSERT INTO foydalanuvchilar (ism, familiya, elektron_pochta, parol_xeshi, rol, holat)
                 VALUES (:first_name, :last_name, :email, :password_hash, 'teacher', 'active')"
            );
            $qoshish->execute([
                'first_name' => $ism,
                'last_name' => $familiya,
                'email' => $email,
                'password_hash' => password_hash($parol, PASSWORD_DEFAULT),
            ]);
            $xabar = 'O‘qituvchi hisobi yaratildi. Kirish uchun elektron pochta va boshlang‘ich parolni o‘qituvchiga xavfsiz yetkazing.';
            $ism = $familiya = $email = '';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

$foydalanuvchilar = $pdo->query(
    "SELECT id, ism, familiya, elektron_pochta, rol, holat, yaratilgan_vaqt
     FROM foydalanuvchilar ORDER BY yaratilgan_vaqt DESC"
)->fetchAll();

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rolNomi = ['student' => 'Talaba', 'teacher' => 'O‘qituvchi', 'admin' => 'Administrator', 'super_admin' => 'Super administrator'];
$holatNomi = ['active' => 'Faol', 'pending' => 'Kutilmoqda', 'blocked' => 'Bloklangan'];
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Foydalanuvchilar — Bilim Yo‘li</title>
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
    <div class="d-flex gap-3 align-items-center">
      <a class="btn btn-outline-primary" href="index.php">Boshqaruv paneli</a>
      <a class="btn btn-outline-danger btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
    </div>
  </div></nav>

  <main class="container py-5">
    <h1 class="fw-bold">Foydalanuvchilar</h1>
    <p class="text-secondary mb-4">Ochiq ro‘yxatdan talabalar yoziladi. O‘qituvchi hisobini administrator yaratadi.</p>
    <?php if ($xabar): ?><div class="alert alert-success"><?= xavfsiz($xabar) ?></div><?php endif; ?>
    <?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0">
      <?php foreach ($xatolar as $xato): ?><li><?= xavfsiz($xato) ?></li><?php endforeach; ?>
    </ul></div><?php endif; ?>

    <div class="row g-4">
      <section class="col-lg-4">
        <div class="card shadow-sm"><div class="card-body p-4">
          <h2 class="h5 fw-bold">O‘qituvchi hisobi yaratish</h2>
          <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — forma maydonlari. -->
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
            <div class="mb-3"><label class="form-label" for="first_name">Ism</label><input class="form-control" id="first_name" name="first_name" value="<?= xavfsiz($ism) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="last_name">Familiya</label><input class="form-control" id="last_name" name="last_name" value="<?= xavfsiz($familiya) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email">Elektron pochta — login</label><input class="form-control" type="email" id="email" name="email" value="<?= xavfsiz($email) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="password">Boshlang‘ich parol</label><input class="form-control" type="password" id="password" name="password" minlength="12" autocomplete="new-password" required><button class="btn btn-link btn-sm px-0" type="button" id="boshlangich-parolni-korish" aria-controls="password" aria-pressed="false">Parolni ko‘rsat</button></div>
            <button class="btn btn-primary w-100" name="amal" value="create_teacher" type="submit">O‘qituvchi hisobini yaratish</button>
          </form>
          <p class="small text-secondary mt-3 mb-0">Parol bazaga xeshlangan ko‘rinishda saqlanadi. Boshlang‘ich parolni o‘qituvchiga alohida va xavfsiz yetkazing.</p>
        </div></div>
      </section>

      <section class="col-lg-8">
        <div class="card shadow-sm"><div class="card-body"><div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Ism-familiya</th><th>Elektron pochta</th><th>Vazifasi</th><th>Holati</th><th>Amal</th></tr></thead>
            <tbody>
              <?php foreach ($foydalanuvchilar as $foydalanuvchi): ?>
                <tr>
                  <td><?= xavfsiz($foydalanuvchi['ism'] . ' ' . $foydalanuvchi['familiya']) ?></td>
                  <td><?= xavfsiz($foydalanuvchi['elektron_pochta']) ?></td>
                  <td><?= xavfsiz($rolNomi[$foydalanuvchi['rol']] ?? 'Noma’lum') ?></td>
                  <td><?= xavfsiz($holatNomi[$foydalanuvchi['holat']] ?? 'Noma’lum') ?></td>
                  <td>
                    <?php if ($foydalanuvchi['rol'] === 'teacher' && $foydalanuvchi['holat'] === 'pending'): ?>
                      <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="foydalanuvchi_id" value="<?= (int) $foydalanuvchi['id'] ?>">
                        <button class="btn btn-sm btn-success" name="amal" value="activate_teacher" type="submit">O‘qituvchini faollashtirish</button>
                      </form>
                    <?php else: ?>—<?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$foydalanuvchilar): ?><tr><td colspan="5" class="text-center text-secondary">Foydalanuvchilar topilmadi.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div></div></div>
      </section>
    </div>
  </main>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 199–200-betlar — addEventListener(), getAttribute(), setAttribute(). -->
  <script>
    const boshlangichParol = document.getElementById('password');
    const boshlangichParolTugmasi = document.getElementById('boshlangich-parolni-korish');
    if (boshlangichParol && boshlangichParolTugmasi) {
      boshlangichParolTugmasi.addEventListener('click', function () {
        const yashirin = boshlangichParol.getAttribute('type') === 'password';
        boshlangichParol.setAttribute('type', yashirin ? 'text' : 'password');
        boshlangichParolTugmasi.setAttribute('aria-pressed', yashirin ? 'true' : 'false');
        boshlangichParolTugmasi.textContent = yashirin ? 'Parolni yashirish' : 'Parolni ko‘rsat';
      });
    }
  </script>
</body>
</html>
