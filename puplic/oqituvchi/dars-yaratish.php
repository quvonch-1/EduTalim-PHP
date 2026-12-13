<?php
declare(strict_types=1);
session_start();

// Dars joylash huquqi faqat tizimga kirgan o‘qituvchiga beriladi.
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';

// O‘qituvchi faqat o‘ziga tegishli yoki unga biriktirilgan kursga dars qo‘sha oladi.
$kursSorovi = $pdo->prepare(
    "SELECT c.id, c.nomi, c.holat FROM kurslar c
     WHERE " . oqituvchiKursSharti('c') . " AND c.holat IN ('draft', 'pending', 'approved')
     ORDER BY c.yaratilgan_vaqt DESC"
);
$kursSorovi->execute(oqituvchiKursParametrlari((int) $_SESSION['user_id']));
$kurslar = $kursSorovi->fetchAll();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function xavfsiz(string $qiymat): string
{
    return htmlspecialchars($qiymat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function darsIniHajmi(string $qiymat): int
{
    $qiymat = trim($qiymat);
    if ($qiymat === '') { return 0; }
    $son = (float) $qiymat;
    $birlik = strtolower(substr($qiymat, -1));
    return (int) ($son * match ($birlik) { 'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1 });
}

$postLimitBytes = darsIniHajmi((string) ini_get('post_max_size'));
$uploadLimitBytes = darsIniHajmi((string) ini_get('upload_max_filesize'));
$requestFileLimitBytes = max(1, min($postLimitBytes - 1024 * 1024, $uploadLimitBytes));
$videoLimitBytes = min(200 * 1024 * 1024, $requestFileLimitBytes);
$materialLimitBytes = min(25 * 1024 * 1024, $requestFileLimitBytes);
$videoLimitMb = max(1, (int) floor($videoLimitBytes / (1024 * 1024)));
$materialLimitMb = max(1, (int) floor($materialLimitBytes / (1024 * 1024)));

$xatolar = [];
$muvaffaqiyat = '';
$tanlanganKurs = (int) ($_POST['kurs_id'] ?? $_GET['kurs_id'] ?? 0);
$darsNomi = trim($_POST['dars_nomi'] ?? '');
$tavsif = trim($_POST['tavsif'] ?? '');
$tartib = (int) ($_POST['tartib_raqami'] ?? 1);
$videoManzili = trim($_POST['video_manzili'] ?? '');
$darsOchiq = isset($_POST['dars_ochiq']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestBytes = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($postLimitBytes > 0 && $requestBytes > $postLimitBytes) {
        $xatolar[] = 'Yuklangan fayl server limitidan oshdi. Video 200 MB gacha bo‘lishi kerak; XAMPP Apache sozlamalarini ham tekshiring.';
    } else {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $xatolar[] = 'So‘rovni tekshirib bo‘lmadi. Sahifani yangilang va qayta urinib ko‘ring.';
    }
    if ($darsNomi === '' || mb_strlen($darsNomi) > 190) {
        $xatolar[] = 'Dars nomini kiriting. U 190 belgidan oshmasin.';
    }
    if ($tartib < 1) {
        $xatolar[] = 'Dars tartib raqami kamida 1 bo‘lishi kerak.';
    }
    if ($videoManzili !== '') {
        $videoQismlari = parse_url($videoManzili);
        if (!filter_var($videoManzili, FILTER_VALIDATE_URL)
            || !in_array(strtolower($videoQismlari['scheme'] ?? ''), ['http', 'https'], true)) {
            $xatolar[] = 'Video manzili http yoki https bilan boshlanadigan to‘g‘ri havola bo‘lsin.';
        }
    }
    $videoFayl = $_FILES['video_fayli'] ?? null;
    $videoExt = '';
    $videoTanlangan = $videoFayl && $videoFayl['error'] !== UPLOAD_ERR_NO_FILE;
    if ($videoTanlangan) {
        $videoTurlari = [
            'mp4' => ['video/mp4', 'application/octet-stream'],
            'webm' => ['video/webm', 'application/octet-stream'],
            'ogv' => ['video/ogg', 'application/ogg', 'application/octet-stream'],
        ];
        if ($videoFayl['error'] !== UPLOAD_ERR_OK) {
            if ($videoFayl['error'] === UPLOAD_ERR_INI_SIZE || $videoFayl['error'] === UPLOAD_ERR_FORM_SIZE) {
                $xatolar[] = "Video fayli XAMPP yuklash chegarasidan oshdi. Bu sahifada video 200 MB gacha bo‘lishi mumkin.";
            } else {
                $xatolar[] = 'Video yuklanmadi. Fayl turi va XAMPP server sozlamalarini tekshiring.';
            }
        } else {
            $videoExt = strtolower(pathinfo($videoFayl['name'], PATHINFO_EXTENSION));
            $videoMime = (new finfo(FILEINFO_MIME_TYPE))->file($videoFayl['tmp_name']);
            if ($videoFayl['size'] > $videoLimitBytes) {
                $xatolar[] = "Video fayli {$videoLimitMb} MB dan oshmasligi kerak (XAMPP server cheklovi).";
            } elseif (!isset($videoTurlari[$videoExt]) || !in_array($videoMime, $videoTurlari[$videoExt], true)) {
                $xatolar[] = 'Faqat MP4, WebM yoki OGV video faylini yuklash mumkin.';
            }
        }
        if ($videoManzili !== '') {
            $xatolar[] = 'Video havolasi yoki video fayli tanlang; ikkalasini bir vaqtda kiritmang.';
        }
    }

    $meningKursim = null;
    foreach ($kurslar as $kurs) {
        if ((int) $kurs['id'] === $tanlanganKurs) {
            $meningKursim = $kurs;
            break;
        }
    }
    if (!$meningKursim) {
        $xatolar[] = 'O‘zingizga tegishli kursni tanlang.';
    }

    $ruxsatEtganKengaytmalar = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'];
    $mimeTurlari = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
    ];
    $yuklanadiganFayllar = [];
    $fayllar = $_FILES['materiallar'] ?? null;
    $faylSoni = $fayllar ? count($fayllar['name']) : 0;
    if ($faylSoni > 10) {
        $xatolar[] = 'Bir darsga ko‘pi bilan 10 ta fayl biriktirish mumkin.';
    }

    if ($fayllar) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        for ($i = 0; $i < $faylSoni; $i++) {
            if ($fayllar['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($fayllar['error'][$i] !== UPLOAD_ERR_OK) {
                $xatolar[] = 'Fayl yuklanmadi. Fayl hajmi server cheklovidan oshmaganini tekshiring.';
                continue;
            }
            if ($fayllar['size'][$i] > $materialLimitBytes) {
                $xatolar[] = "Har bir material {$materialLimitMb} MB dan oshmasligi kerak (XAMPP server cheklovi).";
                continue;
            }
            $kengaytma = strtolower(pathinfo($fayllar['name'][$i], PATHINFO_EXTENSION));
            $mime = $finfo->file($fayllar['tmp_name'][$i]);
            if (!in_array($kengaytma, $ruxsatEtganKengaytmalar, true)
                || !in_array($mime, $mimeTurlari[$kengaytma] ?? [], true)) {
                $xatolar[] = 'Faqat PDF, Word, PowerPoint yoki ZIP fayllarini yuklash mumkin.';
                continue;
            }
            $yuklanadiganFayllar[] = [
                'vaqtinchalik_yol' => $fayllar['tmp_name'][$i],
                'asl_nomi' => basename($fayllar['name'][$i]),
                'kengaytma' => $kengaytma,
            ];
        }
    }

    if (!$xatolar) {
        $saqlashPapkasi = dirname(__DIR__, 2) . '/app/storage/materials';
        $videoPapkasi = dirname(__DIR__, 2) . '/app/storage/videos';
        if ((!is_dir($saqlashPapkasi) && !mkdir($saqlashPapkasi, 0770, true) && !is_dir($saqlashPapkasi))
            || ($videoTanlangan && !is_dir($videoPapkasi) && !mkdir($videoPapkasi, 0770, true) && !is_dir($videoPapkasi))) {
            $xatolar[] = 'Fayllarni saqlash papkasini yaratib bo‘lmadi.';
        } else {
            $kochirilganFayllar = [];
            $saqlanganVideoNomi = $videoTanlangan ? bin2hex(random_bytes(24)) . '.' . $videoExt : '';
            try {
                $pdo->beginTransaction();
                $darsSorovi = $pdo->prepare(
                    'INSERT INTO darslar (kurs_id, oqituvchi_id, nomi, tavsif, video_manzili, tartib_raqami, holat)
                     VALUES (:course_id, :teacher_id, :title, :description, :video_url, :position, :status)'
                );
                $darsSorovi->execute([
                    'course_id' => $tanlanganKurs,
                    'teacher_id' => (int) $_SESSION['user_id'],
                    'title' => $darsNomi,
                    'description' => $tavsif !== '' ? $tavsif : null,
                    'video_url' => $videoTanlangan ? 'fayl:' . $saqlanganVideoNomi : ($videoManzili !== '' ? $videoManzili : null),
                    'position' => $tartib,
                    'status' => $darsOchiq ? 'published' : 'hidden',
                ]);
                $yangiDarsId = (int) $pdo->lastInsertId();
                if ($videoTanlangan) {
                    $videoYol = $videoPapkasi . '/' . $saqlanganVideoNomi;
                    if (!move_uploaded_file($videoFayl['tmp_name'], $videoYol)) {
                        throw new RuntimeException('Video faylini saqlash amalga oshmadi.');
                    }
                    $kochirilganFayllar[] = $videoYol;
                }
                $materialQoshish = $pdo->prepare(
                    'INSERT INTO dars_materiallari (dars_id, asl_fayl_nomi, saqlangan_manzil)
                     VALUES (:lesson_id, :original_name, :stored_path)'
                );

                foreach ($yuklanadiganFayllar as $fayl) {
                    $yangiNomi = bin2hex(random_bytes(20)) . '.' . $fayl['kengaytma'];
                    $saqlanganYol = $saqlashPapkasi . '/' . $yangiNomi;
                    if (!move_uploaded_file($fayl['vaqtinchalik_yol'], $saqlanganYol)) {
                        throw new RuntimeException('Faylni saqlashda xatolik yuz berdi.');
                    }
                    $kochirilganFayllar[] = $saqlanganYol;
                    $materialQoshish->execute([
                        'lesson_id' => $yangiDarsId,
                        'original_name' => $fayl['asl_nomi'],
                        'stored_path' => 'app/storage/materials/' . $yangiNomi,
                    ]);
                }

                $pdo->commit();
                $muvaffaqiyat = 'Dars saqlandi.';
                $darsNomi = $tavsif = $videoManzili = '';
                $tanlanganKurs = 0;
                $tartib = 1;
                $darsOchiq = false;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Throwable $xato) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($kochirilganFayllar as $yol) {
                    if (is_file($yol)) {
                        unlink($yol);
                    }
                }
                error_log('Darsni saqlash xatosi: ' . $xato->getMessage());
                $xatolar[] = 'Dars yoki fayllarni saqlab bo‘lmadi. Qayta urinib ko‘ring.';
            }
        }
    }
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dars qo‘shish — Bilim Yo‘li</title>
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 278–280-betlar — Bootstrap ulanishi. -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous">
</head>
<body class="bg-light">
  <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 291 va 308-betlar — navigatsiya menyusi. -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a>
      <div class="d-flex flex-wrap align-items-center gap-3">
        <a class="nav-link text-white" href="index.php">O‘qituvchi kabineti</a>
        <a class="nav-link text-white" href="kurslar.php">Kurslarim</a>
        <a class="nav-link text-white" href="onlayn-darslar.php">Onlayn darslar</a>
        <a class="nav-link text-white" href="vazifalar.php">Vazifalar</a>
        <a class="btn btn-light btn-sm" href="../auth/logout.php">Tizimdan chiqish</a>
      </div>
    </div>
  </nav>

  <main class="container py-5">
    <div class="row justify-content-center"><div class="col-lg-8">
      <section class="card shadow-sm"><div class="card-body p-4">
        <h1 class="h3 fw-bold">Dars va material qo‘shish</h1>
        <p class="text-secondary">O‘z kursingizni tanlang, dars tafsilotlarini kiriting va fayllarni biriktiring.</p>

        <?php if ($muvaffaqiyat): ?><div class="alert alert-success"><?= xavfsiz($muvaffaqiyat) ?></div><?php endif; ?>
        <?php if ($xatolar): ?>
          <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($xatolar as $xato): ?><li><?= xavfsiz($xato) ?></li><?php endforeach; ?>
          </ul></div>
        <?php endif; ?>

        <?php if (!$kurslar): ?>
          <div class="alert alert-info mb-0">Dars qo‘shishdan oldin o‘qituvchi sifatida kurs yarating.</div>
        <?php else: ?>
          <!-- Manba: “WEB TEXNOLOGIYALARDAN1.pdf”, PDF 335–337-betlar — forma maydonlari va tugmalar. -->
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= xavfsiz($_SESSION['csrf_token']) ?>">
            <div class="mb-3">
              <label for="kurs_id" class="form-label">Kurs</label>
              <select class="form-select" id="kurs_id" name="kurs_id" required>
                <option value="">Kursni tanlang</option>
                <?php foreach ($kurslar as $kurs): ?>
                  <option value="<?= (int) $kurs['id'] ?>" <?= $tanlanganKurs === (int) $kurs['id'] ? 'selected' : '' ?>>
                    <?= xavfsiz($kurs['nomi']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-3">
              <div class="col-md-8"><label for="dars_nomi" class="form-label">Dars nomi</label>
                <input class="form-control" id="dars_nomi" name="dars_nomi" maxlength="190" value="<?= xavfsiz($darsNomi) ?>" required>
              </div>
              <div class="col-md-4"><label for="tartib_raqami" class="form-label">Tartib raqami</label>
                <input class="form-control" type="number" min="1" id="tartib_raqami" name="tartib_raqami" value="<?= (int) $tartib ?>" required>
              </div>
            </div>
            <div class="my-3"><label for="tavsif" class="form-label">Dars tavsifi</label>
              <textarea class="form-control" id="tavsif" name="tavsif" rows="4"><?= xavfsiz($tavsif) ?></textarea>
            </div>
            <div class="mb-3"><label for="video_manzili" class="form-label">Video dars havolasi (ixtiyoriy)</label>
              <input class="form-control" type="url" id="video_manzili" name="video_manzili" value="<?= xavfsiz($videoManzili) ?>" placeholder="https://...">
            </div>
            <div class="mb-3"><label for="video_fayli" class="form-label">Yoki video dars fayli</label>
              <input class="form-control" type="file" id="video_fayli" name="video_fayli" accept=".mp4,.webm,.ogv">
              <div class="form-text">MP4, WebM yoki OGV; bu XAMPP sozlamasida ko‘pi bilan <?= $videoLimitMb ?> MB. Video havolasi bilan birga tanlamang.</div>
            </div>
            <div class="mb-3"><label for="materiallar" class="form-label">Dars materiallari</label>
              <input class="form-control" type="file" id="materiallar" name="materiallar[]" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" multiple>
              <div class="form-text">PDF, Word, PowerPoint yoki ZIP; har biri <?= $materialLimitMb ?> MB gacha, ko‘pi bilan 10 ta. Umumiy hajm server chegarasidan oshmasin.</div>
            </div>
            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="dars_ochiq" name="dars_ochiq" <?= $darsOchiq ? 'checked' : '' ?>>
              <label class="form-check-label" for="dars_ochiq">Darsni kursga yozilgan talabalarga hozir ochish</label>
            </div>
            <button class="btn btn-primary" type="submit">Darsni saqlash</button>
            <a class="btn btn-outline-secondary ms-2" href="kurslar.php">Bekor qilish</a>
          </form>
        <?php endif; ?>
      </div></section>
    </div></div>
  </main>
</body>
</html>
