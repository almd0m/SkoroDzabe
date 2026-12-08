const pretraga = document.getElementById('pretraga');
const filterGrad = document.getElementById('filterGrad');
const sortiranje = document.getElementById('sortiranje');
const listaKesa = document.getElementById('listaKesa');

// Prvih 15 minuta od objave kesu mogu rezervisati samo vjerni kupci.
const MINUTA_RANE_PONUDE = 15;

// Elementi prikazanih kartica koji se osvježavaju svake sekunde, sa svojim vremenima.
let odbrojavanja = [];

function formatirajCijenu(broj) {
    return broj.toFixed(2).replace('.', ',') + ' €';
}

function dvijeCifre(broj) {
    if (broj < 10) {
        return '0' + broj;
    }
    return String(broj);
}

function formatirajVrijeme(tekst) {
    const datum = new Date(tekst);
    return dvijeCifre(datum.getHours()) + ':' + dvijeCifre(datum.getMinutes());
}

function formatirajPreostalo(milisekunde) {
    const ukupnoSekundi = Math.floor(milisekunde / 1000);
    const sati = Math.floor(ukupnoSekundi / 3600);
    const minuti = Math.floor((ukupnoSekundi % 3600) / 60);
    const sekunde = ukupnoSekundi % 60;

    if (sati > 0) {
        return sati + ' h ' + dvijeCifre(minuti) + ' min ' + dvijeCifre(sekunde) + ' s';
    }
    return minuti + ' min ' + dvijeCifre(sekunde) + ' s';
}

function nazivTipa(tip) {
    if (tip === 'pekara') {
        return 'Pekara';
    } else if (tip === 'restoran') {
        return 'Restoran';
    } else if (tip === 'kafic') {
        return 'Kafić';
    }
    return tip;
}

// U meniju su samo gradovi u kojima trenutno ima ponuda.
function napuniGradove() {
    const gradovi = [];
    for (const kesa of kese) {
        if (!gradovi.includes(kesa.grad)) {
            gradovi.push(kesa.grad);
        }
    }
    gradovi.sort();

    for (const grad of gradovi) {
        const opcija = document.createElement('option');
        opcija.value = grad;
        opcija.textContent = grad;
        filterGrad.append(opcija);
    }
}

function napraviKarticu(kesa) {
    const kartica = document.createElement('article');
    kartica.className = 'kartica';

    const naziv = document.createElement('h2');
    naziv.textContent = kesa.naziv;

    const tip = document.createElement('p');
    tip.className = 'kesaPodaci kesaTip';
    tip.textContent = nazivTipa(kesa.tip);

    const mjesto = document.createElement('p');
    mjesto.className = 'kesaPodaci kesaMjesto';
    mjesto.textContent = kesa.grad + ', ' + kesa.adresa;

    // Običan link ka Google mapama, bez biblioteke za mape. encodeURIComponent pretvara
    // razmake, zareze i slova č, ć, š, ž, đ u oblik koji smije stajati u adresi stranice.
    const mapa = document.createElement('a');
    mapa.href = 'https://www.google.com/maps/search/?api=1&query=' +
        encodeURIComponent(kesa.adresa + ', ' + kesa.grad + ', Crna Gora');
    mapa.target = '_blank';
    mapa.rel = 'noopener';
    mapa.textContent = 'Otvori u mapama';
    mapa.className = 'dugme dugmeSporedno dugmeMalo';

    const redMapa = document.createElement('p');
    redMapa.className = 'kesaPodaci kesaMapa';
    redMapa.append(mapa);

    const opis = document.createElement('p');
    opis.className = 'kesaOpis';
    opis.textContent = kesa.opis;

    const cijena = document.createElement('p');
    cijena.className = 'cijena';
    const cijenaPrava = document.createElement('del');
    cijenaPrava.textContent = formatirajCijenu(kesa.cijenaPrava);
    const cijenaPopust = document.createElement('strong');
    cijenaPopust.textContent = formatirajCijenu(kesa.cijenaPopust);
    cijena.append(cijenaPrava, ' ', cijenaPopust);

    const preuzimanje = document.createElement('p');
    preuzimanje.className = 'kesaPreuzimanje';
    preuzimanje.textContent = 'Preuzimanje: ' + formatirajVrijeme(kesa.preuzimanjeOd) +
        ' – ' + formatirajVrijeme(kesa.preuzimanjeDo);

    const tekstOdbrojavanja = document.createElement('p');
    tekstOdbrojavanja.className = 'odbrojavanje';

    const kolicina = document.createElement('p');
    kolicina.className = 'kesaKolicina';
    kolicina.textContent = 'Slobodnih kesa: ' + kesa.kolicina;

    const dugme = document.createElement('a');
    dugme.className = 'dugme';
    dugme.href = 'rezervisi.php?kesa=' + kesa.id;
    dugme.textContent = 'Rezerviši';

    kartica.append(naziv, tip, mjesto, redMapa, opis, cijena, preuzimanje, tekstOdbrojavanja, kolicina, dugme);

    const krajRanePonude = new Date(new Date(kesa.kreirano).getTime() + MINUTA_RANE_PONUDE * 60 * 1000);

    // Oznaku dobija samo kesa kojoj rana ponuda još traje.
    let oznakaRane = null;
    if (krajRanePonude.getTime() > new Date().getTime()) {
        oznakaRane = document.createElement('p');
        oznakaRane.className = 'ranaPonuda';
        naziv.after(oznakaRane);
    }

    odbrojavanja.push({
        tekstOdbrojavanja: tekstOdbrojavanja,
        oznakaRane: oznakaRane,
        dugme: dugme,
        krajPreuzimanja: new Date(kesa.preuzimanjeDo),
        krajRanePonude: krajRanePonude
    });

    return kartica;
}

function osvjeziOdbrojavanja() {
    const sada = new Date().getTime();

    for (const stavka of odbrojavanja) {
        const doKrajaPreuzimanja = stavka.krajPreuzimanja.getTime() - sada;
        stavka.tekstOdbrojavanja.classList.toggle('hitno', doKrajaPreuzimanja > 0 && doKrajaPreuzimanja < 30 * 60 * 1000);

        if (doKrajaPreuzimanja > 0) {
            stavka.tekstOdbrojavanja.textContent = 'Do kraja preuzimanja: ' +
                formatirajPreostalo(doKrajaPreuzimanja);
        } else {
            stavka.tekstOdbrojavanja.textContent = 'Vrijeme za preuzimanje je isteklo';
            stavka.dugme.remove();
        }

        if (stavka.oznakaRane !== null) {
            const doKrajaRane = stavka.krajRanePonude.getTime() - sada;

            if (doKrajaRane > 0) {
                stavka.oznakaRane.textContent = 'Rana ponuda za vjerne kupce još ' +
                    formatirajPreostalo(doKrajaRane);
            } else {
                // Rana ponuda je prošla: kesa je od sada otvorena za sve kupce.
                stavka.oznakaRane.remove();
                stavka.oznakaRane = null;
            }
        }
    }
}

function prikaziKese() {
    const tekst = pretraga.value.trim().toLowerCase();
    const grad = filterGrad.value;
    const nacinSortiranja = sortiranje.value;

    // Kesa ostaje ako odgovara i gradu i tekstu pretrage (naziv lokala ili sadržaj kese).
    const izabrane = [];
    for (const kesa of kese) {
        const odgovaraGrad = grad === '' || kesa.grad === grad;
        const odgovaraTekst = kesa.naziv.toLowerCase().includes(tekst) ||
            kesa.opis.toLowerCase().includes(tekst);

        if (odgovaraGrad && odgovaraTekst) {
            izabrane.push(kesa);
        }
    }

    // Za "najskorije preuzimanje" ne sortiramo: PHP već šalje kese tim redom.
    if (nacinSortiranja === 'cijenaRastuce') {
        izabrane.sort((a, b) => a.cijenaPopust - b.cijenaPopust);
    } else if (nacinSortiranja === 'cijenaOpadajuce') {
        izabrane.sort((a, b) => b.cijenaPopust - a.cijenaPopust);
    }

    listaKesa.textContent = '';
    odbrojavanja = [];

    if (izabrane.length === 0) {
        const poruka = document.createElement('p');
        poruka.textContent = 'Nema ponuda za izabrani filter.';
        listaKesa.append(poruka);
        return;
    }

    for (const kesa of izabrane) {
        listaKesa.append(napraviKarticu(kesa));
    }

    osvjeziOdbrojavanja();
}

pretraga.addEventListener('input', prikaziKese);
filterGrad.addEventListener('input', prikaziKese);
sortiranje.addEventListener('input', prikaziKese);

napuniGradove();
prikaziKese();

// Jedan interval za cijelu stranicu; kartice se ne prave ponovo, mijenja se samo tekst.
setInterval(osvjeziOdbrojavanja, 1000);
