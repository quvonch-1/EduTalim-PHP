<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)) {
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
    $arizaId = filter_input(INPUT_POST, 'ariza_id', FILTER_VALIDATE_INT) ?: 0;
    $amal = (string) ($_POST['amal'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xato = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } elseif (!$arizaId || !in_array($amal, ['approve', 'reject'], true)) {
        $xato = 'Ariza yoki amal noto‘g‘ri.';
    } else {
        try {
            $pdo->beginTransaction();
            $arizaTekshirish = $pdo->prepare(
                "SELECT foydalanuvchi_id FROM oqituvchi_arizalari WHERE id = :id AND holat = 'pending' FOR UPDATE"
            );
            $arizaTekshirish->execute(['id' => $arizaId]);
            $ariza = $arizaTekshirish->fetch();
            if (!$ariza) {
                throw new RuntimeException('Ariza topilmadi yoki allaqachon ko‘rib chiqilgan.');
            }
            if ($amal === 'approve') {
                $rolYangilash = $pdo->prepare(
                    "UPDATE foydalanuvchilar SET rol = 'teacher', holat = 'active'
                     WHERE id = :user_id AND rol = 'student' AND holat = 'active'"
                );
                $rolYangilash->execute(['user_id' => (int) $ariza['foydalanuvchi_id']]);
                if ($rolYangilash->rowCount() !== 1) {
                    throw new RuntimeException('Foydalanuvchi talaba va faol holatda emas; vazifasi o‘zgartirilmadi.');
                }
                $yangiHolat = 'approved';
            } else {
                $yangiHolat = 'rejected';
            }
            $arizaYangilash = $pdo->prepare(
                'UPDATE oqituvchi_arizalari SET holat = :status, korib_chiqqan_id = :admin_id,
                    korib_chiqqan_vaqt = NOW() WHERE id = :id'
            );
            $arizaYangilash->execute([
                'status' => $yangiHolat,
                'admin_id' => (int) $_SESSION['user_id'],
                'id' => $arizaId,
            ]);
            $pdo->commit();
            $xabar = $amal === 'approve' ? 'Ariza tasdiqlandi, foydalanuvchi o‘qituvchi bo‘ldi.' : 'Ariza rad etildi.';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $xatoObj) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $xato = $xatoObj instanceof RuntimeException ? $xatoObj->getMessage() : 'Arizani saqlashda xato yuz berdi.';
            if (!($xatoObj instanceof RuntimeException)) {
                error_log('O‘qituvchi arizasini ko‘rish xatosi: ' . $xatoObj->getMessage());
            }
        }
    }
}

$sorov = $pdo->query(
    'SELECT a.id, a.ariza_izohi, a.holat, a.yaratilgan_vaqt,
            u.id AS user_id, u.ism, u.familiya, u.elektron_pochta
     FROM oqituvchi_arizalari a INNER JOIN foydalanuvchilar u ON u.id = a.foydalanuvchi_id
     ORDER BY (a.holat = \'pending\') DESC, a.yaratilgan_vaqt DESC'
);
$arizalar = $sorov->fetchAll();
function arizaniChiqar(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>O‘qituvchi arizalari — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light">
<nav class="navbar bg-white border-bottom"><div class="container"><a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li · Boshqaruv</a><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="biriktirishlar.php">Biriktirishlar</a><a class="btn btn-outline-danger" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">O‘qituvchi bo‘lish arizalari</h1><p class="text-secondary">Talaba yuborgan so‘rovni tekshiring va tasdiqlang yoki rad eting.</p>
<?php if ($xabar): ?><div class="alert alert-success"><?= arizaniChiqar($xabar) ?></div><?php endif; ?><?php if ($xato): ?><div class="alert alert-danger"><?= arizaniChiqar($xato) ?></div><?php endif; ?>
<?php if (!$arizalar): ?><div class="alert alert-info">Hozircha o‘qituvchi bo‘lish so‘rovi yo‘q.</div><?php else: ?><div class="row row-cols-1 row-cols-lg-2 g-3">
<?php foreach ($arizalar as $ariza): ?><div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between gap-2"><h2 class="h5 fw-bold"><?= arizaniChiqar($ariza['ism'] . ' ' . $ariza['familiya']) ?></h2><span class="badge text-bg-<?= $ariza['holat'] === 'pending' ? 'warning' : ($ariza['holat'] === 'approved' ? 'success' : 'secondary') ?>"><?= arizaniChiqar(['pending' => 'Kutilmoqda', 'approved' => 'Tasdiqlandi', 'rejected' => 'Rad etildi'][$ariza['holat']] ?? 'Noma’lum') ?></span></div><p class="small text-secondary"><?= arizaniChiqar($ariza['elektron_pochta']) ?> · <?= arizaniChiqar(date('d.m.Y H:i', strtotime($ariza['yaratilgan_vaqt']))) ?></p><p><?= nl2br(arizaniChiqar($ariza['ariza_izohi'] ?? 'Izoh qoldirilmagan.')) ?></p>
<?php if ($ariza['holat'] === 'pending'): ?><form method="post" class="d-flex gap-2"><input type="hidden" name="csrf_token" value="<?= arizaniChiqar($_SESSION['csrf_token']) ?>"><input type="hidden" name="ariza_id" value="<?= (int) $ariza['id'] ?>"><button class="btn btn-success" name="amal" value="approve" type="submit">O‘qituvchi qilish</button><button class="btn btn-outline-danger" name="amal" value="reject" type="submit">Rad etish</button></form><?php endif; ?>
</div></article></div><?php endforeach; ?></div><?php endif; ?></main></body></html>
