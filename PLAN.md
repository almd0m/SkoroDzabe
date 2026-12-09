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
6. Platforma (admin) otvara naloge lokalima, prati koliko je koji lokal prodao i jednom mjesečno pravi **obračun provizije** (Faza 2, sekcija 11).

### Model zarade

Platforma uzima **procenat provizije** od snižene cijene svake **preuzete** kese (podrazumijevano 15%, admin ga mijenja po lokalu). Kupac ne plaća ništa preko cijene kese. Pošto kupac plaća u lokalu, platforma lokalu jednom mjesečno izdaje obračun provizije. Lokal ne plaća ništa za kese koje nijesu preuzete.

### Pravila za kupce (kazne i nagrade)

Kupac se prepoznaje po broju telefona.

| Pravilo | Šta se dešava |
| --- | --- |
| Otkazivanje | Dozvoljeno do početka preuzimanja, bez kazne. Kesa se vraća u ponudu (količina +1). |
| Nedolazak | Kad prođe `preuzimanje_do`, a rezervacija je i dalje „rezervisano“, automatski postaje `nije_preuzeto`. |
| Blokada | 3 nedolaska u posljednjih 30 dana → `blokiran_do` = sada + 7 dana. Blokiran broj ne može rezervisati. |
| Vjerni kupac | 6 preuzimanja zaredom (`preuzeto_zaredom >= 6`). Nedolazak vraća brojač na 0. |
| Nagrada | Vjerni kupci mogu rezervisati kesu u prvih 15 minuta od objave (`kese.kreirano`). Ostali tek poslije. |
| Ograničenje (Faza 2) | Jedan broj može imati najviše **2 aktivne** rezervacije ukupno i najviše **1 aktivnu** za istu kesu. Aktivna = status „rezervisano“. |

Van projekta (namjerno): online plaćanje, nalozi za kupce, mobilna aplikacija, SMS potvrda broja (na prezentaciji se pominje kao „sljedeći korak“).

---

## 2. Tim i vlasništvo nad fajlovima

| Član | Dio | Fajlovi |
| --- | --- | --- |
| Almedin Mekić | Baza, struktura, statistika, spajanje | `baza.sql`, `includes/db.php`, `statistika.php`, `css/statistika.css`, `README.md`, `PLAN.md` |
| Jovana Ljepavić | Dizajn, početna, zaglavlje/podnožje | `css/style.css`, `includes/header.php`, `includes/footer.php`, `index.php` |
| Jovan Vojinović | Lista ponuda | `ponude.php`, `js/ponude.js`, `css/ponude.css` |
| Monika Velimirović | Rezervacija i otkazivanje | `rezervisi.php`, `rezervacija.php`, `js/rezervacija.js` |
| Lazar Bulatović | Biznis panel, nedolasci | `biznis/prijava.php`, `biznis/odjava.php`, `biznis/panel.php`, `biznis/nova-kesa.php`, `includes/nedolasci.php`, `js/biznis.js`, `css/biznis.css` |

**Pravilo vlasništva (Faza 1):** svako mijenja samo svoje fajlove. Ako zadatak traži izmjenu tuđeg fajla (npr. novu klasu u `style.css` ili kolonu u `baza.sql`), ne mijenjaj ga sam, nego napiši vlasniku tačno šta treba promijeniti.

### Faza 2 (od 6. 12. 2026.)

Nadogradnju rade **Almedin, Jovan i Monika**. Pravilo vlasništva iz Faze 1 za njih **ne važi**: smiju mijenjati i fajlove drugih članova kad zadatak to traži. Da ne bi bilo konflikata pri spajanju, svaki fajl u Fazi 2 ipak mijenja **samo jedna osoba**, po tabeli:

| Član | Dio | Fajlovi koje mijenja |
| --- | --- | --- |
| Almedin Mekić | Baza za Fazu 2, admin panel, obračun provizije | `baza.sql`, `README.md`, `admin/panel.php`, `admin/obracun.php`, `css/admin.css`, `js/obracun.js`, `includes/mjeseci.php` |
| Jovan Vojinović | Prijava admina, otvaranje naloga lokalu | `admin/prijava.php`, `admin/odjava.php`, `admin/novi-biznis.php`, `js/admin.js` |
| Monika Velimirović | Ograničenje rezervacija, statistika za biznis, „Objavi ponovo“, „Otvori u mapama“ | `rezervisi.php`, `biznis/statistika.php`, `css/statistika-biznis.css`, `biznis/panel.php`, `biznis/nova-kesa.php`, `js/ponude.js` |

Ako nekom zatreba izmjena fajla sa tuđeg spiska (npr. nova klasa u `css/style.css`), dogovore se u grupi ko je radi. Detaljna specifikacija je u sekciji 11.

---

## 3. Tehnologije

- HTML, CSS, JavaScript (u pregledaču), PHP 8, MySQL/MariaDB.
- Lokalno: WAMP. Projekat je u `C:\wamp64\www\SkoroDzabe\`, otvara se na `http://localhost/SkoroDzabe/` (ne preko Live Servera).
- Baza se zove `skorodzabe`, upravlja se preko phpMyAdmin-a. Konekcija: `localhost`, korisnik `root`, bez lozinke (samo lokalno).
- Za prezentaciju: besplatni hosting sa PHP + MySQL (npr. InfinityFree). Linux server razlikuje velika i mala slova u putanjama, zato putanje pišemo tačno kako se fajl zove.

**Zabranjeno:** frameworci i biblioteke (Bootstrap, jQuery, Laravel, React...), Composer/npm paketi, `fetch`/AJAX, PDO, ORM, TypeScript, CSS preprocesori. Jedini spoljni resurs su Google Fonts (Fraunces i Inter), uvedeni u redizajnu (sekcija 4, CSS).

**Ovo važi i za Fazu 2.** Admin panel, obračun i statistika prave se istim tehnologijama i istim stilom kao ostatak projekta: obični PHP + `mysqli` sa prepared statements, forme sa POST-om, JS samo u pregledaču, bez biblioteka za PDF, grafikone, mape ili QR kodove. Obračun se „pretvara u PDF“ štampom iz pregledača (`window.print()` → Sačuvaj kao PDF).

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
- `session_start()` i `$_SESSION['biznis_id']` – samo za prijavu biznisa. U Fazi 2 i `$_SESSION['admin_id']` za prijavu admina (odvojeno od biznisa).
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

- Jedan zajednički `css/style.css` sa CSS promjenljivim u `:root` (boje, razmaci, fontovi, sjenke, zaobljenja). Ostali CSS fajlovi koriste te promjenljive, ne izmišljaju nove boje. Nova boja se dodaje samo kao nova promjenljiva u `:root`; postojeća imena se ne mijenjaju.
- Flexbox i Grid. Mobilni prikaz je obavezan (publika otvara sajt telefonom preko QR koda): telefon je do 767 px (`@media (max-width: 767px)`), desktop od 768 px (`@media (min-width: 768px)`).
- Bez emoji ikonica i bez gradijenata. Ikonice su inline SVG iz niza `$ikonice` u `includes/header.php` (`stroke="currentColor"`, `aria-hidden="true"`).
- Animacije samo čistim CSS-om (`transform` i `opacity`), bez JS biblioteka. Na kraju `style.css` je pravilo za `prefers-reduced-motion`, a krajnje stanje animacije je uvijek vidljivo.
- Svaka stranica prije `header.php` postavlja `$uloga` (`'kupac'`, `'biznis'` ili `'admin'`) i `$aktivnaStranica`. Od njih zavise zaglavlje, donja traka na telefonu i označen link.

**Redizajn (decembar 2026.):** profesorka je dozvolila da se izgled aplikacije redizajnira uz pomoć AI alata. Redizajn je radio Almedin na grani `almedin-redizajn`. Promijenjen je samo izgled: PHP logika, SQL upiti, `name` atributi, id-jevi koje koristi JS i JS logika ostali su isti (u `js/ponude.js` dodate su samo klase i oznaka `hitno` za odbrojavanje). U odnosu na ranija pravila dodato je:
- neutralne nijanse i nove promjenljive u `:root` (npr. `--boja-neutralna`, `--boja-teksta-sporedna`, `--boja-zuta-50`, `--boja-crvena-50`, `--boja-reda`, sjenke i zaobljenja);
- Google Fonts: Fraunces za naslove i Inter za tekst;
- logo i kiflica koja namiguje (`slike/logo.png`, slojevi u `slike/kiflica/`).

I dalje nema gradijenata, JS biblioteka ni npm paketa.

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
| provizija_procenat | DECIMAL(5,2) NOT NULL DEFAULT 15.00 | Faza 2: procenat provizije za ovaj lokal, 0–100 |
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

**admini** (Faza 2)

| Kolona | Tip | Napomena |
| --- | --- | --- |
| id | INT AUTO_INCREMENT PK | |
| email | VARCHAR(100) NOT NULL UNIQUE | za prijavu |
| lozinka_hash | VARCHAR(255) NOT NULL | `password_hash()` |
| kreirano | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | |

**obracuni** (Faza 2) – mjesečni obračun provizije po lokalu. Vrijednosti se upisuju jednom i više se ne mijenjaju (osim statusa).

| Kolona | Tip | Napomena |
| --- | --- | --- |
| id | INT AUTO_INCREMENT PK | |
| biznis_id | INT NOT NULL | FK → biznisi.id |
| mjesec | CHAR(7) NOT NULL | format `GGGG-MM`, npr. `2026-11` |
| broj_kesa | INT NOT NULL | broj preuzetih kesa u tom mjesecu |
| promet | DECIMAL(8,2) NOT NULL | zbir `cijena_popust` preuzetih kesa |
| procenat | DECIMAL(5,2) NOT NULL | procenat lokala u trenutku pravljenja obračuna |
| iznos | DECIMAL(8,2) NOT NULL | `ROUND(promet * procenat / 100, 2)` |
| status | ENUM('neplaceno','placeno') NOT NULL DEFAULT 'neplaceno' | |
| kreirano | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | datum izdavanja |
| placeno | DATETIME NULL | kad je admin označio uplatu |

`UNIQUE KEY (biznis_id, mjesec)`: jedan lokal ima najviše jedan obračun za isti mjesec.

### Ključna pravila u kodu

**Posljednja kesa (Monika, `rezervisi.php`):** količina se smanjuje atomskim upitom, a rezervacija se upisuje samo ako je `$stmt->affected_rows === 1`:

```sql
UPDATE kese SET kolicina = kolicina - 1
WHERE id = ? AND kolicina > 0 AND preuzimanje_do > NOW();
```

Prije toga se provjeri: broj nije blokiran (`blokiran_do IS NULL OR blokiran_do < NOW()`), i ako je kesa objavljena prije manje od 15 minuta, kupac mora imati `preuzeto_zaredom >= 6`.

**Otkazivanje (Monika, `rezervacija.php`):** samo ako je status „rezervisano“ i `NOW() < preuzimanje_od`. Status → „otkazano“, `kolicina = kolicina + 1`.

**Potvrda koda (Lazar, `biznis/panel.php`):** kod se traži samo među rezervacijama kesa **tog** biznisa (`kese.biznis_id = $_SESSION['biznis_id']`) sa statusom „rezervisano“. Status → „preuzeto“, `kupci.preuzeto_zaredom + 1`.

**Nedolasci (Lazar, `includes/nedolasci.php`):** uključuje se na vrhu `ponude.php`, `rezervisi.php`, `rezervacija.php`, `biznis/panel.php`, `biznis/statistika.php` i `admin/panel.php`. Radi redom:
1. Rezervacije „rezervisano“ čije je `kese.preuzimanje_do < NOW()` → `nije_preuzeto`.
2. Tim kupcima `preuzeto_zaredom = 0`.
3. Kupcima sa 3+ rezervacije `nije_preuzeto` u posljednjih 30 dana → `blokiran_do = NOW() + INTERVAL 7 DAY` (ako već nisu blokirani).

**Zaštita biznis stranica:** svaka stranica u `biznis/` (osim `prijava.php`) na vrhu provjerava `$_SESSION['biznis_id']` i preusmjerava na prijavu ako ne postoji. Biznis vidi i mijenja samo svoje kese i rezervacije.

**Statistika (Almedin):** spaseno obroka = broj rezervacija „preuzeto“; ušteđeno = zbir `cijena_prava - cijena_popust` za te rezervacije.

**Mjesec prodaje (Faza 2):** preuzeta kesa pripada mjesecu svog `kese.preuzimanje_do`: `DATE_FORMAT(k.preuzimanje_do, '%Y-%m') = ?`. Ovo pravilo koriste i admin panel, i obračun, i statistika za biznis, da bi brojevi svuda bili isti.

**Provizija (Faza 2):** promet = zbir `kese.cijena_popust` za rezervacije sa statusom „preuzeto“; provizija = `ROUND(promet * procenat / 100, 2)`. Za mjesec koji već ima obračun uvijek se prikazuje iznos iz tabele `obracuni`, a ne ponovo izračunat.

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
│   ├── panel.php        rezervacije + potvrda koda (Lazar; Faza 2: Monika)
│   ├── nova-kesa.php    forma za objavu (Lazar; Faza 2: Monika)
│   └── statistika.php   statistika za biznis (Faza 2: Monika)
├── admin/               (Faza 2)
│   ├── prijava.php      prijava admina (Jovan)
│   ├── odjava.php       odjava admina (Jovan)
│   ├── panel.php        lokali, prodaja po mjesecu, provizija, pravljenje obračuna (Almedin)
│   ├── novi-biznis.php  otvaranje naloga lokalu (Jovan)
│   └── obracun.php      jedan obračun provizije, za štampu (Almedin)
├── includes/
│   ├── db.php           konekcija + funkcija e() (Almedin)
│   ├── nedolasci.php    nedolasci i blokade (Lazar)
│   ├── mjeseci.php      nazivi mjeseci (Faza 2: Almedin)
│   ├── header.php       zaglavlje (Jovana)
│   └── footer.php       podnožje (Jovana)
├── css/
│   ├── style.css        zajednički dizajn (Jovana)
│   ├── ponude.css       (Jovan)
│   ├── rezervacija.css  rezervacija kese i Moja rezervacija (redizajn: Almedin)
│   ├── biznis.css       biznis stranice, prijava admina, novi lokal (Lazar)
│   ├── statistika.css   javna statistika (Almedin)
│   ├── admin.css        (Faza 2: Almedin)
│   └── statistika-biznis.css (Faza 2: Monika)
├── js/
│   ├── ponude.js        (Jovan; Faza 2: Monika)
│   ├── rezervacija.js   (Monika)
│   ├── biznis.js        (Lazar)
│   ├── admin.js         (Faza 2: Jovan)
│   └── obracun.js       (Faza 2: Almedin)
└── slike/               logo, kiflica i njeni slojevi za namig (slike/kiflica/)
```

Stranice u korijenu: `require __DIR__ . '/includes/db.php';`. Stranice u `biznis/` i `admin/`: `require __DIR__ . '/../includes/db.php';`. Uvijek `__DIR__`, da putanje rade i na hostingu.

Probni nalozi za lokale (iz `baza.sql`): `sicilia@`, `trastevere@`, `student@`, `sar@` i `topolica@skorodzabe.me`, svi sa lozinkom `demo1234` (spisak u README-u).
Probni nalog za admina (Faza 2): `admin@skorodzabe.me` / `admin1234`. **Na hostingu se lozinka admina odmah mijenja**, jer je ovaj nalog javan u repou.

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

Redosljed spajanja u Fazi 2: (1) Almedin A1 (baza), sam u Pull Request-u, i poslije njega **svi rade ponovni Import `baza.sql`** → (2) Monika M1 (ne zavisi od baze, može i prije) → (3) Jovan J1 (prijava admina), što prije → (4) ostali zadaci paralelno, svaki u svojoj grani. Pull Request pregleda i spaja Almedin; svoje Pull Request-ove Almedin spaja tek kad ih neko od ostalih pregleda.

---

## 9. Lista zadataka

### Almedin
- [x] Struktura foldera, `.gitignore`, README sa uputstvom
- [x] `baza.sql` (4 tabele + probni podaci: 3 lokala, 6–8 kesa, nekoliko rezervacija)
- [x] `includes/db.php` (konekcija, `utf8mb4`, funkcija `e()`)
- [x] `statistika.php`
- [x] Redizajn izgleda svih stranica (grana `almedin-redizajn`, sekcija 4, CSS)
- [ ] Spajanje, završno testiranje, postavljanje na hosting, QR kod

### Jovana
- [x] `css/style.css` (promjenljive, dugmad, kartice, forme, mobilni prikaz)
- [x] `includes/header.php` i `includes/footer.php`
- [x] `index.php` (ideja, kako radi, za biznise, slogan)

### Jovan
- [x] `ponude.php` (SELECT aktivnih kesa sa podacima o biznisu, predaja u JS)
- [x] `js/ponude.js` (prikaz kartica, pretraga, filter po gradu, sortiranje po cijeni)
- [x] Odbrojavanje do kraja preuzimanja, oznaka „rana ponuda za vjerne kupce“
- [x] `css/ponude.css`

### Monika
- [x] Forma za rezervaciju + `js/rezervacija.js` (validacija imena i telefona)
- [x] `rezervisi.php` (blokada, pravilo 15 minuta, posljednja kesa, kod)
- [x] `rezervacija.php` (prikaz po kodu i telefonu, otkazivanje)

### Lazar
- [x] `biznis/prijava.php`, `biznis/odjava.php` (sesija, `password_verify`)
- [x] `biznis/nova-kesa.php` + `js/biznis.js` (forma i validacija)
- [x] `biznis/panel.php` (moje kese, rezervacije, potvrda koda)
- [x] `includes/nedolasci.php`

### Faza 2 – Almedin (specifikacija u 11.2)
- [x] A1 `baza.sql`: `provizija_procenat`, tabele `admini` i `obracuni`, probni podaci za prošla dva mjeseca, README
- [x] A2 `admin/panel.php` + `css/admin.css`: lokali po mjesecu, izmjena procenta, pravljenje obračuna
- [x] A3 `admin/obracun.php` + `js/obracun.js`: obračun za štampu, „Označi kao plaćeno“

### Faza 2 – Jovan (specifikacija u 11.3)
- [x] J1 `admin/prijava.php`, `admin/odjava.php`: prijava i odjava admina
- [x] J2 `admin/novi-biznis.php` + `js/admin.js`: otvaranje naloga lokalu

### Faza 2 – Monika (specifikacija u 11.4)
- [x] M1 `rezervisi.php`: najviše 2 aktivne rezervacije po broju, najviše 1 po kesi
- [x] M2 `biznis/statistika.php` + `css/statistika-biznis.css` + link „Statistika“ (poslije redizajna u zaglavlju i donjoj traci lokala)
- [x] M3 „Objavi ponovo“: `biznis/panel.php` + `biznis/nova-kesa.php`
- [x] M4 „Otvori u mapama“: `js/ponude.js`

---

## 10. Demo na prezentaciji

1. Lazar se prijavi kao „Sicilia Bakery“ (`sicilia@skorodzabe.me`) i uživo objavi kesu (može preko „Objavi ponovo“). Na listi ponuda pokaže oznaku rane ponude: prvih 15 minuta tu kesu mogu rezervisati samo vjerni kupci.
2. QR kod na platnu → neko iz publike rezerviše jednu od kesa koje su već aktivne poslije Import-a i dobije kod.
3. Jovan pokaže listu: broj slobodnih kesa se smanjio.
4. Monika pokaže „moja rezervacija“.
5. Lazar unese kod → „preuzeto“.
6. Monika pokaže statistiku za biznis „Sicilia Bakery“: prodato, prihod, procenat preuzimanja, provizija.
7. Jovan se prijavi kao admin i otvori nalog novom lokalu.
8. Almedin u admin panelu pokaže lokale i procente provizije, klikne „Napravi obračune“ za prošli mjesec, otvori obračun i sačuva ga kao PDF. Zatim pokaže javnu statistiku.
9. Jovana zatvara: korist za biznise i model zarade (procenat provizije po preuzetoj kesi, mjesečni obračun).

Rezerva: isti demo sa WAMP-a na Almedinovom laptopu.

---

## 11. Faza 2: nadogradnja (Almedin, Jovan i Monika)

> Napomena: probni podaci su poslije Faze 2 zamijenjeni podacima „platforma koja već radi“ (5 lokala, vidi README). Brojevi u testovima ispod odnose se na raniji, manji skup podataka.

Sve iz sekcija 3 i 4 i dalje važi bez izuzetka. Pravila iz sekcije 5 („Mjesec prodaje“ i „Provizija“) koriste svi zadaci ispod, da brojevi u admin panelu, obračunu i statistici za biznis budu isti.

### 11.1 Ko radi šta i redosljed

Fazu 2 rade Almedin, Jovan i Monika. Almedin: baza, admin panel i obračun (A1–A3). Jovan: prijava admina i otvaranje naloga lokalu (J1–J2). Monika: M1–M4.

1. **A1** (Almedin, grana `almedin-baza-faza2`) ide prvi i sam u Pull Request. Poslije spajanja svi rade ponovni Import `baza.sql`.
2. **M1** (Monika, grana `monika-ogranicenje`) ne zavisi od baze i radi se odmah.
3. **J1** (Jovan, grana `jovan-admin-prijava`) odmah poslije A1. Mali je, a A2, A3 i J2 zavise od prijave admina, pa treba da bude spojen što prije.
4. Poslije J1, paralelno: Almedin `almedin-admin-panel` (A2) i `almedin-obracun` (A3); Jovan `jovan-novi-lokal` (J2); Monika `monika-statistika` (M2), `monika-objavi-ponovo` (M3), `monika-mape` (M4).

**Zaštita admin stranica (isto u svim fajlovima u `admin/` osim `prijava.php`):** `session_start()`; `require __DIR__ . '/../includes/db.php';`; ako nema `$_SESSION['admin_id']` → `Location: prijava.php` + `exit`; zatim `SELECT id FROM admini WHERE id = ?` i, ako admin više ne postoji (npr. red je obrisan iz tabele `admini`; Import ga vraća sa istim id-em), `Location: odjava.php` + `exit`. Poruke poslije preusmjerenja idu u `$_SESSION['porukaAdmin']`, a greške u `$_SESSION['greskaAdmin']` (prikaz crveno, klasa `.greska`); obje se prikažu jednom i odmah brišu sa `unset`.

### 11.2 Almedin

**A1 – baza (`baza.sql`, `README.md`)**
- `DROP TABLE IF EXISTS` redom od djeteta ka roditelju: `obracuni`, `rezervacije`, `kupci`, `kese`, `biznisi`, `admini`.
- Kolona `provizija_procenat` ide u sam `CREATE TABLE biznisi` (ne `ALTER`), jer fajl pravi tabele iznova.
- `CREATE TABLE admini` i `CREATE TABLE obracuni` po sekciji 5, sa `FOREIGN KEY (biznis_id) REFERENCES biznisi(id)` i `UNIQUE KEY jedanObracunPoMjesecu (biznis_id, mjesec)`.
- Probni podaci (sva vremena preko `NOW() ± INTERVAL`, kao postojeći):
  - Procenti: Pekara Centar 15.00, Restoran Kod mosta 15.00, Kafić Lungo 10.00 (da se vidi da procenat može biti različit).
  - Admin `admin@skorodzabe.me`, lozinka `admin1234`. Hash se pravi jednom sa `password_hash('admin1234', PASSWORD_DEFAULT)` u privremenom PHP fajlu koji se ne commit-uje, pa se zalijepi u `baza.sql`.
  - **Prije dva mjeseca:** kesa 9 (Pekara, prava 9.00, snižena 3.00, količina 0, `preuzimanje_od/do` = `NOW() - INTERVAL 2 MONTH` i +2 sata) sa 2 rezervacije „preuzeto“. Za taj mjesec gotov obračun: `mjesec` = `DATE_FORMAT(NOW() - INTERVAL 2 MONTH, '%Y-%m')`, broj_kesa 2, promet 6.00, procenat 15.00, iznos 0.90, status `placeno`, `placeno` = `NOW() - INTERVAL 1 MONTH`.
  - **Prošli mjesec (bez obračuna, za live demo):** kesa 10 (Pekara, prava 9.00, snižena 3.00, količina 1) sa 3 rezervacije „preuzeto“ i 1 „nije_preuzeto“; kesa 11 (Kafić, prava 7.20, snižena 2.40, količina 0) sa 2 rezervacije „preuzeto“. `preuzimanje_do` = `NOW() - INTERVAL 1 MONTH`.
  - Rezervacije koriste brojeve koji već postoje u `kupci`.
- U README dodati probni nalog admina i napomenu da se njegova lozinka na hostingu odmah mijenja.
- Test: Import bez greške; sve postojeće stranice rade kao prije.

**A2 – pregled lokala i pravljenje obračuna (`admin/panel.php`, `css/admin.css`)**
- Poslije zaštite: `require_once __DIR__ . '/../includes/nedolasci.php';`, da istekle rezervacije budu „nije_preuzeto“ prije brojanja.
- Izbor mjeseca: GET `mjesec` u formatu `GGGG-MM`, provjera `preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mjesec) === 1` i da je mjesec u padajućem meniju (`array_key_exists`), inače tekući mjesec. Padajući meni sa tekućim i 11 prethodnih mjeseci, napravljen u PHP-u petljom sa `DateTimeImmutable`.
- Prvo `SELECT` svih lokala, pa za svaki lokal u `foreach` prepared upiti za izabrani mjesec. Kolone tabele:
  - Lokal (naziv, grad, tip) · Procenat · Objava (redovi u `kese`) · Preuzeto · Promet · Provizija · Obračun.
  - Provizija: ako obračun za taj mjesec postoji → `iznos` iz `obracuni`; inače izračun po sekciji 5 uz oznaku „procjena“.
  - Obračun: ako postoji → link `obracun.php?id=…` i status „Plaćeno“/„Neplaćeno“; inače „—“.
  - Prikazuju se svi lokali, i oni sa 0.
- Ispod tabele: ukupan promet i ukupna provizija za mjesec.
- **Izmjena procenta:** u svakom redu mala POST forma (`akcija=procenat`, `biznisId`, `procenat`, skriveno `mjesec`). Server: `is_numeric`, 0–100; `UPDATE biznisi SET provizija_procenat = ? WHERE id = ?`; poruka; `Location: panel.php?mjesec=…`. Uz polje tekst: „Novi procenat važi za obračune koji se tek prave.“
- **Pravljenje obračuna:** dugme „Napravi obračune za …“ vidi se samo kad je izabrani mjesec prije tekućeg. POST `akcija=obracuni`, `mjesec`; server ponovo provjerava format i da je mjesec prošao. Jedan upit:
  ```sql
  INSERT IGNORE INTO obracuni (biznis_id, mjesec, broj_kesa, promet, procenat, iznos)
  SELECT b.id, ?, COUNT(*), SUM(k.cijena_popust), b.provizija_procenat,
         ROUND(SUM(k.cijena_popust) * b.provizija_procenat / 100, 2)
  FROM rezervacije r
  JOIN kese k ON k.id = r.kesa_id
  JOIN biznisi b ON b.id = k.biznis_id
  WHERE r.status = 'preuzeto' AND DATE_FORMAT(k.preuzimanje_do, '%Y-%m') = ?
  GROUP BY b.id, b.provizija_procenat
  ```
  `$stmt->affected_rows` = broj novih obračuna → poruka „Napravljeno obračuna: N“. Ponovni klik ne pravi duplikate (`UNIQUE` + `INSERT IGNORE`). Lokal bez preuzetih kesa ne dobija obračun.
- Linkovi: „Novi lokal“ → `novi-biznis.php` (Jovanov J2), „Odjava“ → `odjava.php` (Jovanov J1). Poslije redizajna oba su u admin zaglavlju (`includes/header.php`, `$uloga = 'admin'`), ne u samom panelu.
- Zaglavlje: `$putanjaDoKorijena = '../'`, `$dodatniCss = 'admin.css'`. Stil poruka `.poruka` i `.greska` je poslije redizajna u `css/style.css`.
- Mobilni prikaz: tabela u omotaču sa `overflow-x: auto`.

**A3 – obračun za štampu (`admin/obracun.php`, `js/obracun.js`, `css/admin.css`)**
- GET `id` (`FILTER_VALIDATE_INT`); `SELECT` obračuna sa podacima lokala; ako ne postoji → poruka i link nazad.
- Sadržaj:
  - naslov „Obračun provizije“, broj `OP-{mjesec}-{biznis_id}` (npr. `OP-2026-11-1`), datum izdavanja iz `kreirano`;
  - izdavalac: SkoroDzabe, Podgorica; primalac: naziv, adresa, grad i email lokala;
  - period: naziv mjeseca i godina (niz naziva mjeseci u PHP-u, npr. „novembar 2026.“);
  - stavke: preuzete kese tog lokala u tom mjesecu (datum preuzimanja, opis, snižena cijena);
  - zbir: broj kesa, promet, procenat, **iznos za uplatu**, sve iz reda u `obracuni` (ne računa se ponovo);
  - status i, ako je plaćeno, datum uplate;
  - napomena na dnu: „Ovo je obračun provizije platforme, a ne fiskalni račun.“
- Dugme „Štampaj / sačuvaj kao PDF“: u `js/obracun.js` `addEventListener('click', ...)` koji poziva `window.print()`.
- Forma „Označi kao plaćeno“ (POST, samo dok je neplaćeno): `UPDATE obracuni SET status = 'placeno', placeno = NOW() WHERE id = ? AND status = 'neplaceno'`, zatim preusmjerenje na isti obračun.
- Zaglavlje: `$dodatniCss = 'admin.css'`. U `css/admin.css`: `@media print` sakriva zaglavlje, podnožje, dugmad i forme; crni tekst na bijelom; tabela preko cijele širine.

### 11.3 Jovan

**J1 – prijava i odjava admina (`admin/prijava.php`, `admin/odjava.php`)**
- Isti tok kao `biznis/prijava.php`: `session_start()` prije ispisa; ako `$_SESSION['admin_id']` postoji → `panel.php`; POST `email` i `lozinka`; `SELECT id, lozinka_hash FROM admini WHERE email = ?`; `password_verify`; `session_regenerate_id(true)`; ista poruka za pogrešan email i pogrešnu lozinku.
- Odjava briše samo `$_SESSION['admin_id']` (`unset`), ne cijelu sesiju, da se ne odjavi i biznis prijavljen u istom pregledaču. Zatim `Location: prijava.php`.
- Na vrhu svake druge admin stranice: `session_start()`, `db.php`, provjera `admin_id` → inače `prijava.php` + `exit`; zatim provjera da admin još postoji u bazi (kao u `biznis/panel.php`) → inače `odjava.php`.
- Link ka adminu se **ne** stavlja u javno zaglavlje; admin otvara `/admin/prijava.php` direktno.
- Zaglavlje: `$putanjaDoKorijena = '../'`, `$dodatniCss = 'biznis.css'` (forma, greške i poruke već postoje tamo; Jovan ne pravi novi CSS).
- Poruke poslije preusmjerenja: `$_SESSION['porukaAdmin']` (ne `poruka`, jer nju koristi biznis panel), a greške `$_SESSION['greskaAdmin']`.
- Dok A2 nije spojen, uspješna prijava vodi na `panel.php` koji još ne postoji (404). To je očekivano; prijava se provjerava i time što ponovno otvaranje `prijava.php` odmah preusmjerava dalje.
- Test: pogrešna lozinka; tačna lozinka; odjava admina ne odjavljuje lokal u istom pregledaču.

**J2 – otvaranje naloga lokalu (`admin/novi-biznis.php`, `js/admin.js`)**
- Zaglavlje: `$putanjaDoKorijena = '../'`, `$dodatniCss = 'biznis.css'`.
- Polja: naziv (1–100 znakova), tip (`select`: pekara, restoran, kafić), adresa (1–150), grad (1–50), email (`filter_var(..., FILTER_VALIDATE_EMAIL)`, do 100), početna lozinka (najmanje 8 znakova), procenat (podrazumijevano 15, 0–100).
- PHP provjera redom, prva greška prekida (kao `biznis/nova-kesa.php`). Ista provjera u `js/admin.js` (Jovanov fajl): polje po polje, `alert` + `return`.
- Prije upisa `SELECT id FROM biznisi WHERE email = ?` → „Lokal sa tim emailom već postoji.“
- `INSERT` prepared, `lozinka_hash = password_hash($lozinka, PASSWORD_DEFAULT)`.
- Poslije: poruka „Nalog otvoren: {naziv}. Pošalji lokalu email i početnu lozinku.“ i `Location: panel.php`. Lozinka se nigdje ne ispisuje.
- Test: novi lokal se prijavi na `biznis/prijava.php` i objavi kesu.

### 11.4 Monika

**M1 – ograničenje rezervacija (`rezervisi.php`)**
- Konstanta `const MAKS_AKTIVNIH_REZERVACIJA = 2;`
- Mjesto: poslije provjere blokade, prije pravila rane ponude, u istom lancu `if ($greska === '')`. Koristi već normalizovan `$telefon`.
- Upit 1: broj rezervacija sa `telefon = ? AND kesa_id = ? AND status = 'rezervisano'`; ako je veći od 0 → „Već imaš aktivnu rezervaciju za ovu kesu. Kod možeš vidjeti na stranici Moja rezervacija.“
- Upit 2: broj rezervacija sa `telefon = ? AND status = 'rezervisano'`; ako je `>= MAKS_AKTIVNIH_REZERVACIJA` → „Već imaš 2 aktivne rezervacije. Preuzmi ili otkaži jednu prije nove.“
- `includes/nedolasci.php` je već uključen na vrhu, pa istekle rezervacije više nijesu „rezervisano“ i ne računaju se. Otkazane se ne računaju.
- Samo u PHP-u; JS ne zna za postojeće rezervacije.
- Test: isti broj na istoj kesi dvaput; isti broj na tri različite kese; otkaži jednu pa rezerviši ponovo.

**M2 – statistika za biznis (`biznis/statistika.php`, `css/statistika-biznis.css`, link „Statistika“)**
- Zaštita i početak kao u `biznis/panel.php`: `session_start()`, `db.php`, provjera `biznis_id`, `require_once` nedolasci, provjera da lokal postoji.
- Period: GET `period` = `ovaj` (podrazumijevano), `prosli` ili `ukupno`; nepoznata vrijednost → `ovaj`. Mjeseci se računaju sa `DateTimeImmutable('first day of this month')` i `modify('-1 month')`, format `Y-m`. Uslov u upitima: `DATE_FORMAT(k.preuzimanje_do, '%Y-%m') BETWEEN ? AND ?`; za mjesec su obje granice isti mjesec, za `ukupno` su `0000-01` i `9999-12`.
- Kartice sa brojkama (svi upiti filtriraju `k.biznis_id = ?`):
  1. Preuzete kese (= spaseni obroci).
  2. Prihod lokala: zbir `cijena_popust` preuzetih.
  3. Ušteda kupcima: zbir `cijena_prava - cijena_popust` preuzetih.
  4. Nedolasci (`nije_preuzeto`) i otkazivanja (`otkazano`).
  5. Procenat preuzimanja: preuzeto / (preuzeto + nije_preuzeto) × 100, zaokruženo na cijeli broj; ako je imenilac 0 → „—“.
  6. Neprodato: zbir `kese.kolicina` za kese lokala u periodu kojima je `preuzimanje_do < NOW()`.
  7. Provizija (samo za `ovaj` i `prosli`): ako obračun za taj mjesec postoji → `iznos` i status; inače procjena po sekciji 5 uz tekst „procjena, obračun se pravi poslije kraja mjeseca“. Za `ukupno`: zbir svih obračuna lokala i koliko je od toga plaćeno.
- Tabela „Moji obračuni“: svi redovi iz `obracuni` za taj lokal, najnoviji prvi (mjesec, broj kesa, promet, procenat, iznos, status). Lokal ne vidi admin stranicu `obracun.php`.
- Iznosi: `number_format(..., 2, ',', '') . ' €'`, svaki ispis kroz `e()`. Izgled kartica kao u `css/statistika.css`, samo sa postojećim promjenljivim iz `style.css`.
- Link „Statistika“: prvobitno u `biznis/panel.php` pored „Objavi novu kesu“. Poslije redizajna je u zaglavlju lokala (desktop) i u donjoj traci (telefon), na svim stranicama u `biznis/`, a ne u samom panelu.
- Test sa probnim podacima (Pekara, prošli mjesec): 3 preuzete, prihod 9,00 €, ušteda 18,00 €, 1 nedolazak, 75%, neprodato 1, procjena provizije 1,35 €; u tabeli obračun od prije dva mjeseca: 0,90 €, plaćeno.

**M3 – „Objavi ponovo“ (`biznis/panel.php`, `biznis/nova-kesa.php`)**
- U dijelu „Moje kese“ svaka kartica dobija link „Objavi ponovo“ → `nova-kesa.php?kopija={id}`.
- U `nova-kesa.php`, za GET `kopija` (`FILTER_VALIDATE_INT`): `SELECT ... FROM kese WHERE id = ? AND biznis_id = ?`, pa se tuđa kesa ne može kopirati. Ako postoji, popunjavaju se opis, prava i snižena cijena. Količina ostaje prazna, jer se u bazi čuva samo preostala količina.
- Vremena preuzimanja: isti sati i minuti kao u originalu, za danas; ako je današnji kraj već prošao, za sutra. Format `FORMAT_POLJA`.
- Forma se šalje kao i do sada, sa svim postojećim provjerama; novi način upisa se ne pravi.
- Test: kopija svoje kese; `?kopija=` sa id-em tuđe kese daje praznu formu.

**M4 – „Otvori u mapama“ (`js/ponude.js`)**
- U `napraviKarticu`, odmah poslije reda sa adresom, element `a` sa tekstom „Otvori u mapama“.
- `href` = `'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(kesa.adresa + ', ' + kesa.grad + ', Crna Gora')`; `target = '_blank'`, `rel = 'noopener'`.
- `encodeURIComponent` je potreban zbog razmaka i slova č, ć, š, ž, đ u adresi; objasniti ga pri odbrani.

### 11.5 Kad je zadatak gotov

- Radi na `http://localhost/SkoroDzabe/...`, konzola (F12) bez grešaka, provjeren prikaz na telefonu (do 600 px).
- Svaki ispis kroz `e()`, svaki upit sa spoljnim podatkom kao prepared statement, svaka izmjena podataka preko POST-a i preusmjerenja.
- Član tima umije objasniti svaku liniju.
- Zadatak je označen sa `[x]` u sekciji 9, a Pull Request je otvoren za svoju granu.
