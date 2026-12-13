<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu o‘zgartirish faqat buyruq satridan bajariladi.\n");
}

require_once __DIR__ . '/../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 55–60-betlar — ustunlarni tekshirish va SQL so‘rovlari.
$ustunlar = [];
foreach ($pdo->query('SHOW COLUMNS FROM bellashuvlar')->fetchAll() as $ustun) {
    $ustunlar[$ustun['Field']] = true;
}

if (!isset($ustunlar['sinov_id'])) {
    $pdo->exec('ALTER TABLE bellashuvlar ADD COLUMN sinov_id INT UNSIGNED NULL AFTER kurs_id');
}
if (!isset($ustunlar['boshlovchi_balli'])) {
    $pdo->exec('ALTER TABLE bellashuvlar ADD COLUMN boshlovchi_balli DECIMAL(8,2) NULL AFTER golib_id');
}
if (!isset($ustunlar['raqib_balli'])) {
    $pdo->exec('ALTER TABLE bellashuvlar ADD COLUMN raqib_balli DECIMAL(8,2) NULL AFTER boshlovchi_balli');
}

$indeks = $pdo->query("SHOW INDEX FROM bellashuvlar WHERE Key_name = 'fk_duel_test'")->fetch();
if (!$indeks) {
    $pdo->exec('ALTER TABLE bellashuvlar ADD INDEX fk_bellashuv_sinov (sinov_id)');
    $pdo->exec('ALTER TABLE bellashuvlar ADD CONSTRAINT fk_bellashuv_sinov FOREIGN KEY (sinov_id) REFERENCES testlar(id) ON DELETE SET NULL');
}

echo "Bellashuvlar jadvali yangilandi.\n";
