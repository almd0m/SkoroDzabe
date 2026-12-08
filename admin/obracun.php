<?php
session_start();
require __DIR__ . '/../includes/db.php';

// Samo prijavljen admin vidi obračune.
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

require_once __DIR__ . '/../includes/mjeseci.php';

// "Označi kao plaćeno". Mijenjaju se samo status i datum uplate; ostale vrijednosti obračuna ostaju kakve su izdate.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPlacanja = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

    if ($idPlacanja === false) {
        $_SESSION['greskaAdmin'] = 'Nepoznat obračun.';
        header('Location: panel.php');
        exit;
    }

    // AND status = 'neplaceno': uplata se upisuje samo jednom, pa ponovno slanje forme ne mijenja datum uplate.
    $stmt = $conn->prepare("UPDATE obracuni SET status = 'placeno', placeno = NOW() WHERE id = ? AND status = 'neplaceno'");
    $stmt->bind_param('i', $idPlacanja);
    $stmt->execute();

    if ($stmt->affected_rows === 1) {
        $_SESSION['porukaAdmin'] = 'Obračun je označen kao plaćen.';
    } else {
        $_SESSION['greskaAdmin'] = 'Obračun je već plaćen ili ne postoji.';
    }

    header('Location: obracun.php?id=' . $idPlacanja);
    exit;
}

// Poruka i greška poslije preusmjerenja prikažu se samo jednom, pa se odmah brišu iz sesije.
$poruka = $_SESSION['porukaAdmin'] ?? '';
unset($_SESSION['porukaAdmin']);
$greska = $_SESSION['greskaAdmin'] ?? '';
unset($_SESSION['greskaAdmin']);

// Obračun sa podacima lokala kojem je izdat. Za id koji nije cijeli broj upit se ni ne radi.
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$obracun = null;
if ($id !== false) {
    $stmt = $conn->prepare(
        'SELECT o.id, o.biznis_id, o.mjesec, o.broj_kesa, o.promet, o.procenat, o.iznos,
                o.status, o.kreirano, o.placeno,
                b.naziv, b.adresa, b.grad, b.email
         FROM obracuni o
         JOIN biznisi b ON b.id = o.biznis_id
         WHERE o.id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $obracun = $stmt->get_result()->fetch_assoc();
}

function formatirajIznos($iznos)
{
    return number_format((float) $iznos, 2, ',', '') . ' €';
}

function formatirajDatum($vrijeme)
{
    return (new DateTimeImmutable($vrijeme))->format('d.m.Y.');
}

if ($obracun === null) {
    $naslovStranice = 'Obračun nije pronađen – SkoroDzabe';
} else {
    // Broj obračuna je jedinstven, jer lokal ima najviše jedan obračun po mjesecu.
    $brojObracuna = 'OP-' . $obracun['mjesec'] . '-' . $obracun['biznis_id'];
    // Pregledač ovaj naslov nudi kao ime fajla pri "Sačuvaj kao PDF".
    $naslovStranice = 'Obračun ' . $brojObracuna . ' – SkoroDzabe';

    // Stavke: svaka preuzeta rezervacija je jedna prodata kesa. Mjesec po preuzimanje_do,
    // isto pravilo kao pri pravljenju obračuna, pa se broj stavki slaže sa broj_kesa.
    $biznisId = (int) $obracun['biznis_id'];
    $stmt = $conn->prepare(
        "SELECT k.preuzimanje_do, k.opis, k.cijena_popust
         FROM rezervacije r
         JOIN kese k ON k.id = r.kesa_id
         WHERE k.biznis_id = ? AND r.status = 'preuzeto' AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') = ?
         ORDER BY k.preuzimanje_do, r.id"
    );
    $stmt->bind_param('is', $biznisId, $obracun['mjesec']);
    $stmt->execute();
    $rezultat = $stmt->get_result();
    $stavke = [];
    while ($red = $rezultat->fetch_assoc()) {
        $stavke[] = $red;
    }
}

$putanjaDoKorijena = '../';
$dodatniCss = 'admin.css';
$uloga = 'admin';
$aktivnaStranica = 'obracun';
require __DIR__ . '/../includes/header.php';
?>
<main class="sadrzaj adminStranica stranicaObracuna">
    <?php if ($obracun === null): ?>
        <a class="dugmeNazad" href="panel.php"><?= $ikonice['nazad'] ?>Nazad na panel</a>
        <h1>Obračun nije pronađen</h1>
        <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span>Obračun ne postoji.</span></p>
    <?php else: ?>
        <div class="samoEkran akcijeObracuna">
            <a class="dugme dugmeSporedno" href="panel.php?mjesec=<?= e($obracun['mjesec']) ?>"><?= $ikonice['nazad'] ?>Nazad na panel</a>
            <button type="button" id="dugmeStampa">Štampaj / sačuvaj kao PDF</button>
        </div>

        <?php if ($poruka !== ''): ?>
            <p class="poruka" role="status"><?= e($poruka) ?></p>
        <?php endif; ?>
        <?php if ($greska !== ''): ?>
            <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
        <?php endif; ?>

        <article class="obracun">
            <h1>Obračun provizije</h1>
            <dl class="podaciObracuna">
                <dt>Broj</dt>
                <dd><?= e($brojObracuna) ?></dd>
                <dt>Datum izdavanja</dt>
                <dd><?= e(formatirajDatum($obracun['kreirano'])) ?></dd>
                <dt>Period</dt>
                <dd><?= e(nazivMjeseca($obracun['mjesec'])) ?></dd>
            </dl>

            <div class="stranke">
                <div>
                    <h2>Izdavalac</h2>
                    <p>
                        <strong>SkoroDzabe</strong><br>
                        Podgorica
                    </p>
                </div>
                <div>
                    <h2>Primalac</h2>
                    <p>
                        <strong><?= e($obracun['naziv']) ?></strong><br>
                        <?= e($obracun['adresa']) ?><br>
                        <?= e($obracun['grad']) ?><br>
                        <?= e($obracun['email']) ?>
                    </p>
                </div>
            </div>

            <h2>Preuzete kese</h2>
            <div class="omotacTabele">
                <table class="tabelaStavki">
                    <thead>
                        <tr>
                            <th>Datum preuzimanja</th>
                            <th>Opis</th>
                            <th class="broj">Snižena cijena</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stavke as $stavka): ?>
                            <tr>
                                <td><?= e(formatirajDatum($stavka['preuzimanje_do'])) ?></td>
                                <td><?= e($stavka['opis']) ?></td>
                                <td class="broj"><?= e(formatirajIznos($stavka['cijena_popust'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Zbir je iz reda u tabeli obracuni: izdat obračun se ne računa ponovo. -->
            <dl class="zbirObracuna">
                <dt>Broj preuzetih kesa</dt>
                <dd><?= e($obracun['broj_kesa']) ?></dd>
                <dt>Promet</dt>
                <dd><?= e(formatirajIznos($obracun['promet'])) ?></dd>
                <dt>Procenat provizije</dt>
                <dd><?= e(number_format((float) $obracun['procenat'], 2, ',', '')) ?> %</dd>
                <dt class="zaUplatu">Iznos za uplatu</dt>
                <dd class="zaUplatu"><?= e(formatirajIznos($obracun['iznos'])) ?></dd>
            </dl>

            <p class="statusObracuna">
                Status:
                <?php if ($obracun['status'] === 'placeno'): ?>
                    <strong>Plaćeno</strong><?php if ($obracun['placeno'] !== null): ?>, uplata <?= e(formatirajDatum($obracun['placeno'])) ?><?php endif; ?>
                <?php else: ?>
                    <strong class="obracunneplaceno">Neplaćeno</strong>
                <?php endif; ?>
            </p>

            <?php if ($obracun['status'] === 'neplaceno'): ?>
                <form class="formaPlaceno" method="post" action="obracun.php">
                    <input type="hidden" name="id" value="<?= e($obracun['id']) ?>">
                    <button type="submit" class="dugmeSporedno">Označi kao plaćeno</button>
                </form>
            <?php endif; ?>

            <p class="sporedno">Ovo je obračun provizije platforme, a ne fiskalni račun.</p>
        </article>
    <?php endif; ?>
</main>
<?php if ($obracun !== null): ?>
    <script src="../js/obracun.js"></script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
