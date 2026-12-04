# Faktivo 0.2.0-alpha — izvještaj izdanja

Datum: 4. 12. 2026.

## Promjene

- Numeriranje ponuda po subjektu i godini; transakcijski brojač, jedinstveni ključevi i idempotentno izdavanje.
- Arhiva ponuda s poslovnim snapshotom i SHA-256 provjerom integriteta. Izmjena i brisanje izvornog nacrta blokirani aplikacijskim kodom; FK dodatno blokira brisanje.
- Hrvatski IBAN s provjerom mod 97, ponovni izračun iznosa prije izdavanja ponude.
- Poslužiteljski PDF predložak s Dompdf integracijom; ovisnost se instalira zasebno. Lokalno testiran HTML, ne PDF render.
- RSA-SHA256 potpisivanje ulaznih bajtova i verifikacija u testu. Lokalna XSD validacija pripremljena za pouzdane lokalne sheme; bez službenih shema i bez provjere poslovnih pravila.
- Nadogradnja dodaje dvije tablice. CI testovi nadogradnje, izolacije subjekata, numeriranja i arhive.

## Službeni izvori provjereni 4. 12. 2026.

- [F1 tehnička dokumentacija](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci): v2.7 od 21. 7. 2026., WSDL v1.10. PDF v2.7 nije bio dostupan za izravni pregled u ovom ciklusu.
- [Prijelaz na SHA-256 i TLS 1.2+](https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/gotovinski-racuni-novosti/o/sustav-fiskalizacije): ukidanje RSA-SHA1 i TLS 1.1 u produkciji 1. 1. 2027.
- [F2 dokumentacija](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna): objava 26. 11. 2026.
- [F2 specifikacija v1.17](https://porezna.gov.hr/fiskalizacija/api/dokumenti/222): povijest promjena v1.16 (S013, izmjene tipova dokumenata i valuta), v1.17 (uklonjene dvije francuske VATEX šifre). Potrebno primijeniti kompletna pravila, ne samo promjene.
- [eRačun](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun) i [ePoslovanje API v2](https://doc.eposlovanje.hr/).

## Rezultati i granice

Lokalno: 41 uspješna provjera, 10 PHP datoteka prolazi provjeru sintakse, JavaScript prolazi provjeru sintakse. DOM/XSD i Dompdf testovi preskočeni. MySQL testovi nisu pokrenuti (nedostaje PDO MySQL i poslužitelj). CI konfiguriran, ali nije izvršen. Nije potvrđen rad sučelja nakon autentikacije niti paralelno numeriranje. Nema produkcijskog izdanja ni objave na GitHubu. Zakonska usklađenost nije potvrđena.

## Uvjeti za daljnje izdanje

1. Izvršiti MySQL CI i testirati paralelne transakcije, rollback i nadogradnju stvarne kopije baze.
2. Dovršiti izdavanje računa, porezno grupiranje i specifične režime PDV-a; definirati poslovne prostore, operatere i broj računa.
3. F1: preuzeti v2.7 i WSDL, dovršiti ZKI prema specifikaciji (ne poistovjećivati ga s XMLDSig), XMLDSig RSA-SHA256, XSD validaciju, TLS, provjeru potpisanog odgovora, obradu JIR-a i oporavak u slučaju nepoznatog rezultata slanja. Testirati s EDUC certifikatom.
4. F2: UBL 2.1 s aktualnim HR CIUS pravilima, službeni validator, KPD, posrednik, ulazni i izlazni dokumenti, fiskalizacija i eIzvještavanje uz dokaz prihvata.
5. Zaključati i auditirati Composer ovisnosti; dovršiti sigurnosni audit, ovlasti, superadministraciju, zaštitu certifikata i backup.

Svih 30 razvojnih faza ostaje u planu. Nijedna produkcijska tvrdnja ne temelji se na simuliranoj fiskalizaciji.
