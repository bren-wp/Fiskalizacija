<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/backup.php';
// Namjerno bez izravnog uvoza u aktivnu bazu. Obnovljeni SQL treba provjeriti u novoj izoliranoj bazi.
if($argc!==4||!in_array($argv[1],['encrypt','decrypt'],true)){fwrite(STDERR,"Uporaba: php bin/backup.php encrypt|decrypt ulaz izlaz\nKljuč (base64, 32 bajta) učitava se sa STDIN-a.\n");exit(1);}
$in=null;$out=null;$temp=null;$status=0;umask(0077);
try{$key=backupKey((string)fgets(STDIN));[$script,$mode,$source,$target]=$argv;if(!is_file($source)||is_link($source)||file_exists($target)||is_link($target))throw new DomainException('Ulaz ili izlaz nije dopušten.');$in=fopen($source,'rb');if(!$in)throw new RuntimeException('Ulaz nije dostupan.');$dir=realpath(dirname($target));if($dir===false||!is_dir($dir))throw new RuntimeException('Izlazni direktorij nije dostupan.');$temp=$dir.'/.faktivo-'.bin2hex(random_bytes(16));$out=fopen($temp,'xb');if(!$out)throw new RuntimeException('Privremena datoteka nije dostupna.');if($mode==='encrypt')backupEncrypt($in,$out,$key);else backupDecrypt($in,$out,$key);if(!fflush($out)||!fsync($out))throw new RuntimeException('Trajna pohrana nije potvrđena.');fclose($out);$out=null;if(!link($temp,$target))throw new RuntimeException('Izlazna datoteka nije kreirana.');unlink($temp);$temp=null;sodium_memzero($key);echo "Datoteka je uspješno obrađena.\n";}catch(Throwable $x){fwrite(STDERR,"Obrada sigurnosne kopije nije uspjela.\n");$status=1;}finally{if(is_resource($in))fclose($in);if(is_resource($out))fclose($out);if($temp!==null&&is_file($temp))unlink($temp);}

exit($status);
