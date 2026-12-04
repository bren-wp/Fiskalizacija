# Izvoz i izolirani oporavak baze

Potrebni su Linux, PHP CLI s libsodium i proc_open, MySQL 8 klijentski alati (mysql i mysqldump), privatni direktorij 0700, klijentski .cnf s pravima 0600 te odvojeni 32-bajtni ključ kodiran base64. Ne koristiti konfiguraciju s opcijama force, init-command ili drugim neprovjerenim dodatnim naredbama. Za konzistentan izvoz sve tablice moraju biti InnoDB; zaustaviti migracije i DDL tijekom izvoza. Koristiti namjenski korisnički račun s minimalnim pravima. Za oporavak obvezan je zaseban izolirani MySQL poslužitelj ili instanca te račun s pravima isključivo nad novom praznom bazom `faktivo_restore_*`. Naziv sam po sebi nije dokaz izolacije. Ne koristiti produkcijske vjerodajnice za oporavak.

```
php bin/database-backup.php dump /private/export.cnf faktivo /private/export.fbk < /private/backup.key
FAKTIVO_ISOLATED_RESTORE=YES php bin/database-backup.php restore /private/restore.cnf faktivo_restore_ci /private/export.fbk < /private/backup.key
```

Izvoz se strujno šifrira bez međudatoteke SQL-a. Uvoz započinje tek nakon autentifikacije svih blokova i provjere prazne ciljne baze. Privremeni dešifrirani SQL čuva se u privatnom direktoriju te se uklanja pri redovnom završetku; nakon nasilnog prekida provjeriti skrivene datoteke. DDL u MySQL-u nije jedna transakcija; nakon neuspjeha odbaciti nepotpunu testnu bazu i ponovno provesti oporavak u novoj. Ne preusmjeravati aplikaciju na oporavljenu bazu prije usporedbe podataka i poslovnih testova. Zasebno sačuvati konfiguraciju, ključeve trezora i MFA. Automatski produkcijski rollback, raspored i oporavak cijele aplikacije nisu implementirani. Stvarni MySQL izvoz/uvoz nije izvršen u ovom okruženju.
