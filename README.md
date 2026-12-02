# SkoroDzabe

„Hljeb se ne baca“

Web aplikacija na kojoj pekare, restorani i kafići pred zatvaranje prodaju hranu koja im je ostala, po sniženoj cijeni. Kupac rezerviše kesu i plaća pri preuzimanju. PHP, MySQL, JavaScript, CSS.

Plan projekta, podjela posla i pravila pisanja koda su u [PLAN.md](PLAN.md).

## Pokretanje na svom računaru

1. Instaliraj i pokreni **WAMP** (ikonica mora biti zelena).
2. Kloniraj repo u `C:\wamp64\www\SkoroDzabe`:
   ```
   git clone https://github.com/almd0m/SkoroDzabe.git C:\wamp64\www\SkoroDzabe
   ```
3. Otvori phpMyAdmin (`http://localhost/phpmyadmin`), korisnik `root`, bez lozinke.
4. Napravi bazu ručno: **New** → ime `skorodzabe` → kodiranje `utf8mb4_unicode_ci` → **Create**.
5. Lijevo izaberi bazu `skorodzabe` → **Import** → izaberi fajl `baza.sql` → **Import**.
6. Otvori `http://localhost/SkoroDzabe/` (ne preko Live Servera).

Probni nalog za biznis: `pekara@skorodzabe.me` / `demo1234`. Istu lozinku imaju i `restoran@skorodzabe.me` i `kafic@skorodzabe.me`.

## Ponovni Import baze

- Probna vremena (preuzimanje, objava kese) računaju se od trenutka Import-a, pa **probni podaci zastare za par sati**: kese više nijesu aktivne, a rezervacije prelaze u nedolaske. Tada samo ponovo uradi Import `baza.sql` (korak 5).
- Isto važi kad se `baza.sql` promijeni na `main`: poslije pull-a svi rade ponovni Import.
- Import briše sve tabele i vraća probne podatke na početak, pa se gubi sve što je upisano ručno.

## Postavljanje na hosting

1. Na hostingu napravi bazu (ime određuje hosting, npr. `if0_12345_skorodzabe`) sa kodiranjem `utf8mb4_unicode_ci`.
2. U phpMyAdmin-u hostinga izaberi tu bazu i uradi Import `baza.sql`.
3. U `includes/db.php` **na serveru** upiši podatke hostinga (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
4. Pri svakom sljedećem postavljanju fajlova **ne prepisuj `includes/db.php` na serveru**, jer bi se vratile lokalne vrijednosti (`root`, bez lozinke) i sajt ne bi radio.
5. Podaci hostinga se nikad ne commit-uju.
