<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/f2_scheduler.php';
try{
 if($argc!==5||$argv[4]!=='F2-EDUC-ONLY'||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[1])||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2])||!preg_match('/^[1-5]$/D',$argv[3]))throw new DomainException('Neispravni argumenti.');
 $path=dirname(__DIR__).'/f2-educ.config.php';if(!is_file($path))throw new DomainException('Nedostaje konfiguracija.');
 $key=vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');
 try{$r=f2SchedulerRun((int)$argv[1],(int)$argv[2],require $path,$key,(int)$argv[3]);}finally{sodium_memzero($key);}
 echo json_encode($r,JSON_THROW_ON_ERROR)."\n";exit($r['state']==='failed'?1:0);
}catch(Throwable $e){fwrite(STDERR,"F2 raspored nije izvršen: ".get_class($e)."\n");exit(1);}
