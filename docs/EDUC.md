# Lokalni EDUC razvojni postupak

**Isključivo izolirana testna baza sa sintetičkim podacima i DEMO certifikatom. Nema mrežnog slanja.** Aplikacija ne može potvrditi je li certifikat službeni DEMO certifikat, pripada li OIB-u ili je opozvan; operater to mora provjeriti. Ne uvoziti stvarne produkcijske certifikate. Nije dovoljan za fiskalizaciju ni pravno valjano izdavanje.

1. Instalirati PHP 8.3+ s PDO MySQL, DOM, OpenSSL, Sodium; MySQL 8+, Composer i ovisnosti. Izvršiti migracije i testove.
2. Službeni WSDL EDUC v1.10 i pripadajući XSD preuzeti s [Porezne uprave](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci). Raspakirati u privatni direktorij izvan web roota, sačuvati strukturu i provjeriti izvor i kontrolne zbrojeve. Koristiti isključivo pouzdanu lokalnu shemu s lokalnim importima. Službeni paket nije uključen niti provjeren u ovom izdanju.
3. Generirati zaseban ključ trezora (`php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`) i sigurno ga pohraniti izvan aplikacije/baze; predati procesu kao `FAKTIVO_VAULT_KEY`. Ne upisivati u shell povijest, repozitorij ili web konfiguraciju. Sačuvati šifriranu sigurnosnu kopiju ključa; gubitak ključa znači gubitak pristupa trezoru. Rotacija ključa još nije podržana.
4. Kreirati zasebni testni poslovni subjekt i internu pripremu iz sučelja. Import DEMO PKCS#12: `php bin/fiscal-demo.php import COMPANY_ID USER_ID /private/demo.p12 DEMO-ONLY` (lozinka kroz STDIN, ne argument). Prikazuje SHA-256 otisak.
5. Lokalna priprema: `php bin/fiscal-demo.php stage COMPANY_ID USER_ID DRAFT_ID FINGERPRINT OPERATOR_OIB P1 1 T /private/FiskalizacijaSchema.xsd DEMO-ONLY`. Broj pripada zasebnom testnom brojaču po godini, prostoru i uređaju. Podržane su samo standardne oporezive pozitivne stavke; nije pun B2C/B2B poslovni tijek. Vrijeme je vrijeme lokalne pripreme, ne zakonskog izdavanja. Ako potpis ili XSD provjera ne uspije, transakcija se poništava. Ponovna priprema istog nacrta vraća postojeći ID.
6. Pregled u meniju Fiskalizacija; izvoz `php bin/fiscal-demo.php export COMPANY_ID USER_ID OUTBOX_ID > /private/request.xml`. Izvoz provjerava SHA-256. Ne šaljite izvezeni XML u produkciju.

Nema transporta, provjere potpisanog CIS odgovora, automatiziranih ponovnih pokušaja, JIR arhive, QR slike, stvarnog fiskalnog broja, opoziva/rotacije certifikata ili produkcijskog upravljanja ulogama. Trenutačna pohrana služi kao osnova outboxa; ne kao izvršni red s radnikom i obnovom pokušaja nakon prekida. CLI je privilegirani operaterski alat, ne korisničko web sučelje.

## Službeni izvori

- [F1 v2.7, WSDL EDUC/PROD v1.10](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci): poglavlja 2.7, 7 i 12 (QR, XMLDSig, ZKI).
- [eRačun, hrvatski validator i KPD 2025](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun): službeni katalog i izmjene od 1.1.2027.; specifikacija HR CIUS/EXT, UBL i Schematron.
- [Fiskalizacija eRačuna i eIzvještavanje](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna).

`app/kpd_catalog.php` učitava normalizirani UTF-8 CSV sa separatorom `;` i stupcima `code;name;valid_from;valid_to` (ISO datum, završetak uključiv ili prazan). Provjerava SHA-256 i preklapanje intervala. Potrebna je zasebna provjera izvora i transformacije službenog kataloga. Ne predstavlja cjelovit službeni šifrarnik; nije uključen u tijek fakturiranja.

## Eksperimentalna dostava v0.5.0

Prethodni odlomci opisuju v0.4.0. Nova dostava je isključivo CLI, nije produkcijski verificirana. **Ne omogućavati prije prolaza MySQL i DOM testova, neovisne provjere svih službenih shema (uključujući lokalne importe), stvarnog WSDL bindinga, identiteta DEMO certifikata i pouzdanog certifikata fiskalcistest, te potvrde službenog testnog scenarija.** Koristiti zasebnu izoliranu bazu i dopuštene testne podatke. Ne koristiti certifikate koje je sam poslužitelj vratio kao jedini dokaz povjerenja. Kontrolni zbroj sam po sebi ne dokazuje službeno podrijetlo.

1. Nadograditi bazu i izvršiti testove. `php bin/fiscal-delivery.php enqueue COMPANY USER OUTBOX` stavlja postojeću pripremu u red; `status COMPANY USER OUTBOX` prikazuje stanje. Nema automatskog stavljanja starih zapisa u red.
2. Kopirati `educ.config.example.php` u privatni `educ.config.php`; dostaviti prethodno neovisno provjeren WSDL, XSD i aplikacijski certifikat odgovora. Sve importe sheme čuvati lokalno, pregledati i onemogućiti pristup vanjskoj mreži osim fiksne EDUC adrese. SHA-256 vrijednosti upisati tek nakon provjere izvora. Privilegirani operater mora provjeriti pripadnost certifikata OIB-u, opoziv, lanac povjerenja i testnu namjenu. CLI nije sustav web korisničkih uloga.
3. Tek nakon navedenih provjera: omogućiti `enabled` i predati `FAKTIVO_ENABLE_EDUC=YES` te postojeći ključ trezora procesu, zatim `php bin/fiscal-delivery.php send COMPANY USER OUTBOX EDUC-ONLY`. Nema automatskog cron slanja. Ne postoji produkcijska adresa u adapteru. Ako nedostaje lokalni preduvjet, ponovni pokušaj je dopušten tek nakon odgode, najviše pet pokušaja. Ako je ishod nepoznat, stanje ostaje `review` i ponovno slanje nije dopušteno.
4. Neovisno pribavljen odgovor za istu poruku može se provjeriti s `php bin/fiscal-delivery.php reconcile COMPANY USER OUTBOX RESPONSE_XML`. Nije predviđena proizvoljna izmjena statusa ili ručni unos JIR-a. Ako službeni odgovor ne odgovara strogom profilu, potrebno je utvrditi stvarni profil prije daljnjeg razvoja; ne isključivati provjeru potpisa.
5. KPD: `php bin/kpd-check.php CSV SHA256 [CODE DATE]` provjerava lokalno pripremljeni CSV, ispisuje broj šifri i intervala te opcionalno traži šifru na datum. Nije potvrda potpunosti ili službenog podrijetla kataloga.

## v0.6.0 — periodični radnik

Prethodni odlomci opisuju stare verzije. Periodični radnik sada postoji, ali nije aktiviran ni izvršno provjeren na MySQL-u. Tek nakon stvarne verifikacije svih ranije navedenih preduvjeta, konfigurirajte Cron za `php bin/fiscal-scheduler.php COMPANY USER 5 EDUC-ONLY`. Korisnik mora imati fiskalnu dozvolu (vlasnik). Izvršenje zahtijeva CLI PHP, PDO MySQL, DOM, cURL, Sodium, OpenSSL, `proc_open`, privatnu konfiguraciju i ključ trezora. Cron mora raditi pod namjenskim OS računom i ne smije javno izlagati tajne. Primjer ne uključuje automatsko aktiviranje ni produkcijsko slanje. Provjerite trajanje procesa i hosting ograničenja; svaki mrežni pokušaj ima vlastiti timeout. `review` zahtjevi nikada se automatski ne šalju ponovno.
