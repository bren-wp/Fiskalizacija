# faktivo. — Računi i poslovanje

Faktivo okuplja pripremu računa i ponuda, adresar klijenata, dobavljače, naplate vanjskih računa, troškove, periodične nacrte i katalog proizvoda i usluga u jednom preglednom radnom prostoru. Hrvatsko sučelje prilagođeno je računalu i mobitelu.

**Verzija 0.16.0-alpha — lokalni razvojni paket. Nije namijenjen stvarnom izdavanju računa.** Podržano je spremanje nacrta, izdavanje numeriranih ponuda i zaključavanje internih B2B priprema s odvojenim brojačem i UBL XML pregledom (MySQL integracija još nije izvršno verificirana). Nema fiskalizacije, slanja eRačuna, pravno valjanog izdavanja računa ni automatske naplate.

Aktualni status: [v0.16.0](docs/RELEASE-0.16.0.md). Povijesni odjeljci ispod opisuju prethodne verzije, ne trenutačnu spremnost.

## Instalacija

1. PHP 8.3+ (64-bit), PDO MySQL, MySQL 8+, HTTPS. Kreirajte praznu bazu i uvezite `database/schema.sql` putem phpMyAdmina ili MySQL CLI-ja.
2. Kopirajte `config.example.php` u `config.php`, unesite pristupne podatke, ograničite dozvole datoteke. **Web document root mora biti `public/`;** konfiguracija, kod i baza ne smiju biti javno dostupni. Nemojte raspakirati cijeli paket u javni direktorij. Na shared hostingu bez mogućnosti promjene document roota potrebno je konfigurirati odvojeni javni direktorij ili poddomenu.
3. Iz korijena projekta kreirajte početni korisnički račun. U shellu koji podržava `read -s`: `read -rs -p 'Lozinka: ' PW; printf '%s\n' "$PW" | php bin/provision.php korisnik@example.hr OIB 'Naziv obrta'; unset PW` — zamijenite OIB stvarnim valjanim OIB-om. Potreban je SSH/CLI. Nema javne samoregistracije.
4. Otvorite HTTPS adresu i prijavite se. Za lokalni razvoj: `php -S 127.0.0.1:8080 -t public`.
5. U postavkama unesite podatke subjekta, zatim dodajte klijenta i stavke. Nacrti se mogu uređivati i brisati. Ponuda se može izdati i zaključati; računi ostaju nacrti ili zaključane interne pripreme. Interna priprema se trenutno ne može poništiti ili ponovno otvoriti; ne koristite je nad stvarnim poslovnim podacima. Ispis preglednika radi bez dodatnih biblioteka. Opcionalni poslužiteljski PDF zahtijeva Composer i Dompdf (`composer install` iz korijena; na lokalnom razvojnom okruženju nije izvršeno).

## Testiranje

`php tests/run.php` i `find . -name '*.php' -print0 | xargs -0 -n1 php -l`. CI konfiguracija uključuje MySQL 8.4, Composer audit, DOM/XSD i generiranje PDF-a; nije izvršena na GitHubu. Testovi baze, izolacije korisnika, autentikacije i cijelog tijeka dokumenta moraju se provesti prije instalacije s pravim podacima.

## Sigurnosne granice

Pripremljeni su parametrizirani SQL upiti, CSRF, hashiranje lozinki, rotacija sesije nakon prijave, osnovno ograničenje pokušaja prijave po IP adresi, sigurnosna HTTP zaglavlja i izolacija upita po subjektu. Evidencija događaja nije kriptografski nepromjenjiva. Nisu provedeni penetracijski testovi, GDPR audit, oporavak baze ni provjera opterećenja. Ne unosite stvarne poslovne podatke dok se ne dovrši sigurnosna i funkcionalna provjera.

Dodatna dokumentacija: [plan integracija](docs/INTEGRATIONS.md).

## Nadogradnja s 0.1.0, 0.2.0, 0.3.0, 0.4.0 0.5.0 ili 0.6.0

1. Zaustavite web pristup, napravite sigurnosnu kopiju cijele baze i konfiguracije te provjerite povrat kopije u zasebnu bazu.
2. Sačuvajte `config.php`, zamijenite aplikacijski kod, a zatim pokrenite `php bin/upgrade.php` ili redom uvezite `database/upgrade-0.2.0.sql` zatim `database/upgrade-0.3.0.sql` zatim `database/upgrade-0.4.0.sql` zatim `database/upgrade-0.5.0.sql` zatim `database/upgrade-0.6.0.sql` i `database/upgrade-0.7.0.sql` u postojeću bazu. Migracije dodaju tablice bez brisanja postojećih podataka. Ponovljivo izvršavanje je projektirano, ali nije lokalno potvrđeno na MySQL-u.
3. Provjerite migraciju, prijavu, nacrte, izolaciju subjekata i izdavanje ponuda u testnom okruženju. Tek nakon toga omogućite pristup. Ako provjera ne uspije, zaustavite sustav i vratite prethodnu verziju iz sigurnosne kopije.

## Povijesna ograničenja ranijih izdanja

IBAN provjera trenutačno je ograničena na hrvatske IBAN-e. SHA-256 arhive ponuda otkriva promjene zapisa, ali nije digitalni potpis ni zaštita od privilegiranog administratora baze. Generički XMLDSig adapter i novi CIS adapter koriste xmlseclibs; CIS adapter cilja profil v2.7, ali nije izvršno verificiran. Generički UBL 2.1 primjerak ne prolazi službenu HR CIUS/EXT provjeru u ovom okruženju. Nisu integrirani službeni WSDL/XSD paketi, HR CIUS validator, KPD katalog, API informacijskog posrednika niti stvarni certifikati. Vanjske ovisnosti nisu zaključane u composer.lock; ne distribuirati produkcijski dok se ne izradi i provjeri lockfile.

[Izvještaj izdanja](docs/RELEASE-0.8.0.md) · [Lokalni EDUC postupak](docs/EDUC.md)

## Fiskalna priprema v0.4.0

Dodani su ZKI, sadržaj QR poveznice, priprema CIS XML zahtjeva, šifrirani trezor DEMO certifikata, lokalni transakcijski outbox i pregled priprema po subjektu. Nema slanja, prihvata JIR-a ni zakonskog izdavanja. KPD modul podržava verzionirane normalizirane kataloge, ali službeni podaci nisu priloženi niti je provjera povezana s izdavanjem.

## Eksperimentalna EDUC dostava v0.5.0

Trajni red, kontrolirani ponovni pokušaji prije slanja, ručno usklađivanje nejasnog ishoda, stroga provjera potpisa i ograničeni CLI SOAP transport. Isključen prema zadanim postavkama; službene sheme, stvarni certifikati i mrežni testovi nisu dostupni. Nije namijenjeno produkciji. Vidi [EDUC postupak](docs/EDUC.md).

## Uloge i EDUC raspored v0.6.0

Vlasnik može kreirati operatere i korisnike samo za čitanje te onemogućiti račune. Postojeće korisnike jednokratna migracija zadržava kao vlasnike, jer prijašnje izdanje nije razlikovalo ovlasti. Pregled platforme uključuje samo agregirane brojke; dodjela ovlasti isključivo privilegiranim lokalnim CLI alatom `php bin/platform-admin.php grant USER_ID CONFIRM-LOCAL-ADMIN` ili `revoke`. Ne dodjeljivati običnom korisničkom računu. U v0.6.0 nije bilo MFA; v0.7.0 uvodi CLI aktivaciju TOTP-a. Još nema pozivnica, samostalne promjene ili oporavka lozinke; potrebno dovršiti prije produkcije.

`php bin/readiness.php` provjerava stvarnu dostupnost PHP ekstenzija, Composer ovisnosti i pristupa bazi. Izlazni kod 1 označava nedostatak preduvjeta; niti uspješan izlaz ne znači da je fiskalizacija verificirana.

Nakon zasebne EDUC verifikacije i sigurnog postavljanja varijabli okruženja, hosting Cron može pokretati `php bin/fiscal-scheduler.php COMPANY USER 5 EDUC-ONLY`. Nije automatski aktiviran. Radnik obrađuje samo postojeći red jednog subjekta, najviše 20 zahtjeva, ne stavlja stare dokumente u red i ne ponavlja nejasne ishode. Potreban je Linux hosting s CLI PHP i `proc_open`. Ne koristiti u produkciji.

`php bin/kpd-import.php CSV SHA256 YYYY-MM-DD 'Izvor' CONFIRM-LOCAL-CATALOG` uvozi cijelu lokalnu normaliziranu verziju u transakciji. Ne potvrđuje službeno podrijetlo, potpunost ni točnost normalizacije. Katalog nije povezan sa zakonskim izdavanjem računa. Službeni HR CIUS/EXT validator nije integriran.

## Višefaktorska autentikacija v0.7.0

Prije aktivacije postavite zasebni ključ `FAKTIVO_MFA_KEY` (32 nasumična bajta u Base64 formatu) u sigurnom okruženju CLI-ja i PHP web procesa, ne u javnom direktoriju niti repozitoriju. Sačuvajte šifriranu sigurnosnu kopiju ključa; bez njega nema provjere aktivnih TOTP zapisa. U privatnom interaktivnom terminalu pokrenite `php bin/mfa.php enroll USER_ID CONFIRM-LOCAL-MFA`, unesite prikazani ključ u aplikaciju za autentikaciju te potvrdite trenutni kod. Ne zapisujte izlaz terminala. Potvrđeni kod ne može se ponovno koristiti. Običnim korisnicima je MFA opcionalan, ali superadministratorima obvezan. Ovlasti dodijelite tek nakon aktivacije MFA. Opoziv `php bin/mfa.php revoke USER_ID CONFIRM-LOCAL-MFA` opoziva i platformsku ovlast i postojeće sesije; prije toga provjerite identitet korisnika izvan aplikacije. Nema samostalne registracije MFA, recovery kodova, WebAuthna ni rotacije ključa. Sve stare web sesije moraju se ponovno prijaviti nakon nadogradnje.

KPD šifrarnik sada je pretraživ u korisničkom sučelju prema nazivu/šifri i datumu. Bez uvezenih podataka prikazuje se stvarno prazno stanje, a ne izmišljene šifre.

## Integracijsko okruženje i službeni izvori (0.8.0)

- Upute: [INTEGRATION-0.8.0.md](docs/INTEGRATION-0.8.0.md).
- Docker: `docker compose -f integration/compose.yaml up --build --abort-on-container-exit --exit-code-from verify` (prazna prolazna MySQL baza, nema izlaganja portova).
- Službeni izvori: `python3 tools/official_sources.py /private/faktivo-sources-20261204` (novi privatni direktorij).
- MFA kodovi za oporavak: `php bin/mfa.php recovery USER_ID CONFIRM-LOCAL-MFA` u privatnom terminalu uz aktualni TOTP. Osam jednokratnih kodova za obične korisnike; superadministratori ne mogu koristiti taj postupak.
- Prije nadogradnje napravite sigurnosnu kopiju i pokrenite `php bin/upgrade.php`, uključujući `upgrade-0.8.0.sql`.

## Službeni paketi (0.9.0)

[Izvještaj](docs/RELEASE-0.9.0.md). Pokrenite `python3 tools/verify_bundles.py`. Produkcijsko slanje ostaje isključeno.

## Verifikacija 0.10.0

- `python3 tools/verify_signatures.py` (Java 21, lxml, PHP): neovisni JSR 105 potpis i validacija službenim CIS XSD-om. `--require-php` obvezno zahtijeva i PHP XMLDSig izlaz.
- `python3 tools/verify_hr.py` (Maven, Java 21, lxml): negativna kontrola originalnih HR Schematron pravila; još nije izvršena u ovom okruženju. Za lokalni dokument nakon instalacije provjerenih ovisnosti: `python3 tools/verify_hr.py --xml /private/racun.xml`. Nema mrežnog slanja računa.
- `docker compose -f integration/compose.yaml up --build --abort-on-container-exit --exit-code-from verify`: integracijski PHP/MySQL test, ne izvršavati na produkcijskim podacima.
- `docs/RELEASE-0.10.0.md` opisuje točan opseg i neizvršene provjere.

Produkcijska fiskalizacija i izdavanje ostaju blokirani. Nije potrebna nova SQL migracija.

## Verifikacija 0.11.0

- `python3 tools/extract_kpd_codes.py`: ponovljivo izdvajanje svih 3.359 KPD oznaka iz priloženog HR Schematrona. Popis nema službene nazive i nije verzija za 2027.
- `python3 tools/verify_interop.py`: dvosmjerna PHP OpenSSL/libxml – Java XMLDSig provjera. `--require-dom` zahtijeva i stvarni PHP DOM verifikator; `tools/verify_signatures.py --require-php` zasebno zahtijeva PHP XMLDSig potpisnik.
- `python3 tools/verify_hr.py --xsd-only`: XSD provjera obaju internih UBL dokumenata. Bez opcije zahtijeva originalni HR Schematron, pozitivnu kontrolu i negativnu kontrolu s nepoznatim KPD-om. Potpuna HR provjera nije lokalno izvršena.
- `php bin/kpd-import.php CSV SHA256 DATUM IZVOR CONFIRM-HR-2026-CATALOG`: prije uvoza traži točno podudaranje svih aktivnih oznaka s popisom priloženog validatora (15.03.–31.12.2026.). Ne potvrđuje nazive ni službeno podrijetlo. Postojeći način `CONFIRM-LOCAL-CATALOG` ostaje kompatibilan, bez tvrdnje o potpunosti.
- Novi HR UBL profil koristi se u integracijskim provjerama, uz oznaku interne pripreme. Nije aktiviran za izdavanje ili slanje računa.
- `docs/RELEASE-0.11.0.md` i `docs/TEST-0.11.0.txt` sadrže opseg i rezultate.

Nema nove SQL migracije. Produkcijska fiskalizacija i izdavanje računa ostaju blokirani.

## Verifikacija 0.12.0

- Ugrađeni KPD 2025: 3.359 potkategorija, 5.828 oznaka ukupne strukture. Izvor: Državni zavod za statistiku (DZS), priložena struktura XLSX i KLASUS TSV. Hrvatski nazivi iz XLSX-a; engleski nazivi u JSON-u iz tekstualnog izvoza, uz zastavicu za mogući gubitak znakova.
- KPD pretraživanje za 2025.–2026. koristi integrirani katalog bez ručnog SQL uvoza; postojeće uvezene tablice nisu prebrisane. Opcionalni uvoz: `php bin/kpd-install-bundled.php CONFIRM-BUNDLED-KPD`.
- Od 2027. vrijede izmjene [NN 119/2026](https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html). Alat `tools/build_kpd_2027.py` zahtijeva lokalno spremljeni službeni HTML i kontrolni zbroj; provjerava 12 dodataka, 17 brisanja i 72 izmijenjene šesteroznamenkaste oznake. Očekivani broj je 3.354, ali potpuni novi opisni katalog nije izrađen. Uvoz samo nakon neovisne provjere naziva i izvora.
- Interna priprema računa traži oznaku iz priloženog kataloga i provjerava porezne iznose stavki i grupa. Stari dokumenti ostaju nepromijenjeni. Interna priprema od 2027. blokirana je do potvrde novog kataloga i validatora, čak i ako je opisni katalog uvezen.
- `docs/RELEASE-0.12.0.md` opisuje opseg, upute i ograničenja; `docs/TEST-0.12.0.txt` sadrži izvršene provjere.

Nema nove SQL migracije. Produkcijsko izdavanje i fiskalizacija ostaju blokirani.


## Verifikacija 0.13.0

- Hrvatski opisni katalog za 2027. s 3.354 potkategorije, izveden iz priloženog KPD 2025 i 84 ručno prenesena retka službene odluke [NN 119/2026](https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html). Izvor: Državni zavod za statistiku. Uključen je manifest i reproducibilni test. Nije preuzet izvorni HTML; potrebna je neovisna kontrola prijepisa. Katalog služi pretraživanju, ne potvrdi fiskalne valjanosti. Za 2027. nije izrađena potpuna hijerarhija i engleski prijevod.
- Dodani dobavljači i interna evidencija troškova: ručni unos primljenih dokumenata, iznosi u centima, mjesečni pregled, zabrana duplikata po dobavljaču i referenci, poništavanje s razlogom bez brisanja. Poništavanje može obaviti vlasnik. Podaci nisu porezna knjiga ni evidencija naplate. Poništeni broj ostaje rezerviran; nema postupka zamjene zapisa s istim brojem. Nema uvoza ulaznih eRačuna.
- Nadogradnja: sigurnosna kopija i provjera povrata, zaustavljanje pristupa, `php bin/upgrade.php` (dodaje `suppliers` i `expense_register`); zatim provjera u izoliranoj bazi. Stari dokumenti i postavke se ne prepisuju novom migracijom. MySQL testovi nisu izvršeni.
- Superadministracija ima samo agregirane brojke dobavljača i troškova. Nema pristupa njihovom sadržaju preko tog pregleda.
- Produkcijska fiskalizacija, zakonsko izdavanje i priprema računa od 2027. ostaju blokirani. Raniji odjeljci opisuju povijest izdanja; za aktualni status pogledajte [izvještaj v0.13.0](docs/RELEASE-0.13.0.md).

## Poslovni moduli v0.14.0

- Nadogradnja iz v0.13.0: nakon provjerenog backupa pokrenite `php bin/upgrade.php`.
- Naplate: evidentiranje vanjskog, već izdanog računa, pojedinačnih uplata i poništenja. Ne povezuje nacrte s naplatom.
- Periodični nacrti: vlasnik odabire predložak i mjesečni raspored. Cron: `php /private/faktivo/bin/recurring.php`. Raspored ne izdaje račune i ne šalje ih Poreznoj upravi.
- Ulazni XML: ručni UBL Invoice uvoz uz XSD i provjeru OIB-a kupca, nije službeno zaprimanje.
- Evidencije: korisnik s ulogom Čitanje / knjigovođa može pregledavati i izvesti radne evidencije. CSV nije službeni KPR, PO-SD, PDV ili eIzvještavanje.
- Administracija: ručna dodjela paketa uz MFA. Nema automatske naplate ni primjene ograničenja paketa.
- Sigurnosne kopije: [postupak šifriranja i oporavka](docs/BACKUP-0.14.0.md).

## Poslovni moduli v0.15.0

Evidencija primljenih predujmova, raspodjela na vanjske račune i evidentiranje vanjskih odobrenja s poviješću poništavanja. Odvojeni CSV izvozi, zajednička kontrola otvorenog iznosa i zaseban CLI za šifrirani MySQL izvoz i izolirani oporavak. Nije zakonsko izdavanje predujmova ili odobrenja. Prije uporabe obvezni su integracijski testovi. [Upute za sigurnosne kopije](docs/BACKUP-0.15.0.md).

## Poslovni moduli v0.16.0

Povrat neraspoređenog predujma s kontrolom salda, mjesečni i godišnji novčani promet, opoziv sesija nakon promjene uloge i dodatna zaštita privremenog SQL-a pri oporavku. Prije uporabe novog koda potrebna je migracija i izvršna provjera baze. Stare sesije prestaju vrijediti. [Detalji i ograničenja](docs/RELEASE-0.16.0.md).
