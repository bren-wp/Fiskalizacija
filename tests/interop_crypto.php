<?php
declare(strict_types=1);
// Isključivo lokalni integracijski test: privatni privremeni direktorij i testni ključ.
if(PHP_SAPI!=='cli'||$argc!==3||!is_dir($argv[2]))exit(1);
require dirname(__DIR__).'/app/fiscal.php';
require_once dirname(__DIR__).'/app/cis_response.php';
$dir=$argv[2];$read=static fn($name)=>file_get_contents($dir.'/'.$name);
$write=static function($name,$data)use($dir){if(file_put_contents($dir.'/'.$name,$data)!==strlen($data))throw new RuntimeException('Pohrana testnih podataka nije uspjela.');};
switch($argv[1]){
 case 'key':
  $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);if(!$key)exit(1);
  $csr=openssl_csr_new(['commonName'=>'Faktivo local interoperability test'],$key,['digest_alg'=>'sha256']);$cert=openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256']);
  if(!$cert||!openssl_x509_export($cert,$pem)||!openssl_pkey_export($key,$private))exit(1);$write('test-key.pem',$private);chmod($dir.'/test-key.pem',0600);$write('test-cert.pem',$pem);break;
 case 'sign':
  $key=openssl_pkey_get_private($read('test-key.pem'));if(!$key)exit(1);$write('signature.b64',fiscalRsaSha256($read('signed-info.bin'),$key));break;
 case 'verify':
  $pub=openssl_pkey_get_public($read('test-cert.pem'));$sig=base64_decode($read('signature.b64'),true);if(!$pub||$sig===false||openssl_verify($read('signed-info.bin'),$sig,$pub,OPENSSL_ALGO_SHA256)!==1)exit(2);break;
 case 'verify-dom':
  if(!class_exists('DOMDocument'))exit(3);$pem=$read('test-cert.pem');$pin=openssl_x509_fingerprint($pem,'sha256');cisVerifySignedRoot($read('java-signed.xml'),'RacunZahtjev',$pem,$pin);break;
 default:exit(1);
}
