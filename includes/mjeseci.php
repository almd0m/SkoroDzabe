<?php
// Nazivi mjeseci za ispis. Koriste ga admin panel i obračun.
// Uključuje se sa require_once, jer const i funkcija ne smiju nastati dvaput.

const NAZIVI_MJESECI = [
    1 => 'januar',
    2 => 'februar',
    3 => 'mart',
    4 => 'april',
    5 => 'maj',
    6 => 'jun',
    7 => 'jul',
    8 => 'avgust',
    9 => 'septembar',
    10 => 'oktobar',
    11 => 'novembar',
    12 => 'decembar',
];

// Od '2026-11' pravi 'novembar 2026.'.
function nazivMjeseca($mjesec)
{
    $godina = substr($mjesec, 0, 4);
    $broj = (int) substr($mjesec, 5, 2);
    return NAZIVI_MJESECI[$broj] . ' ' . $godina . '.';
}
