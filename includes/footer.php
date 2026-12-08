<footer class="podnozje">
    <div class="sadrzaj podnozjeRed">
        <div class="podnozjeZnak"><?= $kiflica ?><span>SkoroDžabe</span></div>
        <p class="slogan">Skoro džabe, skroz ukusno.</p>
    </div>
</footer>
<?php if ($imaDonjuTraku && $uloga === 'biznis'): ?>
<nav class="donjaTraka" aria-label="Navigacija lokala">
    <a href="<?= $putanjaDoKorijena ?>biznis/panel.php"<?= oznakaTrenutne('panel', $aktivnaStranica) ?>><?= $ikonice['panel'] ?>Panel</a>
    <a href="<?= $putanjaDoKorijena ?>biznis/nova-kesa.php"<?= oznakaTrenutne('novaKesa', $aktivnaStranica) ?>><span class="krugNovaKesa"><?= $ikonice['plus'] ?></span>Nova kesa</a>
    <a href="<?= $putanjaDoKorijena ?>biznis/statistika.php"<?= oznakaTrenutne('statistika', $aktivnaStranica) ?>><?= $ikonice['statistika'] ?>Statistika</a>
</nav>
<?php elseif ($imaDonjuTraku): ?>
<nav class="donjaTraka" aria-label="Glavna navigacija">
    <a href="<?= $putanjaDoKorijena ?>index.php"<?= oznakaTrenutne('pocetna', $aktivnaStranica) ?>><?= $ikonice['pocetna'] ?>Početna</a>
    <a href="<?= $putanjaDoKorijena ?>ponude.php"<?= oznakaTrenutne('ponude', $aktivnaStranica) ?>><?= $ikonice['ponude'] ?>Ponude</a>
    <a href="<?= $putanjaDoKorijena ?>rezervacija.php"<?= oznakaTrenutne('rezervacija', $aktivnaStranica) ?>><?= $ikonice['rezervacija'] ?>Rezervacija</a>
    <a href="<?= $putanjaDoKorijena ?>statistika.php"<?= oznakaTrenutne('statistika', $aktivnaStranica) ?>><?= $ikonice['statistika'] ?>Statistika</a>
</nav>
<?php endif; ?>
</body>
</html>
