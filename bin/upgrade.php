<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/core.php';
try {
 foreach(['0.2.0','0.3.0','0.4.0','0.5.0','0.6.0','0.7.0','0.8.0','0.13.0','0.14.0','0.15.0','0.16.0','0.19.0','0.21.0','0.22.0','0.23.0'] as $version){
 // Djelomična nadogradnja prije v0.17: certifikati su mogli nastati prije pogreške FK.
 if($version==='0.4.0'){
   $collation=query("SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fiscal_demo_certificates' AND COLUMN_NAME='fingerprint'")->fetchColumn();
   $outbox=query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fiscal_demo_outbox'")->fetchColumn();
   if($collation!==false && $collation!=='utf8mb4_bin' && (int)$outbox===0){
     db()->exec("ALTER TABLE fiscal_demo_certificates MODIFY fingerprint CHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL");
   }
 }
 $sql=file_get_contents(dirname(__DIR__).'/database/upgrade-'.$version.'.sql');
 if($sql===false)throw new RuntimeException('Nedostaje migracija.');
 foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')db()->exec($statement);
 }
 echo "Migracija v0.23.0 izvršena.\n";
} catch(Throwable $x){fwrite(STDERR,"Migracija nije završena; provjerite bazu i ponovno pokrenite.\n");exit(1);}
