<?php
declare(strict_types=1);
require_once __DIR__.'/backup.php';
function backupDatabaseName(string $name,bool $restore=false):string {
 if(!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/D',$name)||($restore&&!preg_match('/^faktivo_restore_[a-zA-Z0-9_]+$/D',$name)))throw new DomainException('Neispravan naziv baze za izvoz ili izolirani oporavak.');return $name;
}
function backupClientConfig(string $path):string {
 if(is_link($path)||!is_file($path)||!is_readable($path)||(fileperms($path)&0077)!==0)throw new DomainException('Konfiguracija MySQL klijenta mora biti privatna (0600).');$real=realpath($path);if(!$real)throw new DomainException('Konfiguracija nije dostupna.');return $real;
}
function databaseBackupCommand(string $config,string $name):array {
 return ['mysqldump','--defaults-file='.backupClientConfig($config),'--single-transaction','--quick','--skip-lock-tables','--no-tablespaces','--set-gtid-purged=OFF','--skip-add-drop-table','--hex-blob','--default-character-set=utf8mb4',backupDatabaseName($name)];
}
function databaseRestoreCommand(string $config,string $name):array {
 return ['mysql','--defaults-file='.backupClientConfig($config),'--binary-mode','--local-infile=0','--skip-reconnect','--default-character-set=utf8mb4',backupDatabaseName($name,true)];
}
// Potpuna provjera autentičnosti prije uvoza; nije dopušten povrat u aktivnu bazu.
function databaseBackupRun(string $mode,string $config,string $name,string $file,string $key):void {
 if(!in_array($mode,['dump','restore'],true))throw new DomainException('Nepoznata operacija.');
 umask(0077);$proc=null;$pipe=null;$out=null;$in=null;$temp=null;
 try {
  if($mode==='dump'){
   if(file_exists($file)||is_link($file))throw new DomainException('Izlaz već postoji.');
   $dir=realpath(dirname($file));if(!$dir||!is_dir($dir)||(fileperms($dir)&0077)!==0)throw new DomainException('Koristite privatni izlazni direktorij (0700).');
   $temp=$dir.'/.faktivo-'.bin2hex(random_bytes(16));$out=fopen($temp,'xb');if(!$out)throw new RuntimeException('Pohrana nije dostupna.');
   $proc=proc_open(databaseBackupCommand($config,$name),[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($proc))throw new RuntimeException('MySQL izvoz nije dostupan.');$pipe=$pipes[1];backupEncrypt($pipe,$out,$key);fclose($pipe);$pipe=null;$code=proc_close($proc);$proc=null;if($code!==0||!fflush($out)||!fsync($out))throw new RuntimeException('MySQL izvoz nije potvrđen.');fclose($out);$out=null;if(!link($temp,$file))throw new RuntimeException('Objava arhive nije uspjela.');
  }else{
   if(!is_file($file)||is_link($file))throw new DomainException('Arhiva nije dostupna.');$name=backupDatabaseName($name,true);$cmd=databaseRestoreCommand($config,$name);
   // Privremeni SQL može sadržavati osjetljive podatke; mora biti u zasebnom privatnom direktoriju.
   $dir=realpath(dirname($file));if(!$dir||(fileperms($dir)&0077)!==0)throw new DomainException('Koristite privatni direktorij (0700).');
   $temp=$dir.'/.faktivo-restore-'.bin2hex(random_bytes(16));$out=fopen($temp,'x+b');if(!$out)throw new RuntimeException('Privremena pohrana nije dostupna.');if(!unlink($temp))throw new RuntimeException('Privremeni SQL nije moguće izolirati.');$temp=null;$in=fopen($file,'rb');if(!$in)throw new RuntimeException('Arhiva nije dostupna.');backupDecrypt($in,$out,$key);if(!fflush($out)||!rewind($out))throw new RuntimeException('Provjera arhive nije završena.');
   $probe=proc_open([...array_slice($cmd,0,-1),'--batch','--skip-column-names','--execute=SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()',$name],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($probe))throw new RuntimeException('MySQL nije dostupan.');$v=stream_get_contents($pipes[1],64);fclose($pipes[1]);if(proc_close($probe)!==0||trim((string)$v)!=='0')throw new DomainException('Ciljna baza mora biti prazna.');
   $proc=proc_open($cmd,[0=>$out,1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);if(!is_resource($proc))throw new RuntimeException('MySQL uvoz nije dostupan.');$code=proc_close($proc);$proc=null;if($code!==0)throw new RuntimeException('Uvoz nije završio. Odbacite nepotpunu testnu bazu.');
  }
 }finally{if(is_resource($pipe))fclose($pipe);if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}if(is_resource($out))fclose($out);if(is_resource($in))fclose($in);if($temp!==null&&is_file($temp))unlink($temp);}
}
