<?php
// Na hostingu se ove vrijednosti mijenjaju samo u kopiji na serveru.
// Lozinka hostinga se ne upisuje ovdje i ne ide u repo.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'skorodzabe';

date_default_timezone_set('Europe/Podgorica');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} catch (mysqli_sql_exception $greska) {
    exit('Nije moguće povezati se sa bazom.');
}

$conn->set_charset('utf8mb4');

// NOW() u bazi mora biti vrijeme u Podgorici, inače pravila 15 minuta i nedolazaka
// griješe na hostingu koji radi po UTC-u. Pomak se računa svaki put (+01:00 ili +02:00 ljeti).
$vrijemePodgorica = new DateTimeImmutable('now', new DateTimeZone('Europe/Podgorica'));
$conn->query("SET time_zone = '" . $vrijemePodgorica->format('P') . "'");

function e($tekst)
{
    return htmlspecialchars((string) $tekst, ENT_QUOTES, 'UTF-8');
}
