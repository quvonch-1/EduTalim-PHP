<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 106–124-betlar — PHP va MySQL bilan ishlash mavzusi.
// Kirish qoidalari loyiha talabiga moslab yozildi.
// Parolni tekshirish PHP’ning password_verify funksiyasi bilan bajariladi.

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function html(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$xatolar = [];
$email = '';
if (isset($_GET['bloklangan'])) {
    $xatolar[] = 'Hisobingiz faol emas yoki administrator tomonidan bloklangan.';
} elseif (isset($_GET['vazifa_yangilandi'])) {
    $xatolar[] = 'Hisob vazifasi o‘zgardi. Yangi huquq bilan qayta kiring.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $parol = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilab, qayta urinib ko‘ring.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $parol === '') {
        $xatolar[] = 'Elektron pochta yoki parol noto‘g‘ri.';
    } else {
        $sorov = $pdo->prepare(
            'SELECT id, ism, familiya, elektron_pochta, parol_xeshi, rol, holat
             FROM foydalanuvchilar
             WHERE elektron_pochta = :email
             LIMIT 1'
        );
        $sorov->execute(['email' => $email]);
        $foydalanuvchi = $sorov->fetch();

        if (!$foydalanuvchi || !password_verify($parol, $foydalanuvchi['parol_xeshi'])) {
            $xatolar[] = 'Elektron pochta yoki parol noto‘g‘ri.';
        } elseif ($foydalanuvchi['holat'] === 'pending') {
            $xatolar[] = 'Hisobingiz administrator tasdig‘ini kutmoqda.';
        } elseif ($foydalanuvchi['holat'] !== 'active') {
            $xatolar[] = 'Hisobingiz faol emas. Administratorga murojaat qiling.';
        } else {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $foydalanuvchi['id'];
            $_SESSION['user_name'] = $foydalanuvchi['ism']
                . ' '
                . $foydalanuvchi['familiya'];
            $_SESSION['user_role'] = $foydalanuvchi['rol'];

            $sahifalar = [
                'student' => '../talaba/index.php',
                'teacher' => '../oqituvchi/kurslar.php',
                'admin' => '../admin/index.php',
                'super_admin' => '../admin/super-admin.php',
            ];

            header('Location: ' . $sahifalar[$foydalanuvchi['rol']]);
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tizimga kirish — Bilim Yo‘li</title>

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
                        <a class="text-decoration-none fw-bold" href="../index.html">
                            Bilim Yo‘li
                        </a>

                        <h1 class="h3 fw-bold mt-4">Tizimga kirish</h1>
                        <p class="text-secondary">
                            Hisobingizga kirish uchun elektron pochta va parolingizni yozing.
                        </p>

                        <?php if ($xatolar): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    <?php foreach ($xatolar as $xato): ?>
                                        <li><?= html($xato) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 106–112-betlar — forma maydonlari. -->
                        <form action="" method="post">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= html($_SESSION['csrf_token']) ?>"
                            >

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

                            <div class="mb-4">
                                <label for="password" class="form-label">Parol</label>
                                <input
                                    class="form-control"
                                    type="password"
                                    id="password"
                                    name="password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button class="btn btn-link btn-sm px-0" type="button" id="parolni-korish" aria-controls="password" aria-pressed="false">Parolni ko‘rsat</button>
                            </div>

                            <button class="btn btn-primary w-100" type="submit">
                                Kirish
                            </button>
                        </form>

                        <p class="text-secondary mt-3 mb-0">
                            Hisobingiz yo‘qmi?
                            <a href="register.php">Ro‘yxatdan o‘ting</a>
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <!-- Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 199–200-betlar — addEventListener(), getAttribute(), setAttribute(). -->
    <script>
        const parolMaydoni = document.getElementById('password');
        const parolTugmasi = document.getElementById('parolni-korish');

        if (parolMaydoni && parolTugmasi) {
            parolTugmasi.addEventListener('click', function () {
                const parolYashirin = parolMaydoni.getAttribute('type') === 'password';
                parolMaydoni.setAttribute('type', parolYashirin ? 'text' : 'password');
                parolTugmasi.setAttribute('aria-pressed', parolYashirin ? 'true' : 'false');
                parolTugmasi.textContent = parolYashirin ? 'Parolni yashirish' : 'Parolni ko‘rsat';
            });
        }
    </script>
</body>
</html>
