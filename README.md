<div align="center">

<img src="docs/images/faktivo-brand.svg" width="820" alt="Faktivo by Brendigo — poslovanje bez komplikacija">

# Računi i poslovanje na jednom mjestu

**Hrvatska web aplikacija za obrtnike, samostalne djelatnosti i mala poduzeća.**

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Jezik](https://img.shields.io/badge/Jezik-hrvatski-176D5B)
[![Provjere](https://github.com/bren-wp/Fiskalizacija/actions/workflows/test.yml/badge.svg)](https://github.com/bren-wp/Fiskalizacija/actions/workflows/test.yml)
![Licenca](https://img.shields.io/badge/Licenca-MIT-176D5B)

[Što Faktivo nudi](#što-faktivo-nudi) · [Instalacija](#instalacija) · [Razvoj i integracije](#razvoj-i-integracije)

</div>

Faktivo objedinjuje pripremu poslovnih dokumenata, klijente, proizvode, dobavljače, naplate i troškove. Prilagođen je hrvatskom poslovanju, s jedinstvenim radnim prostorom na računalu i mobitelu.

> **Dostupnost:** v0.23.0-alpha — razvojna verzija. Namijenjena isključivo izoliranom testnom okruženju. Zakonsko izdavanje i fiskalizacija stvarnih računa, službena razmjena eRačuna i naplata pretplata nisu dostupni. Ne unosite stvarne poslovne podatke.

## Što Faktivo nudi

| | Poslovni moduli |
|---|---|
| 🧾 **Dokumenti** | Nacrti računa, numerirane ponude i zaključane interne pripreme |
| 👥 **Kontakti** | Klijenti, dobavljači, proizvodi i usluge |
| 💳 **Naplata** | Evidencija vanjskih potraživanja, uplata, predujmova, odobrenja i povrata |
| 📅 **Rasporedi** | Mjesečno generiranje periodičnih nacrta |
| 📥 **Ulazni dokumenti** | Ručni uvoz UBL računa i odobrenja (381), arhiviranje i interna obrada |
| 📊 **Pregledi** | Mjesečne i godišnje radne evidencije i CSV izvoz |
| 🔎 **KPD** | Hrvatski opisni katalog za 2025.–2026. i izmjene za 2027. |
| 🔐 **Pristup** | Poslovne uloge, TOTP i odvojena administracija platforme |

Radne evidencije nisu službeni porezni obrasci. Prikazane mogućnosti zahtijevaju uspješnu integracijsku provjeru prije produkcijske uporabe.

## Izgled aplikacije

![Arhitektura Faktivo](docs/images/faktivo-architecture.svg)

Grafički pregled modula, nije snimka zaslona.

<!-- verified-screenshots:start -->

Stvarne snimke pokrenute aplikacije s isključivo testnim podacima (GitHub Actions).

### Prijava

<img src="docs/screenshots/01-prijava.png" alt="Prijava" width="900">

### Nadzorna ploča

<img src="docs/screenshots/02-pregled.png" alt="Nadzorna ploča" width="900">

### Dokumenti

<img src="docs/screenshots/03-dokumenti.png" alt="Dokumenti" width="900">

### KPD šifrarnik

<img src="docs/screenshots/04-kpd.png" alt="KPD šifrarnik" width="900">

### Mobilni prikaz

<img src="docs/screenshots/05-mobilni-pregled.png" alt="Mobilni prikaz" width="320">

<!-- verified-screenshots:end -->

## Instalacija

**Preduvjeti:** PHP 8.3+ (64-bit), MySQL 8.4, PDO MySQL, DOM, SOAP, cURL, mbstring, OpenSSL, Sodium, Composer, HTTPS i CLI pristup.

1. Klonirajte repozitorij.
2. U praznu testnu bazu uvezite `database/schema.sql`.
3. Kopirajte `config.example.php` u privatni `config.php` i unesite pristupne podatke.
4. Iz korijena projekta izvršite `composer install --no-interaction`.
5. Kreirajte početnog korisnika putem `bin/provision.php` (lozinka kroz STDIN, ne argument naredbe).
6. Postavite web document root na **public/**. Konfiguracija, certifikati, baza i sigurnosne kopije moraju ostati izvan javnog direktorija.

```bash
git clone https://github.com/bren-wp/Fiskalizacija.git
cd Fiskalizacija
composer install --no-interaction
php bin/readiness.php
php -S 127.0.0.1:8080 -t public
```

Ugrađeni PHP poslužitelj koristi se samo lokalno. Detaljniji postupci: [instalacija i prethodne verzije](docs/DEVELOPMENT-HISTORY.md).

## Razvoj i integracije

| Sloj | Direktorij / komponenta |
|---|---|
| HTTP sučelje | `public/` |
| Poslovna logika i autorizacija | `app/` |
| Instalacija, rasporedi i održavanje | `bin/` |
| SQL i nedestruktivne migracije | `database/` |
| CIS, UBL i KPD izvori | `resources/` |
| Integracijski alati i provjere | `tools/`, `integration/`, `tests/` |

```bash
php tests/run.php
find app public bin tests -name '*.php' -print0 | xargs -0 -n1 php -l
node --check public/assets/app.js
python3 tools/verify_bundles.py
docker compose -f integration/compose.yaml up --build --abort-on-container-exit --exit-code-from verify
```

**Fiskalizacija:** CIS EDUC, XMLDSig RSA-SHA256 i UBL 2.1 tehnička priprema, uz blokirano produkcijsko slanje. Priloženi PROD WSDL upućuje na testni servis. Stvarni EDUC certifikat, prihvat JIR-a, HR CIUS/EXT i razmjena preko informacijskog posrednika zahtijevaju zasebnu provjeru.

- [EDUC konfiguracija](docs/EDUC.md)
- [Plan integracija](docs/INTEGRATIONS.md)
- [Nadogradnje i sigurnosne kopije](docs/DEVELOPMENT-HISTORY.md)
- [Status v0.23.0](docs/RELEASE-0.23.0.md)
- [Prethodno izdanje v0.22.0](docs/RELEASE-0.22.0.md)
- [Prethodno izdanje v0.21.0](docs/RELEASE-0.21.0.md)
- [Prethodno izdanje v0.20.0](docs/RELEASE-0.20.0.md)
- [Prethodno izdanje v0.19.0](docs/RELEASE-0.19.0.md)
- [Prethodno izdanje v0.18.0](docs/RELEASE-0.18.0.md)
- [Prethodno izdanje v0.17.0](docs/RELEASE-0.17.0.md)
- [Prethodno izdanje v0.16.0](docs/RELEASE-0.16.0.md)
- [Razvojna izdanja](https://github.com/bren-wp/Fiskalizacija/releases)
- [Službeni izvori Porezne uprave](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci)

## Nadogradnja i sigurnost

Prije zamjene koda izradite i provjerite sigurnosnu kopiju baze, konfiguracije i ključeva u izoliranom okruženju. Pokrenite `php bin/upgrade.php` nad testnom kopijom. Ne uključujte produkcijski promet prije prihvatnih testova. Nikada ne pohranjujte certifikate, pristupne podatke ni korisničke dokumente u javni repozitorij.

Izvor KPD podataka: Državni zavod za statistiku, KPD 2025 i izmjene NN 119/2026. Izvorne sheme zadržavaju pripadajuće uvjete korištenja; MIT licenca repozitorija odnosi se na vlastiti kod.

<div align="center">

**faktivo. by Brendigo** · Poslovanje bez komplikacija.

[MIT licenca](LICENSE)

</div>

[Tehnička dokumentacija F1/F2](docs/FISCALIZATION.md)
