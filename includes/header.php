<?php
$naslovStranice = $naslovStranice ?? 'SkoroDzabe';
$putanjaDoKorijena = $putanjaDoKorijena ?? '';
$dodatniCss = $dodatniCss ?? '';
// Uloga bira zaglavlje i donju traku: 'kupac', 'biznis' ili 'admin'.
$uloga = $uloga ?? 'kupac';
// Stavka menija koja se označava kao trenutna stranica.
$aktivnaStranica = $aktivnaStranica ?? '';
// Naziv lokala u zaglavlju; stranica ga postavi samo ako ga je već učitala.
$nazivLokala = $nazivLokala ?? '';

// Na formi za rezervaciju nema donje trake, da kupac ostane na formi. Admin traku nema nikad.
$imaDonjuTraku = ($uloga === 'kupac' && $aktivnaStranica !== 'rezervisi') || $uloga === 'biznis';

function oznakaTrenutne($stranica, $aktivnaStranica)
{
    return $stranica === $aktivnaStranica ? ' aria-current="page"' : '';
}

// Ikonice su SVG crteži; boju uzimaju od teksta, a veličinu im daje CSS (klasa ikonica).
$pocetakIkonice = '<svg class="ikonica" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
$ikonice = [
    'pocetna' => $pocetakIkonice . '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
    'ponude' => $pocetakIkonice . '<path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
    'rezervacija' => $pocetakIkonice . '<path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4z"/><path d="M14 7v10" stroke-dasharray="2 2.5"/></svg>',
    'statistika' => $pocetakIkonice . '<path d="M5 20V11M12 20V5M19 20v-6"/></svg>',
    'lokal' => $pocetakIkonice . '<path d="M3 4h18l-1.5 6h-15z"/><path d="M4.5 10v10h15V10"/><path d="M10 20v-5h4v5"/></svg>',
    'panel' => $pocetakIkonice . '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M8 10l3 3 5-5"/></svg>',
    'meni' => $pocetakIkonice . '<path d="M4 7h16M4 12h16M4 17h16"/></svg>',
    'nazad' => $pocetakIkonice . '<path d="M15 6l-6 6 6 6"/></svg>',
    'strelica' => $pocetakIkonice . '<path d="M5 12h14M13 6l6 6-6 6"/></svg>',
    'odjava' => $pocetakIkonice . '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/></svg>',
    'plus' => $pocetakIkonice . '<path d="M12 5v14M5 12h14"/></svg>',
    'mjesto' => $pocetakIkonice . '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>',
    'pretraga' => $pocetakIkonice . '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>',
    'uzvicnik' => $pocetakIkonice . '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>',
    'iks' => $pocetakIkonice . '<path d="M6 6l12 12M18 6L6 18"/></svg>',
];

// Kiflica od slojeva, da bi mogla namignuti: desno oko se zatvori, a pojave se namig i iskrice.
$folderKiflice = $putanjaDoKorijena . 'slike/kiflica/';
$kiflica = '<div class="kiflica" aria-hidden="true">'
    . '<img class="kiflicaBaza" src="' . $folderKiflice . 'baza.png" alt="">'
    . '<img class="kiflicaOko" src="' . $folderKiflice . 'oko.png" alt="">'
    . '<img class="okoD" src="' . $folderKiflice . 'oko.png" alt="">'
    . '<img class="namig" src="' . $folderKiflice . 'namig.png" alt="">'
    . '<img class="iskra iskra1" src="' . $folderKiflice . 'iskra1.png" alt="">'
    . '<img class="iskra iskra2" src="' . $folderKiflice . 'iskra2.png" alt="">'
    . '<img class="iskra iskra3" src="' . $folderKiflice . 'iskra3.png" alt="">'
    . '</div>';
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($naslovStranice, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="<?= $putanjaDoKorijena ?>slike/kiflica.png">
    <link rel="apple-touch-icon" href="<?= $putanjaDoKorijena ?>slike/kiflica.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,600&family=Inter:wght@400;600;700&display=swap">
<?php // ?v= je vrijeme posljednje izmjene fajla: kad se CSS promijeni, mijenja se i adresa, pa pregledač ne koristi stari iz keša. ?>
    <link rel="stylesheet" href="<?= $putanjaDoKorijena ?>css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
<?php if ($dodatniCss !== ''): ?>
    <link rel="stylesheet" href="<?= $putanjaDoKorijena ?>css/<?= htmlspecialchars($dodatniCss, ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime(__DIR__ . '/../css/' . $dodatniCss) ?>">
<?php endif; ?>
</head>
<body<?= $imaDonjuTraku ? ' class="imaTraku"' : '' ?>>
<?php if ($uloga === 'biznis'): ?>
<header class="zaglavlje zaglavljeUprave">
    <div class="sadrzaj zaglavljeRed">
        <a class="znakUprave" href="<?= $putanjaDoKorijena ?>biznis/panel.php">
            <?= $kiflica ?>
            <span class="znakUpraveTekst">
                <span class="oznakaUprave">Panel lokala</span>
<?php if ($nazivLokala !== ''): ?>
                <span class="nazivUprave"><?= htmlspecialchars($nazivLokala, ENT_QUOTES, 'UTF-8') ?></span>
<?php endif; ?>
            </span>
        </a>
        <nav class="navUprave" aria-label="Navigacija lokala">
            <a class="samoDesktop" href="<?= $putanjaDoKorijena ?>biznis/panel.php"<?= oznakaTrenutne('panel', $aktivnaStranica) ?>>Panel</a>
            <a class="samoDesktop" href="<?= $putanjaDoKorijena ?>biznis/statistika.php"<?= oznakaTrenutne('statistika', $aktivnaStranica) ?>>Statistika</a>
            <a class="dugme dugmeSporedno dugmeMalo" href="<?= $putanjaDoKorijena ?>biznis/odjava.php"><?= $ikonice['odjava'] ?>Odjava</a>
        </nav>
    </div>
</header>
<?php elseif ($uloga === 'admin'): ?>
<header class="zaglavlje zaglavljeUprave">
    <div class="sadrzaj zaglavljeRed">
        <a class="znakUprave" href="<?= $putanjaDoKorijena ?>admin/panel.php">
            <?= $kiflica ?>
            <span class="znakUpraveTekst">
                <span class="nazivUprave"><span class="samoDesktop">SkoroDžabe</span> <span class="oznakaAdmin">Admin</span></span>
            </span>
        </a>
<?php if ($aktivnaStranica !== 'prijava'): ?>
        <nav class="navUprave" aria-label="Admin navigacija">
            <a class="samoDesktop" href="<?= $putanjaDoKorijena ?>admin/panel.php"<?= oznakaTrenutne('panel', $aktivnaStranica) ?>>Panel</a>
            <a class="dugme dugmeMalo" href="<?= $putanjaDoKorijena ?>admin/novi-biznis.php"<?= oznakaTrenutne('noviLokal', $aktivnaStranica) ?>><?= $ikonice['plus'] ?>Novi lokal</a>
            <a class="dugme dugmeSporedno dugmeMalo" href="<?= $putanjaDoKorijena ?>admin/odjava.php"><?= $ikonice['odjava'] ?>Odjava</a>
        </nav>
<?php endif; ?>
    </div>
</header>
<?php else: ?>
<header class="zaglavlje<?= $aktivnaStranica === 'pocetna' ? ' zaglavljeZuto' : '' ?>">
    <div class="sadrzaj zaglavljeRed">
<?php if ($aktivnaStranica === 'rezervisi'): ?>
        <a class="dugmeNazad samoTelefon" href="<?= $putanjaDoKorijena ?>ponude.php"><?= $ikonice['nazad'] ?>Ponude</a>
<?php endif; ?>
        <a class="logo<?= $aktivnaStranica === 'rezervisi' ? ' samoDesktop' : '' ?>" href="<?= $putanjaDoKorijena ?>index.php">
            <?= $kiflica ?>
            <span class="logoTekst"><span class="logoSkoro">Skoro</span><span class="logoDzabe">Džabe</span></span>
        </a>
<?php if ($aktivnaStranica === 'rezervisi'): ?>
        <a class="logo samoTelefon" href="<?= $putanjaDoKorijena ?>index.php" aria-label="SkoroDžabe, početna"><?= $kiflica ?></a>
<?php else: ?>
        <a class="dugme dugmeSporedno dugmeMalo samoTelefon" href="<?= $putanjaDoKorijena ?>biznis/prijava.php"><?= $ikonice['lokal'] ?>Za lokale</a>
<?php endif; ?>
        <details class="meni samoDesktop">
            <summary class="dugme dugmeSporedno"><?= $ikonice['meni'] ?>Meni</summary>
            <nav class="meniPanel" aria-label="Glavna navigacija">
                <a href="<?= $putanjaDoKorijena ?>ponude.php"<?= oznakaTrenutne('ponude', $aktivnaStranica) ?>><?= $ikonice['ponude'] ?>Ponude</a>
                <a href="<?= $putanjaDoKorijena ?>rezervacija.php"<?= oznakaTrenutne('rezervacija', $aktivnaStranica) ?>><?= $ikonice['rezervacija'] ?>Moja rezervacija</a>
                <a href="<?= $putanjaDoKorijena ?>statistika.php"<?= oznakaTrenutne('statistika', $aktivnaStranica) ?>><?= $ikonice['statistika'] ?>Statistika</a>
                <hr>
                <a href="<?= $putanjaDoKorijena ?>biznis/prijava.php"<?= oznakaTrenutne('lokali', $aktivnaStranica) ?>><?= $ikonice['lokal'] ?>Za lokale</a>
            </nav>
        </details>
    </div>
</header>
<?php endif; ?>
