<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/fiscal_scheduler.php';
try {
 if($argc!==5||$argv[4]!=='EDUC-ONLY'||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[1])||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2]))throw new DomainException('Uporaba: COMPANY USER LIMIT EDUC-ONLY');
 $company=(int)$argv[1];$actor=(int)$argv[2];$limit=schedulerLimit($argv[3]);requireCompanyPermission($company,$actor,'fiscal');
 $path=dirname(__DIR__).'/educ.config.php';if(!is_file($path))throw new LogicException('Nedostaje konfiguracija.');schedulerPreflight(require $path);
 if(!function_exists('proc_open'))throw new LogicException('Hosting ne dopušta pokretanje radnika.');
 $ids=schedulerDue($company,$actor,time(),$limit);$failed=0;
 foreach($ids as $id){
  // Argumenti se prosljeđuju bez shella. Postojeći DB lease sprječava dvostruko slanje.
  $p=proc_open([PHP_BINARY,__DIR__.'/fiscal-delivery.php','send',(string)$company,(string)$actor,(string)$id,'EDUC-ONLY'],[0=>['file','/dev/null','r'],1=>STDOUT,2=>STDERR],$pipes);
  if(!is_resource($p)||proc_close($p)!==0)$failed++;
 }
 echo 'EDUC: odabrano '.count($ids).', neuspješnih procesa '.$failed.".\n";exit($failed?1:0);
}catch(Throwable $e){fwrite(STDERR,'Raspored nije izvršen: '.get_class($e)."\n");exit(1);}
