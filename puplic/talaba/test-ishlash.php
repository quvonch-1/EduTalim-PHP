<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') { header('Location: ../auth/login.php'); exit; }
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/mavzu-test-huquqi.php';
// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 106–124-betlar — POST ma’lumotlarini tekshirish va MySQL so‘rovlari.
// Savol va javoblar faqat talaba yozilgan, tasdiqlangan kursning e’lon qilingan testidan olinadi.
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token']=bin2hex(random_bytes(32)); }
function testPlayEscape(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$studentId=(int)$_SESSION['user_id'];$testId=filter_input(INPUT_GET,'test_id',FILTER_VALIDATE_INT);
if(!$testId){http_response_code(404);exit('Test topilmadi.');}
$testQ=$pdo->prepare("SELECT t.id,t.kurs_id,t.dars_id,t.nomi,t.vaqt_chegarasi_daqiqa,t.savol_uchun_ball,c.nomi AS course_title,d.nomi AS lesson_title FROM testlar t INNER JOIN kurslar c ON c.id=t.kurs_id LEFT JOIN darslar d ON d.id=t.dars_id INNER JOIN kursga_yozilishlar e ON e.kurs_id=c.id WHERE t.id=:test_id AND e.talaba_id=:student_id AND e.holat IN ('active','completed') AND c.holat='approved' AND t.holat='published' LIMIT 1");
$testQ->execute(['test_id'=>$testId,'student_id'=>$studentId]);$test=$testQ->fetch();
if(!$test){http_response_code(404);exit('Test topilmadi yoki sizda uni ishlash huquqi yo‘q.');}
$kursProgressi = [];
$joriyDarsHolati = null;
if (!empty($test['dars_id'])) {
    $kursProgressi = talabaKursMavzuProgress($pdo, $studentId, (int) $test['kurs_id']);
    $joriyDarsHolati = $kursProgressi[(int) $test['dars_id']] ?? null;
    if (!$joriyDarsHolati || !$joriyDarsHolati['ochiq']) {
        http_response_code(403);
        ?>
        <!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mavzu qulflangan — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><main class="container py-5" style="max-width:720px"><div class="card shadow-sm"><div class="card-body p-4"><h1 class="h3 fw-bold">Bu mavzu hozircha qulflangan</h1><p class="text-secondary">Avval oldingi mavzu testidan kamida 90% oling. Test havolasini to‘g‘ridan-to‘g‘ri ochish ham mavzuni ochmaydi.</p><a class="btn btn-primary" href="darslar.php?kurs_id=<?=(int)$test['kurs_id']?>">Ochiq darsga qaytish</a></div></div></main></body></html>
        <?php
        exit;
    }
}
$duelId=filter_input(INPUT_GET,'duel_id',FILTER_VALIDATE_INT);$duel=null;$isChallenger=false;
if($duelId){
    $dq=$pdo->prepare("SELECT id,boshlovchi_id,raqib_id,holat,boshlovchi_balli,raqib_balli FROM bellashuvlar WHERE id=:duel_id AND sinov_id=:test_id AND (boshlovchi_id=:challenger_student OR raqib_id=:opponent_student) LIMIT 1");
    $dq->execute(['duel_id'=>$duelId,'test_id'=>$testId,'challenger_student'=>$studentId,'opponent_student'=>$studentId]);$duel=$dq->fetch();
    if(!$duel||$duel['holat']!=='accepted'){http_response_code(404);exit('Duel topilmadi yoki hali boshlashga tayyor emas.');}
    $isChallenger=(int)$duel['boshlovchi_id']===$studentId;
    if(($isChallenger?$duel['boshlovchi_balli']:$duel['raqib_balli'])!==null){header('Location: duel.php');exit;}
}
$attemptId=filter_input(INPUT_GET,'natija',FILTER_VALIDATE_INT);$result=null;
if($attemptId){$rq=$pdo->prepare('SELECT ball,yakunlangan_vaqt FROM test_urinishlari WHERE id=:id AND sinov_id=:test_id AND talaba_id=:student_id AND yakunlangan_vaqt IS NOT NULL');$rq->execute(['id'=>$attemptId,'test_id'=>$testId,'student_id'=>$studentId]);$result=$rq->fetch()?:null;}
$timerKey='test_started_'.$studentId.'_'.$testId.'_'.($duelId?:0);
$limitSeconds=max(1,(int)$test['vaqt_chegarasi_daqiqa'])*60;
if(!$result&&!isset($_SESSION[$timerKey]))$_SESSION[$timerKey]=time();
$startedAt=(int)($_SESSION[$timerKey]??time());
$remainingSeconds=max(0,$limitSeconds-(time()-$startedAt));
$timeExpired=$remainingSeconds<=0;
if($result){unset($_SESSION[$timerKey]);}
$q=$pdo->prepare('SELECT id,savol_matni,tartib_raqami FROM test_savollari WHERE sinov_id=:test_id ORDER BY tartib_raqami,id');$q->execute(['test_id'=>$testId]);$questions=$q->fetchAll();
$optionQ=$pdo->prepare('SELECT variant_harfi,variant_matni FROM test_variantlari WHERE savol_id=:question_id ORDER BY variant_harfi');
foreach($questions as &$question){$optionQ->execute(['question_id'=>(int)$question['id']]);$question['options']=$optionQ->fetchAll();}unset($question);
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'&&!$result){
    if(!hash_equals((string)$_SESSION['csrf_token'],(string)($_POST['csrf_token']??'')))$errors[]='So‘rov tekshiruvidan o‘tmadi. Sahifani yangilang.';
    if(!$questions)$errors[]='Bu testda savollar mavjud emas.';
    $answers=$_POST['javob']??[];if(!is_array($answers))$answers=[];
    $correctQ=$pdo->prepare('SELECT q.id,o.variant_harfi FROM test_savollari q INNER JOIN test_variantlari o ON o.savol_id=q.id AND o.javob_togri=1 WHERE q.sinov_id=:test_id');$correctQ->execute(['test_id'=>$testId]);$correct=[];foreach($correctQ->fetchAll() as $row)$correct[(int)$row['id']]=$row['variant_harfi'];
    $score=0.0;
    foreach($questions as $question){$qid=(int)$question['id'];$choice=strtoupper((string)($answers[$qid]??''));if($choice===''){if(!$timeExpired)$errors[]='Har bir savolga javob tanlang.';continue;}$exists=false;foreach($question['options'] as $option){if($option['variant_harfi']===$choice){$exists=true;break;}}if(!$exists){$errors[]='Javoblardan biri noto‘g‘ri yuborildi. Sahifani yangilang.';break;}if(isset($correct[$qid])&&$choice===$correct[$qid])$score+=(float)$test['savol_uchun_ball'];}
    if(!$errors){
        try{
            $pdo->beginTransaction();
            $ins=$pdo->prepare('INSERT INTO test_urinishlari(sinov_id,talaba_id,ball,yakunlangan_vaqt) VALUES(:test_id,:student_id,:score,NOW())');$ins->execute(['test_id'=>$testId,'student_id'=>$studentId,'score'=>$score]);$savedId=(int)$pdo->lastInsertId();
            if($duelId){
                $lock=$pdo->prepare('SELECT boshlovchi_id,raqib_id,holat,boshlovchi_balli,raqib_balli FROM bellashuvlar WHERE id=:duel_id AND sinov_id=:test_id FOR UPDATE');$lock->execute(['duel_id'=>$duelId,'test_id'=>$testId]);$locked=$lock->fetch();
                if(!$locked||$locked['holat']!=='accepted')throw new RuntimeException('Duel hozir ishlashga ochiq emas.');
                $challenger=(int)$locked['boshlovchi_id']===$studentId;$own=$challenger?$locked['boshlovchi_balli']:$locked['raqib_balli'];$other=$challenger?$locked['raqib_balli']:$locked['boshlovchi_balli'];
                if($own!==null)throw new RuntimeException('Siz bu duel testini topshirib bo‘lgansiz.');
                $column=$challenger?'challenger_score':'opponent_score';$status='accepted';$winner=null;$finished=null;
                if($other!==null){$status='completed';$finished=date('Y-m-d H:i:s');$otherId=$challenger?(int)$locked['raqib_id']:(int)$locked['boshlovchi_id'];$winner=$score>(float)$other?$studentId:($score<(float)$other?$otherId:null);}
                $update=$pdo->prepare("UPDATE bellashuvlar SET {$column}=:score,holat=:status,golib_id=:winner_id,yakunlangan_vaqt=:finished_at WHERE id=:duel_id");$update->execute(['score'=>$score,'status'=>$status,'winner_id'=>$winner,'finished_at'=>$finished,'duel_id'=>$duelId]);
            }
            $pdo->commit();$_SESSION['csrf_token']=bin2hex(random_bytes(32));unset($_SESSION[$timerKey]);
            if($duelId){header('Location: duel.php?yakunlandi=1');}else{header('Location: test-ishlash.php?test_id='.$testId.'&natija='.$savedId.($timeExpired?'&vaqt_tugadi=1':''));}exit;
        }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();if($error instanceof RuntimeException){$errors[]=$error->getMessage();}else{error_log('Test javoblarini saqlash xatosi: '.$error->getMessage());$errors[]='Natijani saqlab bo‘lmadi. Qayta urinib ko‘ring.';}}
    }
}
$maxScore=count($questions)*(float)$test['savol_uchun_ball'];
$natijaFoizi = $result && $maxScore > 0 ? round(((float) $result['ball'] / $maxScore) * 100, 1) : null;
$natijaOtdi = $natijaFoizi !== null && $natijaFoizi >= 90.0;
$keyingiDarsId = null;
if ($joriyDarsHolati) {
    $joriyDarsRaqami = (int) $joriyDarsHolati['dars']['tartib_raqami'];
    foreach ($kursProgressi as $darsId => $holat) {
        if ((int) $holat['dars']['tartib_raqami'] > $joriyDarsRaqami && $holat['ochiq']) {
            $keyingiDarsId = (int) $darsId;
            break;
        }
    }
    if ($natijaOtdi && $keyingiDarsId === null) {
        foreach ($kursProgressi as $darsId => $holat) {
            if ((int) $holat['dars']['tartib_raqami'] > $joriyDarsRaqami) {
                $keyingiDarsId = (int) $darsId;
                break;
            }
        }
    }
}
?>
<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=testPlayEscape($test['nomi'])?> — Bilim Yo‘li</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Bilim Yo‘li</a><a class="btn btn-light btn-sm" href="testlar.php">Testlarimga qaytish</a></div></nav><main class="container py-5" style="max-width:900px"><span class="text-primary fw-semibold"><?=testPlayEscape($test['course_title'])?></span><h1 class="fw-bold mt-2"><?=testPlayEscape($test['nomi'])?></h1><p class="text-secondary">Savollar: <?=count($questions)?> · Vaqt chegarasi: <?=(int)$test['vaqt_chegarasi_daqiqa']?> daqiqa · Maksimal ball: <?=testPlayEscape((string)$maxScore)?></p>
<?php if($result):?><?php if(isset($_GET['vaqt_tugadi'])):?><div class="alert alert-warning">Vaqt tugadi. Belgilagan javoblaringiz saqlandi, javobsiz savollar ball olmadi.</div><?php endif;?>
<div class="alert <?=$natijaOtdi?'alert-success':'alert-warning'?>"><strong>Test yakunlandi.</strong> Natijangiz: <?=testPlayEscape((string)$result['ball'])?> / <?=testPlayEscape((string)$maxScore)?> ball (<?=testPlayEscape((string)$natijaFoizi)?>%).<br>
<?php if($natijaOtdi):?>90% talab bajarildi. <?php if($keyingiDarsId):?>Keyingi mavzu ochildi.<?php else:?>Kurs mavzularini tugatdingiz; majburiy loyihalarni topshiring.<?php endif;?>
<?php else:?>90% ga yetmadi. Keyingi mavzu qulflangan; shu testni qayta ishlab, kamida 9/10 to‘g‘ri javob bering.<?php endif;?></div>
<?php if($natijaOtdi&&$keyingiDarsId):?><a class="btn btn-primary" href="darslar.php?kurs_id=<?=(int)$test['kurs_id']?>&amp;dars_id=<?=$keyingiDarsId?>">Keyingi mavzuga o‘tish</a>
<?php elseif($natijaOtdi):?><a class="btn btn-primary" href="darslar.php?kurs_id=<?=(int)$test['kurs_id']?>">Kursga qaytish</a>
<?php else:?><a class="btn btn-primary" href="test-ishlash.php?test_id=<?=$testId?>">Testni qayta ishlash</a><?php endif;?> <a class="btn btn-outline-secondary" href="testlar.php">Testlar ro‘yxati</a>
<?php elseif(!$questions):?><div class="alert alert-warning">O‘qituvchi bu testga hali savol qo‘shmagan.</div>
<?php else:?><?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error):?><li><?=testPlayEscape($error)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="alert alert-info" role="status">Qolgan vaqt: <strong id="qolgan-vaqt" data-seconds="<?=$remainingSeconds?>"></strong>. Vaqt tugaganda belgilangan javoblar avtomatik yuboriladi.</div><form id="test-form" method="post" class="card shadow-sm"><div class="card-body p-4"><input type="hidden" name="csrf_token" value="<?=testPlayEscape((string)$_SESSION['csrf_token'])?>"><?php foreach($questions as $index=>$question):?><fieldset class="mb-4"><legend class="h5"><?=($index+1)?>. <?=testPlayEscape($question['savol_matni'])?></legend><?php foreach($question['options'] as $option):?><div class="form-check"><input class="form-check-input" type="radio" id="q<?=$question['id']?>_<?=$option['variant_harfi']?>" name="javob[<?=$question['id']?>]" value="<?=testPlayEscape($option['variant_harfi'])?>" <?=strtoupper((string)($_POST['javob'][$question['id']]??''))===$option['variant_harfi']?'checked':''?>><label class="form-check-label" for="q<?=$question['id']?>_<?=$option['variant_harfi']?>"><?=testPlayEscape($option['variant_matni'])?></label></div><?php endforeach;?></fieldset><?php endforeach;?><button class="btn btn-primary" type="submit">Javoblarni yuborish</button></div></form><script>
const timer=document.getElementById('qolgan-vaqt');const form=document.getElementById('test-form');let left=Number(timer.dataset.seconds);function showTime(){const m=Math.floor(left/60);const s=left%60;timer.textContent=String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');if(left<=0){form.submit();return;}left--;setTimeout(showTime,1000);}showTime();
</script><?php endif;?></main></body></html>
