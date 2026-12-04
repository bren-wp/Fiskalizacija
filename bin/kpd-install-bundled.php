<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/kpd_bundled.php';require dirname(__DIR__).'/app/kpd_repository.php';
try {
 if($argc!==2||$argv[1]!=='CONFIRM-BUNDLED-KPD')throw new DomainException('Uporaba: php bin/kpd-install-bundled.php CONFIRM-BUNDLED-KPD');
 bundledKpdCatalog();$csv=file_get_contents(dirname(__DIR__).'/resources/kpd/kpd-2025.csv');
 $old=query('SELECT id,source_sha256 FROM kpd_releases WHERE effective_from=?',['2025-01-01'])->fetch();
 if($old){if(!hash_equals(BUNDLED_KPD_SHA,$old['source_sha256']))throw new DomainException('Postoji druga verzija za isti datum; podaci nisu izmijenjeni.');
 $stored=query('SELECT code,name,valid_from,valid_to FROM kpd_entries WHERE release_id=? ORDER BY code',[$old['id']])->fetchAll();$expected=[];foreach(bundledKpdCatalog() as $code=>$rows)$expected[]=['code'=>$code,'name'=>$rows[0]['name'],'valid_from'=>$rows[0]['from'],'valid_to'=>$rows[0]['to']];if($stored!==$expected)throw new DomainException('Postojeći katalog ne odgovara paketu; podaci nisu izmijenjeni.');echo 'Katalog već uvezen i podudaran. #'.$old['id']."\n";exit(0);}
 echo 'Katalog uvezen #'.kpdImport($csv,BUNDLED_KPD_SHA,'2025-01-01',BUNDLED_KPD_SOURCE)."\n";
}catch(Throwable $e){fwrite(STDERR,'Uvoz nije izvršen: '.($e instanceof DomainException?$e->getMessage():get_class($e))."\n");exit(1);}
