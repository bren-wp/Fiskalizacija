# Faktivo v0.23.0-alpha

Razvojno izdanje, samo za izolirano testno okruženje.

- F2 CLI scheduler za cron na PHP/MySQL hostingu, odvojena izričita postavka scheduler_enabled, najviše pet zahtjeva po pokretanju, izolacija poslovnog subjekta i certifikata, MySQL GET_LOCK zaštita od preklapanja. Trajna evidencija pokretanja, rezultata i prekinutih ciklusa. Postojeći lease i review ostaju obvezni. Ne preuzima neizvjesne ishode.
- Službeni zahtjev OvlastenjaFiskalizacije: opcionalni OIB, XAdES kandidat, XSD i WSDL SOAPAction; provjera potpisanog odgovora, svježine i OIB opsega. Radna priprema, inspekcija i eksplicitni EDUC adapter ograničen na OIB poslovnog subjekta. Ne dodjeljuje ovlasti automatski.
- Specifikacija v1.17 §6.2 navodi [0,N] ovlaštenih OIB-ova, ali službeni XSD 12.02.2026 zahtijeva barem jedan. Zadržan je strogi XSD, prazan popis nije prihvaćen. Ne mijenjati službene sheme.
- Migracija 0.23.0 dodaje jednu tablicu bez brisanja postojećih podataka. Prije nadogradnje provjeriti kopiju i pokrenuti migraciju na testnoj bazi.

## Raspored
Na privatnom hostingu nakon odobrenja DEMO konfiguracije postaviti scheduler_enabled=true u f2-educ.config.php i sigurno postaviti FAKTIVO_ENABLE_F2_EDUC=YES te FAKTIVO_VAULT_KEY izvan javne mape. Primjer cron naredbe: php /privatna/putanja/bin/f2-scheduler.php COMPANY USER 3 F2-EDUC-ONLY. Cron konfigurira administrator; nije instaliran automatski. Ne koristiti stvarne poslovne podatke. Funkcija f2SchedulerHistory prikazuje povijest samo ovlaštenom korisniku.

## Granice
EDUC adapter za dohvat ovlaštenja implementiran je, ali nije izvršeno stvarno EDUC slanje ni dohvat ovlaštenja. Službeni servis namijenjen je informacijskim posrednicima. AMS/MPS, potpune kategorije PDV-a, zakonsko izdavanje i svi porezni obrasci, pretplate i potpuni backup aplikacije ostaju nedovršeni. Novi scheduler nije aktiviran na korisničkom hostingu.

Izvor: https://porezna.gov.hr/fiskalizacija/api/dokumenti/222 (§6, §10, §11), https://porezna.gov.hr/fiskalizacija/bezgotovinski-racuni/bezgotovinski-racuni-novosti/o/novi-servis-dohvat-ovlastenja-fiskalizacija .

## Dohvat ovlaštenja
Samo potvrđeni informacijski posrednik, reviewed_intermediary=true i ostali EDUC preduvjeti. Privilegirana naredba `php bin/f2-authorization.php COMPANY USER F2-EDUC-AUTHORIZATION-ONLY`. Ograničeno na vlastiti OIB poslovnog subjekta; ne dodjeljuje ovlasti ni ne mijenja fiskalne statuse. Test praznog schedulera i konkurentne MySQL veze ne poziva mrežu.
