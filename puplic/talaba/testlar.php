<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/mavzu-test-huquqi.php';
// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 79–80 va 106–124-betlar — bazadan olingan ma’lumotni chiqarish va tayyor so‘rovlar.
// Talabaga faqat o‘zi yozilgan, tasdiqlangan kurslarning e’lon qilingan testlari ko‘rsatiladi.
$sql="SELECT t.id,t.kurs_id,t.dars_id,t.nomi,t.vaqt_chegarasi_daqiqa,t.savol_uchun_ball,c.nomi AS course_title,
    d.tartib_raqami AS lesson_order,
    (SELECT COUNT(*) FROM test_savollari q WHERE q.sinov_id=t.id) AS question_count,
    (SELECT a.ball FROM test_urinishlari a WHERE a.sinov_id=t.id AND a.talaba_id=:attempt_student AND a.yakunlangan_vaqt IS NOT NULL ORDER BY a.yakunlangan_vaqt DESC,a.id DESC LIMIT 1) AS latest_score,
    (SELECT a.yakunlangan_vaqt FROM test_urinishlari a WHERE a.sinov_id=t.id AND a.talaba_id=:date_student AND a.yakunlangan_vaqt IS NOT NULL ORDER BY a.yakunlangan_vaqt DESC,a.id DESC LIMIT 1) AS latest_date
    FROM testlar t INNER JOIN kurslar c ON c.id=t.kurs_id LEFT JOIN darslar d ON d.id=t.dars_id INNER JOIN kursga_yozilishlar e ON e.kurs_id=c.id
    WHERE e.talaba_id=:enrollment_student AND e.holat IN ('active','completed') AND c.holat='approved' AND t.holat='published'";
$sql .= " GROUP BY t.id,t.kurs_id,t.dars_id,t.nomi,t.vaqt_chegarasi_daqiqa,t.savol_uchun_ball,t.yaratilgan_vaqt,c.nomi,d.tartib_raqami ORDER BY t.yaratilgan_vaqt DESC";
$q=$pdo->prepare($sql);$id=(int)$_SESSION['user_id'];$q->execute(['attempt_student'=>$id,'date_student'=>$id,'enrollment_student'=>$id]);$tests=$q->fetchAll();
$progressByCourse=[];
foreach($tests as $test){
    $courseId=(int)$test['kurs_id'];
    if(!isset($progressByCourse[$courseId]))$progressByCourse[$courseId]=talabaKursMavzuProgress($pdo,$id,$courseId);
}
foreach($tests as &$test){
    $state=!empty($test['dars_id'])?($progressByCourse[(int)$test['kurs_id']][(int)$test['dars_id']]??null):null;
    $test['mavzu_open']=$state===null||$state['ochiq'];
    $test['best_percent']=$state['foiz']??null;
    $test['latest_percent']=null;
    $max=(int)$test['question_count']*(float)$test['savol_uchun_ball'];
    if($max>0&&$test['latest_score']!==null)$test['latest_percent']=round(((float)$test['latest_score']/$max)*100,1);
}
unset($test);
function testListEscape(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Testlarim — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><nav class="navbar navbar-expand-lg navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a><div class="navbar-nav ms-auto"><a class="nav-link" href="index.php">Mening ta’limim</a><a class="nav-link" href="darslar.php">Darslar</a><a class="nav-link" href="vazifalar.php">Vazifalar</a><a class="nav-link active" href="testlar.php">Testlar</a><a class="nav-link" href="duel.php">Duel</a><a class="nav-link" href="reyting.php">Reyting</a><a class="nav-link" href="../auth/logout.php">Chiqish</a></div></div></nav>
<main class="container py-5"><h1 class="fw-bold">Testlarim</h1><p class="text-secondary">Har mavzudagi aralash testdan kamida 90% olgach keyingi mavzu ochiladi.</p>
<?php if(!$tests):?><div class="alert alert-info">Siz yozilgan kurslarda hozircha ochiq test yo‘q.</div><?php else:?><div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3"><?php foreach($tests as $test):?><div class="col"><article class="card h-100 shadow-sm"><div class="card-body"><span class="badge text-bg-primary mb-2"><?=testListEscape($test['course_title'])?></span><h2 class="h5 fw-bold"><?=testListEscape($test['nomi'])?></h2><p class="text-secondary mb-1">Savollar: <?=(int)$test['question_count']?> ta</p><p class="text-secondary">Vaqt: <?=(int)$test['vaqt_chegarasi_daqiqa']?> daqiqa</p><?php if($test['latest_percent']!==null):?><p class="mb-1">So‘nggi natija: <strong><?=testListEscape((string)$test['latest_percent'])?>%</strong></p><?php endif;?><?php if($test['best_percent']!==null):?><p class="mb-2">Eng yaxshi natija: <strong><?=testListEscape((string)$test['best_percent'])?>%</strong></p><?php endif;?><?php if($test['mavzu_open']):?><a class="btn btn-primary" href="test-ishlash.php?test_id=<?=(int)$test['id']?>">Testni boshlash</a><?php else:?><button class="btn btn-secondary" type="button" disabled>Qulflangan</button><p class="small text-secondary mt-2 mb-0">Avvalgi mavzu testidan 90% olgach ochiladi.</p><?php endif;?></div></article></div><?php endforeach;?></div><?php endif;?></main></body></html>
