<?php

// Foydalanuvchiga serverning ichki fayl yo‘llari yoki PHP ogohlantirishlari ko‘rinmasin.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 106–124-betlar — PHP va MySQL bilan ishlash mavzusi.
// PDO ulanish kodi EduTalim loyihasi uchun yozildi; kitobdan so‘zma-so‘z olinmagan.

$server = '127.0.0.1';
$database = 'bilim_yoli';
$username = 'root';
$password = ''; // XAMPP’da root paroli o‘rnatilmagan bo‘lsa, bo‘sh qoldiring.

$dsn = "mysql:host={$server};dbname={$database};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $xato) {
    error_log('Ma’lumotlar bazasiga ulanish xatosi: ' . $xato->getMessage());
    http_response_code(500);
    exit('Ma’lumotlar bazasiga ulanib bo‘lmadi. XAMPP’dagi MySQL xizmatini tekshiring.');
}

// Bloklangan hisobni har bir so‘rovda chiqarib yuborish va rol o‘zgarsa eski huquqni bekor qilish.
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
    $hisobHolatiniTekshirish = $pdo->prepare(
        'SELECT rol, holat FROM foydalanuvchilar WHERE id = :id LIMIT 1'
    );
    $hisobHolatiniTekshirish->execute(['id' => (int) $_SESSION['user_id']]);
    $joriyHisob = $hisobHolatiniTekshirish->fetch();

    if (!$joriyHisob || $joriyHisob['holat'] !== 'active') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
        header('Location: /EduTalim/puplic/auth/login.php?bloklangan=1');
        exit;
    }

    if (($_SESSION['user_role'] ?? '') !== $joriyHisob['rol']) {
        session_regenerate_id(true);
        $_SESSION['user_role'] = $joriyHisob['rol'];
        header('Location: /EduTalim/puplic/auth/login.php?vazifa_yangilandi=1');
        exit;
    }
}
