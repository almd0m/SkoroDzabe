# SkoroDzabe – plan projekta

Ovaj fajl je jedini izvor istine za projekat. Svaki član tima ga čita prije rada. Ako se pravilo promijeni, mijenja se ovdje.

---

## 1. Šta je SkoroDzabe

Web aplikacija na kojoj pekare, restorani i kafići pred zatvaranje prodaju hranu koja im je ostala, po oko trećini prave cijene. Biznis objavi **tačan sadržaj** kese (npr. „2 bureka, 3 kifle, 1 jogurt“), kupac je rezerviše i pokupi u zadato vrijeme. Ideja je slična Too Good To Go, koji u Crnoj Gori ne postoji.

- Slogan: „Hljeb se ne baca“
- Predmet: Web dizajn, UDG FIST, 2026/27
- Projekat se predstavlja profesorki i privrednicima, uz live demo preko QR koda.
- Rok: 1–2 sedmice od 30. 11. 2026.

### Tok aplikacije

1. Biznis se prijavi i objavi kesu: sadržaj, prava cijena, snižena cijena, količina, vrijeme preuzimanja (od–do).
2. Kupac pregleda ponude (pretraga, filter po gradu, sortiranje po cijeni) i rezerviše kesu sa imenom i telefonom. Kupac **nema nalog**.
3. Kupac dobije kod od 4 cifre. Plaća na licu mjesta, **online plaćanja nema**.
4. Biznis u panelu unese kod → rezervacija postaje „preuzeto“.
5. Statistika: spaseno obroka i ušteđeno €.

### Pravila za kupce (kazne i nagrade)

Kupac se prepoznaje po broju telefona.

| Pravilo | Šta se dešava |
| --- | --- |
| Otkazivanje | Dozvoljeno do početka preuzimanja, bez kazne. Kesa se vraća u ponudu (količina +1). |
| Nedolazak | Kad prođe `preuzimanje_do`, a rezervacija je i dalje „rezervisano“, automatski postaje `nije_preuzeto`. |
| Blokada | 3 nedolaska u posljednjih 30 dana → `blokiran_do` = sada + 7 dana. Blokiran broj ne može rezervisati. |
| Vjerni kupac | 6 preuzimanja zaredom (`preuzeto_zaredom >= 6`). Nedolazak vraća brojač na 0. |
| Nagrada | Vjerni kupci mogu rezervisati kesu u prvih 15 minuta od objave (`kese.kreirano`). Ostali tek poslije. |

Van projekta (namjerno): online plaćanje, nalozi za kupce, mobilna aplikacija, SMS potvrda broja (na prezentaciji se pominje kao „sljedeći korak“).

---

## 2. Tim i vlasništvo nad fajlovima

| Član | Dio | Fajlovi |
| --- | --- | --- |
| Almedin Mekić | Baza, struktura, statistika, spajanje | `baza.sql`, `includes/db.php`, `statistika.php`, `README.md`, `PLAN.md` |
| Jovana Ljepavić | Dizajn, početna, zaglavlje/podnožje | `css/style.css`, `includes/header.php`, `includes/footer.php`, `index.php` |
| Jovan Vojinović | Lista ponuda | `ponude.php`, `js/ponude.js`, `css/ponude.css` |
| Monika Velimirović | Rezervacija i otkazivanje | `rezervisi.php`, `rezervacija.php`, `js/rezervacija.js` |
| Lazar Bulatović | Biznis panel, nedolasci | `biznis/prijava.php`, `biznis/odjava.php`, `biznis/panel.php`, `biznis/nova-kesa.php`, `includes/nedolasci.php`, `js/biznis.js` |

**Pravilo vlasništva:** svako mijenja samo svoje fajlove. Ako zadatak traži izmjenu tuđeg fajla (npr. novu klasu u `style.css` ili kolonu u `baza.sql`), ne mijenjaj ga sam, nego napiši vlasniku tačno šta treba promijeniti.

---

## 3. Tehnologije

- HTML, CSS, JavaScript (u pregledaču), PHP 8, MySQL/MariaDB.
- Lokalno: WAMP. Projekat je u `C:\wamp64\www\SkoroDzabe\`, otvara se na `http://localhost/SkoroDzabe/` (ne preko Live Servera).
- Baza se zove `skorodzabe`, upravlja se preko phpMyAdmin-a. Konekcija: `localhost`, korisnik `root`, bez lozinke (samo lokalno).
- Za prezentaciju: besplatni hosting sa PHP + MySQL (npr. InfinityFree). Linux server razlikuje velika i mala slova u putanjama, zato putanje pišemo tačno kako se fajl zove.

**Zabranjeno:** frameworci i biblioteke (Bootstrap, jQuery, Laravel, React...), Composer/npm paketi, `fetch`/AJAX, PDO, ORM, TypeScript, CSS preprocesori.

---

## 4. Pravila pisanja koda

Kod mora izgledati kao kod sa vježbi, i student mora umjeti da objasni svaku liniju. Bolje jednostavno i čitljivo nego „pametno“.

### PHP

- `<?php` na početku. `<?= ... ?>` za kratki ispis u HTML-u. U fajlu koji je samo PHP, bez završnog `?>`.
- **Svaki** podatak iz baze ili od korisnika ispisuje se kroz `htmlspecialchars($x, ENT_QUOTES, 'UTF-8')`. Preporuka: pomoćna funkcija `e()` u `includes/db.php`.
- Ulaz se čita iz konkretnog izvora (`$_POST` ili `$_GET`, nikad `$_REQUEST`) uz `??`:
  `$ime = trim($_POST['ime'] ?? '');`
- Poređenje sa `===` i `!==`.
- Redovi iz baze kao asocijativni nizovi (`$kesa['opis']`), petlje `foreach`.
- Konstante sa `const` (npr. `const BROJ_NEDOLAZAKA_ZA_BLOKADU = 3;`).
- Cijene: `number_format($cijena, 2, ',', '') . ' €'`.
- Datumi: `new DateTimeImmutable('now', new DateTimeZone('Europe/Podgorica'))`, ispis `format('d.m.Y. H:i')`.
- Baza: `mysqli`, **isključivo prepared statements** (`prepare`, `bind_param`, `execute`, `get_result`) za svaki upit koji sadrži bilo kakav podatak spolja. Upit bez spoljnih podataka može `$conn->query()`.
- Kod za broj rezervacije: `random_int(1000, 9999)` (ne `rand()`).
- Forme se šalju metodom POST. Poslije uspješnog POST-a: `header('Location: ...'); exit;` (da osvježavanje ne pošalje formu ponovo).
- Komentari objašnjavaju poslovno pravilo, ne očigledan kod.

**Dozvoljeni izuzeci (nisu rađeni na vježbama, objasniti ih pri uvođenju):**
- `session_start()` i `$_SESSION['biznis_id']` – samo za prijavu biznisa.
- `password_hash()` / `password_verify()` – lozinke biznisa.
- `json_encode($niz, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS)` – predaja podataka iz PHP-a u JS.

### JavaScript

Po uzoru na vježbe (Teretana, Kontrola letova) i slajdove „Nizovi, dio 2“:

- `document.getElementById`, `addEventListener('click' | 'submit' | 'input', ...)`, `createElement`, `textContent`, `append`.
- Petlje: klasični `for` i `for...of`. **Ne** `forEach`, `map`, `filter`, `find`, `reduce`.
- Sortiranje: `niz.sort((a, b) => a.cijena - b.cijena)`.
- String metode: `trim()`, `toLowerCase()`, `includes()`, `startsWith()`.
- `Date`, `getHours()`, `getMinutes()`, `getTime()` za odbrojavanje, `setInterval` za osvježavanje odbrojavanja.
- Validacija forme: provjera polja jedno po jedno, `alert('...')` i `return` na prvoj grešci (bez niza grešaka). Validacija u JS-u je samo za udobnost – **ista provjera mora postojati i u PHP-u**.
- Tekst iz podataka uvijek preko `textContent`, nikad `innerHTML`.
- Podaci dolaze iz PHP-a ovako, na kraju stranice:
  ```php
  <script>
    const kese = <?= json_encode($kese, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS) ?>;
  </script>
  <script src="js/ponude.js"></script>
  ```
- `const` za ono što se ne mijenja, `let` za ono što se mijenja. Bez `var`.

### CSS

- Jedan zajednički `css/style.css` sa CSS promjenljivim u `:root` (boje, razmaci, fontovi). Ostali CSS fajlovi koriste te promjenljive, ne izmišljaju nove boje.
- Flexbox i Grid. Mobilni prikaz je obavezan (publika otvara sajt telefonom preko QR koda): `@media (max-width: 600px)`.
- Bez emoji ikonica i generičkih gradijenata. Prave fotografije hrane u `slike/`.

### Imenovanje

- Na našem jeziku, bez š, đ, č, ć, ž u kodu: `prikaziKese`, `kolicina`, `vrijemeDo`.
- PHP i JS promjenljive i funkcije: camelCase. Tabele i kolone: mala slova sa donjom crtom (`cijena_popust`). Fajlovi: mala slova sa crticom (`nova-kesa.php`).
- HTML `id` atributi: camelCase, isti kao u JS-u.

---

## 5. Baza podataka (`skorodzabe`)

Sve tabele: `ENGINE=InnoDB`, `DEFAULT CHARSET=utf8mb4`, `COLLATE=utf8mb4_unicode_ci`. Kompletna šema i probni podaci su u `baza.sql`.

**biznisi**

| Kolona | Tip | Napomena |
| --- | --- | --- |
| id | INT AUTO_INCREMENT PK | |
| naziv | VARCHAR(100) NOT NULL | npr. Pekara Centar |
| tip | ENUM('pekara','restoran','kafic') NOT NULL | |
| adresa | VARCHAR(150) NOT NULL | |
| grad | VARCHAR(50) NOT NULL | |
| email | VARCHAR(100) NOT NULL UNIQUE | za prijavu |
| lozinka_hash | VARCHAR(255) NOT NULL | `password_hash()` |
| kreirano | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | |

**kese**

| Kolona | Tip | Napomena |
| --- | --- | --- |
| id | INT AUTO_INCREMENT PK | |
| biznis_id | INT NOT NULL | FK → biznisi.id |
| opis | VARCHAR(255) NOT NULL | tačan sadržaj, npr. „2 bureka, 3 kifle, 1 jogurt“ |
| cijena_prava | DECIMAL(6,2) NOT NULL | |
| cijena_popust | DECIMAL(6,2) NOT NULL | mora biti > 0 i < cijena_prava |
| kolicina | INT NOT NULL | slobodne kese, >= 0 |
| preuzimanje_od | DATETIME NOT NULL | |
| preuzimanje_do | DATETIME NOT NULL | > preuzimanje_od |
| kreirano | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | za pravilo 15 minuta |

**rezervacije**

| Kolona | Tip | Napomena |
| --- | --- | --- |
| id | INT AUTO_INCREMENT PK | |
| kesa_id | INT NOT NULL | FK → kese.id |
| ime_kupca | VARCHAR(60) NOT NULL | |
| telefon | VARCHAR(20) NOT NULL | FK → kupci.telefon |
| kod | CHAR(4) NOT NULL | `random_int(1000, 9999)` |
| status | ENUM('rezervisano','preuzeto','otkazano','nije_preuzeto') NOT NULL DEFAULT 'rezervisano' | |
| kreirano | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | |

**kupci**

| Kolona | Tip | Napomena |
| --- | --- | --- |
| telefon | VARCHAR(20) PK | normalizovan: samo cifre i vodeći `+` |
| preuzeto_zaredom | INT NOT NULL DEFAULT 0 | |
| blokiran_do | DATETIME NULL | |

Red u `kupci` se pravi pri prvoj rezervaciji (`INSERT ... ON DUPLICATE KEY UPDATE telefon = telefon` ili `INSERT IGNORE`).

### Ključna pravila u kodu

**Posljednja kesa (Monika, `rezervisi.php`):** količina se smanjuje atomskim upitom, a rezervacija se upisuje samo ako je `$stmt->affected_rows === 1`:

```sql
UPDATE kese SET kolicina = kolicina - 1
WHERE id = ? AND kolicina > 0 AND preuzimanje_do > NOW();
```

Prije toga se provjeri: broj nije blokiran (`blokiran_do IS NULL OR blokiran_do < NOW()`), i ako je kesa objavljena prije manje od 15 minuta, kupac mora imati `preuzeto_zaredom >= 6`.

**Otkazivanje (Monika, `rezervacija.php`):** samo ako je status „rezervisano“ i `NOW() < preuzimanje_od`. Status → „otkazano“, `kolicina = kolicina + 1`.

**Potvrda koda (Lazar, `biznis/panel.php`):** kod se traži samo među rezervacijama kesa **tog** biznisa (`kese.biznis_id = $_SESSION['biznis_id']`) sa statusom „rezervisano“. Status → „preuzeto“, `kupci.preuzeto_zaredom + 1`.

**Nedolasci (Lazar, `includes/nedolasci.php`):** uključuje se na vrhu `ponude.php`, `rezervisi.php` i `biznis/panel.php`. Radi redom:
1. Rezervacije „rezervisano“ čije je `kese.preuzimanje_do < NOW()` → `nije_preuzeto`.
2. Tim kupcima `preuzeto_zaredom = 0`.
3. Kupcima sa 3+ rezervacije `nije_preuzeto` u posljednjih 30 dana → `blokiran_do = NOW() + INTERVAL 7 DAY` (ako već nisu blokirani).

**Zaštita biznis stranica:** svaka stranica u `biznis/` (osim `prijava.php`) na vrhu provjerava `$_SESSION['biznis_id']` i preusmjerava na prijavu ako ne postoji. Biznis vidi i mijenja samo svoje kese i rezervacije.

**Statistika (Almedin):** spaseno obroka = broj rezervacija „preuzeto“; ušteđeno = zbir `cijena_prava - cijena_popust` za te rezervacije.

---

## 6. Struktura foldera

```
SkoroDzabe/
├── PLAN.md              ovaj fajl (Almedin)
├── README.md            kako pokrenuti projekat (Almedin)
├── baza.sql             šema + probni podaci (Almedin)
├── index.php            početna (Jovana)
├── ponude.php           lista kesa (Jovan)
├── rezervisi.php        obrada rezervacije (Monika)
├── rezervacija.php      „moja rezervacija“ po kodu + otkazivanje (Monika)
├── statistika.php       spaseno / ušteđeno (Almedin)
├── biznis/
│   ├── prijava.php      prijava (Lazar)
│   ├── odjava.php       odjava (Lazar)
│   ├── panel.php        rezervacije + potvrda koda (Lazar)
│   └── nova-kesa.php    forma za objavu (Lazar)
├── includes/
│   ├── db.php           konekcija + funkcija e() (Almedin)
│   ├── nedolasci.php    nedolasci i blokade (Lazar)
│   ├── header.php       zaglavlje (Jovana)
│   └── footer.php       podnožje (Jovana)
├── css/
│   ├── style.css        zajednički dizajn (Jovana)
│   └── ponude.css       (Jovan)
├── js/
│   ├── ponude.js        (Jovan)
│   ├── rezervacija.js   (Monika)
│   └── biznis.js        (Lazar)
└── slike/               fotografije i logo
```

Stranice u korijenu: `require __DIR__ . '/includes/db.php';`. Stranice u `biznis/`: `require __DIR__ . '/../includes/db.php';`. Uvijek `__DIR__`, da putanje rade i na hostingu.

Probni nalog za biznis (iz `baza.sql`): `pekara@skorodzabe.me` / `demo1234`.

---

## 7. Način rada tima (obavezno)

1. **Jedan zadatak odjednom**, samo na svojim fajlovima (sekcija 2).
2. Prije kodiranja ukratko zapiši pristup: koji fajlovi, šta svaki radi. Ako nijesi siguran, pitaj u grupi.
3. Piši kod po pravilima iz sekcije 4. Ako nešto ne može bez nedozvoljene tehnike, javi u grupi i dogovorite alternativu – ne uvodi je tiho.
4. Poslije svake izmjene:
   - testiraj na `http://localhost/SkoroDzabe/...` i provjeri konzolu (F12) – nema grešaka;
   - provjeri da umiješ objasniti svaku liniju, jer se svaki dio brani pred profesorkom.
5. Commit-uješ i push-uješ sam, sa svog naloga, kratkom porukom na našem jeziku. Prije push-a pogledaj poruku commit-a.
6. Kad je zadatak gotov i testiran, označi ga sa `[x]` u sekciji 9.
7. Šema baze se ne mijenja bez dogovora sa Almedinom. Ako je izmjena potrebna, ažurira se `baza.sql` i svi moraju ponovo uraditi Import.

---

## 8. Git

- Repo: `github.com/almd0m/SkoroDzabe`. Klon u `C:\wamp64\www\SkoroDzabe`.
- Nikad direktno na `main`. Grana po zadatku: `ime-zadatak` (npr. `monika-rezervacija`).
- Ciklus: pull `main` → nova grana → mali commit-ovi → Update from main → push → Pull Request → neko drugi pregleda i mergeuje → svi pull `main`.
- Poruke commit-ova na našem jeziku, kratko: „dodata validacija telefona“.
- Ne commit-uj lozinke ni lične podatke. `root` bez lozinke važi samo lokalno.

Redosljed spajanja: (1) Almedin struktura/baza → (2) Jovana CSS/header/footer → (3) Lazar i Jovan paralelno → (4) Monika → (5) Almedin statistika i spajanje.

---

## 9. Lista zadataka

### Almedin
- [ ] Struktura foldera, `.gitignore`, README sa uputstvom
- [ ] `baza.sql` (4 tabele + probni podaci: 3 lokala, 6–8 kesa, nekoliko rezervacija)
- [ ] `includes/db.php` (konekcija, `utf8mb4`, funkcija `e()`)
- [ ] `statistika.php`
- [ ] Spajanje, završno testiranje, postavljanje na hosting, QR kod

### Jovana
- [ ] `css/style.css` (promjenljive, dugmad, kartice, forme, mobilni prikaz)
- [ ] `includes/header.php` i `includes/footer.php`
- [ ] `index.php` (ideja, kako radi, za biznise, slogan)

### Jovan
- [ ] `ponude.php` (SELECT aktivnih kesa sa podacima o biznisu, predaja u JS)
- [ ] `js/ponude.js` (prikaz kartica, pretraga, filter po gradu, sortiranje po cijeni)
- [ ] Odbrojavanje do kraja preuzimanja, oznaka „rana ponuda za vjerne kupce“
- [ ] `css/ponude.css`

### Monika
- [ ] Forma za rezervaciju + `js/rezervacija.js` (validacija imena i telefona)
- [ ] `rezervisi.php` (blokada, pravilo 15 minuta, posljednja kesa, kod)
- [ ] `rezervacija.php` (prikaz po kodu i telefonu, otkazivanje)

### Lazar
- [ ] `biznis/prijava.php`, `biznis/odjava.php` (sesija, `password_verify`)
- [ ] `biznis/nova-kesa.php` + `js/biznis.js` (forma i validacija)
- [ ] `biznis/panel.php` (moje kese, rezervacije, potvrda koda)
- [ ] `includes/nedolasci.php`

---

## 10. Demo na prezentaciji

1. Lazar se prijavi kao „Pekara Centar“ i objavi kesu.
2. QR kod na platnu → neko iz publike rezerviše i dobije kod.
3. Jovan pokaže listu: broj slobodnih kesa se smanjio.
4. Monika pokaže „moja rezervacija“.
5. Lazar unese kod → „preuzeto“.
6. Almedin pokaže statistiku.
7. Jovana zatvara: korist za biznise i model zarade (mala provizija po kesi).

Rezerva: isti demo sa WAMP-a na Almedinovom laptopu.
