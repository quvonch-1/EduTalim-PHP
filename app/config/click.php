<?php
declare(strict_types=1);

// Click merchant ma’lumotlari provayderdan olingandan keyin shu joyga kiritiladi.
// Hozir bo‘sh qoldirilgan: haqiqiy to‘lov hisob-kitobini boshlamaydi.
$sozlamalar = [
    'service_id' => getenv('CLICK_SERVICE_ID') ?: '',
    'merchant_id' => getenv('CLICK_MERCHANT_ID') ?: '',
    'secret_key' => getenv('CLICK_SECRET_KEY') ?: '',
    'checkout_url' => 'https://my.click.uz/services/pay',
    'public_base_url' => rtrim((string) (getenv('EDUTALIM_PUBLIC_URL') ?: ''), '/'),
];

// Oson sozlash uchun maxfiy qiymatlarni ochiq papkadan tashqaridagi mahalliy fayldan ham o‘qiydi.
$mahalliyFayl = __DIR__ . '/click.local.php';
if (is_file($mahalliyFayl)) {
    $mahalliySozlama = require $mahalliyFayl;
    if (is_array($mahalliySozlama)) {
        $sozlamalar = array_merge($sozlamalar, $mahalliySozlama);
    }
}
return $sozlamalar;
