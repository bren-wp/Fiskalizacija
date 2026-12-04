<?php
declare(strict_types=1);
require_once __DIR__.'/cis.php';
function signCisRequest(string $xml,string $privatePem,string $certPem):string {
 $autoload=dirname(__DIR__).'/vendor/autoload.php';if(!is_file($autoload)||!class_exists('DOMDocument'))throw new LogicException('CIS potpis zahtijeva Composer i DOM.');require_once $autoload;
 if(strlen($xml)>1048576||str_contains($xml,"\0")||!preg_match('//u',$xml)||preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i',$xml))throw new DomainException('Nedopušten XML.');
 $doc=new DOMDocument();if(!$doc->loadXML($xml,LIBXML_NONET)||$doc->doctype)throw new DomainException('Neispravan XML.');$root=$doc->documentElement;
 if(!$root||$root->namespaceURI!==CIS_NS||$root->localName!=='RacunZahtjev'||$root->getAttribute('Id')!=='RacunZahtjev'||$doc->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#','Signature')->length)throw new DomainException('Neispravan CIS korijen.');
 $xp=new DOMXPath($doc);if($xp->query('//*[@Id="RacunZahtjev"]')->length!==1)throw new DomainException('Nejedinstvena referenca.');
 $key=openssl_pkey_get_private($privatePem);$cert=openssl_x509_read($certPem);if(!$key||!$cert||!openssl_x509_check_private_key($cert,$key))throw new DomainException('Certifikat i ključ ne odgovaraju.');$details=openssl_pkey_get_details($key);if(!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048)throw new DomainException('RSA ključ nije podržan.');
 $dsig=new RobRichards\XMLSecLibs\XMLSecurityDSig();$dsig->setCanonicalMethod(RobRichards\XMLSecLibs\XMLSecurityDSig::EXC_C14N);
 $dsig->addReference($root,RobRichards\XMLSecLibs\XMLSecurityDSig::SHA256,['http://www.w3.org/2000/09/xmldsig#enveloped-signature',RobRichards\XMLSecLibs\XMLSecurityDSig::EXC_C14N],['id_name'=>'Id','overwrite'=>false]);
 $signer=new RobRichards\XMLSecLibs\XMLSecurityKey(RobRichards\XMLSecLibs\XMLSecurityKey::RSA_SHA256,['type'=>'private']);$signer->loadKey($privatePem,false);$dsig->sign($signer);$dsig->add509Cert($certPem,true,false,['issuerSerial'=>true]);$dsig->appendSignature($root);return $doc->saveXML();
}
