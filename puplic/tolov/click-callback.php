<?php
declare(strict_types=1);

// Click Shop API Prepare/Complete callbacklari.
// Click Shop API Prepare/Complete: Complete imzosida merchant_prepare_id ham qatnashadi.
require_once __DIR__ . '/../../app/config/database.php';
$click = require __DIR__ . '/../../app/config/click.php';
header('Content-Type: application/json; charset=utf-8');

function clickJavob(int $xato, string $izoh, array $qoshimcha = []): void
{
    echo json_encode($qoshimcha + ['error' => $xato, 'error_note' => $izoh], JSON_UNESCAPED_UNICODE);
    exit;
}

$p = $_POST;
$clickId = trim((string) ($p['click_trans_id'] ?? ''));
$serviceId = trim((string) ($p['service_id'] ?? ''));
$buyurtmaId = filter_var($p['merchant_trans_id'] ?? null, FILTER_VALIDATE_INT);
$summa = trim((string) ($p['summa'] ?? ''));
$amal = filter_var($p['action'] ?? null, FILTER_VALIDATE_INT);
$imzoVaqti = trim((string) ($p['sign_time'] ?? ''));
$berilganImzo = strtolower(trim((string) ($p['sign_string'] ?? '')));

if (!$click['secret_key'] || !$click['service_id'] || !hash_equals((string) $click['service_id'], $serviceId)) {
    clickJavob(-1, 'Click sozlamalari noto‘g‘ri.');
}
if (!$buyurtmaId || $clickId === '' || !is_numeric($summa) || (float) $summa <= 0 || !in_array($amal, [0, 1], true)) {
    clickJavob(-8, 'So‘rov ma’lumotlari noto‘g‘ri.');
}

$tayyorlovId = filter_var($p['merchant_prepare_id'] ?? null, FILTER_VALIDATE_INT);
if ($amal === 1 && (!$tayyorlovId || $tayyorlovId !== $buyurtmaId)) {
    clickJavob(-8, 'To‘lovni tayyorlash identifikatori mos kelmadi.');
}
$imzoAsosi = $clickId . $serviceId . $click['secret_key'] . $buyurtmaId;
if ($amal === 1) {
    $imzoAsosi .= (string) $tayyorlovId;
}
$kutilganImzo = md5($imzoAsosi . $summa . $amal . $imzoVaqti);
if ($berilganImzo === '' || !hash_equals($kutilganImzo, $berilganImzo)) {
    clickJavob(-1, 'Imzo tekshiruvidan o‘tmadi.');
}
try {
    $pdo->beginTransaction();
    $sorov = $pdo->prepare(
        'SELECT p.id, p.talaba_id, p.kurs_id, p.summa, p.holat, p.tashqi_tolov_id
         FROM tolovlar p WHERE p.id = :id AND p.tolov_xizmati = \'Click\' FOR UPDATE'
    );
    $sorov->execute(['id' => $buyurtmaId]);
    $tolov = $sorov->fetch();
    if (!$tolov) {
        $pdo->rollBack();
        clickJavob(-5, 'Buyurtma topilmadi.');
    }
    if (abs((float) $tolov['summa'] - (float) $summa) > 0.001) {
        $pdo->rollBack();
        clickJavob(-2, 'To‘lov summasi mos kelmadi.');
    }

    if ($amal === 0) {
        if ((int) ($p['error'] ?? 0) < 0) {
            $pdo->rollBack();
            clickJavob(-9, 'Click buyurtmani to‘lovga qabul qilmadi.');
        }
        if ($tolov['holat'] !== 'pending') {
            $pdo->rollBack();
            clickJavob(-4, 'Buyurtma to‘lov uchun ochiq emas.');
        }
        $pdo->commit();
        clickJavob(0, 'Buyurtma tayyor.', [
            'click_trans_id' => $clickId,
            'merchant_trans_id' => (string) $tolov['id'],
            'merchant_prepare_id' => (int) $tolov['id'],
        ]);
    }

    if ((int) ($p['error'] ?? 0) < 0) {
        if ($tolov['holat'] === 'pending') {
            $yangilash = $pdo->prepare("UPDATE tolovlar SET holat = 'failed' WHERE id = :id AND holat = 'pending'");
            $yangilash->execute(['id' => $buyurtmaId]);
        }
        $pdo->commit();
        clickJavob(0, 'Bekor qilingan to‘lov qayd etildi.', [
            'click_trans_id' => $clickId,
            'merchant_trans_id' => (string) $tolov['id'],
            'merchant_confirm_id' => (int) $tolov['id'],
        ]);
    }

    if ($tolov['holat'] === 'paid') {
        if ((string) $tolov['tashqi_tolov_id'] !== $clickId) {
            $pdo->rollBack();
            clickJavob(-4, 'Buyurtma boshqa Click tranzaksiyasi bilan to‘langan.');
        }
        $pdo->commit();
        clickJavob(0, 'To‘lov oldin tasdiqlangan.', [
            'click_trans_id' => $clickId,
            'merchant_trans_id' => (string) $tolov['id'],
            'merchant_confirm_id' => (int) $tolov['id'],
        ]);
    }
    if ($tolov['holat'] !== 'pending') {
        $pdo->rollBack();
        clickJavob(-4, 'Buyurtma yakunlangan yoki bekor qilingan.');
    }

    $ustozUlushi = round((float) $tolov['summa'] * 0.60, 2);
    $platformaUlushi = round((float) $tolov['summa'] - $ustozUlushi, 2);
    $tasdiqlash = $pdo->prepare(
        "UPDATE tolovlar SET holat = 'paid', tashqi_tolov_id = :provider_payment_id,
                oqituvchi_ulushi = :teacher_share, platforma_ulushi = :platform_share, tolangan_vaqt = NOW()
         WHERE id = :id AND holat = 'pending'"
    );
    $tasdiqlash->execute([
        'provider_payment_id' => $clickId,
        'teacher_share' => $ustozUlushi,
        'platform_share' => $platformaUlushi,
        'id' => $buyurtmaId,
    ]);
    if ($tasdiqlash->rowCount() !== 1) {
        throw new RuntimeException('To‘lov holati o‘zgarmadi.');
    }
    $yozuv = $pdo->prepare(
        "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, oqituvchi_id, holat)
         SELECT :student_id, c.id,
                CASE WHEN egasi.rol = 'teacher' AND egasi.holat = 'active' THEN c.oqituvchi_id
                     ELSE (SELECT MIN(ko.oqituvchi_id) FROM kurs_oqituvchilari ko
                           JOIN foydalanuvchilar o ON o.id = ko.oqituvchi_id
                           WHERE ko.kurs_id = c.id AND o.rol = 'teacher' AND o.holat = 'active') END,
                'active'
         FROM kurslar c JOIN foydalanuvchilar egasi ON egasi.id = c.oqituvchi_id
         WHERE c.id = :course_id
         ON DUPLICATE KEY UPDATE holat = 'active', oqituvchi_id = COALESCE(oqituvchi_id, VALUES(oqituvchi_id))"
    );
    $yozuv->execute(['student_id' => $tolov['talaba_id'], 'course_id' => $tolov['kurs_id']]);
    $pdo->commit();
    clickJavob(0, 'To‘lov tasdiqlandi.', [
        'click_trans_id' => $clickId,
        'merchant_trans_id' => (string) $tolov['id'],
        'merchant_confirm_id' => (int) $tolov['id'],
    ]);
} catch (Throwable $xato) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Click callback xatosi: ' . $xato->getMessage());
    clickJavob(-7, 'Buyurtmani yangilab bo‘lmadi.');
}
