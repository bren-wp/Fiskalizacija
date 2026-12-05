<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/f2_educ_transport.php';
try{
 $mode=$argv[1]??'';if(!in_array($mode,['enqueue','status','send'],true)||$argc!==($mode==='send'?6:5))throw new DomainException('Neispravni argumenti.');
 foreach(array_slice($argv,2,3) as $v)if(!preg_match('/^[1-9][0-9]{0,17}$/D',$v))throw new DomainException('Neispravan ID.');
 [$c,$u,$id]=array_map('intval',array_slice($argv,2,3));
 if($mode==='enqueue'){f2Enqueue($c,$u,$id);$r=f2DeliveryStatus($c,$u,$id);}
 elseif($mode==='status')$r=f2DeliveryStatus($c,$u,$id);
 else{
  if($argv[5]!=='F2-EDUC-ONLY')throw new DomainException('Nedostaje izričita potvrda.');
  $path=dirname(__DIR__).'/f2-educ.config.php';if(!is_file($path))throw new DomainException('Nedostaje privatna konfiguracija.');
  $config=require $path;$key=vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');
  try{$r=F2EducWorker::send($c,$u,$id,$config,$key);}finally{sodium_memzero($key);}
 }
 echo json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)."\n";
}catch(Throwable $e){fwrite(STDERR,"EDUC operacija nije završena; provjerite trajno stanje. ".get_class($e)."\n");exit(1);}
