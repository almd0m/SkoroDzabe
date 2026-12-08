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

// Vrijeme preuzimanja za prikaz: isti dan kraće („08.12. · 15:23–17:23“), preko ponoći puni oblik.
function formatirajPeriod($od, $do)
{
    $pocetak = new DateTimeImmutable($od);
    $kraj = new DateTimeImmutable($do);

    if ($pocetak->format('Y-m-d') === $kraj->format('Y-m-d')) {
        return $pocetak->format('d.m.') . ' · ' . $pocetak->format('H:i') . '–' . $kraj->format('H:i');
    }

    return formatirajVrijeme($od) . ' – ' . formatirajVrijeme($do);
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

// Za prikaz: rezervacije koje čekaju idu na vrh, a ostale u sklopljeni dio sa kratkim zbirom po statusu.
$cekajuPreuzimanje = [];
$ranijeRezervacije = [];
$brojPoStatusu = ['preuzeto' => 0, 'nije_preuzeto' => 0, 'otkazano' => 0];
foreach ($rezervacije as $rezervacija) {
    if ($rezervacija['status'] === 'rezervisano') {
        $cekajuPreuzimanje[] = $rezervacija;
    } else {
        $ranijeRezervacije[] = $rezervacija;
        $brojPoStatusu[$rezervacija['status']]++;
    }
}

$dijeloviZbira = [];
$naziviUZbiru = ['preuzeto' => 'preuzeto', 'nije_preuzeto' => 'nije preuzeto', 'otkazano' => 'otkazano'];
foreach ($naziviUZbiru as $status => $tekst) {
    if ($brojPoStatusu[$status] > 0) {
        $dijeloviZbira[] = $tekst . ' ' . $brojPoStatusu[$status];
    }
}

$naslovStranice = 'Panel – ' . $biznis['naziv'];
$putanjaDoKorijena = '../';
$dodatniCss = 'biznis.css';
$uloga = 'biznis';
$aktivnaStranica = 'panel';
$nazivLokala = $biznis['naziv'];
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj panelLokala">
    <aside class="lijeviStubac">
        <?php if ($poruka !== ''): ?>
            <p class="poruka" role="status"><?= e($poruka) ?></p>
        <?php endif; ?>

        <section class="potvrdaPreuzimanja">
            <h1>Potvrda preuzimanja</h1>
            <p>Kupac ti pokaže kod od 4 cifre. Upiši ga da potvrdiš preuzimanje.</p>

            <?php if ($greska !== ''): ?>
                <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
            <?php endif; ?>

            <form id="formaKod" class="formaKod" method="post" action="panel.php" novalidate>
                <label for="kod">Kod kupca</label>
                <input type="text" id="kod" name="kod" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="0000">
                <button type="submit">Potvrdi <span class="samoDesktop">preuzimanje</span></button>
            </form>

            <?php if (count($viseRezervacija) > 0): ?>
                <?php foreach ($viseRezervacija as $izbor): ?>
                    <form class="formaIzbor" method="post" action="panel.php">
                        <input type="hidden" name="kod" value="<?= e($kod) ?>">
                        <input type="hidden" name="rezervacijaId" value="<?= (int) $izbor['id'] ?>">
                        <button type="submit" class="dugmeSporedno">Potvrdi: <?= e($izbor['ime_kupca']) ?> (<?= e($izbor['telefon']) ?>)</button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <a class="dugme dugmeVeliko dugmeTamno samoDesktop" href="nova-kesa.php"><?= $ikonice['plus'] ?>Objavi novu kesu</a>
    </aside>

    <div class="desniStubac">
        <section class="dioPanela">
            <h2>Čeka preuzimanje <span class="brojUNaslovu">(<?= count($cekajuPreuzimanje) ?>)</span></h2>
            <?php if (count($rezervacije) === 0): ?>
                <p class="sporedno">Još nema rezervacija.</p>
            <?php elseif (count($cekajuPreuzimanje) === 0): ?>
                <p class="sporedno">Trenutno niko ne čeka preuzimanje.</p>
            <?php else: ?>
                <?php foreach ($cekajuPreuzimanje as $rezervacija): ?>
                    <article class="kartica karticaRezervacije karticaCeka">
                        <div>
                            <p class="status statusrezervisano"><?= e($nazivStatusa[$rezervacija['status']]) ?></p>
                            <h3><?= e($rezervacija['ime_kupca']) ?> <span class="telefonKupca"><?= e($rezervacija['telefon']) ?></span></h3>
                            <p><?= e($rezervacija['opis']) ?></p>
                        </div>
                        <p class="vrijemeRezervacije">Preuzimanje <strong><?= e(formatirajPeriod($rezervacija['preuzimanje_od'], $rezervacija['preuzimanje_do'])) ?></strong></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (count($ranijeRezervacije) > 0): ?>
                <details class="kartica ranijeRezervacije">
                    <summary>
                        <span>Ranije rezervacije (<?= count($ranijeRezervacije) ?>)</span>
                        <span class="sporedno"><?= e(implode(' · ', $dijeloviZbira)) ?></span>
                    </summary>
                    <div class="listaRanijih">
                        <?php foreach ($ranijeRezervacije as $rezervacija): ?>
                            <article class="karticaRezervacije">
                                <div>
                                    <p class="status status<?= e($rezervacija['status']) ?>"><?= e($nazivStatusa[$rezervacija['status']]) ?></p>
                                    <h3><?= e($rezervacija['ime_kupca']) ?> <span class="telefonKupca"><?= e($rezervacija['telefon']) ?></span></h3>
                                    <p><?= e($rezervacija['opis']) ?></p>
                                </div>
                                <p class="vrijemeRezervacije">Preuzimanje <strong><?= e(formatirajPeriod($rezervacija['preuzimanje_od'], $rezervacija['preuzimanje_do'])) ?></strong></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>
        </section>

        <section class="dioPanela">
            <div class="naslovSaDugmetom">
                <h2>Moje kese</h2>
                <a class="dugme dugmeMalo" href="nova-kesa.php"><?= $ikonice['plus'] ?>Nova kesa</a>
            </div>
            <?php if (count($kese) === 0): ?>
                <p class="sporedno">Još nisi objavio nijednu kesu.</p>
            <?php else: ?>
                <div class="mojeKese">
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
                        // Aktivna kesa ima žutu oznaku, a rasprodata i završena sivu.
                        $klasaStanja = str_starts_with($stanje, 'Aktivna') ? 'stanjeAktivna' : 'stanjeGotova';
                        ?>
                        <article class="kartica karticaKese">
                            <p class="status <?= $klasaStanja ?>"><?= e($stanje) ?></p>
                            <h3><?= e($kesa['opis']) ?></h3>
                            <p class="cijeneKese">
                                <s><?= e(number_format((float) $kesa['cijena_prava'], 2, ',', '') . ' €') ?></s>
                                <strong><?= e(number_format((float) $kesa['cijena_popust'], 2, ',', '') . ' €') ?></strong>
                            </p>
                            <p class="sporedno">Preuzimanje <span><?= e(formatirajPeriod($kesa['preuzimanje_od'], $kesa['preuzimanje_do'])) ?></span></p>
                            <a class="dugme dugmeSporedno dugmeMalo" href="nova-kesa.php?kopija=<?= (int) $kesa['id'] ?>">Objavi ponovo</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<script src="../js/biznis.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
