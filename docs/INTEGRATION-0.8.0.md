# Integracijski postupak — v0.8.0-alpha

Ovo je razvojno izdanje. Produkcijsko izdavanje i fiskalizacija ostaju blokirani. Ne koristiti stvarne podatke, produkcijske certifikate ni produkcijski endpoint. Službeni paketi pronađeni su na javnim stranicama, ali lokalni mrežni pokušaji nisu uspjeli (vidjeti zapis u `verification/official-download-0.8.0.json`).

## Službeni izvori

- [F1 specifikacija v2.7 i WSDL EDUC/PROD v1.10](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci).
- [F2: UBL, hrvatski validator i CIUS](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun).
- [Fiskalizacija eRačuna i eIzvještavanje](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna).
- [KLASUS](https://web.dzs.hr/App/klasus/default.aspx?lang=hr), [KPD NN 151/2024](https://narodne-novine.nn.hr/clanci/sluzbeni/full/2024_12_151_2491.html) i [izmjene s početkom primjene 1.1.2027., NN 119/2026](https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html).

### Pribavljanje shema

Na računalu s mrežnim pristupom pokrenuti `python3 tools/official_sources.py /private/faktivo-sources-20261204` (roditeljski direktorij mora postojati; odredište ne smije postojati). Alat preuzima šest izvora, provjerava TLS i dopuštene domene, zapisuje SHA-256, popis članova ZIP arhiva i greške. Arhive ne raspakirava niti aktivira. Datoteke `.bin` zadržavaju stvarne bajtove bez pretpostavke o formatu. Provjeriti da su primljene ispravne verzije prema službenim izvorima; hash nastao nakon preuzimanja nije dokaz autentičnosti. Ako URL više nije dostupan, preuzeti datoteku ručno putem službene stranice; ne koristiti neslužbenu zamjenu.

Pregledati i sigurno raspakirati pakete u privatni direktorij. Sačuvati strukturu svih lokalnih XSD importa. Na računalu s Python 3.9+ i lxml pokrenuti `python3 tools/schema_verify.py /private/schemas /private/schemas/FiskalizacijaSchema.xsd /private/test-request.xml` (naziv XSD prilagoditi stvarnom paketu). Neovisni alat provjerava lokalne importe, ograničava pristup datotekama unutar odobrenog korijena i bilježi hash svih korištenih shema. XSD prolaz ne znači prolaz hrvatskog Schematrona. Za HR CIUS/EXT potreban je odgovarajući izvršni mehanizam prema stvarnom službenom validatoru i potpuni testovi pravila. Ne koristiti samo XSD za deklariranje pravne usklađenosti. Integracija službenog Schematrona još nije izvršena.

## MySQL i XMLDSig testno okruženje

`docker compose -f integration/compose.yaml up --build --abort-on-container-exit --exit-code-from verify`

Zahtijeva Docker, Compose i internet za slike te Composer ovisnosti. Stvara odvojenu prolaznu bazu `faktivo_ci`, bez objave porta. Kod se kopira u privremeni radni direktorij; izvorni projekt montiran je samo za čitanje, privatna konfiguracija ne kopira se u radni direktorij. Ne montirati produkcijsku konfiguraciju ili certifikate. Testovi odbijaju bazu koja nije prazna ili se ne zove `faktivo_ci`. Obavezno provjeriti izlazni status; preskočeni PHP testovi uzrokuju neuspjeh provjere. Po završetku: `docker compose -f integration/compose.yaml down`. Slike i Composer ovisnosti nisu zaključani digestima/lock datotekom u ovom izdanju; prije produkcije provjeriti i zaključati stvarne verzije. Docker postupak nije izvršen u lokalnom okruženju.

## KPD

Iz KLASUS-a preuzeti cijeli katalog odgovarajuće verzije u CSV obliku, UTF-8. Provjeriti zaglavlje, SHA-256 i broj šesteroznamenkastih potkategorija prema neovisnom službenom izvoru. Primjer naredbe (zamijeniti nazive stupaca, broj i SHA-256 stvarnim vrijednostima): `python3 tools/kpd_normalize.py export.csv normalized.csv --code-column Sifra --name-column Naziv --effective 2025-01-01 --expected-count BROJ --source-sha256 SHA256`. Ako izvoz nema točan broj, alat ne izrađuje izlaznu datoteku. Prije uvoza usporediti cijeli sadržaj sa službenim katalogom. Uvesti zasebne potpune verzije za 2025. i 2027.; izmjene iz NN 119/2026 same po sebi nisu potpuni katalog. Uvoz: `php bin/kpd-import.php normalized.csv SHA256 2025-01-01 'DZS KLASUS, provjeren izvoz' CONFIRM-LOCAL-CATALOG`. Nema uvezenog službenog kataloga u paketu.

## MFA oporavak

Nakon migracije `upgrade-0.8.0.sql`, običan korisnik s aktivnim MFA može u privatnom terminalu uz administratora generirati osam 128-bitnih jednokratnih kodova: `php bin/mfa.php recovery USER_ID CONFIRM-LOCAL-MFA`. Potreban je svjež TOTP; kodovi se prikazuju samo pri generiranju. Ponovno generiranje opoziva prethodne kodove. Spremaju se HMAC sažeci vezani uz korisnika i verziju MFA; potrošnja se obavlja u transakciji. Kod ne zamjenjuje lozinku; unosi se nakon valjane prijave lozinkom. Superadministratori ne mogu generirati ili koristiti te kodove za pristup platformi; potreban je postojeći privilegirani postupak oporavka i ponovna TOTP aktivacija. Korisnički self-service i testovi stvarne baze još predstoje. Promjena MFA ključa, opoziv ili ponovna aktivacija poništavaju kodove.

## EDUC prihvat

Nakon prolaza svih testova, neovisno provjeriti podrijetlo, namjenu, valjanost i OIB DEMO certifikata te pouzdani certifikat kojim CIS potpisuje odgovor. Slijediti `EDUC.md` samo u izoliranom testnom okruženju. Stvarni EDUC poziv, provjera stvarnog potpisanog odgovora i JIR nisu provedeni u ovom ciklusu. Nemojte uključivati Cron ni `FAKTIVO_ENABLE_EDUC=YES` prije navedenih provjera. Produkcijski transport nije implementiran.
