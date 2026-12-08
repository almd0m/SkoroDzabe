<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Samo prijavljen admin smije otvoriti nalog lokalu.
if (!isset($_SESSION['admin_id'])) {
    header('Location: prijava.php');
    exit;
}

$adminId = (int) $_SESSION['admin_id'];

// Admin iz sesije možda više ne postoji (npr. poslije ponovnog Import-a baze), pa ga odjavljujemo.
$stmt = $conn->prepare('SELECT id FROM admini WHERE id = ?');
$stmt->bind_param('i', $adminId);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc() === null) {
    header('Location: odjava.php');
    exit;
}

// Ključ je vrijednost u bazi (ENUM u tabeli biznisi), a vrijednost je tekst u padajućem meniju.
const TIPOVI = ['pekara' => 'Pekara', 'restoran' => 'Restoran', 'kafic' => 'Kafić'];
const PODRAZUMIJEVANI_PROCENAT = 15;
const MIN_LOZINKA = 8;

$greska = '';
$naziv = '';
$tip = '';
$adresa = '';
$grad = '';
$email = '';
$procenatTekst = (string) PODRAZUMIJEVANI_PROCENAT;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naziv = trim($_POST['naziv'] ?? '');
    $tip = trim($_POST['tip'] ?? '');
    $adresa = trim($_POST['adresa'] ?? '');
    $grad = trim($_POST['grad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    // Lozinka bez trim(), jer razmak može biti dio lozinke.
    $lozinka = $_POST['lozinka'] ?? '';
    $procenatTekst = trim($_POST['procenat'] ?? '');

    // Ista pravila i iste poruke kao u js/admin.js. JS je samo za udobnost, a ova provjera je prava,
    // jer se JS može zaobići. Prva greška prekida provjeru.
    if ($naziv === '') {
        $greska = 'Upiši naziv lokala.';
    } elseif (mb_strlen($naziv) > 100) {
        $greska = 'Naziv može imati najviše 100 znakova.';
    } elseif (!array_key_exists($tip, TIPOVI)) {
        $greska = 'Izaberi tip lokala.';
    } elseif ($adresa === '') {
        $greska = 'Upiši adresu lokala.';
    } elseif (mb_strlen($adresa) > 150) {
        $greska = 'Adresa može imati najviše 150 znakova.';
    } elseif ($grad === '') {
        $greska = 'Upiši grad.';
    } elseif (mb_strlen($grad) > 50) {
        $greska = 'Grad može imati najviše 50 znakova.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $greska = 'Upiši ispravan email.';
    } elseif (mb_strlen($email) > 100) {
        $greska = 'Email može imati najviše 100 znakova.';
    } elseif (mb_strlen($lozinka) < MIN_LOZINKA) {
        $greska = 'Početna lozinka mora imati najmanje ' . MIN_LOZINKA . ' znakova.';
    } elseif (!is_numeric($procenatTekst) || (float) $procenatTekst < 0 || (float) $procenatTekst > 100) {
        $greska = 'Procenat mora biti broj od 0 do 100.';
    } else {
        // Email je korisničko ime lokala za prijavu, pa dva lokala ne smiju imati isti.
        $stmt = $conn->prepare('SELECT id FROM biznisi WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $postojeci = $stmt->get_result()->fetch_assoc();

        if ($postojeci !== null) {
            $greska = 'Lokal sa tim emailom već postoji.';
        } else {
            // U bazi se čuva samo hash lozinke, nikad sama lozinka.
            $lozinkaHash = password_hash($lozinka, PASSWORD_DEFAULT);
            $procenat = (float) $procenatTekst;

            $stmt = $conn->prepare(
                'INSERT INTO biznisi (naziv, tip, adresa, grad, email, lozinka_hash, provizija_procenat)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssssd', $naziv, $tip, $adresa, $grad, $email, $lozinkaHash, $procenat);
            $stmt->execute();

            // Lozinku admin šalje lokalu sam, pa se ona ne ispisuje ni u poruci.
            $_SESSION['porukaAdmin'] = 'Nalog otvoren: ' . $naziv . '. Pošalji lokalu email i početnu lozinku.';
            header('Location: panel.php');
            exit;
        }
    }
}

$naslovStranice = 'Novi lokal – SkoroDzabe';
$putanjaDoKorijena = '../';
$dodatniCss = 'biznis.css';
$uloga = 'admin';
$aktivnaStranica = 'noviLokal';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj stranicaNovogLokala">
    <a class="dugmeNazad" href="panel.php"><?= $ikonice['nazad'] ?>Nazad na panel</a>
    <h1>Otvori nalog novom lokalu</h1>
    <p class="sporedno">Poslije otvaranja naloga pošalji lokalu email i početnu lozinku, da se prijavi i objavi prvu kesu.</p>

    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
    <?php endif; ?>

    <form id="formaNoviBiznis" class="kartica forma formaNovogLokala" method="post" action="novi-biznis.php" novalidate>
        <div class="polje">
            <label for="naziv">Naziv lokala</label>
            <input type="text" id="naziv" name="naziv" maxlength="100" value="<?= e($naziv) ?>">
        </div>
        <div class="polje">
            <label for="tip">Tip lokala</label>
            <select id="tip" name="tip">
                <option value="">Izaberi tip</option>
                <?php foreach (TIPOVI as $vrijednost => $tekst): ?>
                    <option value="<?= e($vrijednost) ?>"<?= $tip === $vrijednost ? ' selected' : '' ?>><?= e($tekst) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="polje">
            <label for="adresa">Adresa</label>
            <input type="text" id="adresa" name="adresa" maxlength="150" value="<?= e($adresa) ?>">
        </div>
        <div class="polje">
            <label for="grad">Grad</label>
            <input type="text" id="grad" name="grad" maxlength="50" value="<?= e($grad) ?>">
        </div>
        <div class="polje">
            <label for="email">Email lokala</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= e($email) ?>" autocomplete="off">
        </div>
        <div class="polje">
            <label for="lozinka">Početna lozinka (najmanje <?= MIN_LOZINKA ?> znakova)</label>
            <input type="password" id="lozinka" name="lozinka" autocomplete="new-password">
        </div>
        <div class="polje">
            <label for="procenat">Provizija (%)</label>
            <input type="number" id="procenat" name="procenat" step="0.01" min="0" max="100" value="<?= e($procenatTekst) ?>">
        </div>
        <button type="submit" class="dugmeVeliko">Otvori nalog</button>
    </form>
</main>
<script src="../js/admin.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
