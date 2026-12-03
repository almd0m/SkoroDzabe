// Validacija formi u biznis panelu: objava kese (nova-kesa.php) i potvrda koda (panel.php).
// Ovo je samo za udobnost, prava provjera je u PHP-u. Na prvoj grešci: alert + return.

const MAX_KESA = 20;

function provjeriNovuKesu(event) {
    const opis = document.getElementById('opis').value.trim();
    // Number('') je 0, pa prazno polje hvata provjera <= 0. Zarez nije decimalni separator (Number('7,50') je NaN).
    const cijenaPrava = Number(document.getElementById('cijenaPrava').value);
    const cijenaPopust = Number(document.getElementById('cijenaPopust').value);
    const kolicina = Number(document.getElementById('kolicina').value);
    const vrijemeOd = new Date(document.getElementById('preuzimanjeOd').value);
    const vrijemeDo = new Date(document.getElementById('preuzimanjeDo').value);

    if (opis === '') {
        alert('Upiši tačan sadržaj kese.');
        event.preventDefault();
        return;
    }

    if (opis.length > 255) {
        alert('Opis može imati najviše 255 znakova.');
        event.preventDefault();
        return;
    }

    if (Number.isNaN(cijenaPrava) || cijenaPrava <= 0) {
        alert('Prava cijena mora biti broj veći od 0.');
        event.preventDefault();
        return;
    }

    if (Number.isNaN(cijenaPopust) || cijenaPopust <= 0) {
        alert('Snižena cijena mora biti broj veći od 0.');
        event.preventDefault();
        return;
    }

    if (cijenaPopust >= cijenaPrava) {
        alert('Snižena cijena mora biti manja od prave.');
        event.preventDefault();
        return;
    }

    if (Number.isNaN(kolicina) || kolicina < 1 || kolicina > MAX_KESA || kolicina !== Math.floor(kolicina)) {
        alert('Količina mora biti cijeli broj od 1 do ' + MAX_KESA + '.');
        event.preventDefault();
        return;
    }

    // Prazno polje daje Invalid Date, a getTime() tada vraća NaN.
    if (Number.isNaN(vrijemeOd.getTime())) {
        alert('Izaberi početak preuzimanja.');
        event.preventDefault();
        return;
    }

    if (Number.isNaN(vrijemeDo.getTime())) {
        alert('Izaberi kraj preuzimanja.');
        event.preventDefault();
        return;
    }

    if (vrijemeDo.getTime() <= vrijemeOd.getTime()) {
        alert('Kraj preuzimanja mora biti poslije početka.');
        event.preventDefault();
        return;
    }

    if (vrijemeDo.getTime() <= new Date().getTime()) {
        alert('Kraj preuzimanja mora biti u budućnosti.');
        event.preventDefault();
        return;
    }
}

function provjeriKod(event) {
    const kod = document.getElementById('kod').value.trim();
    const cifre = '0123456789';

    if (kod.length !== 4) {
        alert('Kod mora imati tačno 4 cifre.');
        event.preventDefault();
        return;
    }

    for (let i = 0; i < kod.length; i++) {
        if (!cifre.includes(kod[i])) {
            alert('Kod smije sadržati samo cifre.');
            event.preventDefault();
            return;
        }
    }
}

const formaNovaKesa = document.getElementById('formaNovaKesa');
const formaKod = document.getElementById('formaKod');

// Ista skripta se učitava na dvije stranice, pa provjeravamo koja forma postoji.
if (formaNovaKesa !== null) {
    formaNovaKesa.addEventListener('submit', provjeriNovuKesu);
}

if (formaKod !== null) {
    formaKod.addEventListener('submit', provjeriKod);
}
