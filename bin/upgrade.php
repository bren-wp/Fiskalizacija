<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/core.php';
try {
 foreach(['0.2.0','0.3.0','0.4.0','0.5.0','0.6.0','0.7.0','0.8.0','0.13.0','0.14.0','0.15.0','0.16.0'] as $version){
 $sql=file_get_contents(dirname(__DIR__).'/database/upgrade-'.$version.'.sql');
 if($sql===false)throw new RuntimeException('Nedostaje migracija.');
 foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')db()->exec($statement);
 }
 echo "Migracija v0.16.0 izvršena.\n";
} catch(Throwable $x){fwrite(STDERR,"Migracija nije završena; provjerite bazu i ponovno pokrenite.\n");exit(1);}
