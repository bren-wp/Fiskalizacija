# Faktivo v0.18.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje. Nije potvrđeno zakonsko izdavanje računa.

## Promjene
- Stvarni MySQL dump i izolirani restore cijelog poslovnog testnog skupa u CI-u. Usporedba definicija svih tablica i sažetaka svakog retka, provjera pogrešnog ključa, izmijenjene arhive, nepraznog odredišta i nepromijenjenog izvora.
- Oporavak koristi ograničeni račun koji ima ovlasti samo nad izoliranom ciljnom bazom. Za stvarni oporavak administrator mora sam kreirati novu ciljnu bazu i takav račun; naziv baze sam po sebi nije sigurnosna granica. Ne uvoziti arhive iz nepoznatih izvora.
- MySQL klijent za oporavak ne prihvaća lokalni infile i ne pokušava ponovno uspostaviti prekinutu vezu.
- Fiskalne transakcije zaključavaju poslovni subjekt prije ponovne provjere ovlasti. Neispravna EDUC konfiguracija odbija se prije preuzimanja zahtjeva i trošenja pokušaja.
- Produkcijski fiskalni transport ostaje blokiran. Za stvarni EDUC prihvat potreban je ovlašteni aplikativni certifikat i neovisno provjeren certifikat odgovora. Ne pohranjivati privatne ključeve u repozitorij.

## Ograničenja
Provjera baze ne obuhvaća konfiguracijske datoteke, vanjske certifikate ili ključeve; njih treba zasebno sigurno pohraniti. Oporavak nije automatski preklop produkcijske baze, a MySQL DDL nije jedna transakcija. Potpuna fiskalizacija 1.0/2.0, porezni obrasci, zakonski dokumenti i naplata pretplata ostaju nedovršeni. Porezna uprava najavila je obnovu TLS certifikata testnog CIS-a 9. prosinca 2026.; TLS i certifikat za XML potpis odgovora provjeravaju se odvojeno.

[Službena obavijest](https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/bezgotovinski-racuni-novosti/o/istek-posluziteljskog-certifikata-2026)
