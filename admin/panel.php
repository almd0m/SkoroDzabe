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
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
