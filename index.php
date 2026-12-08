<?php
$naslovStranice = 'SkoroDzabe | Hljeb se ne baca';
$aktivnaStranica = 'pocetna';
require __DIR__ . '/includes/header.php';
?>

<main class="pocetna">
    <section class="izlog">
        <div class="sadrzaj izlogRaspored">
            <div class="izlogTekst">
                <div class="kiflicaIzloga namigni samoTelefon"><?= $kiflica ?></div>
                <h1 class="naslovPocetne" aria-label="Skoro džabe">
                    <span class="naslovSkoro">Skoro</span>
                    <span class="naslovDzabe">Džabe</span>
                </h1>
                <p>Hrana iz pekara, restorana i kafića pred zatvaranje, po nižoj cijeni. Rezerviši kesu, plati pri preuzimanju.</p>
                <div class="dugmadIzloga">
                    <a class="dugme dugmeVeliko" href="ponude.php">Pogledaj ponude<?= $ikonice['strelica'] ?></a>
                    <a class="dugme dugmeVeliko dugmeNaZutom" href="rezervacija.php">Imam kod rezervacije</a>
                </div>
            </div>
            <div class="izlogPrimjer">
                <div class="kiflicaIzloga namigni samoDesktop"><?= $kiflica ?></div>
                <aside class="racun" aria-label="Primjer sadržaja i cijene kese">
                    <h2>Pekara Centar</h2>
                    <p>Podgorica · Primjer kese</p>
                    <ul><li>2 bureka sa sirom</li><li>3 kifle</li><li>1 jogurt</li></ul>
                    <p class="cijena"><del>9,00 €</del> <strong>3,00 €</strong></p>
                </aside>
            </div>
        </div>
    </section>
    <div class="sadrzaj donjiDio">
        <section class="postupak">
            <h2>Kako radi?</h2>
            <ol>
                <li><span class="brojKoraka" aria-hidden="true">1</span><p><strong>Izaberi kesu.</strong> Pogledaj sadržaj, cijenu i vrijeme preuzimanja.</p></li>
                <li><span class="brojKoraka" aria-hidden="true">2</span><p><strong>Rezerviši.</strong> Upiši ime i broj telefona da dobiješ četvorocifreni kod.</p></li>
                <li><span class="brojKoraka" aria-hidden="true">3</span><p><strong>Preuzmi i plati.</strong> Pokaži kod u lokalu i plati na licu mjesta.</p></li>
            </ol>
        </section>
        <section class="partneri">
            <h2>Ostalo vam je hrane?</h2>
            <p>Objavite sadržaj kese i vrijeme preuzimanja. Kupci iz komšiluka mogu je rezervisati još danas.</p>
            <a class="dugme dugmeNaCrvenom" href="biznis/prijava.php">Prijava za lokale<?= $ikonice['strelica'] ?></a>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
