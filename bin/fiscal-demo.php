<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/fiscal_outbox.php';
// Nema mrežnog slanja; ovo je lokalni EDUC razvojni alat.
try {
 $mode=$argv[1]??'';if($mode==='status'&&$argc===2){echo json_encode(fiscalReadiness(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";exit;}
 if($mode==='import'&&$argc===6&&$argv[5]==='DEMO-ONLY'){$key=vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');$path=$argv[4];if(!is_file($path)||filesize($path)>1048576)throw new DomainException('Neispravna datoteka.');$p12=file_get_contents($path);$password=rtrim((string)fgets(STDIN),"\r\n");echo demoImport((int)$argv[2],(int)$argv[3],$p12,$password,$key)."\n";exit;}
 if($mode==='stage'&&$argc===12&&$argv[11]==='DEMO-ONLY'){$key=vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');$schema=realpath($argv[10]);if(!$schema||!is_file($schema))throw new DomainException('Nedostaje lokalna XSD shema.');echo demoQueue((int)$argv[2],(int)$argv[3],(int)$argv[4],$argv[5],$argv[6],$argv[7],$argv[8],$argv[9],$key,$schema)."\n";exit;}
 if($mode==='export'&&$argc===5){echo demoOutboxXml((int)$argv[2],(int)$argv[3],(int)$argv[4]);exit;}
 fwrite(STDERR,"Uporaba: status | import COMPANY USER FILE DEMO-ONLY | stage COMPANY USER DRAFT FINGERPRINT OPERATOR SPACE DEVICE PAYMENT XSD DEMO-ONLY | export COMPANY USER OUTBOX_ID\n");exit(1);
}catch(Throwable $e){fwrite(STDERR,'Operacija nije izvršena: '.get_class($e)."\n");exit(1);}
