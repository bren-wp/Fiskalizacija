# Faktivo v0.21.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje.

- Trajna F2 arhiva blokiranih potpisanih fiskalnih kandidata za standardni ulazni/izlazni UBL 380. Izvorni XML i potpisani zahtjev, SHA-256, certifikat, identitet dokumenta, korisničke ovlasti, nedestruktivno poništavanje i audit. Nema stanja poslan ili fiskaliziran.
- Native PHP provjera strogog lokalnog XAdES profila: obje reference, potpis, pin certifikata, certifikat u potpisu, SigningCertificateV2, IssuerSerialV2, vrijeme i jedinstveni ID.
- Samostalni validator potpisanog odgovora za četiri operacije prema službenim XSD shemama; testni odgovor nije prihvat Porezne uprave. idZahtjeva generira Porezna uprava (v1.17 §5.7.1.1), pa validator ne uspostavlja korelaciju niti mijenja stanje arhive.
- CLI za blokiranu pripremu: FAKTIVO_VAULT_KEY se postavlja sigurno izvan javne mape; php bin/f2-stage.php COMPANY USER I|U FINGERPRINT BLOCKED-DEMO-ONLY < privatni.xml. Nema mrežnog slanja.
- Migracija database/upgrade-0.21.0.sql dodaje tablicu bez brisanja poslovnih podataka. Prije nadogradnje provjeriti kopiju i pokrenuti php bin/upgrade.php na testnoj bazi.

Granice: profil potpisa nije opća ETSI validacija; stvarni odgovori, pouzdana mrežna korelacija, provjera ovlaštenja PU, AMS/MPS, transport, zakonsko izdavanje i svi porezni postupci te automatska naplata pretplata ostaju nedovršeni. Ne koristiti stvarne poslovne podatke.
