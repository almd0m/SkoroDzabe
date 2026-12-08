<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Zaštita: statistiku vidi samo prijavljen lokal, i to samo svoju.
if (!isset($_SESSION['biznis_id'])) {
    header('Location: prijava.php');
    exit;
}

// Istekle rezervacije prvo postaju "nije_preuzeto", da se nedolasci tačno izbroje.
require_once __DIR__ . '/../includes/nedolasci.php';
require_once __DIR__ . '/../includes/mjeseci.php';

$biznisId = (int) $_SESSION['biznis_id'];

$stmt = $conn->prepare('SELECT naziv, provizija_procenat FROM biznisi WHERE id = ?');
$stmt->bind_param('i', $biznisId);
$stmt->execute();
$biznis = $stmt->get_result()->fetch_assoc();

// Sesija postoji, a lokal ne (npr. baza je ponovo uvezena): odjavi ga.
if ($biznis === null) {
    header('Location: odjava.php');
    exit;
}

function formatirajIznos($iznos)
{
    return number_format((float) $iznos, 2, ',', '') . ' €';
}

// Period: ovaj mjesec, prošli mjesec ili ukupno. Nepoznata vrijednost znači ovaj mjesec.
$period = trim($_GET['period'] ?? '');
if ($period !== 'prosli' && $period !== 'ukupno') {
    $period = 'ovaj';
}

// Polazimo od prvog dana u mjesecu, jer bi "-1 month" od 31. dana mogao preskočiti mjesec.
$prviDan = new DateTimeImmutable('first day of this month', new DateTimeZone('Europe/Podgorica'));
$ovajMjesec = $prviDan->format('Y-m');
$prosliMjesec = $prviDan->modify('-1 month')->format('Y-m');

// Kesa pripada mjesecu svog preuzimanje_do (PLAN.md, "Mjesec prodaje"), kao u admin panelu.
// Uslov je BETWEEN, pa isti upiti rade za sva tri perioda: za jedan mjesec su obje granice iste.
if ($period === 'prosli') {
    $mjesecOd = $prosliMjesec;
    $mjesecDo = $prosliMjesec;
    $nazivPerioda = nazivMjeseca($prosliMjesec);
} elseif ($period === 'ukupno') {
    $mjesecOd = '0000-01';
    $mjesecDo = '9999-12';
    $nazivPerioda = 'od početka';
} else {
    $mjesecOd = $ovajMjesec;
    $mjesecDo = $ovajMjesec;
    $nazivPerioda = nazivMjeseca($ovajMjesec);
}

// Broj rezervacija po statusu, za kese ovog lokala u periodu.
$stmt = $conn->prepare(
    "SELECT r.status, COUNT(*) AS broj
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE k.biznis_id = ? AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') BETWEEN ? AND ?
     GROUP BY r.status"
);
$stmt->bind_param('iss', $biznisId, $mjesecOd, $mjesecDo);
$stmt->execute();
$rezultat = $stmt->get_result();

// Status koji se u periodu nije desio ostaje 0.
$brojPoStatusu = ['rezervisano' => 0, 'preuzeto' => 0, 'otkazano' => 0, 'nije_preuzeto' => 0];
while ($red = $rezultat->fetch_assoc()) {
    $brojPoStatusu[$red['status']] = (int) $red['broj'];
}

$preuzeto = $brojPoStatusu['preuzeto'];
$nedolasci = $brojPoStatusu['nije_preuzeto'];
$otkazano = $brojPoStatusu['otkazano'];

// Novac se računa samo za preuzete kese: lokal je naplatio sniženu cijenu,
// a kupac je uštedio razliku do prave cijene.
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(k.cijena_popust), 0) AS prihod,
            COALESCE(SUM(k.cijena_prava - k.cijena_popust), 0) AS usteda
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE k.biznis_id = ? AND r.status = 'preuzeto' AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') BETWEEN ? AND ?"
);
$stmt->bind_param('iss', $biznisId, $mjesecOd, $mjesecDo);
$stmt->execute();
$novac = $stmt->get_result()->fetch_assoc();
$prihod = (float) $novac['prihod'];
$usteda = (float) $novac['usteda'];

// Procenat preuzimanja gleda samo kupce koji su trebali doći; otkazane se ne računaju.
$imenilac = $preuzeto + $nedolasci;
if ($imenilac === 0) {
    $procenatPreuzimanja = '—';
} else {
    $procenatPreuzimanja = (int) round($preuzeto / $imenilac * 100) . ' %';
}

// Neprodato: kese koje su ostale slobodne kad je preuzimanje završilo.
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(k.kolicina), 0) AS neprodato
     FROM kese k
     WHERE k.biznis_id = ? AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') BETWEEN ? AND ? AND k.preuzimanje_do < NOW()"
);
$stmt->bind_param('iss', $biznisId, $mjesecOd, $mjesecDo);
$stmt->execute();
$neprodato = (int) $stmt->get_result()->fetch_assoc()['neprodato'];

// Svi obračuni ovog lokala, najnoviji prvi. Lokal ih vidi ovdje, a ne na admin stranici obracun.php.
$stmt = $conn->prepare(
    'SELECT mjesec, broj_kesa, promet, procenat, iznos, status
     FROM obracuni WHERE biznis_id = ? ORDER BY mjesec DESC'
);
$stmt->bind_param('i', $biznisId);
$stmt->execute();
$rezultat = $stmt->get_result();
$obracuni = [];
$ukupnoObracunato = 0;
$ukupnoPlaceno = 0;
while ($red = $rezultat->fetch_assoc()) {
    $obracuni[] = $red;
    $ukupnoObracunato += (float) $red['iznos'];
    if ($red['status'] === 'placeno') {
        $ukupnoPlaceno += (float) $red['iznos'];
    }
}

$naziviStatusa = ['neplaceno' => 'Neplaćeno', 'placeno' => 'Plaćeno'];

// Provizija: za mjesec koji već ima obračun važi iznos iz obračuna, jer se izdat obračun ne računa ponovo.
// Bez obračuna je samo procjena po trenutnom procentu lokala.
if ($period === 'ukupno') {
    $provizija = $ukupnoObracunato;
    $napomenaProvizije = 'zbir svih obračuna, plaćeno ' . formatirajIznos($ukupnoPlaceno);
} else {
    $obracunMjeseca = null;
    foreach ($obracuni as $obracun) {
        if ($obracun['mjesec'] === $mjesecOd) {
            $obracunMjeseca = $obracun;
        }
    }

    if ($obracunMjeseca !== null) {
        $provizija = (float) $obracunMjeseca['iznos'];
        $napomenaProvizije = 'obračun: ' . $naziviStatusa[$obracunMjeseca['status']];
    } else {
        $provizija = round($prihod * (float) $biznis['provizija_procenat'] / 100, 2);
        // Lokal bez preuzetih kesa ne dobija obračun, pa njegova nula nije procjena.
        if ($preuzeto > 0) {
            $napomenaProvizije = 'procjena, obračun se pravi poslije kraja mjeseca';
        } else {
            $napomenaProvizije = 'nema preuzetih kesa';
        }
    }
}

$naziviPerioda = ['ovaj' => 'Ovaj mjesec', 'prosli' => 'Prošli mjesec', 'ukupno' => 'Ukupno'];

$naslovStranice = 'Statistika – ' . $biznis['naziv'];
$putanjaDoKorijena = '../';
$dodatniCss = 'statistika-biznis.css';
$uloga = 'biznis';
$aktivnaStranica = 'statistika';
$nazivLokala = $biznis['naziv'];
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj statistikaBiznisa">
    <a class="dugmeNazad" href="panel.php"><?= $ikonice['nazad'] ?>Nazad na panel</a>
    <h1>Statistika: <?= e($biznis['naziv']) ?></h1>

    <nav class="izborPerioda" aria-label="Period">
        <?php foreach ($naziviPerioda as $vrijednost => $tekst): ?>
            <?php if ($vrijednost === $period): ?>
                <a href="statistika.php?period=<?= e($vrijednost) ?>" aria-current="page"><?= e($tekst) ?></a>
            <?php else: ?>
                <a href="statistika.php?period=<?= e($vrijednost) ?>"><?= e($tekst) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <h2>Period: <?= e($nazivPerioda) ?></h2>

    <div class="karticeBrojki">
        <div class="kartica">
            <p class="brojka"><?= e($preuzeto) ?></p>
            <p class="opisBrojke">preuzetih kesa (spaseni obroci)</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e(formatirajIznos($prihod)) ?></p>
            <p class="opisBrojke">prihod lokala</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e(formatirajIznos($usteda)) ?></p>
            <p class="opisBrojke">ušteda kupcima</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e($nedolasci) ?></p>
            <p class="opisBrojke">nedolazaka</p>
            <p class="napomena">otkazano: <?= e($otkazano) ?></p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e($procenatPreuzimanja) ?></p>
            <p class="opisBrojke">procenat preuzimanja</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e($neprodato) ?></p>
            <p class="opisBrojke">neprodatih kesa</p>
        </div>
        <div class="kartica karticaProvizije">
            <p class="brojka"><?= e(formatirajIznos($provizija)) ?></p>
            <p class="opisBrojke">provizija platforme</p>
            <p class="napomena"><?= e($napomenaProvizije) ?></p>
        </div>
    </div>

    <h2>Moji obračuni</h2>
    <?php if (count($obracuni) === 0): ?>
        <p class="sporedno">Još nema obračuna. Obračun se pravi poslije kraja mjeseca u kojem je bar jedna kesa preuzeta.</p>
    <?php else: ?>
        <div class="omotacTabele">
            <table class="tabelaObracuna">
                <thead>
                    <tr>
                        <th>Mjesec</th>
                        <th class="broj">Kesa</th>
                        <th class="broj">Promet</th>
                        <th class="broj">Procenat</th>
                        <th class="broj">Iznos</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($obracuni as $obracun): ?>
                        <tr>
                            <td><?= e(nazivMjeseca($obracun['mjesec'])) ?></td>
                            <td class="broj"><?= e($obracun['broj_kesa']) ?></td>
                            <td class="broj"><?= e(formatirajIznos($obracun['promet'])) ?></td>
                            <td class="broj"><?= e(number_format((float) $obracun['procenat'], 2, ',', '') . ' %') ?></td>
                            <td class="broj"><?= e(formatirajIznos($obracun['iznos'])) ?></td>
                            <td class="obracun<?= e($obracun['status']) ?>"><?= e($naziviStatusa[$obracun['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
