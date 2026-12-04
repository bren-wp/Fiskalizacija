<?php
declare(strict_types=1);
// Općeniti enveloped XMLDSig adapter. Nije CIS profil niti fiskalni transport.
function signXmlPreview(string $xml,string $privatePem,string $certPem):string {
 $autoload=dirname(__DIR__).'/vendor/autoload.php';if(!is_file($autoload)||!class_exists('DOMDocument'))throw new LogicException('XMLDSig zahtijeva Composer i DOM.');require_once $autoload;
 if(strlen($xml)>1024*1024||!preg_match('//u',$xml)||str_contains($xml,"\0")||preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i',$xml))throw new DomainException('Nedopušten XML.');
 $key=openssl_pkey_get_private($privatePem);$cert=openssl_x509_read($certPem);if(!$key||!$cert||!openssl_x509_check_private_key($cert,$key))throw new DomainException('Certifikat i ključ ne odgovaraju.');
 $details=openssl_pkey_get_details($key);if(!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048)throw new DomainException('Potreban je RSA ključ od najmanje 2048 bitova.');
 $doc=new DOMDocument();$doc->preserveWhiteSpace=true;$doc->resolveExternals=false;$doc->substituteEntities=false;
 if(!$doc->loadXML($xml,LIBXML_NONET)||$doc->doctype||!$doc->documentElement||$doc->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#','Signature')->length)throw new DomainException('Neispravan XML ili postojeći potpis.');
 $dsig=new RobRichards\XMLSecLibs\XMLSecurityDSig();$dsig->setCanonicalMethod(RobRichards\XMLSecLibs\XMLSecurityDSig::EXC_C14N);
 $dsig->addReference($doc,RobRichards\XMLSecLibs\XMLSecurityDSig::SHA256,['http://www.w3.org/2000/09/xmldsig#enveloped-signature',RobRichards\XMLSecLibs\XMLSecurityDSig::EXC_C14N],['force_uri'=>true]);
 $signer=new RobRichards\XMLSecLibs\XMLSecurityKey(RobRichards\XMLSecLibs\XMLSecurityKey::RSA_SHA256,['type'=>'private']);$signer->loadKey($privatePem,false);$dsig->sign($signer);$dsig->add509Cert($certPem,true,false);$dsig->appendSignature($doc->documentElement);
 return $doc->saveXML();
}
