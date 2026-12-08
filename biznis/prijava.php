<?php
// session_start() mora biti prije bilo kakvog ispisa (prije header.php).
session_start();
require __DIR__ . '/../includes/db.php';

// Već prijavljen biznis ide pravo na panel.
if (isset($_SESSION['biznis_id'])) {
    header('Location: panel.php');
    exit;
}

$greska = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $lozinka = $_POST['lozinka'] ?? '';

    if ($email === '' || $lozinka === '') {
        $greska = 'Upiši email i lozinku.';
    } else {
        $stmt = $conn->prepare('SELECT id, lozinka_hash FROM biznisi WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $rezultat = $stmt->get_result();
        $biznis = $rezultat->fetch_assoc();

        // password_verify poredi upisanu lozinku sa hash-om iz baze.
        if ($biznis !== null && password_verify($lozinka, $biznis['lozinka_hash'])) {
            // Nakon prijave dobijamo novi ID sesije, da stari ID (ako ga je neko podmetnuo) ne postane prijavljen.
            session_regenerate_id(true);
            $_SESSION['biznis_id'] = (int) $biznis['id'];
            header('Location: panel.php');
            exit;
        }

        // Ista poruka za nepostojeći email i pogrešnu lozinku, da se ne otkriva koji email postoji.
        $greska = 'Pogrešan email ili lozinka.';
    }
}

$naslovStranice = 'Prijava za biznise – SkoroDzabe';
$putanjaDoKorijena = '../';
$dodatniCss = 'biznis.css';
$aktivnaStranica = 'lokali';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj stranicaPrijave">
    <div class="kartica karticaPrijave">
        <div class="kiflicaPrijave namigni"><?= $kiflica ?></div>
        <h1>Prijava za biznise</h1>
        <p>Pekare, restorani i kafići se ovdje prijavljuju da objave kese i potvrde preuzimanje.</p>

        <?php if ($greska !== ''): ?>
            <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
        <?php endif; ?>

        <form class="forma" method="post" action="prijava.php">
            <div class="polje">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username">
            </div>
            <div class="polje">
                <label for="lozinka">Lozinka</label>
                <input type="password" id="lozinka" name="lozinka" autocomplete="current-password">
            </div>
            <button type="submit" class="dugmeVeliko">Prijavi se</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
