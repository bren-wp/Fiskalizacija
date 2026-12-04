# Faktivo v0.6.0-alpha

Lokalni razvojni paket, nije produkcijsko izdanje ni GitHub Release.

## Promjene
- RBAC: owner, operator, viewer, disabled; provjere poslovne ovlasti na poslužitelju; zasebna CLI dodjela platformskih ovlasti, agregirani administrativni pregled i zapis pristupa.
- Dodavanje i onemogućavanje korisnika u okviru subjekta; ne dopušta dodjelu vlasnika kroz sučelje.
- Nedestruktivna migracija: postojeći korisnici jednokratno ostaju vlasnici radi kompatibilnosti. Nakon migracije korisnici bez uloge nemaju pristup.
- Cron kompatibilan EDUC radnik: ograničena veličina obrade, preduvjeti prije slanja, fiksni postojeći transport, nejasni ishodi izuzeti.
- Trajni verzionirani KPD katalog s kontrolom integriteta i pretraživanjem po datumu; lokalni CSV uvoz, bez službenih podataka.
- Izvršna dijagnostika okruženja; proširen CI za RBAC, bazu, raspored i katalog.

## Verifikacija
Lokalno su pokrenuti PHP testovi i lint, JS provjera. Nedostaju PDO MySQL, DOM, SOAP, cURL, mbstring, Composer ovisnosti i MySQL; mrežni DNS nije dostupan. CI nije izvršen. Službeni WSDL/XSD, KPD katalog i HR CIUS/EXT validator nisu preuzeti ni verificirani. Nije izvršen stvarni EDUC poziv, prihvat JIR-a ni produkcijska fiskalizacija. Nisu izvršeni sigurnosni audit, MySQL migracije ili UI integracijski testovi. Superadministracija je ograničena na agregirani pregled; nema MFA, pozivnica, oporavka lozinke, pretplata ili upravljanja subjektima. Uloge se provjeravaju pri zahtjevu; nije potvrđeno trenutno opozivanje već započete operacije.

## Službeni izvori
- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci — v2.7 i WSDL EDUC v1.10.
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun — službeni validator, KPD izmjene od 1.1.2027.
