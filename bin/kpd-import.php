<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/kpd_repository.php';
require_once dirname(__DIR__).'/app/kpd_bundled.php';
try {
 if($argc!==6||!in_array($argv[5],['CONFIRM-LOCAL-CATALOG','CONFIRM-HR-2026-CATALOG','CONFIRM-REVIEWED-2027-CATALOG'],true))throw new DomainException('Uporaba: CSV SHA256 DATUM IZVOR CONFIRM-LOCAL-CATALOG|CONFIRM-HR-2026-CATALOG|CONFIRM-REVIEWED-2027-CATALOG');
 if(!is_file($argv[1])||filesize($argv[1])>20000000)throw new DomainException('Datoteka nije dostupna.');$csv=file_get_contents($argv[1]);if($csv===false)throw new DomainException('Čitanje nije uspjelo.');
 if($argv[5]==='CONFIRM-HR-2026-CATALOG'){hrValidatorCheckCatalog(kpdCatalog($csv,$argv[2]),$argv[3]);echo "Potvrđeno svih 3359 oznaka prema HR validatoru; nazivi i podrijetlo ostaju predmet provjere.\n";}
 if($argv[5]==='CONFIRM-REVIEWED-2027-CATALOG'){if($argv[3]!=='2027-01-01')throw new DomainException('Neispravan datum verzije.');kpd2027CheckCatalog(kpdCatalog($csv,$argv[2]));echo "Potvrđen očekivani skup oznaka za 2027.; nazive treba neovisno provjeriti.\n";}
 echo 'Uvezen lokalni katalog #'.kpdImport($csv,$argv[2],$argv[3],$argv[4]).". Službeno podrijetlo i potpunost nisu automatski potvrđeni.\n";
}catch(Throwable $e){fwrite(STDERR,'Uvoz nije izvršen: '.get_class($e)."\n");exit(1);}
