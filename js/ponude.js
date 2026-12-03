const pretraga = document.getElementById('pretraga');
const filterGrad = document.getElementById('filterGrad');
const sortiranje = document.getElementById('sortiranje');
const listaKesa = document.getElementById('listaKesa');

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
    tip.textContent = nazivTipa(kesa.tip);

    const mjesto = document.createElement('p');
    mjesto.textContent = kesa.grad + ', ' + kesa.adresa;

    const opis = document.createElement('p');
    opis.textContent = kesa.opis;

    const cijena = document.createElement('p');
    cijena.className = 'cijena';
    const cijenaPrava = document.createElement('del');
    cijenaPrava.textContent = formatirajCijenu(kesa.cijenaPrava);
    const cijenaPopust = document.createElement('strong');
    cijenaPopust.textContent = formatirajCijenu(kesa.cijenaPopust);
    cijena.append(cijenaPrava, ' ', cijenaPopust);

    const preuzimanje = document.createElement('p');
    preuzimanje.textContent = 'Preuzimanje: ' + formatirajVrijeme(kesa.preuzimanjeOd) +
        ' – ' + formatirajVrijeme(kesa.preuzimanjeDo);

    const kolicina = document.createElement('p');
    kolicina.textContent = 'Slobodnih kesa: ' + kesa.kolicina;

    const dugme = document.createElement('a');
    dugme.className = 'dugme';
    dugme.href = 'rezervisi.php?kesa_id=' + kesa.id;
    dugme.textContent = 'Rezerviši';

    kartica.append(naziv, tip, mjesto, opis, cijena, preuzimanje, kolicina, dugme);
    return kartica;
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

    if (izabrane.length === 0) {
        const poruka = document.createElement('p');
        poruka.textContent = 'Nema ponuda za izabrani filter.';
        listaKesa.append(poruka);
        return;
    }

    for (const kesa of izabrane) {
        listaKesa.append(napraviKarticu(kesa));
    }
}

pretraga.addEventListener('input', prikaziKese);
filterGrad.addEventListener('input', prikaziKese);
sortiranje.addEventListener('input', prikaziKese);

napuniGradove();
prikaziKese();
