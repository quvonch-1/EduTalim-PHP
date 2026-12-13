<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$arizaIzohi = trim((string) ($_POST['ariza_izohi'] ?? ''));
$xato = '';
$xabar = '';
$arizaSorovi = $pdo->prepare('SELECT holat, ariza_izohi FROM oqituvchi_arizalari WHERE foydalanuvchi_id = :user_id LIMIT 1');
$arizaSorovi->execute(['user_id' => (int) $_SESSION['user_id']]);
$ariza = $arizaSorovi->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xato = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif ($ariza && $ariza['holat'] === 'pending') {
        $xato = 'Arizangiz allaqachon administrator ko‘rigida.';
    } elseif (mb_strlen($arizaIzohi) > 2000) {
        $xato = 'Izoh 2000 belgidan oshmasin.';
    } else {
        $arizaSaqlash = $pdo->prepare(
            "INSERT INTO oqituvchi_arizalari (foydalanuvchi_id, ariza_izohi, holat)
             VALUES (:user_id, :reason, 'pending')
             ON DUPLICATE KEY UPDATE ariza_izohi = VALUES(ariza_izohi), holat = 'pending',
                 korib_chiqqan_id = NULL, korib_chiqqan_vaqt = NULL, yaratilgan_vaqt = CURRENT_TIMESTAMP"
        );
        $arizaSaqlash->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'reason' => $arizaIzohi !== '' ? $arizaIzohi : null,
        ]);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $xabar = 'O‘qituvchi bo‘lish so‘rovingiz adminga yuborildi.';
        $ariza = ['holat' => 'pending', 'ariza_izohi' => $arizaIzohi];
    }
}

function arizaXavfsiz(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>O‘qituvchilik so‘rovi — Bilim Yo‘li</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:760px">
    <a href="../talaba/index.php">← Talaba kabinetiga qaytish</a>
    <section class="card shadow-sm mt-3"><div class="card-body p-4">
        <h1 class="h3 fw-bold">O‘qituvchi bo‘lish uchun so‘rov</h1>
        <p class="text-secondary">Arizani administrator ko‘rib chiqadi. Tasdiqlansa, shu akkauntingiz o‘qituvchi huquqiga o‘tadi.</p>
        <?php if ($xabar): ?><div class="alert alert-success"><?= arizaXavfsiz($xabar) ?></div><?php endif; ?>
        <?php if ($xato): ?><div class="alert alert-danger"><?= arizaXavfsiz($xato) ?></div><?php endif; ?>
        <?php if ($ariza && $ariza['holat'] === 'pending'): ?>
            <div class="alert alert-warning mb-0">Arizangiz administrator tasdig‘ini kutmoqda.</div>
        <?php elseif ($ariza && $ariza['holat'] === 'approved'): ?>
            <div class="alert alert-success mb-0">Ariza tasdiqlangan. Qayta kirganingizda o‘qituvchi kabineti ochiladi.</div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= arizaXavfsiz((string) $_SESSION['csrf_token']) ?>">
                <label class="form-label" for="ariza_izohi">Tajriba va o‘qitmoqchi bo‘lgan yo‘nalishingiz</label>
                <textarea class="form-control" id="ariza_izohi" name="ariza_izohi" rows="5" maxlength="2000"><?= arizaXavfsiz($arizaIzohi) ?></textarea>
                <button class="btn btn-primary mt-3" type="submit">Adminga so‘rov yuborish</button>
            </form>
        <?php endif; ?>
    </div></section>
</main>
</body>
</html>
