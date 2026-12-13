<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu migratsiya faqat buyruq satridan ishlaydi.\n");
}

require_once __DIR__ . '/../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 55–60-betlar — PDO va tayyorlangan SQL so‘rovlari.
// Kurs yangiliklari jadvali Bilim Yo‘li loyihasining o‘z talabiga moslab tuzildi.
$pdo->exec("CREATE TABLE IF NOT EXISTS kurs_yangiliklari (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    kurs_id INT(10) UNSIGNED NOT NULL,
    oqituvchi_id INT(10) UNSIGNED NOT NULL,
    sarlavha VARCHAR(190) NOT NULL,
    matn TEXT NOT NULL,
    holat ENUM('published','hidden') NOT NULL DEFAULT 'published',
    yaratilgan_vaqt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    yangilangan_vaqt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_kurs_yangiliklari_kurs (kurs_id, holat, yaratilgan_vaqt),
    KEY ix_kurs_yangiliklari_oqituvchi (oqituvchi_id),
    CONSTRAINT fk_kurs_yangiliklari_kurs FOREIGN KEY (kurs_id) REFERENCES kurslar(id) ON DELETE CASCADE,
    CONSTRAINT fk_kurs_yangiliklari_oqituvchi FOREIGN KEY (oqituvchi_id) REFERENCES foydalanuvchilar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "Kurs yangiliklari jadvali tayyor.\n";
