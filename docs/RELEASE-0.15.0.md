# Faktivo v0.15.0-alpha

Razvojno izdanje, nije spremno za komercijalnu produkciju.

- Nova evidencija stvarno primljenih predujmova i raspodjela na vanjske račune.
- Evidentiranje vanjskih odobrenja, poništavanje usklađenja bez brisanja povijesti, izračun otvorenog iznosa koji uključuje uplate i usklađenja.
- Izvozi predujmova i usklađenja za knjigovođu. Ne predstavljaju službene porezne obrasce. Nisu implementirani izdavanje, fiskalizacija, povrati primljenih predujmova, porezni učinci odobrenja ni odobrenja koja zahtijevaju povrat već plaćenog iznosa.
- Novi CLI za streaming šifrirani MySQL izvoz i oporavak u izoliranu praznu bazu. Stvarno izvršavanje MySQL alata nije potvrđeno.
- Dvije nove tablice u nedestruktivnoj migraciji. Prije nadogradnje napraviti kopiju i provjeriti migraciju.

Lokalni rezultati: 270 PHP provjera, 52 PHP datoteke bez sintaktičkih grešaka, 9 Python testova, četiri XSD sheme, pet Java XMLDSig provjera. Nedostaju MySQL, PHP DOM, SOAP, cURL, mbstring, Composer, Docker, Maven i XSLT2. MySQL testovi su prošireni ali neizvršeni. Nema potvrđenog EDUC poziva ili JIR-a, HR CIUS/EXT validacije, zakonskog izdavanja računa, automatske naplate pretplate ili cjelovitog sigurnosnog audita. Svih 30 faza ostaje obvezno; nijedna se ne proglašava produkcijski verificiranom.

Službeni izvori provjereni 4.12.2026.: https://porezna.gov.hr/fiskalizacija/gotovinski-racuni/tehnicki-podaci/o/tehnicki-podaci ; https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/fiskalizacija-bezgotovinskih-racuna ; https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/bezgotovinski-racuni-novosti/o/primljeni-predujmovi .
