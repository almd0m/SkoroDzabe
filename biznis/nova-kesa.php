<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Samo prijavljen biznis smije objaviti kesu.
if (!isset($_SESSION['biznis_id'])) {
    header('Location: prijava.php');
    exit;
}

$biznisId = (int) $_SESSION['biznis_id'];

const MAX_KESA = 20;
// Format koji šalje <input type="datetime-local">.
const FORMAT_POLJA = 'Y-m-d\TH:i';

$greska = '';
$opis = '';
$cijenaPravaTekst = '';
$cijenaPopustTekst = '';
$kolicinaTekst = '';
$odTekst = '';
$doTekst = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $opis = trim($_POST['opis'] ?? '');
    $cijenaPravaTekst = trim($_POST['cijenaPrava'] ?? '');
    $cijenaPopustTekst = trim($_POST['cijenaPopust'] ?? '');
    $kolicinaTekst = trim($_POST['kolicina'] ?? '');
    $odTekst = trim($_POST['preuzimanjeOd'] ?? '');
    $doTekst = trim($_POST['preuzimanjeDo'] ?? '');

    $zona = new DateTimeZone('Europe/Podgorica');
    $sada = new DateTimeImmutable('now', $zona);
    $vrijemeOd = DateTimeImmutable::createFromFormat(FORMAT_POLJA, $odTekst, $zona);
    $vrijemeDo = DateTimeImmutable::createFromFormat(FORMAT_POLJA, $doTekst, $zona);

    // Ista pravila kao u js/biznis.js. JS je samo za udobnost, a ova provjera je prava,
    // jer se JS može zaobići. Prva greška prekida provjeru.
    if ($opis === '') {
        $greska = 'Upiši tačan sadržaj kese.';
    } elseif (mb_strlen($opis) > 255) {
        $greska = 'Opis može imati najviše 255 znakova.';
    } elseif (!is_numeric($cijenaPravaTekst) || (float) $cijenaPravaTekst <= 0 || (float) $cijenaPravaTekst >= 10000) {
        $greska = 'Prava cijena mora biti broj veći od 0.';
    } elseif (!is_numeric($cijenaPopustTekst) || (float) $cijenaPopustTekst <= 0) {
        $greska = 'Snižena cijena mora biti broj veći od 0.';
    } elseif ((float) $cijenaPopustTekst >= (float) $cijenaPravaTekst) {
        $greska = 'Snižena cijena mora biti manja od prave.';
    } elseif (filter_var($kolicinaTekst, FILTER_VALIDATE_INT) === false || (int) $kolicinaTekst < 1 || (int) $kolicinaTekst > MAX_KESA) {
        $greska = 'Količina mora biti cijeli broj od 1 do ' . MAX_KESA . '.';
    } elseif ($vrijemeOd === false || $vrijemeOd->format(FORMAT_POLJA) !== $odTekst) {
        $greska = 'Izaberi početak preuzimanja.';
    } elseif ($vrijemeDo === false || $vrijemeDo->format(FORMAT_POLJA) !== $doTekst) {
        $greska = 'Izaberi kraj preuzimanja.';
    } elseif ($vrijemeDo <= $vrijemeOd) {
        $greska = 'Kraj preuzimanja mora biti poslije početka.';
    } elseif ($vrijemeDo <= $sada) {
        $greska = 'Kraj preuzimanja mora biti u budućnosti.';
    } else {
        $cijenaPrava = (float) $cijenaPravaTekst;
        $cijenaPopust = (float) $cijenaPopustTekst;
        $kolicina = (int) $kolicinaTekst;
        $odZaBazu = $vrijemeOd->format('Y-m-d H:i:s');
        $doZaBazu = $vrijemeDo->format('Y-m-d H:i:s');

        // biznis_id uzimamo iz sesije, nikad iz forme, da niko ne objavi kesu u tuđe ime.
        // kreirano popunjava baza (bitno za pravilo 15 minuta za vjerne kupce).
        $stmt = $conn->prepare(
            'INSERT INTO kese (biznis_id, opis, cijena_prava, cijena_popust, kolicina, preuzimanje_od, preuzimanje_do)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('isddiss', $biznisId, $opis, $cijenaPrava, $cijenaPopust, $kolicina, $odZaBazu, $doZaBazu);
        $stmt->execute();

        $_SESSION['poruka'] = 'Kesa je objavljena.';
        header('Location: panel.php');
        exit;
    }
}

$naslovStranice = 'Nova kesa – SkoroDzabe';
$putanjaDoKorijena = '../';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../css/biznis.css">
<main class="sadrzaj biznisStranica">
    <p><a href="panel.php">&larr; Nazad na panel</a></p>
    <h1>Objavi novu kesu</h1>
    <p>Upiši tačno šta je u kesi, da kupac zna šta dobija.</p>

    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= e($greska) ?></p>
    <?php endif; ?>

    <form id="formaNovaKesa" class="forma formaUzana" method="post" action="nova-kesa.php" novalidate>
        <div class="polje">
            <label for="opis">Sadržaj kese</label>
            <textarea id="opis" name="opis" maxlength="255" placeholder="2 bureka sa sirom, 3 kifle, 1 jogurt"><?= e($opis) ?></textarea>
        </div>
        <div class="polje">
            <label for="cijenaPrava">Prava cijena (€)</label>
            <input type="number" id="cijenaPrava" name="cijenaPrava" step="0.01" min="0" value="<?= e($cijenaPravaTekst) ?>">
        </div>
        <div class="polje">
            <label for="cijenaPopust">Snižena cijena (€)</label>
            <input type="number" id="cijenaPopust" name="cijenaPopust" step="0.01" min="0" value="<?= e($cijenaPopustTekst) ?>">
        </div>
        <div class="polje">
            <label for="kolicina">Broj kesa (1 do <?= MAX_KESA ?>)</label>
            <input type="number" id="kolicina" name="kolicina" step="1" min="1" max="<?= MAX_KESA ?>" value="<?= e($kolicinaTekst) ?>">
        </div>
        <div class="polje">
            <label for="preuzimanjeOd">Preuzimanje od</label>
            <input type="datetime-local" id="preuzimanjeOd" name="preuzimanjeOd" value="<?= e($odTekst) ?>">
        </div>
        <div class="polje">
            <label for="preuzimanjeDo">Preuzimanje do</label>
            <input type="datetime-local" id="preuzimanjeDo" name="preuzimanjeDo" value="<?= e($doTekst) ?>">
        </div>
        <button type="submit">Objavi kesu</button>
    </form>
</main>
<script src="../js/biznis.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
