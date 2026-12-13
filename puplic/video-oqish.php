<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['student', 'teacher', 'admin', 'super_admin'], true)) {
    http_response_code(403);
    exit('Videoni ko‘rish uchun tizimga kiring.');
}
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/oqituvchi/kurs-huquqi.php';
$darsId = filter_input(INPUT_GET, 'dars_id', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['user_id'];
$userRole = (string) $_SESSION['user_role'];
if ($userRole === 'student') {
    $sorov = $pdo->prepare(
        "SELECT l.video_manzili FROM darslar l
         INNER JOIN kurslar c ON c.id = l.kurs_id
         INNER JOIN kursga_yozilishlar e ON e.kurs_id = c.id
         WHERE l.id = :lesson_id AND e.talaba_id = :student_id
           AND e.holat IN ('active', 'completed') AND l.holat = 'published'
           AND (l.oqituvchi_id = c.oqituvchi_id OR l.oqituvchi_id = e.oqituvchi_id)
           AND c.holat = 'approved' LIMIT 1"
    );
    $sorov->execute(['lesson_id' => $darsId ?: 0, 'student_id' => $userId]);
} else {
    $sql = "SELECT l.video_manzili FROM darslar l INNER JOIN kurslar c ON c.id = l.kurs_id
            WHERE l.id = :lesson_id AND l.holat = 'published' AND c.holat = 'approved' AND " . oqituvchiKursSharti('c');
    $parametrlar = oqituvchiKursParametrlari($userId);
    $parametrlar['lesson_id'] = $darsId ?: 0;
    if ($userRole === 'teacher') {
        $sql .= ' AND l.oqituvchi_id = :lesson_teacher_id';
        $parametrlar['lesson_teacher_id'] = $userId;
    }
    $sorov = $pdo->prepare($sql . ' LIMIT 1');
    $sorov->execute($parametrlar);
}
$dars = $sorov->fetch();
if (!$dars || !preg_match('~^fayl:([a-f0-9]{48}\.(mp4|webm|ogv))$~', $dars['video_manzili'], $moslik)) {
    http_response_code(404);
    exit('Video topilmadi.');
}
$nomi = $moslik[1];
$kengaytma = $moslik[2];
$yol = dirname(__DIR__) . '/app/storage/videos/' . $nomi;
if (!is_file($yol)) { http_response_code(404); exit('Video fayli topilmadi.'); }
$mime = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg'][$kengaytma];
$hajm = filesize($yol);
$boshi = 0;
$oxiri = $hajm - 1;
header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('X-Content-Type-Options: nosniff');
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $range)) {
    if ($range[1] === '' && $range[2] !== '') {
        $boshi = max(0, $hajm - (int) $range[2]);
    } else {
        $boshi = (int) ($range[1] ?? 0);
        if (($range[2] ?? '') !== '') { $oxiri = min($oxiri, (int) $range[2]); }
    }
    if ($boshi > $oxiri || $boshi >= $hajm) {
        http_response_code(416);
        header('Content-Range: bytes */' . $hajm);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes {$boshi}-{$oxiri}/{$hajm}");
}
header('Content-Length: ' . ($oxiri - $boshi + 1));
$fayl = fopen($yol, 'rb');
fseek($fayl, $boshi);
$qoldi = $oxiri - $boshi + 1;
while ($qoldi > 0 && !feof($fayl)) {
    $qism = fread($fayl, min(1024 * 1024, $qoldi));
    if ($qism === false || $qism === '') { break; }
    echo $qism;
    $qoldi -= strlen($qism);
    flush();
}
fclose($fayl);
