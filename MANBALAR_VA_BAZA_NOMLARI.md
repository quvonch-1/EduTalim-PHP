# EduTalim: o‘zbekcha ma’lumotlar bazasi

Haqiqiy jadvallar `bilim_yoli` bazasining **Tables** bo‘limida o‘zbekcha ko‘rinadi. `id` qisqa va keng ishlatiladigan identifikator nomi sifatida saqlandi. `foydalanuvchilar.parol_xeshi` ichida o‘qib bo‘lmaydigan parol xeshi saqlanadi; asl parolni bazadan ko‘rib bo‘lmaydi.

| Eski jadval | Yangi jadval |
|---|---|
| assignments | vazifalar |
| courses | kurslar |
| duels | bellashuvlar |
| enrollments | kursga_yozilishlar |
| lessons | darslar |
| lesson_materials | dars_materiallari |
| live_sessions | jonli_darslar |
| payments | tolovlar |
| submissions | topshiriq_javoblari |
| tests | testlar |
| test_attempts | test_urinishlari |
| test_options | test_variantlari |
| test_questions | test_savollari |
| university_subjects | fanlar |
| users | foydalanuvchilar |

PHP so‘rovlari o‘zbekcha haqiqiy jadvallar va ustunlarga moslandi. Inglizcha moslik ko‘rinishlari bazadan o‘chirildi; phpMyAdmin’da **Views** bo‘limi bo‘sh bo‘lishi kerak.

## Kitobdagi tayanchlar

- MySQL ulanishi, `SELECT`, tayyorlangan so‘rovlar: 2-kitob, PDF 55–60-betlar (bosma sahifa 48–53).
- `prepare()` va `execute()` yordamida qiymatlarni so‘rovga xavfsiz uzatish: 2-kitob, PDF 59–60-betlar (bosma sahifa 52–53).
- `session_start()` bilan login sessiyasini yuritish: 2-kitob, PDF 69–70-betlar (bosma sahifa 62–63).
- `include_once()` bilan umumiy PHP fayllarini ulash: 2-kitob, PDF 116–118-betlar (bosma sahifa 103–105).
- Parol maydonini ko‘rsatish/yashirish uchun `addEventListener()`, `getAttribute()` va `setAttribute()`: 2-kitob, PDF 199–200-betlar (bosma sahifa 173–174).
- Shu tugma login, ro‘yxatdan o‘tish va o‘qituvchi hisobi yaratish formalarida parolni faqat kiritish paytida ko‘rsatadi; bazadagi xesh o‘zgarmaydi.
- Kitobning PDF 124-betida MD5 misoli bor. Loyihada `password_hash()` va `password_verify()` ishlatiladi; bu funksiyalar kitobda yo‘q va MD5 o‘rniga xavfsizroq zamonaviy usul sifatida tanlangan.

Jadval/ustunlarni qayta nomlash kitobda alohida PHP funksiyasi sifatida berilmagan; SQL migratsiyasi so‘ralgan nomlarni saqlab qolish uchun yozilgan.
