<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 106–124-betlar — PHP va MySQL bilan ishlash mavzusi.
// Ro‘yxatdan o‘tish qoidalari loyiha talabiga moslab yozildi.
// Parolni xeshlash va CSRF himoyasi xavfsizlik uchun qo‘shildi; kitobdan ko‘chirma emas.

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function html(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$xatolar = [];
$xabar = '';

$ism = '';
$familiya = '';
$email = '';
$rol = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ism = trim($_POST['first_name'] ?? '');
    $familiya = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    // Ochiq ro‘yxatdan o‘tish faqat talaba hisobini yaratadi.
    $rol = 'student';
    $parol = $_POST['password'] ?? '';
    $parolTakror = $_POST['password_confirmation'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilab, qayta urinib ko‘ring.';
    }

    if ($ism === '' || $familiya === '') {
        $xatolar[] = 'Ism va familiyani kiriting.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $xatolar[] = 'Elektron pochta manzilini to‘g‘ri kiriting.';
    }

    if (strlen($parol) < 8) {
        $xatolar[] = 'Parol kamida 8 ta belgidan iborat bo‘lsin.';
    }

    if ($parol !== $parolTakror) {
        $xatolar[] = 'Kiritilgan parollar bir xil emas.';
    }

    if (!$xatolar) {
        $tekshir = $pdo->prepare('SELECT id FROM foydalanuvchilar WHERE elektron_pochta = :email LIMIT 1');
        $tekshir->execute(['email' => $email]);

        if ($tekshir->fetch()) {
            $xatolar[] = 'Bu elektron pochta bilan hisob allaqachon yaratilgan.';
        } else {
            $parolXeshi = password_hash($parol, PASSWORD_DEFAULT);

            try {
                $qoshish = $pdo->prepare(
                    'INSERT INTO foydalanuvchilar (ism, familiya, elektron_pochta, parol_xeshi, rol, holat)
                     VALUES (:first_name, :last_name, :email, :password_hash, :role, :status)'
                );

                $qoshish->execute([
                    'first_name' => $ism,
                    'last_name' => $familiya,
                    'email' => $email,
                    'password_hash' => $parolXeshi,
                    'role' => $rol,
                    'status' => 'active',
                ]);

                $xabar = 'Talaba hisobi muvaffaqiyatli yaratildi. Endi kirish sahifasidan foydalanishingiz mumkin.';

                $ism = '';
                $familiya = '';
                $email = '';
                $rol = 'student';
            } catch (PDOException $xato) {
                error_log('Foydalanuvchini saqlashda xato: ' . $xato->getMessage());
                $xatolar[] = 'Hisobni saqlashda muammo yuz berdi. Keyinroq qayta urinib ko‘ring.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ro‘yxatdan o‘tish — Bilim Yo‘li</title>

    <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap uslublarini ulash. -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous"
    >
</head>

<body class="bg-light">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <section class="card shadow-sm">
                    <div class="card-body p-4">
                        <a class="text-decoration-none fw-bold" href="../index.html">Bilim Yo‘li</a>

                        <h1 class="h3 fw-bold mt-4">Hisob yaratish</h1>
                        <p class="text-secondary">
                            Platformadan foydalanish uchun ma’lumotlaringizni kiriting.
                        </p>

                        <?php if ($xabar !== ''): ?>
                            <div class="alert alert-success" role="status">
                                <?= html($xabar) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($xatolar): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    <?php foreach ($xatolar as $xato): ?>
                                        <li><?= html($xato) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 106–112-betlar — forma va kiritish maydonlari. -->
                        <form action="" method="post">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= html($_SESSION['csrf_token']) ?>"
                            >

                            <div class="mb-3">
                                <label for="firstName" class="form-label">Ism</label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="firstName"
                                    name="first_name"
                                    value="<?= html($ism) ?>"
                                    autocomplete="given-name"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="lastName" class="form-label">Familiya</label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="lastName"
                                    name="last_name"
                                    value="<?= html($familiya) ?>"
                                    autocomplete="family-name"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Elektron pochta</label>
                                <input
                                    class="form-control"
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= html($email) ?>"
                                    autocomplete="email"
                                    required
                                >
                            </div>

                            <div class="alert alert-info" role="note">
                                O‘qituvchi hisobi administrator tomonidan yaratiladi.
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Parol</label>
                                <input
                                    class="form-control"
                                    type="password"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                                <button class="btn btn-link btn-sm px-0" type="button" id="asosiy-parolni-korish" aria-controls="password" aria-pressed="false">Parolni ko‘rsat</button>
                            </div>

                            <div class="mb-4">
                                <label for="passwordConfirmation" class="form-label">Parolni takrorlang</label>
                                <input
                                    class="form-control"
                                    type="password"
                                    id="passwordConfirmation"
                                    name="password_confirmation"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                                <button class="btn btn-link btn-sm px-0" type="button" id="takroriy-parolni-korish" aria-controls="passwordConfirmation" aria-pressed="false">Parolni ko‘rsat</button>
                            </div>

                            <button class="btn btn-primary w-100" type="submit">
                                Ro‘yxatdan o‘tish
                            </button>
                        </form>

                        <p class="small text-secondary mt-3 mb-0">
                            Parol bazada ochiq matn sifatida saqlanmaydi.
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <!-- Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 199–200-betlar — addEventListener(), getAttribute(), setAttribute(). -->
    <script>
        const asosiyParol = document.getElementById('password');
        const asosiyParolTugmasi = document.getElementById('asosiy-parolni-korish');
        if (asosiyParol && asosiyParolTugmasi) {
            asosiyParolTugmasi.addEventListener('click', function () {
                const yashirin = asosiyParol.getAttribute('type') === 'password';
                asosiyParol.setAttribute('type', yashirin ? 'text' : 'password');
                asosiyParolTugmasi.setAttribute('aria-pressed', yashirin ? 'true' : 'false');
                asosiyParolTugmasi.textContent = yashirin ? 'Parolni yashirish' : 'Parolni ko‘rsat';
            });
        }

        const takroriyParol = document.getElementById('passwordConfirmation');
        const takroriyParolTugmasi = document.getElementById('takroriy-parolni-korish');
        if (takroriyParol && takroriyParolTugmasi) {
            takroriyParolTugmasi.addEventListener('click', function () {
                const yashirin = takroriyParol.getAttribute('type') === 'password';
                takroriyParol.setAttribute('type', yashirin ? 'text' : 'password');
                takroriyParolTugmasi.setAttribute('aria-pressed', yashirin ? 'true' : 'false');
                takroriyParolTugmasi.textContent = yashirin ? 'Parolni yashirish' : 'Parolni ko‘rsat';
            });
        }
    </script>
</body>
</html>
