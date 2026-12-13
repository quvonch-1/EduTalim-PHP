<?php
declare(strict_types=1);
session_start();

// Talabalar ro‘yxatini faqat o‘qituvchi ko‘ra oladi.
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';

$teacherId = (int) $_SESSION['user_id'];
$userRole = (string) ($_SESSION['user_role'] ?? '');
$kursSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi FROM kurslar c
     WHERE " . oqituvchiKursSharti('c') . " AND c.holat = 'approved'
     ORDER BY c.nomi"
);
$kursSorovi->execute(oqituvchiKursParametrlari($teacherId));
$kurslar = $kursSorovi->fetchAll();

$tanlanganKurs = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT);
$kursRuxsat = false;
foreach ($kurslar as $kurs) {
    if ((int) $kurs['id'] === $tanlanganKurs) {
        $kursRuxsat = true;
        break;
    }
}
if (!$kursRuxsat) {
    $tanlanganKurs = null;
}

// O‘qituvchiga faqat admin biriktirgan o‘z talabalari va ularning o‘ziga tegishli vazifalari ko‘rsatiladi.
$vazifaCheklovi = $userRole === 'teacher' ? ' AND (a.oqituvchi_id = e.oqituvchi_id OR a.majburiy = 1)' : '';
$sql = "SELECT u.id AS talaba_id, u.ism, u.familiya, u.elektron_pochta,
               c.id AS kurs_id, c.nomi AS course_title, e.yozilgan_vaqt, e.holat AS enrollment_status,
               (SELECT COUNT(*) FROM vazifalar a WHERE a.kurs_id = c.id" . $vazifaCheklovi . ") AS assignments_total,
               (SELECT COUNT(DISTINCT s.vazifa_id)
                FROM topshiriq_javoblari s INNER JOIN vazifalar a ON a.id = s.vazifa_id
                WHERE s.talaba_id = u.id AND a.kurs_id = c.id" . $vazifaCheklovi . ") AS assignments_submitted,
               (SELECT COUNT(DISTINCT s.vazifa_id)
                FROM topshiriq_javoblari s INNER JOIN vazifalar a ON a.id = s.vazifa_id
                WHERE s.talaba_id = u.id AND a.kurs_id = c.id AND s.holat = 'reviewed'" . $vazifaCheklovi . ") AS assignments_reviewed,
               (SELECT COUNT(*) FROM testlar t WHERE t.kurs_id = c.id AND t.holat = 'published') AS tests_total,
               (SELECT COUNT(DISTINCT ta.sinov_id)
                FROM test_urinishlari ta INNER JOIN testlar t ON t.id = ta.sinov_id
                WHERE ta.talaba_id = u.id AND t.kurs_id = c.id AND ta.yakunlangan_vaqt IS NOT NULL) AS tests_completed,
               (SELECT AVG(100.0 * ta.ball / NULLIF(
                    (SELECT COUNT(*) FROM test_savollari tq WHERE tq.sinov_id = t.id) * t.savol_uchun_ball, 0))
                FROM test_urinishlari ta INNER JOIN testlar t ON t.id = ta.sinov_id
                WHERE ta.talaba_id = u.id AND t.kurs_id = c.id AND ta.yakunlangan_vaqt IS NOT NULL) AS average_test_percent
        FROM kursga_yozilishlar e
        INNER JOIN foydalanuvchilar u ON u.id = e.talaba_id AND u.rol = 'student'
        INNER JOIN kurslar c ON c.id = e.kurs_id
        WHERE " . oqituvchiKursSharti('c') . " AND c.holat = 'approved'
          AND e.holat IN ('active', 'completed')" . ($userRole === 'teacher' ? ' AND e.oqituvchi_id = :student_teacher_id' : '');
$params = oqituvchiKursParametrlari($teacherId);
if ($userRole === 'teacher') {
    $params['student_teacher_id'] = $teacherId;
}
if ($tanlanganKurs !== null) {
    $sql .= ' AND c.id = :kurs_id';
    $params['kurs_id'] = $tanlanganKurs;
}
$sql .= ' ORDER BY c.nomi, u.familiya, u.ism';
$talabaSorovi = $pdo->prepare($sql);
$talabaSorovi->execute($params);
$talabalar = $talabaSorovi->fetchAll();

function teacherStudentsEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kurs talabalarim — Bilim Yo‘li</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container">
  <a class="navbar-brand fw-bold" href="kurslar.php">Bilim Yo‘li</a>
  <div class="navbar-nav flex-row flex-wrap gap-3">
    <a class="nav-link" href="kurslar.php">Kurslarim</a>
    <a class="nav-link active" href="talabalar.php">Talabalar</a>
    <a class="nav-link" href="vazifalar.php">Vazifalar</a>
    <a class="nav-link" href="natijalar.php">Natijalar</a>
    <a class="nav-link" href="../auth/logout.php">Chiqish</a>
  </div>
</div></nav>
<main class="container py-5">
  <h1 class="fw-bold">Kurslarimdagi talabalar</h1>
  <p class="text-secondary">Har bir kursga yozilgan talabalar, topshirgan vazifalari va test natijalari shu yerda ko‘rinadi.</p>
  <form class="card card-body mb-4" method="get">
    <label class="form-label" for="kurs_id">Kurs bo‘yicha saralash</label>
    <div class="d-flex gap-2">
      <select class="form-select" id="kurs_id" name="kurs_id">
        <option value="">Barcha kurslarim</option>
        <?php foreach ($kurslar as $kurs): ?>
          <option value="<?= (int) $kurs['id'] ?>" <?= $tanlanganKurs === (int) $kurs['id'] ? 'selected' : '' ?>><?= teacherStudentsEscape($kurs['nomi']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-primary" type="submit">Ko‘rsatish</button>
    </div>
  </form>
  <?php if (!$kurslar): ?>
    <div class="alert alert-info">Talabalarni ko‘rish uchun administrator tasdiqlagan kursingiz bo‘lishi kerak.</div>
  <?php elseif (!$talabalar): ?>
    <div class="alert alert-info">Tanlangan kursga hozircha faol talaba yozilmagan.</div>
  <?php else: ?>
    <div class="table-responsive card shadow-sm"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Talaba</th><th>Kurs</th><th>Yozilgan sana</th><th>Vazifalar topshirilgan</th><th>Tekshirilgan</th><th>Testlar ishlangan</th><th>Test o‘rtachasi</th><th>Holati</th></tr></thead>
      <tbody>
      <?php foreach ($talabalar as $talaba): ?>
        <tr>
          <td><strong><?= teacherStudentsEscape($talaba['ism'] . ' ' . $talaba['familiya']) ?></strong><br><small class="text-secondary"><?= teacherStudentsEscape($talaba['elektron_pochta']) ?></small></td>
          <td><?= teacherStudentsEscape($talaba['course_title']) ?></td>
          <td><?= teacherStudentsEscape(date('d.m.Y', strtotime($talaba['yozilgan_vaqt']))) ?></td>
          <td><?= (int) $talaba['assignments_submitted'] ?> / <?= (int) $talaba['assignments_total'] ?></td>
          <td><?= (int) $talaba['assignments_reviewed'] ?></td>
          <td><?= (int) $talaba['tests_completed'] ?> / <?= (int) $talaba['tests_total'] ?></td>
          <td><?= $talaba['average_test_percent'] !== null ? number_format((float) $talaba['average_test_percent'], 1, ',', ' ') . '%' : '—' ?></td>
          <td><?= $talaba['enrollment_status'] === 'completed' ? 'Kursni yakunlagan' : 'O‘qiyapti' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</main>
</body>
</html>
