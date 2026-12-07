<?php
// Provjera nedolazaka i blokada kupaca.
// Uključuje se POSLIJE includes/db.php (treba nam $conn), na vrhu ponude.php, rezervisi.php,
// rezervacija.php, biznis/panel.php, biznis/statistika.php i admin/panel.php,
// pa se pokreće na svaki prikaz tih stranica.
// Uključuje se samo jednom po stranici (const ne smije dvaput).

const BROJ_NEDOLAZAKA_ZA_BLOKADU = 3;
const DANA_ZA_BROJANJE_NEDOLAZAKA = 30;
const DANA_BLOKADE = 7;

// Rezervacije koje su i dalje "rezervisano", a vrijeme preuzimanja je prošlo.
// Upit nema podataka spolja, pa može obični query().
$istekle = $conn->query(
    "SELECT r.id, r.telefon
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE r.status = 'rezervisano' AND k.preuzimanje_do < NOW()"
);

// Upite pripremamo jednom, a u petlji samo mijenjamo vrijednosti.
$promjenaStatusa = $conn->prepare(
    "UPDATE rezervacije SET status = 'nije_preuzeto' WHERE id = ? AND status = 'rezervisano'"
);
$resetBrojaca = $conn->prepare('UPDATE kupci SET preuzeto_zaredom = 0 WHERE telefon = ?');
// Nedolaske brojimo iz rezervacija, po vremenu kad je preuzimanje trebalo da bude.
$brojanje = $conn->prepare(
    "SELECT COUNT(*) AS broj
     FROM rezervacije r
     JOIN kese k ON k.id = r.kesa_id
     WHERE r.telefon = ? AND r.status = 'nije_preuzeto'
       AND k.preuzimanje_do > NOW() - INTERVAL ? DAY"
);
// Postojeća blokada se ne produžava.
$blokada = $conn->prepare(
    'UPDATE kupci SET blokiran_do = NOW() + INTERVAL ? DAY
     WHERE telefon = ? AND (blokiran_do IS NULL OR blokiran_do < NOW())'
);

while ($rezervacija = $istekle->fetch_assoc()) {
    $idRezervacije = (int) $rezervacija['id'];
    $telefon = $rezervacija['telefon'];

    // 1. Rezervacija postaje nije_preuzeto. Ako je neka druga stranica to već
    //    uradila u isto vrijeme, affected_rows nije 1 i preskačemo, da se ne računa dvaput.
    $promjenaStatusa->bind_param('i', $idRezervacije);
    $promjenaStatusa->execute();
    if ($promjenaStatusa->affected_rows !== 1) {
        continue;
    }

    // 2. Nedolazak prekida niz preuzimanja: kupac više nije "vjeran".
    $resetBrojaca->bind_param('s', $telefon);
    $resetBrojaca->execute();

    // 3. Tri nedolaska u zadnjih 30 dana znače blokadu od 7 dana.
    $danaZaBrojanje = DANA_ZA_BROJANJE_NEDOLAZAKA;
    $brojanje->bind_param('si', $telefon, $danaZaBrojanje);
    $brojanje->execute();
    $rezultatBrojanja = $brojanje->get_result();
    $redBrojanja = $rezultatBrojanja->fetch_assoc();
    $brojNedolazaka = (int) $redBrojanja['broj'];

    if ($brojNedolazaka >= BROJ_NEDOLAZAKA_ZA_BLOKADU) {
        $danaBlokade = DANA_BLOKADE;
        $blokada->bind_param('is', $danaBlokade, $telefon);
        $blokada->execute();
    }
}
