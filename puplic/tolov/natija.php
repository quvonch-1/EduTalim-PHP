<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$sorov = $pdo->prepare(
    'SELECT p.holat, p.summa, c.nomi FROM tolovlar p
     INNER JOIN kurslar c ON c.id = p.kurs_id
     WHERE p.id = :id AND p.talaba_id = :student_id AND p.tolov_xizmati = \'Click\' LIMIT 1'
);
$sorov->execute(['id' => $id ?: 0, 'student_id' => (int) $_SESSION['user_id']]);
$tolov = $sorov->fetch();
if (!$tolov) {
    http_response_code(404);
    exit('To‘lov buyurtmasi topilmadi.');
}
$matn = $tolov['holat'] === 'paid'
    ? 'Click to‘lovni tasdiqladi. Kurs sizning ta’limingizga qo‘shildi.'
    : 'Click natijani hali yubormadi. To‘lov holatini birozdan keyin yangilang.';
?>
<!doctype html>
<html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>To‘lov holati — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5" style="max-width:700px"><section class="card shadow-sm"><div class="card-body p-4"><h1 class="h3">To‘lov holati</h1><p><?= htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><p>Kurs: <strong><?= htmlspecialchars($tolov['nomi'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p><p>Summa: <strong><?= number_format((float) $tolov['summa'], 0, ',', ' ') ?> so‘m</strong></p><a class="btn btn-primary" href="../talaba/index.php">Mening ta’limimga o‘tish</a><a class="btn btn-outline-secondary ms-2" href="?id=<?= (int) $id ?>">Holatni yangilash</a></div></section></main></body></html>
