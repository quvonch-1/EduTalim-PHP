<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['user_role'] ?? ''), ['teacher', 'admin', 'super_admin'], true)) { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/kurs-huquqi.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
function testEscape(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$teacherId = (int) $_SESSION['user_id'];
$q = $pdo->prepare("SELECT c.id,c.nomi FROM kurslar c WHERE ".oqituvchiKursSharti('c')." AND c.holat='approved' ORDER BY c.nomi");
$q->execute(oqituvchiKursParametrlari($teacherId)); $courses=$q->fetchAll();
$errors=[]; $title=trim((string)($_POST['test_nomi']??'')); $courseId=(int)($_POST['kurs_id']??$_GET['kurs_id']??0);
$minutes=filter_var($_POST['vaqt']??10,FILTER_VALIDATE_INT); $points=filter_var($_POST['ball']??1,FILTER_VALIDATE_FLOAT);
$status=(string)($_POST['holat']??'draft'); $questions=$_POST['savollar']??[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals((string)$_SESSION['csrf_token'],(string)($_POST['csrf_token']??''))) $errors[]='So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.';
    if ($title==='' || mb_strlen($title)>190) $errors[]='Test nomini kiriting (190 belgigacha).';
    if ($minutes===false || $minutes<1 || $minutes>180) $errors[]='Vaqt 1 dan 180 daqiqagacha bo‘lishi kerak.';
    if ($points===false || $points<=0 || $points>100) $errors[]='Savol bali 0 dan katta va 100 dan oshmasligi kerak.';
    if (!in_array($status,['draft','published'],true)) $errors[]='Test holati noto‘g‘ri.';
    $ownsCourse=false; foreach($courses as $course){if((int)$course['id']===$courseId){$ownsCourse=true;break;}}
    if(!$ownsCourse) $errors[]='O‘zingizning tasdiqlangan kursingizni tanlang.';
    if(!is_array($questions)||count($questions)<1||count($questions)>50) $errors[]='Testda 1 tadan 50 tagacha savol bo‘lishi kerak.';
    else foreach($questions as $question){
        if(trim((string)($question['matn']??''))===''||mb_strlen((string)$question['matn'])>5000){$errors[]='Savol matnini kiriting.';break;}
        if(!in_array(strtolower((string)($question['togri_javob']??'')),['a','b','c','d'],true)){$errors[]='Har bir savolda to‘g‘ri javobni belgilang.';break;}
        foreach(['a','b','c','d'] as $letter){$answer=trim((string)($question['javob_'.$letter]??''));if($answer===''||mb_strlen($answer)>1000){$errors[]='Har bir savolning to‘rtta javobini kiriting.';break 2;}}
    }
    if(!$errors){
        try{
            $pdo->beginTransaction();
            $ins=$pdo->prepare('INSERT INTO testlar(kurs_id,nomi,vaqt_chegarasi_daqiqa,savol_uchun_ball,holat) VALUES(:course_id,:title,:minutes,:points,:status)');
            $ins->execute(['course_id'=>$courseId,'title'=>$title,'minutes'=>$minutes,'points'=>$points,'status'=>$status]); $testId=(int)$pdo->lastInsertId();
            $qi=$pdo->prepare('INSERT INTO test_savollari(sinov_id,savol_matni,tartib_raqami) VALUES(:test_id,:question_text,:position)');
            $oi=$pdo->prepare('INSERT INTO test_variantlari(savol_id,variant_harfi,variant_matni,javob_togri) VALUES(:question_id,:option_code,:option_text,:is_correct)');
            foreach(array_values($questions) as $index=>$question){$qi->execute(['test_id'=>$testId,'question_text'=>trim((string)$question['matn']),'position'=>$index+1]);$questionId=(int)$pdo->lastInsertId();foreach(['a','b','c','d'] as $letter){$oi->execute(['question_id'=>$questionId,'option_code'=>strtoupper($letter),'option_text'=>trim((string)$question['javob_'.$letter]),'is_correct'=>strtolower((string)$question['togri_javob'])===$letter?1:0]);}}
            $pdo->commit(); $_SESSION['csrf_token']=bin2hex(random_bytes(32)); header('Location: testlar.php?yaratildi=1'); exit;
        }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();error_log('Test saqlash xatosi: '.$error->getMessage());$errors[]='Test saqlanmadi. Qayta urinib ko‘ring.';}
    }
}
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Test yaratish — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a><a class="btn btn-light btn-sm" href="testlar.php">Testlarim</a></div></nav><main class="container py-5" style="max-width:950px"><h1 class="fw-bold">Test yaratish</h1><p class="text-secondary">Savol va javoblarni kiriting. Testni qoralama yoki talabalarga ochiq holatda saqlashingiz mumkin.</p>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error):?><li><?=testEscape($error)?></li><?php endforeach;?></ul></div><?php endif;?>
<?php if(!$courses):?><div class="alert alert-info">Avval administrator tasdiqlagan kursingiz bo‘lishi kerak. <a href="kurslar.php">Kurslarim</a></div><?php endif;?>
<form method="post" class="card shadow-sm"><div class="card-body p-4"><input type="hidden" name="csrf_token" value="<?=testEscape((string)$_SESSION['csrf_token'])?>"><div class="row g-3"><div class="col-md-6"><label class="form-label" for="kurs">Kurs</label><select class="form-select" id="kurs" name="kurs_id" required><option value="">Kursni tanlang</option><?php foreach($courses as $course):?><option value="<?=(int)$course['id']?>" <?=$courseId===(int)$course['id']?'selected':''?>><?=testEscape($course['nomi'])?></option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label" for="nom">Test nomi</label><input class="form-control" id="nom" name="test_nomi" maxlength="190" value="<?=testEscape($title)?>" required></div><div class="col-md-4"><label class="form-label" for="vaqt">Vaqt (daqiqa)</label><input class="form-control" type="number" id="vaqt" name="vaqt" min="1" max="180" value="<?=testEscape((string)($minutes?:10))?>" required></div><div class="col-md-4"><label class="form-label" for="ball">Har savol bali</label><input class="form-control" type="number" id="ball" name="ball" min="0.01" max="100" step="0.01" value="<?=testEscape((string)($points?:1))?>" required></div><div class="col-md-4"><label class="form-label" for="holat">Holati</label><select class="form-select" id="holat" name="holat"><option value="draft">Qoralama</option><option value="published" <?=$status==='published'?'selected':''?>>Talabalarga ochiq</option></select></div></div><hr><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h4 mb-0">Savollar</h2><button class="btn btn-outline-primary" id="qosh" type="button">+ Savol qo‘shish</button></div><div id="savollar"></div><button class="btn btn-primary mt-3" type="submit" <?=!$courses?'disabled':''?>>Testni saqlash</button></div></form></main>
<script>
const box=document.getElementById('savollar');let count=0;function addQuestion(){const n=count++;const card=document.createElement('section');card.className='card mb-3';card.innerHTML=`<div class="card-body"><div class="d-flex justify-content-between"><h3 class="h6">Savol ${n+1}</h3><button class="btn btn-sm btn-outline-danger" type="button" data-remove>Savolni o‘chirish</button></div><label class="form-label" for="q${n}">Savol matni</label><textarea class="form-control mb-3" id="q${n}" name="savollar[${n}][matn]" required></textarea><fieldset><legend class="h6">Javob variantlari (to‘g‘risini belgilang)</legend>${['a','b','c','d'].map(x=>`<div class="input-group mb-2"><span class="input-group-text"><input type="radio" name="savollar[${n}][togri_javob]" value="${x}" required aria-label="To‘g‘ri javob ${x}"></span><input class="form-control" name="savollar[${n}][javob_${x}]" placeholder="${x.toUpperCase()} javobi" required></div>`).join('')}</fieldset></div>`;box.appendChild(card)}document.getElementById('qosh').addEventListener('click',addQuestion);box.addEventListener('click',e=>{if(e.target.matches('[data-remove]')&&box.children.length>1)e.target.closest('section').remove()});addQuestion();
</script></body></html>
