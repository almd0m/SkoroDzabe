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

Probni nalog za admina: `admin@skorodzabe.me` / `admin1234`, prijava na `http://localhost/SkoroDzabe/admin/prijava.php`. Link ka adminu nije u zaglavlju sajta, adresa se otvara direktno.

## Probni podaci za obračune

- Pekara Centar ima kese i prije dva mjeseca (sa već plaćenim obračunom od 0,90 €) i prošlog mjeseca (3 preuzete, 1 nedolazak, 1 neprodata, bez obračuna, da se obračun napravi na demo-u).
- Kafić Lungo ima procenat provizije 10%, a ostali lokali 15%.
- Za provjeru brojeva po mjesecima koristi **Pekaru Centar**: njeni brojevi za prošli mjesec su uvijek isti.
- Ako se Import radi **1. u mjesecu**, jučerašnja kesa Kafića i kesa Restorana kojoj je preuzimanje završilo prije sat vremena padaju u prošli mjesec, pa se brojevi Kafića i Restorana za prošli mjesec povećaju. To je očekivano, nije greška.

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
6. **Odmah poslije Import-a promijeni lozinku admina**, jer je `admin1234` javna u repou:
   - na svom računaru napravi hash nove lozinke u terminalu:
     ```
     C:\wamp64\bin\php\php8.2.36\php.exe -r "echo password_hash('NOVA_LOZINKA', PASSWORD_DEFAULT);"
     ```
   - u phpMyAdmin-u hostinga, tabela `admini` → red `admin@skorodzabe.me` → **Edit** → u `lozinka_hash` zalijepi novi hash → **Go**;
   - novu lozinku ne upisuj nigdje u repo.
7. **Na dan prezentacije** uradi Import `baza.sql` 30–60 minuta prije demo-a, da probne kese budu aktivne, a zatim ponovo promijeni lozinku admina (korak 6), jer Import vraća `admin1234`.
8. Niko ne klikće „Napravi obračune“ prije demo-a: obračun za prošli mjesec pravi se uživo, a drugi put se ne može napraviti (dugme bi dalo „Napravljeno obračuna: 0“).
