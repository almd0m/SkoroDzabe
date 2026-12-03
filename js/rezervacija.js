// Isto pravilo kao normalizujTelefon() u PHP-u: dozvoljene su cifre, razmaci, crtice i kose crte,
// a + samo na početku. Broj mora imati od 8 do 15 cifara.
function ispravanTelefon(telefon) {
    let brojCifara = 0;

    for (let i = 0; i < telefon.length; i++) {
        const znak = telefon[i];

        if ('0123456789'.includes(znak)) {
            brojCifara++;
        } else if (znak === '+' && i === 0) {
            continue;
        } else if (znak !== ' ' && znak !== '-' && znak !== '/') {
            return false;
        }
    }

    return brojCifara >= 8 && brojCifara <= 15;
}

function samoCifre(tekst) {
    for (const znak of tekst) {
        if (!'0123456789'.includes(znak)) {
            return false;
        }
    }

    return true;
}

// Forma za rezervaciju (rezervisi.php)
const formaRezervacije = document.getElementById('formaRezervacije');

if (formaRezervacije !== null) {
    formaRezervacije.addEventListener('submit', function (dogadjaj) {
        const ime = document.getElementById('ime').value.trim();
        const telefon = document.getElementById('telefon').value.trim();

        if (ime.length < 2 || ime.length > 60) {
            dogadjaj.preventDefault();
            alert('Ime mora imati između 2 i 60 znakova.');
            return;
        }

        if (!ispravanTelefon(telefon)) {
            dogadjaj.preventDefault();
            alert('Broj telefona nije ispravan. Primjer: 067 123 456.');
            return;
        }
    });
}

// Pretraga rezervacije (rezervacija.php)
const formaPretrage = document.getElementById('formaPretrage');

if (formaPretrage !== null) {
    formaPretrage.addEventListener('submit', function (dogadjaj) {
        const kod = document.getElementById('kod').value.trim();
        const telefon = document.getElementById('telefon').value.trim();

        if (kod.length !== 4 || !samoCifre(kod)) {
            dogadjaj.preventDefault();
            alert('Kod ima tačno 4 cifre.');
            return;
        }

        if (!ispravanTelefon(telefon)) {
            dogadjaj.preventDefault();
            alert('Broj telefona nije ispravan. Primjer: 067 123 456.');
            return;
        }
    });
}

// Otkazivanje (rezervacija.php): kesa se vraća u ponudu, pa tražimo potvrdu.
const formaOtkazivanja = document.getElementById('formaOtkazivanja');

if (formaOtkazivanja !== null) {
    formaOtkazivanja.addEventListener('submit', function (dogadjaj) {
        if (!confirm('Da li sigurno želiš da otkažeš rezervaciju?')) {
            dogadjaj.preventDefault();
        }
    });
}
