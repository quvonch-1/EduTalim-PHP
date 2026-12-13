<?php
declare(strict_types=1);

// Faqat terminaldan ishga tushiriladi; brauzer orqali ishlatib bo‘lmaydi.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu yordamchi fayl faqat terminaldan ishga tushiriladi.\n");
}

require_once __DIR__ . '/../app/config/database.php';

// Namuna matnlari loyiha uchun mustaqil yozildi; kitobdan yoki videodan ko‘chirma emas.
// YouTube darslari original mualliflarining pleyer havolasi bilan ko‘rsatiladi.
function demoPdf(string $title, array $lines, string $path): void
{
    if (is_file($path)) { return; }
    $allLines = array_merge([$title, str_repeat('=', min(64, strlen($title))), ''], $lines);
    $wrapped = [];
    foreach ($allLines as $line) {
        foreach (explode("\n", wordwrap((string) $line, 86, "\n", true)) as $part) { $wrapped[] = $part; }
    }
    $commands = "BT\n/F1 11 Tf\n50 790 Td\n15 TL\n";
    foreach (array_slice($wrapped, 0, 46) as $line) {
        $line = preg_replace('/[^\x20-\x7E]/', '?', $line) ?? '';
        $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
        $commands .= '(' . $line . ") Tj\nT*\n";
    }
    $commands .= "ET\n";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Length ' . strlen($commands) . " >>\nstream\n" . $commands . "endstream",
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach (array_slice($offsets, 1) as $offset) { $pdf .= sprintf("%010d 00000 n \n", $offset); }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    if (file_put_contents($path, $pdf, LOCK_EX) === false) { throw new RuntimeException('Namuna PDF faylini yozib bo‘lmadi.'); }
}

$teachers = $pdo->query("SELECT id FROM foydalanuvchilar WHERE rol = 'teacher' AND holat = 'active' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
if (count($teachers) !== 1) {
    throw new RuntimeException('Faol o‘qituvchi hisobi bittadan ko‘p yoki topilmadi; namuna kursini aniq biriktirib bo‘lmadi.');
}
$teacherId = (int) $teachers[0];
$students = $pdo->query("SELECT id FROM foydalanuvchilar WHERE rol = 'student' AND holat = 'active' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$root = dirname(__DIR__);
$materialsDirectory = $root . '/app/storage/materials';
if (!is_dir($materialsDirectory) && !mkdir($materialsDirectory, 0770, true) && !is_dir($materialsDirectory)) {
    throw new RuntimeException('Namuna materiallari uchun papka yaratilmadi.');
}

demoPdf('HTML asoslari — qisqa konspekt', [
    '1. HTML sahifaning mazmuni va tuzilishini belgilaydi.',
    '2. Asosiy tuzilma: doctype, html, head va body qismlari.',
    '3. h1-h6 sarlavha, p matn, a havola, img rasm va ul/ol royxat uchun ishlatiladi.',
    '4. Havolaga href, rasmga src va alt atributlarini kiriting.',
    'Amaliyot: sarlavha, matn, bitta havola va uch elementli royxatli sahifa tuzing.',
], $materialsDirectory . '/namuna-html-asoslari.pdf');
demoPdf('HTML amaliy topshirigi', [
    'Vazifa: ozingiz yoqtirgan fan haqida bitta HTML sahifa yarating.',
    'Sahifada h1 sarlavha, kamida ikki p matn, besh bandli royxat va manbaga havola bolsin.',
    'Rasm ishlatsangiz, img tegi va tushunarli alt matnini yozing.',
    'Faylni ZIP qilib yoki HTML va rasm fayllarini birga topshiring.',
], $materialsDirectory . '/namuna-html-amaliyoti.pdf');

$pdo->beginTransaction();
try {
    $courseTitle = '[NAMUNA] HTML va CSS asoslari';
    $courseQ = $pdo->prepare('SELECT id FROM kurslar WHERE oqituvchi_id = :teacher_id AND nomi = :title LIMIT 1');
    $courseQ->execute(['teacher_id' => $teacherId, 'title' => $courseTitle]);
    $courseId = (int) ($courseQ->fetchColumn() ?: 0);
    if (!$courseId) {
        $courseInsert = $pdo->prepare(
            "INSERT INTO kurslar (oqituvchi_id, nomi, tavsif, toifa, narx, holat)
             VALUES (:teacher_id, :title, :description, 'Dasturlash', 0, 'approved')"
        );
        $courseInsert->execute([
            'teacher_id' => $teacherId,
            'title' => $courseTitle,
            'description' => 'Sinab ko‘rish uchun tayyorlangan bepul namuna kursi. O‘qituvchi video, PDF, test va vazifa oqimini ko‘rishi mumkin.',
        ]);
        $courseId = (int) $pdo->lastInsertId();
    }

    $enroll = $pdo->prepare(
        "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, oqituvchi_id, holat) VALUES (:student_id, :course_id, :teacher_id, 'active')
         ON DUPLICATE KEY UPDATE oqituvchi_id = VALUES(oqituvchi_id), holat = IF(holat = 'cancelled', 'active', holat)"
    );
    foreach ($students as $studentId) { $enroll->execute(['student_id' => (int) $studentId, 'course_id' => $courseId, 'teacher_id' => $teacherId]); }

    $lessonDefinitions = [
        ['HTML teglar bilan tanishuv', 'HTML sahifasining asosiy teglarini ko‘ring. Videoni YouTube pleyeri orqali oching.', 'https://www.youtube.com/watch?v=wsBs0ZxNXBU', 'namuna-html-asoslari.pdf'],
        ['HTML va CSS to‘liq kirish darsi', 'HTML va CSS bilan sahifa tuzish bo‘yicha kengroq video dars.', 'https://www.youtube.com/watch?v=FouHAtrFgJs', 'namuna-html-amaliyoti.pdf'],
    ];
    $lessonIds = [];
    foreach ($lessonDefinitions as $index => [$title, $description, $video, $pdf]) {
        $lessonQ = $pdo->prepare('SELECT id FROM darslar WHERE kurs_id = :course_id AND nomi = :title LIMIT 1');
        $lessonQ->execute(['course_id' => $courseId, 'title' => $title]);
        $lessonId = (int) ($lessonQ->fetchColumn() ?: 0);
        if (!$lessonId) {
            $lessonInsert = $pdo->prepare(
                "INSERT INTO darslar (kurs_id, oqituvchi_id, nomi, tavsif, video_manzili, tartib_raqami, holat)
                 VALUES (:course_id, :teacher_id, :title, :description, :video_url, :position, 'published')"
            );
            $lessonInsert->execute(['course_id' => $courseId, 'teacher_id' => $teacherId, 'title' => $title, 'description' => $description, 'video_url' => $video, 'position' => $index + 1]);
            $lessonId = (int) $pdo->lastInsertId();
        }
        $lessonIds[] = $lessonId;
        $materialQ = $pdo->prepare('SELECT id FROM dars_materiallari WHERE dars_id = :lesson_id AND saqlangan_manzil = :path LIMIT 1');
        $storedPath = 'app/storage/materials/' . $pdf;
        $materialQ->execute(['lesson_id' => $lessonId, 'path' => $storedPath]);
        if (!$materialQ->fetchColumn()) {
            $materialInsert = $pdo->prepare('INSERT INTO dars_materiallari (dars_id, asl_fayl_nomi, saqlangan_manzil) VALUES (:lesson_id, :name, :path)');
            $materialInsert->execute(['lesson_id' => $lessonId, 'name' => $pdf, 'path' => $storedPath]);
        }
    }

    $assignmentTitle = 'HTML sahifa yaratish — namuna vazifa';
    $assignmentQ = $pdo->prepare('SELECT id FROM vazifalar WHERE kurs_id = :course_id AND nomi = :title LIMIT 1');
    $assignmentQ->execute(['course_id' => $courseId, 'title' => $assignmentTitle]);
    if (!$assignmentQ->fetchColumn()) {
        $assignmentInsert = $pdo->prepare('INSERT INTO vazifalar (kurs_id, oqituvchi_id, nomi, topshiriq_matni, topshirish_muddati, maksimal_ball) VALUES (:course_id, :teacher_id, :title, :instructions, DATE_ADD(NOW(), INTERVAL 14 DAY), 100)');
        $assignmentInsert->execute(['course_id' => $courseId, 'teacher_id' => $teacherId, 'title' => $assignmentTitle, 'instructions' => 'HTML yordamida fan haqida sahifa yarating. Sarlavha, matn, havola va ro‘yxat ishlating. Ishingizni PDF, ZIP yoki hujjat qilib yuboring.']);
    }

    $testTitle = 'HTML darsidan keyingi test — namuna';
    $testQ = $pdo->prepare('SELECT id FROM testlar WHERE kurs_id = :course_id AND nomi = :title LIMIT 1');
    $testQ->execute(['course_id' => $courseId, 'title' => $testTitle]);
    if (!$testQ->fetchColumn()) {
        $testInsert = $pdo->prepare("INSERT INTO testlar (kurs_id, nomi, vaqt_chegarasi_daqiqa, savol_uchun_ball, holat) VALUES (:course_id, :title, 10, 1, 'published')");
        $testInsert->execute(['course_id' => $courseId, 'title' => $testTitle]);
        $testId = (int) $pdo->lastInsertId();
        $questions = [
            ['HTML nimani belgilaydi?', ['Sahifa mazmunini', 'Internet tezligini', 'Kompyuter xotirasini', 'Ranglar palitrasini'], 0],
            ['Sahifadagi eng asosiy sarlavha tegi qaysi?', ['<h1>', '<p>', '<img>', '<ul>'], 0],
            ['Havola manzili qaysi atributda yoziladi?', ['href', 'src', 'alt', 'class'], 0],
        ];
        $questionInsert = $pdo->prepare('INSERT INTO test_savollari (sinov_id, savol_matni, tartib_raqami) VALUES (:test_id, :text, :position)');
        $optionInsert = $pdo->prepare('INSERT INTO test_variantlari (savol_id, variant_harfi, variant_matni, javob_togri) VALUES (:question_id, :code, :text, :correct)');
        foreach ($questions as $index => [$questionText, $answers, $correctIndex]) {
            $questionInsert->execute(['test_id' => $testId, 'text' => $questionText, 'position' => $index + 1]);
            $questionId = (int) $pdo->lastInsertId();
            foreach ($answers as $answerIndex => $answerText) {
                $optionInsert->execute(['question_id' => $questionId, 'code' => chr(65 + $answerIndex), 'text' => $answerText, 'correct' => $answerIndex === $correctIndex ? 1 : 0]);
            }
        }
    }

    $pdo->commit();
    echo "Namuna kurs tayyor. O‘qituvchi ID: {$teacherId}; kurs ID: {$courseId}; faol ro‘yxatdan o‘tgan talabalar yozildi: " . count($students) . ".\n";
    echo "Kurs ichida: 2 ta YouTube video, 2 ta PDF, 1 ta vazifa va 1 ta test bor.\n";
    if (count($students) < 10) { echo "10 ta haqiqiy talaba uchun yana " . (10 - count($students)) . " kishi ro‘yxatdan o‘tishi kerak; soxta hisoblar yaratilmagan.\n"; }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('O‘qituvchi namuna kursi yaratilmadi: ' . $error->getMessage());
    fwrite(STDERR, "Namuna kursini tayyorlashda xato: " . $error->getMessage() . "\n");
    exit(1);
}
