<?php
declare(strict_types=1);

/*
 * Manba: “WEB TEXNOLOGIYALARDAN.pdf”, PDF 59–60-betlar (bosma 52–53-betlar) —
 * tayyorlangan parametrli so‘rovda prepare(), parametr berish va execute() tushunchalari.
 * Kursni bir nechta o‘qituvchiga biriktirish qoidasi EduTalim loyihasi uchun yozildi.
 */
function oqituvchiKursSharti(string $alias = 'c'): string
{
    if (in_array(($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)) {
        return '1=1';
    }

    return "({$alias}.oqituvchi_id = :course_owner_id OR EXISTS (
        SELECT 1 FROM kurs_oqituvchilari ko
        WHERE ko.kurs_id = {$alias}.id AND ko.oqituvchi_id = :course_shared_id
    ))";
}

function oqituvchiKursParametrlari(int $oqituvchiId): array
{
    if (in_array(($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)) {
        return [];
    }

    return [
        'course_owner_id' => $oqituvchiId,
        'course_shared_id' => $oqituvchiId,
    ];
}
