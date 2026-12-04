# Integracije i produkcijski kriteriji

## Trenutno stanje

Samostalna originalna PHP jezgra (bez preuzetog koda ili vanjskih paketa). Composer, PDO MySQL i pristup GitHubu nisu dostupni u razvojnom okruženju. InvoicePlane v2 nije kloniran niti ugrađen; odluka je privremena kako bi se isporučila testabilna baza bez neprovjerenih ovisnosti.

## Kandidati za ponovnu uporabu

- https://github.com/InvoicePlane/InvoicePlane-v2 — Laravel/Filament, MIT. Provjeriti stvarnu zrelost, kompatibilnost i migracije prije odluke o ugradnji.
- https://github.com/nticaric/fiskalizacija — pregledati aktualnost XML shema, potpisa, TLS provjere, certifikata i licencu.
- https://github.com/stboris/laravel-eracun — generator/validator hrvatskih eRačuna; zahtijeva provjeru kompatibilnosti s Laravelom i PHP verzijom. Nije transport niti potvrda usklađenosti.
- https://doc.eposlovanje.hr/ — provjeriti ugovor, API, autentikaciju, statusne odgovore i testno okruženje.

## Službeni izvori

- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci — tehnička specifikacija fiskalizacije 1.0 v2.7 (21.7.2026.).
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun — eRačun i službena dokumentacija.
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna — fiskalizacija 2.0 i eIzvještavanje.

## Redoslijed implementacije

1. Integracijski testovi MySQL, autorizacija i izolacija dvaju korisnika, sigurnosna revizija i backup/restore.
2. Nepromjenjivo izdavanje, zakonski broj računa po pravilima numeriranja, porezne kategorije i razlozi oslobođenja, iznimke, popusti, predujmovi i storna. Trenutni izračun je pojednostavljeni neto obračun na razini stavke, bez potvrde svih poreznih scenarija.
3. Fiskalizacija 1.0: sigurna pohrana certifikata, provjera isteka, poslovni prostor i operater, ZKI, XML potpis, provjereni CIS TLS, stvarni JIR, QR, outbox, oporavak nakon neizvjesnog odgovora. Isključivo testno okruženje do prolaska testova.
4. Fiskalizacija 2.0: UBL 2.1 s HR CIUS/EXT, potpuni KPD šifrarnik, službena validacija, slanje i primanje preko ovlaštenog posrednika, zasebna evidencija razmjene i fiskalizacije, eIzvještavanje, originalni XML i arhiva. Nije dovoljno samo generirati XML.
5. Knjigovodstvene evidencije, naplate, izvještaji, portal knjigovođe, uloge i dozvole, registracija, pretplate, superadmin, operativna sigurnost i produkcijski audit.

Produkcijska aktivacija zahtijeva provjerenu sukladnost, stvarne testne potvrde vanjskih sustava, dokumentirane scenarije grešaka i odobrenje odgovorne osobe. Ne postoje lažni JIR ili statusi poslanih računa.

## Ažuriranje 4. 12. 2026.
Aktualna objava F2 je specifikacija v1.17 (25. 11., objavljena 26. 11. 2026.). Pogledati `RELEASE-0.2.0.md` za službene izvore i granice implementacije. RSA-SHA256 komponenta ne uključuje XMLDSig kanonikalizaciju ni potpisivanje zahtjeva. Fiskalni transport ostaje blokiran.

## v0.3.0
Dodani su interni brojač pripreme i arhiva, generički UBL XML i adapter xmlseclibs. Nisu zakonski izdani računi niti je potvrđena fiskalizacija. Puni status i ograničenja u [izvještaju](RELEASE-0.3.0.md).
