<?php
declare(strict_types=1);
// Stvarna provjera cijele baze nakon tests/mysql.php; nikada na produkciji.
require_once dirname(__DIR__).'/app/core.php';
require_once dirname(__DIR__).'/app/database_backup.php';
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('FAKTIVO_TEST_DB')!=='1')exit(1);
$d=db();
if($d->query('SELECT DATABASE()')->fetchColumn()!=='faktivo_ci')throw new RuntimeException('Potrebna je izolirana CI baza.');
$target='faktivo_restore_ci_'.bin2hex(random_bytes(6));
$account='restore_'.bin2hex(random_bytes(6));
$pw=bin2hex(random_bytes(24));
$dir=sys_get_temp_dir().'/faktivo-db-ci-'.bin2hex(random_bytes(12));
if(!mkdir($dir,0700))throw new RuntimeException('Privatna radna mapa nije dostupna.');
function backupAssert(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
function backupReject(callable $fn,string $label):void {try{$fn();}catch(DomainException|RuntimeException $e){echo "PASS $label\n";return;}throw new RuntimeException($label);}
function backupSnapshot(PDO $db,string $schema):array {
 $db->exec("SET time_zone='+00:00'");
 $tables=$db->query("SHOW FULL TABLES FROM `".$schema."` WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
 $out=[];
 foreach($tables as [$table]){
  if(!preg_match('/^[a-zA-Z0-9_]+$/D',$table))throw new RuntimeException('Neočekivan naziv tablice.');
  $q="`".$schema."`.`".$table."`";
  $rows=[];
  foreach($db->query('SELECT * FROM '.$q) as $row)$rows[]=hash('sha256',serialize($row));
  sort($rows,SORT_STRING);
  $ddl=$db->query('SHOW CREATE TABLE '.$q)->fetch(PDO::FETCH_NUM)[1];
  // MySQL može isti charset prikazati implicitno ili eksplicitno uz kolaciju.
  // Uspoređujemo i stvarne metapodatke stupaca, uključujući charset i kolaciju.
  $ddl=str_replace(' CHARACTER SET utf8mb4 COLLATE utf8mb4_bin',' COLLATE utf8mb4_bin',$ddl);
  $meta=$db->prepare('SELECT COLUMN_NAME,ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
  $meta->execute([$schema,$table]);
  $out[$table]=['rows'=>count($rows),'digest'=>hash('sha256',implode('',$rows)),'ddl'=>hash('sha256',$ddl),'columns'=>hash('sha256',serialize($meta->fetchAll(PDO::FETCH_ASSOC)))];
 }
 ksort($out,SORT_STRING);return $out;
}
function backupCiConfig(string $path,string $user,string $pass):void {
 if(file_put_contents($path,"[client]\nhost=127.0.0.1\nport=3306\nuser=$user\npassword=$pass\n")===false||!chmod($path,0600))throw new RuntimeException('Konfiguracija CI klijenta nije dostupna.');
}
$key=random_bytes(32);
try{
 $d->exec("CREATE DATABASE `$target` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
 $d->exec("CREATE USER '$account'@'%' IDENTIFIED BY '$pw'");
 $d->exec("GRANT ALL PRIVILEGES ON `$target`.* TO '$account'@'%'");
 $d->exec("GRANT SELECT ON `$target`.* TO '$account'@'%'");
 backupCiConfig($dir.'/dump.cnf','root','ci-only');
 backupCiConfig($dir.'/restore.cnf',$account,$pw);
 $before=backupSnapshot($d,'faktivo_ci');
 backupAssert(count($before)>=30&&$before['users']['rows']>1&&$before['kpd_entries']['rows']>=3359&&$before['fiscal_demo_outbox']['rows']>0,'Source contains populated business and fiscal fixtures');
 $file=$dir.'/database.fbk';
 databaseBackupRun('dump',$dir.'/dump.cnf','faktivo_ci',$file,$key);
 backupAssert(is_file($file)&&filesize($file)>1000,'Actual encrypted MySQL dump');
 backupReject(fn()=>databaseBackupRun('restore',$dir.'/restore.cnf',$target,$file,random_bytes(32)),'Wrong key rejected before database import');
 backupAssert(backupSnapshot($d,$target)===[],'Wrong key leaves target empty');
 $corrupt=file_get_contents($file);$corrupt[strlen($corrupt)-2]=chr(ord($corrupt[strlen($corrupt)-2])^1);
 file_put_contents($dir.'/corrupt.fbk',$corrupt);
 backupReject(fn()=>databaseBackupRun('restore',$dir.'/restore.cnf',$target,$dir.'/corrupt.fbk',$key),'Modified archive rejected before import');
 backupAssert(backupSnapshot($d,$target)===[],'Modified archive leaves target empty');
 databaseBackupRun('restore',$dir.'/restore.cnf',$target,$file,$key);
 $after=backupSnapshot($d,$target);
 foreach($before as $table=>$expected){
  if(!isset($after[$table])){echo "Missing table: $table\n";continue;}
  foreach($expected as $field=>$value)if($after[$table][$field]!==$value){
   echo "Mismatch: $table / $field\n";
   if($field==='ddl'){
    foreach(['faktivo_ci',$target] as $schema)echo $schema.": ".$d->query('SHOW CREATE TABLE `'.$schema.'`.`'.$table.'`')->fetch(PDO::FETCH_NUM)[1]."\n";
   }
  }
 }
 backupAssert($after===$before,'All table definitions, column metadata and exact row digests match source');
 backupReject(fn()=>databaseBackupRun('restore',$dir.'/restore.cnf',$target,$file,$key),'Nonempty target rejected');
 backupAssert(backupSnapshot($d,$target)===$after,'Nonempty restore rejection preserves target');
 backupAssert(backupSnapshot($d,'faktivo_ci')===$before,'Source remains unchanged');
 backupReject(fn()=>databaseBackupRun('dump',$dir.'/dump.cnf','faktivo_ci',$file,$key),'Existing backup cannot be overwritten');
 echo 'Verified tables: '.count($after).'; rows: '.array_sum(array_column($after,'rows'))."\n";
}finally{
 sodium_memzero($key);
 $d->exec("DROP DATABASE IF EXISTS `$target`");
 $d->exec("DROP USER IF EXISTS '$account'@'%'");
 foreach(glob($dir.'/*')?:[] as $f)unlink($f);
 rmdir($dir);
}
