<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$teacherId = (int) $_SESSION['user_id'];
$userRole = (string) ($_SESSION['user_role'] ?? '');
$tanlanganVazifa = filter_input(INPUT_GET, 'vazifa_id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'vazifa_id', FILTER_VALIDATE_INT);
$xabar = '';
$xatolar = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xatolar[] = 'So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.';
    } else {
        $submissionId = filter_input(INPUT_POST, 'submission_id', FILTER_VALIDATE_INT);
        $ball = filter_var($_POST['ball'] ?? null, FILTER_VALIDATE_FLOAT);
        $izoh = trim((string) ($_POST['teacher_comment'] ?? ''));
        $egalikSql =
            "SELECT s.id, a.maksimal_ball FROM topshiriq_javoblari s
             INNER JOIN vazifalar a ON a.id = s.vazifa_id
             INNER JOIN kurslar c ON c.id = a.kurs_id
             WHERE s.id = :submission_id AND " . oqituvchiKursSharti('c');
        if ($userRole === 'teacher') {
            $egalikSql .= " AND a.oqituvchi_id = :task_teacher_id
                AND EXISTS (SELECT 1 FROM kursga_yozilishlar e
                            WHERE e.kurs_id = a.kurs_id AND e.talaba_id = s.talaba_id
                              AND e.oqituvchi_id = :student_teacher_id AND e.holat IN ('active','completed'))";
        }
        $egalik = $pdo->prepare($egalikSql . ' LIMIT 1');
        $parametrlar = oqituvchiKursParametrlari($teacherId);
        $parametrlar['submission_id'] = $submissionId ?: 0;
        if ($userRole === 'teacher') {
            $parametrlar['task_teacher_id'] = $teacherId;
            $parametrlar['student_teacher_id'] = $teacherId;
        }
        $egalik->execute($parametrlar);
        $submission = $egalik->fetch();
        if (!$submission) { $xatolar[] = 'Topshiriq topilmadi yoki bu ish sizning kursingizga tegishli emas.'; }
        if ($ball === false || $ball < 0 || ($submission && $ball > (float) $submission['maksimal_ball'])) {
            $xatolar[] = 'Ball 0 dan vazifaning maksimal balligacha bo‘lishi kerak.';
        }
        if (!$xatolar) {
            $yangilash = $pdo->prepare(
                "UPDATE topshiriq_javoblari SET ball = :score, oqituvchi_izohi = :teacher_comment,
                        holat = 'reviewed', tekshirilgan_vaqt = NOW() WHERE id = :id"
            );
            $yangilash->execute(['score' => $ball, 'teacher_comment' => $izoh !== '' ? $izoh : null, 'id' => $submissionId]);
            $xabar = 'Baholash saqlandi. Talaba o‘z vazifalar sahifasida natijani ko‘radi.';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

$sql = 'SELECT s.id AS submission_id, s.vazifa_id, s.fayl_manzili, s.talaba_izohi,
               s.ball, s.oqituvchi_izohi, s.holat, s.yuborilgan_vaqt, s.tekshirilgan_vaqt,
               a.nomi AS assignment_title, a.maksimal_ball, c.nomi AS course_title,
               u.ism, u.familiya, u.elektron_pochta
        FROM topshiriq_javoblari s
        INNER JOIN vazifalar a ON a.id = s.vazifa_id
        INNER JOIN kurslar c ON c.id = a.kurs_id
        INNER JOIN foydalanuvchilar u ON u.id = s.talaba_id
        WHERE ' . oqituvchiKursSharti('c');
$params = oqituvchiKursParametrlari($teacherId);
if ($userRole === 'teacher') {
    $sql .= " AND a.oqituvchi_id = :task_teacher_id
              AND EXISTS (SELECT 1 FROM kursga_yozilishlar e
                          WHERE e.kurs_id = a.kurs_id AND e.talaba_id = s.talaba_id
                            AND e.oqituvchi_id = :student_teacher_id AND e.holat IN ('active','completed'))";
    $params['task_teacher_id'] = $teacherId;
    $params['student_teacher_id'] = $teacherId;
}
if ($tanlanganVazifa) { $sql .= ' AND a.id = :vazifa_id'; $params['vazifa_id'] = $tanlanganVazifa; }
$sql .= ' ORDER BY (s.holat = \'submitted\') DESC, s.yuborilgan_vaqt DESC';
$sorov = $pdo->prepare($sql);
$sorov->execute($params);
$ishlar = $sorov->fetchAll();
function tekshirXavfsiz(string $matn): string { return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Talabalar ishlari — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous"></head>
<body class="bg-light"><nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="<?= $userRole === 'admin' ? '../admin/index.php' : 'index.php' ?>">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="<?= $userRole === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>"><?= $userRole === 'admin' ? 'Boshqaruv' : 'Kurslarim' ?></a><a class="nav-link" href="vazifalar.php">Vazifalar</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Talabalar yuborgan ishlar</h1><p class="text-secondary">Faqat siz o‘qitadigan kurslardagi topshiriqlar ko‘rinadi.</p>
<?php if ($xabar): ?><div class="alert alert-success"><?= tekshirXavfsiz($xabar) ?></div><?php endif; ?><?php if ($xatolar): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($xatolar as $xato): ?><li><?= tekshirXavfsiz($xato) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if (!$ishlar): ?><div class="alert alert-info">Hozircha sizning kurslaringizga vazifa yuborilmagan.</div><?php else: ?><div class="row row-cols-1 g-3"><?php foreach ($ishlar as $ish): ?>
<div class="col"><article class="card shadow-sm"><div class="card-body"><div class="d-flex flex-wrap justify-content-between gap-2"><div><h2 class="h5 fw-bold mb-1"><?= tekshirXavfsiz($ish['assignment_title']) ?></h2><p class="text-secondary mb-2"><?= tekshirXavfsiz($ish['course_title']) ?> · <?= tekshirXavfsiz($ish['ism'] . ' ' . $ish['familiya']) ?> (<?= tekshirXavfsiz($ish['elektron_pochta']) ?>)</p></div><span class="badge text-bg-<?= $ish['holat'] === 'reviewed' ? 'success' : ($ish['holat'] === 'late' ? 'warning' : 'primary') ?> align-self-start"><?= $ish['holat'] === 'reviewed' ? 'Tekshirildi' : ($ish['holat'] === 'late' ? 'Kech topshirilgan' : 'Tekshirilmagan') ?></span></div>
<p class="small text-secondary">Yuborilgan: <?= tekshirXavfsiz(date('d.m.Y H:i', strtotime($ish['yuborilgan_vaqt']))) ?> · Maksimal ball: <?= tekshirXavfsiz((string) $ish['maksimal_ball']) ?></p><?php if ($ish['talaba_izohi']): ?><p><strong>Talaba izohi:</strong> <?= nl2br(tekshirXavfsiz($ish['talaba_izohi'])) ?></p><?php endif; ?>
<a class="btn btn-outline-primary btn-sm mb-3" href="submission-yuklab-ol.php?id=<?= (int) $ish['submission_id'] ?>">Talaba faylini yuklab olish</a>
<form method="post" class="border-top pt-3"><input type="hidden" name="csrf_token" value="<?= tekshirXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="submission_id" value="<?= (int) $ish['submission_id'] ?>"><input type="hidden" name="vazifa_id" value="<?= (int) $ish['vazifa_id'] ?>"><div class="row g-3 align-items-end"><div class="col-sm-3"><label class="form-label" for="ball-<?= (int) $ish['submission_id'] ?>">Ball</label><input class="form-control" type="number" min="0" max="<?= tekshirXavfsiz((string) $ish['maksimal_ball']) ?>" step="0.01" id="ball-<?= (int) $ish['submission_id'] ?>" name="ball" value="<?= $ish['ball'] !== null ? tekshirXavfsiz((string) $ish['ball']) : '' ?>" required></div><div class="col-sm-7"><label class="form-label" for="izoh-<?= (int) $ish['submission_id'] ?>">O‘qituvchi izohi</label><input class="form-control" id="izoh-<?= (int) $ish['submission_id'] ?>" name="teacher_comment" value="<?= tekshirXavfsiz($ish['oqituvchi_izohi'] ?? '') ?>"></div><div class="col-sm-2"><button class="btn btn-primary w-100" type="submit">Bahoni saqlash</button></div></div></form></div></article></div>
<?php endforeach; ?></div><?php endif; ?></main></body></html>
