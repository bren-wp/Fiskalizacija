<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/f2_authorization.php';
try{
 if($argc!==4||$argv[3]!=='F2-EDUC-AUTHORIZATION-ONLY'||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[1])||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2]))throw new DomainException('Neispravni argumenti.');
 $path=dirname(__DIR__).'/f2-educ.config.php';if(!is_file($path))throw new DomainException('Nedostaje konfiguracija.');
 $key=vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');
 try{$r=f2AuthorizationQuery((int)$argv[1],(int)$argv[2],require $path,$key);}finally{sodium_memzero($key);}
 echo json_encode($r,JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){fwrite(STDERR,"Dohvat ovlaštenja nije izvršen: ".get_class($e)."\n");exit(1);}
