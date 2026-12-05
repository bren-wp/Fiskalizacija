# Fiskalizacija 1.0 / 2.0 — implementacijski status

Izvor: [F1 v2.7](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci), [F2 v1.17 objavljena 26.11.2026.](https://porezna.gov.hr/fiskalizacija/api/dokumenti/222), [NN 89/2025](https://narodne-novine.nn.hr/clanci/sluzbeni/2025_06_89_1233.html).

F1: postojeći EDUC adapter, potpis RSA-SHA256 i XSD. Dodatna kontrola svih poreznih zbrojeva prije potpisivanja. Nema potvrđenog stvarnog JIR-a ni produkcijskog slanja. Postojeći profil nije dovoljan za sve B2C račune.

F2: UBL i HR Schematron su odvojeni od fiskalnih SOAP poruka. Novi eIzvještavanje modul generira nepotpisanu radnu pripremu naplate ili odbijanja, poglavlja 4 i 5, s eksplicitnim ograničenim hrvatskim profilom i EUR naplatom. Nema poziva mreži, nije fiskalna prijava. Prije stvarnog izvještavanja mora postojati fiskaliziran odgovarajući eRačun. Uvoz arhive nije dokaz fiskalizacije. Nema automatskog izvještavanja svih uplata ili internih prigovora. Računovodstveni kodovi plaćanja F2 T/O/Z nisu isti kao F1 G/K/T/O.

Sljedeći preduvjeti: službeni XSD/WSDL paketi [eFiskalizacija](https://porezna.gov.hr/fiskalizacija/api/dokumenti/175) i [eIzvještavanje](https://porezna.gov.hr/fiskalizacija/api/dokumenti/187); provjera verzije i integriteta; XAdES-B potpis i pouzdani certifikati, identifikacija ovlaštenog obveznika; fiskalizacija ulaznih i izlaznih eRačuna, eIzvještavanje isporuke bez eRačuna, provjera ovlaštenja, zaseban transport i trajni statusi prihvata. Ne izjednačavati JIR s odgovorom F2.

## v0.20.0
PHP potpisni kandidat u `app/f2_xades.php` i neovisni Java XMLDSig test. Potpis ne omogućuje transport. Preuzimanje službenih F2 paketa odvojeno je od pouzdanog uvoza; CI artefakt služi za ručni pregled i potvrdu hash vrijednosti.

Službeni izvori: [provenijencija i ovisnosti](F2-SOURCES.md). `f2ValidateCandidate()` provjerava stvarnu XSD shemu i lokalni XMLDSig import; transport nije omogućen.

`f2InvoicePreview()` mapira postojeći UBL 380 u odvojene smjerove I/U. Strogi ograničeni profil P1, domaći PDV obveznici, EUR, C62, standardne stope; odbija interne pripreme, složene porezne iznose i pogrešnog obveznika. HR validator KPD snimka vrijedi samo za 2026. Priprema nije potvrda izdavanja ni službene fiskalizacije.

## v0.21.0
Trajna blokirana F2 arhiva i lokalna provjera potpisa. Odgovor ne mijenja stanje dokumenta: idZahtjeva je UUID koji dodjeljuje PU, ne lokalni ID. Vidi RELEASE-0.21.0.md.

## v0.22.0
Trajna F2 dostava i isključeni EDUC SOAP adapter za standardni eRačun. Neizvjesni ishod ostaje u review, bez automatskog ponavljanja. [Konfiguracija i ograničenja](RELEASE-0.22.0.md).

## v0.23.0
Cron F2 raspored i potpisana radna priprema ovlaštenja. [Konfiguracija i ograničenja](RELEASE-0.23.0.md).
