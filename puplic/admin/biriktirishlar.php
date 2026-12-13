<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../../app/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$xabar = '';
$xato = '';

function biriktirishXavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$oqituvchiKursgaBiriktirilgan = static function (PDO $pdo, int $kursId, int $oqituvchiId): bool {
    $sorov = $pdo->prepare(
        "SELECT 1 FROM kurslar c
         INNER JOIN foydalanuvchilar u ON u.id = :teacher_id AND u.rol = 'teacher' AND u.holat = 'active'
         WHERE c.id = :course_id AND (c.oqituvchi_id = u.id OR EXISTS (
             SELECT 1 FROM kurs_oqituvchilari ko WHERE ko.kurs_id = c.id AND ko.oqituvchi_id = u.id
         )) LIMIT 1"
    );
    $sorov->execute(['teacher_id' => $oqituvchiId, 'course_id' => $kursId]);
    return (bool) $sorov->fetchColumn();
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amal = (string) ($_POST['amal'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $xato = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang.';
    } else {
        $kursId = filter_input(INPUT_POST, 'kurs_id', FILTER_VALIDATE_INT) ?: 0;
        $teacherId = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT) ?: 0;
        try {
            if ($amal === 'assign_course_teacher') {
                if (!$kursId || !$teacherId) {
                    throw new RuntimeException('Kurs va faol o‘qituvchini tanlang.');
                }
                $teacherExists = $pdo->prepare("SELECT 1 FROM foydalanuvchilar WHERE id = :id AND rol = 'teacher' AND holat = 'active'");
                $teacherExists->execute(['id' => $teacherId]);
                if (!$teacherExists->fetchColumn()) {
                    throw new RuntimeException('Faqat faol o‘qituvchini kursga biriktirish mumkin.');
                }
                $biriktirish = $pdo->prepare(
                    'INSERT INTO kurs_oqituvchilari (kurs_id, oqituvchi_id, biriktirgan_id)
                     VALUES (:course_id, :teacher_id, :admin_id)
                     ON DUPLICATE KEY UPDATE biriktirgan_id = VALUES(biriktirgan_id)'
                );
                $pdo->beginTransaction();
                $biriktirish->execute([
                    'course_id' => $kursId,
                    'teacher_id' => $teacherId,
                    'admin_id' => (int) $_SESSION['user_id'],
                ]);
                if (isset($_POST['mavjud_materiallarni_berish'])) {
                    $darslarniBerish = $pdo->prepare(
                        'UPDATE darslar d INNER JOIN kurslar c ON c.id = d.kurs_id
                         SET d.oqituvchi_id = :teacher_id
                         WHERE d.kurs_id = :course_id AND d.oqituvchi_id = c.oqituvchi_id'
                    );
                    $darslarniBerish->execute(['teacher_id' => $teacherId, 'course_id' => $kursId]);

                    $vazifalarniBerish = $pdo->prepare(
                        'UPDATE vazifalar a INNER JOIN kurslar c ON c.id = a.kurs_id
                         SET a.oqituvchi_id = :teacher_id
                         WHERE a.kurs_id = :course_id AND a.majburiy = 0 AND a.oqituvchi_id = c.oqituvchi_id'
                    );
                    $vazifalarniBerish->execute(['teacher_id' => $teacherId, 'course_id' => $kursId]);
                }
                if (isset($_POST['biriktirilmagan_talabalarni_berish'])) {
                    $talabalarniBerish = $pdo->prepare(
                        "UPDATE kursga_yozilishlar e INNER JOIN kurslar c ON c.id = e.kurs_id
                         SET e.oqituvchi_id = :teacher_id
                         WHERE e.kurs_id = :course_id AND e.holat IN ('active','completed')
                           AND (e.oqituvchi_id IS NULL OR e.oqituvchi_id = c.oqituvchi_id)"
                    );
                    $talabalarniBerish->execute(['teacher_id' => $teacherId, 'course_id' => $kursId]);
                }
                $pdo->commit();
                $xabar = 'O‘qituvchi kursga biriktirildi. Tanlangan darslar, vazifalar va talabalar ham unga biriktirildi.';
            } elseif ($amal === 'remove_course_teacher') {
                if (!$kursId || !$teacherId) {
                    throw new RuntimeException('Kurs yoki o‘qituvchi tanlanmadi.');
                }
                $pdo->beginTransaction();
                $olibTashlash = $pdo->prepare('DELETE FROM kurs_oqituvchilari WHERE kurs_id = :course_id AND oqituvchi_id = :teacher_id');
                $olibTashlash->execute(['course_id' => $kursId, 'teacher_id' => $teacherId]);
                $darsEgalariniQaytarish = $pdo->prepare(
                    'UPDATE darslar d INNER JOIN kurslar c ON c.id = d.kurs_id
                     SET d.oqituvchi_id = c.oqituvchi_id
                     WHERE d.kurs_id = :course_id AND d.oqituvchi_id = :teacher_id'
                );
                $darsEgalariniQaytarish->execute(['course_id' => $kursId, 'teacher_id' => $teacherId]);
                $vazifaEgalariniQaytarish = $pdo->prepare(
                    'UPDATE vazifalar a INNER JOIN kurslar c ON c.id = a.kurs_id
                     SET a.oqituvchi_id = c.oqituvchi_id
                     WHERE a.kurs_id = :course_id AND a.oqituvchi_id = :teacher_id'
                );
                $vazifaEgalariniQaytarish->execute(['course_id' => $kursId, 'teacher_id' => $teacherId]);
                $talabalarniAjratish = $pdo->prepare(
                    "UPDATE kursga_yozilishlar SET oqituvchi_id = NULL
                     WHERE kurs_id = :course_id AND oqituvchi_id = :teacher_id AND holat IN ('active','completed','pending')"
                );
                $talabalarniAjratish->execute(['course_id' => $kursId, 'teacher_id' => $teacherId]);
                $pdo->commit();
                $xabar = 'O‘qituvchi kursdan va shu kursdagi talabalar biriktiruvidan olib tashlandi.';
            } elseif (in_array($amal, ['approve_enrollment', 'assign_student', 'manual_enrollment'], true)) {
                $studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT) ?: 0;
                $enrollmentId = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT) ?: 0;
                if (!$kursId || !$teacherId || !$oqituvchiKursgaBiriktirilgan($pdo, $kursId, $teacherId)) {
                    throw new RuntimeException('Tanlangan o‘qituvchi shu kursga biriktirilmagan. Avval kursni o‘qituvchiga biriktiring.');
                }
                $kursHolati = $pdo->prepare("SELECT holat FROM kurslar WHERE id = :id");
                $kursHolati->execute(['id' => $kursId]);
                if ($kursHolati->fetchColumn() !== 'approved') {
                    throw new RuntimeException('Avval kursni administrator tasdiqlashi kerak.');
                }
                if ($amal === 'approve_enrollment') {
                    if (!$enrollmentId) {
                        throw new RuntimeException('Kursga yozilish so‘rovi topilmadi.');
                    }
                    $tasdiqlash = $pdo->prepare(
                        "UPDATE kursga_yozilishlar SET holat = 'active', oqituvchi_id = :teacher_id
                         WHERE id = :enrollment_id AND kurs_id = :course_id AND holat = 'pending'"
                    );
                    $tasdiqlash->execute(['teacher_id' => $teacherId, 'enrollment_id' => $enrollmentId, 'course_id' => $kursId]);
                    if ($tasdiqlash->rowCount() !== 1) {
                        throw new RuntimeException('So‘rov topilmadi yoki u avval ko‘rib chiqilgan.');
                    }
                    $xabar = 'Kursga yozilish tasdiqlandi va talaba tanlangan o‘qituvchiga biriktirildi.';
                } elseif ($amal === 'assign_student') {
                    if (!$enrollmentId) {
                        throw new RuntimeException('Talabaning kursga yozilishi topilmadi.');
                    }
                    $faolYozilish = $pdo->prepare(
                        "SELECT 1 FROM kursga_yozilishlar WHERE id = :enrollment_id AND kurs_id = :course_id AND holat IN ('active','completed')"
                    );
                    $faolYozilish->execute(['enrollment_id' => $enrollmentId, 'course_id' => $kursId]);
                    if (!$faolYozilish->fetchColumn()) {
                        throw new RuntimeException('Faol kursga yozilish topilmadi.');
                    }
                    $biriktirishTalaba = $pdo->prepare(
                        "UPDATE kursga_yozilishlar SET oqituvchi_id = :teacher_id
                         WHERE id = :enrollment_id AND kurs_id = :course_id AND holat IN ('active','completed')"
                    );
                    $biriktirishTalaba->execute(['teacher_id' => $teacherId, 'enrollment_id' => $enrollmentId, 'course_id' => $kursId]);
                    $xabar = 'Talaba tanlangan o‘qituvchiga biriktirildi.';
                } else {
                    $talabaTekshirish = $pdo->prepare("SELECT 1 FROM foydalanuvchilar WHERE id = :id AND rol = 'student' AND holat = 'active'");
                    $talabaTekshirish->execute(['id' => $studentId]);
                    if (!$studentId || !$talabaTekshirish->fetchColumn()) {
                        throw new RuntimeException('Faqat faol talabani kursga yozish mumkin.');
                    }
                    $qoshishTalaba = $pdo->prepare(
                        "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, oqituvchi_id, holat)
                         VALUES (:student_id, :course_id, :teacher_id, 'active')
                         ON DUPLICATE KEY UPDATE oqituvchi_id = VALUES(oqituvchi_id), holat = 'active'"
                    );
                    $qoshishTalaba->execute(['student_id' => $studentId, 'course_id' => $kursId, 'teacher_id' => $teacherId]);
                    $xabar = 'Talaba kursga yozildi va tanlangan o‘qituvchiga biriktirildi.';
                }
            } elseif ($amal === 'reject_enrollment') {
                $enrollmentId = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT) ?: 0;
                $radEtish = $pdo->prepare("UPDATE kursga_yozilishlar SET holat = 'cancelled' WHERE id = :id AND holat = 'pending'");
                $radEtish->execute(['id' => $enrollmentId]);
                if ($radEtish->rowCount() !== 1) {
                    throw new RuntimeException('Kutilayotgan so‘rov topilmadi.');
                }
                $xabar = 'Kursga yozilish so‘rovi rad etildi.';
            } else {
                throw new RuntimeException('Noma’lum amal.');
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $xatoObj) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $xato = $xatoObj instanceof RuntimeException ? $xatoObj->getMessage() : 'Biriktirishni saqlashda xato yuz berdi.';
            if (!($xatoObj instanceof RuntimeException)) {
                error_log('Admin biriktirishi xatosi: ' . $xatoObj->getMessage());
            }
        }
    }
}

$kurslar = $pdo->query(
    'SELECT c.id, c.nomi, c.holat, u.ism AS egasi_ismi, u.familiya AS egasi_familiyasi
     FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id ORDER BY c.nomi'
)->fetchAll();
$kursNomlari = array_column($kurslar, 'nomi', 'id');
$oqituvchilar = $pdo->query("SELECT id, ism, familiya, elektron_pochta FROM foydalanuvchilar WHERE rol = 'teacher' AND holat = 'active' ORDER BY ism, familiya")->fetchAll();
$talabalar = $pdo->query("SELECT id, ism, familiya, elektron_pochta FROM foydalanuvchilar WHERE rol = 'student' AND holat = 'active' ORDER BY ism, familiya")->fetchAll();
$oqituvchiXaritasi = [];
$kursOqituvchilari = $pdo->query(
    "SELECT ko.kurs_id, u.id, u.ism, u.familiya, u.elektron_pochta
     FROM kurs_oqituvchilari ko JOIN foydalanuvchilar u ON u.id = ko.oqituvchi_id
     WHERE u.rol = 'teacher' AND u.holat = 'active' ORDER BY u.ism, u.familiya"
)->fetchAll();
foreach ($kursOqituvchilari as $item) {
    $oqituvchiXaritasi[(int) $item['kurs_id']][] = $item;
}
$kutilayotganlar = $pdo->query(
    "SELECT e.id AS enrollment_id, e.kurs_id, e.talaba_id, e.yozilgan_vaqt,
            c.nomi AS kurs_nomi, u.ism, u.familiya, u.elektron_pochta
     FROM kursga_yozilishlar e JOIN kurslar c ON c.id = e.kurs_id
     JOIN foydalanuvchilar u ON u.id = e.talaba_id
     WHERE e.holat = 'pending' ORDER BY e.yozilgan_vaqt"
)->fetchAll();
$faolBiriktirishlar = $pdo->query(
    "SELECT e.id AS enrollment_id, e.kurs_id, e.oqituvchi_id, e.holat,
            c.nomi AS kurs_nomi, s.ism AS talaba_ismi, s.familiya AS talaba_familiyasi,
            t.ism AS teacher_ismi, t.familiya AS teacher_familiyasi
     FROM kursga_yozilishlar e JOIN kurslar c ON c.id = e.kurs_id
     JOIN foydalanuvchilar s ON s.id = e.talaba_id
     LEFT JOIN foydalanuvchilar t ON t.id = e.oqituvchi_id
     WHERE e.holat IN ('active','completed') ORDER BY c.nomi, s.familiya, s.ism"
)->fetchAll();
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Talaba va o‘qituvchilar — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light">
<nav class="navbar bg-white border-bottom"><div class="container"><a class="navbar-brand fw-bold text-primary" href="index.php">Bilim Yo‘li · Boshqaruv</a><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="oqituvchi-arizalari.php">O‘qituvchi arizalari</a><a class="btn btn-outline-danger" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Talaba va o‘qituvchini biriktirish</h1><p class="text-secondary">Admin kursni o‘qituvchiga biriktiradi, kursga yozilish so‘rovini tasdiqlaydi va talabaning o‘z o‘qituvchisini belgilaydi.</p>
<?php if ($xabar): ?><div class="alert alert-success"><?= biriktirishXavfsiz($xabar) ?></div><?php endif; ?><?php if ($xato): ?><div class="alert alert-danger"><?= biriktirishXavfsiz($xato) ?></div><?php endif; ?>
<section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h4">Kursga o‘qituvchi biriktirish</h2><?php if (!$kurslar || !$oqituvchilar): ?><div class="alert alert-info mb-0">Biriktirish uchun kurs va faol o‘qituvchi kerak.</div><?php else: ?><form method="post" class="row g-3 align-items-end"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="assign_course_teacher"><div class="col-md-5"><label class="form-label" for="assign_course">Kurs</label><select class="form-select" id="assign_course" name="kurs_id" required><option value="">Tanlang</option><?php foreach ($kurslar as $kurs): ?><option value="<?= (int) $kurs['id'] ?>"><?= biriktirishXavfsiz($kurs['nomi']) ?> — <?= biriktirishXavfsiz($kurs['holat']) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="assign_teacher">O‘qituvchi</label><select class="form-select" id="assign_teacher" name="teacher_id" required><option value="">Tanlang</option><?php foreach ($oqituvchilar as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= biriktirishXavfsiz($teacher['ism'] . ' ' . $teacher['familiya'] . ' · ' . $teacher['elektron_pochta']) ?></option><?php endforeach; ?></select></div><div class="col-md-3 form-check"><input class="form-check-input" type="checkbox" id="mavjud_materiallarni_berish" name="mavjud_materiallarni_berish" value="1" checked><label class="form-check-label" for="mavjud_materiallarni_berish">Mavjud dars va odatiy vazifalarni ham biriktirish</label></div><div class="col-md-4 form-check"><input class="form-check-input" type="checkbox" id="biriktirilmagan_talabalarni_berish" name="biriktirilmagan_talabalarni_berish" value="1" checked><label class="form-check-label" for="biriktirilmagan_talabalarni_berish">Oqituvchisi belgilanmagan faol talabalarni biriktirish</label></div><div class="col-12"><button class="btn btn-primary" type="submit">Kursga biriktirish</button></div></form><?php endif; ?>
<div class="mt-4"><h3 class="h6 fw-bold">Biriktirilgan o‘qituvchilar</h3><?php if (!$kursOqituvchilari): ?><p class="text-secondary">Qo‘shimcha biriktirilgan o‘qituvchi yo‘q.</p><?php else: ?><div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Kurs</th><th>O‘qituvchi</th><th></th></tr></thead><tbody><?php foreach ($kursOqituvchilari as $item): ?><tr><td><?= biriktirishXavfsiz((string) ($kursNomlari[$item['kurs_id']] ?? 'Kurs')) ?></td><td><?= biriktirishXavfsiz($item['ism'] . ' ' . $item['familiya']) ?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="remove_course_teacher"><input type="hidden" name="kurs_id" value="<?= (int) $item['kurs_id'] ?>"><input type="hidden" name="teacher_id" value="<?= (int) $item['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Olib tashlash</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
</div></section>

<section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h4">Kursga yozilish so‘rovlari</h2><?php if (!$kutilayotganlar): ?><p class="text-secondary mb-0">Yangi so‘rov yo‘q.</p><?php else: ?><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Talaba</th><th>Kurs</th><th>O‘qituvchini tanlang</th><th>Amal</th></tr></thead><tbody><?php foreach ($kutilayotganlar as $sorov): ?><tr><td><?= biriktirishXavfsiz($sorov['ism'] . ' ' . $sorov['familiya']) ?><br><small><?= biriktirishXavfsiz($sorov['elektron_pochta']) ?></small></td><td><?= biriktirishXavfsiz($sorov['kurs_nomi']) ?></td><td><form method="post" class="d-flex gap-2"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="approve_enrollment"><input type="hidden" name="enrollment_id" value="<?= (int) $sorov['enrollment_id'] ?>"><input type="hidden" name="kurs_id" value="<?= (int) $sorov['kurs_id'] ?>"><select class="form-select form-select-sm" name="teacher_id" required><option value="">O‘qituvchi tanlang</option><?php foreach ($oqituvchilar as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= biriktirishXavfsiz($teacher['ism'] . ' ' . $teacher['familiya']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-success" type="submit">Tasdiqlash</button></form></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="reject_enrollment"><input type="hidden" name="enrollment_id" value="<?= (int) $sorov['enrollment_id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Rad etish</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></section>

<section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h4">Talabani bevosita kursga yozish</h2><form method="post" class="row g-3 align-items-end"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="manual_enrollment"><div class="col-md-4"><label class="form-label" for="student_id">Talaba</label><select class="form-select" id="student_id" name="student_id" required><option value="">Talaba tanlang</option><?php foreach ($talabalar as $student): ?><option value="<?= (int) $student['id'] ?>"><?= biriktirishXavfsiz($student['ism'] . ' ' . $student['familiya'] . ' · ' . $student['elektron_pochta']) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="manual_course">Kurs</label><select class="form-select" id="manual_course" name="kurs_id" required><option value="">Tasdiqlangan kurs</option><?php foreach ($kurslar as $kurs): if ($kurs['holat'] === 'approved'): ?><option value="<?= (int) $kurs['id'] ?>"><?= biriktirishXavfsiz($kurs['nomi']) ?></option><?php endif; endforeach; ?></select></div><div class="col-md-3"><label class="form-label" for="manual_teacher">O‘qituvchi</label><select class="form-select" id="manual_teacher" name="teacher_id" required><option value="">Tanlang</option><?php foreach ($oqituvchilar as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= biriktirishXavfsiz($teacher['ism'] . ' ' . $teacher['familiya']) ?></option><?php endforeach; ?></select></div><div class="col-md-1"><button class="btn btn-primary" type="submit">Ochish</button></div></form></div></section>

<section class="card shadow-sm"><div class="card-body"><h2 class="h4">Faol talaba biriktirishlari</h2><?php if (!$faolBiriktirishlar): ?><p class="text-secondary mb-0">Faol yozilish topilmadi.</p><?php else: ?><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Talaba</th><th>Kurs</th><th>O‘qituvchi</th><th>O‘qituvchini o‘zgartirish</th></tr></thead><tbody><?php foreach ($faolBiriktirishlar as $item): ?><tr><td><?= biriktirishXavfsiz($item['talaba_ismi'] . ' ' . $item['talaba_familiyasi']) ?></td><td><?= biriktirishXavfsiz($item['kurs_nomi']) ?></td><td><?= biriktirishXavfsiz(trim(($item['teacher_ismi'] ?? '') . ' ' . ($item['teacher_familiyasi'] ?? '')) ?: 'Biriktirilmagan') ?></td><td><form method="post" class="d-flex gap-2"><input type="hidden" name="csrf_token" value="<?= biriktirishXavfsiz($_SESSION['csrf_token']) ?>"><input type="hidden" name="amal" value="assign_student"><input type="hidden" name="enrollment_id" value="<?= (int) $item['enrollment_id'] ?>"><input type="hidden" name="kurs_id" value="<?= (int) $item['kurs_id'] ?>"><select class="form-select form-select-sm" name="teacher_id" required><option value="">Yangi o‘qituvchi</option><?php foreach ($oqituvchilar as $teacher): ?><option value="<?= (int) $teacher['id'] ?>" <?= (int) $item['oqituvchi_id'] === (int) $teacher['id'] ? 'selected' : '' ?>><?= biriktirishXavfsiz($teacher['ism'] . ' ' . $teacher['familiya']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary" type="submit">Saqlash</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></section>
</main></body></html>
