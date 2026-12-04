# Šifriranje sigurnosne kopije

Administratorski CLI izvan javnog web direktorija. Alat šifrira i provjerava postojeću datoteku SQL izvoza, a ne izrađuje sam MySQL snapshot. Izradite konzistentan izvoz cijele InnoDB baze uz zaustavljene migracije, npr. pomoću mysqldump --single-transaction --quick. Lozinke ne stavljajte u naredbu; koristite zaštićenu konfiguraciju MySQL klijenta. Izvoz i obnovu provjerite na zasebnom testnom poslužitelju. Ne koristi se automatski uvoz u aktivnu bazu.

1. U privatnom direktoriju s ograničenim pravima (`umask 077`) generirajte ključ: `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;' > backup.key`. Čuvajte ga odvojeno od arhive. Zasebno sačuvajte konfiguraciju i ključeve trezora fiskalnih certifikata i MFA iz sigurnog spremišta; bez njih povrat baze nije potpuni oporavak.
2. `php bin/backup.php encrypt /private/export.sql /private/export.fbk < /private/backup.key`
3. `php bin/backup.php decrypt /private/export.fbk /private/recovered.sql < /private/backup.key`
4. Uvezite obnovljeni SQL u novu praznu testnu bazu prema uputama hostinga. Provjerite tablice, broj redaka i ključne poslovne operacije prije odluke o produkcijskom povratu. Izbrišite nezaštićene privremene SQL kopije kad više nisu potrebne prema pravilima pohrane.

Format koristi libsodium secretstream XChaCha20-Poly1305 s autentificiranim završnim blokom. Izlaz se objavljuje tek nakon uspješne obrade i bez prepisivanja postojeće datoteke. Provjereno lokalno na binarnim testnim podacima, ne na stvarnom MySQL izvozu. Oporavak nakon pada OS-a, automatski raspored, rotacija ključeva, konfiguracijski backup i udaljena pohrana nisu implementirani. Koristite privatni lokalni datotečni sustav koji podržava hard link; nakon nasilnog prekida provjerite skrivene .faktivo-* privremene datoteke.
