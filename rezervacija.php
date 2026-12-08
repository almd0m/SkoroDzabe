<?php
require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nedolasci.php';

// Ista funkcija kao u rezervisi.php: kupac može upisati broj sa razmacima ili kao 06...
function normalizujTelefon($telefon)
{
    $plus = str_starts_with($telefon, '+') ? '+' : '';
    $cifre = preg_replace('/[^0-9]/', '', $telefon);

    if ($plus === '' && str_starts_with($cifre, '0')) {
        return '+382' . substr($cifre, 1);
    }

    return $plus . $cifre;
}

// Rezervacija se traži po kodu i telefonu zajedno, da niko ne može pogađati tuđe kodove.
function pronadjiRezervaciju($conn, $kod, $telefon)
{
    $stmt = $conn->prepare(
        'SELECT rezervacije.id, rezervacije.kesa_id, rezervacije.ime_kupca, rezervacije.kod, rezervacije.status,
                kese.opis, kese.cijena_prava, kese.cijena_popust, kese.preuzimanje_od, kese.preuzimanje_do,
                kese.preuzimanje_od > NOW() AS moze_otkazati,
                biznisi.naziv, biznisi.adresa, biznisi.grad
         FROM rezervacije
         JOIN kese ON kese.id = rezervacije.kesa_id
         JOIN biznisi ON biznisi.id = kese.biznis_id
         WHERE rezervacije.kod = ? AND rezervacije.telefon = ?
         ORDER BY rezervacije.kreirano DESC
         LIMIT 1'
    );
    $stmt->bind_param('ss', $kod, $telefon);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}

// Otkazivanje
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kod = trim($_POST['kod'] ?? '');
    $telefon = normalizujTelefon(trim($_POST['telefon'] ?? ''));
    $rezervacija = pronadjiRezervaciju($conn, $kod, $telefon);
    $poruka = 'nijeOtkazano';

    if ($rezervacija !== null) {
        // Otkazati se može samo rezervisana kesa i samo prije početka preuzimanja.
        // Uslov je u samom UPDATE-u, pa dva klika ne mogu dvaput vratiti kesu u ponudu.
        $stmt = $conn->prepare(
            "UPDATE rezervacije
             JOIN kese ON kese.id = rezervacije.kesa_id
             SET rezervacije.status = 'otkazano'
             WHERE rezervacije.id = ? AND rezervacije.status = 'rezervisano' AND kese.preuzimanje_od > NOW()"
        );
        $stmt->bind_param('i', $rezervacija['id']);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            // Kesa se vraća u ponudu.
            $stmt = $conn->prepare('UPDATE kese SET kolicina = kolicina + 1 WHERE id = ?');
            $stmt->bind_param('i', $rezervacija['kesa_id']);
            $stmt->execute();
            $poruka = 'otkazano';
        }
    }

    header('Location: rezervacija.php?kod=' . urlencode($kod) . '&telefon=' . urlencode($telefon) . '&poruka=' . $poruka);
    exit;
}

// Pretraga ne mijenja ništa u bazi, pa ide preko GET-a (link iz rezervisi.php vodi pravo ovdje).
$kod = trim($_GET['kod'] ?? '');
$telefonUnos = trim($_GET['telefon'] ?? '');
$poruka = $_GET['poruka'] ?? '';
$rezervacija = null;

if ($kod !== '' && $telefonUnos !== '') {
    $rezervacija = pronadjiRezervaciju($conn, $kod, normalizujTelefon($telefonUnos));
}

$naziviStatusa = [
    'rezervisano' => 'Rezervisano',
    'preuzeto' => 'Preuzeto',
    'otkazano' => 'Otkazano',
    'nije_preuzeto' => 'Nije preuzeto',
];

$naslovStranice = 'Moja rezervacija | SkoroDzabe';
$dodatniCss = 'rezervacija.css';
$aktivnaStranica = 'rezervacija';
require __DIR__ . '/includes/header.php';
?>

<main class="sadrzaj rezervacijaStranica">
    <h1<?= $rezervacija !== null ? ' class="samoCitac"' : '' ?>>Moja rezervacija</h1>

    <?php if ($poruka === 'nova' && $rezervacija !== null): ?>
        <?php /* Listić sa kodom je vidljiva potvrda; ova rečenica ostaje samo za čitač ekrana. */ ?>
        <p class="samoCitac" role="status"><strong>Rezervacija je uspjela. Tvoj kod je <?= e($rezervacija['kod']) ?>.</strong> Zapamti ga i pokaži u lokalu pri preuzimanju.</p>
    <?php elseif ($poruka === 'otkazano'): ?>
        <p class="poruka" role="status"><strong>Rezervacija je otkazana.</strong></p>
    <?php elseif ($poruka === 'nijeOtkazano'): ?>
        <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><strong>Otkazivanje nije moguće.</strong> Rezervacija se može otkazati samo prije početka preuzimanja.</span></p>
    <?php endif; ?>

    <?php if ($rezervacija !== null): ?>
        <?php
        $preuzimanjeOd = new DateTimeImmutable($rezervacija['preuzimanje_od'], new DateTimeZone('Europe/Podgorica'));
        $preuzimanjeDo = new DateTimeImmutable($rezervacija['preuzimanje_do'], new DateTimeZone('Europe/Podgorica'));
        // Isti dan: kraći zapis „08.12. · 16:23–18:23“. Preko ponoći ostaje puni oblik.
        if ($preuzimanjeOd->format('Y-m-d') === $preuzimanjeDo->format('Y-m-d')) {
            $vrijemePreuzimanja = $preuzimanjeOd->format('d.m.') . ' · ' . $preuzimanjeOd->format('H:i') . '–' . $preuzimanjeDo->format('H:i');
        } else {
            $vrijemePreuzimanja = $preuzimanjeOd->format('d.m.Y. H:i') . ' – ' . $preuzimanjeDo->format('H:i');
        }
        // Svaka cifra koda ide u svoju pločicu.
        $cifreKoda = str_split($rezervacija['kod']);
        $linkMape = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($rezervacija['adresa'] . ', ' . $rezervacija['grad'] . ', Crna Gora');
        ?>
        <div class="prikazRezervacije">
            <section class="listic status<?= e($rezervacija['status']) ?>">
                <div class="kiflicaListica namigni"><?= $kiflica ?></div>
                <?php if ($rezervacija['status'] === 'rezervisano'): ?>
                    <h2>Kesa je tvoja!</h2>
                    <p>Pokaži ovaj kod u lokalu pri preuzimanju.</p>
                <?php else: ?>
                    <h2>Kod rezervacije</h2>
                <?php endif; ?>
                <p class="kodPlocice" role="img" aria-label="Kod <?= e(implode(' ', $cifreKoda)) ?>">
                    <?php foreach ($cifreKoda as $cifra): ?>
                        <span><?= e($cifra) ?></span>
                    <?php endforeach; ?>
                </p>
                <p class="oznakaStatusa status<?= e($rezervacija['status']) ?>"><?= e($naziviStatusa[$rezervacija['status']]) ?> · <?= e($rezervacija['ime_kupca']) ?></p>
            </section>

            <div class="stubacRezervacije">
                <section class="kartica detaljiRezervacije">
                    <div class="kesaZaglavlje">
                        <div>
                            <h2><?= e($rezervacija['naziv']) ?></h2>
                            <p class="sporedno"><?= e($rezervacija['adresa']) ?>, <?= e($rezervacija['grad']) ?></p>
                        </div>
                        <p class="cijena">
                            <del><?= e(number_format((float) $rezervacija['cijena_prava'], 2, ',', '')) ?> €</del>
                            <strong><?= e(number_format((float) $rezervacija['cijena_popust'], 2, ',', '')) ?> €</strong>
                        </p>
                    </div>
                    <p class="sadrzajKese"><strong>U kesi:</strong> <?= e($rezervacija['opis']) ?></p>
                    <div class="preuzimanjeRed">
                        <span>Preuzimanje <strong><?= e($vrijemePreuzimanja) ?></strong></span>
                        <span class="sporedno">plaćaš u lokalu</span>
                    </div>
                    <a class="dugme dugmeSporedno" href="<?= e($linkMape) ?>" target="_blank" rel="noopener">Otvori u mapama ↗</a>

                    <?php if ($rezervacija['status'] === 'rezervisano' && (int) $rezervacija['moze_otkazati'] === 1): ?>
                        <form id="formaOtkazivanja" class="formaOtkazivanja" method="post" action="rezervacija.php">
                            <input type="hidden" name="kod" value="<?= e($rezervacija['kod']) ?>">
                            <input type="hidden" name="telefon" value="<?= e($telefonUnos) ?>">
                            <button type="submit" class="dugmeOtkazi"><?= $ikonice['iks'] ?>Otkaži rezervaciju</button>
                            <p class="sporedno">Moguće do početka preuzimanja (<?= e($preuzimanjeOd->format('H:i')) ?>). Kesa se vraća u ponudu.</p>
                        </form>
                    <?php elseif ($rezervacija['status'] === 'rezervisano'): ?>
                        <p class="sporedno napomenaOtkazivanja">Preuzimanje je počelo, pa se rezervacija više ne može otkazati.</p>
                    <?php endif; ?>
                </section>

                <details class="kartica drugaRezervacija">
                    <summary>Pronađi drugu rezervaciju</summary>
    <?php else: ?>
        <?php if ($kod !== '' || $telefonUnos !== ''): ?>
            <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><strong>Nije pronađena rezervacija sa tim kodom i brojem telefona.</strong></span></p>
        <?php endif; ?>

        <section class="kartica pretragaRezervacije">
            <h2>Pronađi rezervaciju</h2>
    <?php endif; ?>

            <form id="formaPretrage" class="forma" method="get" action="rezervacija.php">
                <div class="polje">
                    <label for="kod">Kod (4 cifre)</label>
                    <input type="text" id="kod" name="kod" maxlength="4" inputmode="numeric" autocomplete="off" value="<?= e($kod) ?>" required>
                </div>
                <div class="polje">
                    <label for="telefon">Broj telefona</label>
                    <input type="tel" id="telefon" name="telefon" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="067 123 456" value="<?= e($telefonUnos) ?>" required>
                </div>
                <button type="submit" class="dugmeVeliko">Prikaži</button>
            </form>

    <?php if ($rezervacija !== null): ?>
                </details>
            </div>
        </div>
    <?php else: ?>
        </section>
    <?php endif; ?>
</main>

<script src="js/rezervacija.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
