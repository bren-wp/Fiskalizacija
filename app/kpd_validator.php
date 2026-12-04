<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
// Popis iz priloženog HR Schematrona 13.03.2026. Nije opisni DZS katalog.
function hrValidatorKpdCodes(): array {
 static $set=null;if($set!==null)return $set;
 $path=dirname(__DIR__).'/resources/kpd/hr-validator-2026.txt';
 $bytes=is_file($path)?file_get_contents($path):false;
 if($bytes===false||!hash_equals('2df152451e2e67ddc2c112cc49d2cb0213658f3f3c5fa1aba795af40611fdb49',hash('sha256',$bytes)))throw new LogicException('Popis oznaka HR validatora nije verificiran.');
 $codes=explode("\n",rtrim($bytes,"\n"));if(count($codes)!==3359||count(array_unique($codes))!==3359)throw new LogicException('Nepotpun popis HR validatora.');
 return $set=array_fill_keys($codes,true);
}
function hrValidatorKpdContains(string $code,string $date): bool {
 $date=dateValue($date);
 // Ograniči korištenje ovog snimka na 2026.; ne tvrdi valjanost u novoj verziji.
 if($date<'2026-03-15'||$date>'2026-12-31')throw new DomainException('Nema potvrđenog popisa HR validatora za zadani datum.');
 return isset(hrValidatorKpdCodes()[$code]);
}
// Provjera potpunosti opisnog kataloga prema šifrarniku HR validatora, ne potvrda naziva.
function hrValidatorCheckCatalog(array $catalog,string $date): void {
 $date=dateValue($date);if($date<'2026-03-15'||$date>'2026-12-31')throw new DomainException('Nema odgovarajuće verzije kontrolnog popisa.');
 $expected=hrValidatorKpdCodes();$actual=[];
 foreach($catalog as $code=>$rows){foreach($rows as $r)if($r['from']<=$date&&($r['to']===null||$date<=$r['to'])){$actual[$code]=true;break;}}
 if(array_diff_key($expected,$actual)||array_diff_key($actual,$expected))throw new DomainException('Opisni katalog ne odgovara svim oznakama iz priloženog HR validatora.');
}
