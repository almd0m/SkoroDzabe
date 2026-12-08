<?php
$naslovStranice = 'SkoroDzabe | Hljeb se ne baca';
$aktivnaStranica = 'pocetna';
require __DIR__ . '/includes/header.php';
?>

<main>
    <section class="izlog">
        <div class="sadrzaj izlogRaspored">
            <div>
                <h1>Hljeb se<br><em>ne baca.</em></h1>
                <p>Pred zatvaranje, dobra hrana iz lokalnih pekara, restorana i kafića dobija drugu priliku. Rezerviši svoju kesu po nižoj cijeni.</p>
                <a class="dugme" href="ponude.php">Pogledaj ponude &rarr;</a>
            </div>
            <aside class="racun" aria-label="Primjer sadržaja i cijene kese">
                <h2>Pekara Centar</h2>
                <p>Podgorica · Primjer kese</p>
                <ul><li>2 bureka sa sirom</li><li>3 kifle</li><li>1 jogurt</li></ul>
                <p class="cijena"><del>9,00 €</del> <strong>3,00 €</strong></p>
            </aside>
        </div>
    </section>
    <div class="sadrzaj donjiDio">
        <section class="postupak">
            <h2>Kako radi?</h2>
            <ol>
                <li><strong>Izaberi kesu.</strong> Pogledaj sadržaj, cijenu i vrijeme preuzimanja.</li>
                <li><strong>Rezerviši.</strong> Upiši ime i broj telefona da dobiješ četvorocifreni kod.</li>
                <li><strong>Preuzmi i plati.</strong> Pokaži kod u lokalu i plati na licu mjesta.</li>
            </ol>
        </section>
        <section class="partneri">
            <h2>Ostalo vam je hrane?</h2>
            <p>Objavite sadržaj kese i vrijeme preuzimanja. Kupci iz komšiluka mogu je rezervisati još danas.</p>
            <a href="biznis/prijava.php">Prijava za biznise &rarr;</a>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>