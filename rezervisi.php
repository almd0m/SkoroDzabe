<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/nedolasci.php';

// Prvih 15 minuta od objave kesu mogu rezervisati samo vjerni kupci.
const MINUTA_RANE_PONUDE = 15;
const PREUZIMANJA_ZA_VJERNOG_KUPCA = 6;
const MAKS_AKTIVNIH_REZERVACIJA = 2;

// Kupac se prepoznaje po telefonu, pa "067 111-222" i "+38267111222" moraju biti isti broj.
// Ostavljamo samo cifre i vodeći +, a lokalni broj (06...) prevodimo u +382 6...
function normalizujTelefon($telefon)
{
    $plus = str_starts_with($telefon, '+') ? '+' : '';
    $cifre = preg_replace('/[^0-9]/', '', $telefon);

    if ($plus === '' && str_starts_with($cifre, '0')) {
        return '+382' . substr($cifre, 1);
    }

    return $plus . $cifre;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kesaId = (int) ($_POST['kesaId'] ?? 0);
} else {
    $kesaId = (int) ($_GET['kesa'] ?? 0);
}

$stmt = $conn->prepare(
    'SELECT kese.id, kese.opis, kese.cijena_prava, kese.cijena_popust, kese.kolicina,
            kese.preuzimanje_od, kese.preuzimanje_do,
            kese.preuzimanje_do > NOW() AS aktivna,
            kese.kreirano > NOW() - INTERVAL ? MINUTE AS rana_ponuda,
            kese.kreirano + INTERVAL ? MINUTE AS rana_ponuda_do,
            biznisi.naziv, biznisi.adresa, biznisi.grad
     FROM kese
     JOIN biznisi ON biznisi.id = kese.biznis_id
     WHERE kese.id = ?'
);
$minuta = MINUTA_RANE_PONUDE;
$stmt->bind_param('iii', $minuta, $minuta, $kesaId);
$stmt->execute();
$kesa = $stmt->get_result()->fetch_assoc();

$greska = '';
$ime = '';
$telefonUnos = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kesa !== null) {
    $ime = trim($_POST['ime'] ?? '');
    $telefonUnos = trim($_POST['telefon'] ?? '');
    $telefon = normalizujTelefon($telefonUnos);

    // Iste provjere kao u js/rezervacija.js, jer se JS može zaobići.
    if (mb_strlen($ime) < 2 || mb_strlen($ime) > 60) {
        $greska = 'Ime mora imati između 2 i 60 znakova.';
    } elseif (preg_match('/^\+[0-9]{8,15}$/', $telefon) !== 1) {
        $greska = 'Broj telefona nije ispravan. Primjer: 067 123 456.';
    }

    // Blokada: 3 nedolaska u 30 dana zabranjuju rezervisanje na 7 dana (includes/nedolasci.php).
    if ($greska === '') {
        $stmt = $conn->prepare('SELECT preuzeto_zaredom, blokiran_do, blokiran_do > NOW() AS blokiran FROM kupci WHERE telefon = ?');
        $stmt->bind_param('s', $telefon);
        $stmt->execute();
        $kupac = $stmt->get_result()->fetch_assoc();

        if ($kupac !== null && (int) $kupac['blokiran'] === 1) {
            $blokiranDo = new DateTimeImmutable($kupac['blokiran_do'], new DateTimeZone('Europe/Podgorica'));
            $greska = 'Ovaj broj je blokiran zbog nedolazaka do ' . $blokiranDo->format('d.m.Y. H:i') . '.';
        }
    }

    // Ograničenje: jedan broj ne smije pokupiti cijelu ponudu.
    // Najviše 1 aktivna rezervacija za istu kesu i najviše 2 aktivne ukupno.
    // Aktivna je samo "rezervisano"; otkazane i istekle (nedolasci.php) se ne broje.
    if ($greska === '') {
        $stmt = $conn->prepare("SELECT COUNT(*) AS broj FROM rezervacije WHERE telefon = ? AND kesa_id = ? AND status = 'rezervisano'");
        $stmt->bind_param('si', $telefon, $kesaId);
        $stmt->execute();
        $naOvojKesi = (int) $stmt->get_result()->fetch_assoc()['broj'];

        if ($naOvojKesi > 0) {
            $greska = 'Već imaš aktivnu rezervaciju za ovu kesu. Kod možeš vidjeti na stranici Moja rezervacija.';
        }
    }

    if ($greska === '') {
        $stmt = $conn->prepare("SELECT COUNT(*) AS broj FROM rezervacije WHERE telefon = ? AND status = 'rezervisano'");
        $stmt->bind_param('s', $telefon);
        $stmt->execute();
        $aktivnih = (int) $stmt->get_result()->fetch_assoc()['broj'];

        if ($aktivnih >= MAKS_AKTIVNIH_REZERVACIJA) {
            $greska = 'Već imaš ' . MAKS_AKTIVNIH_REZERVACIJA . ' aktivne rezervacije. Preuzmi ili otkaži jednu prije nove.';
        }
    }

    // Rana ponuda: samo kupac sa 6+ preuzimanja zaredom.
    if ($greska === '' && (int) $kesa['rana_ponuda'] === 1) {
        $preuzetoZaredom = $kupac === null ? 0 : (int) $kupac['preuzeto_zaredom'];

        if ($preuzetoZaredom < PREUZIMANJA_ZA_VJERNOG_KUPCA) {
            $ranaPonudaDo = new DateTimeImmutable($kesa['rana_ponuda_do'], new DateTimeZone('Europe/Podgorica'));
            $greska = 'Ova kesa je do ' . $ranaPonudaDo->format('H:i') . ' rezervisana samo za vjerne kupce. Pokušaj ponovo poslije toga.';
        }
    }

    if ($greska === '') {
        // Red u kupci se pravi pri prvoj rezervaciji. Ako već postoji, ništa se ne mijenja.
        $stmt = $conn->prepare('INSERT IGNORE INTO kupci (telefon) VALUES (?)');
        $stmt->bind_param('s', $telefon);
        $stmt->execute();

        // Posljednja kesa: količina se smanjuje jednim upitom, pa dva kupca ne mogu uzeti istu kesu.
        // Ako je neko bio brži (ili je preuzimanje prošlo), nijedan red se ne mijenja.
        $stmt = $conn->prepare('UPDATE kese SET kolicina = kolicina - 1 WHERE id = ? AND kolicina > 0 AND preuzimanje_do > NOW()');
        $stmt->bind_param('i', $kesaId);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            // Kod mora biti jedinstven među aktivnim rezervacijama, jer ga biznis traži po kodu.
            $stmt = $conn->prepare("SELECT id FROM rezervacije WHERE kod = ? AND status = 'rezervisano'");
            do {
                $kod = (string) random_int(1000, 9999);
                $stmt->bind_param('s', $kod);
                $stmt->execute();
                $kodZauzet = $stmt->get_result()->num_rows > 0;
            } while ($kodZauzet);

            $stmt = $conn->prepare('INSERT INTO rezervacije (kesa_id, ime_kupca, telefon, kod) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('isss', $kesaId, $ime, $telefon, $kod);
            $stmt->execute();

            header('Location: rezervacija.php?kod=' . $kod . '&telefon=' . urlencode($telefon) . '&poruka=nova');
            exit;
        }

        $greska = 'Nažalost, ova kesa je upravo rasprodata.';
        $kesa['kolicina'] = 0;
    }
}

$naslovStranice = 'Rezervacija kese | SkoroDzabe';
$dodatniCss = 'rezervacija.css';
$aktivnaStranica = 'rezervisi';
require __DIR__ . '/includes/header.php';
?>

<main class="sadrzaj rezervacijaStranica">
    <a class="dugmeNazad samoDesktop" href="ponude.php"><?= $ikonice['nazad'] ?>Nazad na ponude</a>
    <h1>Rezervacija kese</h1>

    <?php if ($kesa === null): ?>
        <div class="kartica obavjestenje">
            <p>Tražena kesa ne postoji.</p>
            <a class="dugme dugmeSporedno" href="ponude.php">Nazad na ponude</a>
        </div>
    <?php else: ?>
        <?php
        $preuzimanjeOd = new DateTimeImmutable($kesa['preuzimanje_od'], new DateTimeZone('Europe/Podgorica'));
        $preuzimanjeDo = new DateTimeImmutable($kesa['preuzimanje_do'], new DateTimeZone('Europe/Podgorica'));
        // Isti dan: kraći zapis „08.12. · 16:23–18:23“. Preko ponoći ostaje puni oblik.
        if ($preuzimanjeOd->format('Y-m-d') === $preuzimanjeDo->format('Y-m-d')) {
            $vrijemePreuzimanja = $preuzimanjeOd->format('d.m.') . ' · ' . $preuzimanjeOd->format('H:i') . '–' . $preuzimanjeDo->format('H:i');
        } else {
            $vrijemePreuzimanja = $preuzimanjeOd->format('d.m.Y. H:i') . ' – ' . $preuzimanjeDo->format('H:i');
        }
        $cijenaPopust = number_format((float) $kesa['cijena_popust'], 2, ',', '') . ' €';
        ?>
        <div class="rezervacijaRaspored">
            <section class="kartica kesaRezervacije">
                <div class="kesaZaglavlje">
                    <div>
                        <h2><?= e($kesa['naziv']) ?></h2>
                        <p class="sporedno"><?= e($kesa['adresa']) ?>, <?= e($kesa['grad']) ?></p>
                    </div>
                    <p class="cijena">
                        <del><?= e(number_format((float) $kesa['cijena_prava'], 2, ',', '')) ?> €</del>
                        <strong><?= e($cijenaPopust) ?></strong>
                    </p>
                </div>
                <p class="sadrzajKese"><strong>U kesi:</strong> <?= e($kesa['opis']) ?></p>
                <div class="kesaCinjenice">
                    <div>
                        <p>Preuzimanje</p>
                        <p><?= e($vrijemePreuzimanja) ?></p>
                    </div>
                    <div>
                        <p>Slobodnih kesa</p>
                        <p><?= e((int) $kesa['kolicina']) ?></p>
                    </div>
                </div>
                <?php if ((int) $kesa['rana_ponuda'] === 1): ?>
                    <p class="napomenaRane"><strong>Rana ponuda:</strong> prvih <?= MINUTA_RANE_PONUDE ?> minuta od objave kesu mogu rezervisati samo vjerni kupci (<?= PREUZIMANJA_ZA_VJERNOG_KUPCA ?> preuzimanja zaredom).</p>
                <?php endif; ?>
            </section>

            <div class="stubacForme">
                <?php if ($greska !== ''): ?>
                    <p class="greska" role="alert"><?= $ikonice['uzvicnik'] ?><span><?= e($greska) ?></span></p>
                <?php endif; ?>

                <?php if ((int) $kesa['aktivna'] === 0 || (int) $kesa['kolicina'] === 0): ?>
                    <div class="kartica obavjestenje">
                        <p>Ova kesa više nije dostupna.</p>
                        <a class="dugme dugmeSporedno" href="ponude.php">Pogledaj druge ponude</a>
                    </div>
                <?php else: ?>
                    <form id="formaRezervacije" class="forma" method="post" action="rezervisi.php">
                        <input type="hidden" name="kesaId" value="<?= (int) $kesa['id'] ?>">
                        <div class="poljaKupca">
                            <div class="polje">
                                <label for="ime">Ime</label>
                                <input type="text" id="ime" name="ime" maxlength="60" autocomplete="given-name" value="<?= e($ime) ?>" required>
                            </div>
                            <div class="polje">
                                <label for="telefon">Broj telefona</label>
                                <input type="tel" id="telefon" name="telefon" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="067 123 456" aria-describedby="pomocTelefon" value="<?= e($telefonUnos) ?>" required>
                                <p class="pomocniTekst" id="pomocTelefon">Uz broj i kod pronalaziš rezervaciju.</p>
                            </div>
                        </div>
                        <ul class="pravilaRezervacije">
                            <li>Plaćanje je na licu mjesta.</li>
                            <li>Ako ne možeš doći, otkaži rezervaciju prije početka preuzimanja.</li>
                            <li>Tri nedolaska u 30 dana blokiraju broj na 7 dana.</li>
                        </ul>
                        <div class="dugmeLjepljivo">
                            <button type="submit" class="dugmeVeliko dugmeSaCijenom"><span>Rezerviši</span><span class="cijenaDugmeta"><?= e($cijenaPopust) ?></span></button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<script src="js/rezervacija.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
