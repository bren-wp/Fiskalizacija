# Faktivo 0.10.0-alpha – lokalno razvojno izdanje

## Izmjene
- Odobreni CIS WSDL i obje XSD datoteke provjeravaju se prema SHA-256 sažecima priloženog paketa; privatna kopija verificiranih XSD bajtova uklanja zamjenu uvezene sheme tijekom validacije. Ovo je pinning verzije, ne neovisna potvrda izvora. Za novu službenu verziju potreban je pregled i ažuriranje pinova.
- Java 21 / JSR 105 neovisni test: RSA-SHA256, Exclusive C14N, SHA-256 digest, enveloped transform, referenca na korijen. Odbijanje pogrešnog ključa, izmijenjenog iznosa i dupliciranog identifikatora. Potpisani Java primjerak prolazi priloženi CIS XSD. Generirani ključ je isključivo testni, nije službeni certifikat.
- CI zahtijeva neovisnu Java provjeru PHP XMLDSig izlaza. MySQL test koristi stvarno lokalno potpisivanje i pohranu umjesto ručno umetnutog sintetičkog XML zapisa. Udaljeni CI nije pokrenut.
- HR Schematron razvojni CLI i CI negativna kontrola koriste izvorna HR pravila i ph-schematron 8.0.6 (Maven). Neizvršeno lokalno; ovisnost nije sigurnosno auditirana. Ne tvrdi se uspješna HR validacija ni potpuna EN16931 validacija. Za stvarne dokumente treba izvršiti i pozitivan test s potvrđenim primjerkom.
- Superadministracija zahtijeva eksplicitnu TOTP oznaku sesije, bez implicitne pretpostavke. Dodani su agregati korisnika, reda EDUC zahtjeva i KPD verzija. Izvršna MySQL provjera predstoji.
- Nema nove SQL migracije ni uklanjanja korisničkih podataka. Postojeće privilegirane sesije bez eksplicitne oznake TOTP bit će odbijene.

## Lokalno izvršeno
- PHP: 169 uspješnih provjera; šest skupina preskočeno zbog nedostajućih ovisnosti.
- PHP lint: 35 datoteka; JavaScript sintaksa: prolaz.
- Python: 6 testova; službeni XSD: 4 glavne sheme, 3 negativne kontrole, manifest 30 datoteka.
- Java XMLDSig: 4 provjere + XSD provjera potpisanog primjerka.
- HR: BLOCK (Maven nedostaje). PHP XMLDSig: BLOCK (DOM i Composer nedostaju).

## Blokade prije produkcije
Nema lokalnog PDO MySQL, DOM, SOAP, cURL, mbstring, Composer ili Docker okruženja. Nema izvršene MySQL integracije, pravog EDUC certifikata i mrežnog poziva, stvarnog JIR-a, potvrđene HR CIUS/EXT i EN16931 validacije, punog KPD izvoza ili zakonskog izdavanja računa. Oba priložena WSDL-a imaju testnu adresu; PROD je i dalje onemogućen. Potpuna SaaS superadministracija, registracija i pretplate nisu dovršene. Nije objavljen GitHub Release. Ne koristiti u komercijalnoj produkciji.

Službeni izvori:
- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun
- https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html
- https://phax.github.io/ph-schematron/
