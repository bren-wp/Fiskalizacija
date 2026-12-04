# Faktivo v0.17.0-alpha — prijelaz na GitHub

Ovo je razvojno izdanje za izolirano testno okruženje. Nije namijenjeno izdavanju stvarnih računa ili komercijalnoj produkciji.

## Promjene

- Uvezen cijeli v0.16.0-alpha paket (188 datoteka); CRC provjera svake datoteke. Redundantna ZIP arhiva uklonjena iz radnog stabla. MIT licenca očuvana.
- Usklađena MySQL kolacija primarnog i stranog ključa fiskalnog certifikata u svježoj shemi i migraciji. CLI nadogradnja prepoznaje djelomičnu migraciju u kojoj postoji tablica certifikata, ali ne i outbox. Postojeće poslovne podatke ne briše.
- Ispravljen Java import za ph-schematron 8.0.6.
- Brendirani README s razvojnim uputama, originalnom grafikom i pet stvarnih snimki zaslona iz izolirane CI baze.
- Objavljivanje razvojne arhive i SHA-256 kontrolnog zbroja moguće je samo nakon uspješne integracije na glavnoj grani.

## Dokazi izvršenih provjera prije objave

- [MySQL, PHP i XMLDSig](https://github.com/bren-wp/Fiskalizacija/actions/runs/47442790273): 307 PHP provjera, MySQL integracijska faza i PHP–Java XMLDSig uspješne; pad starog Java importa.
- [Puni integracijski CI](https://github.com/bren-wp/Fiskalizacija/actions/runs/47443335052): uspjeh, uključujući stvarni HR Schematron. Ispravan interni testni kandidat bez neuspjelih HR pravila, stari neispravan kandidat i nepoznati KPD odbijeni.
- [PR CI](https://github.com/bren-wp/Fiskalizacija/actions/runs/47443340627): uspjeh.
- [Vizualne provjere i snimke](https://github.com/bren-wp/Fiskalizacija/actions/runs/47442993281): uspjeh, stvarni PHP/MySQL prikazi s isključivo testnim podacima.

Objava je dopuštena samo ako integracijski CI uspije i na točnom glavnom commitu. Prolaz HR Schematrona ne predstavlja potpunu EN16931 validaciju niti prihvat eRačuna kod informacijskog posrednika.

## Ograničenja

Stvarni EDUC certifikat i mrežni CIS/JIR prihvat, neovisna potvrda produkcijskog WSDL-a, zakonsko izdavanje računa i storna, razmjena eRačuna i eIzvještavanje, službeni porezni obrasci, automatizirana SaaS naplata i potpuni oporavak stvarne MySQL baze ostaju nedovršeni. Svih 30 razvojnih faza ostaje obvezno. Prije nadogradnje napraviti provjerenu sigurnosnu kopiju i pokrenuti CLI migraciju na zasebnoj bazi. Nikakvi stvarni korisnički podaci ne pripadaju javnom repozitoriju.
