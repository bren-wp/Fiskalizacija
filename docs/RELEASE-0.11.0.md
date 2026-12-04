# Faktivo v0.11.0-alpha — lokalno razvojno izdanje

## Promjene
- Iz priloženog HR-CIUS-EXT-EN16931-UBL-codes.sch (SHA-256 pin u alatu) izdvojene su 3359 jedinstvene oznake. Izvedeni popis ima vlastiti SHA-256 pin, koji provjerava PHP. Ograničenje datuma 15.03.–31.12.2026. je konzervativna odluka aplikacije, ne tvrdnja da su sve oznake neovisno verificirane u DZS-u tijekom tog intervala. Ne upotrebljava se za 2027.
- Dodatni način uvoza provjerava točno podudaranje aktivnih oznaka opisnog kataloga. Nazivi nisu izvedeni iz Schematrona i nisu izmišljeni. Nema novog stvarnog uvoza baze.
- Interni HR UBL kandidat podržava CustomizationID, ProfileID P1–P12, vrijeme izdavanja, dvije elektroničke adrese, oznaku i OIB operatera, PDV identifikator kupca uz izričitu potvrdu statusa i listID CG. Ostaje interna priprema, nije uključen u produkcijski UI ni transport. P99 i drugi porezni scenariji nisu podržani u kandidatu.
- Dvosmjerna lokalna provjera: PHP OpenSSL potpisuje SignedInfo koji kanonikalizira libxml; Java XMLDSig verificira cijeli XML. Java potpisuje isti tip CIS zahtjeva s lokalnim RSA ključem; PHP OpenSSL provjerava SignedInfo, libxml provjerava referentni digest. Oba potpisa prolaze priloženu XSD shemu. Negativne kontrole odbijaju izmijenjeni iznos i SignedInfo. Nije potvrđen stvarni PHP DOM/XMLSecLibs potpisnik niti stvarni CIS odgovor.
- CI zahtijeva punu PHP–Java provjeru i stvarnu HR Schematron pozitivnu/negativnu kontrolu, bez zamjene originalnih pravila. Lokalno je izvršena samo XSD provjera HR kandidata.
- Ponovna provjera ovlasti nakon zaključavanja poslovnog subjekta kod spremanja nacrta, izdavanja ponude, pripreme računa i spremanja osnovnih podataka. MySQL konkurentno ponašanje još nije izvršno testirano.
- Superadministracija dobiva agregirano stanje EDUC reda, datum posljednje verzije kataloga i broj administracijskih pristupa. Ne dobiva sadržaj tuđih dokumenata. DB testovi pripremljeni, neizvršeni.
- Bez izmjena SQL sheme ili službenih priloženih datoteka. Prethodnih 30 razvojnih faza ostaje u planu.

## Ograničenja
- Nema MySQL poslužitelja/drivera, PHP DOM, SOAP, cURL, mbstring, Composer, Docker ni Maven. SaxonC nije dostupan iz dostupnog pip indeksa. Nema izvršene MySQL integracije, potpunog PHP XMLDSig testa, stvarnog EDUC poziva ili JIR-a ni potpune HR/EN16931 validacije.
- KPD nazivi, službena revizija 2027, legalno izdavanje računa, F2 transport i potpuna superadministracija nisu dovršeni. Priloženi PROD WSDL i dalje pokazuje na EDUC. Ne koristi se stvarni produkcijski certifikat.
- Izdanje je lokalni ZIP s kontrolnim zbrojem, ne objavljeni GitHub Release. Nije spremno za komercijalnu produkciju.

Službeni izvori: https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci ; https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun ; https://web.dzs.hr/app/klasus/ClassificationVersionFrm.aspx?id=17294173 .
