# Faktivo 0.7.0-alpha — izvještaj

Nadogradnja izvornog ZIP paketa 0.6.0. Nova tablica `user_mfa` bez izmjena ili brisanja postojećih poslovnih tablica. Stare sesije namjerno prestaju vrijediti. TOTP s RFC testnim vektorima, XChaCha20-Poly1305 s AAD vezanim za korisnika i verziju upisa, zabrana ponovnog korištenja koda, ograničenje pokušaja po računu, rotacija sesije nakon oba koraka prijave, 30 min neaktivnosti / 8 sati ukupno. Superadministratorska ovlast zahtijeva aktivan MFA. CLI aktivacija i opoziv; nema samoposlužne aktivacije, oporavka ili rotacije ključa. KPD pretraga i agregirana MFA statistika u administraciji.

## Službeni izvori provjereni 4.12.2026.

- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci — v2.7 i WSDL EDUC/PROD v1.10.
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun — HR specifikacija 12.3.2026., validator 13.3.2026. (primjena 15.3.), UBL 2.1 15.4.2026., KPD izmjene od 1.1.2027.

ZIP EDUC i binarna datoteka validatora nisu dostupni za preuzimanje u radnom okruženju. Ne postoji potvrda sukladnosti. Potpuni KPD katalog nije uvezen. Stvarni EDUC certifikat i poziv nisu provedeni. Produkcijska fiskalizacija i izdavanje računa ostaju isključeni. PHP 8.4 CLI nema PDO MySQL, DOM, SOAP, cURL, mbstring ni Composer pakete. Testovi koji zahtijevaju te komponente nisu izvršeni. GitHub CI pripremljen, neizvršen. Ne instalirati s pravim poslovnim podacima.

Svih 30 razvojnih faza ostaje obvezno. Nije stabilno komercijalno izdanje.

Lokalne provjere: 155 uspješnih, 5 izričito preskočenih skupina; 34 PHP datoteke bez sintaktičkih grešaka; Node provjera JavaScripta uspješna. MySQL testovi nisu pokrenuti.
