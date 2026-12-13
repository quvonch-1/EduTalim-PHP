<?php
declare(strict_types=1);

/*
 * Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60 va 106–124-betlar —
 * tayyorlangan SQL so‘rovi, PDO prepare()/execute() va bazadan natija olish.
 * 90 foizlik o‘tish talabi foydalanuvchi bergan kurs qoidasi asosida qo‘shildi.
 */
function talabaKursMavzuProgress(PDO $pdo, int $talabaId, int $kursId): array
{
    $darsSorovi = $pdo->prepare(
        "SELECT id, nomi, tartib_raqami
         FROM darslar
         WHERE kurs_id = :course_id AND holat = 'published'
         ORDER BY tartib_raqami ASC, id ASC"
    );
    $darsSorovi->execute(['course_id' => $kursId]);
    $darslar = $darsSorovi->fetchAll();

    $testSorovi = $pdo->prepare(
        "SELECT t.id, t.dars_id, t.nomi, t.savol_uchun_ball,
                COUNT(DISTINCT q.id) AS savollar_soni,
                MAX(a.ball) AS eng_yuqori_ball
         FROM testlar t
         LEFT JOIN test_savollari q ON q.sinov_id = t.id
         LEFT JOIN test_urinishlari a
           ON a.sinov_id = t.id
          AND a.talaba_id = :student_id
          AND a.yakunlangan_vaqt IS NOT NULL
         WHERE t.kurs_id = :course_id AND t.holat = 'published'
         GROUP BY t.id, t.dars_id, t.nomi, t.savol_uchun_ball
         ORDER BY t.id ASC"
    );
    $testSorovi->execute(['student_id' => $talabaId, 'course_id' => $kursId]);

    $testlarDarsBoyicha = [];
    foreach ($testSorovi->fetchAll() as $test) {
        $darsId = (int) $test['dars_id'];
        if (!isset($testlarDarsBoyicha[$darsId])) {
            $testlarDarsBoyicha[$darsId] = $test;
        }
    }

    $progress = [];
    $keyingiDarsOchiq = true;
    foreach ($darslar as $dars) {
        $darsId = (int) $dars['id'];
        $test = $testlarDarsBoyicha[$darsId] ?? null;
        $savollarSoni = $test ? (int) $test['savollar_soni'] : 0;
        $harSavolBali = $test ? (float) $test['savol_uchun_ball'] : 0.0;
        $maksimalBall = $savollarSoni * $harSavolBali;
        $engYuqoriBall = $test && $test['eng_yuqori_ball'] !== null
            ? (float) $test['eng_yuqori_ball']
            : null;
        $foiz = $maksimalBall > 0 && $engYuqoriBall !== null
            ? round(($engYuqoriBall / $maksimalBall) * 100, 1)
            : null;
        $testdanOtdi = $foiz !== null && $foiz >= 90.0;

        $progress[$darsId] = [
            'dars' => $dars,
            'test' => $test,
            'savollar_soni' => $savollarSoni,
            'maksimal_ball' => $maksimalBall,
            'eng_yuqori_ball' => $engYuqoriBall,
            'foiz' => $foiz,
            'testdan_otdi' => $testdanOtdi,
            'ochiq' => $keyingiDarsOchiq,
        ];

        // Keyingi mavzu faqat avvalgi mavzu ochiq bo‘lib, uning testi 90% dan
        // kam bo‘lmagan natija bilan yakunlangandagina ochiladi.
        $keyingiDarsOchiq = $keyingiDarsOchiq && $testdanOtdi;
    }

    return $progress;
}
