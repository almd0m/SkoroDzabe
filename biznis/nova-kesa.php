<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Samo prijavljen biznis smije objaviti kesu.
if (!isset($_SESSION['biznis_id'])) {
    header('Location: prijava.php');
    exit;
}

$biznisId = (int) $_SESSION['biznis_id'];

// Sesija postoji, a lokal ne (npr. baza je ponovo uvezena): odjavi ga, inače bi upis kese pao.
$stmt = $conn->prepare('SELECT id FROM biznisi WHERE id = ?');
$stmt->bind_param('i', $biznisId);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc() === null) {
    header('Location: odjava.php');
    exit;
}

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
$kopirano = false;

// "Objavi ponovo": forma se popuni podacima ranije kese, a lokal samo provjeri i pošalje.
// Uslov biznis_id = ? sprečava da se kopira tuđa kesa; tada forma ostaje prazna.
$kopijaId = filter_var(trim($_GET['kopija'] ?? ''), FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $kopijaId !== false) {
    $stmt = $conn->prepare(
        'SELECT opis, cijena_prava, cijena_popust, preuzimanje_od, preuzimanje_do
         FROM kese WHERE id = ? AND biznis_id = ?'
    );
    $stmt->bind_param('ii', $kopijaId, $biznisId);
    $stmt->execute();
    $original = $stmt->get_result()->fetch_assoc();

    if ($original !== null) {
        $kopirano = true;
        $opis = $original['opis'];
        $cijenaPravaTekst = $original['cijena_prava'];
        $cijenaPopustTekst = $original['cijena_popust'];
        // Količina ostaje prazna, jer baza čuva samo preostale kese, a ne koliko ih je objavljeno.

        // Preuzimanje u iste sate i minute kao original, danas. Trajanje se prepisuje,
        // pa i preuzimanje preko ponoći (npr. 23:00 – 01:00) ostaje ispravno.
        $zona = new DateTimeZone('Europe/Podgorica');
        $sada = new DateTimeImmutable('now', $zona);
        $staroOd = new DateTimeImmutable($original['preuzimanje_od'], $zona);
        $staroDo = new DateTimeImmutable($original['preuzimanje_do'], $zona);
        $trajanje = $staroOd->diff($staroDo);

        $novoOd = $sada->setTime((int) $staroOd->format('H'), (int) $staroOd->format('i'));
        $novoDo = $novoOd->add($trajanje);

        // Ako je današnji kraj već prošao, ponuda se pravi za sutra.
        if ($novoDo <= $sada) {
            $novoOd = $novoOd->modify('+1 day');
            $novoDo = $novoDo->modify('+1 day');
        }

        $odTekst = $novoOd->format(FORMAT_POLJA);
        $doTekst = $novoDo->format(FORMAT_POLJA);
    }
}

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
$dodatniCss = 'biznis.css';
$uloga = 'biznis';
$aktivnaStranica = 'novaKesa';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj stranicaNoveKese">
    <a class="dugmeNazad" href="panel.php"><?= $ikonice['nazad'] ?>Nazad na panel</a>
    <h1>Objavi novu kesu</h1>
    <p class="sporedno">Upiši tačno šta je u kesi, da kupac zna šta dobija.</p>
    <?php if ($kopirano): ?>
        <p class="poruka" role="status">Podaci su prepisani iz ranije kese. Upiši broj kesa i provjeri vrijeme preuzimanja.</p>
    <?php endif; ?>

    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
    <?php endif; ?>

    <form id="formaNovaKesa" class="kartica forma formaNoveKese" method="post" action="nova-kesa.php" novalidate>
        <div class="polje">
            <label for="opis">Sadržaj kese</label>
            <textarea id="opis" name="opis" maxlength="255" placeholder="2 bureka sa sirom, 3 kifle, 1 jogurt"><?= e($opis) ?></textarea>
        </div>
        <div class="parPolja">
            <div class="polje">
                <label for="cijenaPrava">Prava cijena (€)</label>
                <input type="number" id="cijenaPrava" name="cijenaPrava" step="0.01" min="0" inputmode="decimal" value="<?= e($cijenaPravaTekst) ?>">
            </div>
            <div class="polje">
                <label for="cijenaPopust">Snižena cijena (€)</label>
                <input type="number" id="cijenaPopust" name="cijenaPopust" step="0.01" min="0" inputmode="decimal" value="<?= e($cijenaPopustTekst) ?>">
            </div>
        </div>
        <div class="polje">
            <label for="kolicina">Broj kesa (1 do <?= MAX_KESA ?>)</label>
            <input type="number" id="kolicina" name="kolicina" step="1" min="1" max="<?= MAX_KESA ?>" inputmode="numeric" value="<?= e($kolicinaTekst) ?>">
        </div>
        <div class="parPolja">
            <div class="polje">
                <label for="preuzimanjeOd">Preuzimanje od</label>
                <input type="datetime-local" id="preuzimanjeOd" name="preuzimanjeOd" value="<?= e($odTekst) ?>">
            </div>
            <div class="polje">
                <label for="preuzimanjeDo">Preuzimanje do</label>
                <input type="datetime-local" id="preuzimanjeDo" name="preuzimanjeDo" value="<?= e($doTekst) ?>">
            </div>
        </div>
        <div class="dugmeLjepljivo">
            <button type="submit" class="dugmeVeliko">Objavi kesu</button>
        </div>
    </form>
</main>
<script src="../js/biznis.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
