# Faktivo v0.8.0-alpha — lokalni razvojni paket

Nastavak iz v0.7.0. Zadržani su brending, hrvatski jezik, postojeća baza i svih 30 planiranih faza. Dodani su:

- alat za dohvat službenih izvora i manifest integriteta arhiva;
- neovisna lokalna XSD provjera s ograničenim razrješavanjem importa;
- normalizacija službenog KLASUS CSV izvoza uz kontrolni zbroj i očekivani broj potkategorija;
- odvojeno Docker/MySQL testno okruženje i stroža provjera prazne CI baze;
- jednokratni kodovi MFA oporavka, odvojeni od superadministratorskog pristupa;
- aditivna migracija `user_mfa_recovery` i dodatni MySQL integracijski testovi.

Lokalno izvršeno: 163 PHP provjere, 6 Python testova, 34 PHP sintaktičke provjere, JavaScript sintaksa, shell sintaksa. Testovi shema i uvoza koriste sintetičke testne ulaze, ne službene sheme/katalog. Pet skupina PHP integracijskih testova ostalo je preskočeno zbog nedostajućih ekstenzija/ovisnosti. Svi pokušaji dohvaćanja šest službenih izvora završili su DNS greškom; Docker nije instaliran. MySQL, CI, službena XSD/Schematron provjera, stvarni EDUC, JIR, zakonsko izdavanje, kompletni katalog i puna SaaS superadministracija nisu verificirani ni dovršeni. Oporavak MFA koristi privilegirani CLI, nije samostalni korisnički postupak; njegova transakcijska potrošnja nije izvršno provjerena. Nema GitHub objave. Ne koristiti u produkciji.

Detalji: `INTEGRATION-0.8.0.md`, `verification/`.
