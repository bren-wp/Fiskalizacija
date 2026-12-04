# Faktivo v0.16.0-alpha — razvojno izdanje

Nadogradnja v0.15.0. Namjena: lokalno i izolirano testno okruženje. Nije stabilno ni produkcijski spremno.

## Ispravljeni poslovni procesi

- Evidencija stvarno izvršenog povrata neraspoređenog predujma, vezana uz izvorni primitak; ne šalje novac banci. Povrat i raspodjela dijele isti raspoloživi saldo. Prekomjeran povrat ili raspodjela se odbijaju. Jedinstvena oznaka prometa ne može se ponovno koristiti ni nakon poništavanja zapisa. Poništavanje služi ispravku pogrešnog unosa, ne stvarnom povratu novca.
- Mjesečni i godišnji radni pregled novčanog prometa uključuje izravne uplate i primljene predujmove te oduzima povrate. Raspodjele i odobrenja se ne računaju kao novi novčani primitak. Zasebni CSV izvozi ostaju dostupni; novi izvozi uključuju povijest poništenih zapisa, a sažeci ih isključuju. To je pregled trenutačno važećih evidencija, ne povijesni obračun stanja na datum, porezni obrazac ili eIzvještavanje.
- Promjena uloge rotira trajni identifikator generacije sesije. Stara sesija ili nedovršena MFA prijava ne može se oživjeti nakon deaktivacije i ponovne aktivacije. Sve sesije prethodne verzije moraju se ponovno prijaviti. MFA ključevi nisu mijenjani.
- Jedinstvena vremenska zona Europe/Zagreb za HTTP i CLI poslovne datume.
- Privremeni SQL pri oporavku na Linuxu otvara se u privatnom direktoriju, a naziv datoteke uklanja se prije dešifriranja. Podaci i dalje postoje u otvorenom deskriptoru, pa su potrebni odgovarajuće ovlasti i zaštita sustava. Ovo nije sigurno brisanje fizičkog medija ni potpuni oporavak baze.

## Nadogradnja

Nakon sigurnosne kopije i na izoliranoj bazi: `php bin/upgrade.php`. Nova migracija stvara `advance_refunds` i `user_session_epochs`. Ne briše poslovne podatke. Nema automatskog popunjavanja ni promjene postojećih uloga. Oba dodatka trebaju biti migrirana prije aktivacije novog web koda. MySQL migracija i transakcije nisu izvršno verificirane.

## Lokalna verifikacija

- 287 PHP provjera; 7 skupina preskočeno zbog nedostajućih ekstenzija/ovisnosti.
- 53 PHP datoteke: sintaksa prolazi.
- JavaScript sintaksa prolazi.
- 9 Python provjera prolazi; 4 glavne XSD sheme kompilirane, negativne provjere prolaze; integritet 30 službenih datoteka prolazi.
- Java XMLDSig i neovisna PHP OpenSSL/libxml interoperabilnost prolaze, ali ne i stvarna PHP DOM integracija.
- Novi MySQL testovi provjeravaju povrate, izolaciju subjekata, ovlasti, raspodjelu i opoziv sesija. Pripremljeni, neizvršeni.

## Blokade

Nisu dostupni MySQL/PDO MySQL, PHP DOM, SOAP, cURL, mbstring, Composer, Docker, Maven i XSLT2 procesor. Nije proveden stvarni EDUC poziv, prihvat JIR-a ni potpuna HR CIUS/EXT validacija. Priloženi PROD WSDL i dalje pokazuje na testni servis. Nema zakonskog izdavanja računa/predujmova/odobrenja, punog životnog ciklusa eRačuna, službenih poreznih obrazaca, automatske naplate pretplate ili izvršno potvrđenog povrata MySQL baze. Povrat već naplaćenih izdanih računa nije implementiran; novi modul pokriva samo neraspoređeni predujam. Nije proveden puni sigurnosni audit ni vizualno prihvatno testiranje sučelja. Svih 30 faza ostaje obvezno; nijedna nije proglašena potpuno produkcijski verificiranom.

Službeni izvori:
- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun
