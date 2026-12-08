<?php
require __DIR__ . '/includes/db.php';

// Spaseni obrok je svaka preuzeta kesa; ušteda je razlika između prave i snižene cijene te kese.
$rezultat = $conn->query(
    "SELECT COUNT(*) AS spaseno,
            COALESCE(SUM(k.cijena_prava - k.cijena_popust), 0) AS usteda
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE r.status = 'preuzeto'"
);
$statistika = $rezultat->fetch_assoc();

// Lokal učestvuje kad objavi bar jednu kesu; sama registracija se ne računa.
$rezultat = $conn->query('SELECT COUNT(DISTINCT biznis_id) AS lokala FROM kese');
$brojLokala = $rezultat->fetch_assoc()['lokala'];

$spasenoObroka = (int) $statistika['spaseno'];
$usteda = number_format((float) $statistika['usteda'], 2, ',', '') . ' €';

$naslovStranice = 'Statistika | SkoroDzabe';
$dodatniCss = 'statistika.css';
$aktivnaStranica = 'statistika';
require __DIR__ . '/includes/header.php';
?>

<main class="statistika">
    <section class="izlogStatistike">
        <div class="sadrzaj">
            <h1>Šta smo zajedno spasili</h1>
            <p class="statistikaUvod">Svaka preuzeta kesa je obrok koji nije završio u smeću.</p>
        </div>
    </section>

    <div class="sadrzaj karticeStatistike">
        <div class="kartica">
            <p class="brojka"><?= e($spasenoObroka) ?></p>
            <p class="opisBrojke">spaseno obroka</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e($usteda) ?></p>
            <p class="opisBrojke">ušteđeno kupcima</p>
        </div>
        <div class="kartica">
            <p class="brojka"><?= e($brojLokala) ?></p>
            <p class="opisBrojke">lokala učestvuje</p>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
