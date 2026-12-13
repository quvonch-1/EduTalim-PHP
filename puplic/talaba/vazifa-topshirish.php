<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$vazifaId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vazifaId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}
$xatolar = [];
$muvaffaqiyat = '';
$izoh = trim((string) ($_POST['izoh'] ?? ''));

// Vazifa talaba yozilgan kursga tegishli ekanini server tekshiradi.
$vazifaSorovi = $pdo->prepare(
    "SELECT a.id, a.nomi, a.topshiriq_matni, a.topshirish_muddati, a.maksimal_ball, c.nomi AS course_title
     FROM vazifalar a INNER JOIN kurslar c ON c.id = a.kurs_id
     INNER JOIN kursga_yozilishlar e ON e.kurs_id = c.id
     WHERE a.id = :assignment_id AND e.talaba_id = :student_id
        AND e.holat IN ('active', 'completed') AND c.holat = 'approved'
         AND (a.majburiy = 1
              OR (e.oqituvchi_id IS NOT NULL AND a.oqituvchi_id = e.oqituvchi_id)
              OR (e.oqituvchi_id IS NULL AND a.oqituvchi_id = c.oqituvchi_id)) LIMIT 1"
);
$vazifaSorovi->execute(['assignment_id' => $vazifaId ?: 0, 'student_id' => (int) $_SESSION['user_id']]);
$vazifa = $vazifaSorovi->fetch();
if (!$vazifa) {
    http_response_code(404);
    exit('Vazifa topilmadi yoki siz bu kursga yozilmagansiz.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xatolar[] = 'So‘rov tasdiqlanmadi. Sahifani yangilang.';
    }
    $fayl = $_FILES['vazifa_fayli'] ?? null;
    $ruxsatEtganTurlar = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
    ];
    if (!$fayl || $fayl['error'] !== UPLOAD_ERR_OK) {
        $xatolar[] = 'Topshiriq faylini tanlang va qayta yuboring.';
    } elseif ($fayl['size'] > 25 * 1024 * 1024) {
        $xatolar[] = 'Fayl hajmi 25 MB dan oshmasligi kerak.';
    } else {
        $kengaytma = strtolower(pathinfo($fayl['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fayl['tmp_name']);
        if (!isset($ruxsatEtganTurlar[$kengaytma]) || !in_array($mime, $ruxsatEtganTurlar[$kengaytma], true)) {
            $xatolar[] = 'Faqat PDF, Word, PowerPoint yoki ZIP faylini yuborish mumkin.';
        }
    }
    if (!$xatolar) {
        $papka = dirname(__DIR__, 2) . '/app/storage/submissions';
        if (!is_dir($papka) && !mkdir($papka, 0770, true) && !is_dir($papka)) {
            $xatolar[] = 'Topshiriq fayli uchun saqlash joyi tayyorlanmadi.';
        } else {
            $saqlanganNomi = bin2hex(random_bytes(24)) . '.' . $kengaytma;
            $saqlanganYol = $papka . '/' . $saqlanganNomi;
            if (!move_uploaded_file($fayl['tmp_name'], $saqlanganYol)) {
                $xatolar[] = 'Faylni saqlab bo‘lmadi. Qayta urinib ko‘ring.';
            } else {
                try {
                    $kech = $vazifa['topshirish_muddati'] && strtotime($vazifa['topshirish_muddati']) < time();
                    $qoshish = $pdo->prepare(
                        'INSERT INTO topshiriq_javoblari (vazifa_id, talaba_id, fayl_manzili, talaba_izohi, holat)
                         VALUES (:assignment_id, :student_id, :file_path, :student_comment, :status)'
                    );
                    $qoshish->execute([
                        'assignment_id' => (int) $vazifa['id'],
                        'student_id' => (int) $_SESSION['user_id'],
                        'file_path' => 'app/storage/submissions/' . $saqlanganNomi,
                        'student_comment' => $izoh !== '' ? $izoh : null,
                        'status' => $kech ? 'late' : 'submitted',
                    ]);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: vazifalar.php?yuborildi=1');
                    exit;
                } catch (Throwable $xato) {
                    if (is_file($saqlanganYol)) {
                        unlink($saqlanganYol);
                    }
                    error_log('Talaba topshirig‘ini saqlash xatosi: ' . $xato->getMessage());
                    $xatolar[] = 'Topshiriq saqlanmadi. Qayta urinib ko‘ring.';
                }
            }
        }
    }
}

function xavfsizVazifa(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vazifani topshirish — Bilim Yo‘li</title>
<!-- Forma elementlari: WEB TEXNOLOGIYALARDAN1.pdf, 106–112-betlar; serverga fayl yuborish EduTalim uchun moslangan. -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><main class="container py-5" style="max-width:800px"><a href="vazifalar.php">← Vazifalarga qaytish</a><section class="card shadow-sm mt-3"><div class="card-body p-4">
<h1 class="h3 fw-bold">Vazifani topshirish</h1><p class="text-secondary">Kurs: <?= xavfsizVazifa($vazifa['course_title']) ?></p><h2 class="h5"><?= xavfsizVazifa($vazifa['nomi']) ?></h2><p><?= nl2br(xavfsizVazifa($vazifa['topshiriq_matni'])) ?></p>
<p class="small text-secondary">Muddat: <?= $vazifa['topshirish_muddati'] ? xavfsizVazifa(date('d.m.Y H:i', strtotime($vazifa['topshirish_muddati']))) : 'Belgilanmagan' ?></p>
<?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($xatolar as $xato): ?><li><?= xavfsizVazifa($xato) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= (int) $vazifa['id'] ?>"><input type="hidden" name="csrf_token" value="<?= xavfsizVazifa($_SESSION['csrf_token']) ?>">
<div class="mb-3"><label for="izoh" class="form-label">O‘qituvchiga izoh</label><textarea class="form-control" id="izoh" name="izoh" rows="3"><?= xavfsizVazifa($izoh) ?></textarea></div>
<div class="mb-3"><label for="vazifa_fayli" class="form-label">Bajarilgan ish fayli</label><input class="form-control" type="file" id="vazifa_fayli" name="vazifa_fayli" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" required><div class="form-text">PDF, Word, PowerPoint yoki ZIP; 25 MB gacha.</div></div>
<button class="btn btn-primary" type="submit">O‘qituvchiga yuborish</button></form></div></section></main></body></html>
