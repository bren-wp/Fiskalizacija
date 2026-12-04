# Faktivo 0.9.0-alpha

Četiri korisnički priložena paketa integrirana su bez izmjene izvornog sadržaja u resources/official. Manifest bilježi SHA-256 arhiva i 30 datoteka. Podrijetlo nije neovisno kriptografski potvrđeno.

Pokrenuti `python3 tools/verify_bundles.py` (PHP CLI i Python lxml). Provjerava EDUC i PROD XSD na nepotpisanom internom CIS zahtjevu, UBL Invoice XSD na internoj pripremi, negativne kontrole i kompilaciju CreditNote XSD. HR Schematron zahtijeva XSLT2; nije izvršen. UBL XMLDSig shema s internim DTD dopuštena je samo za točan SHA-256; DTD u dokumentima i mrežni importi ostaju zabranjeni.

Ispravljena WSDL operacija racuni. Oba priložena WSDL-a imaju EDUC endpoint; PROD nije omogućen. Nema pravno valjanog izdavanja, stvarnog JIR-a ni MySQL prihvata. Nema promjene SQL strukture u ovoj verziji. Svih 30 faza ostaje obvezno.
