# Faktivo v0.14.0-alpha — izvještaj

Nadogradnja v0.13.0. Ovaj paket nije spreman za komercijalnu produkciju.

## Stvarne izmjene

- Evidencija vanjskih izdanih računa, naplate u centima, parcijalne i potpune naplate, poništenja uz audit. Nema izdavanja računa ni automatskog povezivanja banke.
- Mjesečni predlošci i CLI scheduler: transakcijski nastanak nacrta, čuvanje dana u mjesecu, povijest izvršavanja, pauza. Ne izdaje račun.
- Ručna arhiva UBL Invoice XML-a, ograničenje veličine, XSD integritet, provjera OIB-a kupca, odbijanje duplikata i interni prigovor, preuzimanje izvornog XML-a uz SHA-256. Nema službenog zaprimanja, provjere autentičnosti pošiljatelja ili slanja odgovora. CreditNote uvoz nije podržan.
- Mjesečni i godišnji radni CSV izvještaji, pregled naplate po načinu plaćanja i troškova. Uloga čitanja služi knjigovođi unutar jednog subjekta. Nema službenih obrazaca ili predaje poreznih podataka.
- Uređivanje dobavljača s blokadom promjene OIB-a nakon evidentiranja troškova. Ručno dodjeljivanje SaaS paketa s poviješću, bez pretplatne naplate i prava po planu.
- Streaming šifriranje i autentificirano dešifriranje postojećeg SQL izvoza kroz CLI; nije puni automatizirani backup/restore.
- Šest novih tablica, bez brisanja starih. Migracije i funkcionalne MySQL provjere pripremljene, ali nisu lokalno izvršene.

## Status 30 faza

| Faza | Stanje |
|---|---|
| 01 Arhitektura | djelomična |
| 02 UI/UX i brending | djelomično, bez vizualnog prihvata |
| 03 Registracija i autentikacija | CLI provision, MFA; javna registracija i reset nisu dovršeni |
| 04 Multi-tenant | SQL izolacija, integracijski prihvat nedostaje |
| 05 Uloge | RBAC, čitanje/knjigovođa; DB test nedostaje |
| 06 Poslovni subjekti | osnovni podaci |
| 07 Klijenti/dobavljači | evidencija i uređivanje dobavljača |
| 08 Proizvodi/usluge | osnovni katalog |
| 09 KPD | katalozi 2025 i 2027, daljnji regulatorni prihvat |
| 10 Izdavanje računa | nacrti/interne pripreme, zakonsko izdavanje blokirano |
| 11 Ponude | numeriranje i arhiviranje, DB test nedostaje |
| 12 Predujmovi i storna | nije implementirano |
| 13 Fiskalizacija 1.0 | EDUC adapter, stvarni JIR nedostaje |
| 14 Fiskalizacija 2.0 | UBL priprema, nema razmjene niti fiskalizacije |
| 15 Izlazni eRačuni | interna priprema, slanje nedostaje |
| 16 Ulazni eRačuni | ručni XSD uvoz, službeno zaprimanje nedostaje |
| 17 eIzvještavanje | radni podaci naplate/prigovora, službeni servis nedostaje |
| 18 Naplate | vanjski računi, DB test nedostaje |
| 19 Troškovi | evidencija i poništavanje, DB test nedostaje |
| 20 PDF i HUB3 | PDF predložak, HUB3 nedostaje |
| 21 Poslovni prostori i operateri | DEMO priprema, produkcijsko upravljanje nedostaje |
| 22 Porezne evidencije | radni izvoz, zakonska evidencija nedostaje |
| 23 KPR/PO-SD | radni izvještaj naplata, obrasci nedostaju |
| 24 PDV | osnovni izračuni i radni troškovi, puni obračun/obrasci nedostaju |
| 25 Knjigovođa | read-only unutar subjekta, višesubjektni portal nedostaje |
| 26 Analitika | osnovni mjesečni/godišnji pregled |
| 27 Periodični računi | mjesečni nacrti, automatsko izdavanje blokirano |
| 28 SaaS i superadmin | MFA i ručni paketi, naplata nedostaje |
| 29 Backup | šifriranje izvoza, DB restore i automatizacija nedostaju |
| 30 Sigurnost | lokalni testovi, potpuni audit nedostaje |

## Provjera

PHP 8.4.24: 252 prolaza, 7 skupina preskočeno; 48 PHP datoteka bez sintaktičkih grešaka; Node provjera; 9 Python provjera; 4 glavne XSD sheme; 5 Java XMLDSig provjera. MySQL, PHP DOM, SOAP, cURL, Composer, Docker, Maven i XSLT2 nisu dostupni. Službeni HR Schematron nije izvršen. PROD WSDL i dalje pokazuje na EDUC. Nije izvršena stvarna fiskalizacija ni objava GitHub Releasea.

Službeni izvori: https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci i https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna. Evidencija i izvoz ne zamjenjuju službenu fiskalizaciju ni eIzvještavanje.
