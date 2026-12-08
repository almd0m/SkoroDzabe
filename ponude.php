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

$naslovStranice = 'Ponude | SkoroDzabe';
$dodatniCss = 'ponude.css';
$aktivnaStranica = 'ponude';
require __DIR__ . '/includes/header.php';
?>
<main class="sadrzaj ponudeStranica">
    <h1>Ponude</h1>
    <p>Kese koje lokali danas nude po sniženoj cijeni. Rezerviši i pokupi u navedeno vrijeme.</p>

    <div class="alatiPonuda">
        <div class="polje">
            <label for="pretraga">Pretraga</label>
            <input type="text" id="pretraga" placeholder="Lokal ili sadržaj kese">
        </div>
        <div class="polje">
            <label for="filterGrad">Grad</label>
            <select id="filterGrad">
                <option value="">Svi gradovi</option>
            </select>
        </div>
        <div class="polje">
            <label for="sortiranje">Sortiranje</label>
            <select id="sortiranje">
                <option value="vrijeme">Najskorije preuzimanje</option>
                <option value="cijenaRastuce">Cijena: od najniže</option>
                <option value="cijenaOpadajuce">Cijena: od najviše</option>
            </select>
        </div>
    </div>

    <div id="listaKesa" class="kartice"></div>
</main>

<script>
    const kese = <?= json_encode($kese, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
</script>
<script src="js/ponude.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
