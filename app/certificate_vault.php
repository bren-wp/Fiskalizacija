<?php
declare(strict_types=1);
// AEAD, ključ se drži izvan baze i javnog direktorija. Namijenjeno DEMO certifikatima.
function vaultKey(string $encoded):string {$k=base64_decode($encoded,true);if($k===false||strlen($k)!==32)throw new DomainException('Potreban je zaseban 256-bitni ključ trezora.');return $k;}
function vaultContext(int $company,string $fingerprint):string{if($company<1||!preg_match('/^[a-f0-9]{64}$/D',$fingerprint))throw new DomainException('Neispravan kontekst trezora.');return "faktivo:educ:v1:$company:$fingerprint";}
function vaultSeal(string $plain,string $key,int $company,string $fingerprint):string {if(strlen($key)!==32||$plain===''||strlen($plain)>1048576)throw new DomainException('Neispravan ulaz trezora.');$nonce=random_bytes(24);return base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain,vaultContext($company,$fingerprint),$nonce,$key));}
function vaultOpen(string $sealed,string $key,int $company,string $fingerprint):string {if(strlen($key)!==32||strlen($sealed)>1500000)throw new DomainException('Neispravan ulaz trezora.');$b=base64_decode($sealed,true);if($b===false||strlen($b)<41)throw new DomainException('Neispravna omotnica.');$p=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($b,24),vaultContext($company,$fingerprint),substr($b,0,24),$key);if($p===false)throw new DomainException('Integritet trezora nije potvrđen.');return $p;}
function demoCertificate(string $p12,string $password,?int $now=null):array {
 if(strlen($p12)>1048576||!openssl_pkcs12_read($p12,$bundle,$password))throw new DomainException('PKCS#12 nije čitljiv.');
 $cert=openssl_x509_read($bundle['cert']);$key=openssl_pkey_get_private($bundle['pkey']);if(!$cert||!$key||!openssl_x509_check_private_key($cert,$key))throw new DomainException('Certifikat i ključ ne odgovaraju.');
 $meta=openssl_x509_parse($cert);$now??=time();$d=openssl_pkey_get_details($key);if(!$meta||$meta['validFrom_time_t']>$now||$meta['validTo_time_t']<=$now||!$d||$d['type']!==OPENSSL_KEYTYPE_RSA||$d['bits']<2048)throw new DomainException('Certifikat nije važeći ili ključ nije podržan.');
 return ['fingerprint'=>openssl_x509_fingerprint($cert,'sha256'),'expires'=>$meta['validTo_time_t'],'cert'=>$bundle['cert'],'private'=>$bundle['pkey']];
}
