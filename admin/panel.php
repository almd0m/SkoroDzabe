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

// Poruka i greška poslije preusmjerenja prikažu se samo jednom, pa se odmah brišu iz sesije.
$poruka = $_SESSION['porukaAdmin'] ?? '';
unset($_SESSION['porukaAdmin']);
$greska = $_SESSION['greskaAdmin'] ?? '';
unset($_SESSION['greskaAdmin']);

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

// Prihvata se samo mjesec u formatu GGGG-MM koji postoji u meniju, inače tekući.
$mjesec = trim($_GET['mjesec'] ?? '');
if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mjesec) !== 1 || !array_key_exists($mjesec, $mjeseci)) {
    $mjesec = $tekuciMjesec;
}

function formatirajIznos($iznos)
{
    return number_format((float) $iznos, 2, ',', '') . ' €';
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

$naslovStranice = 'Admin panel – SkoroDzabe';
$putanjaDoKorijena = '../';
$dodatniCss = 'admin.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj adminStranica">
    <h1>Admin panel</h1>
    <p>
        <a class="dugme" href="novi-biznis.php">Otvori nalog novom lokalu</a>
        <a href="odjava.php">Odjava</a>
    </p>

    <?php if ($poruka !== ''): ?>
        <p class="poruka" role="status"><?= e($poruka) ?></p>
    <?php endif; ?>
    <?php if ($greska !== ''): ?>
        <p class="greska" role="alert"><?= e($greska) ?></p>
    <?php endif; ?>

    <form class="izborMjeseca" method="get" action="panel.php">
        <div class="polje">
            <label for="mjesec">Mjesec</label>
            <select id="mjesec" name="mjesec">
                <?php foreach ($mjeseci as $vrijednost => $tekst): ?>
                    <option value="<?= e($vrijednost) ?>"<?= $vrijednost === $mjesec ? ' selected' : '' ?>><?= e($tekst) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Prikaži</button>
    </form>

    <h2>Prodaja za <?= e(nazivMjeseca($mjesec)) ?></h2>

    <div class="omotacTabele">
        <table class="tabelaLokala">
            <thead>
                <tr>
                    <th>Lokal</th>
                    <th class="broj">Procenat</th>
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
                        <td>
                            <strong><?= e($red['lokal']['naziv']) ?></strong><br>
                            <span class="sporedno"><?= e($red['lokal']['grad']) ?> · <?= e($naziviTipova[$red['lokal']['tip']]) ?></span>
                        </td>
                        <td class="broj"><?= e(number_format((float) $red['lokal']['provizija_procenat'], 2, ',', '')) ?> %</td>
                        <td class="broj"><?= e($red['objavljeno']) ?></td>
                        <td class="broj"><?= e($red['preuzeto']) ?></td>
                        <td class="broj"><?= e(formatirajIznos($red['promet'])) ?></td>
                        <td class="broj">
                            <?= e(formatirajIznos($red['provizija'])) ?>
                            <?php if ($red['procjena']): ?>
                                <br><span class="sporedno">procjena</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($red['obracun'] !== null): ?>
                                <a href="obracun.php?id=<?= e($red['obracun']['id']) ?>">Otvori</a><br>
                                <span class="obracun<?= e($red['obracun']['status']) ?>"><?= e($naziviStatusa[$red['obracun']['status']]) ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Ukupno</td>
                    <td class="broj"><?= e(formatirajIznos($ukupnoPromet)) ?></td>
                    <td class="broj"><?= e(formatirajIznos($ukupnoProvizija)) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
