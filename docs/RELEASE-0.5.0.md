# Faktivo v0.5.0-alpha — izvještaj

Datum: 4.12.2026. Lokalni razvojni paket, ne produkcijsko izdanje.

## Promjene
- Dvije nove InnoDB tablice za stanje dostave i povijest događaja; postojeći zahtjevi nisu automatski stavljeni u red.
- Idempotentno stavljanje u red, zaključavanje zapisa i lease, ograničenje pokušaja (5), eksponencijalna odgoda (30, 60, 120, 240 s) samo prije mrežnog slanja. Istek leasea ili nepoznati ishod zahtijeva usklađivanje. Nema automatskog ponovnog slanja nejasnog zahtjeva.
- Eksperimentalni CLI SOAP 1.1 / HTTPS adapter samo za fiksnu EDUC adresu, TLS 1.2+, provjera TLS certifikata i naziva hosta, bez preusmjeravanja, ograničenje odgovora. Isključen prema zadanim postavkama. Traži lokalni WSDL/XSD i neovisno pribavljen certifikat odgovora. WSDL SOAP action i endpoint provjeravaju se prije slanja. Nije izvršno provjeren.
- Stroga provjera RSA-SHA256 XMLDSig korijena, jedinstvene reference, SHA-256 digest i očekivanog otiska certifikata; korelacija ID-a poruke; spremanje samo provjerenog odgovora u EDUC arhivu. Ne provjerava opoziv certifikata ni službeni lanac povjerenja; oslanja se na neovisno potvrđen otisak. Profil odgovora i WSDL nisu potvrđeni stvarnim CIS-om.
- Pregled statusa po poslovnom subjektu, CLI pregled normaliziranog KPD kataloga. Nema novog superadmin panela, RBAC-a ni HR CIUS validatora.

## Granice
Nedostaju PDO MySQL, DOM, cURL, SOAP, Composer i MySQL poslužitelj. Službeni WSDL/XSD i validator nisu dostupni u ovom okruženju; DNS dohvat ne radi. Neovisni KPD katalog nije pribavljen. Nijedan mrežni fiskalni poziv nije izvršen. Svi testovi potpisa odgovora, MySQL migracije, SQL zaključavanja i PDF renderiranja u CI-ju ostaju neizvršeni lokalno. Nije potvrđen službeni oblik SOAP actiona, profil potpisa odgovora, ponovno slanje ni prihvat JIR-a. Ne unositi stvarne podatke, ne slati produkcijske račune. CI nije pokrenut na GitHubu.

## Izvori
- https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci (v2.7 i WSDL v1.10)
- https://narodne-novine.nn.hr/clanci/sluzbeni/full/2025_12_153_2278.html (čl. 20–26: SOAP 1.1, testni certifikati)
- https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/eracun (KPD izmjene od 1.1.2027., validator od 15.3.2026. i UBL 2.1 od 15.4.2026.)
