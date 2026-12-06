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

// Poruka i greška poslije preusmjerenja prikažu se samo jednom, pa se odmah brišu iz sesije.
$poruka = $_SESSION['porukaAdmin'] ?? '';
unset($_SESSION['porukaAdmin']);
$greska = $_SESSION['greskaAdmin'] ?? '';
unset($_SESSION['greskaAdmin']);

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
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
