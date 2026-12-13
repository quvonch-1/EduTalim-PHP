<?php
declare(strict_types=1);

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 55–60-betlar — MySQL so‘rovlari.
// Jadval va ustunlarning o‘zbekcha nomlari ushbu loyihaning bazasiga moslandi.
require_once __DIR__ . '/../app/config/database.php';

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS jonli_darslar (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        kurs_id INT UNSIGNED NOT NULL,
        oqituvchi_id INT UNSIGNED NOT NULL,
        sarlavha VARCHAR(190) NOT NULL,
        platforma ENUM('zoom', 'google_meet', 'other') NOT NULL DEFAULT 'other',
        uchrashuv_manzili VARCHAR(500) NOT NULL,
        boshlanish_vaqti DATETIME NOT NULL,
        tavsif TEXT NULL,
        holat ENUM('scheduled', 'cancelled') NOT NULL DEFAULT 'scheduled',
        yaratilgan_vaqt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY ix_jonli_dars_kurs_vaqt (kurs_id, boshlanish_vaqti),
        KEY ix_jonli_dars_oqituvchi (oqituvchi_id),
        CONSTRAINT fk_jonli_dars_kurs FOREIGN KEY (kurs_id) REFERENCES kurslar(id) ON DELETE CASCADE,
        CONSTRAINT fk_jonli_dars_oqituvchi FOREIGN KEY (oqituvchi_id) REFERENCES foydalanuvchilar(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

echo "Jonli darslar jadvali tayyor.\n";
