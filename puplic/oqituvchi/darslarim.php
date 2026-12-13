<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 31–33-betlar — filter_input() bilan GET qiymatini tekshirish.
$kursId = filter_input(INPUT_GET, 'kurs_id', FILTER_VALIDATE_INT);
$sql = "SELECT d.id, d.nomi, d.tavsif, d.tartib_raqami, d.holat, d.video_manzili,
               c.id AS kurs_id, c.nomi AS kurs_nomi,
               muallif.ism AS muallif_ismi, muallif.familiya AS muallif_familiyasi
        FROM darslar d
        INNER JOIN kurslar c ON c.id = d.kurs_id
        INNER JOIN foydalanuvchilar muallif ON muallif.id = c.oqituvchi_id
        WHERE " . oqituvchiKursSharti('c');
$parametrlar = oqituvchiKursParametrlari((int) $_SESSION['user_id']);
if (($_SESSION['user_role'] ?? '') === 'teacher') {
    $sql .= ' AND d.oqituvchi_id = :lesson_teacher_id';
    $parametrlar['lesson_teacher_id'] = (int) $_SESSION['user_id'];
}
if ($kursId !== false && $kursId !== null && $kursId > 0) {
    $sql .= ' AND c.id = :kurs_id';
    $parametrlar['kurs_id'] = $kursId;
}
$sql .= ' ORDER BY c.nomi, d.tartib_raqami, d.id';
$sorov = $pdo->prepare($sql);
$sorov->execute($parametrlar);
$darslar = $sorov->fetchAll();

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 31–33-betlar — htmlspecialchars() bilan matnni xavfsiz chiqarish.
function darslarimXavfsiz(string $matn): string
{
    return htmlspecialchars($matn, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Darslarim — Bilim Yo‘li</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container">
  <a class="navbar-brand fw-bold" href="<?= ($_SESSION['user_role'] ?? '') === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>">Bilim Yo‘li</a>
  <div class="navbar-nav flex-row gap-3">
    <a class="nav-link" href="<?= ($_SESSION['user_role'] ?? '') === 'admin' ? '../admin/index.php' : 'kurslar.php' ?>"><?= ($_SESSION['user_role'] ?? '') === 'admin' ? 'Boshqaruv' : 'Kurslarim' ?></a>
    <a class="nav-link active" href="darslarim.php">Darslarim</a>
    <a class="nav-link" href="vazifalar.php">Vazifalar</a>
    <a class="nav-link" href="../auth/logout.php">Chiqish</a>
  </div>
</div></nav>
<main class="container py-5">
  <h1 class="fw-bold">Kurs darslari</h1>
  <p class="text-secondary">Sizga biriktirilgan va o‘zingizga tegishli kurslarning darslari.</p>
  <?php if (!$darslar): ?>
    <div class="alert alert-info">Bu kursda hali dars yo‘q.</div>
  <?php else: ?>
    <div class="table-responsive card shadow-sm"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Tartib</th><th>Dars</th><th>Kurs</th><th>Kurs muallifi</th><th>Holati</th><th></th></tr></thead>
      <tbody><?php foreach ($darslar as $dars): ?>
        <tr>
          <td><?= (int) $dars['tartib_raqami'] ?></td>
          <td><?= darslarimXavfsiz($dars['nomi']) ?></td>
          <td><?= darslarimXavfsiz($dars['kurs_nomi']) ?></td>
          <td><?= darslarimXavfsiz($dars['muallif_ismi'] . ' ' . $dars['muallif_familiyasi']) ?></td>
          <td><?= $dars['holat'] === 'published' ? 'Ochiq' : 'Yashirin' ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="dars-yaratish.php?kurs_id=<?= (int) $dars['kurs_id'] ?>">Dars qo‘shish</a></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</main>
</body>
</html>
