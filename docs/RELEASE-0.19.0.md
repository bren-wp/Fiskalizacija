# Faktivo v0.19.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje.

## Promjene
- Arhiva prihvaća UBL Invoice i CreditNote, s provjerom izvornog XSD paketa, OIB-a kupca, identiteta dokumenta i duplikata.
- Odobrenja vrste 381 u ovom ograničenom profilu imaju jednu referencu izvornog računa. Arhiviranje ne knjiži odobrenje niti mijenja potraživanje.
- Dodatna tablica incoming_document_details čuva vrstu i referencu. Stari XML zapisi ostaju nepromijenjeni. Prije nadogradnje napraviti provjerenu kopiju i pokrenuti php bin/upgrade.php na testnoj bazi.
- Pregled ulaznih dokumenata prikazuje vrstu i referencu, uz očuvanje izvornog XML-a.
- EDUC preflight provjerava RSA ključ, duljinu, rok valjanosti i fingerprint istom funkcijom kao verifikacija odgovora.
- Zadržani svi prethodni MySQL backup, XMLDSig i HR Schematron testovi.

## Granice
Nije potvrđena službena razmjena ili fiskalizacija eRačuna, HR/EN16931 sukladnost uvezenog odobrenja, stvarni EDUC JIR, zakonsko izdavanje računa ili poreznih obrazaca, automatska naplata pretplata niti cjelovit oporavak vanjskih ključeva i konfiguracije. Ne unositi stvarne poslovne podatke. Stare snimke zaslona ostaju ilustracija ranije verificiranih zaslona, ne novog modula.

Službeni izvori: https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun i https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci

## Nastavak F1/F2
- Kontrola svih poreznih zbrojeva F1 prije potpisa.
- Nepotpisana radna priprema eIzvještavanja naplate i odbijanja prema v1.17. Bez mrežnog slanja, XAdES-B i službeni F2 XSD još nisu integrirani.
