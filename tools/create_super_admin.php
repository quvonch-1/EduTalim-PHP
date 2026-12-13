<?php
declare(strict_types=1);

// Bu fayl faqat buyruq satridan birinchi super administratorni yaratadi.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60-betlar — prepare() va execute().
$ustunSorovi = $pdo->query(
    "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'foydalanuvchilar' AND COLUMN_NAME = 'rol'"
);
$ustunTuri = $ustunSorovi->fetchColumn();
if (!$ustunTuri) {
    fwrite(STDERR, "foydalanuvchilar jadvali topilmadi. Avval bilim_yoli bazasini yarating.\n");
    exit(1);
}

if (!str_contains($ustunTuri, "'super_admin'")) {
    $pdo->exec(
        "ALTER TABLE foydalanuvchilar
         MODIFY rol ENUM('student', 'teacher', 'admin', 'super_admin')
         NOT NULL DEFAULT 'student'"
    );
}

$borSorovi = $pdo->query("SELECT COUNT(*) FROM foydalanuvchilar WHERE rol = 'super_admin'");
if ((int) $borSorovi->fetchColumn() > 0) {
    fwrite(STDOUT, "Super administrator allaqachon mavjud.\n");
    exit(0);
}

function terminaldanOlish(string $savol): string
{
    fwrite(STDOUT, $savol);
    return trim((string) fgets(STDIN));
}

$ism = terminaldanOlish('Super administrator ismi: ');
$familiya = terminaldanOlish('Familiyasi: ');
$elektronPochta = strtolower(terminaldanOlish('Elektron pochtasi: '));
$parol = terminaldanOlish('Paroli (kamida 12 belgi): ');

if ($ism === '' || $familiya === '' || !filter_var($elektronPochta, FILTER_VALIDATE_EMAIL) || strlen($parol) < 12) {
    fwrite(STDERR, "Ma’lumotlar noto‘g‘ri yoki parol 12 belgidan kam. Skriptni qayta ishga tushiring.\n");
    exit(1);
}

$tekshir = $pdo->prepare('SELECT id FROM foydalanuvchilar WHERE elektron_pochta = :elektron_pochta LIMIT 1');
$tekshir->execute(['elektron_pochta' => $elektronPochta]);
if ($tekshir->fetch()) {
    fwrite(STDERR, "Bu elektron pochta allaqachon ishlatilgan. Boshqa manzil kiriting.\n");
    exit(1);
}

// password_hash() kitobdagi MD5 misolidan xavfsizroq zamonaviy usul; kitob PDF 124-betida MD5 misoli bor.
$parolXeshi = password_hash($parol, PASSWORD_DEFAULT);
$qoshish = $pdo->prepare(
    "INSERT INTO foydalanuvchilar (ism, familiya, elektron_pochta, parol_xeshi, rol, holat)
     VALUES (:ism, :familiya, :elektron_pochta, :parol_xeshi, 'super_admin', 'active')"
);
$qoshish->execute([
    'ism' => $ism,
    'familiya' => $familiya,
    'elektron_pochta' => $elektronPochta,
    'parol_xeshi' => $parolXeshi,
]);

fwrite(STDOUT, "Super administrator hisobi yaratildi. Endi shu elektron pochta va parol bilan tizimga kiring.\n");
