<?php
require __DIR__ . '/includes/db.php';

// Prvo obradimo nedolaske, da kupac koji je upravo blokiran ne vidi staro stanje.
require __DIR__ . '/includes/nedolasci.php';

// U listi su samo kese koje se još mogu preuzeti i kojih ima na stanju.
$rezultat = $conn->query(
    'SELECT kese.id, kese.opis, kese.cijena_prava, kese.cijena_popust, kese.kolicina,
            kese.preuzimanje_od, kese.preuzimanje_do, kese.kreirano,
            biznisi.naziv, biznisi.tip, biznisi.adresa, biznisi.grad
     FROM kese
     JOIN biznisi ON biznisi.id = kese.biznis_id
     WHERE kese.preuzimanje_do > NOW() AND kese.kolicina > 0
     ORDER BY kese.preuzimanje_do'
);

$kese = [];
foreach ($rezultat as $red) {
    // Vremena sa oznakom zone (+01:00), da ih JS u pregledaču tačno pročita.
    $preuzimanjeOd = new DateTimeImmutable($red['preuzimanje_od']);
    $preuzimanjeDo = new DateTimeImmutable($red['preuzimanje_do']);
    $kreirano = new DateTimeImmutable($red['kreirano']);

    $kese[] = [
        'id' => (int) $red['id'],
        'opis' => $red['opis'],
        'cijenaPrava' => (float) $red['cijena_prava'],
        'cijenaPopust' => (float) $red['cijena_popust'],
        'kolicina' => (int) $red['kolicina'],
        'preuzimanjeOd' => $preuzimanjeOd->format('c'),
        'preuzimanjeDo' => $preuzimanjeDo->format('c'),
        'kreirano' => $kreirano->format('c'),
        'naziv' => $red['naziv'],
        'tip' => $red['tip'],
        'adresa' => $red['adresa'],
        'grad' => $red['grad'],
    ];
}

// Broj kesa uz naslov, sa pravim oblikom riječi: 1 kesa, 2–4 kese, 5 kesa, 22 kese.
$brojKesa = count($kese);
$posljednjaCifra = $brojKesa % 10;
$posljednjeDvijeCifre = $brojKesa % 100;
$rijecKesa = 'kesa';
if ($posljednjaCifra >= 2 && $posljednjaCifra <= 4 && ($posljednjeDvijeCifre < 12 || $posljednjeDvijeCifre > 14)) {
    $rijecKesa = 'kese';
}

$naslovStranice = 'Ponude | SkoroDzabe';
$dodatniCss = 'ponude.css';
$aktivnaStranica = 'ponude';
require __DIR__ . '/includes/header.php';
?>
<main class="sadrzaj ponudeStranica">
    <div class="naslovPonuda">
        <div>
            <h1>Ponude danas</h1>
            <p>Kese koje lokali danas nude po sniženoj cijeni. Rezerviši i pokupi u navedeno vrijeme.</p>
        </div>
        <p class="brojKesa"><?= e($brojKesa) ?> <?= e($rijecKesa) ?></p>
    </div>

    <div class="alatiPonuda">
        <div class="poljePretrage">
            <label class="samoCitac" for="pretraga">Pretraga</label>
            <?= $ikonice['pretraga'] ?>
            <input type="search" id="pretraga" placeholder="Lokal ili sadržaj kese, npr. burek">
        </div>
        <label class="samoCitac" for="filterGrad">Grad</label>
        <select id="filterGrad">
            <option value="">Svi gradovi</option>
        </select>
        <label class="samoCitac" for="sortiranje">Sortiranje</label>
        <select id="sortiranje">
            <option value="vrijeme">Najskorije preuzimanje</option>
            <option value="cijenaRastuce">Cijena: od najniže</option>
            <option value="cijenaOpadajuce">Cijena: od najviše</option>
        </select>
    </div>

    <div id="listaKesa" class="kartice"></div>
</main>

<script>
    const kese = <?= json_encode($kese, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
</script>
<script src="js/ponude.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
