# Faktivo v0.22.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje.

- F2 trajna dostava standardnog ulaznog i izlaznog eRačuna: red, ekskluzivni lease, maksimalno pet pokušaja i eksponencijalni backoff samo za grešku prije mreže. Istek leasea i svaki nepoznati mrežni ishod ostaju u ručnoj provjeri. Nema automatskog ponavljanja nakon slanja.
- SOAP 1.1 adapter za službeni EDUC endpoint iz v1.17 §10.1: https://cistest.apis-it.hr:8509/FiskalizacijaServiceEprod. Prazan SOAPAction iz potvrđenog WSDL-a. TLS provjera hosta i CA, HTTPS-only, bez redirekcija i proxyja, ograničenja vremena i veličine odgovora.
- Samo privilegirani CLI, izričita potvrda, zasebna isključena konfiguracija, ručno pregledani DEMO certifikat i pin javnog aplikativnog EDUC certifikata odgovora (fiskalcistest). Nema produkcijskog endpointa u adapteru.
- Korelacija odgovora unutar istog sinkronog pokušaja, tokena, hash-a zahtjeva, vremena, potpisa i XSD-a; UUID Porezne uprave odvojen od lokalnog ID-a i jedinstven u evidenciji. Prihvat se označava kao prijavljeni EDUC ishod, nikada produkcijska fiskalizacija.
- Nedestruktivna migracija 0.22.0 dodaje dvije tablice. Poništavanje je dopušteno samo prije neizvjesnog mrežnog ishoda.
- CI testira trajni životni ciklus, zaštitu od duplikata i ponavljanja, SOAP omatanje, očuvanje potpisa i negativne XML slučajeve. Nema stvarnog poziva PU u CI-u.

## Konfiguracija
Kopirati f2-educ.config.example.php kao privatni f2-educ.config.php izvan public/. Provjeriti da aplikativni DEMO certifikat pripada ovlaštenom obvezniku i okolini. Ne unositi tajne u Git. Zaštićeni CLI: php bin/f2-delivery.php enqueue COMPANY USER ID; status COMPANY USER ID; send COMPANY USER ID F2-EDUC-ONLY (uz FAKTIVO_ENABLE_F2_EDUC=YES i ključ trezora). Ne koristiti stvarne poslovne podatke. Konfiguracija nije dokaz službenog ovlaštenja.

## Granice
Nije izvršen stvarni EDUC poziv niti potvrđen stvarni format potpisa odgovora. Ograničeni XAdES profil može odbiti drukčije valjane potpise, koji ostaju u review. Nema automatskog pomirenja nejasnog ishoda. Službena provjera ovlaštenja, AMS/MPS, fiskalizacija svih dokumenata, F1 JIR, zakonsko izdavanje, porezni obrasci, SaaS naplata i potpuni oporavak aplikacije ostaju nedovršeni. Prije nadogradnje provjeriti backup i migraciju u izoliranoj bazi.

Izvor: https://porezna.gov.hr/fiskalizacija/api/dokumenti/222 (v1.17, §5.7.1, §10.1, §11).

Dodatni lokalni testovi provjeravaju potpisani SOAP odgovor eFiskalizacije, vremensku svježinu, nepouzdani pin i podudaranje pokušaja. Prazno SOAP zaglavlje je dopušteno; nepoznata zaglavlja nisu. Testni odgovor nije mrežni prihvat.
