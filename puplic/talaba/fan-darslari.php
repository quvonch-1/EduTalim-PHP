<?php
declare(strict_types=1);
session_start();
if(!isset($_SESSION['user_id'])||($_SESSION['user_role']??'')!=='student'){header('Location: ../auth/login.php');exit;}
// Eski menyudagi manzilni haqiqiy, kursga yozilganlikni tekshiradigan darslar sahifasiga yo‘naltiradi.
header('Location: darslar.php');
exit;
