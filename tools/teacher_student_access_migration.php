<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Bu sozlash faqat buyruq satrida bajariladi.');
}

require_once __DIR__ . '/../app/config/database.php';

// Ma’lumotlar ustun bor-yo‘qligi tekshirilgach o‘zgartiriladi, shu sababli sozlashni qayta ishlatish mumkin.
$ustunBormi = static function (PDO $pdo, string $jadval, string $ustun): bool {
    $sorov = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name'
    );
    $sorov->execute(['table_name' => $jadval, 'column_name' => $ustun]);
    return (bool) $sorov->fetchColumn();
};

$indeksBormi = static function (PDO $pdo, string $jadval, string $indeks): bool {
    $sorov = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND INDEX_NAME = :index_name'
    );
    $sorov->execute(['table_name' => $jadval, 'index_name' => $indeks]);
    return (bool) $sorov->fetchColumn();
};

$boglanishBormi = static function (PDO $pdo, string $nom): bool {
    $sorov = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = :constraint_name'
    );
    $sorov->execute(['constraint_name' => $nom]);
    return (bool) $sorov->fetchColumn();
};

if (!$ustunBormi($pdo, 'kursga_yozilishlar', 'oqituvchi_id')) {
    $pdo->exec('ALTER TABLE kursga_yozilishlar ADD COLUMN oqituvchi_id INT(10) UNSIGNED NULL AFTER kurs_id');
}
if (!$ustunBormi($pdo, 'darslar', 'oqituvchi_id')) {
    $pdo->exec('ALTER TABLE darslar ADD COLUMN oqituvchi_id INT(10) UNSIGNED NULL AFTER kurs_id');
}
if (!$ustunBormi($pdo, 'vazifalar', 'oqituvchi_id')) {
    $pdo->exec('ALTER TABLE vazifalar ADD COLUMN oqituvchi_id INT(10) UNSIGNED NULL AFTER kurs_id');
}

$pdo->exec("ALTER TABLE kursga_yozilishlar
    MODIFY holat ENUM('pending','active','completed','cancelled') NOT NULL DEFAULT 'pending'");

// Kursda bitta faol o‘qituvchi bo‘lsa, avvalgi dars va topshiriqlar unga tegishli bo‘ladi.
$yagonaOqituvchi = "(
    SELECT a.kurs_id, MIN(a.oqituvchi_id) AS oqituvchi_id
    FROM (
        SELECT c.id AS kurs_id, c.oqituvchi_id
        FROM kurslar c
        INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
        WHERE u.rol = 'teacher' AND u.holat = 'active'
        UNION ALL
        SELECT ko.kurs_id, ko.oqituvchi_id
        FROM kurs_oqituvchilari ko
        INNER JOIN foydalanuvchilar u ON u.id = ko.oqituvchi_id
        WHERE u.rol = 'teacher' AND u.holat = 'active'
    ) a
    GROUP BY a.kurs_id HAVING COUNT(DISTINCT a.oqituvchi_id) = 1
)";
$pdo->exec("UPDATE darslar d
    INNER JOIN kurslar c ON c.id = d.kurs_id
    LEFT JOIN {$yagonaOqituvchi} y ON y.kurs_id = c.id
    SET d.oqituvchi_id = COALESCE(y.oqituvchi_id, c.oqituvchi_id)
    WHERE d.oqituvchi_id IS NULL");
$pdo->exec("UPDATE vazifalar a
    INNER JOIN kurslar c ON c.id = a.kurs_id
    LEFT JOIN {$yagonaOqituvchi} y ON y.kurs_id = c.id
    SET a.oqituvchi_id = IF(a.majburiy = 1, c.oqituvchi_id, COALESCE(y.oqituvchi_id, c.oqituvchi_id))
    WHERE a.oqituvchi_id IS NULL");
$pdo->exec("UPDATE kursga_yozilishlar e
    INNER JOIN kurslar c ON c.id = e.kurs_id
    LEFT JOIN {$yagonaOqituvchi} y ON y.kurs_id = c.id
    SET e.oqituvchi_id = COALESCE(y.oqituvchi_id, IF(EXISTS(
        SELECT 1 FROM foydalanuvchilar u WHERE u.id = c.oqituvchi_id AND u.rol = 'teacher'
    ), c.oqituvchi_id, NULL))
    WHERE e.oqituvchi_id IS NULL AND e.holat IN ('active','completed')");

foreach ([
    ['darslar', 'ix_darslar_oqituvchi_id'],
    ['vazifalar', 'ix_vazifalar_oqituvchi_id'],
    ['kursga_yozilishlar', 'ix_yozilish_oqituvchi_id'],
] as [$jadval, $nom]) {
    if (!$indeksBormi($pdo, $jadval, $nom)) {
        $pdo->exec("ALTER TABLE `{$jadval}` ADD INDEX `{$nom}` (`oqituvchi_id`)");
    }
}

foreach ([
    ['darslar', 'fk_darslar_oqituvchi', 'RESTRICT'],
    ['vazifalar', 'fk_vazifalar_oqituvchi', 'RESTRICT'],
    ['kursga_yozilishlar', 'fk_yozilish_oqituvchi', 'SET NULL'],
] as [$jadval, $nom, $onDelete]) {
    if (!$boglanishBormi($pdo, $nom)) {
        $pdo->exec("ALTER TABLE `{$jadval}`
            ADD CONSTRAINT `{$nom}` FOREIGN KEY (`oqituvchi_id`)
            REFERENCES foydalanuvchilar (`id`) ON DELETE {$onDelete}");
    }
}

$pdo->exec("CREATE TABLE IF NOT EXISTS oqituvchi_arizalari (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    foydalanuvchi_id INT(10) UNSIGNED NOT NULL,
    ariza_izohi TEXT DEFAULT NULL,
    holat ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    korib_chiqqan_id INT(10) UNSIGNED DEFAULT NULL,
    yaratilgan_vaqt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    korib_chiqqan_vaqt DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_oqituvchi_ariza_user (foydalanuvchi_id),
    KEY ix_oqituvchi_arizalari_holat (holat),
    CONSTRAINT fk_oqituvchi_arizalari_user FOREIGN KEY (foydalanuvchi_id) REFERENCES foydalanuvchilar(id) ON DELETE CASCADE,
    CONSTRAINT fk_oqituvchi_arizalari_admin FOREIGN KEY (korib_chiqqan_id) REFERENCES foydalanuvchilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec('ALTER TABLE darslar MODIFY oqituvchi_id INT(10) UNSIGNED NOT NULL');
$pdo->exec('ALTER TABLE vazifalar MODIFY oqituvchi_id INT(10) UNSIGNED NOT NULL');

echo "Ruxsatlar sozlandi: dars/vazifa muallifi, talaba-o‘qituvchi bog‘lanishi, kursga yozilish so‘rovi va o‘qituvchi arizasi.\n";
