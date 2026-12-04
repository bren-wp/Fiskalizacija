# Faktivo 0.13.0-alpha — izvještaj

## Izvršene izmjene
- DZS KPD 2025, 2027. revizija: 3354 hrvatska naziva šesteroznamenkastih potkategorija (3359 - 17 + 12), 72 zamjene. Izvor izmjena: NN 119/2026, 1423, 19.10.2026., https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html. Ručni prijepis 84 retka tablica iz prikaza službenog izvora; nije izvorni HTML. Integritet i potpunost skupa testirani, neovisna usporedba svih naziva još predstoji. Nije kompletna hijerarhija 2027. ni novi službeni HR validator. Pretraživanje vrijedi do 31.12.2027.; fiskalni dokumenti za 2027. ostaju blokirani.
- Dobavljači i interni troškovi: nove tablice, izolacija subjekata, transakcije, provjera ovlasti, jedinstvena referenca, kontrola iznosa, mjesečni pregled, poništenje s razlogom i audit događajem, ograničenje prikaza na 200 redaka. Nema brisanja zapisa, evidencije plaćanja, odbitka pretporeza, ulaznih eRačuna, računovodstvenih knjiženja, uređivanja dobavljača ni ponovnog unosa poništene reference. Korisničko i superadministracijsko sučelje implementirano, nije izvršno provjereno s MySQL bazom.
- Migracija dodaje dvije tablice bez prepisivanja postojećih podataka. Prije nadogradnje obvezna kopija i testni povrat.

## Izvršene provjere
- 224 lokalne PHP provjere, 6 preskočenih skupina.
- 42 PHP datoteke: sintaksa.
- 9 Python provjera; četiri glavne službene XSD sheme; Java XMLDSig i dvosmjerna PHP OpenSSL/libxml – Java interoperabilnost. HR kandidat prolazi UBL XSD, ne predstavlja HR Schematron prihvat.
- JavaScript sintaksa.

## Blokade
Nedostaju MySQL, PDO MySQL, DOM, SOAP, PHP cURL, mbstring, Composer, Docker, Maven i XSLT2. Lokalno preuzimanje službenog HTML-a ne uspijeva zbog DNS-a. Priloženi PROD WSDL pokazuje na EDUC. Nema stvarnog EDUC JIR-a ni potvrde produkcijskog XMLDSig-a. Potpuni HR CIUS/EXT i EN16931 nisu izvršeni. Nema zakonskog izdavanja računa ni pune fiskalizacije 2.0. GitHub CI i release nisu izvršeni. Nije produkcijsko izdanje.

## Preostali moduli
Samoregistracija, oporavak lozinke, višestruki subjekti po korisniku, kompletna administracija, izdavanje računa, predujmovi i storna, ulazni i izlazni eRačuni, eIzvještavanje, evidencija naplate, porezna oslobođenja i posebni postupci, poslovni prostori i operateri, HUB3, KPR i PO-SD, PDV evidencije, portal knjigovođe, analitika, periodični računi, pretplate, backup/restore i puni sigurnosni audit ostaju nedovršeni. Svih 30 razvojnih faza ostaje obvezno; broj lokalnih testova nije mjera produkcijske dovršenosti.
