// Validacija forme za otvaranje naloga lokalu (admin/novi-biznis.php).
// Ovo je samo za udobnost, prava provjera je u PHP-u. Na prvoj grešci: alert + return.
// Poruke su iste kao u PHP-u.

const TIPOVI = ['pekara', 'restoran', 'kafic'];
const MIN_LOZINKA = 8;

// Jednostavna provjera: ima nešto prije @, a poslije @ ima tačku koja nije na kraju.
// Potpunu provjeru emaila radi PHP sa filter_var.
function emailIzgledaIspravno(email) {
    const pozicijaEt = email.indexOf('@');
    const pozicijaTacke = email.lastIndexOf('.');

    if (email.includes(' ')) {
        return false;
    }

    return pozicijaEt > 0 && pozicijaTacke > pozicijaEt + 1 && pozicijaTacke < email.length - 1;
}

function provjeriNoviBiznis(event) {
    const naziv = document.getElementById('naziv').value.trim();
    const tip = document.getElementById('tip').value;
    const adresa = document.getElementById('adresa').value.trim();
    const grad = document.getElementById('grad').value.trim();
    const email = document.getElementById('email').value.trim();
    const lozinka = document.getElementById('lozinka').value;
    const procenatTekst = document.getElementById('procenat').value.trim();
    // Number('') je 0, pa prazno polje za procenat posebno provjeravamo ispod.
    const procenat = Number(procenatTekst);

    if (naziv === '') {
        alert('Upiši naziv lokala.');
        event.preventDefault();
        return;
    }

    if (naziv.length > 100) {
        alert('Naziv može imati najviše 100 znakova.');
        event.preventDefault();
        return;
    }

    if (!TIPOVI.includes(tip)) {
        alert('Izaberi tip lokala.');
        event.preventDefault();
        return;
    }

    if (adresa === '') {
        alert('Upiši adresu lokala.');
        event.preventDefault();
        return;
    }

    if (adresa.length > 150) {
        alert('Adresa može imati najviše 150 znakova.');
        event.preventDefault();
        return;
    }

    if (grad === '') {
        alert('Upiši grad.');
        event.preventDefault();
        return;
    }

    if (grad.length > 50) {
        alert('Grad može imati najviše 50 znakova.');
        event.preventDefault();
        return;
    }

    if (!emailIzgledaIspravno(email)) {
        alert('Upiši ispravan email.');
        event.preventDefault();
        return;
    }

    if (email.length > 100) {
        alert('Email može imati najviše 100 znakova.');
        event.preventDefault();
        return;
    }

    if (lozinka.length < MIN_LOZINKA) {
        alert('Početna lozinka mora imati najmanje ' + MIN_LOZINKA + ' znakova.');
        event.preventDefault();
        return;
    }

    if (procenatTekst === '' || Number.isNaN(procenat) || procenat < 0 || procenat > 100) {
        alert('Procenat mora biti broj od 0 do 100.');
        event.preventDefault();
        return;
    }
}

const formaNoviBiznis = document.getElementById('formaNoviBiznis');

if (formaNoviBiznis !== null) {
    formaNoviBiznis.addEventListener('submit', provjeriNoviBiznis);
}
