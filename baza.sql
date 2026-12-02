-- SkoroDzabe: šema baze i probni podaci
--
-- Bazu (npr. skorodzabe, utf8mb4_unicode_ci) prvo napraviti ručno u phpMyAdmin-u,
-- izabrati je lijevo, pa ovdje uraditi Import.
-- Ponovni Import briše sve tabele i vraća probne podatke na početak.

SET NAMES utf8mb4;

-- Probna vremena se računaju od trenutka Import-a, po vremenu u Podgorici
-- (zimi +01:00, ljeti +02:00). Ovako su tačna i na hostingu koji radi po UTC-u.
SET time_zone = '+01:00';

DROP TABLE IF EXISTS rezervacije;
DROP TABLE IF EXISTS kupci;
DROP TABLE IF EXISTS kese;
DROP TABLE IF EXISTS biznisi;

CREATE TABLE biznisi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  naziv VARCHAR(100) NOT NULL,
  tip ENUM('pekara', 'restoran', 'kafic') NOT NULL,
  adresa VARCHAR(150) NOT NULL,
  grad VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  lozinka_hash VARCHAR(255) NOT NULL,
  kreirano DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kese (
  id INT AUTO_INCREMENT PRIMARY KEY,
  biznis_id INT NOT NULL,
  opis VARCHAR(255) NOT NULL,
  cijena_prava DECIMAL(6,2) NOT NULL,
  cijena_popust DECIMAL(6,2) NOT NULL,
  kolicina INT NOT NULL,
  preuzimanje_od DATETIME NOT NULL,
  preuzimanje_do DATETIME NOT NULL,
  kreirano DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (biznis_id) REFERENCES biznisi(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kupci (
  telefon VARCHAR(20) PRIMARY KEY,
  preuzeto_zaredom INT NOT NULL DEFAULT 0,
  blokiran_do DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rezervacije (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kesa_id INT NOT NULL,
  ime_kupca VARCHAR(60) NOT NULL,
  telefon VARCHAR(20) NOT NULL,
  kod CHAR(4) NOT NULL,
  status ENUM('rezervisano', 'preuzeto', 'otkazano', 'nije_preuzeto') NOT NULL DEFAULT 'rezervisano',
  kreirano DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kesa_id) REFERENCES kese(id),
  FOREIGN KEY (telefon) REFERENCES kupci(telefon)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Probni podaci

-- Svi lokali imaju lozinku demo1234.
INSERT INTO biznisi (id, naziv, tip, adresa, grad, email, lozinka_hash) VALUES
(1, 'Pekara Centar', 'pekara', 'Ulica slobode 12', 'Podgorica', 'pekara@skorodzabe.me', '$2y$10$0FDOL8QRP/ZsvPmHqwnA6uBzYCTLkOFhf2jcm2AMLXUmLJpFcXUE2'),
(2, 'Restoran Kod mosta', 'restoran', 'Njegoševa 5', 'Nikšić', 'restoran@skorodzabe.me', '$2y$10$0FDOL8QRP/ZsvPmHqwnA6uBzYCTLkOFhf2jcm2AMLXUmLJpFcXUE2'),
(3, 'Kafić Lungo', 'kafic', 'Obala 3', 'Bar', 'kafic@skorodzabe.me', '$2y$10$0FDOL8QRP/ZsvPmHqwnA6uBzYCTLkOFhf2jcm2AMLXUmLJpFcXUE2');

INSERT INTO kese (id, biznis_id, opis, cijena_prava, cijena_popust, kolicina, preuzimanje_od, preuzimanje_do, kreirano) VALUES
-- Obična aktivna kesa.
(1, 1, '2 bureka sa sirom, 3 kifle, 1 jogurt', 9.00, 3.00, 3, NOW() + INTERVAL 1 HOUR, NOW() + INTERVAL 3 HOUR, NOW() - INTERVAL 2 HOUR),
-- Rasprodata kesa: za pravilo posljednje kese.
(2, 1, '1 hljeb, 4 pereca, 2 krofne', 6.00, 2.00, 0, NOW() + INTERVAL 1 HOUR, NOW() + INTERVAL 3 HOUR, NOW() - INTERVAL 3 HOUR),
-- Objavljena prije 5 minuta: rana ponuda samo za vjerne kupce.
(3, 1, '3 parčeta pice, 2 pogačice', 7.50, 2.50, 2, NOW() + INTERVAL 2 HOUR, NOW() + INTERVAL 4 HOUR, NOW() - INTERVAL 5 MINUTE),
(4, 2, '10 ćevapa, 1 lepinja, kajmak', 12.00, 4.00, 2, NOW() + INTERVAL 30 MINUTE, NOW() + INTERVAL 2 HOUR, NOW() - INTERVAL 1 HOUR),
-- Preuzimanje je prošlo prije sat vremena, a jedna rezervacija je i dalje „rezervisano“: za nedolaske.
(5, 2, '2 porcije sarme, 1 šopska salata', 11.00, 3.70, 0, NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 5 HOUR),
(6, 3, '2 kroasana, 2 mafina, 1 sok', 7.20, 2.40, 4, NOW() + INTERVAL 1 HOUR, NOW() + INTERVAL 2 HOUR, NOW() - INTERVAL 1 HOUR),
(7, 3, '3 parčeta torte, 2 kolača', 10.50, 3.50, 1, NOW() + INTERVAL 2 HOUR, NOW() + INTERVAL 4 HOUR, NOW() - INTERVAL 30 MINUTE),
-- Jučerašnja kesa, već završena.
(8, 3, '4 sendviča, 2 jogurta', 12.00, 4.00, 0, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 2 HOUR, NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR);

INSERT INTO kupci (telefon, preuzeto_zaredom, blokiran_do) VALUES
-- Vjerni kupac (6 preuzimanja zaredom).
('+38268333444', 6, NULL),
('+38267111222', 1, NULL),
-- Blokiran kupac: ne može rezervisati još 5 dana.
('+38269555666', 0, NOW() + INTERVAL 5 DAY),
('+38267777888', 2, NULL);

INSERT INTO rezervacije (kesa_id, ime_kupca, telefon, kod, status, kreirano) VALUES
(8, 'Marko', '+38268333444', '4821', 'preuzeto', NOW() - INTERVAL 1 DAY - INTERVAL 2 HOUR),
(8, 'Ana', '+38267111222', '1593', 'preuzeto', NOW() - INTERVAL 1 DAY - INTERVAL 2 HOUR),
(8, 'Petar', '+38269555666', '7710', 'nije_preuzeto', NOW() - INTERVAL 1 DAY - INTERVAL 1 HOUR),
(5, 'Marko', '+38268333444', '6182', 'preuzeto', NOW() - INTERVAL 4 HOUR),
-- Nedolazak koji includes/nedolasci.php treba da prepozna.
(5, 'Ivana', '+38267777888', '3046', 'rezervisano', NOW() - INTERVAL 4 HOUR),
-- Aktivna rezervacija: za potvrdu koda u panelu i za otkazivanje.
(1, 'Ana', '+38267111222', '2457', 'rezervisano', NOW() - INTERVAL 1 HOUR),
(4, 'Ivana', '+38267777888', '9364', 'otkazano', NOW() - INTERVAL 50 MINUTE),
(6, 'Marko', '+38268333444', '5820', 'rezervisano', NOW() - INTERVAL 20 MINUTE);
