<?php
$naslovStranice = $naslovStranice ?? 'SkoroDzabe';
$putanjaDoKorijena = $putanjaDoKorijena ?? '';
$dodatniCss = $dodatniCss ?? '';
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($naslovStranice, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $putanjaDoKorijena ?>css/style.css">
<?php if ($dodatniCss !== ''): ?>
    <link rel="stylesheet" href="<?= $putanjaDoKorijena ?>css/<?= htmlspecialchars($dodatniCss, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
</head>
<body>
<header>
    <div class="sadrzaj">
        <p><a href="<?= $putanjaDoKorijena ?>index.php"><strong>SkoroDzabe</strong></a></p>
        <nav aria-label="Glavna navigacija">
            <ul>
                <li><a href="<?= $putanjaDoKorijena ?>index.php">Početna</a></li>
                <li><a href="<?= $putanjaDoKorijena ?>ponude.php">Ponude</a></li>
                <li><a href="<?= $putanjaDoKorijena ?>rezervacija.php">Moja rezervacija</a></li>
                <li><a href="<?= $putanjaDoKorijena ?>statistika.php">Statistika</a></li>
                <li><a href="<?= $putanjaDoKorijena ?>biznis/prijava.php">Prijava za biznise</a></li>
            </ul>
        </nav>
    </div>
</header>