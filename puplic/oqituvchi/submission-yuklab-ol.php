<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) { http_response_code(403); exit('Bu faylni faqat o‘qituvchi yoki administrator yuklab olishi mumkin.'); }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$userRole = (string) ($_SESSION['user_role'] ?? '');
$sql =
    "SELECT s.fayl_manzili FROM topshiriq_javoblari s
     INNER JOIN vazifalar a ON a.id = s.vazifa_id
     INNER JOIN kurslar c ON c.id = a.kurs_id
     WHERE s.id = :id AND " . oqituvchiKursSharti('c');
if ($userRole === 'teacher') {
    $sql .= " AND a.oqituvchi_id = :task_teacher_id
              AND EXISTS (SELECT 1 FROM kursga_yozilishlar e
                          WHERE e.kurs_id = a.kurs_id AND e.talaba_id = s.talaba_id
                            AND e.oqituvchi_id = :student_teacher_id AND e.holat IN ('active','completed'))";
}
$sorov = $pdo->prepare($sql . ' LIMIT 1');
$parametrlar = oqituvchiKursParametrlari((int) $_SESSION['user_id']);
$parametrlar['id'] = $id ?: 0;
if ($userRole === 'teacher') {
    $parametrlar['task_teacher_id'] = (int) $_SESSION['user_id'];
    $parametrlar['student_teacher_id'] = (int) $_SESSION['user_id'];
}
$sorov->execute($parametrlar);
$ish = $sorov->fetch();
if (!$ish || !preg_match('~^app/storage/submissions/[a-f0-9]{48}\.(pdf|doc|docx|ppt|pptx|zip)$~', $ish['fayl_manzili'])) { http_response_code(404); exit('Fayl topilmadi.'); }
$path = dirname(__DIR__, 2) . '/' . $ish['fayl_manzili'];
if (!is_file($path)) { http_response_code(404); exit('Saqlangan fayl topilmadi.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="talaba-topshirig‘i.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
