<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/database_backup.php';
if($argc!==5){fwrite(STDERR,"Uporaba: php bin/database-backup.php dump|restore privatni.cnf naziv_baze arhiva.fbk\nKljuč (base64) preko STDIN-a. Restore isključivo u novu izoliranu faktivo_restore_* bazu.\n");exit(1);}
try{if($argv[1]==='restore'&&getenv('FAKTIVO_ISOLATED_RESTORE')!=='YES')throw new DomainException('Izolirani oporavak nije potvrđen.');$key=backupKey((string)fgets(STDIN));try{databaseBackupRun($argv[1],$argv[2],$argv[3],$argv[4],$key);}finally{sodium_memzero($key);}echo "Operacija završena. Provjerite integritet poslovnih podataka prije uporabe.\n";}catch(Throwable $e){fwrite(STDERR,"Operacija nije završena: ".($e instanceof DomainException?$e->getMessage():'provjerite MySQL alate, konfiguraciju i izoliranu bazu.')."\n");exit(1);}
