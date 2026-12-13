<?php
declare(strict_types=1);
session_start();

// Faylni faqat tizimga kirgan talaba yuklab olishi mumkin.
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['student', 'teacher', 'admin', 'super_admin'], true)) {
    header('Location: auth/login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/oqituvchi/kurs-huquqi.php';

$materialId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$materialId) {
    http_response_code(404);
    exit('Fayl topilmadi.');
}

$userId = (int) $_SESSION['user_id'];
$userRole = (string) $_SESSION['user_role'];
if ($userRole === 'student') {
    // Talabaning kursga yozilgani va darsning e’lon qilinganini tekshiramiz.
    $sorov = $pdo->prepare(
        "SELECT lm.asl_fayl_nomi, lm.saqlangan_manzil
         FROM dars_materiallari lm
         INNER JOIN darslar l ON l.id = lm.dars_id
         INNER JOIN kurslar c ON c.id = l.kurs_id
         INNER JOIN kursga_yozilishlar e ON e.kurs_id = c.id
         WHERE lm.id = :material_id
           AND e.talaba_id = :student_id
           AND e.holat IN ('active', 'completed')
           AND l.holat = 'published'
           AND (l.oqituvchi_id = c.oqituvchi_id OR l.oqituvchi_id = e.oqituvchi_id)
           AND c.holat = 'approved'
         LIMIT 1"
    );
    $sorov->execute(['material_id' => $materialId, 'student_id' => $userId]);
} else {
    $sql = "SELECT lm.asl_fayl_nomi, lm.saqlangan_manzil
            FROM dars_materiallari lm
            INNER JOIN darslar l ON l.id = lm.dars_id
            INNER JOIN kurslar c ON c.id = l.kurs_id
            WHERE lm.id = :material_id AND l.holat = 'published' AND c.holat = 'approved'
              AND " . oqituvchiKursSharti('c');
    $parametrlar = oqituvchiKursParametrlari($userId);
    $parametrlar['material_id'] = $materialId;
    if ($userRole === 'teacher') {
        $sql .= ' AND l.oqituvchi_id = :lesson_teacher_id';
        $parametrlar['lesson_teacher_id'] = $userId;
    }
    $sorov = $pdo->prepare($sql . ' LIMIT 1');
    $sorov->execute($parametrlar);
}
$material = $sorov->fetch();

if (!$material) {
    http_response_code(404);
    exit('Fayl topilmadi yoki sizda uni olish huquqi yo‘q.');
}

// Fayllar ommaviy papkada emas, loyiha ichidagi app/storage/materials papkasida saqlanadi.
$loyihaIldizi = dirname(__DIR__);
$saqlashPapkasi = realpath($loyihaIldizi . '/app/storage/materials');
$nisbiyYol = str_replace('\\', '/', (string) $material['saqlangan_manzil']);
$oldQism = 'app/storage/materials/';
if (str_starts_with($nisbiyYol, $oldQism)) {
    $nisbiyYol = substr($nisbiyYol, strlen($oldQism));
}

if (!$saqlashPapkasi || $nisbiyYol === '' || str_starts_with($nisbiyYol, '/')
    || preg_match('~(^|/)\.\.(/|$)~', $nisbiyYol)) {
    http_response_code(404);
    exit('Fayl topilmadi.');
}

$faylYoli = realpath($saqlashPapkasi . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $nisbiyYol));
if (!$faylYoli || !is_file($faylYoli)
    || !str_starts_with($faylYoli, $saqlashPapkasi . DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    exit('Fayl topilmadi.');
}

$faylNomi = str_replace(["\r", "\n", '"'], '', (string) $material['asl_fayl_nomi']);
header('Content-Type: application/octet-stream');
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($faylNomi));
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($faylYoli));
readfile($faylYoli);
exit;
