<?php
declare(strict_types=1);

session_start();

// Faol kirish sessiyasini tugatib, brauzerdagi sessiya belgisini ham o‘chiramiz.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $sozlamalar = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $sozlamalar['path'],
        $sozlamalar['domain'],
        $sozlamalar['secure'],
        $sozlamalar['httponly']
    );
}

session_destroy();
header('Location: login.php');
exit;