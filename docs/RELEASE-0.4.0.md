# v0.4.0-alpha — lokalni razvojni paket

## Izmjene
- ZKI RSA-SHA256 / MD5 izlaz prema F1 v2.7, formatiranje broja i QR URL (bez generiranja slike).
- Ograničeni CIS XML zahtjev i ciljani XMLDSig adapter s referencom na Id korijena.
- Uvoz PKCS#12, provjera valjanosti i RSA ključa, XChaCha20-Poly1305 trezor vezan uz subjekt i otisak certifikata.
- Nedestruktivne tablice za DEMO certifikate, testne sekvence, lokalni outbox i pregled po subjektu; transakcijska priprema i kontrola integriteta pri izvozu.
- Verzije KPD kataloga, lokalni CSV parser (bez službenih podataka).
- Prošireni CI testovi baze i potpisa (nisu izvršeni u ovom okruženju).

## Ograničenja
PHP 8.4 CLI ima OpenSSL i Sodium, ali nema DOM, PDO MySQL, SOAP ili cURL. Nema MySQL poslužitelja ni Composera. XML potpis, XSD i PDF integracije nisu izvršno verificirane. Službeni WSDL/XSD ZIP nije dohvaćen; nema službenog KPD kataloga ni HR validatora. Nema produkcijskog transporta, pravnog izdavanja, prihvata JIR-a, izvršnog outbox radnika, superadministracijskog panela ili provjere sigurnosti cijelog sustava. Nema GitHub izdanja. Koristiti samo sa sintetičkim podacima. Svih 30 razvojnih faza ostaje obvezno.
