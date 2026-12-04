# Službeni F2 izvori (12.02.2026.)

Izvorne datoteke preuzete s https://porezna.gov.hr/fiskalizacija/api/dokumenti/175 i https://porezna.gov.hr/fiskalizacija/api/dokumenti/187, GitHub Actions run 47449041602. Arhive pregledane, SHA-256 provjeren u tools/install_f2_sources.py. WSDL i XSD ostaju byte-identični; folder schema usklađen s relativnim WSDL importom. Oba WSDL-a imaju prazan soap:address i soapAction; ne predstavljaju konfiguraciju transporta. Oba paketa izostavljaju xmldsig-core-schema.xsd; koristi se byte-identična ovisnost iz prethodno potvrđenog CIS EDUC paketa (SHA-256 b5dc8ff871278af321723ce0ea0489ee8a3b95e282254f9fd774f91ed4fc0932). Službeni dokumenti nisu dio autorske MIT licence vlastitog koda.

XSD provjera ne potvrđuje poslovna pravila, potpis, identitet ili prihvat Porezne uprave.
