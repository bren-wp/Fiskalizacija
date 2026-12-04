<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/f2_outbox.php';
try{
 if($argc!==6||$argv[5]!=='BLOCKED-DEMO-ONLY'||!ctype_digit($argv[1])||!ctype_digit($argv[2]))throw new DomainException('Neispravni argumenti.');
 $xml=stream_get_contents(STDIN,2_000_001);
 $key=vaultKey((string)getenv('FAKTIVO_VAULT_KEY'));
 try{$id=f2StageInvoice((int)$argv[1],(int)$argv[2],$xml,$argv[3],$argv[4],$key);}finally{sodium_memzero($key);}
 echo json_encode(['id'=>$id,'state'=>'blocked','transport_allowed'=>false],JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){fwrite(STDERR,"Priprema nije izvršena.\n");exit(1);}
