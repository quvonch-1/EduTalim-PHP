<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/*
 * Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60 va 106–124-betlar —
 * PDO tayyorlangan so‘rovlari; mazmun va 90% sharti foydalanuvchi bergan kurs rejasidan.
 * Bu fayl faqat PHP CLI orqali bir marta ishga tushiriladigan mahalliy sozlash vositasi.
 */
require_once __DIR__ . '/../app/config/database.php';

$kursId = 2;
$tartiblar = [
    'HTML bilan tanishuv',
    'HTML form tegi',
    'CSS',
    'CSS (border, margin, padding, color)',
    'Bootstrap',
    'Git',
    'Gitlab va Git 2-qism',
    'Veb-server, php',
    'PHP 2-qism',
    'PHP 3-qism',
    'Ma’lumotlar omborini yaratish',
    'SQL',
    'SQL - JOIN',
    'MO’ga PHP orqali ma’lumot kiritish, PDO sinfi, static orqali sinf elementlarini olish.',
    'MO’dan PHP orqali ma’lumotni olish, sinf elementlari huquqi',
    'Sehrli usullar (Magic methods)',
    'Symfony freymvorkida loyiha yaratish, PhpStorm bilan tanishish.',
    'Swagger bilan tanishish, MO’iga loyihani ulash.',
    'Entity haqida tushuncha. Book Entity’sini yaratish',
    'PSR, Symfony sinflari, Category Entity’sini yaratish',
    'User entity va atributlar',
    'Filter, Controller',
    'Design Pattern - Factory',
    'Manager, Tranzaksiyalar',
    'DTO',
    'Token orqali avtorizatsiya',
    'RegExp (Regular Expression), Muntazam Ifoda, Symfony buyruqlari.',
    'MediaObject',
    'Repozitory, SQL funksiyalari',
    'JavaScript',
    'JavaScript’da funksiyalar',
    'Front-end uchun VueJs’ni o’rnatish',
    'VueJS komponentlari, vue-router, layout, Login sahifa',
    'VueJS Props, emit, ref, reactive.',
    'VueJS pinia, state_management, getCategories.',
    'VueJS logOut, kategoriyani o\'zgartirish, kitob yaratish.',
    'VueJS kitoblarni va kitobni olish, watch() funksiyasi, i18n',
];

// Har mavzudagi qo‘shimcha savollar: savol, to‘g‘ri javob, uchta chalg‘ituvchi javob.
$qoshimcha = [
    1 => [
        ['q' => 'Matnni paragraf qilib belgilaydigan HTML tegi qaysi?', 'c' => '<p>', 'w' => ['<head>', '<tr>', '<meta>']],
        ['q' => 'Boshqa sahifaga o‘tadigan havola qaysi teg bilan tuziladi?', 'c' => '<a>', 'w' => ['<img>', '<div>', '<form>']],
        ['q' => 'Tartib raqamisiz ro‘yxat uchun qaysi teg ishlatiladi?', 'c' => '<ul>', 'w' => ['<ol>', '<table>', '<nav>']],
        ['q' => 'HTML5 hujjati boshida qaysi e’lon yoziladi?', 'c' => '<!DOCTYPE html>', 'w' => ['<html5>', '<meta html>', '<head type="html">']],
        ['q' => 'Eng yuqori darajadagi sarlavha qaysi teg?', 'c' => '<h1>', 'w' => ['<h6>', '<header>', '<title>']],
    ],
    2 => [
        ['q' => 'label maydonini input bilan bog‘lash uchun qaysi juftlik ishlatiladi?', 'c' => 'label for qiymati input id bilan teng bo‘ladi', 'w' => ['label name input type bilan teng bo‘ladi', 'input value label class bilan teng bo‘ladi', 'form action input href bilan teng bo‘ladi']],
        ['q' => 'Formadagi yuborish tugmasi qaysi input turidan foydalanadi?', 'c' => 'type="submit"', 'w' => ['type="hidden"', 'type="reset"', 'type="search"']],
    ],
    3 => [
        ['q' => 'CSSda class="kartochka" elementini tanlaydigan selektor qaysi?', 'c' => '.kartochka', 'w' => ['#kartochka', 'kartochka()', '@kartochka']],
        ['q' => 'CSS qoidasida rangni belgilaydigan xususiyat qaysi?', 'c' => 'color', 'w' => ['font-file', 'text-source', 'html-color-tag']],
    ],
    4 => [
        ['q' => 'CSS box modelida element tashqarisidagi bo‘shliq nima bilan beriladi?', 'c' => 'margin', 'w' => ['padding', 'border-radius', 'font-size']],
        ['q' => 'CSS box modelida kontent bilan chegara orasidagi bo‘shliq qaysi?', 'c' => 'padding', 'w' => ['margin', 'outline', 'line-height']],
    ],
    5 => [
        ['q' => 'Bootstrapda sahifa kontentini markazda ushlab, yon bo‘shliq beruvchi klass qaysi?', 'c' => '.container', 'w' => ['.database', '.selector', '.include']],
        ['q' => 'Bootstrap gridining odatiy ustunlari qaysi klass ichida joylashadi?', 'c' => '.row', 'w' => ['.table', '.nav', '.form']],
    ],
    6 => [
        ['q' => 'Yangi papkada Git omborini boshlash buyrug‘i qaysi?', 'c' => 'git init', 'w' => ['git start', 'git open', 'git create-branch']],
        ['q' => 'Ishchi papkadagi Git o‘zgarishlari holatini ko‘rsatadigan buyruq qaysi?', 'c' => 'git status', 'w' => ['git show-files', 'git list', 'git check-branch']],
    ],
    7 => [
        ['q' => 'Lokal commitlarni GitLabdagi remote omborga yuborish buyrug‘i qaysi?', 'c' => 'git push', 'w' => ['git status', 'git init', 'git diff']],
        ['q' => 'GitLabda o‘zgarishlarni asosiy branchga qo‘shishni ko‘rib chiqish so‘rovi nima?', 'c' => 'Merge request', 'w' => ['Commit tag', 'Database view', 'CSS selector']],
    ],
    8 => [
        ['q' => 'PHP kodini PHP sahifasida qaysi teglar orasiga yozamiz?', 'c' => '<?php ... ?>', 'w' => ['<php> ... </php>', '<script php> ... </script>', '<? ... html ?>']],
        ['q' => 'PHPda matnni sahifaga chiqarish uchun qaysi operator ishlatiladi?', 'c' => 'echo', 'w' => ['SELECT', 'display_html', 'print_css']],
    ],
    9 => [
        ['q' => 'PHP o‘zgaruvchi nomi odatda qaysi belgi bilan boshlanadi?', 'c' => '$', 'w' => ['#', '@', '&']],
        ['q' => 'PHPda shartni tekshirib, mos kodni bajaradigan tuzilma qaysi?', 'c' => 'if', 'w' => ['foreach', 'echo', 'include']],
    ],
    10 => [
        ['q' => 'Massivning har bir qiymati ustidan ketma-ket yurish uchun qaysi sikl qulay?', 'c' => 'foreach', 'w' => ['switch', 'include', 'try']],
        ['q' => 'PHP funksiyasidan natijani chaqirgan joyga qaytaradigan kalit so‘z qaysi?', 'c' => 'return', 'w' => ['echo', 'global', 'break']],
    ],
    11 => [
        ['q' => 'Yangi ma’lumotlar ombori yaratadigan SQL buyrug‘i qaysi?', 'c' => 'CREATE DATABASE', 'w' => ['INSERT DATABASE', 'ADD TABLE', 'SELECT DATABASE']],
        ['q' => 'O‘zbekcha matnlarni keng kodlash bilan saqlash uchun qaysi charset mos?', 'c' => 'utf8mb4', 'w' => ['latin1', 'ascii7', 'binary16']],
    ],
    12 => [
        ['q' => 'Jadvalga yangi qator qo‘shadigan SQL buyrug‘i qaysi?', 'c' => 'INSERT INTO', 'w' => ['SELECT FROM', 'SHOW TABLE', 'ORDER BY']],
        ['q' => 'SELECT natijasini belgilangan shart bilan saralashda qaysi qism ishlatiladi?', 'c' => 'WHERE', 'w' => ['VALUES', 'CREATE', 'LIMIT TABLE']],
    ],
    13 => [
        ['q' => 'Bog‘langan jadvallarni qaysi ustun orqali qo‘shishni qaysi qism belgilaydi?', 'c' => 'ON', 'w' => ['VALUES', 'LIMIT', 'ORDER']],
        ['q' => 'Chap jadvaldagi barcha qatorlarni, mos o‘ng qiymat bo‘lmasa ham saqlaydigan qo‘shish qaysi?', 'c' => 'LEFT JOIN', 'w' => ['INNER JOIN', 'CROSS DELETE', 'GROUP ONLY']],
    ],
    14 => [
        ['q' => 'PDOda parametrli SQL so‘rovini oldindan tayyorlash metodi qaysi?', 'c' => 'prepare()', 'w' => ['fetch()', 'closeCursorOnly()', 'beginHtml()']],
        ['q' => 'Sinfning static metodiga sinf nomidan murojaat qiluvchi belgi qaysi?', 'c' => '::', 'w' => ['->', '=>', '??']],
    ],
    15 => [
        ['q' => 'PDO natijasidagi barcha qatorlarni olish uchun qaysi metod ishlatiladi?', 'c' => 'fetchAll()', 'w' => ['prepareAll()', 'insertAll()', 'selectRows()']],
        ['q' => 'Faqat shu sinf ichida ko‘rinadigan xususiyat darajasi qaysi?', 'c' => 'private', 'w' => ['public', 'protected', 'static']],
    ],
    16 => [
        ['q' => 'Yangi PHP obyekt yaratilganda odatda qaysi magic metod ishga tushadi?', 'c' => '__construct()', 'w' => ['__start()', '__newObject()', '__initPage()']],
        ['q' => 'Obyekt matn sifatida chiqarilganda qaysi magic metod ishlatiladi?', 'c' => '__toString()', 'w' => ['__toHtml()', '__printObject()', '__echo()']],
    ],
    17 => [
        ['q' => 'Symfony loyihasi yaratishda paketlarni o‘rnatish va loyiha skeletini tuzish vositasi qaysi?', 'c' => 'Composer', 'w' => ['phpMyAdmin', 'GitLab Runner', 'Bootstrap']],
        ['q' => 'Symfony buyruq satri vositasi odatda qaysi fayl orqali chaqiriladi?', 'c' => 'php bin/console', 'w' => ['php public/index.html', 'npm bin/php', 'mysql bin/console']],
    ],
    18 => [
        ['q' => 'Swagger/OpenAPI hujjati asosan nimani tasvirlaydi?', 'c' => 'API endpointlari, parametr va javoblarni', 'w' => ['CSS ranglarini', 'Git commit tarixini', 'PHP fayl ruxsatlarini']],
        ['q' => 'Symfony loyihasida ma’lumotlar bazasi ulanish manzili qaysi sozlamada beriladi?', 'c' => 'DATABASE_URL', 'w' => ['APP_COLOR', 'VUE_ROUTE', 'HTML_TITLE']],
    ],
    19 => [
        ['q' => 'Doctrine Entity nimani ifodalaydi?', 'c' => 'Ma’lumotlar bazasidagi obyekt yoki jadval qatorini', 'w' => ['Faqat CSS faylini', 'HTTP javob sarlavhasini', 'GitLab loyihasini']],
        ['q' => 'Jadvaldagi qatorni yagona aniqlaydigan kalit odatda qaysi?', 'c' => 'Primary key', 'w' => ['Foreign label', 'CSS id', 'Route name']],
    ],
    20 => [
        ['q' => 'PSR standartlarining PHP loyihasidagi foydasi qaysi?', 'c' => 'Kod yozish qoidalarini bir xil qilish', 'w' => ['Bazani avtomatik zaxiralash', 'Rasmni siqish', 'Brauzer tilini almashtirish']],
        ['q' => 'Ko‘p kitob bitta kategoriya bilan bog‘lanishini Entityda qaysi aloqa ifodalaydi?', 'c' => 'ManyToOne', 'w' => ['OneToOneOnly', 'OneToManyOnly', 'NoRelation']],
    ],
    21 => [
        ['q' => 'Doctrine atributida ustun turini ko‘rsatishda qaysi atribut qo‘llanadi?', 'c' => '#[ORM\\Column]', 'w' => ['#[HTML\\Style]', '#[SQL\\Select]', '#[Vue\\Ref]']],
        ['q' => 'Obyekt xususiyatiga bo‘sh bo‘lmaslik qoidasini beruvchi Symfony atributi qaysi?', 'c' => '#[Assert\\NotBlank]', 'w' => ['#[ORM\\Nullable]', '#[Route\\Blank]', '#[CSS\\Required]']],
    ],
    22 => [
        ['q' => 'Symfony Controller odatda kiruvchi HTTP ma’lumotini qaysi obyekt orqali oladi?', 'c' => 'Request', 'w' => ['EntityManager', 'TwigFilter', 'RepositoryOnly']],
        ['q' => 'Controller brauzerga yuboradigan natija qaysi obyekt bilan ifodalanadi?', 'c' => 'Response', 'w' => ['Request', 'Migration', 'Factory']],
    ],
    23 => [
        ['q' => 'Factory patterndagi asosiy mas’uliyat qaysi?', 'c' => 'Obyekt yaratish jarayonini alohida joyda boshqarish', 'w' => ['SQL natijasini HTMLga aylantirish', 'CSS faylini import qilish', 'HTTP keshini tozalash']],
        ['q' => 'Factorydan foydalanish qaysi o‘zgarishni yengillashtiradi?', 'c' => 'Obyekt yaratish usulini uning ishlatilishidan ajratishni', 'w' => ['Bazadagi satrni o‘chirishni', 'Sahifa rangini hisoblashni', 'URLni uzaytirishni']],
    ],
    24 => [
        ['q' => 'PDO tranzaksiyasini boshlash metodi qaysi?', 'c' => 'beginTransaction()', 'w' => ['startTransactionPage()', 'prepareTransaction()', 'setAutoCommitOnly()']],
        ['q' => 'Tranzaksiyada xato chiqsa o‘zgarishlarni bekor qilish uchun nima chaqiriladi?', 'c' => 'rollBack()', 'w' => ['commit()', 'fetchAll()', 'closePage()']],
    ],
    25 => [
        ['q' => 'DTOning asosiy vazifasi nima?', 'c' => 'Qatlamlar orasida ma’lumotni aniq shaklda tashish', 'w' => ['Rasmni serverdan yuklash', 'SQL jadvalni avtomatik o‘chirish', 'CSSni kompilyatsiya qilish']],
        ['q' => 'DTO tarkibi odatda nimani saqlaydi?', 'c' => 'Kerakli ma’lumot maydonlarini', 'w' => ['Butun ma’lumotlar bazasini', 'Faqat HTTP parolini', 'Brauzer cookie fayllarini']],
    ],
    26 => [
        ['q' => 'Bearer token odatda qaysi HTTP sarlavhasında yuboriladi?', 'c' => 'Authorization', 'w' => ['Content-Length', 'Accept-Language', 'Cache-Control']],
        ['q' => 'Token muddati tugash vaqtini tekshirishning sababi qaysi?', 'c' => 'Eskirgan token bilan kirishni rad etish', 'w' => ['CSS faylni tezroq yuklash', 'SQL jadvalni nomlash', 'Vue komponentini yaratish']],
    ],
    27 => [
        ['q' => 'PHPda matnning muntazam ifodaga mosligini tekshiradigan funksiya qaysi?', 'c' => 'preg_match()', 'w' => ['pathinfo()', 'htmlspecialchars()', 'array_push_only()']],
        ['q' => 'RegExpda satr boshini ko‘rsatuvchi belgi qaysi?', 'c' => '^', 'w' => ['*', '?', '+']],
    ],
    28 => [
        ['q' => 'MediaObject odatda API loyihasida nimani ifodalaydi?', 'c' => 'Rasm yoki fayl kabi media resursini', 'w' => ['Faqat foydalanuvchi parolini', 'CSS breakpointini', 'SQL tranzaksiyasini']],
        ['q' => 'Yuklangan fayl turini tekshirishda qaysi xususiyat muhim?', 'c' => 'MIME turi', 'w' => ['Git branch nomi', 'CSS margin qiymati', 'HTML sarlavha darajasi']],
    ],
    29 => [
        ['q' => 'Symfony Repositoryning vazifasi qaysi?', 'c' => 'Entity ma’lumotlarini bazadan izlash va olish', 'w' => ['Vue sahifasini tarjima qilish', 'GitLab merge request ochish', 'Rasmga CSS qo‘shish']],
        ['q' => 'Qatorlar sonini hisoblaydigan SQL agregat funksiyasi qaysi?', 'c' => 'COUNT()', 'w' => ['ROUTE()', 'FETCH()', 'STYLE()']],
    ],
    30 => [
        ['q' => 'JavaScriptda qayta tayinlanmaydigan qiymat e’lon qilish uchun qaysi kalit so‘z ishlatiladi?', 'c' => 'const', 'w' => ['echo', 'foreach', 'private']],
        ['q' => 'Brauzer DOMidan CSS selektor bilan element oladigan metod qaysi?', 'c' => 'document.querySelector()', 'w' => ['PDO::prepare()', 'git status', 'CSS::select()']],
    ],
    31 => [
        ['q' => 'JavaScript funksiyasidan qiymat qaytaradigan kalit so‘z qaysi?', 'c' => 'return', 'w' => ['yieldHtml', 'select', 'foreach']],
        ['q' => 'Funksiya chaqirilganda unga uzatiladigan qiymat nima deyiladi?', 'c' => 'Argument', 'w' => ['Selector', 'Entity', 'Breakpoint']],
    ],
    32 => [
        ['q' => 'Vue loyihasini yaratish uchun qaysi paket menejeri buyrug‘i ishlatiladi?', 'c' => 'npm create vue', 'w' => ['php create vue', 'git init vue', 'mysql install vue']],
        ['q' => 'Vue single-file component faylining kengaytmasi qaysi?', 'c' => '.vue', 'w' => ['.phpvue', '.jsxphp', '.htmlsql']],
    ],
    33 => [
        ['q' => 'Vue ilovasida URLga mos sahifani tanlaydigan vosita qaysi?', 'c' => 'vue-router', 'w' => ['Pinia only', 'PDO', 'Bootstrap grid']],
        ['q' => 'Bir nechta sahifada takrorlanadigan umumiy tuzilma nima deyiladi?', 'c' => 'Layout', 'w' => ['Migration', 'Repository', 'Token']],
    ],
    34 => [
        ['q' => 'Vue 3 Composition APIda ref bilan yaratilgan qiymat JavaScript ichida qaysi xususiyat orqali olinadi?', 'c' => '.value', 'w' => ['.state', '.props', '.emit']],
        ['q' => 'Bola komponent ota komponentga hodisa yuborishi uchun nima ishlatadi?', 'c' => 'emit', 'w' => ['watch', 'router', 'defineStore']],
    ],
    35 => [
        ['q' => 'Pinia ichida yangi store ta’riflash uchun odatda qaysi funksiya ishlatiladi?', 'c' => 'defineStore()', 'w' => ['defineRoute()', 'createEntity()', 'makePDO()']],
        ['q' => 'Ilova bo‘ylab ulashiladigan ma’lumotlar store ichida qaysi bo‘limda saqlanadi?', 'c' => 'state', 'w' => ['template', 'migration', 'controller']],
    ],
    36 => [
        ['q' => 'Tizimdan chiqishda brauzerda saqlangan avtorizatsiya ma’lumoti bilan nima qilinadi?', 'c' => 'Token va foydalanuvchi holati tozalanadi', 'w' => ['Yangi kitob yaratiladi', 'Barcha kategoriyalar o‘chiriladi', 'Router o‘chirib tashlanadi']],
        ['q' => 'Yangi kitob yaratish formasidan APIga yangi ma’lumot yuborish uchun odatda qaysi HTTP usuli ishlatiladi?', 'c' => 'POST', 'w' => ['GET', 'HEAD', 'OPTIONS']],
    ],
    37 => [
        ['q' => 'Vue watch() kuzatilayotgan reaktiv qiymat o‘zgarganda nima qiladi?', 'c' => 'Belgilangan callbackni ishga tushiradi', 'w' => ['HTML faylni o‘chiradi', 'Bazani yaratadi', 'Vue ilovasini qayta o‘rnatadi']],
        ['q' => 'i18n kutubxonasi Vue ilovasida nimaga xizmat qiladi?', 'c' => 'Interfeys matnlarini turli tillarda ko‘rsatishga', 'w' => ['Rasmni siqishga', 'SQL tranzaksiyasini boshlashga', 'Git branch birlashtirishga']],
    ],
];

$columnSorovi = $pdo->query("SHOW COLUMNS FROM darslar LIKE 'mazmun_fayli'");
if (!$columnSorovi->fetch()) {
    $pdo->exec('ALTER TABLE darslar ADD COLUMN mazmun_fayli VARCHAR(255) NULL AFTER tavsif');
}

$kursSorovi = $pdo->prepare('SELECT id, oqituvchi_id FROM kurslar WHERE id = :course_id LIMIT 1');
$kursSorovi->execute(['course_id' => $kursId]);
$kurs = $kursSorovi->fetch();
if (!$kurs) {
    throw new RuntimeException('Kurs topilmadi.');
}

$darsSorovi = $pdo->prepare('SELECT id, tartib_raqami FROM darslar WHERE kurs_id = :course_id ORDER BY tartib_raqami, id');
$darsSorovi->execute(['course_id' => $kursId]);
$darslar = $darsSorovi->fetchAll();
if (count($darslar) !== 37) {
    throw new RuntimeException('Kursda aynan 37 dars bo‘lishi kerak.');
}

$testSorovi = $pdo->prepare("SELECT id FROM testlar WHERE kurs_id = :course_id AND dars_id = :lesson_id AND holat = 'published' ORDER BY id LIMIT 1");
$savollarSorovi = $pdo->prepare('SELECT id, savol_matni, tartib_raqami FROM test_savollari WHERE sinov_id = :test_id ORDER BY tartib_raqami, id');
$variantlarSorovi = $pdo->prepare('SELECT variant_harfi, variant_matni, javob_togri FROM test_variantlari WHERE savol_id = :question_id ORDER BY variant_harfi');
$yangiSavolSorovi = $pdo->prepare('INSERT INTO test_savollari (sinov_id, savol_matni, tartib_raqami) VALUES (:test_id, :question, :order_no)');
$yangiVariantSorovi = $pdo->prepare('INSERT INTO test_variantlari (savol_id, variant_harfi, variant_matni, javob_togri) VALUES (:question_id, :letter, :answer, :correct)');
$testNomiSorovi = $pdo->prepare('UPDATE testlar SET nomi = :title, savol_uchun_ball = 1.00 WHERE id = :test_id');
$darsYangilashSorovi = $pdo->prepare('UPDATE darslar SET nomi = :title, mazmun_fayli = :content_file WHERE id = :lesson_id');

$insertQuestion = static function (int $testId, string $question, array $options, int $order) use ($pdo, $yangiSavolSorovi, $yangiVariantSorovi): array {
    $yangiSavolSorovi->execute(['test_id' => $testId, 'question' => $question, 'order_no' => $order]);
    $questionId = (int) $pdo->lastInsertId();
    foreach ($options as $option) {
        $yangiVariantSorovi->execute([
            'question_id' => $questionId,
            'letter' => $option['letter'],
            'answer' => $option['text'],
            'correct' => $option['correct'] ? 1 : 0,
        ]);
    }
    return ['question' => $question, 'options' => $options];
};

$questionsByOrder = [];
$pdo->beginTransaction();
try {
    $courseUpdate = $pdo->prepare('UPDATE kurslar SET nomi = :title, tavsif = :description WHERE id = :course_id');
    $courseUpdate->execute([
        'title' => 'Junior Full Stack Web Developer',
        'description' => 'HTML, CSS, Bootstrap va Git asoslaridan boshlab PHP, SQL, Symfony, JavaScript va VueJS bilan loyiha yaratishgacha bo‘lgan 37 mavzuli o‘zbekcha kurs. Har mavzu ZIPdagi dars mazmuni bilan beriladi. Har mavzudan keyin joriy va avvalgi mavzulardan aralash 10 savolli test bor; keyingi mavzuni ochish uchun kamida 90% talab qilinadi. Kurs yakunida bajarilishi shart bo‘lgan 4 loyiha mavjud.',
        'course_id' => $kursId,
    ]);

    // Mavzu tavsifi lotin yozuvidagi o‘zbekcha matn bo‘lib qolishi kerak.
    $mavzuTavsifiniTuzatish = $pdo->prepare(
        'UPDATE darslar SET tavsif = :description WHERE kurs_id = :course_id AND tartib_raqami = 9'
    );
    $mavzuTavsifiniTuzatish->execute([
        'description' => 'PHP o‘zgaruvchi, satr, son, mantiqiy qiymat va shart operatorlari bilan serverdagi ma’lumotni qayta ishlaydi.',
        'course_id' => $kursId,
    ]);

    $muallifYangilash = $pdo->prepare("UPDATE foydalanuvchilar SET ism = 'Quvonch', familiya = 'MadDevOP' WHERE id = :user_id AND rol = 'super_admin'");
    $muallifYangilash->execute(['user_id' => (int) $kurs['oqituvchi_id']]);
    if ($muallifYangilash->rowCount() < 1) {
        $rolSorovi = $pdo->prepare('SELECT rol FROM foydalanuvchilar WHERE id = :user_id');
        $rolSorovi->execute(['user_id' => (int) $kurs['oqituvchi_id']]);
        if ($rolSorovi->fetchColumn() !== 'super_admin') {
            throw new RuntimeException('Kurs muallifi super admin emas; muallif nomi o‘zgartirilmadi.');
        }
    }

    $biriktirishSorovi = $pdo->prepare('SELECT kurs_id FROM kurs_oqituvchilari WHERE kurs_id = :course_id AND oqituvchi_id = :teacher_id LIMIT 1');
    $biriktirishSorovi->execute(['course_id' => $kursId, 'teacher_id' => (int) $kurs['oqituvchi_id']]);
    if (!$biriktirishSorovi->fetch()) {
        $biriktirishSorovi = $pdo->prepare('INSERT INTO kurs_oqituvchilari (kurs_id, oqituvchi_id, biriktirgan_id) VALUES (:course_id, :teacher_id, :assigner_id)');
        $biriktirishSorovi->execute(['course_id' => $kursId, 'teacher_id' => (int) $kurs['oqituvchi_id'], 'assigner_id' => (int) $kurs['oqituvchi_id']]);
    }

    foreach ($darslar as $dars) {
        $order = (int) $dars['tartib_raqami'];
        $lessonId = (int) $dars['id'];
        if (!isset($tartiblar[$order - 1], $qoshimcha[$order])) {
            throw new RuntimeException("Darsning {$order}-raqami yoki test savollari berilmagan.");
        }
        $contentName = sprintf('dars-%02d.html', $order);
        if (!is_file(__DIR__ . '/../puplic/materiallar/kurs_mavzulari/' . $contentName)) {
            throw new RuntimeException("Dars fayli topilmadi: {$contentName}");
        }
        $darsYangilashSorovi->execute(['title' => $tartiblar[$order - 1], 'content_file' => $contentName, 'lesson_id' => $lessonId]);

        $testSorovi->execute(['course_id' => $kursId, 'lesson_id' => $lessonId]);
        $test = $testSorovi->fetch();
        if (!$test) {
            throw new RuntimeException("{$order}-mavzuga test biriktirilmagan.");
        }
        $testId = (int) $test['id'];

        $savollarSorovi->execute(['test_id' => $testId]);
        $existingQuestions = [];
        foreach ($savollarSorovi->fetchAll() as $questionRow) {
            $variantlarSorovi->execute(['question_id' => (int) $questionRow['id']]);
            $existingQuestions[] = [
                'question' => $questionRow['savol_matni'],
                'options' => array_map(static function (array $row): array {
                    return ['letter' => $row['variant_harfi'], 'text' => $row['variant_matni'], 'correct' => (int) $row['javob_togri'] === 1];
                }, $variantlarSorovi->fetchAll()),
            ];
        }

        if (count($existingQuestions) === 10) {
            $questionsByOrder[$order] = $existingQuestions;
            $testNomiSorovi->execute(['title' => sprintf('%02d-mavzu testi: %s (joriy va o‘tilgan mavzular)', $order, $tartiblar[$order - 1]), 'test_id' => $testId]);
            continue;
        }
        if (count($existingQuestions) !== 5) {
            throw new RuntimeException("{$order}-mavzu testida 5 ta boshlang‘ich savol kutilgan edi; topildi: " . count($existingQuestions));
        }

        $usedTexts = [];
        foreach ($existingQuestions as $questionRow) {
            $usedTexts[$questionRow['question']] = true;
        }
        $nextOrder = 6;
        $needCurrent = $order === 1 ? 5 : 2;
        for ($index = 0; $index < $needCurrent; $index++) {
            $item = $qoshimcha[$order][$index];
            if (isset($usedTexts[$item['q']])) {
                throw new RuntimeException("Testda takroriy savol bor: {$item['q']}");
            }
            $correctPlace = ($order + $index) % 4;
            $answers = $item['w'];
            array_splice($answers, $correctPlace, 0, [$item['c']]);
            $options = [];
            foreach (['A', 'B', 'C', 'D'] as $answerIndex => $letter) {
                $options[] = ['letter' => $letter, 'text' => $answers[$answerIndex], 'correct' => $answerIndex === $correctPlace];
            }
            $existingQuestions[] = $insertQuestion($testId, $item['q'], $options, $nextOrder++);
            $usedTexts[$item['q']] = true;
        }

        if ($order > 1) {
            $preferredOrders = array_values(array_unique([1, max(1, (int) floor($order / 2)), $order - 1]));
            $allPriorOrders = array_values(array_filter(array_keys($questionsByOrder), static fn(int $prior): bool => $prior < $order));
            foreach ($allPriorOrders as $priorOrder) {
                if (!in_array($priorOrder, $preferredOrders, true)) {
                    $preferredOrders[] = $priorOrder;
                }
            }
            $reviewCount = 0;
            foreach ($preferredOrders as $priorOrder) {
                foreach ($questionsByOrder[$priorOrder] ?? [] as $pastQuestion) {
                    if (isset($usedTexts[$pastQuestion['question']]) || count($pastQuestion['options']) !== 4) {
                        continue;
                    }
                    $pastOptions = array_map(static function (array $option): array {
                        return ['letter' => $option['letter'], 'text' => $option['text'], 'correct' => $option['correct']];
                    }, $pastQuestion['options']);
                    $existingQuestions[] = $insertQuestion($testId, $pastQuestion['question'], $pastOptions, $nextOrder++);
                    $usedTexts[$pastQuestion['question']] = true;
                    $reviewCount++;
                    break;
                }
                if ($reviewCount === 3) {
                    break;
                }
            }
            if ($reviewCount < 3) {
                foreach ($allPriorOrders as $priorOrder) {
                    foreach ($questionsByOrder[$priorOrder] ?? [] as $pastQuestion) {
                        if (isset($usedTexts[$pastQuestion['question']]) || count($pastQuestion['options']) !== 4) {
                            continue;
                        }
                        $existingQuestions[] = $insertQuestion($testId, $pastQuestion['question'], $pastQuestion['options'], $nextOrder++);
                        $usedTexts[$pastQuestion['question']] = true;
                        $reviewCount++;
                        if ($reviewCount === 3) {
                            break 2;
                        }
                    }
                }
            }
            if ($reviewCount !== 3) {
                throw new RuntimeException("{$order}-mavzuga 3 ta takrorlash savoli topilmadi.");
            }
        }

        if (count($existingQuestions) !== 10) {
            throw new RuntimeException("{$order}-mavzu testi 10 savol bo‘lmadi.");
        }
        $questionsByOrder[$order] = $existingQuestions;
        $testNomiSorovi->execute(['title' => sprintf('%02d-mavzu testi: %s (joriy va o‘tilgan mavzular)', $order, $tartiblar[$order - 1]), 'test_id' => $testId]);
    }

    $faolTalabalar = $pdo->query("SELECT id FROM foydalanuvchilar WHERE rol = 'student' AND holat = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    $kursOqituvchisiniAniqlash = $pdo->prepare(
        "SELECT COALESCE(
            (SELECT c.oqituvchi_id FROM kurslar c JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
             WHERE c.id = :course_owner_id AND u.rol = 'teacher' AND u.holat = 'active' LIMIT 1),
            (SELECT MIN(ko.oqituvchi_id) FROM kurs_oqituvchilari ko
             JOIN foydalanuvchilar u ON u.id = ko.oqituvchi_id
             WHERE ko.kurs_id = :course_shared_id AND u.rol = 'teacher' AND u.holat = 'active')
        )"
    );
    $kursOqituvchisiniAniqlash->execute(['course_owner_id' => $kursId, 'course_shared_id' => $kursId]);
    $kursOqituvchisi = $kursOqituvchisiniAniqlash->fetchColumn();
    $yozuvTekshirish = $pdo->prepare('SELECT id FROM kursga_yozilishlar WHERE talaba_id = :student_id AND kurs_id = :course_id LIMIT 1');
    $yozuvQoshish = $pdo->prepare("INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, oqituvchi_id, holat) VALUES (:student_id, :course_id, :teacher_id, 'active')");
    $yozuvFaollashtirish = $pdo->prepare("UPDATE kursga_yozilishlar SET holat = 'active', oqituvchi_id = COALESCE(oqituvchi_id, :teacher_id) WHERE id = :enrollment_id");
    foreach ($faolTalabalar as $talabaId) {
        $yozuvTekshirish->execute(['student_id' => (int) $talabaId, 'course_id' => $kursId]);
        $yozuv = $yozuvTekshirish->fetch();
        if ($yozuv) {
            $yozuvFaollashtirish->execute(['teacher_id' => $kursOqituvchisi ?: null, 'enrollment_id' => (int) $yozuv['id']]);
        } else {
            $yozuvQoshish->execute(['student_id' => (int) $talabaId, 'course_id' => $kursId, 'teacher_id' => $kursOqituvchisi ?: null]);
        }
    }

    $loyihaSanog‘i = $pdo->prepare('SELECT COUNT(*) FROM vazifalar WHERE kurs_id = :course_id AND majburiy = 1');
    $loyihaSanog‘i->execute(['course_id' => $kursId]);
    if ((int) $loyihaSanog‘i->fetchColumn() !== 4) {
        throw new RuntimeException('Kursda 4 ta majburiy loyiha bo‘lishi shart.');
    }

    $pdo->commit();
    echo "Kurs sozlandi: 37 mavzu, har birida 10 savolli aralash test, 90% o‘tish sharti, 4 majburiy loyiha.\n";
} catch (Throwable $xato) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $xato;
}
