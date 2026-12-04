<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/kpd_catalog.php';require dirname(__DIR__).'/app/cis_educ_transport.php';
try{if($argc!==3&&$argc!==5)throw new DomainException('Neispravni argumenti.');$catalog=kpdCatalog(educPinnedFile($argv[1],$argv[2]),$argv[2]);$summary=['codes'=>count($catalog),'versions'=>array_sum(array_map('count',$catalog))];if($argc===5)$summary['entry']=kpdAt($catalog,$argv[3],$argv[4]);echo json_encode($summary,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";}catch(Throwable $e){fwrite(STDERR,"Provjera nije uspjela. Uporaba: CSV SHA256 [CODE DATE]\n");exit(1);}
