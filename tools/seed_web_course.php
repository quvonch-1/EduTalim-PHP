<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu to‘ldirish skripti faqat buyruq satridan ishlaydi.\n");
}

require_once 'C:/xampp/htdocs/EduTalim/app/config/database.php';

// Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 55–60-betlar — PDO va prepare/execute orqali MySQL bilan ishlash.
// Kurs nomlari foydalanuvchi bergan ro‘yxatdan, topshiriq va savollar shu mavzularga moslab tuzildi.
$ownerId = 3; // Quvonch Turobovning super_admin profili.
$courseName = 'Veb dasturlash: HTML, CSS, PHP, SQL, Symfony va VueJS';
$topics = [
    ['HTML bilan tanishuv', 'HTML veb-sahifaning tuzilishini belgilaydi. Teg, element, sarlavha, matn, havola va rasm bilan boshlang.', 'index.html yarating: sahifa sarlavhasi, h1, ikki bo‘lim, havola va rasm uchun alt matn kiriting.', [
        ['HTML nimani belgilaydi?', 'Veb-sahifaning mazmuni va tuzilishini', 'Faqat server tezligini', 'Ma’lumotlar bazasidagi parollarni', 'Internet kabelining sozlamasini'],
        ['HTML elementi odatda nimadan tuziladi?', 'Ochuvchi teg, mazmun va yopuvchi tegdan', 'Faqat rang qiymatidan', 'Faqat SQL so‘rovidan', 'Faqat fayl nomidan'],
    ]],
    ['HTML form tegi', 'Formalar foydalanuvchi kiritgan ma’lumotni yuboradi. label, input, name, method va submit tugmasini o‘rganing.', 'Ism, elektron pochta va parol kiritiladigan forma yarating; label va required atributlarini to‘g‘ri ulang.', [
        ['Forma ma’lumotlarini yuboruvchi asosiy teg qaysi?', '<form>', '<table>', '<footer>', '<canvas>'],
        ['Yuboriladigan maydon qiymati qaysi atribut nomi bilan uzatiladi?', 'name', 'color', 'margin', 'altitude'],
    ]],
    ['CSS', 'CSS HTML elementlarining ko‘rinishini boshqaradi. Selektor, deklaratsiya, xususiyat va qiymatni qo‘llang.', 'Tashqi style.css fayli yarating; sahifa fonini, matn rangini va sarlavha o‘lchamini o‘zgartiring.', [
        ['CSS nimani boshqaradi?', 'Sahifa elementlarining ko‘rinishini', 'SQL jadvalining qatorlarini', 'Git foydalanuvchisini', 'PHP server portini'],
        ['CSS qoidasida xususiyat va qiymat orasiga nima qo‘yiladi?', ':', '=>', '::', '=='],
    ]],
    ['CSS: border, margin, padding, color', 'Box modelda padding ichki bo‘shliq, margin tashqi bo‘shliq, border esa chegaradir. color matn rangini belgilaydi.', 'Kartochkaga border, padding, margin va color bering; to‘rtta xususiyat vazifasini izohlang.', [
        ['Padding qayerdagi bo‘shliqni belgilaydi?', 'Kontent bilan chegara orasini', 'Element tashqarisidagi masofani', 'Matnning qalinligini', 'Sahifa kengligini'],
        ['Margin vazifasi qaysi?', 'Element tashqarisidagi bo‘shliqni berish', 'Kontentni bazaga yozish', 'Chegaraning rangini belgilash', 'Matnni tarjima qilish'],
    ]],
    ['Bootstrap', 'Bootstrap tayyor grid, komponent va yordamchi klasslar beradi. Mobilga mos layout yaratish uchun konteyner va breakpointlardan foydalaning.', 'Bootstrap bilan navbar va uchta kurs kartochkasi yarating; kichik ekranda bitta ustun bo‘lsin.', [
        ['Bootstrap grid tizimi nechta ustun asosida qurilgan?', '12', '8', '10', '16'],
        ['Bootstrap klassi HTML’da qayerda ko‘rsatiladi?', 'class atributida', 'src atributida', 'action atributida', 'alt atributida'],
    ]],
    ['Git', 'Git o‘zgarishlar tarixini saqlaydi. Repository, commit, branch, status va log buyruqlarini o‘rganing.', 'Yangi Git repository oching, fayl qo‘shing, kamida uchta mazmunli commit yarating va log rasmini topshiring.', [
        ['git commit nima qiladi?', 'Tanlangan o‘zgarishlarni tarixga saqlaydi', 'Saytni internetga ulaydi', 'MySQL jadvalini o‘chiradi', 'HTML’ni CSS’ga aylantiradi'],
        ['Joriy o‘zgarishlar holatini qaysi buyruq ko‘rsatadi?', 'git status', 'git delete', 'git publish-all', 'git mysql'],
    ]],
    ['GitLab va Git: 2-qism', 'GitLab remote repository, branch va merge request orqali jamoada ishlashni osonlashtiradi.', 'GitLab’da loyiha yarating, feature branch yuboring va merge request ochib havolasini topshiring.', [
        ['Remote repository odatda nima uchun ishlatiladi?', 'Loyihani serverda saqlash va jamoa bilan ulashish', 'Rasm rangini o‘zgartirish', 'PHP o‘zgaruvchisini e’lon qilish', 'SQL ustunini indekslash'],
        ['Merge request maqsadi nima?', 'Branch o‘zgarishlarini ko‘rib chiqib asosiy branchga qo‘shish', 'Parolni tiklash', 'HTML formani yuborish', 'Serverni o‘chirish'],
    ]],
    ['Veb-server va PHP', 'Apache so‘rovni qabul qiladi, PHP serverda bajarilib HTML javobini qaytaradi. XAMPP’da localhost orqali sahifani oching.', 'XAMPP’da loyiha papkasi yarating; PHP faylda o‘zbekcha matn chiqaring va localhost URL’ini topshiring.', [
        ['PHP kodi odatda qayerda bajariladi?', 'Veb-serverda', 'Foydalanuvchi monitorida', 'CSS parserida', 'GitLab issue oynasida'],
        ['XAMPP’dagi Apache nima vazifani bajaradi?', 'HTTP so‘rovlariga xizmat qiladi', 'Rasmlarni chizadi', 'PHP’ni SQL jadvaliga aylantiradi', 'Branchlarni birlashtiradi'],
    ]],
    ['PHP: 2-qism', 'PHP o‘zgaruvchi, satr, son, mantiqiy qiymat va shart operatorlari bilan serverdagi ma’lumotni боловсруулна.', 'GET parametrini filter_input bilan o‘qing, qiymatni tekshiring va htmlspecialchars orqali sahifada xavfsiz chiqaring.', [
        ['PHP o‘zgaruvchi qaysi belgi bilan boshlanadi?', '$', '#', '@', '&'],
        ['htmlspecialchars() nimaga yordam beradi?', 'HTML maxsus belgilarini xavfsiz chiqarishga', 'Ma’lumotni shifrlamasdan ochishga', 'SQL jadvalini yaratishga', 'CSS’ni yuklashga'],
    ]],
    ['PHP: 3-qism', 'Massiv, foreach, funksiya va qaytariladigan qiymat yordamida takroriy ishlarni tartibli bajaring.', 'Kamida besh elementli massiv yarating, foreach bilan ro‘yxat chiqaring va qiymat qabul qiluvchi funksiya yozing.', [
        ['foreach odatda nima uchun ishlatiladi?', 'Massiv elementlari bo‘ylab yurish uchun', 'CSS faylini ulash uchun', 'Serverni ishga tushirish uchun', 'Jadvalga foreign key qo‘yish uchun'],
        ['PHP funksiyasidan natijani qaytaruvchi kalit so‘z qaysi?', 'return', 'yield_html', 'echo_back', 'export'],
    ]],
    ['Ma’lumotlar omborini yaratish', 'Bazani utf8mb4 kodlash bilan yarating; jadvallarda asosiy kalit, mos turlar va aloqalarni belgilang.', 'bilim_yoli_test nomli baza va users jadvalini yarating; id uchun primary key, email uchun unique qo‘ying.', [
        ['Primary key nimani ta’minlaydi?', 'Har bir qatorni yagona aniqlashni', 'Faqat matn rangini', 'So‘rovni tarjima qilishni', 'Fayl hajmini kamaytirishni'],
        ['O‘zbekcha matnlar uchun qaysi kodlash mos?', 'utf8mb4', 'latin1 faqat', 'binary-only', 'ascii-only'],
    ]],
    ['SQL', 'SELECT, INSERT, UPDATE va DELETE buyruqlari orqali jadval ma’lumotlarini boshqaring.', 'Kitoblar jadvali yarating, uchta qator kiriting, SELECT bilan o‘qing, bitta qatorni UPDATE qiling.', [
        ['Qatorlarni o‘qish uchun qaysi buyruq ishlatiladi?', 'SELECT', 'UPDATE', 'DROP', 'RENAME'],
        ['Yangi qator qo‘shuvchi buyruq qaysi?', 'INSERT', 'FETCH', 'ALTER', 'GROUP'],
    ]],
    ['SQL: JOIN', 'JOIN bir-biriga kalit orqali bog‘langan jadvallarning ma’lumotini bitta natijaga birlashtiradi.', 'Talabalar va kursga yozilish jadvallarini INNER JOIN bilan bog‘lab, talaba ismi va kursini chiqaring.', [
        ['JOIN nima qiladi?', 'Bog‘langan jadvallar qatorlarini birlashtiradi', 'PHP funksiyasini chaqiradi', 'CSS gridini tuzadi', 'Git commitini o‘chiradi'],
        ['INNER JOIN qaysi qatorlarni qaytaradi?', 'Ikkala tomonda mosligi bor qatorlarni', 'Faqat chap jadvaldagi barcha qatorlarni', 'Faqat takroriy ustunlarni', 'Faqat bo‘sh qatorlarni'],
    ]],
    ['MO’ga PHP orqali ma’lumot kiritish, PDO sinfi, static orqali sinf elementlarini olish', 'PDO MySQL bilan ulanish va tayyorlangan so‘rov bajarishga xizmat qiladi. prepare/execute’dan, sinfda esa static elementlardan foydalaning.', 'PDO bilan fan yozuvini prepared statement orqali kiriting; static metod chaqiruviga alohida kichik misol qo‘shing.', [
        ['PDO::prepare() nima tayyorlaydi?', 'Parametrli SQL so‘rovini', 'HTML sahifa rangini', 'Git branchini', 'JSON rasmini'],
        ['SQL injection xavfini kamaytirishda nima muhim?', 'Qiymatlarni prepare/execute parametrlari bilan uzatish', 'Qiymatni SQL matniga qo‘shib yuborish', 'Faqat CSS ishlatish', 'Jadval nomini tarjima qilish'],
    ]],
    ['MO’dan PHP orqali ma’lumot olish, sinf elementlari huquqi', 'SELECT natijalarini PDO fetch/fetchAll bilan oling; public, protected va private ko‘rinish darajalarini farqlang.', 'PDO orqali kitoblarni fetchAll bilan oling; sinfda private qiymatni public metod orqali xavfsiz qaytaring.', [
        ['PDOStatement::fetchAll() nima qaytaradi?', 'Natijadagi barcha qatorlarni', 'Faqat SQL matnini', 'Server logini', 'CSS selektorlarini'],
        ['private xususiyatga qayerdan bevosita murojaat qilinadi?', 'Faqat shu sinf ichidan', 'Har qanday fayldan', 'Faqat brauzerdan', 'Faqat bazadan'],
    ]],
    ['Sehrli usullar (Magic methods)', 'PHP magic metodlari maxsus hodisalarda avtomatik chaqiriladi. __construct va __toString kabi metodlarni o‘rganing.', '__construct va __toString metodlariga ega sinf yozing; obyektni satr sifatida chiqaring.', [
        ['__construct qachon ishlaydi?', 'Obyekt yaratilganda', 'Jadval o‘chirilganda', 'CSS yuklanganda', 'Har bir commitda'],
        ['__toString vazifasi qaysi?', 'Obyektni satr ko‘rinishiga o‘tkazish', 'Obyektni SQL jadvaliga aylantirish', 'Formani yuborish', 'Faylni yuklash'],
    ]],
    ['Symfony freymvorkida loyiha yaratish, PhpStorm bilan tanishish', 'Symfony loyiha tuzilmasi, console, route va controller bilan boshlang; PhpStorm’da loyiha va terminalni oching.', 'Symfony skelet loyihasi yarating, birinchi route qo‘shing va PhpStorm’da ochilganini ko‘rsating.', [
        ['Symfony console buyruqlari odatda nima orqali bajariladi?', 'bin/console', 'git console', 'style.css', 'mysql.html'],
        ['Route vazifasi nima?', 'URL so‘rovini kerakli controllerga yo‘naltirish', 'Jadvalni ranglash', 'Parolni ochish', 'Git branchni o‘chirish'],
    ]],
    ['Swagger bilan tanishuv, loyihani MO’ga ulash', 'Swagger/OpenAPI API endpointlarini hujjatlashtiradi; Symfony konfiguratsiyasida ma’lumotlar bazasi ulanishini belgilang.', 'Bitta GET endpointini hujjatlashtiring va loyiha DATABASE_URL sozlamasini misol qiymatlar bilan ko‘rsating; maxfiy parolni topshiriqqa qo‘ymang.', [
        ['Swagger/OpenAPI nimani tavsiflaydi?', 'HTTP API endpointlarini', 'CSS rang palitrasini', 'Git fayl tarixini', 'Monitor o‘lchamini'],
        ['DATABASE_URL qayerda ishlatiladi?', 'Loyihaning bazaga ulanish sozlamasida', 'HTML sarlavhasida', 'Vue komponenti rangida', 'Git commit xabarida'],
    ]],
    ['Entity: Book yaratish', 'Entity ma’lumotlar bazasidagi obyekt modelini ifodalaydi. Book entity uchun maydon va ORM mapping yarating.', 'Book entity yozing: id, nomi, muallif, narx; har bir maydon turini belgilang.', [
        ['Book entity odatda nimani ifodalaydi?', 'Kitobga tegishli ma’lumotlar modelini', 'Faqat sahifa rangini', 'API tokenni', 'Git branchni'],
        ['ORM mapping vazifasi nima?', 'Entity maydonini bazadagi ustun bilan bog‘lash', 'Sahifani tarjima qilish', 'Rasmni siqish', 'HTTP portni tanlash'],
    ]],
    ['PSR, Symfony sinflari, Category entity', 'PSR standartlari PHP kodini izchil qiladi. Category entity va Book bilan bog‘lanishni yarating.', 'Category entity yarating; Book–Category aloqasini va kodda qo‘llangan PSR uslubini izohlang.', [
        ['PSR nima?', 'PHP uchun umumiy kodlash standartlari to‘plami', 'Ma’lumotlar bazasi turi', 'Vue router paketi', 'CSS framework'],
        ['Category entity vazifasi qaysi?', 'Kitoblarni toifalarga ajratish', 'Parolni tiklash', 'HTTP so‘rovni siqish', 'GitLab’ga login qilish'],
    ]],
    ['User entity va atributlar', 'User entity foydalanuvchini ifodalaydi. Validatsiya va ORM atributlari bilan maydonlarni belgilang.', 'User entity’da elektron pochta va ism maydonlarini yarating; email validatsiyasi va unique talabini belgilang.', [
        ['Email maydoni uchun qaysi tekshiruv mos?', 'Email format validatsiyasi', 'CSS border', 'SQL JOIN', 'Git merge'],
        ['ORM atributi nima uchun ishlatiladi?', 'Entity maydoni va mapping qoidalarini belgilash uchun', 'Sahifani animatsiya qilish uchun', 'Test javobini yashirish uchun', 'Faylni yuklash uchun'],
    ]],
    ['Filter va Controller', 'Controller HTTP so‘rovga javob qaytaradi; filter va validatsiya kiruvchi qiymatni tekshiradi.', 'Controller’da kitob qidiruv parametrini qabul qiling, bo‘sh qiymatni tekshiring va natijani template’ga uzating.', [
        ['Controller vazifasi qaysi?', 'So‘rovni qayta ishlash va javobni tayyorlash', 'Jadval rangini belgilash', 'Repository’ni o‘chirish', 'Git remote yaratish'],
        ['Filter/validatsiya qachon qo‘llanadi?', 'Tashqaridan kelgan qiymatni qabul qilishdan oldin', 'Faqat HTML render bo‘lgandan keyin', 'Har bir CSS faylida', 'Faqat commitdan so‘ng'],
    ]],
    ['Design Pattern: Factory', 'Factory obyekt yaratish tafsilotini alohida sinf yoki metodga ajratadi.', 'BookFactory yarating; kiruvchi turga qarab mos Book obyektini qaytaring va noto‘g‘ri turda xato bering.', [
        ['Factory pattern nimani markazlashtiradi?', 'Obyekt yaratish jarayonini', 'HTTP so‘rovlarni keshlashni', 'CSS stillarini', 'SQL jadvalni indekslashni'],
        ['Factory qaysi holatda foydali?', 'Obyekt yaratish qoidalari murakkablashganda', 'Faqat rang o‘zgartirganda', 'Faqat matn tarjima qilganda', 'Git status tekshirganda'],
    ]],
    ['Manager va tranzaksiyalar', 'Manager ish oqimini boshqaradi; tranzaksiya bir nechta bazaviy amalni yaxlit bajaradi.', 'Kitob va kategoriya yozuvini bitta tranzaksiyada saqlang; xato bo‘lsa rollback qiling.', [
        ['Tranzaksiyada xato bo‘lsa rollback nima qiladi?', 'Boshlangan o‘zgarishlarni bekor qiladi', 'CSS’ni qayta yuklaydi', 'Branchni merge qiladi', 'HTML’ni validatsiya qiladi'],
        ['Commit nima qiladi?', 'Tranzaksiyadagi o‘zgarishlarni tasdiqlaydi', 'Barcha qatorlarni o‘chiradi', 'Testni yopadi', 'Tokenni bekor qiladi'],
    ]],
    ['DTO', 'DTO qatlamlar orasida kerakli ma’lumotni aniq shaklda tashiydi; biznes qoidalarni unga ortiqcha yuklamang.', 'Book yaratish uchun DTO yozing; maydonlarini controllerdan managerga uzating.', [
        ['DTO asosiy vazifasi qaysi?', 'Ma’lumotni qatlamlar orasida tashish', 'Ma’lumotlar bazasini o‘chirish', 'Sahifa maketini chizish', 'Git remote sozlash'],
        ['DTO ichiga odatda nima joylanadi?', 'Uzatilishi kerak bo‘lgan maydonlar', 'Barcha server parollari', 'Faqat CSS klasslari', 'Rasm baytlari majburiy'],
    ]],
    ['Token orqali avtorizatsiya', 'Token so‘rovda foydalanuvchi vakolatini isbotlaydi. Tokenni xavfsiz saqlang va amal muddatini tekshiring.', 'Token talab qiluvchi endpoint misolini hujjatlashtiring; tokenni URL yoki ochiq repozitoriyga yozmang.', [
        ['Bearer token odatda qayerda yuboriladi?', 'Authorization HTTP sarlavhasida', 'CSS faylida', 'HTML title ichida', 'SQL jadval nomida'],
        ['Token bilan bog‘liq muhim himoya qaysi?', 'Maxfiy saqlash va amal muddatini tekshirish', 'Uni Git’ga ochiq yozish', 'Uni sahifa foniga qo‘yish', 'Har so‘rovda logga chiqarish'],
    ]],
    ['RegExp, Symfony buyruqlari', 'Muntazam ifoda matn shaklini tekshiradi. Symfony console buyruqlari loyiha vazifalarini bajaradi.', 'Telefon yoki slug uchun RegExp yozing, kamida uchta to‘g‘ri va noto‘g‘ri misolda tekshiring.', [
        ['RegExp nima uchun ishlatiladi?', 'Matn shaklini andoza bo‘yicha tekshirish', 'Jadvalni backup qilish', 'CSS grid yaratish', 'Token berish'],
        ['Symfony buyruqlarini qayerdan ko‘rasiz?', 'bin/console list', 'git css list', 'index.html run', 'PDO::list'],
    ]],
    ['MediaObject', 'MediaObject rasm yoki faylni alohida resurs sifatida saqlash va API’dan berishni tashkil qiladi.', 'Muqova rasmi uchun MediaObject resursini ta’riflang; ruxsat etilgan MIME tur va maksimal hajmni belgilang.', [
        ['MediaObject odatda nimani ifodalaydi?', 'Yuklangan media fayl resursini', 'Git merge requestni', 'SQL tranzaksiyani', 'Vue route guardni'],
        ['Fayl yuklashda qaysi tekshiruv muhim?', 'Hajm va MIME turini tekshirish', 'Faqat nomiga ishonish', 'Faqat rasm rangini tekshirish', 'Faylni ochiq papkaga qo‘yish'],
    ]],
    ['Repository va SQL funksiyalari', 'Repository ma’lumotga murojaat qilishni jamlaydi. SQL agregatlari COUNT, AVG va GROUP BY bilan natijani hisoblaydi.', 'BookRepository’da kategoriya bo‘yicha qidiruv va COUNT natijasini qaytaruvchi metod yarating.', [
        ['Repository vazifasi qaysi?', 'Ma’lumotni saqlash va qidirish so‘rovlarini jamlash', 'HTML forma ko‘rsatish', 'Tokenni imzolash', 'CSS’ni kompilyatsiya qilish'],
        ['COUNT(*) nimani hisoblaydi?', 'Natijadagi qatorlar sonini', 'Narxlarning o‘rtachasini', 'Eng katta matnni', 'So‘rov vaqtini'],
    ]],
    ['JavaScript', 'JavaScript brauzerda dinamik xatti-harakat yaratadi. O‘zgaruvchi, hodisa va DOM bilan tanishing.', 'Tugma bosilganda sahifadagi xabarni almashtiradigan kichik JavaScript misol yozing.', [
        ['DOM nimani anglatadi?', 'HTML hujjatining dastur orqali boshqariladigan modeli', 'Ma’lumotlar bazasini zaxiralash usuli', 'Git protokoli', 'PHP framework'],
        ['Tugma bosilishini ushlash uchun nima ishlatiladi?', 'addEventListener', 'JOIN', 'password_hash', 'margin'],
    ]],
    ['JavaScript’da funksiyalar', 'Funksiya takroriy kodni nomli blokka ajratadi. Parametr va return orqali qiymat bilan ishlang.', 'Parametr qabul qilib natija qaytaradigan ikkita JavaScript funksiya yozing; bittasini tugma hodisasidan chaqiring.', [
        ['return vazifasi nima?', 'Funksiyadan qiymat qaytarish', 'Sahifani yopish', 'CSS’ni yuklash', 'Bazaga ulanish'],
        ['Arrow function belgisi qaysi?', '=>', '::', '->', '<=>'],
    ]],
    ['Front-end uchun VueJS’ni o‘rnatish', 'Vue loyiha va development serverini yarating. Komponentlar sahifani qayta ishlatiladigan bo‘laklarga ajratadi.', 'Vue loyihasini o‘rnating, development serverini ishga tushiring va birinchi komponentni ko‘rsating.', [
        ['VueJS nimaga xizmat qiladi?', 'Interaktiv foydalanuvchi interfeysini qurishga', 'SQL bazani boshqarishga', 'Git server o‘rnatishga', 'Apache logini yozishga'],
        ['Komponentning foydasi nima?', 'Interfeys bo‘lagini qayta ishlatish', 'Fayl hajmini cheksiz oshirish', 'Tokenni xavfsizsizlantirish', 'Jadvalni o‘chirish'],
    ]],
    ['VueJS komponentlari, vue-router, layout, Login sahifa', 'Vue Router URL bo‘yicha view tanlaydi, layout umumiy ko‘rinishni saqlaydi; login sahifasi forma holatini boshqaradi.', 'Login va bosh sahifa route’larini yarating; ikkalasiga umumiy layout ishlating.', [
        ['vue-router nima uchun kerak?', 'Vue ilovasida sahifalar orasida yo‘naltirish uchun', 'Ma’lumotlar bazasini yaratish uchun', 'Rasmni siqish uchun', 'Git commit qilish uchun'],
        ['Layout vazifasi qaysi?', 'Bir nechta sahifada umumiy tuzilmani qayta ishlatish', 'Parolni ochiq saqlash', 'SQL JOIN bajarish', 'Test savolini tasodifiy o‘chirish'],
    ]],
    ['VueJS Props, emit, ref, reactive', 'Props ota komponentdan ma’lumot oladi, emit hodisa yuboradi, ref va reactive reaktiv holat yaratadi.', 'Ota komponentdan prop yuboring, bola komponentdan emit qiling, ref yordamida hisoblagichni yangilang.', [
        ['Props nima qiladi?', 'Ota komponentdan bola komponentga ma’lumot uzatadi', 'Jadvalni o‘chiradi', 'Tokenni saqlaydi', 'CSS’ni minify qiladi'],
        ['emit nima uchun ishlatiladi?', 'Bola komponentdan hodisa yuborish uchun', 'SQL qator kiritish uchun', 'Branch yaratish uchun', 'Fayl nomini almashtirish uchun'],
    ]],
    ['VueJS Pinia, state management, getCategories', 'Pinia umumiy state’ni boshqaradi; store action orqali API’dan kategoriyalarni olishni tashkil qiling.', 'Pinia store yarating, getCategories action yozing va natijani komponentda ko‘rsating.', [
        ['Pinia nima boshqaradi?', 'Vue ilovasining umumiy holatini', 'Apache portini', 'GitLab issue’ni', 'SQL foreign key’ni'],
        ['Store action vazifasi qaysi?', 'Holatni yangilash yoki asinxron ish bajarish', 'Faqat HTML tegini yopish', 'CSS rangini tarjima qilish', 'Serverni o‘chirish'],
    ]],
    ['VueJS logOut, kategoriyani o‘zgartirish, kitob yaratish', 'Logout token va foydalanuvchi holatini tozalaydi. Forma orqali kategoriya tanlab yangi kitob yuboring.', 'Logout action va kitob yaratish formasini yozing; kategoriya tanlovi API’ga to‘g‘ri uzatilishini ko‘rsating.', [
        ['Logout vaqtida nima bajarilishi kerak?', 'Tokenni va login holatini tozalash', 'Yangi admin yaratish', 'Barcha kitoblarni o‘chirish', 'CSS faylini o‘chirish'],
        ['Kitob formasi kategoriya ID’sini qayerga uzatadi?', 'Yaratish so‘rovi ma’lumotiga', 'CSS selectoriga', 'Git branch nomiga', 'HTML meta rasmiga'],
    ]],
    ['VueJS kitoblarni olish, watch() va i18n', 'API’dan kitoblarni oling; watch() reaktiv qiymat o‘zgarishini kuzatadi; i18n til matnlarini boshqaradi.', 'Kitoblar ro‘yxatini oling, qidiruv qiymati o‘zgarganda watch() bilan yangilang va kamida ikki til qo‘shing.', [
        ['watch() nima qiladi?', 'Reaktiv qiymat o‘zgarishini kuzatadi', 'Git tarixini ko‘rsatadi', 'SQL jadval yaratadi', 'CSS border qo‘shadi'],
        ['i18n vazifasi qaysi?', 'Ilovani bir nechta tilga moslashtirish', 'Tokenni shifrlash', 'Rasmni yuklash', 'Branchni birlashtirish'],
    ]],
];

$projects = [
    ['Majburiy loyiha 1: Foydalanuvchi loyihasi', 'Ro‘yxatdan o‘tish, tizimga kirish, profilni ko‘rish va foydalanuvchi ma’lumotini tahrirlash imkoniga ega loyiha yarating. Forma validatsiyasi va parol xeshi ishlatilsin. Manba kodi va ishga tushirish yo‘riqnomasini yuboring.'],
    ['Majburiy loyiha 2: ToDo list', 'Vazifa qo‘shish, tahrirlash, bajarildi deb belgilash va o‘chirish imkoniga ega ToDo ilovasini yarating. Holatni saqlang, bo‘sh ro‘yxat va xatolarni ko‘rsating.'],
    ['Majburiy loyiha 3: CRM loyihasi', 'Mijozlar va ular bilan aloqalarni boshqaradigan CRM yarating: mijoz qo‘shish, qidirish, holatni o‘zgartirish va aloqalar tarixini ko‘rish. Ma’lumotlar bazasi aloqalarini tushunarli ko‘rsating.'],
    ['Majburiy loyiha 4: Onlayn kutubxona maketi', 'Bootstrap yordamida onlayn kutubxona front-end maketini yarating. Kitoblar ro‘yxati, qidiruv, kategoriya filtri, kitob tafsiloti va login sahifasi bo‘lsin; mobil ekranga moslansin.'],
];

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->beginTransaction();
try {
    $check = $pdo->prepare('SELECT id FROM kurslar WHERE nomi = :nomi LIMIT 1');
    $check->execute(['nomi' => $courseName]);
    if ($check->fetchColumn()) {
        throw new RuntimeException('Bu nomli kurs bazada bor; takroran yaratilgani yo‘q.');
    }

    $kurs = $pdo->prepare(
        "INSERT INTO kurslar (oqituvchi_id, nomi, tavsif, toifa, narx, holat)
         VALUES (:owner, :nomi, :tavsif, 'Dasturlash', 0, 'approved')"
    );
    $kurs->execute([
        'owner' => $ownerId,
        'nomi' => $courseName,
        'tavsif' => 'HTML, CSS, Bootstrap va Git asoslaridan boshlab PHP, SQL, Symfony, API hamda VueJS bilan to‘liq veb-loyiha yaratishgacha bo‘lgan 37 mavzuli o‘zbekcha kurs. Har bir mavzuda qisqa nazariya, amaliy topshiriq va shu kungacha o‘tilgan mavzulardan aralash test bor. Kurs o‘qituvchisi: Quvonch Turobov (super admin profili).',
    ]);
    $courseId = (int) $pdo->lastInsertId();

    $insertLesson = $pdo->prepare(
        "INSERT INTO darslar (kurs_id, oqituvchi_id, nomi, tavsif, tartib_raqami, holat)
         VALUES (:kurs, :oqituvchi, :nomi, :tavsif, :tartib, 'published')"
    );
    $insertAssignment = $pdo->prepare(
        'INSERT INTO vazifalar (kurs_id, oqituvchi_id, dars_id, nomi, topshiriq_matni, maksimal_ball, majburiy)
         VALUES (:kurs, :oqituvchi, :dars, :nomi, :matn, 100, :majburiy)'
    );
    $insertTest = $pdo->prepare(
        "INSERT INTO testlar (kurs_id, dars_id, nomi, vaqt_chegarasi_daqiqa, savol_uchun_ball, holat)
         VALUES (:kurs, :dars, :nomi, 10, 1, 'published')"
    );
    $insertQuestion = $pdo->prepare(
        'INSERT INTO test_savollari (sinov_id, savol_matni, tartib_raqami) VALUES (:test, :savol, :tartib)'
    );
    $insertOption = $pdo->prepare(
        'INSERT INTO test_variantlari (savol_id, variant_harfi, variant_matni, javob_togri)
         VALUES (:savol, :harf, :matn, :togri)'
    );

    $lessonIds = [];
    foreach ($topics as $index => $topic) {
        $order = $index + 1;
        $insertLesson->execute([
            'kurs' => $courseId,
            'oqituvchi' => $ownerId,
            'nomi' => $topic[0],
            'tavsif' => $topic[1],
            'tartib' => $order,
        ]);
        $lessonId = (int) $pdo->lastInsertId();
        $lessonIds[] = $lessonId;

        $insertAssignment->execute([
            'kurs' => $courseId,
            'oqituvchi' => $ownerId,
            'dars' => $lessonId,
            'nomi' => sprintf('%02d-amaliy topshiriq: %s', $order, $topic[0]),
            'matn' => $topic[2],
            'majburiy' => 0,
        ]);

        $quizQuestions = $topic[3];
        $quizQuestions[] = [
            '«' . $topic[0] . '» mavzusining asosiy maqsadi qaysi?',
            $topic[1],
            $topics[($index + 1) % count($topics)][1],
            $topics[($index + 2) % count($topics)][1],
            $topics[($index + 3) % count($topics)][1],
        ];

        if ($index === 0) {
            $quizQuestions[] = ['HTML hujjatining brauzer yorlig‘ida ko‘rinadigan nomi qaysi tegda yoziladi?', '<title>', '<body>', '<footer>', '<form>'];
            $quizQuestions[] = ['Rasmning mazmunini matn bilan beruvchi atribut qaysi?', 'alt', 'href', 'method', 'target'];
        } else {
            $pastOne = $index - 1;
            $pastTwo = ($index * 7 + 1) % $index;
            if ($pastTwo === $pastOne && $index > 1) { $pastTwo = ($pastTwo + 1) % $index; }
            $quizQuestions[] = $topics[$pastOne][3][($index + 0) % 2];
            $quizQuestions[] = $topics[$pastTwo][3][($index + 1) % 2];
        }

        $insertTest->execute([
            'kurs' => $courseId,
            'dars' => $lessonId,
            'nomi' => sprintf('%02d-mavzu testi: %s (joriy va o‘tilgan mavzular)', $order, $topic[0]),
        ]);
        $testId = (int) $pdo->lastInsertId();

        foreach ($quizQuestions as $qIndex => $question) {
            $insertQuestion->execute(['test' => $testId, 'savol' => $question[0], 'tartib' => $qIndex + 1]);
            $questionId = (int) $pdo->lastInsertId();
            $answers = array_slice($question, 1);
            $shift = ($order + $qIndex) % 4;
            $answers = array_merge(array_slice($answers, $shift), array_slice($answers, 0, $shift));
            $correctIndex = (4 - $shift) % 4;
            foreach ($answers as $answerIndex => $answer) {
                $insertOption->execute([
                    'savol' => $questionId,
                    'harf' => chr(65 + $answerIndex),
                    'matn' => $answer,
                    'togri' => $answerIndex === $correctIndex ? 1 : 0,
                ]);
            }
        }
    }

    $lastLessonId = $lessonIds[count($lessonIds) - 1];
    foreach ($projects as $project) {
        $insertAssignment->execute([
            'kurs' => $courseId,
            'oqituvchi' => $ownerId,
            'dars' => $lastLessonId,
            'nomi' => $project[0],
            'matn' => $project[1] . "\n\nBu loyiha majburiy: kursni yakunlash uchun loyiha fayllari va ishga tushirish yo‘riqnomasini topshiring.",
            'majburiy' => 1,
        ]);
    }

    $pdo->commit();
    echo "Kurs joylandi: ID={$courseId}; mavzu=" . count($topics) . '; test=' . count($topics) . '; topshiriq=' . (count($topics) + count($projects)) . "; owner={$ownerId}\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
