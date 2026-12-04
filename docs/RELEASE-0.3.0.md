# Faktivo v0.3.0-alpha — izvještaj o izdanju

Datum: 4. 12. 2026. Lokalno razvojno izdanje, nije produkcijsko.

## Promjene

- Zasebna transakcijska interna numeracija PR-godina-broj, jedinstveni ključevi i idempotentna priprema.
- Zaključavanje izvornog nacrta, pohrana JSON preslike i SHA-256 integriteta, povezivanje s korisničkim auditom.
- Provjera pripadnosti korisnika subjektu na granici poslovnih funkcija.
- Ograničeni B2B UBL 2.1 generator: hrvatske adrese, OIB, IBAN, KPD format, EUR, standardne oporezive stavke, porezne grupe i ukupni iznosi. Dokument ima internu oznaku, nema tvrdnje HR CIUS sukladnosti i nije namijenjen slanju. Jedinica C62 pretpostavljena je za sve stavke; pravi katalog jedinica tek slijedi. KPD postojanje nije verificirano. Slučajevi neslaganja grupnog i stavkovnog PDV-a odbijaju se. Oslobođenja, nulta stopa, popusti, predujmovi i storna nisu obuhvaćeni.
- XMLDSig adapter preko robrichards/xmlseclibs: RSA-SHA256, SHA256 digest, exclusive C14N, enveloped potpis. Ne predstavlja specifični CIS potpis; ne koristi se u transportu. Ključ se prima u memoriji, nije implementirana sigurna pohrana certifikata.
- Predložak PDF interne pripreme, označen da nije izdani račun. Dompdf još nije izvršno verificiran.
- UI za interne pripreme i preuzimanje XML-a; nema slanja ni proizvodnih statusa. Nema poništenja pripreme ili ponovnog otvaranja. Interni brojač nije zakonski broj računa.

## Lokalno izvršene provjere

- 58 PHP provjera, uključujući postojeće testove. Dvije zasebne lxml XPath provjere generiranog XML-a (iznosi i hrvatski tekst). XML je dobro oblikovan, ne potvrđuje se XSD/CIUS.
- 13 PHP datoteka sintaktički ispravno, JavaScript sintaksa ispravna.
- Testovi MySQL, DOM/XSD, xmlseclibs i Dompdf nisu izvršeni. Dodatni testovi u CI-u pokrivaju migracije, izolaciju, idempotentnost, numeraciju, zaključavanje, potpis i promjenu sadržaja. GitHub CI nije pokrenut.
- Pokušaj apt-get update nije uspio zbog nedostupnog DNS-a. PHP ima OpenSSL, PDO jezgru i sodium, nema PDO MySQL, DOM, SOAP ni Composer. Nema stvarnih certifikata ni pristupnih podataka posrednika.

## Službeni izvori

- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci — v2.7 i WSDL EDUC v1.10.
- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/gotovinski-racuni-novosti/o/sustav-fiskalizacije — prijelaz RSA-SHA256 i TLS 1.2+ od 1.1.2027. u produkciji.
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun — eRačun, KPD 2025 i dokumentacija.
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna — fiskalizacija eRačuna i eIzvještavanje.

## Nadogradnja

Nakon provjerene sigurnosne kopije, u testnoj bazi pokrenuti `php bin/upgrade.php`. Dodatne tablice su nedestruktivne; stvarno izvršenje nije potvrđeno. Ne koristiti produkcijske podatke. Očuvati config.php izvan javnog direktorija. composer.lock još nije generiran; ovisnosti nisu zaključane.

## Blokade prije produkcije

Zakonsko izdavanje i numeriranje, F1 XML/CIS/ZKI/JIR/QR i oporavak, F2 HR CIUS/EXT i službeni validator, eIzvještavanje i posrednik, potpuna autorizacija i superadmin, potvrđeni backup/restore, provjera stvarnog MySQL-a i PDF-a, sigurnosni audit i svih 30 modula. Nema promjene statusa transporta; produkcijsko izdavanje ostaje nedostupno. Nije objavljeno na GitHubu.
