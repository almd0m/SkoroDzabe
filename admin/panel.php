<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Samo prijavljen admin vidi panel.
if (!isset($_SESSION['admin_id'])) {
    header('Location: prijava.php');
    exit;
}

$adminId = (int) $_SESSION['admin_id'];

// Admin iz sesije možda više ne postoji (npr. obrisan iz baze), pa ga odjavljujemo.
$stmt = $conn->prepare('SELECT id FROM admini WHERE id = ?');
$stmt->bind_param('i', $adminId);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc() === null) {
    header('Location: odjava.php');
    exit;
}

// Istekle rezervacije prvo postaju "nije_preuzeto", da se ne broje kao aktivne.
require_once __DIR__ . '/../includes/nedolasci.php';
require_once __DIR__ . '/../includes/mjeseci.php';

$sada = new DateTimeImmutable('now', new DateTimeZone('Europe/Podgorica'));
$tekuciMjesec = $sada->format('Y-m');

// Meni: tekući i 11 prethodnih mjeseci. Polazimo od prvog dana u mjesecu, jer bi
// "-1 month" od npr. 31. decembra dao 31. novembar, koji ne postoji, pa bi PHP skočio na 1. decembar.
$prviDan = new DateTimeImmutable('first day of this month', new DateTimeZone('Europe/Podgorica'));
$mjeseci = [];
for ($i = 0; $i < 12; $i++) {
    $vrijednost = $prviDan->modify('-' . $i . ' month')->format('Y-m');
    $mjeseci[$vrijednost] = nazivMjeseca($vrijednost);
}

// Prihvata se samo mjesec u formatu GGGG-MM koji postoji u meniju.
function jeIspravanMjesec($mjesec, $mjeseci)
{
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mjesec) === 1 && array_key_exists($mjesec, $mjeseci);
}

function formatirajIznos($iznos)
{
    return number_format((float) $iznos, 2, ',', '') . ' €';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcija = $_POST['akcija'] ?? '';

    // Poslije obrade admin se vraća na mjesec koji je gledao.
    $mjesecPovratak = trim($_POST['mjesec'] ?? '');
    if (!jeIspravanMjesec($mjesecPovratak, $mjeseci)) {
        $mjesecPovratak = $tekuciMjesec;
    }

    if ($akcija === 'procenat') {
        $biznisId = filter_var($_POST['biznisId'] ?? '', FILTER_VALIDATE_INT);
        $procenatTekst = trim($_POST['procenat'] ?? '');

        // Prva greška prekida provjeru.
        if ($biznisId === false) {
            $_SESSION['greskaAdmin'] = 'Nepoznat lokal.';
        } elseif (!is_numeric($procenatTekst) || (float) $procenatTekst < 0 || (float) $procenatTekst > 100) {
            $_SESSION['greskaAdmin'] = 'Procenat mora biti broj od 0 do 100.';
        } else {
            $stmt = $conn->prepare('SELECT naziv FROM biznisi WHERE id = ?');
            $stmt->bind_param('i', $biznisId);
            $stmt->execute();
            $lokal = $stmt->get_result()->fetch_assoc();

            if ($lokal === null) {
                $_SESSION['greskaAdmin'] = 'Lokal ne postoji.';
            } else {
                // Kolona čuva 2 decimale. Zaokružujemo ovdje, da baza i poruka pokažu isti broj.
                $procenat = round((float) $procenatTekst, 2);

                // Stari obračuni se ne mijenjaju, jer čuvaju svoj procenat. Novi važi za obračune koji se tek prave.
                $stmt = $conn->prepare('UPDATE biznisi SET provizija_procenat = ? WHERE id = ?');
                $stmt->bind_param('di', $procenat, $biznisId);
                $stmt->execute();

                $_SESSION['porukaAdmin'] = 'Procenat za ' . $lokal['naziv'] . ' je sada '
                    . number_format($procenat, 2, ',', '') . ' %.';
            }
        }
    } elseif ($akcija === 'obracuni') {
        $mjesecObracuna = trim($_POST['mjesec'] ?? '');

        // Mjeseci su tekst GGGG-MM, pa poređenje teksta daje isti redosljed kao kalendar.
        // Obračun se pravi tek za završen mjesec, jer bi inače ostao nepotpun, a drugi se ne može napraviti.
        if (!jeIspravanMjesec($mjesecObracuna, $mjeseci)) {
            $_SESSION['greskaAdmin'] = 'Nepoznat mjesec.';
        } elseif ($mjesecObracuna >= $tekuciMjesec) {
            $_SESSION['greskaAdmin'] = 'Obračun se pravi tek kad mjesec završi.';
        } else {
            // Jedan obračun po lokalu koji je tog mjeseca imao bar jednu preuzetu kesu.
            // UNIQUE (biznis_id, mjesec) + INSERT IGNORE: postojeći obračun se preskače, pa ponovni klik ne pravi duplikat.
            $stmt = $conn->prepare(
                "INSERT IGNORE INTO obracuni (biznis_id, mjesec, broj_kesa, promet, procenat, iznos)
                 SELECT b.id, ?, COUNT(*), SUM(k.cijena_popust), b.provizija_procenat,
                        ROUND(SUM(k.cijena_popust) * b.provizija_procenat / 100, 2)
                 FROM rezervacije r
                 JOIN kese k ON k.id = r.kesa_id
                 JOIN biznisi b ON b.id = k.biznis_id
                 WHERE r.status = 'preuzeto' AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') = ?
                 GROUP BY b.id, b.provizija_procenat"
            );
            $stmt->bind_param('ss', $mjesecObracuna, $mjesecObracuna);
            $stmt->execute();

            // Preskočeni duplikati se ne broje, pa je ovo broj novih obračuna.
            $novih = $stmt->affected_rows;
            $tekstPoruke = 'Napravljeno obračuna: ' . $novih . ' (' . nazivMjeseca($mjesecObracuna) . ').';
            if ($novih === 0) {
                $tekstPoruke .= ' Obračuni već postoje ili nema preuzetih kesa.';
            }
            $_SESSION['porukaAdmin'] = $tekstPoruke;
        }
    }

    // Preusmjerenje i poslije greške, da osvježavanje stranice ne pošalje formu ponovo.
    header('Location: panel.php?mjesec=' . $mjesecPovratak);
    exit;
}

// Poruka i greška poslije preusmjerenja prikažu se samo jednom, pa se odmah brišu iz sesije.
$poruka = $_SESSION['porukaAdmin'] ?? '';
unset($_SESSION['porukaAdmin']);
$greska = $_SESSION['greskaAdmin'] ?? '';
unset($_SESSION['greskaAdmin']);

$mjesec = trim($_GET['mjesec'] ?? '');
if (!jeIspravanMjesec($mjesec, $mjeseci)) {
    $mjesec = $tekuciMjesec;
}

$naziviTipova = ['pekara' => 'Pekara', 'restoran' => 'Restoran', 'kafic' => 'Kafić'];
$naziviStatusa = ['neplaceno' => 'Neplaćeno', 'placeno' => 'Plaćeno'];

// Upiti za jedan lokal pripremaju se jednom, a u petlji se mijenja samo id lokala.
// Kesa pripada mjesecu svog preuzimanje_do (PLAN.md, "Mjesec prodaje"), isto kao u obračunu.
$stmtKese = $conn->prepare(
    "SELECT COUNT(*) AS broj FROM kese
     WHERE biznis_id = ? AND DATE_FORMAT(preuzimanje_do, '%Y-%m') = ?"
);
$stmtPreuzeto = $conn->prepare(
    "SELECT COUNT(*) AS preuzeto, COALESCE(SUM(k.cijena_popust), 0) AS promet
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE k.biznis_id = ? AND r.status = 'preuzeto' AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') = ?"
);
$stmtObracun = $conn->prepare('SELECT id, iznos, status FROM obracuni WHERE biznis_id = ? AND mjesec = ?');

$redovi = [];
$ukupnoPromet = 0;
$ukupnoProvizija = 0;

// Prikazuju se svi lokali, i oni koji tog mjeseca nijesu ništa prodali.
$rezultat = $conn->query('SELECT id, naziv, tip, grad, provizija_procenat FROM biznisi ORDER BY naziv');
while ($lokal = $rezultat->fetch_assoc()) {
    $biznisId = (int) $lokal['id'];

    $stmtKese->bind_param('is', $biznisId, $mjesec);
    $stmtKese->execute();
    $objavljeno = (int) $stmtKese->get_result()->fetch_assoc()['broj'];

    $stmtPreuzeto->bind_param('is', $biznisId, $mjesec);
    $stmtPreuzeto->execute();
    $prodaja = $stmtPreuzeto->get_result()->fetch_assoc();
    $preuzeto = (int) $prodaja['preuzeto'];
    $promet = (float) $prodaja['promet'];

    $stmtObracun->bind_param('is', $biznisId, $mjesec);
    $stmtObracun->execute();
    $obracun = $stmtObracun->get_result()->fetch_assoc();

    // Kad obračun postoji, važi iznos iz njega, jer je izdat i ne računa se ponovo
    // (procenat lokala se u međuvremenu mogao promijeniti). Inače je provizija samo procjena.
    if ($obracun !== null) {
        $provizija = (float) $obracun['iznos'];
        $procjena = false;
    } else {
        $provizija = round($promet * (float) $lokal['provizija_procenat'] / 100, 2);
        // Lokal bez preuzetih kesa nikad ne dobija obračun, pa njegova nula nije procjena.
        $procjena = $preuzeto > 0;
    }

    $redovi[] = [
        'lokal' => $lokal,
        'objavljeno' => $objavljeno,
        'preuzeto' => $preuzeto,
        'promet' => $promet,
        'provizija' => $provizija,
        'procjena' => $procjena,
        'obracun' => $obracun,
    ];

    $ukupnoPromet += $promet;
    $ukupnoProvizija += $provizija;
}

// Za kartice iznad tabele: zbirovi iz istih redova, bez novih upita.
$ukupnoPreuzeto = 0;
$imaProcjene = false;
foreach ($redovi as $red) {
    $ukupnoPreuzeto += $red['preuzeto'];
    if ($red['procjena']) {
        $imaProcjene = true;
    }
}

$naslovStranice = 'Admin panel – SkoroDzabe';
$putanjaDoKorijena = '../';
$dodatniCss = 'admin.css';
$uloga = 'admin';
$aktivnaStranica = 'panel';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj adminStranica adminPanel">
    <?php if ($poruka !== ''): ?>
        <p class="poruka" role="status"><?= e($poruka) ?></p>
    <?php endif; ?>
    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
    <?php endif; ?>

    <div class="naslovPanela">
        <h1>Prodaja · <?= e(nazivMjeseca($mjesec)) ?></h1>
        <form class="izborMjeseca" method="get" action="panel.php">
            <div class="polje">
                <label for="mjesec">Mjesec</label>
                <select id="mjesec" name="mjesec">
                    <?php foreach ($mjeseci as $vrijednost => $tekst): ?>
                        <option value="<?= e($vrijednost) ?>"<?= $vrijednost === $mjesec ? ' selected' : '' ?>><?= e($tekst) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="dugmeSporedno">Prikaži</button>
        </form>
    </div>

    <div class="karticeAdmina">
        <div class="kartica">
            <p class="opisBrojke">Lokala</p>
            <p class="brojka"><?= e(count($redovi)) ?></p>
        </div>
        <div class="kartica">
            <p class="opisBrojke">Preuzeto kesa</p>
            <p class="brojka"><?= e($ukupnoPreuzeto) ?></p>
        </div>
        <div class="kartica">
            <p class="opisBrojke">Promet</p>
            <p class="brojka"><?= e(formatirajIznos($ukupnoPromet)) ?></p>
        </div>
        <div class="kartica karticaProvizije">
            <p class="opisBrojke">Provizija<?= $imaProcjene ? ' · procjena' : '' ?></p>
            <p class="brojka"><?= e(formatirajIznos($ukupnoProvizija)) ?></p>
        </div>
    </div>

    <div class="omotacTabele">
        <table class="tabelaLokala">
            <thead>
                <tr>
                    <th>Lokal</th>
                    <th>Procenat</th>
                    <th class="broj">Objava</th>
                    <th class="broj">Preuzeto</th>
                    <th class="broj">Promet</th>
                    <th class="broj">Provizija</th>
                    <th>Obračun</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($redovi as $red): ?>
                    <tr>
                        <td data-label="Lokal">
                            <strong><?= e($red['lokal']['naziv']) ?></strong>
                            <span class="sporedno"><?= e($red['lokal']['grad']) ?> · <?= e($naziviTipova[$red['lokal']['tip']]) ?></span>
                        </td>
                        <td data-label="Procenat">
                            <form class="formaProcenat" method="post" action="panel.php">
                                <input type="hidden" name="akcija" value="procenat">
                                <input type="hidden" name="biznisId" value="<?= e($red['lokal']['id']) ?>">
                                <input type="hidden" name="mjesec" value="<?= e($mjesec) ?>">
                                <input type="number" name="procenat" value="<?= e($red['lokal']['provizija_procenat']) ?>" step="0.01" min="0" max="100" inputmode="decimal" aria-label="Procenat za <?= e($red['lokal']['naziv']) ?>">
                                <span class="znakProcenta" aria-hidden="true">%</span>
                                <button type="submit" class="dugmeSporedno dugmeMalo">Sačuvaj</button>
                            </form>
                        </td>
                        <td class="broj" data-label="Objava"><?= e($red['objavljeno']) ?></td>
                        <td class="broj" data-label="Preuzeto"><?= e($red['preuzeto']) ?></td>
                        <td class="broj" data-label="Promet"><?= e(formatirajIznos($red['promet'])) ?></td>
                        <td class="broj" data-label="Provizija">
                            <strong><?= e(formatirajIznos($red['provizija'])) ?></strong>
                            <?php if ($red['procjena']): ?>
                                <span class="sporedno">procjena</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Obračun">
                            <?php if ($red['obracun'] !== null): ?>
                                <span class="oznakaObracuna obracun<?= e($red['obracun']['status']) ?>"><?= e($naziviStatusa[$red['obracun']['status']]) ?></span>
                                <a class="dugme dugmeSporedno dugmeMalo" href="obracun.php?id=<?= e($red['obracun']['id']) ?>">Otvori</a>
                            <?php else: ?>
                                <span class="sporedno">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Ukupno</td>
                    <td class="broj" data-label="Promet"><?= e(formatirajIznos($ukupnoPromet)) ?></td>
                    <td class="broj" data-label="Provizija"><?= e(formatirajIznos($ukupnoProvizija)) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="sporedno napomenaProcenta">Novi procenat važi za obračune koji se tek prave.</p>

    <?php if ($mjesec < $tekuciMjesec): ?>
        <form class="formaObracuni" method="post" action="panel.php">
            <input type="hidden" name="akcija" value="obracuni">
            <input type="hidden" name="mjesec" value="<?= e($mjesec) ?>">
            <p class="sporedno">Obračun dobija samo lokal sa bar jednom preuzetom kesom. Postojeći obračuni se ne mijenjaju.</p>
            <button type="submit" class="dugmeVeliko">Napravi obračune za <?= e(nazivMjeseca($mjesec)) ?></button>
        </form>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
