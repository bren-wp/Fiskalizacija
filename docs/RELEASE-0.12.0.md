# Faktivo v0.12.0-alpha — lokalno razvojno izdanje

## Izvor i integritet podataka
Izvor: Državni zavod za statistiku (DZS), KPD 2025, priložena datoteka `KPD_2025_struktura.xlsx` i KLASUS tekstualni izvoz (`Temp.txt` i `Temp (1).txt` imaju isti SHA-256). Izvorne datoteke nisu mijenjane. U paket su uključeni normalizirani podaci, ne metapodaci radne knjige. Manifest sadrži kontrolne zbrojeve izvora i izlaza.

Usklađeno je svih 3.359 šesteroznamenkastih šifri s Excelom, TSV-om i priloženim HR Schematronom. Excel sadrži 5.828 različitih hijerarhijskih oznaka. Šifra 74.14.01 ima završni razmak u XLSX-u; uklonjen je samo okolni razmak. 81 hrvatski naziv razlikuje se nakon obrezivanja okolnih razmaka; za sve hrvatske nazive autoritativno je korišten priloženi XLSX, koji čuva znakove poput ≤ i ≥. Engleski nazivi potječu iz CP1250 izvoza; 78 ima znak `?`, što može značiti gubitak znakova. Nisu nagađani zamjenski znakovi. Engleski nazivi nisu izloženi kao provjereni nazivi u sučelju.

## Uporaba
- KPD šifrarnik za datume 1.1.2025.–31.12.2026. koristi ugrađeni katalog. Povijesno uvezene tablice ostaju netaknute; sučelje za taj interval preferira ugrađeni izvor. Opcionalni uvoz u MySQL: `php bin/kpd-install-bundled.php CONFIRM-BUNDLED-KPD`. Postojeći drugačiji katalog za isti datum zaustavlja uvoz. MySQL testovi nisu lokalno izvršeni.
- Reprodukcija: `python3 tools/build_kpd_catalog.py PATH_TO_XLSX PATH_TO_TSV PRIVATE_EMPTY_DIRECTORY`.
- Izmjene 2027.: izvor [NN 119/2026](https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html), primjena od 1.1.2027. Izmjene na razini potkategorija: 17 uklanjanja, 12 umetanja, 72 zamjene redaka. Očekivano 3.354 potkategorije. Službeni HTML nije moguće dohvatiti u lokalnom okruženju. `python3 tools/build_kpd_2027.py PRIVATE_OFFICIAL_HTML PRIVATE_2027_CSV --source-sha256 REVIEWED_SHA256` zahtijeva lokalnu kopiju HTML-a; neovisno provjerite izvornu datoteku, sve nazive i rezultat. Parser je testiran sa sintetičkim HTML-om, ne sa stvarnim HTML-om odluke. `php bin/kpd-import.php PRIVATE_2027_CSV CSV_SHA256 2027-01-01 'DZS NN 119/2026' CONFIRM-REVIEWED-2027-CATALOG` provjerava očekivani skup šifri i interval, ne potvrđuje točnost naziva. Nema automatskog uvoza niti aktivacije. Opisni katalog i hijerarhija za 2027. nisu dovršeni.

## Poslovna jezgra
Interna B2B priprema provjerava pripadnost KPD-a ugrađenom katalogu i ponovni izračun standardnih stopa PDV-a 5/13/25%. Grupni iznos mora biti jednak zbroju PDV-a stavki; neusklađeno zaokruživanje se odbija. Nema automatskog ispravljanja starih računa. Oslobođenja, posebni postupci, storna, fiskalno izdavanje i ostali porezni scenariji nisu dovršeni. Za 2027. interna priprema namjerno ostaje blokirana i nakon uvoza opisnog kataloga, dok se ne potvrdi odgovarajući fiskalni validator.

## Ograničenja
Nedostaju MySQL/PDO MySQL, PHP DOM, SOAP, cURL, mbstring, Composer, Docker, Maven i XSLT2. DNS prema vanjskim izvorima ne radi. Priložene CIS i UBL XSD sheme te ranija neovisna Java/libxml interoperabilnost mogu se lokalno provjeriti, ali nisu zamjena za PHP XMLDSig integraciju, službeni HR Schematron, EN16931, EDUC ili JIR. Produkcijski WSDL i dalje pokazuje na testni endpoint. Nema pravno valjanog izdavanja računa. Superadministracija nije proširena u ovom ciklusu. Nema nove SQL migracije. Nema objave na GitHubu. Ne koristiti u komercijalnoj produkciji.
