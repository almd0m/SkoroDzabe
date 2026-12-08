<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Zaštita: bez prijave nema panela.
if (!isset($_SESSION['biznis_id'])) {
    header('Location: prijava.php');
    exit;
}

// Prvo obradimo nedolaske, da isteklo preuzimanje ne ostane prikazano kao aktivno.
require_once __DIR__ . '/../includes/nedolasci.php';

$biznisId = (int) $_SESSION['biznis_id'];
$greska = '';
$viseRezervacija = [];

// Poruka poslije preusmjerenja (npr. "Kesa je objavljena") prikaže se samo jednom.
$poruka = $_SESSION['poruka'] ?? '';
$_SESSION['poruka'] = '';

function formatirajVrijeme($vrijeme)
{
    return (new DateTimeImmutable($vrijeme))->format('d.m.Y. H:i');
}

// Potvrda preuzimanja unosom koda.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kod = trim($_POST['kod'] ?? '');
    $idIzabrane = trim($_POST['rezervacijaId'] ?? '');

    // Kodove pravimo od 1000 do 9999, pa ne počinju nulom.
    if (strlen($kod) !== 4 || filter_var($kod, FILTER_VALIDATE_INT) === false) {
        $greska = 'Kod mora imati tačno 4 cifre.';
    } else {
        // Kod se traži samo među rezervacijama kesa OVOG biznisa, sa statusom "rezervisano".
        $upit = "SELECT r.id, r.ime_kupca, r.telefon
                 FROM rezervacije r
                 JOIN kese k ON k.id = r.kesa_id
                 WHERE r.kod = ? AND r.status = 'rezervisano' AND k.biznis_id = ?";

        if (filter_var($idIzabrane, FILTER_VALIDATE_INT) !== false) {
            // Kupac je izabran sa spiska (kad dva kupca imaju isti kod).
            $idBroj = (int) $idIzabrane;
            $stmt = $conn->prepare($upit . ' AND r.id = ?');
            $stmt->bind_param('sii', $kod, $biznisId, $idBroj);
        } else {
            $stmt = $conn->prepare($upit);
            $stmt->bind_param('si', $kod, $biznisId);
        }
        $stmt->execute();
        $rezultat = $stmt->get_result();

        $pronadjene = [];
        while ($red = $rezultat->fetch_assoc()) {
            $pronadjene[] = $red;
        }

        if (count($pronadjene) === 0) {
            $greska = 'Nema aktivne rezervacije sa tim kodom.';
        } elseif (count($pronadjene) > 1) {
            // Kod ima samo 4 cifre, pa se desi da dva kupca imaju isti. Biznis bira onoga ispred sebe.
            $viseRezervacija = $pronadjene;
            $greska = 'Više kupaca ima isti kod. Izaberi kupca koji stoji ispred tebe.';
        } else {
            $idRezervacije = (int) $pronadjene[0]['id'];
            $telefon = $pronadjene[0]['telefon'];

            // AND status = 'rezervisano' u upitu sprečava da se ista rezervacija potvrdi dvaput.
            $stmt = $conn->prepare("UPDATE rezervacije SET status = 'preuzeto' WHERE id = ? AND status = 'rezervisano'");
            $stmt->bind_param('i', $idRezervacije);
            $stmt->execute();

            if ($stmt->affected_rows === 1) {
                // Još jedno preuzimanje zaredom (6 zaredom = vjeran kupac).
                $stmt = $conn->prepare('UPDATE kupci SET preuzeto_zaredom = preuzeto_zaredom + 1 WHERE telefon = ?');
                $stmt->bind_param('s', $telefon);
                $stmt->execute();

                $_SESSION['poruka'] = 'Preuzimanje potvrđeno: ' . $pronadjene[0]['ime_kupca'] . '.';
                header('Location: panel.php');
                exit;
            }

            $greska = 'Ova rezervacija je već obrađena.';
        }
    }
}

// Naziv biznisa za naslov.
$stmt = $conn->prepare('SELECT naziv, grad FROM biznisi WHERE id = ?');
$stmt->bind_param('i', $biznisId);
$stmt->execute();
$rezultat = $stmt->get_result();
$biznis = $rezultat->fetch_assoc();

// Sesija postoji, a biznis ne (npr. baza je ponovo uvezena): odjavi ga.
if ($biznis === null) {
    header('Location: odjava.php');
    exit;
}

// Moje kese.
$stmt = $conn->prepare(
    'SELECT id, opis, cijena_prava, cijena_popust, kolicina, preuzimanje_od, preuzimanje_do
     FROM kese WHERE biznis_id = ? ORDER BY preuzimanje_do DESC'
);
$stmt->bind_param('i', $biznisId);
$stmt->execute();
$rezultat = $stmt->get_result();
$kese = [];
while ($red = $rezultat->fetch_assoc()) {
    $kese[] = $red;
}

// Rezervacije za moje kese: prvo one koje čekaju preuzimanje.
// Kod namjerno ne prikazujemo, jer je to dokaz da je kupac stvarno tu.
$stmt = $conn->prepare(
    "SELECT r.id, r.ime_kupca, r.telefon, r.status, k.opis, k.preuzimanje_od, k.preuzimanje_do
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE k.biznis_id = ?
     ORDER BY (r.status = 'rezervisano') DESC, k.preuzimanje_do DESC, r.id DESC"
);
$stmt->bind_param('i', $biznisId);
$stmt->execute();
$rezultat = $stmt->get_result();
$rezervacije = [];
while ($red = $rezultat->fetch_assoc()) {
    $rezervacije[] = $red;
}

$nazivStatusa = [
    'rezervisano' => 'Čeka preuzimanje',
    'preuzeto' => 'Preuzeto',
    'otkazano' => 'Otkazano',
    'nije_preuzeto' => 'Nije preuzeto',
];

$sada = new DateTimeImmutable('now', new DateTimeZone('Europe/Podgorica'));

$naslovStranice = 'Panel – ' . $biznis['naziv'];
$putanjaDoKorijena = '../';
$dodatniCss = 'biznis.css';
$uloga = 'biznis';
$aktivnaStranica = 'panel';
$nazivLokala = $biznis['naziv'];
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj biznisStranica">
    <h1><?= e($biznis['naziv']) ?></h1>
    <p><?= e($biznis['grad']) ?></p>
    <p>
        <a class="dugme" href="nova-kesa.php">Objavi novu kesu</a>
        <a href="statistika.php">Statistika</a>
        <a href="odjava.php">Odjava</a>
    </p>

    <?php if ($poruka !== ''): ?>
        <p class="poruka" role="status"><?= e($poruka) ?></p>
    <?php endif; ?>

    <h2>Potvrda preuzimanja</h2>
    <p>Kupac ti pokaže kod od 4 cifre. Upiši ga da potvrdiš preuzimanje.</p>

    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= e($greska) ?></p>
    <?php endif; ?>

    <form id="formaKod" class="forma formaUzana" method="post" action="panel.php" novalidate>
        <div class="polje">
            <label for="kod">Kod kupca</label>
            <input type="text" id="kod" name="kod" inputmode="numeric" maxlength="4" autocomplete="off">
        </div>
        <button type="submit">Potvrdi preuzimanje</button>
    </form>

    <?php if (count($viseRezervacija) > 0): ?>
        <?php foreach ($viseRezervacija as $izbor): ?>
            <form class="formaIzbor" method="post" action="panel.php">
                <input type="hidden" name="kod" value="<?= e($kod) ?>">
                <input type="hidden" name="rezervacijaId" value="<?= (int) $izbor['id'] ?>">
                <button type="submit">Potvrdi: <?= e($izbor['ime_kupca']) ?> (<?= e($izbor['telefon']) ?>)</button>
            </form>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Rezervacije</h2>
    <?php if (count($rezervacije) === 0): ?>
        <p>Još nema rezervacija.</p>
    <?php else: ?>
        <div class="kartice">
            <?php foreach ($rezervacije as $rezervacija): ?>
                <article class="kartica">
                    <p class="status status<?= e($rezervacija['status']) ?>"><?= e($nazivStatusa[$rezervacija['status']]) ?></p>
                    <h3><?= e($rezervacija['ime_kupca']) ?></h3>
                    <p><?= e($rezervacija['telefon']) ?></p>
                    <p><?= e($rezervacija['opis']) ?></p>
                    <p>Preuzimanje: <?= e(formatirajVrijeme($rezervacija['preuzimanje_od'])) ?> – <?= e(formatirajVrijeme($rezervacija['preuzimanje_do'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Moje kese</h2>
    <?php if (count($kese) === 0): ?>
        <p>Još nisi objavio nijednu kesu.</p>
    <?php else: ?>
        <div class="kartice">
            <?php foreach ($kese as $kesa): ?>
                <?php
                $zavrsetak = new DateTimeImmutable($kesa['preuzimanje_do']);
                $kolicina = (int) $kesa['kolicina'];
                if ($zavrsetak <= $sada) {
                    $stanje = 'Završena';
                } elseif ($kolicina === 0) {
                    $stanje = 'Rasprodata';
                } else {
                    $stanje = 'Aktivna, slobodno: ' . $kolicina;
                }
                ?>
                <article class="kartica">
                    <p class="status"><?= e($stanje) ?></p>
                    <h3><?= e($kesa['opis']) ?></h3>
                    <p>
                        <s><?= e(number_format((float) $kesa['cijena_prava'], 2, ',', '') . ' €') ?></s>
                        <strong><?= e(number_format((float) $kesa['cijena_popust'], 2, ',', '') . ' €') ?></strong>
                    </p>
                    <p>Preuzimanje: <?= e(formatirajVrijeme($kesa['preuzimanje_od'])) ?> – <?= e(formatirajVrijeme($kesa['preuzimanje_do'])) ?></p>
                    <p><a href="nova-kesa.php?kopija=<?= (int) $kesa['id'] ?>">Objavi ponovo</a></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<script src="../js/biznis.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
