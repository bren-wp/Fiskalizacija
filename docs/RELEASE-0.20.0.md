# Faktivo v0.20.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje.

- PHP XAdES-B kandidat za F2 poruke: RSA-SHA256, exclusive C14N, dvije SHA-256 reference, SigningCertificateV2 s SHA-512 sažetkom i DER IssuerSerialV2, SigningTime i DataObjectFormat.
- Neovisna Java XMLDSig provjera obiju referenci, odbijanje promjene poslovnog sadržaja i SignedProperties.
- Službeni F2 paketi dodani u alat za preuzimanje i inventar; zaseban CI za privremenu provjeru izvora. Nema automatskog aktiviranja ili povjerenja u preuzete sheme.
- Produkcijski transport ostaje isključen. Kriptografska provjera nije potvrda potpune ETSI XAdES-B sukladnosti, službene XSD validacije, ovlasti certifikata ni prihvata Porezne uprave.
- Sve prethodne MySQL, F1 XMLDSig, UBL i HR Schematron provjere ostaju obvezne. Nema SQL migracije.

Izvor: [F2 tehnička specifikacija v1.17, poglavlje 11](https://porezna.gov.hr/fiskalizacija/api/dokumenti/222).

Nedovršeno: službeni F2 XSD/WSDL, stvarni EDUC, izdavanje računa, fiskalizacija ulaznih i izlaznih eRačuna, AMS/MPS, porezni obrasci, naplata pretplata i potpuni oporavak aplikacije.

## Službeni izvori
Oba paketa preuzeta su u CI-u i pregledana. Uvoze se isključivo potvrđeni SHA-256 izvori. PHP validira potpisanu naplatu i odbijanje prema službenom eIzvještavanje XSD-u. Izlazni i ulazni eFiskalizacija poslovni mapper nije dovršen. Puni XAdES ETSI test i stvarni prihvat i dalje predstoje.
